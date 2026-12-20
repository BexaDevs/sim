<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Daily database backup for cPanel (no mysqldump/SSH needed): every table as gzipped JSON lines
 * {"table":..,"row":{..}} under storage/app/backups, newest 7 kept. Message content in the database is
 * already end-to-end ciphertext, so a leaked backup never reveals SMS text.
 */
class Backup extends Command
{
    protected $signature = 'simping:backup';

    protected $description = 'Write a gzipped JSON-lines backup of the database (keeps the newest 7)';

    public const KEEP = 7;

    public function handle(): int
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir, 0700);
        // storage/ is outside public_html, but deny the web in case the docroot is ever misconfigured.
        File::put($dir.'/.htaccess', "Require all denied\nDeny from all\n");

        $name = 'simping-'.now()->format('Y-m-d-His').'.jsonl.gz';
        $tmp = $dir.'/.'.$name.'.part';
        $gz = gzopen($tmp, 'wb6');
        $tables = 0;
        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            $tables++;
            // Stream in chunks so a big table never loads into memory at once.
            DB::table($table)->orderByRaw('1')->chunk(500, function ($rows) use ($gz, $table) {
                foreach ($rows as $row) {
                    gzwrite($gz, json_encode(['table' => $table, 'row' => (array) $row], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)."\n");
                }
            });
        }
        gzclose($gz);
        rename($tmp, $dir.'/'.$name);
        @chmod($dir.'/'.$name, 0600);

        $all = File::glob($dir.'/simping-*.jsonl.gz');
        usort($all, fn ($a, $b) => filemtime($b) <=> filemtime($a));
        foreach (array_slice($all, self::KEEP) as $old) {
            File::delete($old);
        }

        $this->info("Backup {$name}: {$tables} tables");

        return self::SUCCESS;
    }
}
