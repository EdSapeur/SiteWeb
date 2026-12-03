<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: Helvetica, Arial, sans-serif; color: #111111; font-size: 13px; }
    h1 { font-size: 22px; margin-bottom: 0; }
    .muted { color: #666666; }
    table { width: 100%; border-collapse: collapse; margin-top: 24px; }
    th, td { text-align: left; padding: 8px 6px; border-bottom: 1px solid #dddddd; }
    th { text-transform: uppercase; font-size: 10px; letter-spacing: 0.06em; color: #666666; }
    th.num, td.num { text-align: right; }
    .totals-row td { border-bottom: none; padding-top: 4px; padding-bottom: 4px; }
    .totals-label { color: #666666; }
    .grand td { font-weight: bold; font-size: 15px; border-top: 1px solid #111111; padding-top: 10px; }
    .totals-small td { color: #666666; font-size: 10px; padding-top: 0; }
</style>
</head>
<body>
    <table style="border:none;">
        <tr>
            <td style="border:none; vertical-align:middle; padding:0;">
                <img src="{{ public_path('images/brand/charte-3/logo-hero-transparent.png') }}" style="height:94px; width:auto;">
            </td>
            <td style="border:none; vertical-align:middle; padding:0 0 0 18px; font-size:13px; line-height:1.5;">
                <div style="font-size:24px; font-weight:bold; line-height:1.3; margin-bottom:4px;">Les Éditions du Sapeur</div>
                41 rue Jean Jaurès - 70200 Lure<br>
                mail : contact@leseditionsdusapeur.fr<br>
                www.leseditionsdusapeur.fr
            </td>
        </tr>
    </table>

    <table style="margin-top:24px; border:none;">
        <tr>
            <td style="border:none; width:50%;">
                <strong>Facture</strong><br>
                Référence : {{ $order->ref }}<br>
                Date : {{ $order->created_at->translatedFormat('d F Y') }}<br>
                Client : {{ $order->user->name }}
            </td>
            <td style="border:none;">
                <strong>Livraison</strong><br>
                @if ($order->shipping_method === 'retrait')
                    Retrait sur place — Lure
                @elseif ($order->shipping_method === 'domicile')
                    Livraison à domicile<br>
                    {{ $order->first_name }} {{ $order->last_name }}<br>
                    {{ $order->address }}<br>
                    {{ $order->postal_code }} {{ $order->city }}
                @else
                    Point relais Mondial Relay<br>
                    {{ $order->relay_name }}<br>
                    {{ $order->address }}<br>
                    {{ $order->postal_code }} {{ $order->city }}
                @endif
            </td>
        </tr>
    </table>

    <table>
        <thead>
            <tr><th>Article</th><th class="num">Qté</th><th class="num">Prix unitaire</th><th class="num">Total</th><th class="num">Total HT</th></tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->title }}</td>
                    <td class="num">{{ $item->qty }}</td>
                    <td class="num">{{ eur($item->unit_price) }}</td>
                    <td class="num">{{ eur($item->line_total) }}</td>
                    <td class="num">{{ eur($item->htTotal()) }}</td>
                </tr>
            @endforeach
            <tr class="totals-row">
                <td colspan="3" class="num totals-label">Sous-total</td>
                <td class="num">{{ eur($order->subtotal) }}</td>
                <td class="num">{{ eur($order->subtotalHt()) }}</td>
            </tr>
            <tr class="totals-row">
                <td colspan="3" class="num totals-label">Livraison</td>
                <td class="num">{{ $order->shipping_cost > 0 ? eur($order->shipping_cost) : 'Offerte' }}</td>
                <td class="num">{{ $order->shipping_cost > 0 ? eur($order->shippingHt()) : eur(0) }}</td>
            </tr>
            @if ($order->promo_code_id && $order->discount > 0)
                <tr class="totals-row">
                    <td colspan="3" class="num totals-label">Code Promo {{ $order->promoCode->code }} {{ rtrim(rtrim(number_format($order->promoCode->percent_off, 2), '0'), '.') }}%</td>
                    <td class="num">-{{ eur($order->discount) }}</td>
                    <td class="num">-{{ eur($order->discountHt()) }}</td>
                </tr>
            @endif
            <tr class="totals-row grand">
                <td colspan="3" class="num">Total TTC</td>
                <td class="num">{{ eur($order->total) }}</td>
                <td class="num"></td>
            </tr>
            <tr class="totals-row totals-small">
                <td colspan="3" class="num">Total TVA</td>
                <td class="num">{{ eur($order->totalVat()) }}</td>
                <td class="num"></td>
            </tr>
        </tbody>
    </table>

    <p class="muted" style="margin-top:40px; font-size:11px;">
        Prix fixés par l'éditeur conformément à la loi n°81-766 du 10 août 1981 sur le prix unique du livre.<br>
        Les Éditions du Sapeur, SASU au capital de 10 000 € — SIREN 109 540 757 — SIRET 109 540 757 00019 — RCS Vesoul — N° TVA intracommunautaire : FR57109540757.
    </p>
</body>
</html>
