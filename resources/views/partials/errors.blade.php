{{-- Error banner for pages whose small forms sit inside table rows, where there's no room under each field. --}}
@if ($errors->any())
    <x-alert tone="danger">
        @foreach ($errors->all() as $error)
            {{ $error }}@unless ($loop->last)<br>@endunless
        @endforeach
    </x-alert>
@endif
