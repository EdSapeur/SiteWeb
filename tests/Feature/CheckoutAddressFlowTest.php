<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmationMail;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CheckoutAddressFlowTest extends TestCase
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

    public function test_account_can_create_address_with_free_label(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post('/compte/adresses', [
            'label' => 'Maison',
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'address' => '1 rue du Test',
            'postal_code' => '70200',
            'city' => 'Lure',
        ])->assertRedirect();

        $this->assertDatabaseHas('addresses', ['label' => 'Maison', 'user_id' => $user->id]);
    }

    public function test_account_cannot_create_address_with_empty_label(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post('/compte/adresses', [
            'label' => '',
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'address' => '1 rue du Test',
            'postal_code' => '70200',
            'city' => 'Lure',
        ])->assertSessionHasErrors('label');

        $this->assertDatabaseCount('addresses', 0);
    }

    public function test_full_order_with_pickup_shipping_sends_confirmation_email(): void
    {
        Mail::fake();

        $user = $this->user();
        $book = $this->book();

        $this->actingAs($user)->post("/panier/{$book->slug}/ajouter");
        $this->actingAs($user)->post('/commande/livraison', ['shipping_method' => 'retrait']);
        $this->actingAs($user)->post('/commande/paiement', ['payment_method' => 'sur_place'])
            ->assertRedirect(route('commande'));

        $this->actingAs($user)->post('/commande/valider', ['cgv' => '1'])
            ->assertRedirect(route('commande'));

        $order = Order::where('user_id', $user->id)->firstOrFail();

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'shipping_method' => 'retrait',
            'first_name' => null,
        ]);

        Mail::assertSent(OrderConfirmationMail::class, function (OrderConfirmationMail $mail) use ($user, $order) {
            return $mail->hasTo($user->email) && $mail->order->is($order);
        });
    }
}
