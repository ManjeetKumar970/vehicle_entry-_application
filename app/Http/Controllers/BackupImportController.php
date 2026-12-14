<?php

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use App\Services\NumberSequenceService;
use App\Services\PrototypeImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class BackupImportController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->can('backup.view'), 403);

        $diskName = config('backup.backup.destination.disks')[0] ?? 'local';
        $backupName = config('backup.backup.name');
        $disk = Storage::disk($diskName);
        $files = collect($disk->files($backupName))
            ->filter(fn ($f) => str_ends_with($f, '.zip'))
            ->map(fn ($f) => [
                'name' => basename($f),
                'path' => $f,
                'size' => round($disk->size($f) / 1024, 1),
                'modified' => date('d-m-Y H:i:s', $disk->lastModified($f)),
            ])
            ->sortByDesc('name')
            ->values();

        return view('admin.backup-import.index', compact('files'));
    }

    public function runBackup(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('backup.add'), 403);

        try {
            Artisan::call('backup:run', ['--only-db' => true, '--disable-notifications' => true]);

            return back()->with('success', 'Database backup created successfully.');
        } catch (Throwable $e) {
            return back()->with('error', 'Backup warning: '.$e->getMessage().' (Ensure mysqldump is in PATH for DB dump)');
        }
    }

    public function downloadBackup(Request $request, string $file): BinaryFileResponse
    {
        abort_unless($request->user()->can('backup.view'), 403);

        $diskName = config('backup.backup.destination.disks')[0] ?? 'local';
        $path = config('backup.backup.name').'/'.basename($file);
        abort_unless(Storage::disk($diskName)->exists($path), 404);

        return response()->download(Storage::disk($diskName)->path($path));
    }

    public function importPrototype(Request $request, PrototypeImportService $importer): RedirectResponse
    {
        abort_unless($request->user()->can('backup.add'), 403);

        $request->validate([
            'json_file' => ['required', 'file', 'mimes:json,txt', 'max:10240'],
            'mode' => ['required', 'in:dry_run,import'],
        ]);

        $content = file_get_contents($request->file('json_file')->getRealPath());
        if ($content === false) {
            return back()->with('error', 'Unable to read JSON file.');
        }

        try {
            if ($request->input('mode') === 'dry_run') {
                $preview = $importer->inspect($content)['summary'];

                return back()->with('import_preview', $preview)
                    ->with('success', 'Dry-run validation passed! Review summary below.');
            }

            $result = $importer->import($content, $request->user());

            return back()->with('import_result', $result)
                ->with('success', 'Prototype JSON imported successfully with reconciliation.');
        } catch (Throwable $e) {
            return back()->with('error', 'Import failed: '.$e->getMessage());
        }
    }

    public function importVehiclesCsv(Request $request, NumberSequenceService $sequences): RedirectResponse
    {
        abort_unless($request->user()->can('backup.add') || $request->user()->can('vehicles.add'), 403);

        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        if (! $handle) {
            return back()->with('error', 'Unable to open CSV.');
        }

        $header = fgetcsv($handle);
        $imported = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $number = strtoupper(preg_replace('/[\s-]+/', '', (string) ($row[0] ?? '')));
            if ($number === '' || Vehicle::withTrashed()->where('number', $number)->exists()) {
                continue;
            }

            Vehicle::create([
                'code' => $sequences->nextVehicleCode(),
                'number' => $number,
                'tyre' => (int) ($row[1] ?? 10),
                'type' => $row[2] ?? null,
                'owner_name' => $row[3] ?? null,
                'driver_name' => $row[4] ?? null,
                'mobile' => $row[5] ?? null,
                'address' => $row[6] ?? null,
                'opening_balance' => (float) ($row[7] ?? 0),
                'status' => VehicleStatus::Active->value,
                'created_by' => $request->user()->id,
            ]);
            $imported++;
        }

        fclose($handle);

        return back()->with('success', "Imported {$imported} vehicles from CSV.");
    }
}
