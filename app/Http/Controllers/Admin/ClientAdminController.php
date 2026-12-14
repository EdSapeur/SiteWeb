<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromoCode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientAdminController extends Controller
{
    public const PER_PAGE_OPTIONS = [10, 25, 100];

    public function index(Request $request)
    {
        $recherche = trim((string) $request->get('recherche', ''));

        $perPage = (int) $request->get('par_page', self::PER_PAGE_OPTIONS[0]);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = self::PER_PAGE_OPTIONS[0];
        }

        $clients = User::withCount('orders')
            ->withSum('orders as spent', 'total')
            ->when($recherche !== '', fn ($query) => $query->where('name', 'like', '%'.$recherche.'%'))
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.clients.index', [
            'clients' => $clients,
            'recherche' => $recherche,
            'perPage' => $perPage,
        ]);
    }

    public function show(Request $request, User $user)
    {
        $user->load([
            'addresses',
            'orders' => fn ($query) => $query->latest()->with('items'),
            'offsiteOrders' => fn ($query) => $query->latest('date')->with('items'),
            'manuscripts' => fn ($query) => $query->latest(),
            'promoCodes' => fn ($query) => $query->orderByDesc('valid_until'),
        ]);

        $activeCode = $user->promoCodes->first(fn ($p) => $p->isCurrentlyValid());
        $usedCodes = $user->promoCodes->whereNotNull('used_at')->sortByDesc('used_at');

        // Fusionne commandes du site et commandes hors site dans une seule
        // liste chronologique, pour que la fiche client montre tout au
        // même endroit (voir resources/views/admin/clients/show.blade.php).
        // Les deux viennent de tables différentes : la pagination se fait
        // donc "à la main" sur la collection déjà triée, plutôt que via
        // une requête paginée classique.
        $toutesLesCommandes = $user->orders->map(fn ($o) => (object) [
            'ref' => $o->ref,
            'date' => $o->created_at,
            'articles' => $o->items->sum('qty'),
            'total' => $o->total,
            'label' => $o->statusLabel(),
            'color' => $o->statusColor(),
            'recipient' => null,
            'invoiceUrl' => route('admin.orders.invoice', $o),
        ])->concat($user->offsiteOrders->map(fn ($o) => (object) [
            'ref' => $o->ref,
            'date' => $o->date,
            'articles' => $o->items->sum('qty'),
            'total' => $o->total,
            'label' => $o->natureLabel().' (hors site)',
            'color' => $o->nature === 'payee' ? 'var(--blue)' : 'var(--purple)',
            'recipient' => $o->nature === 'offerte' ? $o->recipientName() : null,
            'invoiceUrl' => route('admin.offsite-orders.invoice', $o),
        ]))->sortByDesc('date')->values();

        $commandesPerPage = $this->resolvePerPage($request, 'commandes_par_page');
        $commandesPage = $request->integer('commandes_page', 1);
        $commandes = (new LengthAwarePaginator(
            $toutesLesCommandes->forPage($commandesPage, $commandesPerPage)->values(),
            $toutesLesCommandes->count(),
            $commandesPerPage,
            $commandesPage,
            ['pageName' => 'commandes_page', 'path' => $request->url()]
        ))->withQueryString();

        $connexionsPerPage = $this->resolvePerPage($request, 'connexions_par_page');
        $loginLogs = $user->loginLogs()->latest('logged_at')
            ->paginate($connexionsPerPage, ['*'], 'connexions_page')
            ->withQueryString();

        return view('admin.clients.show', [
            'client' => $user,
            'commandes' => $commandes,
            'commandesPerPage' => $commandesPerPage,
            'loginLogs' => $loginLogs,
            'connexionsPerPage' => $connexionsPerPage,
            'activeCode' => $activeCode,
            'usedCodes' => $usedCodes,
            'availablePromoCodes' => PromoCode::availableForAssignment()->orderBy('code')->get(),
        ]);
    }

    protected function resolvePerPage(Request $request, string $key): int
    {
        $perPage = (int) $request->get($key, self::PER_PAGE_OPTIONS[0]);

        return in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : self::PER_PAGE_OPTIONS[0];
    }

    public function assignPromoCode(Request $request, User $user)
    {
        $data = $request->validate([
            'promo_code_id' => ['required', 'integer', 'exists:promo_codes,id'],
        ]);

        $promoCode = PromoCode::availableForAssignment()->find($data['promo_code_id']);

        if (! $promoCode) {
            return redirect()->route('admin.clients.show', $user)
                ->with('error', "Ce code n'est plus disponible (déjà affecté ou hors validité).");
        }

        $promoCode->update(['user_id' => $user->id]);

        return redirect()->route('admin.clients.show', $user)->with('status', "Code promo {$promoCode->code} affecté à {$user->name}.");
    }

    public function export(User $user): StreamedResponse
    {
        $user->load(['orders.items', 'addresses']);

        return response()->streamDownload(function () use ($user) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Nom', 'Email', 'Client depuis', 'Commandes', 'Total dépensé']);
            fputcsv($out, [
                $user->name,
                $user->email,
                $user->created_at->format('d/m/Y'),
                $user->orders->count(),
                number_format((float) $user->orders->sum('total'), 2, ',', ''),
            ]);
            fputcsv($out, []);
            fputcsv($out, ['Référence commande', 'Date', 'Statut', 'Total']);
            foreach ($user->orders as $order) {
                fputcsv($out, [$order->ref, $order->created_at->format('d/m/Y'), $order->statusLabel(), $order->total]);
            }
            fclose($out);
        }, 'client-'.$user->id.'.csv', ['Content-Type' => 'text/csv']);
    }

    public function destroy(User $user)
    {
        $user->delete();

        return redirect()->route('admin.clients.index')->with('status', 'Client et données supprimés (RGPD).');
    }
}
