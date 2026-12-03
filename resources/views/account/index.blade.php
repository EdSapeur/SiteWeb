@extends('layouts.app')

@section('title', 'Mon compte — Les Éditions du Sapeur')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <div style="display:flex; align-items:flex-end; justify-content:space-between; gap:24px; flex-wrap:wrap;">
        <div>
            <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange); margin-bottom:14px;">Espace client</div>
            <div class="serif" style="font-weight:900; font-size:42px;">Bonjour, {{ auth()->user()->name }}</div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="link" style="font-size:12px; font-weight:600; letter-spacing:0.06em; text-transform:uppercase; color:var(--gray-600); background:none; border:none; cursor:pointer;">Déconnexion</button>
        </form>
    </div>

    @unless (auth()->user()->hasVerifiedEmail())
        <div style="display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; margin-top:28px; padding:16px 20px; background:#C97A2612; border:1px solid #C97A2640;">
            <span style="font-size:14px; color:var(--ink);">Votre adresse e-mail n'est pas encore confirmée — vous ne pourrez pas passer commande tant que ce n'est pas fait.</span>
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="link" style="font-size:12px; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; color:var(--orange); background:none; border:none; cursor:pointer;">Renvoyer l'e-mail</button>
            </form>
        </div>
    @endunless

    <div class="tabs">
        <a href="{{ route('compte', ['tab' => 'profil']) }}" class="tab link @if($tab === 'profil') active @endif">Profil</a>
        <a href="{{ route('compte', ['tab' => 'adresses']) }}" class="tab link @if($tab === 'adresses') active @endif">Adresses</a>
        <a href="{{ route('compte', ['tab' => 'commandes']) }}" class="tab link @if($tab === 'commandes') active @endif">Mes commandes</a>
        <a href="{{ route('compte', ['tab' => 'fidelite']) }}" class="tab link @if($tab === 'fidelite') active @endif">Fidélité</a>
    </div>

    @if ($tab === 'profil')
        <form method="POST" action="{{ route('compte.profil') }}" style="display:flex; flex-direction:column; gap:16px; max-width:520px;">
            @csrf
            @error('email')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
            <input name="name" value="{{ old('name', auth()->user()->name) }}" class="field" placeholder="Nom complet">
            <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" class="field" placeholder="Email">
            <div>
                <input type="tel" name="phone" value="{{ old('phone', auth()->user()->phone) }}" class="field" placeholder="Téléphone (facultatif, obligatoire et à valider pour une livraison à domicile)">
                @if (auth()->user()->phone)
                    <div style="margin-top:8px;">
                        @if (auth()->user()->phone_verified_at)
                            <span style="font-size:11px; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; color:#fff; background:var(--green); padding:4px 10px;">Téléphone validé</span>
                        @else
                            <a href="{{ route('compte.telephone.valider') }}" class="btn btn-outline" style="font-size:12px; padding:6px 14px;">À valider</a>
                        @endif
                    </div>
                @endif
            </div>
            <div>
                <label for="birth_date" style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:6px;">Date de naissance (facultatif)</label>
                <input type="date" id="birth_date" name="birth_date" value="{{ old('birth_date', auth()->user()->birth_date?->format('Y-m-d')) }}" class="field">
                <div style="font-size:12px; color:var(--gray-500); margin-top:6px;">Si vous la renseignez, vous recevrez un petit cadeau pour votre anniversaire — <a href="https://www.leseditionsdusapeur.fr/blog/votre-anniversaire-merite-une-page-a-part" class="link" style="color:var(--orange); font-weight:600;">en savoir plus</a>.</div>
            </div>
            <input type="password" name="password" class="field" placeholder="Nouveau mot de passe (laisser vide pour ne pas changer)">

            @php $phoneVerified = (bool) auth()->user()->phone_verified_at; @endphp
            <div style="margin-top:10px; display:flex; flex-direction:column; gap:14px;">
                @unless ($phoneVerified)
                    <div style="font-size:12px; color:var(--gray-600);">Les cases « Par SMS » ne sont disponibles qu'une fois votre téléphone validé.</div>
                @endunless
                {{-- Lettre d'information mensuelle : mise de côté pour le moment, inscription
                     masquée sur demande — champs cachés pour ne pas réinitialiser à "non" la
                     préférence d'un client qui l'aurait déjà activée avant ce retrait. --}}
                <input type="hidden" name="newsletter_email_opt_in" value="{{ auth()->user()->newsletter_email_opt_in ? '1' : '0' }}">
                <input type="hidden" name="newsletter_sms_opt_in" value="{{ ($phoneVerified && auth()->user()->newsletter_sms_opt_in) ? '1' : '0' }}">
                <div>
                    <div style="font-size:13px; font-weight:600; color:var(--ink); margin-bottom:8px;">Inscription aux alertes Nouveautés</div>
                    <div style="display:flex; gap:24px;">
                        <label style="display:flex; align-items:center; gap:8px; font-size:13px; color:var(--gray-700);">
                            <input type="checkbox" name="new_releases_email_opt_in" value="1" @checked(auth()->user()->new_releases_email_opt_in)>
                            <span>Par e-mail</span>
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; font-size:13px; color:var(--gray-700);">
                            <input type="checkbox" name="new_releases_sms_opt_in" value="1" @checked($phoneVerified && auth()->user()->new_releases_sms_opt_in) @disabled(! $phoneVerified)>
                            <span>Par SMS</span>
                        </label>
                    </div>
                </div>
                <div>
                    <div style="font-size:13px; font-weight:600; color:var(--ink); margin-bottom:8px;">Recevoir nos offres promotionnelles</div>
                    <div style="display:flex; gap:24px;">
                        <label style="display:flex; align-items:center; gap:8px; font-size:13px; color:var(--gray-700);">
                            <input type="checkbox" name="promo_email_opt_in" value="1" @checked(auth()->user()->promo_email_opt_in)>
                            <span>Par e-mail</span>
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; font-size:13px; color:var(--gray-700);">
                            <input type="checkbox" name="promo_sms_opt_in" value="1" @checked($phoneVerified && auth()->user()->promo_sms_opt_in) @disabled(! $phoneVerified)>
                            <span>Par SMS</span>
                        </label>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="align-self:flex-start; margin-top:10px;">Enregistrer</button>
        </form>

        <form method="POST" action="{{ route('compte.destroy') }}" onsubmit="return confirm('Supprimer définitivement votre compte et toutes vos données ?');" style="margin-top:20px;">
            @csrf
            <button type="submit" class="link" style="font-size:12px; color:var(--red); background:none; border:none; cursor:pointer; padding:0;">Supprimer mon compte et mes données (RGPD)</button>
        </form>
    @endif

    @if ($tab === 'adresses')
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; max-width:820px;" class="grid-2">
            @foreach ($addresses as $address)
                <div style="border:1px solid #11111126; padding:26px; display:flex; flex-direction:column; gap:10px;">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
                        <div style="font-size:11px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--orange);">{{ $address->label }}</div>
                        @if ($address->is_preferred)
                            <span style="font-size:10px; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; color:#fff; background:var(--orange); padding:3px 8px;">Préférée</span>
                        @endif
                    </div>
                    <div style="font-size:15px; line-height:1.7; color:var(--gray-700);">
                        {{ $address->first_name }} {{ $address->last_name }}<br>
                        {{ $address->address }}<br>
                        {{ $address->postal_code }} {{ $address->city }}
                    </div>
                    <div style="display:flex; align-items:center; gap:16px; margin-top:6px;">
                        @unless ($address->is_preferred)
                            <form method="POST" action="{{ route('compte.adresses.preferer', $address) }}">
                                @csrf
                                <button type="submit" class="link" style="font-size:12px; color:var(--orange); font-weight:600; background:none; border:none; cursor:pointer; padding:0;">Définir comme préférée</button>
                            </form>
                        @endunless
                        <form method="POST" action="{{ route('compte.adresses.destroy', $address) }}" onsubmit="return confirm('Supprimer cette adresse ?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="link" style="font-size:12px; color:var(--gray-600); background:none; border:none; cursor:pointer; padding:0;">Supprimer</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <form method="POST" action="{{ route('compte.adresses.store') }}" style="display:flex; flex-direction:column; gap:14px; max-width:480px; margin-top:32px; padding-top:32px; border-top:1px solid var(--line);">
            @csrf
            <div class="serif" style="font-weight:700; font-size:20px;">Ajouter une adresse</div>
            @error('label')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
            <input name="label" value="{{ old('label') }}" placeholder="Nom de cette adresse (ex. Maison, Bureau…)" class="field" required minlength="1">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                <input name="first_name" placeholder="Prénom" class="field" required>
                <input name="last_name" placeholder="Nom" class="field" required>
            </div>
            <input name="address" placeholder="Adresse" class="field" required>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                <input name="postal_code" placeholder="Code postal" class="field" required>
                <input name="city" placeholder="Ville" class="field" required>
            </div>
            <button type="submit" class="btn btn-outline" style="align-self:flex-start;">Ajouter</button>
        </form>
    @endif

    @if ($tab === 'commandes')
        <div style="display:flex; flex-direction:column;">
            <div class="table-row-head" style="grid-template-columns:1.1fr 1fr 0.8fr 0.9fr 0.7fr;">
                <div>Référence</div><div>Date</div><div>Total</div><div>Statut</div><div>Facture</div>
            </div>
            @forelse ($commandes as $commande)
                <div class="table-row" style="grid-template-columns:1.1fr 1fr 0.8fr 0.9fr 0.7fr;">
                    <div style="font-weight:600;">{{ $commande->ref }}</div>
                    <div style="color:var(--gray-600);">{{ $commande->date->translatedFormat('d F Y') }}</div>
                    <div>{{ eur($commande->total) }}</div>
                    <div><span class="status-pill" style="background:{{ $commande->color }};">{{ $commande->label }}</span></div>
                    <div><a href="{{ $commande->invoiceUrl }}" class="link" style="font-size:12px; color:var(--orange); font-weight:600;">PDF ↓</a></div>
                </div>
            @empty
                <p style="color:var(--gray-600); padding-top:24px;">Vous n'avez pas encore passé commande.</p>
            @endforelse
        </div>
    @endif

    @if ($tab === 'fidelite')
        <div style="display:flex; align-items:center; gap:12px; margin-top:8px;">
            <img src="{{ asset('images/brand/sap-mascot.png') }}" alt="SAP" class="sap-icon" style="height:44px; width:44px;">
            <div class="serif" style="font-weight:900; font-size:36px;">{{ auth()->user()->sap_balance }} SAP</div>
        </div>
        <p style="font-size:14px; line-height:1.7; color:var(--gray-700); max-width:560px; margin-top:14px;">
            Vous gagnez 1 SAP tous les 10 € payés sur vos commandes. Dès que vous avez {{ $sapRedeemCost }} SAP, échangez-les contre un bon de réduction de 5 %, valable 30 jours à partir de sa création — vous pouvez cumuler plusieurs bons actifs en même temps.
        </p>

        <form method="POST" action="{{ route('compte.fidelite.echanger') }}" style="margin-top:20px;">
            @csrf
            <button type="submit" class="btn btn-primary" @disabled(auth()->user()->sap_balance < $sapRedeemCost)>
                Échanger {{ $sapRedeemCost }} <img src="{{ asset('images/brand/sap-mascot.png') }}" alt="SAP" class="sap-icon"> SAP contre un bon de -5 %
            </button>
            @if (auth()->user()->sap_balance < $sapRedeemCost)
                <div style="font-size:12px; color:var(--gray-600); margin-top:8px;">Il vous manque {{ $sapRedeemCost - auth()->user()->sap_balance }} SAP.</div>
            @endif
        </form>

        <div class="serif" style="font-weight:700; font-size:20px; margin-top:40px; margin-bottom:16px;">Mes bons actifs</div>
        <div style="display:flex; flex-direction:column; gap:10px; max-width:520px;">
            @forelse ($activePromoCodes as $code)
                <div style="display:flex; justify-content:space-between; align-items:center; padding:14px 18px; border:1px solid #11111126; font-size:14px;">
                    <span style="font-weight:600; letter-spacing:0.08em;">{{ $code->code }}</span>
                    <span style="color:var(--gray-600);">−{{ rtrim(rtrim(number_format($code->percent_off, 2), '0'), '.') }} % · valable jusqu'au {{ $code->valid_until->format('d/m/Y') }}</span>
                </div>
            @empty
                <p style="color:var(--gray-600);">Aucun bon actif pour le moment.</p>
            @endforelse
        </div>
    @endif
</div>
@endsection
