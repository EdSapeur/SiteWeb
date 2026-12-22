@extends('layouts.app')

@section('title', ($offsiteOrder ? 'Modifier' : 'Nouvelle').' commande hors site — Back-office')

@section('content')
<div class="container" style="padding:72px 56px 96px; max-width:720px;">
    <x-admin-header active="offsite-orders" />

    <a href="{{ route('admin.offsite-orders.index') }}" class="link" style="display:block; font-size:13px; font-weight:600; letter-spacing:0.06em; text-transform:uppercase; color:var(--gray-700); margin:8px 0 28px;">← Retour aux commandes hors site</a>

    <div class="serif" style="font-weight:900; font-size:30px; margin-bottom:28px;">
        {{ $offsiteOrder ? "Modifier {$offsiteOrder->ref}" : 'Nouvelle commande hors site' }}
    </div>

    @error('items')<div class="alert" style="margin-bottom:20px;">{{ $message }}</div>@enderror
    @error('items.*.book_id')<div class="alert" style="margin-bottom:20px;">Sélectionnez un livre pour chaque ligne.</div>@enderror
    @error('items.*.qty')<div class="alert" style="margin-bottom:20px;">Indiquez une quantité valide pour chaque ligne.</div>@enderror

    <form method="POST" action="{{ $offsiteOrder ? route('admin.offsite-orders.update', $offsiteOrder) : route('admin.offsite-orders.store') }}" style="display:flex; flex-direction:column; gap:24px;">
        @csrf
        @if ($offsiteOrder) @method('PUT') @endif

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;" class="grid-2">
            <div>
                <label style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:6px;">Date de l'action</label>
                <input type="date" name="date" value="{{ old('date', $offsiteOrder?->date->format('Y-m-d') ?? now()->format('Y-m-d')) }}" class="field" required>
                @error('date')<div style="color:var(--red); font-size:12px; margin-top:4px;">{{ $message }}</div>@enderror
            </div>
            <div>
                <label style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:6px;">Nature</label>
                <div style="display:flex; gap:20px; padding-top:8px;">
                    <label style="display:flex; align-items:center; gap:8px; font-size:14px;">
                        <input type="radio" name="nature" id="nature-payee" value="payee" @checked(old('nature', $offsiteOrder?->nature ?? 'payee') === 'payee')> Payée
                    </label>
                    <label style="display:flex; align-items:center; gap:8px; font-size:14px;">
                        <input type="radio" name="nature" id="nature-offerte" value="offerte" @checked(old('nature', $offsiteOrder?->nature) === 'offerte')> Offerte
                    </label>
                </div>
                @error('nature')<div style="color:var(--red); font-size:12px; margin-top:4px;">{{ $message }}</div>@enderror
            </div>
        </div>

        <div id="payment-method-field">
            <label style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:6px;">Mode de paiement</label>
            <div style="display:flex; gap:20px; padding-top:8px;">
                <label style="display:flex; align-items:center; gap:8px; font-size:14px;">
                    <input type="radio" name="payment_method" value="especes" @checked(old('payment_method', $offsiteOrder?->payment_method) === 'especes')> En espèces
                </label>
                <label style="display:flex; align-items:center; gap:8px; font-size:14px;">
                    <input type="radio" name="payment_method" value="cb" @checked(old('payment_method', $offsiteOrder?->payment_method) === 'cb')> Carte Bleue
                </label>
                <label style="display:flex; align-items:center; gap:8px; font-size:14px;">
                    <input type="radio" name="payment_method" value="cheque" @checked(old('payment_method', $offsiteOrder?->payment_method) === 'cheque')> Autre (chèque, virement, etc...)
                </label>
            </div>
            @error('payment_method')<div style="color:var(--red); font-size:12px; margin-top:4px;">{{ $message }}</div>@enderror
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;" class="grid-2">
            <div>
                <label style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:6px;">Prénom du destinataire</label>
                <input name="recipient_first_name" value="{{ old('recipient_first_name', $offsiteOrder?->recipient_first_name) }}" class="field" required>
                @error('recipient_first_name')<div style="color:var(--red); font-size:12px; margin-top:4px;">{{ $message }}</div>@enderror
            </div>
            <div>
                <label style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:6px;">Nom du destinataire</label>
                <input name="recipient_last_name" value="{{ old('recipient_last_name', $offsiteOrder?->recipient_last_name) }}" class="field" required>
                @error('recipient_last_name')<div style="color:var(--red); font-size:12px; margin-top:4px;">{{ $message }}</div>@enderror
            </div>
        </div>

        <div>
            <label style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:6px;">Rattacher à un compte client (facultatif — peut être fait plus tard)</label>
            <select name="user_id" class="field">
                <option value="">Aucun pour le moment</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" @selected((int) old('user_id', $offsiteOrder?->user_id) === $u->id)>{{ $u->name }} ({{ $u->email }})</option>
                @endforeach
            </select>
        </div>

        <div>
            <label style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:6px;">Remise exceptionnelle (%) — uniquement pour une vente ; ignorée pour un don. Une remise ici annule le crédit de points SAP.</label>
            <input type="number" name="discount_percent" value="{{ old('discount_percent', $offsiteOrder?->discount_percent ?? 0) }}" min="0" max="100" step="0.5" class="field" style="width:140px;">
            @error('discount_percent')<div style="color:var(--red); font-size:12px; margin-top:4px;">{{ $message }}</div>@enderror
        </div>

        <div>
            <div style="font-size:12px; color:var(--gray-600); margin-bottom:10px;">Livres (prix catalogue appliqué automatiquement)</div>
            <div id="item-rows" style="display:flex; flex-direction:column; gap:10px;">
                @php $existingItems = $offsiteOrder?->items ?? collect([null]); @endphp
                @foreach ($existingItems as $item)
                    <div class="item-row" style="display:flex; gap:10px; align-items:center;">
                        <select name="items[{{ $loop->index }}][book_id]" class="field" style="flex:1;" required>
                            <option value="" disabled @selected(! $item)>Choisir un livre…</option>
                            @foreach ($books as $book)
                                <option value="{{ $book->id }}" @selected($item?->book_id === $book->id)>{{ $book->title }} ({{ eur($book->price) }}, stock : {{ $book->stock }})</option>
                            @endforeach
                        </select>
                        <input type="number" name="items[{{ $loop->index }}][qty]" value="{{ $item->qty ?? 1 }}" min="1" class="field" style="width:90px;" required placeholder="Qté">
                        <button type="button" class="link remove-row" style="font-size:12px; color:var(--red); background:none; border:none; cursor:pointer;">Retirer</button>
                    </div>
                @endforeach
            </div>
            <button type="button" id="add-row" class="btn btn-outline btn-small" style="margin-top:12px;">+ Ajouter un livre</button>
        </div>

        <button type="submit" class="btn btn-primary" style="align-self:flex-start;">{{ $offsiteOrder ? 'Enregistrer les modifications' : 'Créer la commande hors site' }}</button>
    </form>
</div>

<template id="item-row-template">
    <div class="item-row" style="display:flex; gap:10px; align-items:center;">
        <select name="items[__INDEX__][book_id]" class="field" style="flex:1;" required>
            <option value="" disabled selected>Choisir un livre…</option>
            @foreach ($books as $book)
                <option value="{{ $book->id }}">{{ $book->title }} ({{ eur($book->price) }}, stock : {{ $book->stock }})</option>
            @endforeach
        </select>
        <input type="number" name="items[__INDEX__][qty]" value="1" min="1" class="field" style="width:90px;" required placeholder="Qté">
        <button type="button" class="link remove-row" style="font-size:12px; color:var(--red); background:none; border:none; cursor:pointer;">Retirer</button>
    </div>
</template>

<script>
// Le mode de paiement n'a de sens que pour une vente ("Payée") — on
// désactive ses boutons radio (plutôt que de juste les cacher) pour un don
// ("Offerte"), afin qu'ils ne soient pas envoyés avec le formulaire : un
// navigateur n'inclut jamais un champ désactivé dans la requête, ce qui
// correspond exactement à la règle "prohibited_if" côté serveur.
function syncPaymentMethodField() {
    var isPayee = document.getElementById('nature-payee').checked;
    var field = document.getElementById('payment-method-field');
    var inputs = field.querySelectorAll('input[name="payment_method"]');

    field.style.display = isPayee ? '' : 'none';
    inputs.forEach(function (input) {
        input.disabled = ! isPayee;
        if (! isPayee) {
            input.checked = false;
        }
    });
}

document.getElementById('nature-payee').addEventListener('change', syncPaymentMethodField);
document.getElementById('nature-offerte').addEventListener('change', syncPaymentMethodField);
syncPaymentMethodField();

// Chaque ligne a besoin d'un même index partagé entre son <select> et son
// <input> (items[0][book_id] / items[0][qty]) — "items[][book_id]" et
// "items[][qty]" séparément créeraient deux lignes incomplètes au lieu
// d'une seule complète (chaque "[]" ajoute sa propre entrée), d'où ce
// compteur plutôt que des crochets vides dans le template.
var nextItemIndex = document.querySelectorAll('.item-row').length;

document.getElementById('add-row').addEventListener('click', function () {
    var template = document.getElementById('item-row-template');
    var html = template.innerHTML.split('__INDEX__').join(String(nextItemIndex));
    nextItemIndex++;

    var wrapper = document.createElement('div');
    wrapper.innerHTML = html.trim();
    document.getElementById('item-rows').appendChild(wrapper.firstElementChild);
});

document.getElementById('item-rows').addEventListener('click', function (e) {
    if (e.target.classList.contains('remove-row')) {
        var rows = document.querySelectorAll('.item-row');
        if (rows.length > 1) {
            e.target.closest('.item-row').remove();
        }
    }
});
</script>
@endsection
