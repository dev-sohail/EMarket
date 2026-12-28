<?php

namespace App\Modules\System\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\System\Services\Shared\CsvSanitizer;
use App\Modules\System\Services\Shared\ImportExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportExportController extends Controller
{
    public function index(Request $request, ImportExportService $service)
    {
        $model = $request->query('model', 'products');
        $schema = $service->schema($model);

        return view('admin.import-export.index', [
            'models' => $service->keys(),
            'labels' => $service->labels(),
            'model' => $model,
            'schema' => $schema,
        ]);
    }

    public function export(string $model, ImportExportService $service): StreamedResponse
    {
        $schema = $service->schema($model);
        $columns = $schema['columns'];
        $filename = $model.'-'.date('Y-m-d-His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($columns, $service, $model) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $columns);

            foreach ($service->exportRows($model) as $row) {
                fputcsv($handle, array_map(fn ($cell) => CsvSanitizer::cell((string) $cell), $row));
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function downloadSample(string $model, ImportExportService $service): StreamedResponse
    {
        $schema = $service->schema($model);
        $columns = $schema['columns'];
        $filename = $model.'-sample.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($columns, $service, $model) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $columns);
            fputcsv($handle, array_map(fn ($cell) => CsvSanitizer::cell((string) $cell), $service->sampleRow($model)));
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function import(string $model, Request $request, ImportExportService $service)
    {
        $schema = $service->schema($model);

        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');

        $header = fgetcsv($handle);
        if (! $header) {
            return back()->with('error', 'The CSV file is empty or invalid.');
        }

        $header = array_map(fn ($col) => strtolower(trim($col)), $header);

        $imported = 0;
        $updated = 0;
        $errors = [];

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) !== count($header)) {
                continue;
            }

            $data = array_combine($header, $row);

            try {
                $result = DB::transaction(fn () => $service->importRow($model, $data));

                if ($result['imported']) {
                    $imported++;
                } elseif ($result['updated']) {
                    $updated++;
                }
            } catch (\Throwable $e) {
                report($e);
                // A QueryException carries SQL, bound values and schema names;
                // never render it to the admin who uploaded the file.
                $errors[] = 'Row '.($imported + $updated + count($errors) + 1).': This row could not be imported. Please check its values and try again.';
            }
        }

        fclose($handle);

        $message = "Import complete ({$schema['label']}). {$imported} imported, {$updated} updated.";
        if (! empty($errors)) {
            $message .= ' '.count($errors).' errors.';

            return back()->with('success', $message)->with('import_errors', $errors)->with('model', $model);
        }

        return back()->with('success', $message)->with('model', $model);
    }
}
