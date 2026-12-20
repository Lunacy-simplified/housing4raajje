{{--
    A section of a page: optional title bar, a padded body and an optional footer.
        <x-card title="Payments">...</x-card>
        <x-card title="Photos"><x-slot:actions><a class="text-link text-link-sm" href="...">Add</a></x-slot:actions>...</x-card>
        <x-card flush>...a table or a row list, no padding...</x-card>
        <x-card as="form" method="POST" :action="route('...')" title="Edit">
            @csrf ...fields...
            <x-slot:footer><button class="btn btn-primary">Save</button></x-slot:footer>
        </x-card>
    Any other attribute (class, id, method, action, enctype) lands on the outer element.
--}}
@props(['title' => null, 'as' => 'section', 'flush' => false])
<{{ $as }} {{ $attributes->class('card') }}>
    @if ($title || isset($actions))
        <div class="card-header">
            @if ($title)
                <h2 class="card-title">{{ $title }}</h2>
            @endif
            @isset($actions)
                <div class="card-actions">{{ $actions }}</div>
            @endisset
        </div>
    @endif
    @if ($flush)
        {{ $slot }}
    @else
        <div class="card-body">{{ $slot }}</div>
    @endif
    @isset($footer)
        <div class="form-footer">{{ $footer }}</div>
    @endisset
</{{ $as }}>
