@extends('layouts.app')

@section('title', 'Tableau de bord — Back-office')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <x-admin-header active="dashboard" />

    <div style="display:flex; flex-direction:column; gap:48px;">
        <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:20px;">
            <div class="card-box">
                <div style="font-size:11px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--gray-600);">CA Site</div>
                <div class="serif" style="font-weight:900; font-size:32px;">{{ eur($caSiteDuMois) }}</div>
                <div style="font-size:12px; color:var(--gray-600);">ce mois-ci</div>
            </div>
            <div class="card-box">
                <div style="font-size:11px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--gray-600);">CA Hors site</div>
                <div class="serif" style="font-weight:900; font-size:32px;">{{ eur($caHorsSiteDuMois) }}</div>
                <div style="font-size:12px; color:var(--gray-600);">ventes hors site, ce mois-ci</div>
            </div>
            <div class="card-box">
                <div style="font-size:11px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--gray-600);">CA Total</div>
                <div class="serif" style="font-weight:900; font-size:32px;">{{ eur($caDuMois) }}</div>
                @if (!is_null($evolution))
                    <div style="font-size:12px; color:{{ $evolution >= 0 ? 'var(--green)' : 'var(--red)' }};">{{ $evolution >= 0 ? '+' : '' }}{{ $evolution }} % vs mois dernier</div>
                @else
                    <div style="font-size:12px; color:var(--gray-600);">pas de comparatif</div>
                @endif
            </div>
            <div class="card-box">
                <div style="font-size:11px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--gray-600);">Indemnisations transporteur</div>
                <div class="serif" style="font-weight:900; font-size:32px;">{{ eur($caIndemnisationsDuMois) }}</div>
                <div style="font-size:12px; color:var(--gray-600);">colis disparus, ce mois-ci</div>
            </div>
            <div class="card-box">
                <div style="font-size:11px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--gray-600);">Commandes</div>
                <div class="serif" style="font-weight:900; font-size:32px;">{{ $commandesCount }}</div>
                <div style="font-size:12px; color:var(--gray-600);">depuis l'ouverture</div>
            </div>
            <div class="card-box">
                <div style="font-size:11px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--gray-600);">Exemplaires écoulés</div>
                <div class="serif" style="font-weight:900; font-size:32px;">{{ $exemplairesVendus }}</div>
                <div style="font-size:12px; color:var(--gray-600);">tous titres et canaux confondus</div>
            </div>
            <div class="card-box" style="border-color:var(--orange);">
                <div style="font-size:11px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--orange);">Alertes stock</div>
                <div class="serif" style="font-weight:900; font-size:32px; color:var(--orange);">{{ $alertesStock }}</div>
                <div style="font-size:12px; color:var(--gray-600);">titres sous le seuil</div>
            </div>
        </div>

        <div style="display:grid; grid-template-columns:1.4fr 1fr; gap:48px; align-items:start;" class="grid-2">
            <div style="display:flex; flex-direction:column; gap:20px;">
                <div class="serif" style="font-weight:700; font-size:22px;">Meilleures ventes</div>
                @forelse ($bestSellers as $b)
                    <div style="display:flex; flex-direction:column; gap:8px;">
                        <div style="display:flex; justify-content:space-between; font-size:14px;">
                            <span style="font-weight:600;">{{ $b->book?->title ?? 'Roman supprimé' }}</span>
                            <span style="color:var(--gray-600);">{{ $b->sold }} ex. · {{ eur($b->revenue) }}</span>
                        </div>
                        <div style="height:6px; background:#11111112;">
                            <div style="height:6px; background:var(--orange); width:{{ $maxSold ? round(($b->sold / $maxSold) * 100) : 0 }}%;"></div>
                        </div>
                    </div>
                @empty
                    <p style="color:var(--gray-600); font-size:14px;">Aucune vente pour le moment.</p>
                @endforelse
            </div>
            <div style="display:flex; flex-direction:column; gap:16px;">
                <div class="serif" style="font-weight:700; font-size:22px;">Codes promotionnels</div>
                <div style="font-size:13px; line-height:1.7; color:var(--gray-700);">La loi sur le prix unique du livre limite toute remise à 5 % du prix éditeur. Les codes créés ici sont automatiquement plafonnés. Le code (6 lettres) est généré automatiquement.</div>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <a href="{{ route('admin.dashboard', ['filtre' => 'tous']) }}" class="chip @if($filtre === 'tous') active @endif" style="border:none;">Tous</a>
                    <a href="{{ route('admin.dashboard', ['filtre' => 'disponibles']) }}" class="chip @if($filtre === 'disponibles') active @endif" style="border:none;">Disponibles</a>
                    <a href="{{ route('admin.dashboard', ['filtre' => 'affectes']) }}" class="chip @if($filtre === 'affectes') active @endif" style="border:none;">Affectés</a>
                    <a href="{{ route('admin.dashboard', ['filtre' => 'utilises']) }}" class="chip @if($filtre === 'utilises') active @endif" style="border:none;">Utilisés</a>
                    <a href="{{ route('admin.dashboard', ['filtre' => 'expires']) }}" class="chip @if($filtre === 'expires') active @endif" style="border:none;">Expirés</a>
                </div>
                @forelse ($promoCodes as $code)
                    <div style="display:flex; flex-direction:column; gap:4px; padding:14px 18px; border:1px solid #11111126; font-size:14px;">
                        <div style="display:flex; justify-content:space-between;">
                            <span style="font-weight:600; letter-spacing:0.08em;">{{ $code->code }}</span>
                            <span style="color:var(--gray-600);">−{{ rtrim(rtrim(number_format($code->percent_off, 2), '0'), '.') }} % · {{ $code->active ? 'actif' : 'inactif' }}</span>
                        </div>
                        <div style="font-size:12px; color:var(--gray-500);">
                            Du {{ $code->valid_from?->format('d/m/Y') }} au {{ $code->valid_until?->format('d/m/Y') }}
                            ·
                            @if ($code->used_at)
                                utilisé le {{ $code->used_at->format('d/m/Y') }} par {{ $code->user?->name ?? 'client supprimé' }}
                            @elseif ($code->user)
                                affecté à {{ $code->user->name }}
                            @else
                                non affecté
                            @endif
                        </div>
                    </div>
                @empty
                    <p style="color:var(--gray-600); font-size:14px;">Aucun code dans cette catégorie.</p>
                @endforelse
                <form method="POST" action="{{ route('admin.promo.store') }}" style="display:flex; flex-direction:column; gap:10px; margin-top:4px;">
                    @csrf
                    @error('percent_off')<div style="color:var(--red); font-size:12px;">{{ $message }}</div>@enderror
                    @error('valid_from')<div style="color:var(--red); font-size:12px;">{{ $message }}</div>@enderror
                    @error('valid_until')<div style="color:var(--red); font-size:12px;">{{ $message }}</div>@enderror
                    <div style="display:flex; gap:10px; align-items:flex-end;">
                        <label style="font-size:11px; color:var(--gray-600);">Remise (%)
                            <input name="percent_off" type="number" step="0.5" max="5" min="0.5" value="5" class="field" style="width:90px;" required>
                        </label>
                        <label style="font-size:11px; color:var(--gray-600);">Valable du
                            <input name="valid_from" type="date" value="{{ old('valid_from', now()->format('Y-m-d')) }}" class="field" required>
                        </label>
                        <label style="font-size:11px; color:var(--gray-600);">au
                            <input name="valid_until" type="date" value="{{ old('valid_until', now()->addMonth()->format('Y-m-d')) }}" class="field" required>
                        </label>
                        <button type="submit" class="btn btn-outline btn-small">Nouveau code</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
