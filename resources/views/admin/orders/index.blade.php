@extends('layouts.app')

@section('title', 'Commandes — Back-office')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <x-admin-header active="orders" />

    <div style="display:flex; justify-content:space-between; align-items:center; gap:20px; flex-wrap:wrap; margin:8px 0 20px;">
        <a href="{{ route('admin.sendcloud.diagnostic') }}" class="link" style="font-size:12px; color:var(--gray-600);">Diagnostic SendCloud (adresses expéditeur, codes de livraison) →</a>
        <div style="display:flex; align-items:center; gap:10px; font-size:13px; color:var(--gray-600);">
            Commandes par page :
            @foreach (\App\Http\Controllers\Admin\OrderAdminController::PER_PAGE_OPTIONS as $n)
                <a href="{{ request()->fullUrlWithQuery(['par_page' => $n, 'page' => 1]) }}" class="link" style="font-weight:{{ $perPage === $n ? '700' : '400' }}; color:{{ $perPage === $n ? 'var(--orange)' : 'var(--gray-600)' }};">{{ $n }}</a>
            @endforeach
        </div>
    </div>

    <form method="GET" action="{{ route('admin.orders.index') }}" style="display:flex; align-items:flex-end; gap:12px; flex-wrap:wrap; margin-bottom:24px;">
        <input type="hidden" name="filtre" value="1">
        @if ($perPage !== \App\Http\Controllers\Admin\OrderAdminController::PER_PAGE_OPTIONS[0])
            <input type="hidden" name="par_page" value="{{ $perPage }}">
        @endif
        <div>
            <label style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:4px;">Statuts affichés</label>
            <select name="statuts[]" multiple class="field" style="min-width:260px; height:120px;">
                @foreach (\App\Models\Order::STATUSES as $value => $label)
                    <option value="{{ $value }}" @selected(in_array($value, $selectedStatuses, true))>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-outline btn-small">Filtrer</button>
    </form>

    <div style="display:flex; flex-direction:column;">
        <div class="table-row-head" style="grid-template-columns:1fr 1fr 1.2fr 0.8fr 0.8fr 1fr 1.6fr 0.7fr;">
            <div>Référence</div><div>Date</div><div>Client</div><div>Articles</div><div>Total</div><div>Statut</div><div>Action</div><div>Facture</div>
        </div>
        @forelse ($orders as $order)
            <div class="table-row" style="grid-template-columns:1fr 1fr 1.2fr 0.8fr 0.8fr 1fr 1.6fr 0.7fr;">
                <div style="font-weight:600;">{{ $order->ref }}</div>
                <div style="color:var(--gray-600);">{{ $order->created_at->format('d/m/Y') }}</div>
                <div>{{ $order->user?->name ?? '—' }}</div>
                <div style="color:var(--gray-600);">{{ $order->items->sum('qty') }} article{{ $order->items->sum('qty') > 1 ? 's' : '' }}</div>
                <div>{{ eur($order->total) }}</div>
                <div style="display:flex; flex-direction:column; gap:6px; align-items:flex-start;">
                    <span class="status-pill" style="background:{{ $order->statusColor() }};">{{ $order->statusLabel() }}</span>
                    @if ($order->is_gift)
                        <span class="status-pill" style="background:var(--purple);" title="Coller un autocollant cache-prix sur le livre avant l'envoi">🎁 Pour offrir</span>
                    @endif
                </div>
                <div style="display:flex; flex-wrap:wrap; gap:8px;">
                    @if ($order->canBeShipped())
                        <a href="{{ route('admin.orders.expedier.show', $order) }}" class="btn btn-outline" style="font-size:11px; padding:5px 10px;">Expédier</a>
                    @endif
                    @if ($order->canReportLostParcel())
                        <form method="POST" action="{{ route('admin.orders.lost-parcel', $order) }}" onsubmit="return confirm('Signaler ce colis comme disparu ? Une commande de remplacement {{ $order->ref }}-R sera créée, le stock décrémenté, et un Order créé chez SendCloud pour la nouvelle étiquette.');">
                            @csrf
                            <button type="submit" class="btn btn-outline" style="font-size:11px; padding:5px 10px; color:var(--red); border-color:var(--red);">Disparu</button>
                        </form>
                    @endif
                    @if ($order->canRecordCompensation())
                        <button type="button" class="btn btn-outline" style="font-size:11px; padding:5px 10px;" onclick="document.getElementById('compensation-form-{{ $order->id }}').style.display='flex';">Indemnisation Mondial Relay</button>
                    @endif
                    @foreach ($order->availableActions() as $action => $label)
                        <form method="POST" action="{{ route('admin.orders.action', $order) }}"
                            @if (in_array($action, ['annuler', 'retour', 'annuler_cheque'])) onsubmit="return confirm('Confirmer : {{ $label }} ?');" @endif
                            @if ($action === 'sendcloud_label') onsubmit="return confirm('Créer l\'étiquette chez SendCloud ? Cette action peut être facturée.');" @endif
                            @if ($action === 'annuler_mode_livraison') onsubmit="return confirm('Annuler le mode de livraison Mondial Relay et repasser cette commande en remise en main propre ?\n\nUn Order/étiquette déjà créés chez SendCloud seront abandonnés.');" @endif>
                            @csrf
                            <input type="hidden" name="action" value="{{ $action }}">
                            <button type="submit" class="btn btn-outline" style="font-size:11px; padding:5px 10px;">{{ $label }}</button>
                        </form>
                    @endforeach
                    @if ($order->label_url)
                        <a href="{{ $order->label_url }}" target="_blank" class="btn btn-outline" style="font-size:11px; padding:5px 10px;">Étiquette</a>
                    @endif
                </div>
                <a href="{{ route('admin.orders.invoice', $order) }}" class="link" style="font-size:12px; color:var(--orange); font-weight:600;">PDF ↓</a>
            </div>
            @if ($order->message)
                <div style="padding:10px 0 20px; font-size:13px; color:var(--gray-700); line-height:1.6; border-bottom:1px solid var(--line-soft);">
                    <strong>Message du client :</strong> {{ $order->message }}
                </div>
            @endif
            @if ($order->isReplacement())
                <div style="padding:10px 0 20px; font-size:13px; color:var(--gray-700); line-height:1.6; border-bottom:1px solid var(--line-soft);">
                    <strong>Remplacement</strong> d'un colis disparu — commande d'origine : {{ $order->originalOrder->ref }}.
                </div>
            @elseif ($order->replacement)
                <div style="padding:10px 0 20px; font-size:13px; color:var(--gray-700); line-height:1.6; border-bottom:1px solid var(--line-soft);">
                    <strong>Colis disparu</strong> — remplacement {{ $order->replacement->ref }} :
                    <span class="status-pill" style="background:{{ $order->replacement->statusColor() }};">{{ $order->replacement->statusLabel() }}</span>
                    @if ($order->compensation_received_at)
                        · Indemnisation Mondial Relay reçue : {{ eur($order->compensation_amount) }} le {{ $order->compensation_received_at->format('d/m/Y') }}.
                    @endif
                </div>
            @endif
            @if ($order->canRecordCompensation())
                <form id="compensation-form-{{ $order->id }}" method="POST" action="{{ route('admin.orders.compensation', $order) }}" style="display:none; gap:12px; align-items:flex-end; padding:10px 0 20px; border-bottom:1px solid var(--line-soft);">
                    @csrf
                    <div>
                        <label style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:4px;">Montant indemnisé</label>
                        <input type="number" step="0.01" min="0" name="compensation_amount" required class="field" style="width:120px;">
                    </div>
                    <div>
                        <label style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:4px;">Date de réception</label>
                        <input type="date" name="compensation_received_at" required value="{{ now()->format('Y-m-d') }}" class="field">
                    </div>
                    <button type="submit" class="btn btn-primary btn-small">Enregistrer</button>
                </form>
            @endif
        @empty
            <p style="color:var(--gray-600); padding-top:24px;">Aucune commande pour le moment.</p>
        @endforelse
    </div>

    @if ($orders->hasPages())
        <div style="display:flex; gap:14px; margin-top:40px; justify-content:center; align-items:center;">
            @if ($orders->onFirstPage())
                <span class="btn btn-outline btn-small" style="opacity:0.4;">Précédent</span>
            @else
                <a href="{{ $orders->previousPageUrl() }}" class="btn btn-outline btn-small link">Précédent</a>
            @endif
            <span style="font-size:13px; color:var(--gray-600);">Page {{ $orders->currentPage() }} / {{ $orders->lastPage() }}</span>
            @if ($orders->hasMorePages())
                <a href="{{ $orders->nextPageUrl() }}" class="btn btn-outline btn-small link">Suivant</a>
            @else
                <span class="btn btn-outline btn-small" style="opacity:0.4;">Suivant</span>
            @endif
        </div>
    @endif
</div>
@endsection
