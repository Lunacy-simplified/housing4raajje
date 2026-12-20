{{-- Submit button for a search or filter form. It has its own look so it never competes with the page's main action.
        <x-search-button />   <x-search-button>Filter</x-search-button> --}}
<button type="submit" {{ $attributes->class('btn btn-search') }}>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2"/></svg>
    {{ $slot->isEmpty() ? 'Search' : $slot }}
</button>
