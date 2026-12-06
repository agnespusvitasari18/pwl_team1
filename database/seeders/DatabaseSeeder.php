<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            MajorSeeder::class,
            AdminSeeder::class,
            DemoDataSeeder::class,
        ]);

        self::syncPostgresSequences();
    }

    /**
     * Menyelaraskan sequence auto-increment PostgreSQL dengan MAX(id) tiap tabel
     * agar insert berikutnya tidak bentrok setelah impor data atau migrasi database baru.
     */
    public static function syncPostgresSequences(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $tables = [
            'users',
            'majors',
            'student_profiles',
            'company_profiles',
            'internship_posts',
            'applications',
            'jobs',
            'failed_jobs',
            'migrations',
        ];

        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $row = DB::selectOne(
                "SELECT COALESCE(pg_get_serial_sequence(?, 'id'), pg_get_serial_sequence(?, 'id')) AS seq",
                [$table, "public.{$table}"]
            );

            if (! $row || ! $row->seq) {
                continue;
            }

            DB::statement(
                "SELECT setval(?, COALESCE((SELECT MAX(id) FROM \"{$table}\"), 1), (SELECT EXISTS (SELECT 1 FROM \"{$table}\")))",
                [$row->seq]
            );
        }
    }
}
