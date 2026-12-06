<?php

use App\Http\Controllers\CompanyProfileController;
use App\Http\Controllers\CsvExportController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentPdfController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TrashController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    // 顧客管理CRUD
    Route::resource('customers', CustomerController::class);

    // 案件管理CRUD
    Route::resource('projects', ProjectController::class);

    // 見積書・請求書管理CRUD ＋ 見積→請求複製変換
    // 見積書・請求書管理CRUD ＋ 見積→請求複製変換 ＋ PDF出力
    Route::get('/documents/{document}/pdf', [DocumentPdfController::class, 'show'])
        ->name('documents.pdf');
    Route::post('/documents/{document}/duplicate-to-invoice', [DocumentController::class, 'duplicateToInvoice'])
        ->name('documents.duplicate-to-invoice');
    Route::resource('documents', DocumentController::class);

    // ゴミ箱（論理削除データの閲覧・復元）
    Route::get('/trash', [TrashController::class, 'index'])->name('trash.index');
    Route::patch('/trash/{type}/{id}/restore', [TrashController::class, 'restore'])->name('trash.restore');

    // CSVエクスポート
    Route::get('/export/customers', [CsvExportController::class, 'customers'])->name('export.customers');
    Route::get('/export/projects', [CsvExportController::class, 'projects'])->name('export.projects');
    Route::get('/export/documents', [CsvExportController::class, 'documents'])->name('export.documents');

    // 自社情報設定（1レコード編集・更新）
    Route::get('/company-profile', [CompanyProfileController::class, 'edit'])->name('company-profile.edit');
    Route::put('/company-profile', [CompanyProfileController::class, 'update'])->name('company-profile.update');

    // プロフィール（Breeze標準）
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
