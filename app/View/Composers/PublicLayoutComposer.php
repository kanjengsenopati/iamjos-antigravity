<?php

namespace App\View\Composers;

use App\Models\Journal;
use App\Models\NavigationMenu;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PublicLayoutComposer
{
    /**
     * Bind data to the view.
     */
    public function compose(View $view): void
    {
        $journal = PublicSidebarComposer::resolveJournal($view);

        if (!$journal) {
            $view->with([
                'primaryMenu' => collect(),
                'primaryNavItems' => collect(),
                'isCustomPrimaryMenu' => false,
                'userMenu' => collect(),
                'userNavItems' => collect(),
                'footerMenu' => collect(),
                'footerNavItems' => collect(),
            ]);
            return;
        }

        $navData = $this->composeNavigationData($journal);
        $sidebarBlocks = PublicSidebarComposer::resolveBlocksForJournal($journal, 'right');

        $view->with(array_merge($navData, [
            'journal' => $journal,
            'sidebarBlocks' => $sidebarBlocks,
        ]));
    }

    /**
     * Single source of truth for journal navigation menus and custom-menu detection.
     */
    public function composeNavigationData(Journal $journal): array
    {
        $primaryMenu = $this->getMenuItems($journal, NavigationMenu::AREA_PRIMARY);
        $isCustomPrimaryMenu = $primaryMenu->isNotEmpty();

        $userMenu = $this->getMenuItems($journal, NavigationMenu::AREA_USER);
        $footerMenu = $this->getMenuItems($journal, 'footer');

        return [
            'primaryMenu' => $primaryMenu,
            'primaryNavItems' => $primaryMenu,
            'isCustomPrimaryMenu' => $isCustomPrimaryMenu,
            'userMenu' => $userMenu,
            'userNavItems' => $userMenu,
            'footerMenu' => $footerMenu,
            'footerNavItems' => $footerMenu,
        ];
    }

    /**
     * Get menu items for a specific area as a tree structure.
     * Returns an empty collection when no active DB menu with active items exists.
     */
    protected function getMenuItems(Journal $journal, string $area): Collection
    {
        $menu = NavigationMenu::where('journal_id', $journal->id)
            ->where('area_name', $area)
            ->where('is_active', true)
            ->first();

        if (!$menu) {
            return collect();
        }

        return $this->buildNavItems($menu, $journal);
    }

    /**
     * Build navigation items from menu assignments.
     */
    protected function buildNavItems(NavigationMenu $menu, Journal $journal): Collection
    {
        $assignments = $menu->rootAssignments()
            ->with(['item', 'children.item'])
            ->get();

        return $assignments->filter(fn ($a) => $a->item && $a->item->is_active)
            ->map(function ($assignment) use ($journal) {
                $item = $assignment->item;

                return (object) [
                    'id' => $item->id,
                    'label' => $item->title,
                    'icon' => $item->icon,
                    'target' => $item->target ?? '_self',
                    'resolved_url' => $this->resolveItemUrl($item, $journal),
                    'is_divider' => false,
                    'children' => $assignment->children->filter(fn ($c) => $c->item && $c->item->is_active)
                        ->map(function ($child) use ($journal) {
                            $childItem = $child->item;
                            return (object) [
                                'id' => $childItem->id,
                                'label' => $childItem->title,
                                'icon' => $childItem->icon,
                                'target' => $childItem->target ?? '_self',
                                'resolved_url' => $this->resolveItemUrl($childItem, $journal),
                                'is_divider' => false,
                            ];
                        })
                        ->values(),
                ];
            })
            ->values();
    }

    /**
     * Resolve the URL for a menu item within the journal context.
     */
    protected function resolveItemUrl($item, Journal $journal): string
    {
        if ($item->type === 'custom' && $item->url) {
            return $item->url;
        }

        if ($item->type === 'route' && $item->route_name) {
            try {
                if (str_contains($item->route_name, 'journal.')) {
                    return route($item->route_name, ['journal' => $journal->slug]);
                }

                return route($item->route_name);
            } catch (\Throwable $e) {
                return '#';
            }
        }

        if ($item->type === 'page' && $item->path) {
            try {
                return route('journal.custom-page', ['journal' => $journal->slug, 'path' => $item->path]);
            } catch (\Throwable $e) {
                return '#';
            }
        }

        return '#';
    }
}
