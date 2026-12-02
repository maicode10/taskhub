<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

// MEMBER 4 - BACKUP AND RESTORE (admin only, the route group checks the role)
class BackupController extends Controller
{
    // ---------- the folder where the backup files are saved ----------
    // it is inside storage/app/private, so nobody can open it from the browser
    private function folder(): string
    {
        $folder = storage_path('app/private/backups');
        File::ensureDirectoryExists($folder);
        return $folder;
    }


    // ---------- the full path of mysqldump or mysql ----------
    private function program(string $name): string
    {
        // on Windows the file ends with .exe
        if (PHP_OS_FAMILY === 'Windows') {
            $name .= '.exe';
        }

        $bin = rtrim((string) config('backup.mysql_bin'), '/\\');

        return $bin === '' ? $name : $bin . DIRECTORY_SEPARATOR . $name;
    }


    // ---------- the database login, taken from the .env file ----------
    private function db(): array
    {
        $c = config('database.connections.mysql');

        return [
            'host'     => $c['host'],
            'port'     => (string) $c['port'],
            'user'     => $c['username'],
            'password' => (string) $c['password'],
            'name'     => $c['database'],
        ];
    }


    // ---------- only accept file names that WE made ----------
    // example: taskhub_20261203_143000.sql
    // this stops somebody from typing ../../.env as the file name
    private function validName(string $file): bool
    {
        return preg_match('/^taskhub_\d{8}_\d{6}\.sql$/', $file) === 1;
    }


    // ---------- show the page ----------
    public function index()
    {
        $backups = [];

        foreach (glob($this->folder() . '/taskhub_*.sql') as $path) {
            $name = basename($path);

            if ($this->validName($name)) {
                $backups[] = [
                    'name' => $name,
                    'size' => round(filesize($path) / 1024, 1),   // in KB
                    'date' => date('M d, Y h:i A', filemtime($path)),
                    'time' => filemtime($path),
                ];
            }
        }

        // newest first
        usort($backups, fn ($a, $b) => $b['time'] <=> $a['time']);

        return view('admin.backups.index', compact('backups'));
    }


    // ---------- make a backup ----------
    public function store()
    {
        $name = $this->makeBackup();

        if (!$name) {
            return back()->with('error', 'The backup failed. Please check that MySQL is running and try again.');
        }

        Audit::log('backup_created', "Created backup file {$name}");

        return back()->with('success', "Backup created: {$name}");
    }


    // ---------- restore from a backup ----------
    public function restore($file)
    {
        $path = $this->folder() . DIRECTORY_SEPARATOR . $file;

        if (!$this->validName($file) || !is_file($path)) {
            return back()->with('error', 'That backup file was not found.');
        }

        // safety first: save the current data before we replace it,
        // so a wrong restore can still be undone
        if (!$this->makeBackup()) {
            return back()->with('error', 'Could not save the current data first, so nothing was restored.');
        }

        $db = $this->db();

        $process = new Process(
            [
                $this->program('mysql'),
                '--host=' . $db['host'],
                '--port=' . $db['port'],
                '--user=' . $db['user'],
                $db['name'],
            ],
            null,
            $this->passwordEnv($db)
        );

        // feed the .sql file into mysql, like typing it in the console
        $stream = fopen($path, 'r');
        $process->setInput($stream);
        $process->setTimeout(120);
        $process->run();
        fclose($stream);

        if (!$process->isSuccessful()) {
            Log::error('Restore failed: ' . $process->getErrorOutput());
            return back()->with('error', 'The restore failed. A backup of your current data was saved before the attempt. Please try again.');
        }

        Audit::log('backup_restored', "Restored the database from {$file}");

        return back()->with('success', "Database restored from {$file}");
    }


    // ---------- download a backup (to keep a copy on a flash drive) ----------
    public function download($file)
    {
        $path = $this->folder() . DIRECTORY_SEPARATOR . $file;

        if (!$this->validName($file) || !is_file($path)) {
            return back()->with('error', 'That backup file was not found.');
        }

        Audit::log('backup_downloaded', "Downloaded backup file {$file}");

        return response()->download($path);
    }


    // ---------- helper: run mysqldump and save the .sql file ----------
    // returns the file name, or null if it failed
    private function makeBackup(): ?string
    {
        $db   = $this->db();
        $name = 'taskhub_' . now()->format('Ymd_His') . '.sql';
        $path = $this->folder() . DIRECTORY_SEPARATOR . $name;

        $process = new Process(
            [
                $this->program('mysqldump'),
                '--host=' . $db['host'],
                '--port=' . $db['port'],
                '--user=' . $db['user'],
                '--single-transaction',
                '--ignore-table=' . $db['name'] . '.sessions',   // do not log everybody out
                '--result-file=' . $path,
                $db['name'],
            ],
            null,
            $this->passwordEnv($db)
        );

        $process->setTimeout(120);
        $process->run();

        // if it failed or the file is empty, delete it and say no
        if (!$process->isSuccessful() || !is_file($path) || filesize($path) === 0) {
            Log::error('Backup failed: ' . $process->getErrorOutput());
            if (is_file($path)) {
                unlink($path);
            }
            return null;
        }

        return $name;
    }


    // ---------- helper: settings we give to mysqldump and mysql ----------
    private function passwordEnv(array $db): array
    {
        $env = [];

        // Windows needs SystemRoot, or mysqldump cannot open a connection
        // (error 10106). "php artisan serve" removes it, so we add it back.
        if (PHP_OS_FAMILY === 'Windows') {
            $env['SystemRoot'] = getenv('SystemRoot') ?: 'C:\\Windows';
        }

        // the password goes in an environment variable, not in the command,
        // so it does not show up in the process list
        if ($db['password'] !== '') {
            $env['MYSQL_PWD'] = $db['password'];
        }

        return $env;
    }
}