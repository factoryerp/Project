<?php

use App\Http\Controllers\BillingController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PartyController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

use function Pest\Laravel\json;

Route::get('/', function () {
    // return view('welcome');
    return to_route('billing.report');
});

Route::middleware('auth')->group(function () {
    // Display the form to create a new product
    Route::get('product/create', [ProductController::class, 'createProduct'])->name('create.product');

    // Store a new product
    Route::post('product/store', [ProductController::class, 'storeProduct'])->name('store.product');

    // Display the form to edit an existing product
    Route::get('product/edit/{id}', [ProductController::class, 'edit'])->name('edit.product');

    // Update an existing product
    Route::put('product/update/{id}', [ProductController::class, 'update'])->name('update.product');

    // Optional: Route to delete a product
    Route::delete('product/{id}', [ProductController::class, 'destroy'])->name('delete.product');
});

Route::middleware('auth')->group(function () {
    Route::get('/manage/inward', [StockController::class, 'inward'])->name('manage.inward');
    Route::get('/todays-added', [StockController::class, 'todaysAdded'])->name('todays.added');
    Route::get('/manage/stock', [StockController::class, 'index'])->name('manage.stock');

    Route::post('/add/stock', [StockController::class, 'addStock'])->name('add.stock');
    Route::get('/explore/product/{id}', [StockController::class, 'exploreProduct'])->name('explore.product');

    Route::get('/qualities-total', [StockController::class, 'qualitiesTotal'])->name('qualities.total');
    Route::get('/explore-qualities-total', [StockController::class, 'exploreQualitiesTotal'])->name('explore.qualities.total');

    Route::delete('/delete/stock/{id}', [StockController::class, 'deleteStock'])->name('delete.stock');
});

Route::middleware('auth')->group(function () {
    // Route to display all parties
    Route::get('/parties', [PartyController::class, 'createParty'])->name('create.party');

    // Route to store new party
    Route::post('/parties/store', [PartyController::class, 'storeParty'])->name('store.party');

    // Route to edit a specific party
    Route::get('/parties/edit/{id}', [PartyController::class, 'editParty'])->name('edit.party');

    // Route to update a specific party
    Route::put('/parties/update/{id}', [PartyController::class, 'updateParty'])->name('update.party');

    // Optional: Route to delete a party
    Route::delete('/parties/delete/{id}', [PartyController::class, 'deleteParty'])->name('delete.party');
});

Route::middleware('auth')->group(function () {

    Route::get('/create/order', [OrderController::class, 'createOrder'])->name('create.order');
    Route::post('/store/order', [OrderController::class, 'storeOrder'])->name('store.order');
    Route::get('/edit/order/{id}', [OrderController::class, 'editOrder'])->name('edit.order');
    Route::put('/update/order/{id}', [OrderController::class, 'updateOrder'])->name('update.order');
    Route::delete('/delete/order/{id}', [OrderController::class, 'deleteOrder'])->name('delete.order');
    Route::put('/place/order-bulk', [OrderController::class, 'placeOrdersBulk'])->name('place.orders.bulk');

    Route::get('/total-pending-orders', [OrderController::class, 'totalPendingOrders'])->name('total.pending.orders');
    Route::get('/explore-total-pending-orders', [OrderController::class, 'explore_totalPendingOrders'])->name('explore_total.pending.orders');

    Route::get('/productwise/order', [OrderController::class, 'productWise'])->name('productwise.order');
    Route::get('/needed-for-production', [OrderController::class, 'forProduction'])->name('production');
});


Route::middleware('auth')->group(function () {
    Route::get('/billings', [BillingController::class, 'allBillings'])->name('billings');   
    Route::get('/billings-memo/{bill_no}', [BillingController::class, 'billingsMemo'])->name('billings.memo');   
    Route::get('/billings-memo/{bill_no}/estimate', [BillingController::class, 'estimate'])->name('billings.estimate');
    Route::get('/billings-memo/{bill_no}/transporter-copy', [BillingController::class, 'transporterCopy'])->name('billings.transporter-copy');
    Route::post('/billings-memo/{bill_no}/documents/{type}', [BillingController::class, 'saveDocumentImage'])->name('billings.documents.store');
    Route::get('/billing-documents/{year}/{month}/{day}/{filename}', [BillingController::class, 'downloadDocument'])->name('billing.documents.download');
    Route::get('/billing/report', [BillingController::class, 'successBillingsReporting'])->name('billing.report');
    Route::post('/billing/cancel/{id}', [BillingController::class, 'cancelOrder'])->name('billing.cancel');
    Route::patch('/api/billings/{bill_no}/complete-all', [BillingController::class, 'updateBills_status']);
    // Route::put('/billings/{id}/notes', [BillingController::class, 'addNotes'])->name('billings.notes');
    Route::put('/billings/notes', [BillingController::class, 'addNotes'])->name('billings.notes');
});


Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
