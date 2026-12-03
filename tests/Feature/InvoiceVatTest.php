<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceVatTest extends TestCase
{
    use RefreshDatabase;

    protected function makeOrder(array $lineTotal): Order
    {
        $subtotal = array_sum($lineTotal);

        $order = Order::create([
            'user_id' => User::factory()->create()->id,
            'ref' => 'EDS-TEST-0001',
            'status' => 'payee',
            'shipping_method' => 'retrait',
            'shipping_cost' => 0,
            'subtotal' => $subtotal,
            'total' => $subtotal,
        ]);

        foreach ($lineTotal as $i => $total) {
            OrderItem::create([
                'order_id' => $order->id,
                'title' => "Livre {$i}",
                'unit_price' => $total,
                'qty' => 1,
                'line_total' => $total,
            ]);
        }

        return $order->load('items');
    }

    public function test_order_item_ht_total_divides_by_1055_and_rounds_to_2_decimals(): void
    {
        $order = $this->makeOrder([21.00]);

        $this->assertSame(19.91, $order->items->first()->htTotal());
    }

    public function test_subtotal_ht_sums_the_rounded_per_line_ht_amounts(): void
    {
        $order = $this->makeOrder([21.00, 15.00]);

        $expected = round(21.00 / 1.055, 2) + round(15.00 / 1.055, 2);
        $this->assertSame(round($expected, 2), $order->subtotalHt());
    }

    public function test_total_vat_is_subtotal_minus_subtotal_ht(): void
    {
        $order = $this->makeOrder([21.00, 15.00]);

        $this->assertSame(
            round((float) $order->subtotal - $order->subtotalHt(), 2),
            $order->totalVat()
        );
    }

    public function test_invoice_pdf_view_renders_the_ht_column_and_vat_reminder(): void
    {
        $order = $this->makeOrder([21.00]);

        $html = view('pdf.invoice', ['order' => $order])->render();

        $this->assertStringContainsString('Total HT', $html);
        $this->assertStringContainsString(eur($order->items->first()->htTotal()), $html);
        $this->assertStringContainsString(eur($order->subtotalHt()), $html);
        $this->assertStringContainsString('Total TVA', $html);
        $this->assertStringContainsString(eur($order->totalVat()), $html);
    }

    public function test_invoice_pdf_view_renders_the_header_logo_and_address_block(): void
    {
        $order = $this->makeOrder([21.00]);

        $html = view('pdf.invoice', ['order' => $order])->render();

        $this->assertStringContainsString('images/brand/charte-3/logo-hero-transparent.png', $html);
        $this->assertStringContainsString('Les Éditions du Sapeur', $html);
        $this->assertStringContainsString('41 rue Jean Jaurès - 70200 Lure', $html);
        $this->assertStringContainsString('mail : contact@leseditionsdusapeur.fr', $html);
        $this->assertStringContainsString('www.leseditionsdusapeur.fr', $html);
    }
}
