{{--
    Page header: title, a muted line under it, and the page's actions on the right.
    <x-kk.page-header title="Sales" subtitle="Last 30 days">
        <x-slot:actions><a class="tw-dw-btn tw-dw-btn-primary" href="...">Add</a></x-slot:actions>
    </x-kk.page-header>
--}}
@props(['title', 'subtitle' => null])
<header {{ $attributes->class(['kk-c-page-header', 'no-print']) }}>
    <div class="kk-c-page-titles">
        <h1 class="kk-c-page-title">{{ $title }}</h1>
        @if ($subtitle)<p class="kk-c-page-sub">{{ $subtitle }}</p>@endif
    </div>
    @isset($actions)
        <div class="kk-c-page-actions">{{ $actions }}</div>
    @endisset
</header>
