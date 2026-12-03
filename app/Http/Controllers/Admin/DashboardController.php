<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\OffsiteOrder;
use App\Models\OffsiteOrderItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PromoCode;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Compte comme chiffre d'affaires tout ce qui n'est ni en attente
        // (pas encore confirmé) ni annulé — ce qui inclut, une fois
        // livrée, une commande "Terminée" normalement ou "Retournée" :
        // seul un retour qui va jusqu'à "Annulée" sort des statistiques.
        $excludedStatuses = ['en_attente', 'annulee'];

        $caSiteDuMois = Order::whereNotIn('status', $excludedStatuses)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('total');

        $caSiteMoisDernier = Order::whereNotIn('status', $excludedStatuses)
            ->whereMonth('created_at', now()->subMonthNoOverflow()->month)
            ->whereYear('created_at', now()->subMonthNoOverflow()->year)
            ->sum('total');

        // Un don "hors site" a toujours un total à 0 € (voir
        // OffsiteOrder::awardSap()) : l'inclure sans distinction de
        // nature revient donc déjà à ne compter que les ventes.
        $caHorsSiteDuMois = OffsiteOrder::whereMonth('date', now()->month)
            ->whereYear('date', now()->year)
            ->sum('total');

        $caHorsSiteMoisDernier = OffsiteOrder::whereMonth('date', now()->subMonthNoOverflow()->month)
            ->whereYear('date', now()->subMonthNoOverflow()->year)
            ->sum('total');

        $caDuMois = $caSiteDuMois + $caHorsSiteDuMois;
        $caMoisDernier = $caSiteMoisDernier + $caHorsSiteMoisDernier;

        $evolution = $caMoisDernier > 0
            ? round((($caDuMois - $caMoisDernier) / $caMoisDernier) * 100)
            : null;

        $commandesCount = Order::count();

        // "Exemplaires écoulés" suit le mouvement de stock : un don hors
        // site baisse le stock tout autant qu'une vente, il est donc
        // compté ici aussi. Le classement des meilleures ventes, lui,
        // exclut les dons (voir bestSellersHorsSite ci-dessous).
        $exemplairesVendusSite = (int) OrderItem::whereHas('order', fn ($q) => $q->where('status', '!=', 'annulee'))
            ->sum('qty');
        $exemplairesVendusHorsSite = (int) OffsiteOrderItem::sum('qty');
        $exemplairesVendus = $exemplairesVendusSite + $exemplairesVendusHorsSite;

        $alertesStock = Book::get()->filter->isLowStock()->count();

        $bestSellersSite = OrderItem::select('book_id', DB::raw('SUM(qty) as sold'), DB::raw('SUM(line_total) as revenue'))
            ->whereNotNull('book_id')
            ->whereHas('order', fn ($q) => $q->where('status', '!=', 'annulee'))
            ->groupBy('book_id')
            ->get();

        // Un don hors site ("offerte") compte dans "Exemplaires écoulés"
        // ci-dessus (c'est bien du stock sorti), mais pas dans le
        // classement des meilleures ventes, qui ne reflète que les
        // ventes réelles (site + hors site payées).
        $bestSellersHorsSite = OffsiteOrderItem::select('book_id', DB::raw('SUM(qty) as sold'), DB::raw('SUM(line_total) as revenue'))
            ->whereNotNull('book_id')
            ->whereHas('offsiteOrder', fn ($q) => $q->where('nature', 'payee'))
            ->groupBy('book_id')
            ->get();

        $bestSellers = $bestSellersSite->concat($bestSellersHorsSite)
            ->groupBy('book_id')
            ->map(fn ($rows) => (object) [
                'book_id' => $rows->first()->book_id,
                'sold' => $rows->sum('sold'),
                'revenue' => $rows->sum('revenue'),
            ])
            ->sortByDesc('sold')
            ->take(5)
            ->values();

        $books = Book::whereIn('id', $bestSellers->pluck('book_id'))->get()->keyBy('id');
        $bestSellers->each(fn ($row) => $row->book = $books->get($row->book_id));

        $maxSold = (int) ($bestSellers->max('sold') ?: 1);

        $filtre = $request->get('filtre', 'tous');
        $promoCodesQuery = PromoCode::with('user')->latest();
        match ($filtre) {
            'disponibles' => $promoCodesQuery->availableForAssignment(),
            'affectes' => $promoCodesQuery->affectes(),
            'utilises' => $promoCodesQuery->utilises(),
            'expires' => $promoCodesQuery->expiresSansUtilisation(),
            default => null,
        };

        return view('admin.dashboard', [
            'caSiteDuMois' => $caSiteDuMois,
            'caHorsSiteDuMois' => $caHorsSiteDuMois,
            'caDuMois' => $caDuMois,
            'evolution' => $evolution,
            'commandesCount' => $commandesCount,
            'exemplairesVendus' => $exemplairesVendus,
            'alertesStock' => $alertesStock,
            'bestSellers' => $bestSellers,
            'maxSold' => $maxSold,
            'promoCodes' => $promoCodesQuery->get(),
            'filtre' => $filtre,
        ]);
    }

    public function storePromo(Request $request)
    {
        $data = $request->validate([
            'percent_off' => ['required', 'numeric', 'min:0.5', 'max:'.PromoCode::MAX_PERCENT_OFF],
            'valid_from' => ['required', 'date'],
            'valid_until' => ['required', 'date', 'after_or_equal:valid_from'],
        ]);

        PromoCode::create([
            'code' => PromoCode::generateUniqueCode('Z'),
            'percent_off' => $data['percent_off'],
            'valid_from' => Carbon::parse($data['valid_from'])->startOfDay(),
            'valid_until' => Carbon::parse($data['valid_until'])->endOfDay(),
        ]);

        return redirect()->route('admin.dashboard')->with('status', 'Code promo créé.');
    }
}
