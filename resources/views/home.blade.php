{{-- Public home page: anyone can browse homes for rent. Receives what App\Support\PropertySearch::run() returns. --}}
<!DOCTYPE html>
<html lang="en">

<head>
    @include('partials.head')
</head>

<body>
    <div class="app">
        <header class="topbar">
            <a class="topbar-brand" href="{{ route('home') }}" aria-label="H4R home">
                @include('partials.logo-mark')
            </a>
            <div class="topbar-right">
                <a href="{{ route('register', 'owner') }}" class="text-link">List your property</a>
                <a href="{{ route('login') }}" class="btn btn-sm">Sign in</a>
                <a href="{{ route('register', 'client') }}" class="btn btn-sm btn-primary">Create an account</a>
            </div>
        </header>

        <main class="page-container">
            <div class="page-header">
                <div>
                    <h1 class="page-title">Find a home in the Maldives</h1>
                    <p class="page-subtitle">
                        {{ $properties->total() }} {{ Str::plural('home', $properties->total()) }} checked by our branch staff and ready to rent.
                        Sign in to book a viewing or apply.
                    </p>
                </div>
            </div>

            <div class="stack">
                @include('partials.property-search', ['action' => 'home'])
            </div>
        </main>
    </div>
</body>

</html>
