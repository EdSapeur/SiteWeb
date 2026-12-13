@extends('layouts.app')

@section('title', 'Commande — Les Éditions du Sapeur')

@section('content')
<div class="container" style="padding:72px 56px 96px;">

@if ($step === 4)
    <div style="display:flex; flex-direction:column; align-items:flex-start; gap:22px; max-width:620px;">
        <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--green);">Commande confirmée</div>
        <div class="serif" style="font-weight:900; font-size:42px; line-height:1.2;">Merci pour votre commande.</div>
        <div style="font-size:16px; line-height:1.8; color:var(--gray-700);">Un email de confirmation vient de vous être envoyé, avec le récapitulatif et votre facture. Vous recevrez un second email à l'expédition, accompagné du numéro de suivi.</div>
        @if ($order)
            <div style="font-size:14px; color:var(--gray-600); padding:16px 20px; border:1px solid #11111126;">Référence de commande · {{ $order->ref }}</div>
        @endif
        @if ($order && $order->payment_method === 'cheque')
            <div style="font-size:13px; color:var(--gray-700); line-height:1.9; padding:16px 20px; background:#F2C94C1F; border:1px solid #F2C94C60;">
                <strong>Règlement par chèque</strong><br>
                Merci de libeller votre chèque du <strong>montant total de la commande, frais de livraison inclus, soit {{ eur($order->total) }}</strong> ({{ eur($order->subtotal) }} + {{ $order->shipping_cost > 0 ? eur($order->shipping_cost).' de livraison' : 'livraison offerte' }}{{ $order->discount > 0 ? ' − '.eur($order->discount).' de remise' : '' }}), à l'ordre de « Les Éditions du Sapeur », à envoyer à l'adresse suivante :<br>
                <strong>Les Éditions du Sapeur — 41 rue Jean Jaurès — 70200 Lure</strong><br><br>
                Votre commande sera mise en livraison dès réception et encaissement du chèque. Passé un délai d'un mois sans réception, elle sera automatiquement annulée.
            </div>
        @endif
        <a href="{{ route('home') }}" class="btn btn-primary">Retour à l'accueil</a>
    </div>
@else
    <div style="display:flex; gap:40px; align-items:center; margin-bottom:48px; flex-wrap:wrap;">
        <div class="step @if($step === 1) active @endif"><span class="step-num @if($step >= 1) done @endif">1</span> Livraison</div>
        <div class="step @if($step === 2) active @endif"><span class="step-num @if($step >= 2) done @endif">2</span> Paiement</div>
        <div class="step @if($step === 3) active @endif"><span class="step-num @if($step >= 3) done @endif">3</span> Récapitulatif</div>
    </div>

    <div style="display:grid; grid-template-columns:1fr 340px; gap:56px; align-items:start;" class="grid-2">
        <div style="display:flex; flex-direction:column; gap:24px;">

            @if ($step === 1)
                <form method="POST" action="{{ route('commande.livraison') }}" style="display:flex; flex-direction:column; gap:24px;">
                    @csrf
                    @error('shipping_method')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
                    @error('relay_id')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
                    @error('address_id')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
                    @error('phone')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror

                    <div class="serif" style="font-weight:700; font-size:26px;">Mode de livraison</div>
                    <div style="display:flex; flex-direction:column; gap:12px;">
                        @foreach ($shippingOptions as $id => $opt)
                            <label class="option-row @if($shippingId === $id) selected @endif">
                                <div style="display:flex; align-items:center; gap:14px;">
                                    <input type="radio" name="shipping_method" value="{{ $id }}" data-needs-relay="{{ $id === 'mondial' ? '1' : '0' }}" data-needs-address="{{ $id === 'domicile' ? '1' : '0' }}" @checked($shippingId === $id) style="display:none;">
                                    <span class="option-dot @if($shippingId === $id) selected @endif"></span>
                                    <div>
                                        <div style="font-size:15px; font-weight:600;">{{ $opt['label'] }}</div>
                                        <div style="font-size:12px; color:var(--gray-600); margin-top:3px;">{{ $opt['delay'] }}</div>
                                    </div>
                                </div>
                                <div style="font-size:14px; font-weight:600;">{{ $shippingCosts[$id] == 0 ? 'Gratuit' : eur($shippingCosts[$id]) }}</div>
                            </label>
                        @endforeach
                    </div>

                    <div id="relay-block" style="display:flex; flex-direction:column; gap:14px;">
                        <div class="serif" style="font-weight:700; font-size:22px; margin-top:4px;">Choisissez votre point relais</div>
                        <div id="mr-widget"></div>
                        <div id="relay-selected" style="font-size:13px; color:var(--gray-700); padding:12px 16px; background:#11111108; @if(! $relay) display:none; @endif">
                            Point relais sélectionné : <strong id="relay-selected-name">{{ $relay['relay_name'] ?? '' }}</strong><br>
                            <span id="relay-selected-address">{{ $relay['address'] ?? '' }}, {{ $relay['postal_code'] ?? '' }} {{ $relay['city'] ?? '' }}</span>
                        </div>
                        <input type="hidden" name="relay_id" id="relay_id" value="{{ $relay['relay_id'] ?? '' }}">
                        <input type="hidden" name="relay_name" id="relay_name" value="{{ $relay['relay_name'] ?? '' }}">
                        <input type="hidden" name="relay_address" id="relay_address" value="{{ $relay['address'] ?? '' }}">
                        <input type="hidden" name="relay_postal_code" id="relay_postal_code" value="{{ $relay['postal_code'] ?? '' }}">
                        <input type="hidden" name="relay_city" id="relay_city" value="{{ $relay['city'] ?? '' }}">
                    </div>

                    <div id="address-block" style="display:flex; flex-direction:column; gap:14px;">
                        <div class="serif" style="font-weight:700; font-size:22px; margin-top:4px;">Choisissez votre adresse de livraison</div>
                        @if ($addresses->isEmpty())
                            <div style="font-size:13px; color:var(--gray-700); line-height:1.7; padding:16px 20px; background:#11111108;">
                                Vous n'avez pas encore d'adresse enregistrée.
                                <a href="{{ route('compte', ['tab' => 'adresses']) }}" target="_blank" class="link" style="color:var(--orange); font-weight:600;">Ajoutez-en une depuis votre compte</a>,
                                puis revenez ici pour continuer.
                            </div>
                        @else
                            @php
                                $selectedAddressId = old('address_id', $shippingAddress['address_id'] ?? $addresses->firstWhere('is_preferred', true)?->id ?? $addresses->first()?->id);
                            @endphp
                            <div style="display:flex; flex-direction:column; gap:10px;">
                                @foreach ($addresses as $address)
                                    <label class="option-row @if((int) $selectedAddressId === $address->id) selected @endif">
                                        <div style="display:flex; align-items:center; gap:14px;">
                                            <input type="radio" name="address_id" value="{{ $address->id }}" @checked((int) $selectedAddressId === $address->id) style="display:none;">
                                            <span class="option-dot @if((int) $selectedAddressId === $address->id) selected @endif"></span>
                                            <div>
                                                <div style="font-size:15px; font-weight:600;">{{ $address->label }}</div>
                                                <div style="font-size:12px; color:var(--gray-600); margin-top:3px;">{{ $address->first_name }} {{ $address->last_name }} — {{ $address->address }}, {{ $address->postal_code }} {{ $address->city }}</div>
                                            </div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                            <a href="{{ route('compte', ['tab' => 'adresses']) }}" target="_blank" class="link" style="font-size:13px; color:var(--orange); font-weight:600;">Ajouter une autre adresse</a>
                        @endif

                        @unless (auth()->user()->phone)
                            <div style="font-size:13px; color:var(--gray-700); line-height:1.7; padding:16px 20px; background:#11111108;">
                                Un numéro de téléphone est nécessaire pour la livraison à domicile (le transporteur en a besoin pour prévenir avant la livraison).
                                <a href="{{ route('compte', ['tab' => 'profil']) }}" target="_blank" class="link" style="color:var(--orange); font-weight:600;">Ajoutez-en un depuis votre compte</a>,
                                puis revenez ici pour continuer.
                            </div>
                        @else
                            @unless (auth()->user()->phone_verified_at)
                                <div style="font-size:13px; color:var(--gray-700); line-height:1.7; padding:16px 20px; background:#11111108;">
                                    Votre numéro de téléphone n'est pas encore validé — nécessaire pour la livraison à domicile.
                                    <a href="{{ route('compte.telephone.valider') }}" target="_blank" class="link" style="color:var(--orange); font-weight:600;">Validez-le depuis votre compte</a>,
                                    puis revenez ici pour continuer.
                                </div>
                            @endunless
                        @endunless
                    </div>

                    <div style="display:flex; gap:14px; margin-top:12px;">
                        <a href="{{ route('panier') }}" class="btn btn-outline">Retour</a>
                        <button type="submit" class="btn btn-primary">Continuer</button>
                    </div>
                </form>
            @endif

            @if ($step === 2)
                <form method="POST" action="{{ route('commande.paiement') }}" style="display:flex; flex-direction:column; gap:24px;">
                    @csrf
                    @error('payment_method')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
                    <div class="serif" style="font-weight:700; font-size:26px;">Paiement</div>
                    <div style="display:flex; flex-direction:column; gap:12px;">
                        <label class="option-row @if($paymentId === 'payplug') selected @endif">
                            <div style="display:flex; align-items:center; gap:14px;">
                                <input type="radio" name="payment_method" value="payplug" @checked($paymentId === 'payplug') style="display:none;">
                                <span class="option-dot @if($paymentId === 'payplug') selected @endif"></span>
                                <div><div style="font-size:15px; font-weight:600;">Carte bancaire</div><div style="font-size:12px; color:var(--gray-600); margin-top:3px;">Paiement sécurisé par carte, via PayPlug</div></div>
                            </div>
                        </label>
                        @if ($shippingId === 'retrait')
                            <label class="option-row @if($paymentId === 'sur_place') selected @endif">
                                <div style="display:flex; align-items:center; gap:14px;">
                                    <input type="radio" name="payment_method" value="sur_place" @checked($paymentId === 'sur_place') style="display:none;">
                                    <span class="option-dot @if($paymentId === 'sur_place') selected @endif"></span>
                                    <div><div style="font-size:15px; font-weight:600;">Retrait et règlement sur place</div><div style="font-size:12px; color:var(--gray-600); margin-top:3px;">À Lure, sur rendez-vous — dédicace possible</div></div>
                                </div>
                            </label>
                        @endif
                        <label class="option-row @if($paymentId === 'cheque') selected @endif">
                            <div style="display:flex; align-items:center; gap:14px;">
                                <input type="radio" name="payment_method" value="cheque" @checked($paymentId === 'cheque') style="display:none;">
                                <span class="option-dot @if($paymentId === 'cheque') selected @endif"></span>
                                <div><div style="font-size:15px; font-weight:600;">Règlement par chèque</div><div style="font-size:12px; color:var(--gray-600); margin-top:3px;">Envoi par courrier — commande mise en préparation à réception</div></div>
                            </div>
                        </label>
                    </div>
                    <div style="font-size:12px; color:var(--gray-500); line-height:1.7; padding:16px 20px; background:#11111108;">Le paiement est traité par un prestataire certifié. Aucune donnée bancaire n'est stockée sur le site.</div>
                    <div style="font-size:12px; color:var(--gray-500); line-height:1.7; padding:16px 20px; background:#11111108;">Votre facture vous sera envoyée par e-mail à l'adresse de votre compte, en pièce jointe de la confirmation de commande.</div>

                    <div style="display:flex; gap:14px; margin-top:12px;">
                        <button type="submit" formaction="{{ route('commande.retour') }}" class="btn btn-outline" formnovalidate>Retour</button>
                        <button type="submit" class="btn btn-primary">Continuer</button>
                    </div>
                </form>
            @endif

            @if ($step === 3)
                <form method="POST" action="{{ route('commande.valider') }}" id="checkout-recap-form" style="display:flex; flex-direction:column; gap:20px;">
                    @csrf
                    <div class="serif" style="font-weight:700; font-size:26px;">Récapitulatif</div>
                    <div style="font-size:13px; color:var(--gray-700); line-height:1.9; padding:16px 20px; background:#11111108;">
                        <div><strong>Livraison :</strong> {{ $shippingOptions[$shippingId]['label'] ?? $shippingId }}
                            @if ($shippingId === 'mondial' && session('checkout_shipping_relay'))
                                — {{ session('checkout_shipping_relay.relay_name') }}, {{ session('checkout_shipping_relay.address') }}, {{ session('checkout_shipping_relay.postal_code') }} {{ session('checkout_shipping_relay.city') }}
                            @elseif ($shippingId === 'domicile' && session('checkout_shipping_address'))
                                — {{ session('checkout_shipping_address.first_name') }} {{ session('checkout_shipping_address.last_name') }}, {{ session('checkout_shipping_address.address') }}, {{ session('checkout_shipping_address.postal_code') }} {{ session('checkout_shipping_address.city') }}
                            @endif
                        </div>
                        <div><strong>Facturation :</strong> par e-mail, à l'adresse de votre compte</div>
                    </div>
                    @foreach ($lines as $line)
                        <div style="display:flex; justify-content:space-between; gap:20px; font-size:15px; padding:14px 0; border-bottom:1px solid var(--line);">
                            <span>{{ $line['qty'] }} × {{ $line['book']->title }}</span>
                            <span style="font-weight:600;">{{ eur($line['lineTotal']) }}</span>
                        </div>
                    @endforeach

                    @if ($paymentId === 'cheque')
                        <div style="font-size:13px; color:var(--gray-700); line-height:1.9; padding:16px 20px; background:#F2C94C1F; border:1px solid #F2C94C60;">
                            <strong>Règlement par chèque</strong><br>
                            Merci de libeller votre chèque du <strong>montant total de la commande, frais de livraison inclus, soit <span id="cheque-amount">{{ eur($subtotal + $shippingCost) }}</span></strong> ({{ eur($subtotal) }} + {{ $shippingCost > 0 ? eur($shippingCost).' de livraison' : 'livraison offerte' }}@if($activePromoCode)<span id="cheque-discount-note" style="display:none;"> − <span id="cheque-discount-amount"></span> de remise</span>@endif), à l'ordre de « Les Éditions du Sapeur », à envoyer à l'adresse suivante :<br>
                            <strong>Les Éditions du Sapeur — 41 rue Jean Jaurès — 70200 Lure</strong><br><br>
                            Votre commande sera mise en livraison dès réception et encaissement du chèque. Passé un délai d'un mois sans réception, elle sera automatiquement annulée.
                        </div>
                    @endif

                    @if ($activePromoCode)
                        <label style="display:flex; align-items:flex-start; gap:12px; font-size:13px; color:var(--gray-700); line-height:1.6; margin-top:8px;">
                            <input type="checkbox" name="use_promo" id="promo-checkbox" value="1" style="margin-top:3px;" data-percent-off="{{ (float) $activePromoCode->percent_off }}">
                            <span>Utiliser le code promotionnel <strong style="letter-spacing:0.06em;">{{ $activePromoCode->code }}</strong> (−{{ rtrim(rtrim(number_format($activePromoCode->percent_off, 2), '0'), '.') }} % sur le livre et les frais de livraison)</span>
                        </label>
                    @endif

                    <label style="display:flex; align-items:flex-start; gap:12px; font-size:13px; color:var(--gray-700); line-height:1.6; margin-top:8px;">
                        <input type="checkbox" name="gift" id="gift-checkbox" value="1" style="margin-top:3px;">
                        <span>Pour offrir (prix occulté)</span>
                    </label>

                    <div>
                        <label for="order-message" style="display:block; font-size:13px; color:var(--gray-700); margin-bottom:6px;">Message à l'éditeur, demande de dédicace, etc... (facultatif)</label>
                        @error('message')<div style="color:var(--red); font-size:13px; margin-bottom:6px;">{{ $message }}</div>@enderror
                        <textarea name="message" id="order-message" rows="3" maxlength="1000" class="field" style="width:100%; resize:vertical;">{{ old('message') }}</textarea>
                    </div>
                    @error('cgv')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
                    <label style="display:flex; align-items:flex-start; gap:12px; font-size:13px; color:var(--gray-700); line-height:1.6;">
                        <input type="checkbox" name="cgv" id="cgv-checkbox" value="1" style="margin-top:3px;">
                        <span>J'accepte les <a href="{{ route('cgv') }}" target="_blank" class="link" style="color:var(--orange);">conditions générales de vente</a> et je reconnais disposer d'un droit de rétractation de 14 jours.</span>
                    </label>
                    <div style="display:flex; gap:14px; margin-top:12px;">
                        <button type="submit" formaction="{{ route('commande.retour') }}" class="btn btn-outline" formnovalidate>Retour</button>
                        @if ($paymentId === 'payplug')
                            <button type="submit" formaction="{{ route('commande.payplug.creer') }}" class="btn btn-primary" @disabled(! $payplugConfigured)>Payer par carte</button>
                        @else
                            <button type="submit" class="btn btn-primary">Valider ma commande</button>
                        @endif
                    </div>

                    @if ($paymentId === 'payplug' && ! $payplugConfigured)
                        <div style="font-size:13px; color:var(--gray-600); line-height:1.7; padding:16px 20px; background:#11111108;">Le paiement par carte n'est pas encore configuré sur ce site — contactez l'administrateur.</div>
                    @endif
                </form>
            @endif
        </div>

        <div style="border:1px solid #11111126; padding:28px; display:flex; flex-direction:column; gap:14px;">
            <div class="serif" style="font-weight:700; font-size:20px; margin-bottom:4px;">Votre commande</div>
            <div style="display:flex; justify-content:space-between; font-size:14px; color:var(--gray-700);"><span>Sous-total</span><span>{{ eur($subtotal) }}</span></div>
            <div style="display:flex; justify-content:space-between; font-size:14px; color:var(--gray-700);"><span>Livraison</span><span id="summary-shipping-cost">{{ $shippingCost == 0 ? 'Offerts' : eur($shippingCost) }}</span></div>
            <div id="summary-discount-row" style="display:none; justify-content:space-between; font-size:14px; color:var(--orange);"><span>Code promo</span><span id="summary-discount"></span></div>
            <div style="display:flex; justify-content:space-between; font-size:19px; font-weight:700; padding-top:14px; border-top:1px solid var(--line);"><span>Total</span><span id="summary-total">{{ eur($subtotal + $shippingCost) }}</span></div>
        </div>
    </div>
@endif
</div>

@if ($step === 1)
    <script type="text/javascript" src="//ajax.googleapis.com/ajax/libs/jquery/2.2.4/jquery.min.js"></script>
    <script type="text/javascript" src="//unpkg.com/leaflet/dist/leaflet.js"></script>
    <link rel="stylesheet" type="text/css" href="//unpkg.com/leaflet/dist/leaflet.css">
    <script type="text/javascript" src="https://widget.mondialrelay.com/parcelshop-picker/jquery.plugin.mondialrelay.parcelshoppicker.min.js"></script>
@endif

<script>
document.querySelectorAll('.option-row input[type=radio]').forEach(function (input) {
    input.addEventListener('change', function () {
        var name = input.name;
        document.querySelectorAll('input[name="' + name + '"]').forEach(function (other) {
            var row = other.closest('.option-row');
            var dot = row.querySelector('.option-dot');
            row.classList.toggle('selected', other.checked);
            dot.classList.toggle('selected', other.checked);
        });
    });
});

// Étape 1 : n'affiche le widget point relais / le choix d'adresse que si
// le mode de livraison sélectionné en a besoin (inutile pour le retrait
// sur place).
(function () {
    var relayBlock = document.getElementById('relay-block');
    var addressBlock = document.getElementById('address-block');
    var shippingInputs = document.querySelectorAll('input[name="shipping_method"]');
    if ((! relayBlock && ! addressBlock) || ! shippingInputs.length) return;

    // Coûts de livraison par mode, déjà calculés côté serveur (poids du
    // panier, seuil de livraison offerte...) — on ne fait ici que choisir
    // lequel afficher selon le mode sélectionné, sans rien recalculer.
    var shippingCosts = @json($shippingCosts);
    var subtotal = {{ (float) $subtotal }};
    var shippingCostEl = document.getElementById('summary-shipping-cost');
    var totalEl = document.getElementById('summary-total');

    function formatEur(amount) {
        return amount.toLocaleString('fr-FR', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' €';
    }

    function sync() {
        var checked = document.querySelector('input[name="shipping_method"]:checked');
        var needsRelay = checked ? checked.dataset.needsRelay === '1' : false;
        var needsAddress = checked ? checked.dataset.needsAddress === '1' : false;

        // Notre propre affichage (blocs relais/adresse, récap des frais)
        // est mis à jour AVANT de solliciter le widget Mondial Relay
        // ci-dessous : si celui-ci lève une exception en le rappelant après
        // l'avoir masqué (constaté en usage réel — la carte Leaflet ne
        // s'accommode pas toujours d'un conteneur qui vient de redevenir
        // visible), ça ne doit pas empêcher notre propre affichage de se
        // mettre à jour, comme s'était produit ici.
        var wasHidden = relayBlock && relayBlock.style.display === 'none';

        if (relayBlock) {
            relayBlock.style.display = needsRelay ? '' : 'none';
        }

        if (addressBlock) {
            addressBlock.style.display = needsAddress ? '' : 'none';
        }

        if (checked && shippingCostEl && totalEl && Object.prototype.hasOwnProperty.call(shippingCosts, checked.value)) {
            var cost = shippingCosts[checked.value];
            shippingCostEl.textContent = cost === 0 ? 'Offerts' : formatEur(cost);
            totalEl.textContent = formatEur(subtotal + cost);
        }

        if (needsRelay && wasHidden && window.jQuery) {
            try {
                jQuery('#mr-widget').trigger('MR_RebindMap');
            } catch (e) {
                // Le widget tiers ne doit jamais casser notre propre
                // affichage (voir commentaire ci-dessus) — on se contente
                // de tracer l'erreur pour le diagnostic.
                console.error('MR_RebindMap a échoué :', e);
            }
        }
    }

    shippingInputs.forEach(function (input) { input.addEventListener('change', sync); });
    sync();
})();

// Étape 3 : recalcule le total affiché quand la case "code promo" est
// cochée/décochée — livraison déjà fixée à ce stade (contrairement à
// l'étape 1 ci-dessus), donc base = sous-total + livraison telles que
// rendues par le serveur.
(function () {
    var promoCheckbox = document.getElementById('promo-checkbox');
    if (! promoCheckbox) return;

    var discountRow = document.getElementById('summary-discount-row');
    var discountEl = document.getElementById('summary-discount');
    var totalEl = document.getElementById('summary-total');
    var chequeAmountEl = document.getElementById('cheque-amount');
    var chequeDiscountNoteEl = document.getElementById('cheque-discount-note');
    var chequeDiscountAmountEl = document.getElementById('cheque-discount-amount');
    var base = {{ (float) ($subtotal + $shippingCost) }};
    var percentOff = parseFloat(promoCheckbox.dataset.percentOff || '0');

    function formatEur(amount) {
        return amount.toLocaleString('fr-FR', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' €';
    }

    function sync() {
        var discount = promoCheckbox.checked ? Math.round(base * percentOff) / 100 : 0;
        discountRow.style.display = promoCheckbox.checked ? 'flex' : 'none';
        discountEl.textContent = '−' + formatEur(discount);
        totalEl.textContent = formatEur(base - discount);

        if (chequeAmountEl) {
            chequeAmountEl.textContent = formatEur(base - discount);
        }
        if (chequeDiscountNoteEl) {
            chequeDiscountNoteEl.style.display = promoCheckbox.checked ? '' : 'none';
        }
        if (chequeDiscountAmountEl) {
            chequeDiscountAmountEl.textContent = formatEur(discount);
        }
    }

    promoCheckbox.addEventListener('change', sync);
    sync();
})();

// Widget Mondial Relay : recherche et sélection d'un point relais.
@if ($step === 1)
jQuery(document).ready(function ($) {
    $('#mr-widget').MR_ParcelShopPicker({
        Target: '#relay_id',
        Brand: '{{ $mondialRelayBrand }}',
        Country: 'FR',
        ColLivMod: '24R',
        NbResults: '7',
        ShowResultsOnMap: true,
        DisplayMapInfo: true,
        OnParcelShopSelected: function (data) {
            var address = (data.Adresse1 + ' ' + data.Adresse2).trim();
            var name = (data.Nom || '').trim();
            $('#relay_id').val(data.ID);
            $('#relay_name').val(name);
            $('#relay_address').val(address);
            $('#relay_postal_code').val(data.CP);
            $('#relay_city').val(data.Ville);
            $('#relay-selected-name').text(name);
            $('#relay-selected-address').text(address + ', ' + data.CP + ' ' + data.Ville);
            $('#relay-selected').show();
        }
    });
});
@endif
</script>

@endsection
