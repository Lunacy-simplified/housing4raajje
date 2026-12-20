{{--
    "Nothing here yet" message, with an optional next step.
        <x-empty title="No properties yet">Add one and submit it for review.
            <x-slot:action><a class="btn btn-primary" href="...">Add a property</a></x-slot:action>
        </x-empty>
    Inside a table use <td colspan="n" class="empty-state">...</td> instead.
--}}
@props(['title' => null])
<div {{ $attributes->class('empty-state') }}>
    @if ($title)
        <p class="empty-state-title">{{ $title }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <p>{{ $slot }}</p>
    @endif
    @isset($action)
        {{ $action }}
    @endisset
</div>
