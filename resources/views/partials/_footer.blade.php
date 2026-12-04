<!-- Footer Start -->
<footer class="main-footer mb-footer">
    <div class="container">
        <div class="row gy-5">
            <div class="col-lg-4 col-md-12">
                <img src="{{ asset('images/logo-horizontal-white.svg').'?v=3' }}" alt="MashaAllah Business SARLU" class="mb-footer-logo" width="260" height="50" loading="lazy">
                <p class="mb-footer-text">
                    Votre quincaillerie de confiance à Lubumbashi : outils, matériaux de construction,
                    électricité, plomberie, équipements de protection et sous-traitance minière.
                </p>
            </div>

            <div class="col-lg-2 col-md-4 col-6">
                <h3 class="mb-footer-title">Navigation</h3>
                <ul class="mb-footer-links">
                    <li><a href="{{ route('home') }}#about">À propos</a></li>
                    <li><a href="{{ route('home') }}#services">Services</a></li>
                    <li><a href="{{ route('products') }}">Produits</a></li>
                    <li><a href="{{ route('home') }}#contact">Contact</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-4 col-6">
                <h3 class="mb-footer-title">Nos services</h3>
                <ul class="mb-footer-links">
                    <li>Sous-traitance minière</li>
                    <li>Fourniture d’outils & matériaux</li>
                    <li>Électricité & plomberie</li>
                    <li>Réparation & découpe</li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-4">
                <h3 class="mb-footer-title">Contact</h3>
                <ul class="mb-footer-contact">
                    <li><i class="fa-solid fa-location-dot"></i><span>Av. Kapenda (entre Des Usines et Moero), à côté du CDI — Lubumbashi</span></li>
                    <li><i class="fa-solid fa-phone"></i><a href="tel:+243995893713">+243 995 893 713</a></li>
                    <li><i class="fa-solid fa-envelope"></i><a href="mailto:info@mashaallahbusinesssarlu.com">info@mashaallahbusinesssarlu.com</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-copyright">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="footer-copyright-text">
                        <p>© {{ date('Y') }} MashaAllah Business SARLU. Tous droits réservés. Réalisé par <a href="https://youne.studio" target="_blank" rel="noopener">Youne Studio</a>.</p>
                    </div>
                </div>
                <div class="col-md-4 text-md-end">
                    <a href="{{ url('/admin') }}" class="mb-footer-admin"><i class="fa-solid fa-lock"></i> Espace gestion</a>
                </div>
            </div>
        </div>
    </div>
</footer>
<!-- Footer End -->
