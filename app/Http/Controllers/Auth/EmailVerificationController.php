<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    public function notice(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('compte');
        }

        return view('auth.verify-email');
    }

    public function verify(EmailVerificationRequest $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('compte')->with('status', 'Votre adresse e-mail est déjà confirmée.');
        }

        $request->fulfill();

        return redirect()->route('compte')->with('status', 'Adresse e-mail confirmée, merci ! Vous pouvez maintenant passer commande.');
    }

    public function resend(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('compte');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', "Un nouvel e-mail de confirmation vient d'être envoyé.");
    }
}
