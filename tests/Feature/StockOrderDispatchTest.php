<?php

use App\Models\Billing;
use App\Models\Order;
use App\Models\Party;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

test('party details and rate adjustments are saved', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('store.party'), [
        'name' => 'Northwind Plastics',
        'contact' => '9876543210',
        'city' => 'Pune',
        'freight_paid_by' => 'us',
        'transporter_copy' => '1',
        'size_rate_adjustments' => [
            ['key' => '2.5', 'amount' => '25'],
            ['key' => '3', 'amount' => '16'],
        ],
        'gauge_rate_adjustments' => [
            ['key' => '100', 'amount' => '4'],
        ],
    ])->assertRedirect(route('create.party'));

    $party = Party::where('name', 'Northwind Plastics')->firstOrFail();
    expect($party->city)->toBe('Pune')
        ->and($party->freight_paid_by)->toBe('us')
        ->and($party->transporter_copy)->toBeTrue()
        ->and($party->sizeRateAdjustment('2½'))->toBe(25.0)
        ->and($party->gaugeRateAdjustment('100'))->toBe(4.0);
});

test('order creation saves adjusted rates and remains visible after refresh', function () {
    $user = User::factory()->create();
    $party = Party::create([
        'name' => 'Rate Customer',
        'contact' => '9876543211',
        'size_rate_adjustments' => ['2.5' => 25, '3' => 16],
        'gauge_rate_adjustments' => ['100' => 0],
    ]);
    $product = Product::create(['quality' => 'A', 'size' => '2.5*3', 'gauge' => '100']);

    $this->actingAs($user)->postJson(route('store.order'), [
        'party_id' => $party->id,
        'product_id' => $product->id,
        'weight' => 120,
        'basic_rate' => 190,
        'tax_percent' => 5,
        'notes' => 'Urgent',
    ])->assertCreated()->assertJsonPath('rate_breakdown.final_rate', 215);

    $order = Order::firstOrFail();
    expect((float) $order->final_rate)->toBe(215.0)
        ->and((float) $order->remainingweight)->toBe(120.0);

    $threeByFour = Product::create(['quality' => 'B', 'size' => '3*4', 'gauge' => '100']);
    $this->actingAs($user)->postJson(route('store.order'), [
        'party_id' => $party->id,
        'product_id' => $threeByFour->id,
        'weight' => 50,
        'basic_rate' => 200,
    ])->assertCreated()->assertJsonPath('rate_breakdown.size_adjustment', 16)
        ->assertJsonPath('rate_breakdown.final_rate', 216);

    $this->actingAs($user)->get(route('create.order'))
        ->assertOk()
        ->assertSee('Rate Customer')
        ->assertSee('Urgent');
});

test('order edits save the selected product and keep demand in kilograms', function () {
    $user = User::factory()->create();
    $party = Party::create([
        'name' => 'Edit Customer',
        'contact' => '9876543212',
        'size_rate_adjustments' => ['3' => 16],
        'gauge_rate_adjustments' => ['200' => 5],
    ]);
    $oldProduct = Product::create(['quality' => 'A', 'size' => '2.5', 'gauge' => '100']);
    $newProduct = Product::create(['quality' => 'B', 'size' => '3', 'gauge' => '200']);
    $order = Order::create([
        'party_id' => $party->id,
        'product_id' => $oldProduct->id,
        'weight' => 100,
        'remainingweight' => 100,
        'basic_rate' => 190,
        'final_rate' => 215,
        'status' => 'pending',
    ]);

    $this->actingAs($user)->put(route('update.order', $order->id), [
        'product_id' => $newProduct->id,
        'remainingweight' => 80,
        'notes' => 'Changed before dispatch',
        'status' => 'pending',
    ])->assertRedirect(route('explore_total.pending.orders', ['party_id' => $party->id]));

    $order->refresh();
    expect($order->product_id)->toBe($newProduct->id)
        ->and((float) $order->weight)->toBe(80.0)
        ->and((float) $order->remainingweight)->toBe(80.0)
        ->and((float) $order->final_rate)->toBe(211.0)
        ->and($order->notes)->toBe('Changed before dispatch');
});

test('production shortage compares pending and available kilograms', function () {
    $user = User::factory()->create();
    $party = Party::create(['name' => 'Workshop Customer', 'contact' => '9876543213']);
    $product = Product::create(['quality' => 'C', 'size' => '4', 'gauge' => '150']);
    Order::create([
        'party_id' => $party->id,
        'product_id' => $product->id,
        'weight' => 200,
        'remainingweight' => 180,
        'soldweight' => 20,
        'status' => 'inprogress',
    ]);
    Stock::create(['product_id' => $product->id, 'weight' => 100]);

    $this->actingAs($user)->get(route('production'))
        ->assertOk()
        ->assertViewHas('availableStock', function ($rows) use ($product) {
            $row = $rows->firstWhere('id', $product->id);

            return $row !== null
                && (float) $row['orderWeight'] === 180.0
                && (float) $row['availableWeight'] === 100.0
                && (float) $row['production'] === 80.0;
        });
});

test('quality drilldown groups gauges by size and inward rejects nonpositive bag weights', function () {
    $user = User::factory()->create();
    $firstGaugeProduct = Product::create(['quality' => 'E', 'size' => '3', 'gauge' => '50']);
    $secondGaugeProduct = Product::create(['quality' => 'E', 'size' => '3', 'gauge' => '100']);
    Stock::create(['product_id' => $firstGaugeProduct->id, 'weight' => 20]);
    Stock::create(['product_id' => $secondGaugeProduct->id, 'weight' => 30]);

    $this->actingAs($user)->get(route('explore.qualities.total', ['quality' => 'E']))
        ->assertOk()
        ->assertViewHas('qualityBySize', function ($rows) {
            return $rows->count() === 1
                && $rows[0]['size'] === '3'
                && $rows[0]['quantity'] === 2
                && (float) $rows[0]['weight'] === 50.0;
        });

    $this->actingAs($user)->postJson(route('add.stock'), [
        'product_id' => $firstGaugeProduct->id,
        'weight' => 0,
        'quantity' => 1,
    ])->assertUnprocessable()->assertJsonValidationErrors('weight');
});

test('dispatch and cancellation move the exact bags and pending weight atomically', function () {
    $user = User::factory()->create();
    $party = Party::create([
        'name' => 'Dispatch Customer',
        'contact' => '9876543214',
        'city' => 'Mumbai',
        'freight_paid_by' => 'us',
        'transporter_copy' => true,
    ]);
    $product = Product::create(['quality' => 'D', 'size' => '3', 'gauge' => '100']);
    $order = Order::create([
        'party_id' => $party->id,
        'product_id' => $product->id,
        'weight' => 100,
        'remainingweight' => 100,
        'basic_rate' => 190,
        'final_rate' => 215,
        'tax_percent' => 10,
        'status' => 'pending',
    ]);
    $oversizedBag = Stock::create(['product_id' => $product->id, 'weight' => 110]);
    $bag = Stock::create(['product_id' => $product->id, 'weight' => 40]);

    $this->actingAs($user)->put(route('place.orders.bulk'), [
        'orders' => [['id' => $order->id, 'weight_ids' => [$oversizedBag->id]]],
    ])->assertSessionHasErrors();
    expect($oversizedBag->fresh()->trashed())->toBeFalse()
        ->and(Billing::count())->toBe(0);

    $this->actingAs($user)->put(route('place.orders.bulk'), [
        'orders' => [['id' => $order->id, 'weight_ids' => [$bag->id]]],
    ])->assertRedirect(route('billings.memo', 1));

    $billing = Billing::firstOrFail();
    $order->refresh();
    expect((float) $order->soldweight)->toBe(40.0)
        ->and((float) $order->remainingweight)->toBe(60.0)
        ->and($order->status)->toBe('inprogress')
        ->and($bag->fresh()->trashed())->toBeTrue()
        ->and((float) $billing->rate)->toBe(215.0)
        ->and((float) $billing->amount)->toBe(8600.0)
        ->and((float) $billing->tax_amount)->toBe(860.0)
        ->and($billing->freight_paid_by)->toBe('us')
        ->and($billing->transporter_copy)->toBeTrue();

    $this->actingAs($user)->get(route('billings.estimate', 1))
        ->assertOk()
        ->assertSee('KISAN')
        ->assertSee('8,600.00');
    $this->actingAs($user)->get(route('billings.transporter-copy', 1))
        ->assertOk()
        ->assertSee('Dummy Bill')
        ->assertSee('8,600.00');

    Storage::fake('local');
    $jpeg = 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAb/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAH/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAE/AKf/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAEDAQE/AKf/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAECAQE/AKf/2Q==';
    $savedImage = $this->actingAs($user)->postJson(route('billings.documents.store', [
        'bill_no' => 1,
        'type' => 'estimate',
    ]), ['image_data' => $jpeg])->assertOk();
    $filename = $savedImage->json('filename');
    $datePath = now()->format('Y/m/d');
    Storage::disk('local')->assertExists("dispatch-documents/{$datePath}/{$filename}");
    $this->get(route('billing.documents.download', [
        'year' => now()->format('Y'),
        'month' => now()->format('m'),
        'day' => now()->format('d'),
        'filename' => $filename,
    ]))->assertOk()->assertHeader('content-type', 'image/jpeg');

    $this->actingAs($user)->post(route('billing.cancel', $billing->id))
        ->assertRedirect(route('billings'));

    $order->refresh();
    expect($billing->fresh()->status)->toBe('canceled')
        ->and((float) $order->soldweight)->toBe(0.0)
        ->and((float) $order->remainingweight)->toBe(100.0)
        ->and($bag->fresh()->trashed())->toBeFalse();
});