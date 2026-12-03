<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Sms\SmsSender;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Validation du numéro de téléphone mobile par code reçu par SMS —
 * redevenue obligatoire pour la livraison à domicile, Mondial Relay
 * exigeant un numéro de téléphone pour ce mode de livraison (voir
 * CheckoutController).
 */
class PhoneVerificationController extends Controller
{
    protected const CODE_VALID_MINUTES = 10;

    protected const RESEND_COOLDOWN_SECONDS = 60;

    protected const MAX_ATTEMPTS = 5;

    public function show(Request $request, SmsSender $sms)
    {
        $user = $request->user();

        abort_if(empty($user->phone), 404);

        if ($user->phone_verified_at) {
            return redirect()->route('compte', ['tab' => 'profil']);
        }

        $status = null;
        $error = null;

        if (! $user->phone_verification_code || $user->phone_verification_expires_at?->isPast()) {
            $error = $this->sendCode($user, $sms);
            $status = $error ? null : "Un code de validation vient de vous être envoyé par SMS au {$user->phone}.";
        }

        return view('account.phone-verification', [
            'phone' => $user->phone,
            'status' => $status,
            'error' => $error,
        ]);
    }

    public function resend(Request $request, SmsSender $sms)
    {
        $user = $request->user();

        abort_if(empty($user->phone) || $user->phone_verified_at, 404);

        if ($user->phone_verification_sent_at && $user->phone_verification_sent_at->diffInSeconds(now()) < self::RESEND_COOLDOWN_SECONDS) {
            return redirect()->route('compte.telephone.valider')->with('error', 'Patientez quelques instants avant de redemander un code.');
        }

        $error = $this->sendCode($user, $sms);

        return $error
            ? redirect()->route('compte.telephone.valider')->with('error', $error)
            : redirect()->route('compte.telephone.valider')->with('status', "Un nouveau code vient de vous être envoyé par SMS au {$user->phone}.");
    }

    public function verify(Request $request)
    {
        $user = $request->user();

        abort_if(empty($user->phone) || $user->phone_verified_at, 404);

        $data = $request->validate([
            'code' => ['required', 'string'],
        ]);

        if (! $user->phone_verification_code || $user->phone_verification_expires_at?->isPast()) {
            throw ValidationException::withMessages([
                'code' => 'Ce code a expiré — demandez-en un nouveau.',
            ]);
        }

        if ($user->phone_verification_attempts >= self::MAX_ATTEMPTS) {
            throw ValidationException::withMessages([
                'code' => 'Trop de tentatives — demandez un nouveau code.',
            ]);
        }

        if (! hash_equals((string) $user->phone_verification_code, $data['code'])) {
            $user->increment('phone_verification_attempts');

            throw ValidationException::withMessages([
                'code' => 'Code incorrect.',
            ]);
        }

        $user->phone_verified_at = now();
        $user->phone_verification_code = null;
        $user->phone_verification_expires_at = null;
        $user->phone_verification_sent_at = null;
        $user->phone_verification_attempts = 0;
        $user->save();

        return redirect()->route('compte', ['tab' => 'profil'])->with('status', 'Numéro de téléphone validé.');
    }

    /**
     * Génère et envoie un nouveau code par SMS — retourne un message
     * d'erreur en cas d'échec d'envoi (ex. config Brevo manquante,
     * panne), ou null si tout s'est bien passé.
     */
    protected function sendCode(User $user, SmsSender $sms): ?string
    {
        $code = (string) random_int(100000, 999999);

        $user->phone_verification_code = $code;
        $user->phone_verification_expires_at = now()->addMinutes(self::CODE_VALID_MINUTES);
        $user->phone_verification_sent_at = now();
        $user->phone_verification_attempts = 0;
        $user->save();

        try {
            $sms->send(
                $user->phone,
                "Les Éditions du Sapeur : votre code de validation est {$code}. Valable ".self::CODE_VALID_MINUTES.' minutes.',
                'phone-verification'
            );
        } catch (\Throwable $e) {
            return "Échec de l'envoi du SMS : {$e->getMessage()}";
        }

        return null;
    }
}
