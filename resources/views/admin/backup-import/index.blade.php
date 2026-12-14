<x-app-layout :title="__('app.backup')" :headerTitle="__('app.backup')">
    <div class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Database Backup --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-navy-800">Database Backups (डाटाबेस बैकअप)</h3>
                    @can('backup.add')
                        <form method="POST" action="{{ route('backup-import.run') }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold shadow">
                                + Take Backup Now
                            </button>
                        </form>
                    @endcan
                </div>
                <p class="text-xs text-slate-600">
                    Nightly automated backups run at 01:30 AM IST via Laravel Scheduler. For safety, DB restore must be executed via CLI (`mysql` / phpMyAdmin) rather than one-click UI overwrite.
                </p>

                <ul class="divide-y divide-slate-200 text-sm">
                    @forelse ($files as $f)
                        <li class="py-2.5 flex items-center justify-between">
                            <div>
                                <div class="font-semibold text-slate-900">{{ $f['name'] }}</div>
                                <div class="text-xs text-slate-500">{{ $f['size'] }} KB &bull; {{ $f['modified'] }}</div>
                            </div>
                            <a href="{{ route('backup-import.download', $f['name']) }}" class="px-3 py-1.5 rounded-lg bg-slate-100 text-xs font-bold">Download</a>
                        </li>
                    @empty
                        <li class="py-4 text-slate-500 text-xs">No backup archives generated yet.</li>
                    @endforelse
                </ul>
            </div>

            {{-- Prototype JSON Import + CSV Vehicle Import --}}
            <div class="space-y-6">
                @can('backup.add')
                    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                        <h3 class="font-bold text-navy-800">Prototype JSON Importer (pkc_do_ledger_v1)</h3>
                        <p class="text-xs text-slate-600">Upload offline prototype JSON backup. Run <strong>Dry Run</strong> first to inspect counts and totals before importing.</p>

                        <form method="POST" action="{{ route('backup-import.prototype') }}" enctype="multipart/form-data" class="space-y-3">
                            @csrf
                            <input type="file" name="json_file" required class="block w-full text-sm" />
                            <div class="flex gap-2">
                                <button type="submit" name="mode" value="dry_run" class="px-4 py-2 rounded-xl border border-blue-600 text-blue-700 text-sm font-bold">Dry Run Preview</button>
                                <button type="submit" name="mode" value="import" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-bold">Import Atomically</button>
                            </div>
                        </form>

                        @if (session('import_preview'))
                            <pre class="p-3 rounded-xl bg-slate-900 text-emerald-300 text-xs overflow-x-auto">{{ json_encode(session('import_preview'), JSON_PRETTY_PRINT) }}</pre>
                        @endif
                        @if (session('import_result'))
                            <pre class="p-3 rounded-xl bg-slate-900 text-blue-200 text-xs overflow-x-auto">{{ json_encode(session('import_result'), JSON_PRETTY_PRINT) }}</pre>
                        @endif
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3">
                        <h3 class="font-bold text-navy-800">CSV Vehicle Import</h3>
                        <p class="text-xs text-slate-600">Columns: <code>number,tyre,type,owner_name,driver_name,mobile,address,opening_balance</code> (with header row).</p>
                        <form method="POST" action="{{ route('backup-import.vehicles-csv') }}" enctype="multipart/form-data" class="flex flex-wrap gap-3 items-center">
                            @csrf
                            <input type="file" name="csv_file" required class="text-sm" />
                            <button type="submit" class="px-4 py-2 rounded-xl bg-navy-800 text-white text-sm font-bold">Import CSV</button>
                        </form>
                    </div>
                @endcan
            </div>
        </div>
    </div>
</x-app-layout>
