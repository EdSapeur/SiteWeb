<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoginLog;
use Illuminate\Http\Request;

class LoginLogAdminController extends Controller
{
    public const PER_PAGE_OPTIONS = [10, 25, 100];

    public function index(Request $request)
    {
        $data = $request->validate([
            'date_debut' => ['nullable', 'date'],
            'date_fin' => ['nullable', 'date'],
        ]);

        $recherche = trim((string) $request->get('recherche', ''));
        $dateDebut = $data['date_debut'] ?? '';
        $dateFin = $data['date_fin'] ?? '';

        $perPage = (int) $request->get('par_page', self::PER_PAGE_OPTIONS[0]);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = self::PER_PAGE_OPTIONS[0];
        }

        $loginLogs = LoginLog::with('user')
            ->when($recherche !== '', fn ($q) => $q->whereHas(
                'user', fn ($q2) => $q2->where('name', 'like', '%'.$recherche.'%')
            ))
            ->when($dateDebut !== '', fn ($q) => $q->whereDate('logged_at', '>=', $dateDebut))
            ->when($dateFin !== '', fn ($q) => $q->whereDate('logged_at', '<=', $dateFin))
            ->latest('logged_at')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.connexions.index', [
            'loginLogs' => $loginLogs,
            'recherche' => $recherche,
            'dateDebut' => $dateDebut,
            'dateFin' => $dateFin,
            'perPage' => $perPage,
        ]);
    }
}
