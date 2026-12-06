<?php

namespace App\Services\Coupa;

use App\Enums\CoupaLineConfirmationStatus;
use App\Enums\CoupaOrderStatus;
use App\Models\CoupaOrder;
use App\Support\Coupa\CoupaResponse;
use App\Support\Cxml\ConfirmationRequestBuilder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class CoupaConfirmationService
{
    public function __construct(
        private readonly CoupaConnectionResolver $resolver,
        private readonly CoupaClient $client,
    ) {}

    public function send(CoupaOrder $order): CoupaResponse
    {
        $order->loadMissing('lines');

        $connection = $this->resolver->resolveOrFail($order->deployment_mode);
        $payload = ConfirmationRequestBuilder::build($connection, $order);

        $response = $this->client->post(
            $connection,
            (string) config('coupa.endpoints.confirmation'),
            'ConfirmationRequest',
            $payload,
            $order,
        );

        if (! $response->successful()) {
            throw new RuntimeException('Coupa menolak konfirmasi: HTTP '.$response->status());
        }

        $order->forceFill(['status' => CoupaOrderStatus::Confirmed])->save();

        $order->lines()->update([
            'confirmation_status' => CoupaLineConfirmationStatus::Accepted,
            'confirmed_quantity' => DB::raw('quantity'),
        ]);

        return $response;
    }
}
