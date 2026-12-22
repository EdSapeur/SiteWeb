@extends('layouts.app')

@section('title', 'Commandes hors site — Back-office')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <x-admin-header active="offsite-orders" />

    <p style="font-size:14px; color:var(--gray-700); line-height:1.7; max-width:760px; margin:8px 0 28px;">
        Ventes ou dons effectués en dehors du site (dédicace, salon, cadeau à un proche…) : le stock est
        décompté comme pour une vraie commande, et une vente compte dans le chiffre d'affaires et les
        statistiques du tableau de bord.
    </p>

    <div style="display:flex; justify-content:space-between; align-items:center; gap:20px; flex-wrap:wrap; margin-bottom:28px;">
        <a href="{{ route('admin.offsite-orders.create') }}" class="btn btn-primary">+ Nouvelle commande hors site</a>
        <div style="display:flex; align-items:center; gap:18px; flex-wrap:wrap;">
            <div style="display:flex; gap:8px;">
                <a href="{{ request()->fullUrlWithQuery(['filtre' => 'tous', 'page' => 1]) }}" class="chip @if($filtre === 'tous') active @endif" style="border:none;">Toutes</a>
                <a href="{{ request()->fullUrlWithQuery(['filtre' => 'non_rattachees', 'page' => 1]) }}" class="chip @if($filtre === 'non_rattachees') active @endif" style="border:none;">Non rattachées</a>
            </div>
            <div style="display:flex; gap:8px;">
                <a href="{{ request()->fullUrlWithQuery(['paiement' => 'tous', 'page' => 1]) }}" class="chip @if($paiement === 'tous') active @endif" style="border:none;">Tous</a>
                <a href="{{ request()->fullUrlWithQuery(['paiement' => 'offerte', 'page' => 1]) }}" class="chip @if($paiement === 'offerte') active @endif" style="border:none;">Offert</a>
                <a href="{{ request()->fullUrlWithQuery(['paiement' => 'cb', 'page' => 1]) }}" class="chip @if($paiement === 'cb') active @endif" style="border:none;">CB</a>
                <a href="{{ request()->fullUrlWithQuery(['paiement' => 'especes', 'page' => 1]) }}" class="chip @if($paiement === 'especes') active @endif" style="border:none;">Espèce</a>
                <a href="{{ request()->fullUrlWithQuery(['paiement' => 'cheque', 'page' => 1]) }}" class="chip @if($paiement === 'cheque') active @endif" style="border:none;">Autre</a>
            </div>
            <div style="display:flex; align-items:center; gap:10px; font-size:13px; color:var(--gray-600);">
                Par page :
                @foreach (\App\Http\Controllers\Admin\OffsiteOrderAdminController::PER_PAGE_OPTIONS as $n)
                    <a href="{{ request()->fullUrlWithQuery(['par_page' => $n, 'page' => 1]) }}" class="link" style="font-weight:{{ $perPage === $n ? '700' : '400' }}; color:{{ $perPage === $n ? 'var(--orange)' : 'var(--gray-600)' }};">{{ $n }}</a>
                @endforeach
            </div>
        </div>
    </div>

    <div style="display:flex; flex-direction:column;">
        <div class="table-row-head" style="grid-template-columns:0.9fr 0.8fr 0.7fr 1.3fr 0.9fr 0.8fr 1.3fr;">
            <div>Référence</div><div>Date</div><div>Nature</div><div>Destinataire</div><div>Total</div><div>SAP</div><div>Actions</div>
        </div>
        @forelse ($offsiteOrders as $o)
            <div class="table-row" style="grid-template-columns:0.9fr 0.8fr 0.7fr 1.3fr 0.9fr 0.8fr 1.3fr;">
                <div style="font-weight:600;">{{ $o->ref }}</div>
                <div style="color:var(--gray-600);">{{ $o->date->format('d/m/Y') }}</div>
                <div>
                    <span class="status-pill" style="background:{{ $o->nature === 'payee' ? 'var(--blue)' : 'var(--purple)' }};">{{ $o->natureLabel() }}</span>
                </div>
                <div>
                    {{ $o->recipientName() }}
                    @if ($o->user)
                        <div style="font-size:11px; color:var(--green); font-weight:600;">Rattachée — <a href="{{ route('admin.clients.show', $o->user) }}" class="link" style="color:var(--green);">{{ $o->user->name }}</a></div>
                    @else
                        <div style="font-size:11px; color:var(--gray-500);">Non rattachée</div>
                    @endif
                </div>
                <div>{{ eur($o->total) }}</div>
                <div>{{ $o->sap_awarded_at ? $o->sap_awarded : '—' }}</div>
                <div style="display:flex; flex-wrap:wrap; gap:8px;">
                    <a href="{{ route('admin.offsite-orders.link.show', $o) }}" class="btn btn-outline" style="font-size:11px; padding:5px 10px;">{{ $o->user ? 'Changer' : 'Rattacher' }}</a>
                    <a href="{{ route('admin.offsite-orders.edit', $o) }}" class="btn btn-outline" style="font-size:11px; padding:5px 10px;">Modifier</a>
                    <a href="{{ route('admin.offsite-orders.invoice', $o) }}" class="link" style="font-size:12px; color:var(--orange); font-weight:600; align-self:center;">PDF ↓</a>
                    <form method="POST" action="{{ route('admin.offsite-orders.destroy', $o) }}" onsubmit="return confirm('Supprimer cette commande hors site ? Le stock sera restitué.');">
                        @csrf @method('DELETE')
                        <button type="submit" class="link" style="font-size:12px; color:var(--red); font-weight:600; background:none; border:none; cursor:pointer; padding:0;">Supprimer</button>
                    </form>
                </div>
            </div>
        @empty
            <p style="color:var(--gray-600); padding-top:24px;">Aucune commande hors site pour le moment.</p>
        @endforelse
    </div>

    @if ($offsiteOrders->hasPages())
        <div style="display:flex; gap:14px; margin-top:40px; justify-content:center; align-items:center;">
            @if ($offsiteOrders->onFirstPage())
                <span class="btn btn-outline btn-small" style="opacity:0.4;">Précédent</span>
            @else
                <a href="{{ $offsiteOrders->previousPageUrl() }}" class="btn btn-outline btn-small link">Précédent</a>
            @endif
            <span style="font-size:13px; color:var(--gray-600);">Page {{ $offsiteOrders->currentPage() }} / {{ $offsiteOrders->lastPage() }}</span>
            @if ($offsiteOrders->hasMorePages())
                <a href="{{ $offsiteOrders->nextPageUrl() }}" class="btn btn-outline btn-small link">Suivant</a>
            @else
                <span class="btn btn-outline btn-small" style="opacity:0.4;">Suivant</span>
            @endif
        </div>
    @endif
</div>
@endsection
