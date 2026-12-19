<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function show()
    {
        if (Auth::check()) {
            return redirect()->route('compte');
        }

        return view('auth.connexion');
    }

    public function login(Request $request)
    {
        $credentials = Validator::make($request->all(), [
            'email' => ['required', 'email'],
            'password' => ['required'],
        ])->validateWithBag('login');

        if (! Auth::attempt($credentials, true)) {
            throw ValidationException::withMessages([
                'email' => 'Identifiants incorrects.',
            ])->errorBag('login');
        }

        // A browser can otherwise end up authenticated as both a customer
        // and the site manager at once (two separate guards, two separate
        // sessions living side by side), which causes odd behaviour across
        // pages built assuming only one identity at a time.
        Auth::guard('admin')->logout();

        $request->session()->regenerate();

        $this->forgetAdminIntendedUrl($request);

        return redirect()->intended(route('compte'));
    }

    public function register(Request $request)
    {
        $data = Validator::make($request->all(), [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'birth_date' => ['nullable', 'date'],
            'newsletter_opt_in' => ['sometimes', 'boolean'],
        ])->validateWithBag('register');

        $user = User::create([
            'name' => trim($data['first_name'].' '.$data['last_name']),
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'birth_date' => $data['birth_date'] ?? null,
            'new_releases_email_opt_in' => $request->boolean('newsletter_opt_in'),
        ]);

        event(new Registered($user));

        Auth::guard('admin')->logout();
        Auth::login($user);
        $request->session()->regenerate();

        $this->forgetAdminIntendedUrl($request);

        return redirect()->intended(route('compte'))
            ->with('status', 'Votre compte a été créé. Consultez vos e-mails pour confirmer votre adresse avant de passer commande.');
    }

    /**
     * Si le gestionnaire était connecté et que sa session admin a expiré
     * (ou a été invalidée) pendant qu'il naviguait dans le back-office,
     * Laravel a mémorisé la page admin visée dans la session
     * (`url.intended`) avant de le renvoyer vers la page de connexion
     * admin. Si ce même navigateur sert ensuite à se connecter à un
     * compte client, `redirect()->intended()` ci-dessus renverrait vers
     * cette page admin — qui exige le guard admin et renvoie donc aussitôt
     * vers le formulaire de connexion du gestionnaire, au lieu de la page
     * client attendue. On ignore cette valeur mémorisée si elle pointe
     * vers le back-office.
     */
    protected function forgetAdminIntendedUrl(Request $request): void
    {
        $intended = $request->session()->get('url.intended');

        if ($intended && str(parse_url($intended, PHP_URL_PATH) ?? '')->startsWith('/admin')) {
            $request->session()->forget('url.intended');
        }
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
