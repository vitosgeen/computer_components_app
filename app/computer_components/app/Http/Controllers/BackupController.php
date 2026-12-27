<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The copies in Google Drive. The site has no access to them: it only leaves a file for deploy/backup.sh, which makes a
 * copy, and reads what that and deploy/drive.sh tell about it.
 */
class BackupController extends Controller
{
    /** Minutes after which something must be wrong. */
    private const LONG = 15;

    public function index(): Response
    {
        $asked = $this->time('request/asked');
        $packed = $this->read('packed');
        $sent = $this->read('sent');
        $failed = $this->read('not-made') ?? $this->read('not-sent');
        $since = $asked ?? ($packed !== null && $packed !== $sent && $failed === null ? $this->time('packed') : null);

        return Inertia::render('Admin/Backups', [
            'connected' => $this->time('connected') !== null,
            'busy' => $since !== null && $since > time() - self::LONG * 60,
            'stuck' => $since !== null && $since <= time() - self::LONG * 60,
            'failed' => $asked ? null : $failed,
            'sent' => $sent === null ? null : ['name' => $sent, 'at' => date(DATE_ATOM, $this->time('sent'))],
        ]);
    }

    public function store(): RedirectResponse
    {
        abort_if($this->time('connected') === null, 409);
        if ($this->time('request/asked') === null) {
            touch($this->path('request/asked'));
        }

        return redirect()->route('backups.index');
    }

    private function read(string $file): ?string
    {
        $text = @file_get_contents($this->path($file));

        return $text === false || trim($text) === '' ? null : trim($text);
    }

    private function time(string $file): ?int
    {
        return @filemtime($this->path($file)) ?: null;
    }

    private function path(string $file): string
    {
        return config('app.asks_folder').'/'.$file;
    }
}
