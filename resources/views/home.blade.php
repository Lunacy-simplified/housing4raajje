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
                <a href="{{ route('login') }}" class="btn btn-sm">Sign in</a>
                <a href="{{ route('register', 'client') }}" class="btn btn-sm btn-primary">Create an account</a>
            </div>
        </header>

        <section class="hero">
            <div class="hero-inner">
                <h1 class="page-title">Find a home, book a viewing, sign your lease</h1>
                <p class="page-subtitle">Pay rent and report repairs here too. Own a property? <a class="text-link" href="{{ route('register', 'owner') }}">List it</a> and track your earnings.</p>
            </div>
        </section>

        <main class="page-container">
            <div class="stack">
                @include('partials.property-search', ['action' => 'home'])
            </div>
        </main>
    </div>
</body>

</html>
