{{-- Terms of use and the standard lease terms. Public, linked from registration. --}}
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
        </header>

        <main class="document-page">
            <h2>Terms and conditions</h2>
            <p class="text-muted">Housing 4 Raajje (H4R) connects property owners and people looking for a home through our branch offices.</p>

            <h3>Your account</h3>
            <p>Give your real name, phone number and ID number. Keep your password to yourself: signing a lease with it counts as your signature. We can switch off an account that is used to mislead others.</p>

            <h3>Listings</h3>
            <p>Owners must own the property or have the right to rent it out. Branch staff check every listing before clients can see it, and may ask for changes or turn it down. A listing must describe the property honestly.</p>

            <h3>Viewings and applications</h3>
            <p>Branch staff book viewings and decide on applications. Staff write down what clients think after a viewing; owners see these notes without the client's name.</p>

            <h3>Standard lease terms</h3>
            @include('partials.lease-terms')

            <h3>Your information</h3>
            <p>We keep your details to run your rentals and to meet the law. Owners and clients see each other's name on a lease, and the owner's phone number once they have verified it. Staff see only the records of their own branch. Every change staff make is logged.</p>

            <p class="mt"><a class="text-link" href="{{ url()->previous() === url()->current() ? route('home') : url()->previous() }}">Back</a></p>
        </main>
    </div>
</body>

</html>
