<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReceiptPhotoController;
use App\Livewire\AuditLogs\Index as AuditLogIndex;
use App\Livewire\Auth\Login;
use App\Livewire\Dashboard;
use App\Livewire\Deliveries\Index as DeliveryIndex;
use App\Livewire\Finance\Index as FinanceIndex;
use App\Livewire\Gallons\Index as GallonIndex;
use App\Livewire\Inventory\Index as InventoryIndex;
use App\Livewire\MasterData\Index as MasterDataIndex;
use App\Livewire\Pos\Index as PosIndex;
use App\Livewire\Sales\Show as SalesShow;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::livewire('/login', Login::class)->name('login');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'admin'])->group(function () {
    Route::livewire('/dashboard', Dashboard::class)->name('dashboard');

    Route::livewire('/penjualan', PosIndex::class)->name('pos.index');
    Route::livewire('/penjualan/{order}', SalesShow::class)->name('pos.show');

    Route::livewire('/pengiriman', DeliveryIndex::class)->name('deliveries.index');

    Route::livewire('/galon', GallonIndex::class)->name('gallons.index');

    Route::livewire('/persediaan', InventoryIndex::class)->name('inventory.index');

    Route::livewire('/keuangan', FinanceIndex::class)->name('finance.index');

    Route::livewire('/master-data', MasterDataIndex::class)->name('master-data.index');

    Route::livewire('/audit-log', AuditLogIndex::class)->name('audit.index');

    Route::get('/struk/{receipt}/foto', ReceiptPhotoController::class)->name('receipts.photo');
});
