<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use ZipArchive;

/**
 * Creates a timestamped backup of the MySQL/MariaDB database and private medical files.
 */
class ClinicBackupCommand extends Command
{
    protected $signature = 'clinic:backup {--keep-days=30 : Delete backups older than N days}';
    protected $description = 'Backup clinic database and external private medical files';

    public function handle()
    {
        $timestamp = now()->format('Y-m-d_His');
        $backupDir = storage_path("app/backups/{$timestamp}");
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        // 1. Database dump
        $dbHost = config('database.connections.mysql.host', '127.0.0.1');
        $dbPort = config('database.connections.mysql.port', '3306');
        $dbName = config('database.connections.mysql.database');
        $dbUser = config('database.connections.mysql.username');
        $dbPass = config('database.connections.mysql.password');

        $mysqldump = file_exists('D:\\xampp\\mysql\\bin\\mysqldump.exe')
            ? '"D:\\xampp\\mysql\\bin\\mysqldump.exe"'
            : 'mysqldump';

        $sqlFile = $backupDir . DIRECTORY_SEPARATOR . 'database.sql';
        $passPart = $dbPass !== '' && $dbPass !== null ? ' -p' . escapeshellarg($dbPass) : '';
        $cmd = sprintf(
            '%s -h %s -P %s -u %s%s %s > %s',
            $mysqldump,
            escapeshellarg($dbHost),
            escapeshellarg((string) $dbPort),
            escapeshellarg($dbUser),
            $passPart,
            escapeshellarg($dbName),
            escapeshellarg($sqlFile)
        );
        exec($cmd, $out, $exitCode);
        if ($exitCode === 0 && file_exists($sqlFile)) {
            $this->info("Database backed up: {$sqlFile}");
        } else {
            $this->warn('Database dump skipped or mysqldump unavailable.');
        }

        // 2. Private medical files ZIP archive
        $medicalRoot = storage_path('app/private/medical_files');
        $zipPath = $backupDir . DIRECTORY_SEPARATOR . 'medical_files.zip';

        if (is_dir($medicalRoot) && class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($medicalRoot, \FilesystemIterator::SKIP_DOTS)
                );
                foreach ($iterator as $file) {
                    if ($file->isFile()) {
                        $relative = ltrim(str_replace($medicalRoot, '', $file->getPathname()), DIRECTORY_SEPARATOR);
                        $zip->addFile($file->getPathname(), $relative);
                    }
                }
                $zip->close();
                $this->info("Medical files archived: {$zipPath}");
            }
        }

        return 0;
    }
}
