<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoginLog;

class LoginLogAdminController extends Controller
{
    public function index()
    {
        $loginLogs = LoginLog::with('user')->latest('logged_at')->take(50)->get();

        return view('admin.connexions.index', [
            'loginLogs' => $loginLogs,
        ]);
    }
}
