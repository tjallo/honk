<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

#[Signature('honk:import-sqlite {path : The SQLite database file to copy from}')]
#[Description('Copies all data from a SQLite file into an empty database, for moving an instance to Postgres')]
final class ImportSqlite extends Command
{
    private const array SKIP = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

    public function handle(): int
    {
        $path = $this->argument('path');

        if (! is_file($path)) {
            $this->error('That file does not exist.');

            return self::FAILURE;
        }

        if (DB::table('users')->exists()) {
            $this->error('The target database already has users. Import into an empty, migrated database only.');

            return self::FAILURE;
        }

        config(['database.connections.import_source' => ['driver' => 'sqlite', 'database' => $path, 'prefix' => '', 'foreign_key_constraints' => false]]);
        $source = DB::connection('import_source');

        DB::transaction(function () use ($source): void {
            foreach ($this->tablesInOrder() as $table) {
                $count = 0;
                $batch = [];

                foreach ($source->table($table)->lazyById(500, column: Schema::hasColumn($table, 'id') ? 'id' : $this->firstColumn($table)) as $row) {
                    $batch[] = (array) $row;
                    $count++;

                    if (count($batch) === 500) {
                        DB::table($table)->insert($batch);
                        $batch = [];
                    }
                }

                if ($batch !== []) {
                    DB::table($table)->insert($batch);
                }

                $this->line("{$table}: {$count}");
            }

            $this->fixSequences();
        });

        $this->info('Done.');

        return self::SUCCESS;
    }

    /**
     * Parents before children, so foreign keys hold while inserting.
     *
     * @return list<string>
     */
    private function tablesInOrder(): array
    {
        $dependencies = [];

        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            if (! in_array($table, self::SKIP, true)) {
                $dependencies[$table] = array_values(array_unique(array_filter(
                    array_map(fn (array $key): string => (string) $key['foreign_table'], Schema::getForeignKeys($table)),
                    fn (string $parent): bool => $parent !== '' && ! in_array($parent, self::SKIP, true),
                )));
            }
        }

        $ordered = [];

        while ($dependencies !== []) {
            $ready = array_keys(array_filter($dependencies, fn (array $parents): bool => array_diff($parents, $ordered) === []));
            // A cycle would loop forever; take what is left in one go.
            $ready = $ready === [] ? array_keys($dependencies) : $ready;

            foreach ($ready as $table) {
                $ordered[] = $table;
                unset($dependencies[$table]);
            }
        }

        return $ordered;
    }

    private function firstColumn(string $table): string
    {
        return Schema::getColumnListing($table)[0];
    }

    private function fixSequences(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->tablesInOrder() as $table) {
            if (! Schema::hasColumn($table, 'id')) {
                continue;
            }

            // Tables with a UUID key (notifications) have no sequence.
            $sequence = DB::scalar("select pg_get_serial_sequence('\"{$table}\"', 'id')");

            if (is_string($sequence)) {
                DB::statement("select setval('{$sequence}', coalesce(max(id), 1), max(id) is not null) from \"{$table}\"");
            }
        }
    }
}
