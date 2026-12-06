<?php

use App\Enums\CoupaLineConfirmationStatus;
use App\Filament\Products\Resources\CoupaOrders\Pages\ListCoupaOrders;
use App\Models\CoupaOrder;
use App\Models\CoupaOrderLine;
use App\Models\PunchoutConnection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

function purchaseOrderPayload(string $sharedSecret): string
{
    return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<cXML payloadID="test-po-payload-0001" timestamp="2026-12-05T10:00:00+07:00">
    <Header>
        <From>
            <Credential domain="DUNS">
                <Identity>ISS_ID</Identity>
            </Credential>
        </From>
        <To>
            <Credential domain="DUNS">
                <Identity>karcher_id</Identity>
            </Credential>
        </To>
        <Sender>
            <Credential domain="DUNS">
                <Identity>ISS_ID</Identity>
                <SharedSecret>{$sharedSecret}</SharedSecret>
            </Credential>
            <UserAgent>Coupa</UserAgent>
        </Sender>
    </Header>
    <Request deploymentMode="test">
        <OrderRequest>
            <OrderRequestHeader orderID="PO-TEST-0001" orderDate="2026-12-05" type="new" requisitionID="REQ-TEST-0001">
                <Total>
                    <Money currency="IDR">6000000</Money>
                </Total>
                <ShipTo>
                    <PostalAddress addressID="SHIP-1">
                        <DeliverTo>Gudang ISS</DeliverTo>
                        <Street>Jl. Contoh No. 1</Street>
                        <City>Jakarta</City>
                        <PostalCode>12345</PostalCode>
                        <Country isoCountryCode="ID">Indonesia</Country>
                    </PostalAddress>
                </ShipTo>
            </OrderRequestHeader>
            <ItemOut lineNumber="1" quantity="1">
                <ItemID>
                    <SupplierPartID>hd-5-11-p-15209600</SupplierPartID>
                </ItemID>
                <ItemDetail>
                    <UnitPrice>
                        <Money currency="IDR">6000000</Money>
                    </UnitPrice>
                    <Description>High-pressure cleaner HD 5/11 P</Description>
                    <UnitOfMeasure>EA</UnitOfMeasure>
                    <Classification domain="UNSPSC">47121805</Classification>
                </ItemDetail>
            </ItemOut>
        </OrderRequest>
    </Request>
</cXML>
XML;
}

it('stores an inbound purchase order and exposes it in the Filament resource', function () {
    $connection = PunchoutConnection::factory()->create([
        'environment' => 'test',
        'shared_secret' => 'local-test-secret',
    ]);

    $response = $this->call(
        'POST',
        '/cxml/order',
        [],
        [],
        [],
        ['CONTENT_TYPE' => 'text/xml', 'HTTP_ACCEPT' => 'text/xml'],
        purchaseOrderPayload($connection->shared_secret),
    );

    $response->assertOk();
    $response->assertSee('<Status code="200"', escape: false);

    $order = CoupaOrder::query()->where('order_id', 'PO-TEST-0001')->firstOrFail();

    expect($order->requisition_id)->toBe('REQ-TEST-0001')
        ->and((float) $order->total)->toBe(6000000.0)
        ->and($order->currency)->toBe('IDR')
        ->and($order->deployment_mode)->toBe('test');

    $line = CoupaOrderLine::query()->where('coupa_order_id', $order->id)->firstOrFail();

    expect($line->sku)->toBe('hd-5-11-p-15209600')
        ->and((float) $line->quantity)->toBe(1.0)
        ->and((float) $line->line_total)->toBe(6000000.0)
        ->and($line->confirmation_status)->toBe(CoupaLineConfirmationStatus::Pending);

    actingAs(User::factory()->admin()->create());
    filament()->setCurrentPanel('products');

    Livewire::test(ListCoupaOrders::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$order]);
});

it('rejects an inbound purchase order with an invalid shared secret', function () {
    PunchoutConnection::factory()->create([
        'environment' => 'test',
        'shared_secret' => 'local-test-secret',
    ]);

    $response = $this->call(
        'POST',
        '/cxml/order',
        [],
        [],
        [],
        ['CONTENT_TYPE' => 'text/xml'],
        purchaseOrderPayload('wrong-secret'),
    );

    $response->assertUnauthorized();
    $this->assertDatabaseMissing('coupa_orders', ['order_id' => 'PO-TEST-0001']);
});
