<?php

use App\Http\Controllers\CompanyProfileController;
use App\Http\Controllers\CsvExportController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerCsvImportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentPdfController;
use App\Http\Controllers\ProjectCsvImportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TrashController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    // 顧客CSVインポート（事前チェック・サニタイズCSV出力・本登録）
    Route::get('/customers/import', [CustomerCsvImportController::class, 'create'])->name('customers.import.create');
    Route::post('/customers/import/check', [CustomerCsvImportController::class, 'check'])->name('customers.import.check');
    Route::get('/customers/import/download-sanitized', [CustomerCsvImportController::class, 'downloadSanitized'])->name('customers.import.download-sanitized');
    Route::post('/customers/import/store-checked', [CustomerCsvImportController::class, 'storeChecked'])->name('customers.import.store-checked');
    Route::post('/customers/import', [CustomerCsvImportController::class, 'store'])->name('customers.import.store');
    Route::get('/customers/import/template', [CustomerCsvImportController::class, 'template'])->name('customers.import.template');

    // 顧客管理CRUD
    Route::resource('customers', CustomerController::class);

    // 案件CSVインポート（事前チェック・サニタイズCSV出力・本登録）
    Route::get('/projects/import', [ProjectCsvImportController::class, 'create'])->name('projects.import.create');
    Route::post('/projects/import/check', [ProjectCsvImportController::class, 'check'])->name('projects.import.check');
    Route::get('/projects/import/download-sanitized', [ProjectCsvImportController::class, 'downloadSanitized'])->name('projects.import.download-sanitized');
    Route::post('/projects/import/store-checked', [ProjectCsvImportController::class, 'storeChecked'])->name('projects.import.store-checked');
    Route::post('/projects/import', [ProjectCsvImportController::class, 'store'])->name('projects.import.store');
    Route::get('/projects/import/template', [ProjectCsvImportController::class, 'template'])->name('projects.import.template');

    // 案件管理CRUD
    Route::resource('projects', ProjectController::class);

    Route::get('/documents/{document}/pdf', [DocumentPdfController::class, 'show'])->name('documents.pdf');
    Route::post('/documents/{document}/duplicate-to-invoice', [DocumentController::class, 'duplicateToInvoice'])->name('documents.duplicate-to-invoice');
    Route::resource('documents', DocumentController::class);

    Route::get('/trash', [TrashController::class, 'index'])->name('trash.index');
    Route::patch('/trash/{type}/{id}/restore', [TrashController::class, 'restore'])->name('trash.restore');

    Route::get('/export/customers', [CsvExportController::class, 'customers'])->name('export.customers');
    Route::get('/export/projects', [CsvExportController::class, 'projects'])->name('export.projects');
    Route::get('/export/documents', [CsvExportController::class, 'documents'])->name('export.documents');

    Route::get('/company-profile', [CompanyProfileController::class, 'edit'])->name('company-profile.edit');
    Route::put('/company-profile', [CompanyProfileController::class, 'update'])->name('company-profile.update');

    // 社内担当者管理（コントローラー内でadmin権限チェック）
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
