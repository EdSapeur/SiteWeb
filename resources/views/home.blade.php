@extends('layouts.app')

@section('content')
<div style="display:grid; grid-template-columns:1.1fr 0.9fr; gap:64px; align-items:center; padding:88px 56px; max-width:1300px; margin:0 auto;" class="grid-2">
    <div style="display:flex; flex-direction:column; gap:26px;">
        <div style="font-size:12px; font-weight:700; letter-spacing:0.14em; text-transform:uppercase; color:var(--orange);">Maison d'édition indépendante</div>
        <div style="display:flex; align-items:center; gap:24px;">
            <img src="{{ asset('images/brand/charte-3/logo-hero-transparent.png') }}" alt="Les Éditions du Sapeur" style="height:126px; width:auto; object-fit:contain; flex-shrink:0;">
            <div class="serif" style="font-weight:900; font-size:58px; line-height:1.08;">L'imaginaire<br>prend racine.</div>
        </div>
        <div style="display:flex; gap:18px; margin-top:8px;">
            <a href="{{ route('catalogue') }}" class="btn btn-primary">Le catalogue</a>
        </div>
    </div>
    <div class="book-grid" style="grid-template-columns:repeat(3, 1fr);">
        @foreach ($heroBooks as $i => $book)
            <a href="{{ route('book.show', $book) }}" class="link" style="@if($i !== 1) transform:translateY(28px); @endif">
                <x-cover :path="$book->cover_path" placeholder="Couverture" />
            </a>
        @endforeach
    </div>
</div>

@if ($upcomingBooks->isNotEmpty())
<div class="container" style="padding:0 56px 48px; max-width:1300px; margin:0 auto; display:flex; justify-content:flex-end;">
    <div style="width:100%; max-width:380px; border:1px solid var(--line); padding:28px;">
        <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange); margin-bottom:20px;">Les prochaines sorties</div>
        <div style="display:flex; flex-direction:column; gap:20px;">
            @foreach ($upcomingBooks as $book)
                <a href="{{ route('book.show', $book) }}" class="link" style="display:flex; gap:14px; align-items:flex-start; color:var(--ink);">
                    <div style="width:56px; flex:none;">
                        <x-cover :path="$book->cover_path" placeholder="Couverture" :flex="true" />
                    </div>
                    <div>
                        <div class="serif" style="font-weight:700; font-size:15px; line-height:1.3;">{{ $book->title }}</div>
                        @if ($book->author)
                            <div style="font-size:12px; color:var(--gray-600); margin-top:2px;">{{ $book->author }}</div>
                        @endif
                        <div style="font-size:12px; color:var(--orange); font-weight:600; margin-top:4px;">{{ $book->release_date->translatedFormat('d F Y') }}</div>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</div>
@endif

@if ($activePromoCode)
<div class="container" style="padding:0 56px 40px; max-width:1300px; margin:0 auto;">
    <div style="display:flex; align-items:center; justify-content:space-between; gap:20px; flex-wrap:wrap; padding:20px 28px; background:#F2C94C1F; border:1px solid #F2C94C60;">
        <div style="font-size:14px; color:var(--gray-700); line-height:1.6;">
            🎁 Vous avez un code promo : <strong style="letter-spacing:0.06em;">{{ $activePromoCode->code }}</strong> (−{{ rtrim(rtrim(number_format($activePromoCode->percent_off, 2), '0'), '.') }} %), valable jusqu'au {{ $activePromoCode->valid_until->format('d/m/Y') }}.
        </div>
        <a href="{{ route('catalogue') }}" class="btn btn-outline btn-small link">En profiter</a>
    </div>
</div>
@endif

@if ($latestPost)
<div class="container" style="padding:0 56px 72px; max-width:1300px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:baseline; margin-bottom:24px;">
        <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange);">Blog</div>
        <a href="{{ route('blog.index') }}" class="link" style="font-size:13px; color:var(--gray-600); font-weight:600;">Tous les articles →</a>
    </div>
    <a href="{{ route('blog.show', $latestPost) }}" class="link" style="display:flex; gap:32px; align-items:center; border:1px solid var(--line); padding:28px;">
        @if ($latestPost->image_path)
            <div style="width:260px; flex:none;">
                <x-blog-thumb :path="$latestPost->image_path" :label="$latestPost->title" aspect="4 / 3" />
            </div>
        @endif
        <div>
            <div style="font-size:12px; color:var(--gray-500); margin-bottom:8px;">{{ $latestPost->publish_at->translatedFormat('d F Y') }}</div>
            <div class="serif" style="font-weight:700; font-size:26px; margin-bottom:10px; color:var(--ink);">{{ $latestPost->title }}</div>
            <div style="font-size:15px; color:var(--gray-700); line-height:1.6;">{{ $latestPost->excerpt() }}</div>
        </div>
    </a>
</div>
@endif

<div style="background:var(--ink); color:var(--cream); padding:56px; text-align:center;">
    <div class="serif" style="font-style:italic; font-size:26px; max-width:700px; margin:0 auto;">"L'imaginaire prend racine."</div>
</div>

<div class="container" style="padding:72px 56px 0; max-width:820px; margin:0 auto; text-align:center;">
    <div class="serif" style="font-weight:700; font-size:26px; margin-bottom:22px;">Éclectique par nature. Captivant par principe.</div>
    <p style="font-size:16px; line-height:1.7; margin-bottom:18px;">Des intrigues denses, des thématiques inattendues et une liberté de ton totale : bienvenue dans le catalogue des Éditions du Sapeur. Chaque roman propose une immersion différente, avec pour seule règle de ne jamais vous laisser indifférent.</p>
    <p style="font-size:16px; line-height:1.7;">Prenez le temps de feuilleter, découvrez les univers et trouvez le récit qui accompagnera vos prochaines nuits blanches.</p>
</div>

<div class="container" style="padding:56px 56px 96px;">
    <div class="serif" style="font-weight:700; font-size:28px; margin-bottom:36px;">Le catalogue complet</div>
    <div class="book-grid cols-5">
        @foreach ($books as $book)
            <x-book-card :book="$book" />
        @endforeach
    </div>
</div>
@endsection
