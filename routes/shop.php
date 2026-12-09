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
        Route::get('/numeros-de-serie', [Shop\SerialController::class, 'index'])->name('serials.index');
        Route::get('/', Shop\DashboardController::class)->name('dashboard');
        Route::get('/produits/recherche', [Shop\ProductController::class, 'search'])->name('products.search');
        // Clients : recherche et création rapide (caisse, factures).
        Route::get('/clients/recherche', [Shop\CustomerController::class, 'search'])->name('customers.search');
        Route::post('/clients/rapide', [Shop\CustomerController::class, 'quick'])->name('customers.quick');
        // Impressions : chaque document vérifie lui-même le droit de le voir.
        Route::get('/ventes/{sale}/imprimer', [Shop\SaleController::class, 'print'])->name('sales.print');
    });

    Route::middleware('can:shop.manage')->group(function () {
        Route::get('/reglages', [Shop\SettingsController::class, 'edit'])->name('settings');
        Route::put('/reglages', [Shop\SettingsController::class, 'update'])->name('settings.update');
        Route::post('/magasins', [Shop\LocationController::class, 'store'])->name('locations.store');
        Route::put('/magasins/{location}', [Shop\LocationController::class, 'update'])->name('locations.update');
        Route::post('/caisses', [Shop\RegisterController::class, 'store'])->name('registers.store');
        Route::put('/caisses/{register}', [Shop\RegisterController::class, 'update'])->name('registers.update');
        Route::post('/reglements/{payment}/annuler', [Shop\PaymentController::class, 'cancel'])->name('payments.cancel');
        Route::get('/tarifs', [Shop\PriceListController::class, 'index'])->name('price-lists.index');
        Route::post('/tarifs', [Shop\PriceListController::class, 'store'])->name('price-lists.store');
        Route::get('/tarifs/{priceList}', [Shop\PriceListController::class, 'edit'])->name('price-lists.edit');
        Route::put('/tarifs/{priceList}', [Shop\PriceListController::class, 'update'])->name('price-lists.update');
        Route::delete('/tarifs/{priceList}', [Shop\PriceListController::class, 'destroy'])->name('price-lists.destroy');
        // Vente en ligne : ouverture, livraison, retrait, paiements et passerelles.
        Route::get('/vente-en-ligne', [Shop\OnlineController::class, 'edit'])->name('online');
        Route::put('/vente-en-ligne', [Shop\OnlineController::class, 'update'])->name('online.update');
        Route::resource('codes-promo', Shop\CouponController::class)->except('show')->parameters(['codes-promo' => 'coupon'])->names('coupons');
    });

    // Caisse : ouverture, vente (JSON, idempotente), clôture et rapport de session.
    Route::middleware('can:shop.pos')->group(function () {
        Route::get('/caisse', [Shop\PosController::class, 'show'])->name('pos');
        Route::post('/caisse/ouvrir', [Shop\PosController::class, 'open'])->name('pos.open');
        Route::post('/caisse/vente', [Shop\PosController::class, 'sale'])->name('pos.sale');
        Route::get('/caisse/produits', [Shop\PosController::class, 'products'])->name('pos.products');
        Route::get('/caisse/clients', [Shop\PosController::class, 'customers'])->name('pos.customers');
        Route::get('/caisse/connexion', [Shop\PosController::class, 'ping'])->name('pos.ping');
    });
    Route::middleware('can:shop')->group(function () {
        Route::get('/caisse/sessions', [Shop\RegisterController::class, 'sessions'])->name('registers.sessions');
        Route::get('/caisse/sessions/{session}', [Shop\RegisterController::class, 'session'])->name('registers.session');
        Route::post('/caisse/sessions/{session}/mouvement', [Shop\RegisterController::class, 'move'])->name('registers.move');
        Route::post('/caisse/sessions/{session}/cloturer', [Shop\RegisterController::class, 'close'])->name('registers.close');
    });

    Route::middleware('can:shop.sales')->group(function () {
        // Commandes de la boutique en ligne.
        Route::get('/commandes', [Shop\OrderController::class, 'index'])->name('orders.index');
        Route::get('/commandes/{order}', [Shop\OrderController::class, 'show'])->name('orders.show');
        Route::post('/commandes/{order}/confirmer', [Shop\OrderController::class, 'confirm'])->name('orders.confirm');
        Route::post('/commandes/{order}/encaisser', [Shop\OrderController::class, 'pay'])->name('orders.pay');
        Route::post('/commandes/{order}/statut', [Shop\OrderController::class, 'status'])->name('orders.status');
        Route::post('/commandes/{order}/annuler', [Shop\OrderController::class, 'cancel'])->name('orders.cancel');
        Route::get('/clients', [Shop\CustomerController::class, 'index'])->name('customers.index');
        Route::get('/clients/nouveau', [Shop\CustomerController::class, 'create'])->name('customers.create');
        Route::post('/clients', [Shop\CustomerController::class, 'store'])->name('customers.store');
        Route::get('/clients/cartes', [Shop\CustomerController::class, 'cards'])->name('customers.cards');
        Route::get('/clients/{customer}', [Shop\CustomerController::class, 'show'])->name('customers.show');
        Route::get('/clients/{customer}/modifier', [Shop\CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/clients/{customer}', [Shop\CustomerController::class, 'update'])->name('customers.update');
        Route::post('/clients/{customer}/reglement', [Shop\CustomerController::class, 'pay'])->name('customers.pay');
        Route::post('/clients/{customer}/relance', [Shop\CustomerController::class, 'remind'])->name('customers.remind');
        // Fidélité : carte à QR code et correction des points (gérant).
        Route::get('/clients/{customer}/carte', [Shop\CustomerController::class, 'card'])->name('customers.card');
        Route::post('/clients/{customer}/carte', [Shop\CustomerController::class, 'renewCard'])->name('customers.card.renew');
        Route::post('/clients/{customer}/points', [Shop\CustomerController::class, 'points'])->name('customers.points');
        Route::get('/clients/{customer}/releve', [Shop\CustomerController::class, 'statement'])->name('customers.statement');

        Route::get('/ventes', [Shop\SaleController::class, 'index'])->name('sales.index');
        Route::get('/ventes/nouvelle', [Shop\SaleController::class, 'create'])->name('sales.create');
        Route::post('/ventes', [Shop\SaleController::class, 'store'])->name('sales.store');
        Route::get('/ventes/{sale}', [Shop\SaleController::class, 'show'])->name('sales.show');
        Route::post('/ventes/{sale}/envoyer', [Shop\SaleController::class, 'send'])->middleware('throttle:20,1')->name('sales.send');
        Route::get('/ventes/{sale}/modifier', [Shop\SaleController::class, 'edit'])->name('sales.edit');
        Route::put('/ventes/{sale}', [Shop\SaleController::class, 'update'])->name('sales.update');
        Route::post('/ventes/{sale}/valider', [Shop\SaleController::class, 'validateSale'])->name('sales.validate');
        Route::post('/ventes/{sale}/reglement', [Shop\SaleController::class, 'pay'])->name('sales.pay');
        Route::post('/ventes/{sale}/transformer', [Shop\SaleController::class, 'convert'])->name('sales.convert');
        Route::post('/ventes/{sale}/annuler', [Shop\SaleController::class, 'cancel'])->name('sales.cancel');
    });

    // Avoirs, annulations de documents validés, remboursements.
    Route::middleware('can:shop.refunds')->group(function () {
        Route::get('/ventes/{sale}/avoir', [Shop\SaleController::class, 'creditForm'])->name('sales.credit');
        Route::post('/ventes/{sale}/avoir', [Shop\SaleController::class, 'credit'])->name('sales.credit.store');
        Route::post('/ventes/{sale}/remboursement', [Shop\SaleController::class, 'refund'])->name('sales.refund');
        Route::post('/clients/{customer}/remboursement', [Shop\CustomerController::class, 'refund'])->name('customers.refund');
    });

    // Finances : comptes et leur journal, dépenses.
    Route::middleware('can:shop.finance')->group(function () {
        Route::get('/comptes', [Shop\AccountController::class, 'index'])->name('accounts.index');
        Route::post('/comptes', [Shop\AccountController::class, 'store'])->name('accounts.store');
        Route::post('/comptes/virement', [Shop\AccountController::class, 'transfer'])->name('accounts.transfer');
        Route::post('/comptes/operations/{transaction}/annuler', [Shop\AccountController::class, 'cancel'])->name('accounts.cancel');
        Route::get('/comptes/{account}', [Shop\AccountController::class, 'show'])->name('accounts.show');
        Route::put('/comptes/{account}', [Shop\AccountController::class, 'update'])->name('accounts.update');
        Route::post('/comptes/{account}/operation', [Shop\AccountController::class, 'operate'])->name('accounts.operate');

        Route::get('/depenses', [Shop\ExpenseController::class, 'index'])->name('expenses.index');
        Route::get('/depenses/nouvelle', [Shop\ExpenseController::class, 'create'])->name('expenses.create');
        Route::post('/depenses', [Shop\ExpenseController::class, 'store'])->name('expenses.store');
        Route::post('/depenses/categories', [Shop\ExpenseController::class, 'storeCategory'])->name('expenses.categories.store');
        Route::put('/depenses/categories/{category}', [Shop\ExpenseController::class, 'updateCategory'])->name('expenses.categories.update');
        Route::get('/depenses/{expense}', [Shop\ExpenseController::class, 'edit'])->name('expenses.edit');
        Route::put('/depenses/{expense}', [Shop\ExpenseController::class, 'update'])->name('expenses.update');
        Route::post('/depenses/{expense}/annuler', [Shop\ExpenseController::class, 'cancel'])->name('expenses.cancel');
        Route::get('/depenses/{expense}/piece', [Shop\ExpenseController::class, 'attachment'])->name('expenses.attachment');
    });

    Route::middleware('can:shop.reports')->group(function () {
        Route::get('/rapports', [Shop\ReportController::class, 'index'])->name('reports.index');
        Route::get('/rapports/{report}', [Shop\ReportController::class, 'show'])->name('reports.show');
        Route::get('/journal', [Shop\LogController::class, 'index'])->name('logs.index');
    });

    Route::middleware('can:shop.catalog')->group(function () {
        Route::get('/produits', [Shop\ProductController::class, 'index'])->name('products.index');
        Route::get('/produits/import', [Shop\ProductImportController::class, 'index'])->name('products.import');
        Route::post('/produits/import', [Shop\ProductImportController::class, 'import'])->name('products.import.store');
        Route::get('/produits/export', [Shop\ProductImportController::class, 'export'])->name('products.export');
        Route::get('/etiquettes', [Shop\LabelController::class, 'index'])->name('labels.index');
        Route::get('/etiquettes/imprimer', [Shop\LabelController::class, 'print'])->name('labels.print');
        Route::post('/etiquettes/codes', [Shop\LabelController::class, 'generate'])->name('labels.generate');
        Route::get('/produits/nouveau', [Shop\ProductController::class, 'create'])->name('products.create');
        Route::post('/produits', [Shop\ProductController::class, 'store'])->name('products.store');
        Route::get('/produits/{product}', [Shop\ProductController::class, 'edit'])->name('products.edit');
        Route::put('/produits/{product}', [Shop\ProductController::class, 'update'])->name('products.update');
        Route::put('/produits/{product}/variantes', [Shop\ProductController::class, 'variants'])->name('products.variants');
        Route::delete('/produits/demonstration', [Shop\ProductController::class, 'clearDemo'])->name('products.demo.clear');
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
        Route::get('/lots', [Shop\LotController::class, 'index'])->name('lots.index');
        Route::post('/lots/{lot}/perte', [Shop\LotController::class, 'loss'])->name('lots.loss');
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
        Route::post('/achats/{purchase}/cloturer', [Shop\PurchaseController::class, 'close'])->name('purchases.close');
        Route::post('/achats/{purchase}/reglement', [Shop\PurchaseController::class, 'pay'])->name('purchases.pay');
        Route::post('/achats/{purchase}/retour', [Shop\PurchaseController::class, 'returnGoods'])->name('purchases.return');
        Route::post('/achats/{purchase}/remboursement', [Shop\PurchaseController::class, 'refund'])->name('purchases.refund');
    });
});
