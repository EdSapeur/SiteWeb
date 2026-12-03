<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Admin;
use App\Models\Book;
use App\Models\ContactMessage;
use App\Models\Manuscript;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ResetTestDataTest extends TestCase
{
    use RefreshDatabase;

    protected function seedTestData(): User
    {
        $user = User::factory()->create();

        $order = Order::create([
            'user_id' => $user->id,
            'ref' => 'EDS-TEST-0001',
            'status' => 'payee',
            'shipping_method' => 'retrait',
            'shipping_cost' => 0,
            'subtotal' => 21.00,
            'total' => 21.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'title' => 'Livre A',
            'unit_price' => 21.00,
            'qty' => 1,
            'line_total' => 21.00,
        ]);

        Address::create([
            'user_id' => $user->id,
            'type' => 'livraison',
            'first_name' => 'Jean',
            'last_name' => 'Test',
            'address' => '1 rue du Test',
            'postal_code' => '70200',
            'city' => 'Lure',
        ]);

        Manuscript::create([
            'user_id' => $user->id,
            'ref' => 'MAN-0001',
            'title' => 'Mon manuscrit',
            'status' => 'en_projet',
        ]);

        $book = Book::create([
            'title' => 'Un roman de test',
            'slug' => 'un-roman-de-test',
            'price' => 18.00,
            'status' => 'disponible',
            'stock' => 5,
            'position' => 1,
        ]);

        Review::create([
            'book_id' => $book->id,
            'user_id' => $user->id,
            'author_name' => 'Jean Test',
            'rating' => 5,
            'body' => 'Un avis de test.',
            'status' => 'publie',
        ]);

        ContactMessage::create([
            'name' => 'Jean Test',
            'email' => 'jean@test.fr',
            'message' => 'Un message de test.',
        ]);

        return $user;
    }

    public function test_command_deletes_all_test_data(): void
    {
        $this->seedTestData();

        Artisan::call('app:reset-test-data', ['--force' => true]);

        $this->assertSame(0, User::count());
        $this->assertSame(0, Order::count());
        $this->assertSame(0, OrderItem::count());
        $this->assertSame(0, Address::count());
        $this->assertSame(0, Manuscript::count());
        $this->assertSame(0, Review::count());
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_command_preserves_catalogue_and_admin_account(): void
    {
        $this->seedTestData();

        Admin::create([
            'name' => 'Gestionnaire',
            'email' => 'admin@leseditionsdusapeur.fr',
            'password' => Hash::make('secret'),
        ]);

        $booksBefore = Book::count();

        Artisan::call('app:reset-test-data', ['--force' => true]);

        $this->assertSame($booksBefore, Book::count());
        $this->assertSame(1, Admin::count());
    }

    public function test_command_is_safe_to_run_again_on_already_empty_tables(): void
    {
        Artisan::call('app:reset-test-data', ['--force' => true]);
        $exitCode = Artisan::call('app:reset-test-data', ['--force' => true]);

        $this->assertSame(0, $exitCode);
    }

    public function test_installer_route_requires_the_correct_token(): void
    {
        config(['app.install_token' => 'le-bon-token']);

        $this->get('/installer/mauvais-token/reinitialiser-test')->assertNotFound();
    }

    public function test_installer_route_triggers_the_reset(): void
    {
        config(['app.install_token' => 'le-bon-token']);
        $this->seedTestData();

        $response = $this->get('/installer/le-bon-token/reinitialiser-test');

        $response->assertOk();
        $response->assertSee('Données de test supprimées');
        $this->assertSame(0, User::count());
    }

    public function test_keep_users_option_deletes_everything_except_user_accounts(): void
    {
        $this->seedTestData();

        Artisan::call('app:reset-test-data', ['--force' => true, '--keep-users' => true]);

        $this->assertSame(1, User::count());
        $this->assertSame(0, Order::count());
        $this->assertSame(0, OrderItem::count());
        $this->assertSame(0, Address::count());
        $this->assertSame(0, Manuscript::count());
        $this->assertSame(0, Review::count());
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_installer_route_with_garder_comptes_keeps_user_accounts(): void
    {
        config(['app.install_token' => 'le-bon-token']);
        $this->seedTestData();

        $response = $this->get('/installer/le-bon-token/reinitialiser-test?garder-comptes=1');

        $response->assertOk();
        $response->assertSee('Données de test supprimées');
        $this->assertSame(1, User::count());
        $this->assertSame(0, Order::count());
    }
}
