{{-- 3-Layer Editorial Header + Journal Banner Band --}}
@props([
    'journal',
    'settings' => [],
    'primaryMenu' => null,
    'isCustomPrimaryMenu' => null,
    'userMenu' => null,
    'title' => null,
])

@php
    $settings = $settings ?? [];
    if (empty($settings) && $journal) {
        $settings = $journal->getWebsiteSettings();
    }

    $primaryMenuItems = $primaryMenu ?? ($primaryNavItems ?? collect());
    $userMenuItems = $userMenu ?? ($userNavItems ?? collect());

    $isCustomPrimaryMenu = is_bool($isCustomPrimaryMenu)
        ? $isCustomPrimaryMenu
        : ($primaryMenuItems instanceof \Illuminate\Support\Collection ? $primaryMenuItems->isNotEmpty() : !empty($primaryMenuItems));

    $hasUserMenu = $userMenuItems instanceof \Illuminate\Support\Collection
        ? $userMenuItems->isNotEmpty()
        : !empty($userMenuItems);
@endphp

<div x-data="{ mobileOpen: false }" class="contents">
    @include('components.public.partials.top-bar', [
        'journal' => $journal,
        'settings' => $settings,
        'primaryMenuItems' => $primaryMenuItems,
        'isCustomPrimaryMenu' => $isCustomPrimaryMenu,
        'userMenuItems' => $userMenuItems,
        'hasUserMenu' => $hasUserMenu,
    ])

    <header class="w-full">
        @include('components.public.partials.breadcrumb-bar', [
            'journal' => $journal,
            'title' => $title,
        ])

        @include('components.public.partials.journal-banner', [
            'journal' => $journal,
            'settings' => $settings,
        ])

        @include('components.public.partials.second-bar', [
            'journal' => $journal,
            'primaryMenuItems' => $primaryMenuItems,
            'isCustomPrimaryMenu' => $isCustomPrimaryMenu,
        ])
    </header>
</div>
