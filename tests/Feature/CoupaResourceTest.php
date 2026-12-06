<?php

use App\Filament\Products\Resources\CoupaMessages\Pages\ListCoupaMessages;
use App\Filament\Products\Resources\CoupaMessages\Pages\ViewCoupaMessage;
use App\Filament\Products\Resources\CoupaOrders\Pages\ListCoupaOrders;
use App\Filament\Products\Resources\CoupaOrders\Pages\ViewCoupaOrder;
use App\Filament\Products\Resources\CoupaOrders\RelationManagers\LinesRelationManager;
use App\Models\CoupaMessage;
use App\Models\CoupaOrder;
use App\Models\CoupaOrderLine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function () {
    actingAs(User::factory()->admin()->create());
    filament()->setCurrentPanel('products');
});

it('lists purchase orders received from Coupa', function () {
    $order = CoupaOrder::factory()->create([
        'order_id' => 'PO-90001',
        'total' => 6000000,
    ]);

    Livewire::test(ListCoupaOrders::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$order])
        ->assertSee('PO-90001');
});

it('shows order details and lines on the view page', function () {
    $order = CoupaOrder::factory()->create([
        'order_id' => 'PO-90002',
        'total' => 6000000,
    ]);

    $line = CoupaOrderLine::factory()->create([
        'coupa_order_id' => $order->id,
        'sku' => 'hd-5-11-p-15209600',
        'quantity' => 1,
        'line_total' => 6000000,
    ]);

    Livewire::test(ViewCoupaOrder::class, ['record' => $order->getRouteKey()])
        ->assertSuccessful()
        ->assertSee('PO-90002')
        ->assertSeeLivewire(LinesRelationManager::class);

    Livewire::test(LinesRelationManager::class, [
        'ownerRecord' => $order,
        'pageClass' => ViewCoupaOrder::class,
    ])
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$line]);
});

it('renders the coupa order pages over HTTP', function () {
    $order = CoupaOrder::factory()->create();

    get('/catalog/coupa-orders')->assertOk();
    get("/catalog/coupa-orders/{$order->getRouteKey()}")->assertOk();
});

it('does not expose create or edit pages for orders', function () {
    $order = CoupaOrder::factory()->create();

    get('/catalog/coupa-orders/create')->assertNotFound();
    get("/catalog/coupa-orders/{$order->getRouteKey()}/edit")->assertNotFound();
});

it('lists and shows the cXML message log', function () {
    $message = CoupaMessage::factory()->create([
        'document_type' => 'OrderRequest',
        'request_body' => '<cXML><Request/></cXML>',
    ]);

    Livewire::test(ListCoupaMessages::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$message]);

    Livewire::test(ViewCoupaMessage::class, ['record' => $message->getRouteKey()])
        ->assertSuccessful()
        ->assertSee('OrderRequest');
});

it('forbids non-admin users from the coupa resources', function () {
    actingAs(User::factory()->create());

    get('/catalog/coupa-orders')->assertForbidden();
    get('/catalog/coupa-messages')->assertForbidden();
});
