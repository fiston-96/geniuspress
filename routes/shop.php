<?php

/*
 * Boutique et gestion commerciale (docs/developpeurs/commerce.md), chargé dans le groupe
 * /admin (préfixe « admin. »). Chaque écran demande un droit boutique (App\Commerce\Commerce) ;
 * tous refusent l'accès tant que la boutique n'est pas activée, sauf l'activation elle-même.
 */

use App\Http\Controllers\Admin\Shop;
use Illuminate\Support\Facades\Route;

Route::prefix('boutique')->name('shop.')->group(function () {
    Route::get('/activer', [Shop\SettingsController::class, 'activation'])->middleware('can:admin')->name('activation');
    Route::post('/activer', [Shop\SettingsController::class, 'activate'])->middleware('can:admin')->name('activate');

    Route::middleware('can:shop')->group(function () {
        Route::get('/', Shop\DashboardController::class)->name('dashboard');
        Route::get('/produits/recherche', [Shop\ProductController::class, 'search'])->name('products.search');
    });

    Route::middleware('can:shop.manage')->group(function () {
        Route::get('/reglages', [Shop\SettingsController::class, 'edit'])->name('settings');
        Route::put('/reglages', [Shop\SettingsController::class, 'update'])->name('settings.update');
        Route::post('/magasins', [Shop\LocationController::class, 'store'])->name('locations.store');
        Route::put('/magasins/{location}', [Shop\LocationController::class, 'update'])->name('locations.update');
    });

    Route::middleware('can:shop.catalog')->group(function () {
        Route::get('/produits', [Shop\ProductController::class, 'index'])->name('products.index');
        Route::get('/produits/nouveau', [Shop\ProductController::class, 'create'])->name('products.create');
        Route::post('/produits', [Shop\ProductController::class, 'store'])->name('products.store');
        Route::get('/produits/{product}', [Shop\ProductController::class, 'edit'])->name('products.edit');
        Route::put('/produits/{product}', [Shop\ProductController::class, 'update'])->name('products.update');
        Route::delete('/produits/{product}', [Shop\ProductController::class, 'destroy'])->name('products.destroy');
        Route::get('/categories', [Shop\CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [Shop\CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [Shop\CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [Shop\CategoryController::class, 'destroy'])->name('categories.destroy');
        Route::post('/unites', [Shop\CategoryController::class, 'storeUnit'])->name('units.store');
        Route::put('/unites/{unit}', [Shop\CategoryController::class, 'updateUnit'])->name('units.update');
    });

    Route::middleware('can:shop.stock')->group(function () {
        Route::get('/stock', [Shop\StockController::class, 'index'])->name('stock.index');
        Route::get('/stock/mouvements', [Shop\StockController::class, 'movements'])->name('stock.movements');
        Route::post('/stock/{product}/ajuster', [Shop\StockController::class, 'adjust'])->name('stock.adjust');
        Route::get('/transferts', [Shop\TransferController::class, 'index'])->name('transfers.index');
        Route::get('/transferts/nouveau', [Shop\TransferController::class, 'create'])->name('transfers.create');
        Route::post('/transferts', [Shop\TransferController::class, 'store'])->name('transfers.store');
        Route::get('/transferts/{transfer}', [Shop\TransferController::class, 'show'])->name('transfers.show');
        Route::post('/transferts/{transfer}/valider', [Shop\TransferController::class, 'confirm'])->name('transfers.confirm');
        Route::post('/transferts/{transfer}/annuler', [Shop\TransferController::class, 'cancel'])->name('transfers.cancel');
        Route::get('/inventaires', [Shop\CountController::class, 'index'])->name('counts.index');
        Route::post('/inventaires', [Shop\CountController::class, 'store'])->name('counts.store');
        Route::get('/inventaires/{count}', [Shop\CountController::class, 'edit'])->name('counts.edit');
        Route::put('/inventaires/{count}', [Shop\CountController::class, 'update'])->name('counts.update');
    });

    Route::middleware('can:shop.suppliers')->group(function () {
        Route::get('/fournisseurs', [Shop\SupplierController::class, 'index'])->name('suppliers.index');
        Route::get('/fournisseurs/nouveau', [Shop\SupplierController::class, 'create'])->name('suppliers.create');
        Route::post('/fournisseurs', [Shop\SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/fournisseurs/{supplier}', [Shop\SupplierController::class, 'edit'])->name('suppliers.edit');
        Route::put('/fournisseurs/{supplier}', [Shop\SupplierController::class, 'update'])->name('suppliers.update');
    });

    Route::middleware('can:shop.purchases')->group(function () {
        Route::get('/achats', [Shop\PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/achats/nouveau', [Shop\PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/achats', [Shop\PurchaseController::class, 'store'])->name('purchases.store');
        Route::get('/achats/{purchase}', [Shop\PurchaseController::class, 'show'])->name('purchases.show');
        Route::get('/achats/{purchase}/modifier', [Shop\PurchaseController::class, 'edit'])->name('purchases.edit');
        Route::put('/achats/{purchase}', [Shop\PurchaseController::class, 'update'])->name('purchases.update');
        Route::post('/achats/{purchase}/commander', [Shop\PurchaseController::class, 'order'])->name('purchases.order');
        Route::post('/achats/{purchase}/recevoir', [Shop\PurchaseController::class, 'receive'])->name('purchases.receive');
        Route::post('/achats/{purchase}/annuler', [Shop\PurchaseController::class, 'cancel'])->name('purchases.cancel');
    });
});
