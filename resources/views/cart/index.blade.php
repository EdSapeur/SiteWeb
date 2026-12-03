@extends('layouts.app')

@section('title', 'Panier — Les Éditions du Sapeur')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange); margin-bottom:14px;">Votre sélection</div>
    <div class="serif" style="font-weight:900; font-size:42px; margin-bottom:48px;">Panier</div>

    @if ($lines->isEmpty())
        <div style="display:flex; flex-direction:column; align-items:flex-start; gap:22px; padding:56px 0; border-top:1px solid var(--line);">
            <div style="font-size:17px; color:var(--gray-700);">Votre panier est vide.</div>
            <a href="{{ route('catalogue') }}" class="btn btn-primary">Parcourir le catalogue</a>
        </div>
    @else
        @php
            $freeShip = $subtotal >= \App\Services\Cart::FREE_SHIPPING_FROM;
        @endphp

        @if ($preorderBooks->isNotEmpty())
            <div style="border:1px solid #6B4E9E40; background:#6B4E9E12; color:var(--purple); font-size:13px; line-height:1.7; padding:16px 20px; margin-bottom:32px;">
                @if ($preorderBooks->count() === 1)
                    Ce panier contient un livre en précommande : « {{ $preorderBooks->first()->title }} ». Votre commande sera traitée dès la mise en disponibilité de ce livre.
                @else
                    Ce panier contient des livres en précommande : {{ $preorderBooks->pluck('title')->map(fn ($t) => '« '.$t.' »')->join(', ', ' et ') }}. Votre commande sera traitée dès la mise en disponibilité de ces livres.
                @endif
                @if ($hasAvailableBook)
                    <br>Si vous souhaitez recevoir rapidement le ou les livres disponibles, nous vous conseillons de passer deux commandes séparées.
                @endif
            </div>
        @endif

        <div style="display:grid; grid-template-columns:1fr 340px; gap:56px; align-items:start;" class="grid-2">
            <div style="display:flex; flex-direction:column;">
                @foreach ($lines as $line)
                    <div style="display:grid; grid-template-columns:78px 1fr auto; gap:24px; align-items:center; padding:24px 0; border-top:1px solid var(--line);">
                        <div class="cover" style="width:78px; margin:0;">
                            @if ($line['book']->cover_path)
                                <img src="{{ \Illuminate\Support\Facades\Storage::url($line['book']->cover_path) }}" alt="">
                            @else
                                <div class="placeholder" style="font-size:9px;">Couv.</div>
                            @endif
                        </div>
                        <div style="display:flex; flex-direction:column; gap:8px;">
                            <a href="{{ route('book.show', $line['book']) }}" class="serif link" style="font-weight:600; font-size:19px;">{{ $line['book']->title }}</a>
                            <div style="font-size:13px; color:var(--gray-600);">{{ eur($line['book']->price) }} l'unité</div>
                            <form method="POST" action="{{ route('panier.remove', $line['book']) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="link" style="font-size:12px; color:var(--red); background:none; border:none; padding:0; letter-spacing:0.04em; cursor:pointer;">Retirer</button>
                            </form>
                        </div>
                        <div style="display:flex; align-items:center; gap:22px;">
                            <div style="display:flex; align-items:center; border:1px solid #11111133;">
                                <form method="POST" action="{{ route('panier.qty', $line['book']) }}">
                                    @csrf
                                    <input type="hidden" name="delta" value="-1">
                                    <button type="submit" style="padding:9px 15px; font-size:16px; line-height:1; background:none; border:none; cursor:pointer;">−</button>
                                </form>
                                <div style="padding:9px 8px; font-size:14px; font-weight:600; min-width:22px; text-align:center;">{{ $line['qty'] }}</div>
                                <form method="POST" action="{{ route('panier.qty', $line['book']) }}">
                                    @csrf
                                    <input type="hidden" name="delta" value="1">
                                    <button type="submit" style="padding:9px 15px; font-size:16px; line-height:1; background:none; border:none; cursor:pointer;">+</button>
                                </form>
                            </div>
                            <div style="font-size:17px; font-weight:600; min-width:80px; text-align:right;">{{ eur($line['lineTotal']) }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div style="border:1px solid #11111126; padding:28px; display:flex; flex-direction:column; gap:16px;">
                <div class="serif" style="font-weight:700; font-size:20px; margin-bottom:4px;">Récapitulatif</div>
                <div style="display:flex; justify-content:space-between; font-size:14px; color:var(--gray-700);"><span>Sous-total</span><span>{{ eur($subtotal) }}</span></div>
                <div style="display:flex; justify-content:space-between; font-size:14px; color:var(--gray-700);"><span>Livraison</span><span>{{ $freeShip ? 'Offerts' : eur($shippingCost) }}</span></div>
                <div style="font-size:11px; color:var(--gray-500);">Estimation pour un envoi Mondial Relay en point relais — le retrait sur place à Lure est gratuit.</div>
                @unless ($freeShip)
                    <div style="font-size:12px; color:var(--orange); line-height:1.5;">Plus que {{ eur(\App\Services\Cart::FREE_SHIPPING_FROM - $subtotal) }} pour la livraison offerte.</div>
                @endunless
                <a href="{{ route('commande') }}" class="btn btn-primary" style="margin-top:8px;">Commander</a>
                <div style="font-size:11px; color:var(--gray-500); line-height:1.6;">Prix fixés par l'éditeur conformément à la loi Lang sur le prix unique du livre. Droit de rétractation de 14 jours.</div>
            </div>
        </div>
    @endif
</div>
@endsection
