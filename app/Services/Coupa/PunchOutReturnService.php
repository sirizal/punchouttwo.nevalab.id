<?php

namespace App\Services\Coupa;

use App\Models\PunchoutSession;
use App\Support\Cart;
use App\Support\Cxml\PunchOutItem;
use App\Support\Cxml\PunchOutOrderMessageBuilder;
use Illuminate\Support\Collection;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class PunchOutReturnService
{
    public function __construct(
        private readonly PunchOutSessionService $sessions,
    ) {}

    /**
     * Build the PunchOutOrderMessage returned to Coupa.
     */
    public function buildPayload(PunchoutSession $session): string
    {
        if ($session->isReturned()) {
            throw new GoneHttpException('Sesi PunchOut sudah dikembalikan ke Coupa.');
        }

        $items = $session->isReadOnly()
            ? $this->inspectItems($session)
            : $this->cartItems();

        if ($items->isEmpty()) {
            throw new HttpException(400, 'Keranjang PunchOut kosong.');
        }

        return PunchOutOrderMessageBuilder::build($session, $items);
    }

    public function complete(PunchoutSession $session): void
    {
        $this->sessions->markReturned($session);
        Cart::clear();
    }

    /**
     * @return Collection<int, PunchOutItem>
     */
    private function cartItems(): Collection
    {
        $items = Cart::items();

        $ineligible = $items->filter(
            fn (array $item): bool => ! $item['product']->isPunchOutEligible()
        );

        if ($ineligible->isNotEmpty()) {
            $names = $ineligible
                ->map(fn (array $item): string => $item['product']->name)
                ->implode(', ');

            throw new HttpException(422, 'Produk berikut belum siap untuk Coupa: '.$names);
        }

        return $items
            ->map(fn (array $item): PunchOutItem => PunchOutItem::fromProduct(
                $item['product'],
                (float) $item['quantity'],
            ))
            ->values();
    }

    /**
     * @return Collection<int, PunchOutItem>
     */
    private function inspectItems(PunchoutSession $session): Collection
    {
        return collect((array) ($session->payload['items'] ?? []))
            ->map(fn (array $item): PunchOutItem => PunchOutItem::fromArray($item))
            ->values();
    }
}
