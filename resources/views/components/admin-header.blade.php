@props(['active'])
<div style="display:flex; align-items:flex-end; justify-content:space-between; gap:24px; flex-wrap:wrap;">
    <div>
        <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange); margin-bottom:14px;">Back-office gestionnaire</div>
        <div class="serif" style="font-weight:900; font-size:42px;">Pilotage</div>
    </div>
    <form method="POST" action="{{ route('admin.logout') }}">
        @csrf
        <button type="submit" class="link" style="font-size:12px; font-weight:600; letter-spacing:0.06em; text-transform:uppercase; color:var(--gray-600); background:none; border:none; cursor:pointer;">Quitter</button>
    </form>
</div>

<div class="tabs">
    <a href="{{ route('admin.dashboard') }}" class="tab link @if($active === 'dashboard') active @endif">Tableau de bord</a>
    <a href="{{ route('admin.books.index') }}" class="tab link @if($active === 'books') active @endif">Romans &amp; stocks</a>
    <a href="{{ route('admin.orders.index') }}" class="tab link @if($active === 'orders') active @endif">Commandes</a>
    <a href="{{ route('admin.offsite-orders.index') }}" class="tab link @if($active === 'offsite-orders') active @endif">Hors site</a>
    <a href="{{ route('admin.reviews.index') }}" class="tab link @if($active === 'reviews') active @endif">Avis</a>
    <a href="{{ route('admin.clients.index') }}" class="tab link @if($active === 'clients') active @endif">Clients</a>
    <a href="{{ route('admin.connexions.index') }}" class="tab link @if($active === 'connexions') active @endif">Connexions</a>
    <a href="{{ route('admin.blog.index') }}" class="tab link @if($active === 'blog') active @endif">Blog</a>
    <a href="{{ route('admin.mediatheque.index') }}" class="tab link @if($active === 'mediatheque') active @endif">Médiathèque</a>
</div>
