<?php

/**
 * Standalone diagnostic/reset script — deliberately NOT part of the Laravel
 * app (no bootstrap, no routing) so it works even if OPcache is serving
 * stale bytecode for the Laravel files: this is a brand-new file path the
 * cache has never seen, so PHP is forced to compile it fresh regardless of
 * opcache.validate_timestamps.
 *
 * Delete this file once you're done diagnosing — it's not needed for the
 * app to run.
 */

function read_install_token(): ?string
{
    $envFile = __DIR__.'/../.env';
    if (! is_file($envFile)) {
        return null;
    }

    foreach (file($envFile) as $line) {
        $line = trim($line);
        if (str_starts_with($line, 'INSTALL_TOKEN=')) {
            return trim(substr($line, strlen('INSTALL_TOKEN=')));
        }
    }

    return null;
}

$expected = read_install_token();
$given = $_GET['token'] ?? '';

if (! $expected || ! hash_equals($expected, (string) $given)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Not found.\n";
    exit;
}

header('Content-Type: text/plain; charset=UTF-8');

echo 'PHP version: '.PHP_VERSION."\n";
echo 'This file compiled fresh (proves this exact path was not cached).'."\n\n";

if (! function_exists('opcache_reset')) {
    echo "opcache_reset() n'existe pas ici : OPcache est probablement désactivé ou la fonction est bloquée (disable_functions).\n";
    echo "Ce n'est donc pas la cause du problème rencontré sur /installer/.\n";
    exit;
}

if (function_exists('opcache_get_status')) {
    $status = @opcache_get_status(false);
    if ($status) {
        echo 'OPcache activé : '.($status['opcache_enabled'] ? 'oui' : 'non')."\n";
        if (isset($status['opcache_statistics']['num_cached_scripts'])) {
            echo 'Scripts en cache avant purge : '.$status['opcache_statistics']['num_cached_scripts']."\n";
        }
    }
}

$ok = opcache_reset();
echo "\n".($ok ? 'OPcache vidé avec succès.' : "opcache_reset() a renvoyé false.")."\n";
