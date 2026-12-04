<!-- Header Start -->
<header class="main-header">
    <div class="header-sticky">
        <nav class="navbar navbar-expand-lg">
            <div class="container">
                <!-- Logo Start -->
                <a class="navbar-brand" href="{{route('home')}}">
                    <img src="{{ asset('images/logo-horizontal-white.svg').'?v=3' }}" alt="MashaAllah Business SARLU" class="mb-nav-logo" width="220" height="34">
                </a>
                <!-- Logo End -->

                <!-- Main Menu Start -->
                <div class="collapse navbar-collapse main-menu">
                    <div class="nav-menu-wrapper">
                        <ul class="navbar-nav mr-auto" id="menu">
                            @php
                                $isHome = url()->current() === route('home');
                            @endphp

                            <li class="nav-item">
                                <a class="nav-link" href="{{ $isHome ? '#home' : route('home').'#home' }}">Accueil</a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link" href="{{ $isHome ? '#about' : route('home').'#about' }}">À propos</a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link" href="{{ $isHome ? '#services' : route('home').'#services' }}">Services</a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link" href="{{ $isHome ? '#products' : route('home').'#products' }}">Produits</a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link" href="{{ $isHome ? '#contact' : route('home').'#contact' }}">Contact</a>
                            </li>
                        </ul>
                    </div>


                    <!-- Header Social Box Start -->
                    <div class="header-social-box d-inline-flex">
                        <!-- Header Social Links Start -->
                        <div class="header-social-links">
                            <ul>
                                <li><a href="https://wa.me/243995893713" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a></li>
                                <li><a href="tel:+243995893713" aria-label="Appeler"><i class="fa-solid fa-phone"></i></a></li>
                                <li><a href="mailto:info@mashaallahbusinesssarlu.com" aria-label="E-mail"><i class="fa-solid fa-envelope"></i></a></li>
                            </ul>
                        </div>
                        <!-- Header Social Links End -->
                    </div>
                    <!-- Header Social Box End -->
                </div>
                <!-- Main Menu End -->
                <div class="navbar-toggle"></div>
            </div>
        </nav>
        <div class="responsive-menu"></div>
    </div>
</header>
<!-- Header End -->
