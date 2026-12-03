<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * One-time web installer for hosts with FTP-only access (no SSH/artisan
 * CLI available), e.g. IONOS shared "Webhosting" plans. Guarded by
 * INSTALL_TOKEN so it can safely be left in place.
 *
 * Split into separate steps (migrate, then seed) rather than one big
 * request: some shared hosts kill long-running PHP processes at the
 * process-manager level (FPM request_terminate_timeout, memory ulimit),
 * which bypasses PHP's own exception handling entirely and shows a raw
 * server error instead of ours. Smaller steps stay well under that.
 */
class InstallerController extends Controller
{
    public function index(string $token)
    {
        $this->checkToken($token);

        return view('installer', [
            'step' => 'index',
            'migrated' => $this->isMigrated(),
            'seeded' => File::exists($this->flag('seeded')),
            'token' => $token,
            'output' => null,
            'error' => null,
        ]);
    }

    public function migrate(string $token)
    {
        $this->checkToken($token);

        @set_time_limit(120);

        try {
            Artisan::call('migrate', ['--force' => true]);
            $output = Artisan::output();
            File::put($this->flag('migrated'), now()->toDateTimeString());

            // Needed for uploaded files (book covers, manuscript PDFs...) to be
            // reachable at all — without it, Storage::url() points at a path
            // that 404s. Some hosts disable PHP's symlink(), hence the
            // separate try/catch: a failure here shouldn't hide that the
            // migration itself succeeded.
            try {
                Artisan::call('storage:link');
                $output .= "\n".Artisan::output();
            } catch (\Throwable $e) {
                $output .= "\nLien de stockage (storage:link) : ".$e->getMessage();
            }

            return view('installer', [
                'step' => 'migrate',
                'migrated' => true,
                'seeded' => File::exists($this->flag('seeded')),
                'token' => $token,
                'output' => $output,
                'error' => null,
            ]);
        } catch (\Throwable $e) {
            return view('installer', [
                'step' => 'migrate',
                'migrated' => $this->isMigrated(),
                'seeded' => false,
                'token' => $token,
                'output' => null,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function seed(string $token)
    {
        $this->checkToken($token);

        @set_time_limit(120);

        try {
            Artisan::call('db:seed', ['--force' => true]);
            File::put($this->flag('seeded'), now()->toDateTimeString());

            return view('installer', [
                'step' => 'seed',
                'migrated' => true,
                'seeded' => true,
                'token' => $token,
                'output' => Artisan::output(),
                'error' => null,
            ]);
        } catch (\Throwable $e) {
            return view('installer', [
                'step' => 'seed',
                'migrated' => $this->isMigrated(),
                'seeded' => false,
                'token' => $token,
                'output' => null,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Pas une étape d'installation à proprement parler : contrairement à
     * migrer/seed, celle-ci n'est pas censée être lancée une fois pour
     * toutes, mais autant de fois que nécessaire pendant les campagnes de
     * test précédant le lancement officiel (nouveau prestataire de
     * paiement, nouvelle option de livraison...). Vide uniquement les
     * données de test — le catalogue et le compte gestionnaire restent
     * intacts.
     */
    public function resetTestData(Request $request, string $token)
    {
        $this->checkToken($token);

        @set_time_limit(120);

        try {
            $params = ['--force' => true];

            if ($request->boolean('garder-comptes')) {
                $params['--keep-users'] = true;
            }

            Artisan::call('app:reset-test-data', $params);

            return view('installer', [
                'step' => 'reset',
                'migrated' => $this->isMigrated(),
                'seeded' => File::exists($this->flag('seeded')),
                'token' => $token,
                'output' => Artisan::output(),
                'error' => null,
            ]);
        } catch (\Throwable $e) {
            return view('installer', [
                'step' => 'reset',
                'migrated' => $this->isMigrated(),
                'seeded' => File::exists($this->flag('seeded')),
                'token' => $token,
                'output' => null,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Vide les caches de vues/config/application compilées — nécessaire
     * après avoir remplacé un fichier .blade.php (ou toute config) par FTP :
     * constaté en usage réel qu'un fichier .blade.php re-uploadé continuait
     * d'afficher l'ancien contenu tant que ce cache n'était pas vidé (la
     * simple comparaison de dates de modification entre le fichier source
     * et sa version compilée ne suffit pas toujours à la détecter sur cet
     * hébergement, contrairement à ce qu'on attendrait par défaut de
     * Laravel). Vide aussi OPcache par la même occasion (déjà repéré comme
     * source de bytecode PHP obsolète après un remplacement de fichier —
     * voir public/opcache-reset.php), au cas où le même souci toucherait
     * d'autres fichiers PHP que des vues.
     */
    public function clearCaches(string $token)
    {
        $this->checkToken($token);

        try {
            Artisan::call('view:clear');
            $output = Artisan::output();

            Artisan::call('config:clear');
            $output .= "\n".Artisan::output();

            Artisan::call('cache:clear');
            $output .= "\n".Artisan::output();

            if (function_exists('opcache_reset')) {
                $output .= "\n".(opcache_reset() ? 'OPcache vidé.' : 'opcache_reset() a renvoyé false.')."\n";
            }

            return view('installer', [
                'step' => 'clear-caches',
                'migrated' => $this->isMigrated(),
                'seeded' => File::exists($this->flag('seeded')),
                'token' => $token,
                'output' => $output,
                'error' => null,
            ]);
        } catch (\Throwable $e) {
            return view('installer', [
                'step' => 'clear-caches',
                'migrated' => $this->isMigrated(),
                'seeded' => File::exists($this->flag('seeded')),
                'token' => $token,
                'output' => null,
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function checkToken(string $token): void
    {
        $expected = config('app.install_token');

        abort_if(! $expected || ! hash_equals((string) $expected, $token), 404);
    }

    /**
     * True only once every migration file has actually run — not just once
     * the "books" table exists. That table is created by the very first
     * migration and stays forever, so checking only its presence made this
     * page claim "done" and hide the button even when a later update had
     * shipped new, still-pending migration files.
     */
    protected function isMigrated(): bool
    {
        try {
            if (! Schema::hasTable('books')) {
                return false;
            }

            $migrator = app('migrator');
            $ran = $migrator->getRepository()->getRan();
            $files = $migrator->getMigrationFiles(database_path('migrations'));

            return count(array_diff(array_keys($files), $ran)) === 0;
        } catch (\Throwable) {
            return false;
        }
    }

    protected function flag(string $name): string
    {
        return storage_path("installed-{$name}.flag");
    }
}
