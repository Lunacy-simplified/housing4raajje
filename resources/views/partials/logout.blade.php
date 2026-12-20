{{--
    Log out must be a POST form (never a plain link), with @csrf.
    $class: extra classes for the form, e.g. 'menu-only' for the copy at the end of the phone menu.
--}}
<form method="POST" action="{{ route('logout') }}" @isset($class) class="{{ $class }}" @endisset>
    @csrf
    <button type="submit" class="btn btn-sm">Log out</button>
</form>
