<?php

namespace App\Console\AdminTasks;

/**
 * Une tâche d'administration automatique individuelle, exécutée
 * quotidiennement par la commande admin:taches (voir
 * App\Console\Commands\RunAdminTasks). Pour ajouter une nouvelle tâche :
 * créer une classe qui implémente cette interface dans ce même dossier,
 * puis l'ajouter à RunAdminTasks::TASKS.
 */
interface AdminTask
{
    /** Libellé affiché dans le résumé d'exécution (sortie de la commande). */
    public function description(): string;

    /** @return int Nombre d'éléments traités/modifiés par cette tâche. */
    public function run(): int;
}
