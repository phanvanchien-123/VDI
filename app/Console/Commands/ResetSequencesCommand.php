<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ResetSequencesCommand extends Command
{
    protected $signature = 'db:reset-sequences {--table= : Reset sequence for specific table}';

    protected $description = 'Reset PostgreSQL sequences to match current max ID values';

    public function handle(): int
    {
        $connection = config('database.default');
        
        if ($connection !== 'pgsql') {
            $this->info('This command only applies to PostgreSQL databases.');
            return Command::SUCCESS;
        }

        $specificTable = $this->option('table');

        if ($specificTable) {
            $this->resetSequence($specificTable);
        } else {
            $this->resetAllSequences();
        }

        return Command::SUCCESS;
    }

    protected function resetSequence(string $table): void
    {
        try {
            $maxId = DB::table($table)->max('id') ?? 0;
            $sequence = "{$table}_id_seq";
            
            DB::statement("SELECT setval('{$sequence}', ?, false)", [$maxId + 1]);
            
            $this->info("{$table}: sequence reset to " . ($maxId + 1));
        } catch (\Exception $e) {
            $this->warn("{$table}: " . $e->getMessage());
        }
    }

    protected function resetAllSequences(): void
    {
        $this->info('Resetting all PostgreSQL sequences...');

        // Get all tables with 'id' column that have sequences
        $tables = DB::select("
            SELECT table_name 
            FROM information_schema.columns 
            WHERE table_schema = 'public' 
            AND column_name = 'id' 
            AND column_default LIKE 'nextval%'
        ");

        if (empty($tables)) {
            $this->info('No tables with auto-increment sequences found.');
            return;
        }

        foreach ($tables as $table) {
            $this->resetSequence($table->table_name);
        }

        $this->newLine();
        $this->info('All sequences have been reset.');
    }
}

