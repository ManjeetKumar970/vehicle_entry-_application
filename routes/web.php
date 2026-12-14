<?php

use App\Http\Controllers\Api\LookupController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BackupImportController;
use App\Http\Controllers\CashBookController;
use App\Http\Controllers\CompanyRegistrationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryOrderController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RateController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/locale/{locale}', function (Request $request, string $locale): RedirectResponse {
    if (in_array($locale, ['hi', 'en'], true)) {
        $request->session()->put('locale', $locale);
    }

    return back();
})->name('locale.switch');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // AJAX Lookups & Quick-Create for Blade UI (authenticated session)
    Route::prefix('ajax')->name('ajax.')->group(function () {
        Route::get('vehicles/search', [LookupController::class, 'searchVehicles'])->name('vehicles.search');
        Route::post('vehicles/quick-store', [LookupController::class, 'quickStoreVehicle'])->name('vehicles.quick-store');
        Route::get('owners/search', [LookupController::class, 'searchOwners'])->name('owners.search');
        Route::post('owners/quick-store', [OwnerController::class, 'quickStore'])->name('owners.quick-store');
        Route::get('dos/preview', [LookupController::class, 'previewDo'])->name('dos.preview');
        Route::get('payments/preview', [LookupController::class, 'previewPayment'])->name('payments.preview');
    });

    // Fleet Owners
    Route::resource('owners', OwnerController::class);

    // Vehicles
    Route::get('rotations', [VehicleController::class, 'rotations'])->name('vehicles.rotations');
    Route::resource('vehicles', VehicleController::class);
    Route::patch('vehicles/{vehicle}/toggle-block', [VehicleController::class, 'toggleBlock'])->name('vehicles.toggle-block');
    Route::post('vehicles/{vehicle}/topup-prepaid', [VehicleController::class, 'topUpPrepaidTrips'])->name('vehicles.topup-prepaid');
    Route::post('vehicles/{vehicle}/documents', [VehicleController::class, 'uploadDocument'])->name('vehicles.documents.store');
    Route::get('vehicles/{vehicle}/documents/{document}', [VehicleController::class, 'downloadDocument'])->name('vehicles.documents.download');

    // Rates
    Route::get('rates', [RateController::class, 'index'])->name('rates.index');
    Route::post('rates', [RateController::class, 'store'])->name('rates.store');
    Route::post('rates/reset-defaults', [RateController::class, 'resetDefaults'])->name('rates.reset');

    // Delivery Orders (DO)
    Route::resource('dos', DeliveryOrderController::class)->except(['show', 'destroy']);
    Route::patch('dos/{do}/cancel', [DeliveryOrderController::class, 'cancel'])->name('dos.cancel');
    Route::get('dos/{do}/receipt', [DeliveryOrderController::class, 'receipt'])->name('dos.receipt');
    Route::get('dos/{do}/pdf', [DeliveryOrderController::class, 'pdf'])->name('dos.pdf');

    // Credit Payments
    Route::resource('payments', PaymentController::class)->except(['show']);
    Route::get('payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
    Route::get('payments/{payment}/pdf', [PaymentController::class, 'pdf'])->name('payments.pdf');

    // Khata / Ledger
    Route::get('ledger', [LedgerController::class, 'index'])->name('ledger.index');
    Route::get('ledger/owner/{owner}', [LedgerController::class, 'ownerShow'])->name('ledger.owner.show');
    Route::get('ledger/owner/{owner}/pdf', [LedgerController::class, 'ownerPdf'])->name('ledger.owner.pdf');
    Route::get('ledger/{vehicle}', [LedgerController::class, 'show'])->name('ledger.show');
    Route::get('ledger/{vehicle}/pdf', [LedgerController::class, 'pdf'])->name('ledger.pdf');

    // Expenses & Categories & Cash Book
    Route::resource('expenses', ExpenseController::class)->except(['create', 'show']);
    Route::get('expenses/{expense}/attachment', [ExpenseController::class, 'downloadAttachment'])->name('expenses.attachment');
    Route::post('expense-categories', [ExpenseCategoryController::class, 'store'])->name('expense-categories.store');
    Route::patch('expense-categories/{category}/toggle', [ExpenseCategoryController::class, 'toggle'])->name('expense-categories.toggle');

    Route::get('cashbook', [CashBookController::class, 'index'])->name('cashbook.index');
    Route::post('cashbook/lock', [CashBookController::class, 'lock'])->name('cashbook.lock');
    Route::delete('cashbook/lock/{dayLock}', [CashBookController::class, 'unlock'])->name('cashbook.unlock');

    // Reports & Exports
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export-excel', [ReportController::class, 'exportExcel'])->name('reports.export-excel');
    Route::get('reports/export-pdf', [ReportController::class, 'exportPdf'])->name('reports.export-pdf');

    // Staff Hindi Manual
    Route::view('staff-manual', 'docs.manual-hi')->name('manual');

    // Administration (Users, Roles, Audit, Backup/Import, Settings, Multi-Company Registration)
    Route::prefix('admin')->group(function () {
        Route::get('companies', [CompanyRegistrationController::class, 'index'])->name('companies.index');
        Route::get('companies/register', [CompanyRegistrationController::class, 'create'])->name('companies.create');
        Route::post('companies/register', [CompanyRegistrationController::class, 'store'])->name('companies.store');
        Route::patch('companies/{company}/toggle-active', [CompanyRegistrationController::class, 'toggleActive'])->name('companies.toggle-active');
        Route::post('companies/{company}/switch', [CompanyRegistrationController::class, 'switchCompany'])->name('companies.switch');

        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
        Route::patch('users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');

        Route::get('roles', [RolePermissionController::class, 'index'])->name('roles.index');
        Route::post('roles', [RolePermissionController::class, 'store'])->name('roles.store');
        Route::get('roles/{role}/edit', [RolePermissionController::class, 'edit'])->name('roles.edit');
        Route::put('roles/{role}', [RolePermissionController::class, 'update'])->name('roles.update');

        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');

        Route::get('backup-import', [BackupImportController::class, 'index'])->name('backup-import.index');
        Route::post('backup-import/run', [BackupImportController::class, 'runBackup'])->name('backup-import.run');
        Route::get('backup-import/download/{file}', [BackupImportController::class, 'downloadBackup'])->name('backup-import.download');
        Route::post('backup-import/prototype', [BackupImportController::class, 'importPrototype'])->name('backup-import.prototype');
        Route::post('backup-import/vehicles-csv', [BackupImportController::class, 'importVehiclesCsv'])->name('backup-import.vehicles-csv');
    });
});

require __DIR__.'/auth.php';
