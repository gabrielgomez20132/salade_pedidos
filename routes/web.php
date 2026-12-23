<?php

use App\Http\Controllers\MenuController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\CashClosingController;
use App\Http\Middleware\PanelAuth;
use Illuminate\Support\Facades\Route;

// ---- Carta digital pública (clientes) ----
Route::get('/', [MenuController::class, 'index'])->name('menu');
Route::post('/pedido', [MenuController::class, 'store'])->middleware('throttle:'.config('salade.order_throttle', 10).',1')->name('menu.store');
Route::get('/gracias/{order}', [MenuController::class, 'thanks'])->middleware('signed')->name('gracias');
Route::post('/gracias/{order}/comprobante', [MenuController::class, 'receipt'])->middleware(['signed', 'throttle:10,1'])->name('gracias.comprobante');
Route::post('/gracias/{order}/pago', [MenuController::class, 'payMethod'])->middleware(['signed', 'throttle:20,1'])->name('gracias.pago');

// ---- Panel del personal ----
Route::get('/login', [PanelController::class, 'loginForm'])->name('login');
Route::post('/login', [PanelController::class, 'login'])->middleware('throttle:5,1');
Route::post('/logout', [PanelController::class, 'logout'])->name('logout');

Route::middleware(PanelAuth::class)->group(function () {
    Route::get('/panel', [PanelController::class, 'index'])->name('panel');
    Route::get('/panel/tablero', [PanelController::class, 'board'])->name('panel.board');
    Route::get('/panel/estado', [PanelController::class, 'estado'])->name('panel.estado');
    Route::get('/panel/buscar', [PanelController::class, 'search'])->name('panel.search');
    Route::get('/'.trim(config('salade.kitchen_path', 'cocina-salade'), '/'), [PanelController::class, 'kitchen'])->name('kitchen');
    Route::get('/'.trim(config('salade.kitchen_path', 'cocina-salade'), '/').'/tablero', [PanelController::class, 'kitchenBoard'])->name('kitchen.board');
    Route::get('/'.trim(config('salade.kitchen_path', 'cocina-salade'), '/').'/tickets/pendientes', [\App\Http\Controllers\TicketController::class, 'pending'])->name('kitchen.tickets.pending');
    Route::post('/'.trim(config('salade.kitchen_path', 'cocina-salade'), '/').'/tickets/omitir', [\App\Http\Controllers\TicketController::class, 'skipPending'])->name('kitchen.tickets.skip');
    Route::get('/'.trim(config('salade.kitchen_path', 'cocina-salade'), '/').'/tickets/prueba', [\App\Http\Controllers\TicketController::class, 'test'])->name('kitchen.tickets.test');
    Route::post('/'.trim(config('salade.kitchen_path', 'cocina-salade'), '/').'/tickets/{order}/reclamar', [\App\Http\Controllers\TicketController::class, 'claim'])->name('kitchen.tickets.claim');
    Route::get('/'.trim(config('salade.kitchen_path', 'cocina-salade'), '/').'/tickets/{order}', [\App\Http\Controllers\TicketController::class, 'show'])->name('kitchen.tickets.show');

    Route::post('/pedidos', [PanelController::class, 'store'])->name('orders.store');
    Route::put('/pedidos/{order}', [PanelController::class, 'update'])->name('orders.update');
    Route::post('/pedidos/{order}/estado', [PanelController::class, 'status'])->name('orders.status');
    Route::post('/pedidos/{order}/pagado', [PanelController::class, 'markPaid'])->name('orders.paid');
    Route::post('/pedidos/{order}/items', [PanelController::class, 'addItems'])->name('orders.items');
    Route::post('/pedidos/{order}/producto', [PanelController::class, 'addProduct'])->name('orders.product');
    Route::get('/comprobantes', [\App\Http\Controllers\PendingReceiptController::class, 'index'])->name('receipts.pending');
    Route::get('/configuraciones', [PanelController::class, 'settings'])->name('settings');
    Route::post('/configuraciones', [PanelController::class, 'saveSettings'])->name('settings.save');
    Route::post('/configuraciones/zonas', [PanelController::class, 'saveZones'])->name('settings.zones');
    Route::post('/configuraciones/fotos/{product}', [PanelController::class, 'uploadPhoto'])->name('settings.photo');
    Route::delete('/configuraciones/fotos/{product}', [PanelController::class, 'deletePhoto'])->name('settings.photo.delete');
    Route::get('/ventas', [PanelController::class, 'sales'])->name('sales');
    Route::get('/cierre', [CashClosingController::class, 'show'])->name('closing');
    Route::post('/cierre', [CashClosingController::class, 'store'])->name('closing.store');
    Route::get('/cierres', [CashClosingController::class, 'index'])->name('closings');
    Route::get('/carta', [PanelController::class, 'products'])->name('products');
    Route::post('/carta', [PanelController::class, 'savePrices'])->name('products.save');
    Route::get('/carta/nuevo', [\App\Http\Controllers\ProductAdminController::class, 'create'])->name('products.create');
    Route::post('/carta/producto', [\App\Http\Controllers\ProductAdminController::class, 'store'])->name('products.store');
    Route::get('/carta/producto/{product}', [\App\Http\Controllers\ProductAdminController::class, 'edit'])->name('products.edit');
    Route::put('/carta/producto/{product}', [\App\Http\Controllers\ProductAdminController::class, 'update'])->name('products.update');
    Route::delete('/carta/producto/{product}', [\App\Http\Controllers\ProductAdminController::class, 'destroy'])->name('products.destroy');
    Route::post('/carta/producto/{product}/mover', [\App\Http\Controllers\ProductAdminController::class, 'move'])->name('products.move');
    Route::get('/pedidos/{order}/comprobante', [PanelController::class, 'receipt'])->name('orders.receipt');
    Route::post('/items/{item}/toggle', [PanelController::class, 'toggleItem'])->name('items.toggle');
    Route::delete('/items/{item}', [PanelController::class, 'deleteItem'])->name('items.delete');
});
