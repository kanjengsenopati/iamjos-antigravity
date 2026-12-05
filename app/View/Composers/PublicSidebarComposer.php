<?php

namespace App\View\Composers;

use App\Models\Journal;
use App\Models\SidebarBlock;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PublicSidebarComposer
{
    /**
     * Resolve the active Journal from explicit view data, container context, route, or URL segment.
     */
    public static function resolveJournal(?View $view = null): ?Journal
    {
        if ($view) {
            $viewJournal = $view->getData()['journal'] ?? null;
            if ($viewJournal instanceof Journal) {
                return $viewJournal;
            }
        }

        if (function_exists('current_journal')) {
            $contextJournal = current_journal();
            if ($contextJournal instanceof Journal) {
                return $contextJournal;
            }
        }

        $routeParam = request()->route('journal');

        if ($routeParam instanceof Journal) {
            return $routeParam;
        }

        if (is_string($routeParam) && $routeParam !== '') {
            return Journal::where('slug', $routeParam)
                ->orWhere('path', $routeParam)
                ->first();
        }

        $segment = request()->segment(1);
        $reservedSegments = ['login', 'register', 'logout', 'admin', 'settings', 'search', 'journals', 'about', 'page', 'dashboard', 'profile'];
        if ($segment && !in_array($segment, $reservedSegments, true)) {
            return Journal::where('slug', $segment)
                ->orWhere('path', $segment)
                ->first();
        }

        return null;
    }

    /**
     * Resolve active sidebar blocks for a journal and position with legacy component compatibility mapping.
     */
    public static function resolveBlocksForJournal(?Journal $journal, string $position = 'right'): Collection
    {
        if (!$journal) {
            return collect();
        }

        $query = SidebarBlock::where('journal_id', $journal->id)
            ->where('is_active', true);

        if ($position === 'right') {
            $query->where(function ($q) {
                $q->where('position', 'right')
                    ->orWhereNull('position');
            });
        } else {
            $query->where('position', $position);
        }

        $blocks = $query->orderBy('order', 'asc')->get();

        return $blocks->map(function ($block) {
            if ($block->type === 'system' && is_string($block->component_name) && str_starts_with($block->component_name, 'sidebar.')) {
                $block->component_name = str_replace('sidebar.', 'public.blocks.', $block->component_name);

                if (str_contains($block->component_name, 'submit-block')) {
                    $block->component_name = str_replace('submit-block', 'make-submission-block', $block->component_name);
                }
            }

            return $block;
        });
    }

    /**
     * Bind data to the view.
     */
    public function compose(View $view): void
    {
        $journal = self::resolveJournal($view);

        if (!$journal) {
            $view->with([
                'sidebarBlocks' => collect(),
                'currentJournal' => null,
            ]);
            return;
        }

        $sidebarBlocks = self::resolveBlocksForJournal($journal, 'right');

        $view->with([
            'sidebarBlocks' => $sidebarBlocks,
            'currentJournal' => $journal,
        ]);
    }
}
