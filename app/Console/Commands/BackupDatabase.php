<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database {--prune-days=14 : Delete backups older than this many days}';

    protected $description = 'Dump the application database to storage/app/backups and prune old backups';

    public function handle(): int
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->warn('Backup skipped: only MySQL is supported (current driver: '
                .DB::getDriverName().').');

            return self::SUCCESS;
        }

        $connection = config('database.connections.mysql');
        $disk = Storage::build([
            'driver' => 'local',
            'root' => storage_path('app/backups'),
        ]);

        $filename = 'backup-'.now()->format('Y-m-d-His').'.sql';

        $dump = [
            config('database.backup.mysqldump_path', 'mysqldump'),
            '--single-transaction',
            '--routines',
            '--no-tablespaces',
            '--skip-add-locks',
            '--user='.$connection['username'],
            '--host='.($connection['host'] ?? '127.0.0.1'),
            '--port='.($connection['port'] ?? '3306'),
            $connection['database'],
        ];

        $this->info('Dumping database to '.$filename.' …');

        $process = new Process($dump, null, array_merge(
            $_ENV,
            $_SERVER,
            ['MYSQL_PWD' => (string) ($connection['password'] ?? '')]
        ));

        $process->setTimeout(300);

        $process->run(function ($type, $buffer) {
            fwrite($type === Process::OUT ? STDOUT : STDERR, $buffer);
        });

        if (! $process->isSuccessful()) {
            $this->error('mysqldump failed: '.$process->getErrorOutput());

            return self::FAILURE;
        }

        $disk->put($filename, $process->getOutput());

        // Prune old backups.
        $pruneDays = (int) $this->option('prune-days');
        $cutoff = now()->subDays($pruneDays)->timestamp;

        foreach ($disk->files() as $file) {
            $mtime = $disk->lastModified($file);
            if ($mtime !== null && $mtime < $cutoff) {
                $disk->delete($file);
                $this->info('Pruned old backup: '.$file);
            }
        }

        $this->info('Backup complete: storage/app/backups/'.$filename);

        return self::SUCCESS;
    }
}
