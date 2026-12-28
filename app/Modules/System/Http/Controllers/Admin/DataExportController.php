<?php

namespace App\Modules\System\Http\Controllers\Admin;

use App\Http\Controllers\Admin\BaseController;
use App\Models\User;
use App\Modules\System\Services\Audit\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class DataExportController extends BaseController
{
    protected AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    public function index()
    {
        $user = auth()->guard('admin')->user();
        if (! $user || ! $this->authorized($user)) {
            abort(403);
        }

        return view('admin.data-export.index');
    }

    public function export(Request $request)
    {
        $user = auth()->guard('admin')->user();
        if (! $user || ! $this->authorized($user)) {
            abort(403);
        }

        $request->validate([
            'confirmation' => 'required|string|in:EXPORT ALL DATA',
            'password' => 'required|string',
        ]);

        if (! Hash::check($request->input('password'), $user->password)) {
            return back()->with('error', 'Incorrect password. Export aborted.');
        }

        $tables = $this->tableList();

        $filename = 'site-data-export-'.now()->format('Y-m-d-His').'.zip';

        $response = new StreamedResponse(function () use ($tables) {
            $tmpFile = tempnam(sys_get_temp_dir(), 'export_');
            $zip = new ZipArchive;
            if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                return;
            }

            foreach ($tables as $table) {
                $rows = DB::table($table)->get();
                $csv = fopen('php://temp', 'r+');
                if ($rows->isNotEmpty()) {
                    fputcsv($csv, array_keys((array) $rows->first()));
                }
                foreach ($rows as $row) {
                    fputcsv($csv, array_values((array) $row));
                }
                rewind($csv);
                $content = stream_get_contents($csv);
                fclose($csv);
                $zip->addFromString($table.'.csv', $content);
            }

            $zip->addFromString('README.txt', "Site data export\nGenerated: ".now()->toDateTimeString()."\nTables: ".count($tables)."\n");
            $zip->close();

            readfile($tmpFile);
            @unlink($tmpFile);
        });

        $response->headers->set('Content-Type', 'application/zip');
        $response->headers->set('Content-Disposition', 'attachment; filename="'.$filename.'"');

        try {
            $this->auditService->log(
                user: $user,
                action: 'data_exported',
                entity: 'system',
                entityId: null,
                newValues: ['tables' => count($tables)],
            );
        } catch (\Throwable $e) {
            // audit failure must not block export
        }

        return $response;
    }

    protected function authorized(User $user): bool
    {
        if ($user->hasRole('Super Admin') || $user->hasRole('Admin')) {
            return true;
        }

        return $user->hasPermission('export-data');
    }

    protected function tableList(): array
    {
        $excluded = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens', 'personal_access_tokens'];

        $tables = [];
        foreach (DB::select('SHOW TABLES') as $row) {
            $values = array_values((array) $row);
            $table = $values[0] ?? null;
            if (! $table || in_array($table, $excluded, true)) {
                continue;
            }
            if (! Schema::hasTable($table)) {
                continue;
            }
            $tables[] = $table;
        }

        sort($tables);

        return $tables;
    }
}
