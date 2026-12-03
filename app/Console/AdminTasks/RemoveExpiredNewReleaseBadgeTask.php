<?php

namespace App\Console\AdminTasks;

use App\Models\Book;

/**
 * Décoche automatiquement le bandeau « Nouveauté » un mois après la date
 * de sortie prévisionnelle du roman — évite d'avoir à y penser
 * manuellement sur chaque fiche une fois le mois de lancement passé. Ne
 * touche pas aux romans sans date de sortie renseignée : leur bandeau
 * reste sous contrôle manuel, comme avant l'ajout de ce champ.
 */
class RemoveExpiredNewReleaseBadgeTask implements AdminTask
{
    public function description(): string
    {
        return 'Bandeaux « Nouveauté » retirés (date de sortie dépassée depuis un mois)';
    }

    public function run(): int
    {
        return Book::where('is_new', true)
            ->whereNotNull('release_date')
            ->where('release_date', '<=', now()->subMonth())
            ->update(['is_new' => false]);
    }
}
