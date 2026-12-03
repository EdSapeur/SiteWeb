<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Services\Cart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(protected Cart $cart) {}

    public function index()
    {
        $lines = $this->cart->lines();

        return view('cart.index', [
            'lines' => $lines,
            'subtotal' => $this->cart->subtotal(),
            // Preview shown before the customer has chosen a shipping method
            // at checkout: Mondial Relay in a Point Relais/Locker, their
            // cheapest and most common option.
            'shippingCost' => $this->cart->shippingCost('mondial'),
            'preorderBooks' => $lines->pluck('book')->filter->isPreorder(),
            'hasAvailableBook' => $lines->pluck('book')->contains->isAvailable(),
        ]);
    }

    public function add(Book $book)
    {
        abort_if($book->isWriting(), 404);

        $this->cart->add($book->id, 1);

        return redirect()->route('panier');
    }

    public function updateQty(Request $request, Book $book)
    {
        $delta = (int) $request->input('delta', 0);
        $this->cart->increment($book->id, $delta);

        return redirect()->route('panier');
    }

    public function remove(Book $book)
    {
        $this->cart->remove($book->id);

        return redirect()->route('panier');
    }
}
