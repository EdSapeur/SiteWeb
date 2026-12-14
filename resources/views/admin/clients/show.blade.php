@extends('layouts.app')

@section('title', $client->name.' — Back-office')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <x-admin-header active="clients" />

    <a href="{{ route('admin.clients.index') }}" class="link" style="display:block; font-size:13px; font-weight:600; letter-spacing:0.06em; text-transform:uppercase; color:var(--gray-700); margin-bottom:28px;">← Retour aux clients</a>

    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:20px; flex-wrap:wrap; margin-bottom:36px;">
        <div>
            <div class="serif" style="font-weight:900; font-size:36px;">{{ $client->name }}</div>
            <div style="font-size:13px; color:var(--gray-600); margin-top:6px;">Client depuis {{ $client->created_at->translatedFormat('F Y') }}</div>
        </div>
        <div style="display:flex; gap:18px; align-items:center;">
            <a href="{{ route('admin.clients.export', $client) }}" class="link" style="font-size:13px; color:var(--orange); font-weight:600;">Exporter (CSV)</a>
            <form method="POST" action="{{ route('admin.clients.destroy', $client) }}" onsubmit="return confirm('Supprimer ce client et toutes ses données ?');">
                @csrf @method('DELETE')
                <button type="submit" class="link" style="font-size:13px; color:var(--red); font-weight:600; background:none; border:none; cursor:pointer; padding:0;">Supprimer (RGPD)</button>
            </form>
        </div>
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:48px; margin-bottom:48px;" class="grid-2">
        <div>
            <div style="font-size:12px; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:var(--gray-500); margin-bottom:16px;">Coordonnées</div>
            <div style="display:flex; flex-direction:column; gap:12px; font-size:14px;">
                <div><span style="color:var(--gray-500);">E-mail —</span> {{ $client->email }}</div>
                <div><span style="color:var(--gray-500);">Téléphone —</span> {{ $client->phone ?: '—' }}
                    @if ($client->phone)
                        @if ($client->phone_verified_at)
                            <span style="font-size:10px; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; color:#fff; background:var(--green); padding:2px 7px; margin-left:6px;">Validé</span>
                        @else
                            <span style="font-size:10px; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; color:#fff; background:var(--gray-500); padding:2px 7px; margin-left:6px;">Non validé</span>
                        @endif
                    @endif
                </div>
                <div><span style="color:var(--gray-500);">Date de naissance —</span> {{ $client->birth_date?->format('d/m/Y') ?: '—' }}</div>
                <div><span style="color:var(--gray-500);">SAP (fidélité) —</span> {{ $client->sap_balance }}</div>
            </div>
        </div>

        <div>
            <div style="font-size:12px; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:var(--gray-500); margin-bottom:16px;">Adresses</div>
            @if ($client->addresses->isEmpty())
                <p style="color:var(--gray-600); font-size:14px;">Aucune adresse enregistrée.</p>
            @else
                <div style="display:flex; flex-direction:column; gap:14px;">
                    @foreach ($client->addresses as $address)
                        <div style="font-size:13px; line-height:1.7; padding:14px 18px; background:#11111108;">
                            <div style="display:flex; align-items:center; gap:10px; margin-bottom:4px;">
                                <span style="font-weight:700; letter-spacing:0.04em; text-transform:uppercase; font-size:11px; color:var(--orange);">{{ $address->label }}</span>
                                @if ($address->is_preferred)
                                    <span style="font-size:10px; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; color:#fff; background:var(--orange); padding:2px 7px;">Préférée</span>
                                @endif
                            </div>
                            {{ $address->first_name }} {{ $address->last_name }}<br>
                            {{ $address->address }}<br>
                            {{ $address->postal_code }} {{ $address->city }}
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div style="margin-bottom:48px;">
        <div style="font-size:12px; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:var(--gray-500); margin-bottom:16px;">Codes promo</div>
        @if ($client->promoCodes->isEmpty() && $availablePromoCodes->isEmpty())
            <p style="color:var(--gray-600); font-size:14px;">Aucun code promo, et aucun disponible à affecter pour le moment.</p>
        @else
            @if ($client->promoCodes->isNotEmpty())
                <div style="display:flex; flex-direction:column; margin-bottom:18px;">
                    <div class="table-row-head" style="grid-template-columns:1fr 0.8fr 1fr 1fr;">
                        <div>Code</div><div>Remise</div><div>Validité</div><div>Statut</div>
                    </div>
                    @foreach ($client->promoCodes as $code)
                        <div class="table-row" style="grid-template-columns:1fr 0.8fr 1fr 1fr;">
                            <div style="font-weight:600; letter-spacing:0.05em;">{{ $code->code }}</div>
                            <div>−{{ rtrim(rtrim(number_format($code->percent_off, 2), '0'), '.') }} %</div>
                            <div style="color:var(--gray-600); font-size:13px;">{{ $code->valid_from->format('d/m/Y') }} → {{ $code->valid_until->format('d/m/Y') }}</div>
                            <div style="font-size:13px;">
                                @if ($code->used_at)
                                    <span style="color:var(--gray-600);">Utilisé le {{ $code->used_at->format('d/m/Y') }}</span>
                                @elseif ($code->isCurrentlyValid())
                                    <span style="color:var(--green); font-weight:600;">Actif</span>
                                @else
                                    <span style="color:var(--gray-500);">Expiré</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
            @if ($availablePromoCodes->isNotEmpty())
                <form method="POST" action="{{ route('admin.clients.promo.assign', $client) }}" style="display:flex; gap:8px; align-items:center;">
                    @csrf
                    <select name="promo_code_id" class="field" style="font-size:13px; padding:8px 10px; min-width:260px;" required>
                        <option value="" disabled selected>Affecter un nouveau code…</option>
                        @foreach ($availablePromoCodes as $code)
                            <option value="{{ $code->id }}">{{ $code->code }} (−{{ rtrim(rtrim(number_format($code->percent_off, 2), '0'), '.') }} %, jusqu'au {{ $code->valid_until->format('d/m/Y') }})</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-outline btn-small">Attribuer</button>
                </form>
            @endif
        @endif
    </div>

    <div style="margin-bottom:48px;">
        <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:20px; flex-wrap:wrap; margin-bottom:16px;">
            <div style="font-size:12px; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:var(--gray-500);">Commandes</div>
            @if ($commandes->total() > \App\Http\Controllers\Admin\ClientAdminController::PER_PAGE_OPTIONS[0])
                <div style="display:flex; align-items:center; gap:10px; font-size:12px; color:var(--gray-600);">
                    Par page :
                    @foreach (\App\Http\Controllers\Admin\ClientAdminController::PER_PAGE_OPTIONS as $n)
                        <a href="{{ request()->fullUrlWithQuery(['commandes_par_page' => $n, 'commandes_page' => 1]) }}" class="link" style="font-weight:{{ $commandesPerPage === $n ? '700' : '400' }}; color:{{ $commandesPerPage === $n ? 'var(--orange)' : 'var(--gray-600)' }};">{{ $n }}</a>
                    @endforeach
                </div>
            @endif
        </div>
        @if ($commandes->isEmpty())
            <p style="color:var(--gray-600); font-size:14px;">Aucune commande pour le moment.</p>
        @else
            <div style="display:flex; flex-direction:column;">
                <div class="table-row-head" style="grid-template-columns:1fr 1fr 0.8fr 0.8fr 1fr 1fr;">
                    <div>Référence</div><div>Date</div><div>Articles</div><div>Total</div><div>Statut</div><div>Destinataire</div>
                </div>
                @foreach ($commandes as $commande)
                    <div class="table-row" style="grid-template-columns:1fr 1fr 0.8fr 0.8fr 1fr 1fr;">
                        <div style="font-weight:600;">
                            <a href="{{ $commande->invoiceUrl }}" class="link" style="color:var(--ink);">{{ $commande->ref }}</a>
                        </div>
                        <div style="color:var(--gray-600);">{{ $commande->date->format('d/m/Y') }}</div>
                        <div style="color:var(--gray-600);">{{ $commande->articles }}</div>
                        <div>{{ eur($commande->total) }}</div>
                        <div><span class="status-pill" style="background:{{ $commande->color }};">{{ $commande->label }}</span></div>
                        <div style="color:var(--gray-600);">{{ $commande->recipient }}</div>
                    </div>
                @endforeach
            </div>
        @endif
        @if ($commandes->hasPages())
            <div style="display:flex; gap:14px; margin-top:24px; justify-content:center; align-items:center;">
                @if ($commandes->onFirstPage())
                    <span class="btn btn-outline btn-small" style="opacity:0.4;">Précédent</span>
                @else
                    <a href="{{ $commandes->previousPageUrl() }}" class="btn btn-outline btn-small link">Précédent</a>
                @endif
                <span style="font-size:13px; color:var(--gray-600);">Page {{ $commandes->currentPage() }} / {{ $commandes->lastPage() }}</span>
                @if ($commandes->hasMorePages())
                    <a href="{{ $commandes->nextPageUrl() }}" class="btn btn-outline btn-small link">Suivant</a>
                @else
                    <span class="btn btn-outline btn-small" style="opacity:0.4;">Suivant</span>
                @endif
            </div>
        @endif
    </div>

    <div>
        <div style="font-size:12px; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:var(--gray-500); margin-bottom:16px;">Manuscrits</div>
        @if ($client->manuscripts->isEmpty())
            <p style="color:var(--gray-600); font-size:14px;">Aucun manuscrit envoyé.</p>
        @else
            <div style="display:flex; flex-direction:column;">
                <div class="table-row-head" style="grid-template-columns:0.8fr 1.6fr 1fr 1fr 0.8fr;">
                    <div>Référence</div><div>Titre</div><div>État</div><div>Envoyé le</div><div>Fichier</div>
                </div>
                @foreach ($client->manuscripts as $manuscript)
                    <div class="table-row" style="grid-template-columns:0.8fr 1.6fr 1fr 1fr 0.8fr;">
                        <div style="font-weight:600;">{{ $manuscript->ref }}</div>
                        <div>{{ $manuscript->title }}</div>
                        <div>{{ $manuscript->statusLabel() }}</div>
                        <div style="color:var(--gray-600);">{{ $manuscript->created_at->translatedFormat('d F Y') }}</div>
                        <div>
                            @if ($manuscript->file_path)
                                <a href="{{ \Illuminate\Support\Facades\Storage::url($manuscript->file_path) }}" target="_blank" class="link" style="font-size:12px; color:var(--orange); font-weight:600;">PDF ↓</a>
                            @else
                                <span style="color:var(--gray-500); font-size:12px;">—</span>
                            @endif
                        </div>
                    </div>
                    @if ($manuscript->message)
                        <div style="padding:12px 0 20px; font-size:13px; color:var(--gray-700); line-height:1.6; border-bottom:1px solid var(--line-soft);">{{ $manuscript->message }}</div>
                    @endif
                @endforeach
            </div>
        @endif
    </div>

    <div style="margin-top:48px;">
        <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:20px; flex-wrap:wrap; margin-bottom:16px;">
            <div style="font-size:12px; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:var(--gray-500);">Connexions</div>
            @if ($loginLogs->total() > \App\Http\Controllers\Admin\ClientAdminController::PER_PAGE_OPTIONS[0])
                <div style="display:flex; align-items:center; gap:10px; font-size:12px; color:var(--gray-600);">
                    Par page :
                    @foreach (\App\Http\Controllers\Admin\ClientAdminController::PER_PAGE_OPTIONS as $n)
                        <a href="{{ request()->fullUrlWithQuery(['connexions_par_page' => $n, 'connexions_page' => 1]) }}" class="link" style="font-weight:{{ $connexionsPerPage === $n ? '700' : '400' }}; color:{{ $connexionsPerPage === $n ? 'var(--orange)' : 'var(--gray-600)' }};">{{ $n }}</a>
                    @endforeach
                </div>
            @endif
        </div>
        @if ($loginLogs->isEmpty())
            <p style="color:var(--gray-600); font-size:14px;">Ce client ne s'est jamais connecté.</p>
        @else
            <div style="display:flex; flex-direction:column;">
                <div class="table-row-head" style="grid-template-columns:1fr;">
                    <div>Date de connexion</div>
                </div>
                @foreach ($loginLogs as $loginLog)
                    <div class="table-row" style="grid-template-columns:1fr;">
                        <div style="color:var(--gray-600);">{{ $loginLog->logged_at->translatedFormat('d F Y à H:i') }}</div>
                    </div>
                @endforeach
            </div>
        @endif
        @if ($loginLogs->hasPages())
            <div style="display:flex; gap:14px; margin-top:24px; justify-content:center; align-items:center;">
                @if ($loginLogs->onFirstPage())
                    <span class="btn btn-outline btn-small" style="opacity:0.4;">Précédent</span>
                @else
                    <a href="{{ $loginLogs->previousPageUrl() }}" class="btn btn-outline btn-small link">Précédent</a>
                @endif
                <span style="font-size:13px; color:var(--gray-600);">Page {{ $loginLogs->currentPage() }} / {{ $loginLogs->lastPage() }}</span>
                @if ($loginLogs->hasMorePages())
                    <a href="{{ $loginLogs->nextPageUrl() }}" class="btn btn-outline btn-small link">Suivant</a>
                @else
                    <span class="btn btn-outline btn-small" style="opacity:0.4;">Suivant</span>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
