@php
    $cartCount = app(\App\Services\Cart::class)->count();
@endphp
<div class="nav">
    <a href="{{ route('home') }}" class="nav-brand link">
        <img src="{{ asset('images/brand/charte-3/logo-seal.png') }}" alt="Les Éditions du Sapeur">
        <div class="wordmark">
            <div>LES ÉDITIONS</div>
            <div>DU <span class="brique">SAPEUR</span></div>
        </div>
    </a>
    <div class="nav-links">
        <a href="{{ route('home') }}" class="link @if(request()->routeIs('home')) active @endif">Accueil</a>
        <a href="{{ route('catalogue') }}" class="link @if(request()->routeIs('catalogue') || request()->routeIs('book.show')) active @endif">Catalogue</a>
        <a href="{{ route('blog.index') }}" class="link @if(request()->routeIs('blog.*')) active @endif">Blog</a>
        <a href="{{ route('apropos') }}" class="link @if(request()->routeIs('apropos')) active @endif">À propos</a>
        <a href="{{ route('contact') }}" class="link @if(request()->routeIs('contact')) active @endif">Contact</a>
        @auth
            <a href="{{ route('manuscrit.show') }}" class="link @if(request()->routeIs('manuscrit.show')) active @endif">Envoyer un manuscrit</a>
        @endauth
        <span class="sep"></span>
        <a href="{{ auth()->check() ? route('compte') : route('login') }}" class="link">{{ auth()->check() ? 'Mon compte' : 'Connexion' }}</a>
        <a href="{{ route('panier') }}" class="nav-cart link">Panier{{ $cartCount > 0 ? " ({$cartCount})" : '' }}</a>
    </div>
</div>
