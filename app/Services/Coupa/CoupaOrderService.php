<?php

namespace App\Services\Coupa;

use App\Enums\CoupaLineConfirmationStatus;
use App\Enums\CoupaOrderStatus;
use App\Exceptions\CoupaAuthenticationException;
use App\Models\CoupaOrder;
use App\Models\Product;
use App\Models\PunchoutConnection;
use App\Support\Cxml\OrderRequest;
use App\Support\Cxml\OrderResponseBuilder;
use DOMDocument;
use Illuminate\Support\Facades\DB;

final class CoupaOrderService
{
    public function __construct(
        private readonly CoupaConnectionResolver $resolver,
    ) {}

    /**
     * @throws CoupaAuthenticationException
     */
    public function ingest(DOMDocument $document, string $rawPayload): CoupaOrder
    {
        $request = OrderRequest::fromDocument($document);

        $connection = $this->resolver->resolve($request->deploymentMode, $request->from, $request->to);

        if ($connection === null) {
            throw new CoupaAuthenticationException('Koneksi Coupa tidak ditemukan.', 404);
        }

        $this->assertCredentials($connection, $request);

        return DB::transaction(function () use ($request, $rawPayload): CoupaOrder {
            $order = CoupaOrder::query()->updateOrCreate(
                ['order_id' => $request->orderId],
                [
                    'requisition_id' => $request->requisitionId,
                    'payload_id' => $request->payloadId,
                    'deployment_mode' => $request->deploymentMode,
                    'order_date' => $request->orderDate,
                    'type' => $request->type,
                    'status' => CoupaOrderStatus::Received,
                    'currency' => $request->currency,
                    'total' => $request->total,
                    'ship_to' => $request->shipTo ?: null,
                    'bill_to' => $request->billTo ?: null,
                    'raw_request' => $rawPayload,
                ],
            );

            $order->lines()->delete();

            foreach ($request->lines as $line) {
                $product = filled($line['sku'])
                    ? Product::query()->where('sku', (string) $line['sku'])->first()
                    : null;

                $order->lines()->create([
                    'line_number' => (int) $line['line_number'],
                    'product_id' => $product?->id,
                    'sku' => $line['sku'],
                    'description' => $line['description'],
                    'quantity' => (float) $line['quantity'],
                    'uom' => $line['uom'] ?? 'EA',
                    'unit_price' => (float) $line['unit_price'],
                    'line_total' => round((float) $line['quantity'] * (float) $line['unit_price'], 2),
                    'unspsc' => $line['unspsc'],
                    'confirmation_status' => CoupaLineConfirmationStatus::Pending,
                ]);
            }

            return $order->refresh()->load('lines');
        });
    }

    public function response(PunchoutConnection $connection): string
    {
        return OrderResponseBuilder::build($connection);
    }

    private function assertCredentials(PunchoutConnection $connection, OrderRequest $request): void
    {
        $valid = $request->from->matches($connection->buyer_domain, $connection->buyer_identity)
            && $request->to->matches($connection->supplier_domain, $connection->supplier_identity)
            && filled($request->sharedSecret)
            && hash_equals($connection->shared_secret, (string) $request->sharedSecret);

        if (! $valid) {
            throw new CoupaAuthenticationException('Kredensial Coupa tidak valid.', 401);
        }
    }
}
