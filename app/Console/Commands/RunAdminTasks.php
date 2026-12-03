<?php

namespace App\Console\Commands;

use App\Console\AdminTasks\RemoveExpiredNewReleaseBadgeTask;
use Illuminate\Console\Command;

/**
 * Point d'entrée unique pour toutes les tâches d'administration
 * automatiques quotidiennes (voir app/Console/AdminTasks) — regroupées
 * dans une seule commande plutôt que dans des commandes séparées, pour
 * n'avoir qu'une seule route cron à maintenir côté hébergeur à chaque
 * nouvelle tâche ajoutée.
 *
 * Pour ajouter une tâche : créer une classe dans app/Console/AdminTasks
 * qui implémente AdminTask, puis l'ajouter à self::TASKS ci-dessous.
 *
 * Triggered by a hosting-panel cron job calling GET
 * /cron/{CRON_TOKEN}/taches-admin (see CronController) rather than this
 * command directly — same reasoning as SendBirthdayEmails/
 * SendNewReleaseAlerts : IONOS shared "Webhosting" plans have no SSH/CLI
 * access.
 */
class RunAdminTasks extends Command
{
    protected $signature = 'admin:taches {--origin= : IP + user-agent de l\'appelant HTTP, transmis par CronController}';

    protected $description = "Exécute les tâches d'administration automatiques quotidiennes";

    /** @var array<class-string<\App\Console\AdminTasks\AdminTask>> */
    protected const TASKS = [
        RemoveExpiredNewReleaseBadgeTask::class,
    ];

    public function handle(): int
    {
        foreach (self::TASKS as $taskClass) {
            $task = new $taskClass;
            $count = $task->run();

            $this->info("{$task->description()} : {$count}");
        }

        return self::SUCCESS;
    }
}
