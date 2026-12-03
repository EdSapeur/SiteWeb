<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\MondialRelay\MondialRelayShipmentException;
use App\Services\MondialRelay\ShipmentClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MondialRelayShipmentTest extends TestCase
{
    use RefreshDatabase;

    protected function fakeSuccessResponse(): array
    {
        return [
            'ShipmentsList' => [
                'Shipment' => [
                    [
                        'LabelList' => [
                            'Label' => [
                                [
                                    'Output' => 'https://connect-api-sandbox.mondialrelay.com/labels/12345.pdf',
                                    'RawContent' => [
                                        'Barcodes' => [
                                            'Barcode' => [
                                                ['Type' => 'Colis', 'Value' => '06123456789012'],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    protected function mondialOrder(): Order
    {
        $user = User::factory()->create(['name' => 'Jean Dupont']);
        $book = Book::create([
            'title' => 'Test', 'slug' => 'test-'.uniqid(), 'price' => 10,
            'status' => 'disponible', 'stock' => 5, 'weight_grams' => 250,
        ]);

        $order = Order::create([
            'user_id' => $user->id,
            'ref' => 'EDS-TEST-'.uniqid(),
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

        OrderItem::create([
            'order_id' => $order->id, 'book_id' => $book->id, 'title' => $book->title,
            'unit_price' => 10, 'qty' => 1, 'line_total' => 10,
        ]);

        return $order;
    }

    protected function admin(): Admin
    {
        $admin = Admin::create([
            'name' => 'Admin', 'email' => 'admin-'.uniqid().'@example.com', 'password' => bcrypt('password123'),
        ]);
        Auth::guard('admin')->login($admin);

        return $admin;
    }

    public function test_shipment_client_parses_a_successful_response(): void
    {
        Http::fake(['*' => Http::response($this->fakeSuccessResponse(), 200)]);

        $result = app(ShipmentClient::class)->createShipment($this->mondialOrder()->load('items.book', 'user'));

        $this->assertSame('06123456789012', $result['tracking_number']);
        $this->assertSame('https://connect-api-sandbox.mondialrelay.com/labels/12345.pdf', $result['label_url']);

        Http::assertSent(function ($request) {
            return $request['ShipmentsList']['Shipment'][0]['DeliveryMode']['Location'] === 'FR066974'
                && $request['ShipmentsList']['Shipment'][0]['CollectionMode']['Mode'] === 'CCC'
                && $request['ShipmentsList']['Shipment'][0]['Recipient']['Address']['Firstname'] === 'Jean'
                && $request['ShipmentsList']['Shipment'][0]['Recipient']['Address']['Lastname'] === 'Dupont';
        });
    }

    public function test_shipment_client_throws_on_an_error_status(): void
    {
        Http::fake(['*' => Http::response([
            'StatusList' => ['Status' => [['Code' => 'E01', 'Level' => 'Error', 'Message' => 'Point relais invalide']]],
        ], 200)]);

        $this->expectException(MondialRelayShipmentException::class);
        $this->expectExceptionMessage('Point relais invalide');

        app(ShipmentClient::class)->createShipment($this->mondialOrder()->load('items.book', 'user'));
    }

    public function test_shipment_client_throws_on_http_failure(): void
    {
        Http::fake(['*' => Http::response(['error' => 'server error'], 500)]);

        $this->expectException(MondialRelayShipmentException::class);

        app(ShipmentClient::class)->createShipment($this->mondialOrder()->load('items.book', 'user'));
    }

    public function test_admin_can_create_a_label_for_a_mondial_relay_order(): void
    {
        Http::fake(['*' => Http::response($this->fakeSuccessResponse(), 200)]);
        $order = $this->mondialOrder();
        $this->admin();

        $this->post(route('admin.orders.action', $order), ['action' => 'etiquette'])
            ->assertRedirect(route('admin.orders.index'));

        $order->refresh();
        $this->assertSame('06123456789012', $order->tracking_number);
        $this->assertSame('https://connect-api-sandbox.mondialrelay.com/labels/12345.pdf', $order->label_url);
        $this->assertSame('payee', $order->status);
        $this->assertArrayNotHasKey('etiquette', $order->availableActions());
    }

    public function test_etiquette_action_is_refused_for_a_pickup_order(): void
    {
        Http::fake();
        $user = User::factory()->create();
        $order = Order::create([
            'user_id' => $user->id, 'ref' => 'EDS-TEST-'.uniqid(), 'status' => 'payee',
            'shipping_method' => 'retrait', 'shipping_cost' => 0, 'subtotal' => 10, 'total' => 10,
        ]);
        $this->admin();

        $this->post(route('admin.orders.action', $order), ['action' => 'etiquette'])
            ->assertRedirect(route('admin.orders.index'));

        Http::assertNothingSent();
        $this->assertNull($order->fresh()->tracking_number);
        $this->assertArrayNotHasKey('etiquette', $order->availableActions());
    }

    public function test_etiquette_action_does_not_call_the_api_twice(): void
    {
        Http::fake();
        $order = $this->mondialOrder();
        $order->update(['tracking_number' => 'ALREADY-SET']);
        $this->admin();

        $this->post(route('admin.orders.action', $order), ['action' => 'etiquette'])
            ->assertRedirect(route('admin.orders.index'));

        Http::assertNothingSent();
        $this->assertSame('ALREADY-SET', $order->fresh()->tracking_number);
    }
}
