{{--
    Card: the kit's container for any block of content.
    <x-kk.card title="Recent sales" subtitle="Today at all branches">
        <x-slot:actions><a href="..." class="kk-link">View all</a></x-slot:actions>
        ...content...
        <x-slot:footer>...</x-slot:footer>
    </x-kk.card>
    flush: no body padding (for tables and lists that run edge to edge).
--}}
@props(['title' => null, 'subtitle' => null, 'icon' => null, 'flush' => false])
<section {{ $attributes->class(['kk-c-card', 'kk-c-card--flush' => $flush]) }}>
    @if ($title || isset($actions))
        <header class="kk-c-card-head">
            @if ($icon)
                <span class="kk-c-card-icon"><x-kk.icon :name="$icon" size="18" /></span>
            @endif
            <div class="kk-c-card-titles">
                @if ($title)<h2 class="kk-c-card-title">{{ $title }}</h2>@endif
                @if ($subtitle)<p class="kk-c-card-sub">{{ $subtitle }}</p>@endif
            </div>
            @isset($actions)
                <div class="kk-c-card-actions">{{ $actions }}</div>
            @endisset
        </header>
    @endif
    <div class="kk-c-card-body">{{ $slot }}</div>
    @isset($footer)
        <footer class="kk-c-card-foot">{{ $footer }}</footer>
    @endisset
</section>
