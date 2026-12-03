@extends('layouts.app')

@section('title', 'Diagnostic SendCloud — Back-office')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <x-admin-header active="orders" />

    <div class="serif" style="font-weight:900; font-size:28px; margin:8px 0 8px;">Diagnostic SendCloud</div>
    <p style="font-size:14px; color:var(--gray-700); line-height:1.7; margin-bottom:32px; max-width:720px;">
        Cette page interroge directement l'API SendCloud (avec les identifiants OAuth2 déjà
        renseignés dans <code>.env</code>) pour vous aider à trouver les valeurs à mettre dans les
        autres réglages SendCloud. Elle ne crée ni ne modifie rien.
    </p>

    <div class="serif" style="font-weight:900; font-size:20px; margin-bottom:12px;">1. Adresses expéditeur</div>
    <p style="font-size:13px; color:var(--gray-600); margin-bottom:16px;">
        L'identifiant (<code>id</code>) de votre adresse expéditeur va dans
        <code>SENDCLOUD_SENDER_ADDRESS_ID</code>.
    </p>

    @if ($senderAddressesError)
        <div class="alert" style="white-space:pre-wrap;">{{ $senderAddressesError }}</div>
    @elseif (empty($senderAddresses))
        <p style="color:var(--gray-600); font-size:14px; margin-bottom:32px;">
            Aucune adresse expéditeur trouvée — créez-en une dans votre tableau de bord SendCloud
            (Réglages &gt; Adresses).
        </p>
    @else
        <div style="display:flex; flex-direction:column; margin-bottom:32px;">
            <div class="table-row-head" style="grid-template-columns:0.6fr 1.4fr 1fr 1fr 1fr;">
                <div>ID</div><div>Nom</div><div>Société</div><div>Code postal</div><div>Ville</div>
            </div>
            @foreach ($senderAddresses as $address)
                <div class="table-row" style="grid-template-columns:0.6fr 1.4fr 1fr 1fr 1fr;">
                    <div style="font-weight:700;">{{ $address['id'] ?? '—' }}</div>
                    <div>{{ $address['name'] ?? '—' }}</div>
                    <div>{{ $address['company_name'] ?? '—' }}</div>
                    <div>{{ $address['postal_code'] ?? '—' }}</div>
                    <div>{{ $address['city'] ?? '—' }}</div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="serif" style="font-weight:900; font-size:20px; margin-bottom:12px;">2. Intégrations</div>
    <p style="font-size:13px; color:var(--gray-600); margin-bottom:16px;">
        L'identifiant (<code>id</code>) de votre intégration (boutique/connexion API) va dans
        <code>SENDCLOUD_INTEGRATION_ID</code>. Attention : ce n'est <strong>pas</strong> le numéro
        visible dans l'URL des réglages « Marques » (<code>/v2/settings/brands/...</code>) — ce
        sont deux identifiants différents chez SendCloud.
    </p>

    @if ($integrationsError)
        <div class="alert" style="white-space:pre-wrap;">{{ $integrationsError }}</div>
    @elseif (empty($integrations))
        <p style="color:var(--gray-600); font-size:14px; margin-bottom:32px;">
            Aucune intégration trouvée — créez-en une (type « API »/« Custom ») dans votre tableau
            de bord SendCloud.
        </p>
    @else
        <div style="display:flex; flex-direction:column; margin-bottom:32px;">
            <div class="table-row-head" style="grid-template-columns:0.6fr 1.6fr 1fr 1fr;">
                <div>ID</div><div>Nom</div><div>Type</div><div>Point relais activé</div>
            </div>
            @foreach ($integrations as $integration)
                <div class="table-row" style="grid-template-columns:0.6fr 1.6fr 1fr 1fr;">
                    <div style="font-weight:700;">{{ $integration['id'] ?? '—' }}</div>
                    <div>{{ $integration['shop_name'] ?? '—' }}</div>
                    <div>{{ $integration['type'] ?? '—' }}</div>
                    <div>{{ ($integration['service_point_enabled'] ?? false) ? 'Oui' : 'Non' }}</div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="serif" style="font-weight:900; font-size:20px; margin-bottom:12px;">3. Options de livraison Mondial Relay</div>
    <p style="font-size:13px; color:var(--gray-600); margin-bottom:16px; max-width:720px;">
        Renseignez un trajet et un poids pour lister TOUTES les options de livraison Mondial Relay
        disponibles sur votre compte (point relais en boutique, casiers automatiques, et livraison à
        domicile — sans filtre, pour repérer facilement la ligne « casier »). Le <code>code</code>
        de la ligne « boutique » va dans <code>SENDCLOUD_SHIPPING_OPTION_CODE</code>
        (<code>contract.id</code> associé dans <code>SENDCLOUD_CONTRACT_ID</code>) ; le
        <code>code</code> de la ligne « casier »/« locker » va dans
        <code>SENDCLOUD_SHIPPING_OPTION_CODE_LOCKER</code> (<code>contract.id</code> associé dans
        <code>SENDCLOUD_CONTRACT_ID_LOCKER</code>) — sans ce second réglage, un client choisissant un
        casier tombe en livraison à domicile à l'adresse du casier au lieu d'y être livré.
    </p>
    <p style="font-size:13px; color:var(--gray-700); margin-bottom:16px;">
        Actuellement configuré : <code>SENDCLOUD_SHIPPING_OPTION_CODE={{ $configuredShippingOptionCode ?? '(vide)' }}</code>,
        <code>SENDCLOUD_CONTRACT_ID={{ $configuredContractId ?? '(vide)' }}</code>
    </p>

    <form method="POST" action="{{ route('admin.sendcloud.diagnostic.options') }}" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap; margin-bottom:24px;">
        @csrf
        <div>
            <label style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:4px;">Code postal expéditeur</label>
            <input name="from_postal_code" value="{{ $shippingFormValues['from_postal_code'] }}" class="field" style="width:140px;" required>
        </div>
        <div>
            <label style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:4px;">Code postal destinataire</label>
            <input name="to_postal_code" value="{{ $shippingFormValues['to_postal_code'] }}" class="field" style="width:140px;" required>
        </div>
        <div>
            <label style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:4px;">Poids (kg)</label>
            <input name="weight" type="number" step="0.01" min="0.01" value="{{ $shippingFormValues['weight'] }}" class="field" style="width:100px;" required>
        </div>
        <button type="submit" class="btn btn-primary">Rechercher</button>
    </form>

    @error('from_postal_code')<div class="alert">{{ $message }}</div>@enderror
    @error('to_postal_code')<div class="alert">{{ $message }}</div>@enderror
    @error('weight')<div class="alert">{{ $message }}</div>@enderror

    @if ($shippingOptionsError)
        <div class="alert" style="white-space:pre-wrap;">{{ $shippingOptionsError }}</div>
    @elseif ($shippingOptions !== null)
        @if (empty($shippingOptions))
            <p style="color:var(--gray-600); font-size:14px;">
                Aucune option Mondial Relay trouvée pour ce trajet — vérifiez que le contrat
                Mondial Relay est bien activé dans SendCloud.
            </p>
        @else
            @php
                $configuredCodeFound = collect($shippingOptions)->contains(fn ($o) => ($o['code'] ?? null) === $configuredShippingOptionCode);
            @endphp
            @if ($configuredShippingOptionCode && ! $configuredCodeFound)
                <div class="alert" style="white-space:pre-wrap;">Le code actuellement configuré (<strong>{{ $configuredShippingOptionCode }}</strong>) n'apparaît PAS dans cette liste. C'est très probablement la cause du tarif domicile appliqué à vos commandes : remplacez SENDCLOUD_SHIPPING_OPTION_CODE (et SENDCLOUD_CONTRACT_ID) par l'une des lignes ci-dessous où « Point relais » affiche Oui.</div>
            @endif
            <p style="font-size:12px; color:var(--gray-600); margin-bottom:12px;">
                Cette liste n'est plus filtrée : elle inclut aussi la livraison à domicile (colonne
                « Point relais » = Non) — repérez la ligne « casier »/« locker » dans la colonne
                Nom pour <code>SENDCLOUD_SHIPPING_OPTION_CODE_LOCKER</code>, et la ligne boutique
                pour <code>SENDCLOUD_SHIPPING_OPTION_CODE</code>. N'utilisez jamais une ligne où
                « Point relais » affiche Non.
            </p>
            <div style="display:flex; flex-direction:column;">
                <div class="table-row-head" style="grid-template-columns:1.4fr 1.4fr 0.8fr 0.8fr 1fr;">
                    <div>Code (à copier)</div><div>Nom</div><div>Contrat</div><div>Point relais</div><div>Prix estimé</div>
                </div>
                @foreach ($shippingOptions as $option)
                    <div class="table-row" style="grid-template-columns:1.4fr 1.4fr 0.8fr 0.8fr 1fr; @if (($option['code'] ?? null) === $configuredShippingOptionCode) background:#f4f9f4; @endif">
                        <div style="font-weight:700; font-family:monospace;">
                            {{ $option['code'] ?? '—' }}
                            @if (($option['code'] ?? null) === $configuredShippingOptionCode)
                                <span style="color:var(--green, #2a7); font-family:inherit; font-weight:600;">(configuré)</span>
                            @endif
                        </div>
                        <div>{{ $option['name'] ?? '—' }}</div>
                        <div>{{ $option['contract']['id'] ?? '—' }}</div>
                        <div>
                            @if ($option['requirements']['is_service_point_required'] ?? false)
                                <strong style="color:var(--green, #2a7);">Oui</strong>
                            @else
                                <span style="color:var(--gray-600);">Non (domicile)</span>
                            @endif
                        </div>
                        <div>
                            @if (! empty($option['quotes'][0]['price']['total']['value']))
                                {{ $option['quotes'][0]['price']['total']['value'] }} {{ $option['quotes'][0]['price']['total']['currency'] ?? '' }}
                            @else
                                —
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif

    <div class="serif" style="font-weight:900; font-size:20px; margin:40px 0 12px;">4. Recherche d'un point relais</div>
    <p style="font-size:13px; color:var(--gray-600); margin-bottom:16px; max-width:720px;">
        Vérifie si SendCloud reconnaît un point relais Mondial Relay donné (utile si « Imprimer
        étiquette » échoue avec « Service point not found »). Saisissez l'identifiant du point
        relais tel qu'affiché sur la commande (ex. <code>026698</code>) — les trois formats
        possibles (tel quel, avec et sans préfixe <code>FR-</code>) sont testés automatiquement.
    </p>

    <form method="POST" action="{{ route('admin.sendcloud.diagnostic.service-point') }}" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap; margin-bottom:24px;">
        @csrf
        <div>
            <label style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:4px;">Identifiant du point relais</label>
            <input name="relay_id" value="{{ $relayId }}" class="field" style="width:180px;" placeholder="026698" required>
        </div>
        <button type="submit" class="btn btn-primary">Rechercher</button>
    </form>

    @error('relay_id')<div class="alert">{{ $message }}</div>@enderror

    @if ($servicePointError)
        <div class="alert" style="white-space:pre-wrap;">{{ $servicePointError }}</div>
    @elseif ($servicePointResults !== null)
        <div style="display:flex; flex-direction:column;">
            <div class="table-row-head" style="grid-template-columns:1.1fr 0.7fr 1.4fr 0.9fr 0.8fr;">
                <div>Format testé</div><div>Résultat</div><div>Nom / adresse</div><div>Type</div><div>ID SendCloud</div>
            </div>
            @foreach ($servicePointResults as $variant => $result)
                <div class="table-row" style="grid-template-columns:1.1fr 0.7fr 1.4fr 0.9fr 0.8fr;">
                    <div style="font-family:monospace;">{{ $variant }}</div>
                    <div>
                        @if ($result)
                            <span style="color:var(--green, #2a7);">Trouvé</span>
                        @else
                            <span style="color:var(--gray-600);">Non trouvé</span>
                        @endif
                    </div>
                    <div>
                        @if ($result)
                            {{ $result['name'] ?? '—' }} — {{ $result['address']['city'] ?? '' }}
                            @if ($result['is_expired'] ?? false)
                                <span style="color:var(--red);">(expiré côté SendCloud)</span>
                            @endif
                        @else
                            —
                        @endif
                    </div>
                    <div style="font-family:monospace;">
                        @if ($result)
                            {{ $result['general_shop_type'] ?? '(absent)' }}
                        @else
                            —
                        @endif
                    </div>
                    <div style="font-weight:700;">{{ $result['id'] ?? '—' }}</div>
                </div>
            @endforeach
        </div>
        @if (collect($servicePointResults)->filter()->isEmpty())
            <p style="color:var(--gray-600); font-size:14px; margin-top:16px;">
                Aucun format n'est reconnu par SendCloud pour ce point relais et le transporteur
                Mondial Relay. Vérifiez que votre widget de sélection au panier utilise bien votre
                code enseigne de <strong>production</strong> (<code>MONDIAL_RELAY_BRAND</code> dans
                le <code>.env</code>) — un point choisi via le widget de test peut ne pas exister
                dans le réseau réel que SendCloud interroge. La section 5 ci-dessous permet de
                vérifier si SendCloud connaît des points relais Mondial Relay dans l'absolu.
            </p>
        @endif
    @endif

    <div class="serif" style="font-weight:900; font-size:20px; margin:40px 0 12px;">5. Points relais Mondial Relay à proximité</div>
    <p style="font-size:13px; color:var(--gray-600); margin-bottom:16px; max-width:720px;">
        Liste les points relais Mondial Relay que SendCloud connaît réellement près d'un code
        postal, indépendamment de tout identifiant précis. Sert à vérifier que SendCloud couvre
        bien Mondial Relay pour votre compte, et à comparer les identifiants qu'ils renvoient
        (colonne « Identifiant transporteur ») avec ceux choisis par vos clients au panier.
    </p>

    <form method="POST" action="{{ route('admin.sendcloud.diagnostic.nearby') }}" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap; margin-bottom:24px;">
        @csrf
        <div>
            <label style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:4px;">Code postal</label>
            <input name="postal_code" value="{{ $nearbyPostalCode }}" class="field" style="width:140px;" required>
        </div>
        <button type="submit" class="btn btn-primary">Rechercher</button>
    </form>

    @error('postal_code')<div class="alert">{{ $message }}</div>@enderror

    @if ($nearbyServicePointsError)
        <div class="alert" style="white-space:pre-wrap;">{{ $nearbyServicePointsError }}</div>
    @elseif ($nearbyServicePoints !== null)
        @if (empty($nearbyServicePoints))
            <p style="color:var(--gray-600); font-size:14px;">
                Aucun point relais Mondial Relay trouvé près de ce code postal chez SendCloud —
                ça suggère que le transporteur n'est pas correctement activé pour points relais
                dans votre compte SendCloud (contrat Mondial Relay, réglages de l'intégration).
            </p>
        @else
            <div style="display:flex; flex-direction:column;">
                <div class="table-row-head" style="grid-template-columns:0.6fr 1.4fr 1fr 0.8fr 0.9fr 0.7fr;">
                    <div>ID SendCloud</div><div>Nom</div><div>Identifiant transporteur</div><div>Ville</div><div>Type</div><div>Distance</div>
                </div>
                @foreach ($nearbyServicePoints as $point)
                    <div class="table-row" style="grid-template-columns:0.6fr 1.4fr 1fr 0.8fr 0.9fr 0.7fr;">
                        <div style="font-weight:700;">{{ $point['id'] ?? '—' }}</div>
                        <div>{{ $point['name'] ?? '—' }}</div>
                        <div style="font-family:monospace;">{{ $point['carrier_service_point_id'] ?? '—' }}</div>
                        <div>{{ $point['address']['city'] ?? '—' }}</div>
                        <div style="font-family:monospace;">{{ $point['general_shop_type'] ?? '(absent)' }}</div>
                        <div>{{ isset($point['distance']) ? number_format($point['distance'] / 1000, 1).' km' : '—' }}</div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif

    <div style="margin-top:32px;">
        <a href="{{ route('admin.orders.index') }}" class="link" style="font-size:13px; color:var(--gray-600);">← Retour aux commandes</a>
    </div>
</div>
@endsection
