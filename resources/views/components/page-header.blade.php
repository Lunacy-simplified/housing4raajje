{{--
    The title block at the top of every page.
        <x-page-header title="Leases" subtitle="Every lease in your branch." />
        <x-page-header :title="$property->house_name" :back="route('owner.properties.index')" back-label="My properties">
            <x-slot:tags><x-pill :status="$property->status" /></x-slot:tags>
            <x-slot:actions><a class="btn btn-primary" href="...">Edit</a></x-slot:actions>
        </x-page-header>
    The default slot goes under the title, for a subtitle that needs markup.
--}}
@props(['title', 'subtitle' => null, 'back' => null, 'backLabel' => 'Back'])
<header {{ $attributes->class('page-header') }}>
    @if ($back)
        <a class="page-back" href="{{ $back }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
            {{ $backLabel }}
        </a>
    @endif
    <div class="page-header-row">
        <div class="page-heading">
            <h1 class="page-title">{{ $title }}</h1>
            @if ($subtitle)
                <p class="page-subtitle">{{ $subtitle }}</p>
            @endif
            {{ $slot }}
            @isset($tags)
                <div class="page-tags">{{ $tags }}</div>
            @endisset
        </div>
        @isset($actions)
            <div class="page-actions">{{ $actions }}</div>
        @endisset
    </div>
</header>
