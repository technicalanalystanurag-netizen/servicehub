<?php

namespace App\Console\Commands;

use App\Support\QaEnvironment;
use Database\Seeders\QaDemoDataSeeder;
use Illuminate\Console\Command;
use Throwable;

class SeedQaDemoData extends Command
{
    protected $signature = 'qa:seed';

    protected $description = 'Idempotently seed synthetic demo records in an isolated QA database';

    public function handle(): int
    {
        try {
            QaEnvironment::assertIsolated();
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->call('db:seed', [
            '--class' => QaDemoDataSeeder::class,
            '--force' => true,
        ]);

        $this->info('Synthetic QA demo data is ready.');

        return self::SUCCESS;
    }
}
