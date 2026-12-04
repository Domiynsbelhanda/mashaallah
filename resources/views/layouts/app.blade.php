<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | MashaAllah Business SARLU — Quincaillerie à Lubumbashi</title>
    <meta name="description" content="@yield('description', 'MashaAllah Business SARLU, quincaillerie à Lubumbashi : outils, matériaux de construction, électricité, plomberie, équipements de protection et sous-traitance minière.')">
    <meta name="author" content="Youne Studio">
    <meta name="theme-color" content="#1F1F1F">
    <link rel="canonical" href="{{ url()->current() }}">
    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:site_name" content="MashaAllah Business SARLU">
    <meta property="og:title" content="@yield('title') | MashaAllah Business SARLU">
    <meta property="og:description" content="Outils, matériaux et équipements de qualité à Lubumbashi.">
    <meta property="og:image" content="{{ asset('images/hero-bg.jpg') }}">
    <!-- Icons -->
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png').'?v=3' }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-mark.svg').'?v=3' }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png').'?v=3' }}">
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Montserrat:wght@600;700;800;900&display=swap" rel="stylesheet">
    <link rel="preload" as="image" href="{{ asset('images/hero-bg.jpg') }}">
    <!-- CSS -->
    <link href="{{ asset('css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/slicknav.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/swiper-bundle.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/all.css') }}" rel="stylesheet">
    <link href="{{ asset('css/animate.css') }}" rel="stylesheet">
    <link href="{{ asset('css/magnific-popup.css') }}" rel="stylesheet">
    <link href="{{ asset('css/mousecursor.css') }}" rel="stylesheet">
    <link href="{{ asset('css/custom.css') }}" rel="stylesheet">
    <link href="{{ asset('css/mashaallah.css') }}?v=3" rel="stylesheet">
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "HardwareStore",
        "name": "MashaAllah Business SARLU",
        "image": "{{ asset('images/logo-pdf.png').'?v=3' }}",
        "telephone": "+243995893713",
        "email": "info@mashaallahbusinesssarlu.com",
        "url": "{{ url('/') }}",
        "address": {
            "@@type": "PostalAddress",
            "streetAddress": "Av. Kapenda, entre Des Usines et Moero (à côté du CDI)",
            "addressLocality": "Lubumbashi",
            "addressRegion": "Haut-Katanga",
            "addressCountry": "CD"
        }
    }
    </script>
</head>
<body>

    @include('partials._topbar')

    @include('partials._header')

    <main>
        @yield('content')
    </main>

    @include('partials._footer')

    <a href="https://wa.me/243995893713" class="mb-whatsapp" target="_blank" rel="noopener" aria-label="Écrire sur WhatsApp">
        <i class="fa-brands fa-whatsapp"></i>
    </a>

    <script src="{{ asset('js/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('js/bootstrap.min.js') }}" defer></script>
    <script src="{{ asset('js/validator.min.js') }}" defer></script>
    <script src="{{ asset('js/jquery.slicknav.js') }}" defer></script>
    <script src="{{ asset('js/swiper-bundle.min.js') }}" defer></script>
    <script src="{{ asset('js/jquery.waypoints.min.js') }}" defer></script>
    <script src="{{ asset('js/jquery.counterup.min.js') }}" defer></script>
    <script src="{{ asset('js/isotope.min.js') }}" defer></script>
    <script src="{{ asset('js/jquery.magnific-popup.min.js') }}" defer></script>
    <script src="{{ asset('js/SmoothScroll.js') }}" defer></script>
    <script src="{{ asset('js/parallaxie.js') }}" defer></script>
    <script src="{{ asset('js/gsap.min.js') }}" defer></script>
    <script src="{{ asset('js/magiccursor.js') }}" defer></script>
    <script src="{{ asset('js/SplitText.js') }}" defer></script>
    <script src="{{ asset('js/ScrollTrigger.min.js') }}" defer></script>
    <script src="{{ asset('js/wow.js') }}" defer></script>
    <script src="{{ asset('js/function.js') }}" defer></script>
</body>
</html>
