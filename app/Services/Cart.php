<?php

namespace App\Services;

use App\Models\Book;
use App\Services\MondialRelay\ShippingRates;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;

/**
 * Session-backed shopping cart: {book_id => qty}. Deliberately not tied to
 * a user/DB row — matches a normal guest-checkout cart and needs no cart
 * migration logic on login.
 */
class Cart
{
    public const FREE_SHIPPING_FROM = 50.0;

    public const SHIPPING_OPTIONS = [
        'mondial' => ['label' => 'Mondial Relay', 'delay' => '3 à 5 jours ouvrés'],
        'domicile' => ['label' => 'Livraison à domicile', 'delay' => '3 à 5 jours ouvrés'],
        'retrait' => ['label' => 'Retrait sur place (Lure)', 'delay' => 'Sur rendez-vous'],
    ];

    protected function raw(): array
    {
        return Session::get('cart', []);
    }

    protected function save(array $cart): void
    {
        Session::put('cart', array_filter($cart, fn ($qty) => $qty > 0));
    }

    public function add(int $bookId, int $qty = 1): void
    {
        $cart = $this->raw();
        $cart[$bookId] = ($cart[$bookId] ?? 0) + $qty;
        $this->save($cart);
    }

    public function setQty(int $bookId, int $qty): void
    {
        $cart = $this->raw();
        if ($qty <= 0) {
            unset($cart[$bookId]);
        } else {
            $cart[$bookId] = $qty;
        }
        $this->save($cart);
    }

    public function increment(int $bookId, int $delta): void
    {
        $cart = $this->raw();
        $qty = max(0, ($cart[$bookId] ?? 0) + $delta);
        if ($qty === 0) {
            unset($cart[$bookId]);
        } else {
            $cart[$bookId] = $qty;
        }
        $this->save($cart);
    }

    public function remove(int $bookId): void
    {
        $cart = $this->raw();
        unset($cart[$bookId]);
        $this->save($cart);
    }

    public function clear(): void
    {
        Session::forget('cart');
    }

    public function count(): int
    {
        return array_sum($this->raw());
    }

    public function isEmpty(): bool
    {
        return $this->count() === 0;
    }

    /**
     * @return Collection<int, array{book: Book, qty: int, lineTotal: float}>
     */
    public function lines(): Collection
    {
        $cart = $this->raw();
        if (empty($cart)) {
            return collect();
        }

        $books = Book::whereIn('id', array_keys($cart))->get()->keyBy('id');

        return collect($cart)
            ->map(function ($qty, $bookId) use ($books) {
                $book = $books->get($bookId);
                if (! $book) {
                    return null;
                }

                return [
                    'book' => $book,
                    'qty' => $qty,
                    'lineTotal' => (float) $book->price * $qty,
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * Total cart weight in grams, carton compris (voir PackagingWeight) —
     * books missing a weight count as 0, so this under-estimates until
     * every book has one set in the back-office.
     */
    public function totalWeightGrams(): int
    {
        $booksWeight = (int) $this->lines()->sum(fn ($line) => ($line['book']->weight_grams ?? 0) * $line['qty']);

        return PackagingWeight::add($booksWeight, $this->count());
    }

    public function subtotal(): float
    {
        return (float) $this->lines()->sum('lineTotal');
    }

    public function shippingCost(string $method): float
    {
        if ($this->subtotal() >= self::FREE_SHIPPING_FROM) {
            return 0.0;
        }

        return match ($method) {
            'retrait' => 0.0,
            'domicile' => ShippingRates::homeDelivery($this->totalWeightGrams()),
            default => ShippingRates::relayOrLocker($this->totalWeightGrams()),
        };
    }

    public function total(string $method): float
    {
        return $this->subtotal() + $this->shippingCost($method);
    }
}
