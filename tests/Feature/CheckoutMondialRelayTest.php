<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmationMail;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CheckoutMondialRelayTest extends TestCase
{
    use RefreshDatabase;

    protected function user(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    protected function book(): Book
    {
        return Book::create([
            'title' => 'Test',
            'slug' => 'test-'.uniqid(),
            'price' => 10,
            'status' => 'disponible',
            'stock' => 5,
        ]);
    }

    protected function relayPayload(): array
    {
        return [
            'relay_id' => '066974',
            'relay_name' => 'AGENCE MONDIAL RELAY',
            'relay_address' => '9 AVENUE ANTOINE PINAY',
            'relay_postal_code' => '59510',
            'relay_city' => 'HEM',
        ];
    }

    public function test_checkout_requires_a_relay_point_for_mondial_relay(): void
    {
        $user = $this->user();
        $book = $this->book();

        $this->actingAs($user)->post("/panier/{$book->slug}/ajouter");

        $this->actingAs($user)->post('/commande/livraison', [
            'shipping_method' => 'mondial',
        ])->assertSessionHasErrors('relay_id');
    }

    public function test_checkout_accepts_retrait_without_a_relay_point(): void
    {
        $user = $this->user();
        $book = $this->book();

        $this->actingAs($user)->post("/panier/{$book->slug}/ajouter");

        $this->actingAs($user)->post('/commande/livraison', [
            'shipping_method' => 'retrait',
        ])->assertRedirect(route('commande'));

        $this->assertEquals('retrait', session('checkout_shipping'));
        $this->assertNull(session('checkout_shipping_relay'));
    }

    public function test_checkout_saves_the_selected_relay_point_to_session(): void
    {
        $user = $this->user();
        $book = $this->book();

        $this->actingAs($user)->post("/panier/{$book->slug}/ajouter");

        $this->actingAs($user)->post('/commande/livraison', array_merge(
            ['shipping_method' => 'mondial'],
            $this->relayPayload()
        ))->assertRedirect(route('commande'));

        $this->assertEquals('066974', session('checkout_shipping_relay.relay_id'));
        $this->assertEquals('AGENCE MONDIAL RELAY', session('checkout_shipping_relay.relay_name'));
        $this->assertEquals('HEM', session('checkout_shipping_relay.city'));
    }

    public function test_full_order_with_mondial_relay_sends_confirmation_email_with_invoice_attached(): void
    {
        Mail::fake();

        $user = $this->user();
        $book = $this->book();

        $this->actingAs($user)->post("/panier/{$book->slug}/ajouter");
        $this->actingAs($user)->post('/commande/livraison', array_merge(
            ['shipping_method' => 'mondial'],
            $this->relayPayload()
        ));
        $this->actingAs($user)->post('/commande/paiement', ['payment_method' => 'cb'])
            ->assertRedirect(route('commande'));

        $this->actingAs($user)->post('/commande/valider', ['cgv' => '1'])
            ->assertRedirect(route('commande'));

        $order = Order::where('user_id', $user->id)->firstOrFail();

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'shipping_method' => 'mondial',
            'relay_id' => '066974',
            'relay_name' => 'AGENCE MONDIAL RELAY',
            'address' => '9 AVENUE ANTOINE PINAY',
            'postal_code' => '59510',
            'city' => 'HEM',
        ]);

        Mail::assertSent(OrderConfirmationMail::class, function (OrderConfirmationMail $mail) use ($user, $order) {
            return $mail->hasTo($user->email) && $mail->order->is($order) && count($mail->attachments()) === 1;
        });
    }

    public function test_invoice_pdf_shows_the_relay_point_for_mondial_relay_orders(): void
    {
        $order = Order::create([
            'user_id' => $this->user()->id,
            'ref' => 'EDS-TEST-RELAY',
            'status' => 'payee',
            'shipping_method' => 'mondial',
            'shipping_cost' => 3.80,
            'subtotal' => 10,
            'total' => 13.80,
            'relay_id' => '066974',
            'relay_name' => 'AGENCE MONDIAL RELAY',
            'address' => '9 AVENUE ANTOINE PINAY',
            'postal_code' => '59510',
            'city' => 'HEM',
        ]);

        $html = view('pdf.invoice', ['order' => $order])->render();

        $this->assertStringContainsString('AGENCE MONDIAL RELAY', $html);
        $this->assertStringContainsString('9 AVENUE ANTOINE PINAY', $html);
        $this->assertStringContainsString('59510', $html);
        $this->assertStringContainsString('HEM', $html);
    }
}
