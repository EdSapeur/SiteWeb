<div class="site-footer">
    <div class="top">
        <div class="serif" style="font-style:italic; font-size:22px; color:var(--gold);">"L'imaginaire prend racine."</div>
        <div class="cols">
            <div class="col">
                <div class="col-title">Boutique</div>
                <a href="{{ route('catalogue') }}">Catalogue</a>
                <a href="{{ route('panier') }}">Panier</a>
                <a href="{{ auth()->check() ? route('compte') : route('login') }}">Mon compte</a>
            </div>
            <div class="col">
                <div class="col-title">La maison</div>
                <a href="{{ route('apropos') }}">À propos</a>
                <a href="{{ route('contact') }}">Contact</a>
            </div>
            <div class="col">
                <div class="col-title">Informations</div>
                <a href="{{ route('mentions') }}">Mentions légales</a>
                <a href="{{ route('cgv') }}">CGV</a>
                <a href="{{ route('confidentialite') }}">Confidentialité</a>
            </div>
            <div class="col">
                <div class="col-title">Suivez-nous</div>
                <a href="https://www.facebook.com/profile.php?id=61594086507488" target="_blank" rel="noopener">Facebook</a>
                <a href="https://www.instagram.com/les_editions_du_sapeur/" target="_blank" rel="noopener">Instagram</a>
                <a href="https://x.com/EdSapeur" target="_blank" rel="noopener">X</a>
                <a href="https://www.linkedin.com/company/les-%C3%A9ditions-du-sapeur/" target="_blank" rel="noopener">LinkedIn</a>
            </div>
        </div>
    </div>
    <div class="bottom">
        <div>Lure, Haute-Saône</div>
        <div>www.leseditionsdusapeur.fr</div>
        @guest
            <a href="{{ route('admin.dashboard') }}">Espace gestionnaire</a>
        @endguest
    </div>
</div>
