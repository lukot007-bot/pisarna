<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\Backup\BackupManager;
use Illuminate\Support\Facades\Artisan;

class BackupController extends Controller
{
    public function index(BackupManager $backups)
    {
        return view('backups.index', [
            'backups' => $backups->list(),
            'log' => AuditLog::where('action', 'like', 'backup.%')->latest('occurred_at')->limit(20)->get(),
            'encrypted' => (bool) config('backup.password'),
            's3' => (bool) config('backup.s3.enabled'),
        ]);
    }

    public function store()
    {
        $code = Artisan::call('pisarna:backup', ['--no-s3' => true]);

        return back()->with($code === 0 ? 'status' : 'error', trim(Artisan::output()));
    }

    public function download(string $file, BackupManager $backups)
    {
        $path = $backups->pathFor($file);
        abort_unless($path, 404);
        AuditLog::record('backup.downloaded', null, $file);

        return response()->download($path, $file, ['Cache-Control' => 'no-store, private']);
    }
}
