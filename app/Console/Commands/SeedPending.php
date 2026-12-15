<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Corre los seeders de database/seeders que todavia no se corrieron en ESTA base
 * (queda registro en la tabla seeder_runs). Lo usa deploy.sh.
 *
 * Regla: cada seeder tiene que ser idempotente (se puede correr dos veces sin pisar datos
 * que el comercio cambio desde el panel, como los precios).
 */
class SeedPending extends Command
{
    protected $signature = 'salade:seed-pending {--list : solo mostrar los pendientes, sin correrlos}';

    protected $description = 'Corre los seeders nuevos (los que todavia no se corrieron en esta base)';

    public function handle(): int
    {
        $ran = DB::table('seeder_runs')->pluck('seeder')->all();
        $pending = [];

        foreach (glob(database_path('seeders/*Seeder.php')) ?: [] as $file) {
            $class = 'Database\\Seeders\\'.basename($file, '.php');
            if ($class !== 'Database\\Seeders\\DatabaseSeeder' && ! in_array($class, $ran, true)) {
                $pending[] = $class;
            }
        }
        sort($pending);

        if ($this->option('list')) {
            foreach ($pending as $class) {
                $this->line($class);
            }

            return self::SUCCESS;
        }

        foreach ($pending as $class) {
            $this->info("Seeder nuevo: {$class}");
            $code = $this->call('db:seed', ['--class' => $class, '--force' => true]);
            if ($code !== self::SUCCESS) {
                $this->error("Fallo {$class}: no se registra, se reintenta en el proximo deploy.");

                return self::FAILURE;
            }
            DB::table('seeder_runs')->insert(['seeder' => $class, 'ran_at' => now()]);
        }

        $this->info($pending ? count($pending).' seeder(s) corridos.' : 'No hay seeders nuevos.');

        return self::SUCCESS;
    }
}
