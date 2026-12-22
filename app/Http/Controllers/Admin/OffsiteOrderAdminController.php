<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\OffsiteOrder;
use App\Models\OffsiteOrderItem;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ventes et dons effectués en dehors du site (dédicace, salon, cadeau à un
 * proche...) — voir App\Models\OffsiteOrder. Décrémente le stock comme une
 * vraie commande, et peut être rattachée à un compte client, tout de suite
 * ou plus tard (voir showLink()/link()).
 */
class OffsiteOrderAdminController extends Controller
{
    public const PER_PAGE_OPTIONS = [10, 25, 100];

    /**
     * Valeurs possibles du filtre "paiement" de index() : 'tous', 'offerte'
     * (dons), ou l'un des payment_method d'une vente (cb/especes/cheque —
     * "cheque" couvrant aussi virement/autre, voir OffsiteOrder::paymentMethodLabel()).
     */
    public const PAIEMENT_OPTIONS = ['tous', 'offerte', 'cb', 'especes', 'cheque'];

    public function index(Request $request)
    {
        $filtre = $request->get('filtre', 'tous');

        $paiement = $request->get('paiement', 'tous');
        if (! in_array($paiement, self::PAIEMENT_OPTIONS, true)) {
            $paiement = 'tous';
        }

        $perPage = (int) $request->get('par_page', self::PER_PAGE_OPTIONS[0]);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = self::PER_PAGE_OPTIONS[0];
        }

        $offsiteOrders = OffsiteOrder::with(['user', 'items'])
            ->when($filtre === 'non_rattachees', fn ($q) => $q->whereNull('user_id'))
            ->when($paiement === 'offerte', fn ($q) => $q->where('nature', 'offerte'))
            ->when(in_array($paiement, ['cb', 'especes', 'cheque'], true), fn ($q) => $q->where('nature', 'payee')->where('payment_method', $paiement))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.offsite-orders.index', [
            'offsiteOrders' => $offsiteOrders,
            'filtre' => $filtre,
            'paiement' => $paiement,
            'perPage' => $perPage,
        ]);
    }

    public function create()
    {
        return view('admin.offsite-orders.form', [
            'offsiteOrder' => null,
            'books' => Book::orderBy('title')->get(),
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        $offsiteOrder = DB::transaction(function () use ($data) {
            [$subtotal, $items] = $this->resolveItems($data['items']);

            $order = OffsiteOrder::create([
                'ref' => OffsiteOrder::generateRef($data['nature'], $data['nature'] === 'payee' ? $data['payment_method'] : null),
                'date' => $data['date'],
                'nature' => $data['nature'],
                'payment_method' => $data['nature'] === 'payee' ? $data['payment_method'] : null,
                'recipient_first_name' => $data['recipient_first_name'],
                'recipient_last_name' => $data['recipient_last_name'],
                'user_id' => $data['user_id'] ?? null,
                ...$this->resolveTotals($data, $subtotal),
            ]);

            foreach ($items as $item) {
                $order->items()->create($item['attributes']);
                $item['book']->decrement('stock', $item['attributes']['qty']);
            }

            $order->awardSap();

            return $order;
        });

        return redirect()->route('admin.offsite-orders.index')
            ->with('status', "Commande hors site {$offsiteOrder->ref} enregistrée.");
    }

    public function edit(OffsiteOrder $offsiteOrder)
    {
        return view('admin.offsite-orders.form', [
            'offsiteOrder' => $offsiteOrder->load('items'),
            'books' => Book::orderBy('title')->get(),
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function update(Request $request, OffsiteOrder $offsiteOrder)
    {
        $data = $this->validateData($request, $offsiteOrder);

        DB::transaction(function () use ($data, $offsiteOrder) {
            // Remet d'abord en stock les anciennes lignes, pour que la
            // vérification de disponibilité ci-dessous (dans
            // resolveItems()) porte sur le stock réellement disponible une
            // fois cette commande retirée du calcul.
            foreach ($offsiteOrder->items as $oldItem) {
                $oldItem->book?->increment('stock', $oldItem->qty);
            }

            $offsiteOrder->revokeSap();
            $offsiteOrder->items()->delete();

            [$subtotal, $items] = $this->resolveItems($data['items']);

            $offsiteOrder->update([
                'date' => $data['date'],
                'nature' => $data['nature'],
                'payment_method' => $data['nature'] === 'payee' ? $data['payment_method'] : null,
                'recipient_first_name' => $data['recipient_first_name'],
                'recipient_last_name' => $data['recipient_last_name'],
                'user_id' => $data['user_id'] ?? null,
                ...$this->resolveTotals($data, $subtotal),
            ]);

            foreach ($items as $item) {
                $offsiteOrder->items()->create($item['attributes']);
                $item['book']->decrement('stock', $item['attributes']['qty']);
            }

            $offsiteOrder->awardSap();
        });

        return redirect()->route('admin.offsite-orders.index')
            ->with('status', "Commande hors site {$offsiteOrder->ref} modifiée.");
    }

    public function destroy(OffsiteOrder $offsiteOrder)
    {
        DB::transaction(function () use ($offsiteOrder) {
            foreach ($offsiteOrder->items as $item) {
                $item->book?->increment('stock', $item->qty);
            }

            $offsiteOrder->revokeSap();
            $offsiteOrder->save();
            $offsiteOrder->delete();
        });

        return redirect()->route('admin.offsite-orders.index')->with('status', 'Commande hors site supprimée, stock restitué.');
    }

    public function showLink(Request $request, OffsiteOrder $offsiteOrder)
    {
        $recherche = trim((string) $request->get('recherche', ''));

        $resultats = $recherche !== ''
            ? User::where('name', 'like', '%'.$recherche.'%')->orderBy('name')->limit(20)->get()
            : collect();

        return view('admin.offsite-orders.link', [
            'offsiteOrder' => $offsiteOrder->load('user'),
            'recherche' => $recherche,
            'resultats' => $resultats,
        ]);
    }

    public function link(Request $request, OffsiteOrder $offsiteOrder)
    {
        $data = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        DB::transaction(function () use ($data, $offsiteOrder) {
            $offsiteOrder->revokeSap();
            $offsiteOrder->user_id = $data['user_id'] ?? null;
            $offsiteOrder->save();
            $offsiteOrder->awardSap();
        });

        return redirect()->route('admin.offsite-orders.index')->with(
            'status',
            $data['user_id'] ?? null
                ? "Commande {$offsiteOrder->ref} rattachée à ".User::find($data['user_id'])->name.'.'
                : "Commande {$offsiteOrder->ref} détachée de tout compte client."
        );
    }

    public function invoice(OffsiteOrder $offsiteOrder)
    {
        $pdf = Pdf::loadView('pdf.offsite-invoice', ['order' => $offsiteOrder->load('items', 'user')]);

        return $pdf->download("facture-{$offsiteOrder->ref}.pdf");
    }

    protected function validateData(Request $request, ?OffsiteOrder $offsiteOrder = null): array
    {
        return $request->validate([
            'date' => ['required', 'date'],
            'nature' => ['required', 'in:payee,offerte'],
            'payment_method' => ['nullable', 'in:especes,cb,cheque', 'required_if:nature,payee', 'prohibited_if:nature,offerte'],
            'recipient_first_name' => ['required', 'string', 'max:255'],
            'recipient_last_name' => ['required', 'string', 'max:255'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.book_id' => ['required', 'integer', 'exists:books,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
        ]);
    }

    /**
     * Regroupe les lignes par livre (un même titre a pu être saisi deux
     * fois), vérifie la disponibilité du stock pour la quantité totale
     * demandée, et prépare les lignes à créer avec le prix catalogue
     * figé au moment de la saisie.
     *
     * @return array{0: float, 1: array<int, array{attributes: array, book: Book}>}
     */
    protected function resolveItems(array $rawItems): array
    {
        $qtyByBook = [];
        foreach ($rawItems as $row) {
            $qtyByBook[$row['book_id']] = ($qtyByBook[$row['book_id']] ?? 0) + (int) $row['qty'];
        }

        $books = Book::whereIn('id', array_keys($qtyByBook))->get()->keyBy('id');

        $subtotal = 0.0;
        $items = [];

        foreach ($qtyByBook as $bookId => $qty) {
            $book = $books->get($bookId);

            if (! $book) {
                throw ValidationException::withMessages(['items' => 'Un des livres sélectionnés est introuvable.']);
            }

            if ($book->stock < $qty) {
                throw ValidationException::withMessages([
                    'items' => "Stock insuffisant pour « {$book->title} » : {$book->stock} exemplaire(s) disponible(s) pour {$qty} demandé(s).",
                ]);
            }

            $lineTotal = round((float) $book->price * $qty, 2);
            $subtotal += $lineTotal;

            $items[] = [
                'attributes' => [
                    'book_id' => $book->id,
                    'title' => $book->title,
                    'unit_price' => $book->price,
                    'qty' => $qty,
                    'line_total' => $lineTotal,
                ],
                'book' => $book,
            ];
        }

        return [round($subtotal, 2), $items];
    }

    /**
     * Un don est toujours à 0 € (donc jamais compté dans le chiffre
     * d'affaires, ni dans les points SAP) — quelle que soit la remise
     * saisie par erreur. Une vente applique la remise exceptionnelle
     * éventuelle au sous-total.
     */
    protected function resolveTotals(array $data, float $subtotal): array
    {
        if ($data['nature'] === 'offerte') {
            return ['discount_percent' => 0, 'subtotal' => $subtotal, 'discount' => $subtotal, 'total' => 0];
        }

        $discountPercent = (float) ($data['discount_percent'] ?? 0);
        $discount = round($subtotal * $discountPercent / 100, 2);

        return [
            'discount_percent' => $discountPercent,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => round($subtotal - $discount, 2),
        ];
    }
}
