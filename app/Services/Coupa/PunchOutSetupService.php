<?php

namespace App\Services\Coupa;

use App\Enums\PunchOutOperation;
use App\Enums\PunchOutSessionStatus;
use App\Exceptions\CoupaAuthenticationException;
use App\Models\PunchoutConnection;
use App\Models\PunchoutSession;
use App\Support\Coupa\PunchOutSetupResult;
use App\Support\Cxml\PunchOutSetupRequest;
use Carbon\Carbon;
use DOMDocument;
use Throwable;

final class PunchOutSetupService
{
    public function __construct(
        private readonly CoupaConnectionResolver $resolver,
    ) {}

    /**
     * @throws CoupaAuthenticationException
     */
    public function handle(DOMDocument $document): PunchOutSetupResult
    {
        $request = PunchOutSetupRequest::fromDocument($document);

        $connection = $this->resolver->resolve($request->deploymentMode, $request->from, $request->to);

        if ($connection === null) {
            throw new CoupaAuthenticationException('Koneksi Coupa tidak ditemukan.', 404);
        }

        $this->assertCredentials($connection, $request);
        $this->assertTimestamp($request->timestamp);

        if ($request->operation === PunchOutOperation::Create && blank($request->browserFormPost)) {
            throw new CoupaAuthenticationException('BrowserFormPost wajib diisi untuk operasi create.', 400);
        }

        if (filled($request->browserFormPost) && ! $connection->allowsReturnUrl((string) $request->browserFormPost)) {
            throw new CoupaAuthenticationException('BrowserFormPost tidak diizinkan.', 400);
        }

        $session = PunchoutSession::query()->create([
            'punchout_connection_id' => $connection->id,
            'token' => bin2hex(random_bytes(32)),
            'operation' => $request->operation,
            'status' => PunchOutSessionStatus::Pending,
            'is_read_only' => $request->operation->isReadOnly(),
            'deployment_mode' => $request->deploymentMode,
            'payload_id' => $request->payloadId,
            'buyer_cookie' => $request->buyerCookie,
            'browser_form_post' => $request->browserFormPost,
            'user_email' => $request->userEmail,
            'user_name' => $request->userName,
            'business_unit' => $request->businessUnit,
            'selected_sku' => $request->selectedSku,
            'extrinsics' => $request->extrinsics,
            'payload' => [
                'items' => array_map(fn ($item) => $item->toArray(), $request->items),
                'ship_to' => $request->shipTo,
            ],
            'expires_at' => now()->addMinutes((int) config('coupa.session_ttl', 60)),
        ]);

        $connection->forceFill(['last_used_at' => now()])->save();

        return new PunchOutSetupResult(
            startPageUrl: $this->startPageUrl($session),
            session: $session,
        );
    }

    public function startPageUrl(PunchoutSession $session): string
    {
        return rtrim((string) config('coupa.public_url'), '/').'/punchout/start/'.$session->token;
    }

    private function assertCredentials(PunchoutConnection $connection, PunchOutSetupRequest $request): void
    {
        $valid = $request->from->matches($connection->buyer_domain, $connection->buyer_identity)
            && $request->to->matches($connection->supplier_domain, $connection->supplier_identity)
            && filled($request->sharedSecret)
            && hash_equals($connection->shared_secret, (string) $request->sharedSecret);

        if (! $valid) {
            throw new CoupaAuthenticationException('Kredensial Coupa tidak valid.', 401);
        }
    }

    private function assertTimestamp(string $timestamp): void
    {
        try {
            $sentAt = Carbon::parse($timestamp);
        } catch (Throwable) {
            throw new CoupaAuthenticationException('Timestamp tidak valid.', 400);
        }

        if (abs($sentAt->getTimestamp() - now()->getTimestamp()) > (int) config('coupa.timestamp_skew', 300)) {
            throw new CoupaAuthenticationException('Timestamp di luar rentang yang diizinkan.', 400);
        }
    }
}
