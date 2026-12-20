{{-- A property's cover photo, small, for list rows. Pass $property (photos loaded). --}}
@if ($photo = $property->photos->first())
    <img class="item-thumb" src="{{ route('photos.show', $photo) }}" alt="" loading="lazy">
@else
    <span class="item-thumb" aria-hidden="true"></span>
@endif
