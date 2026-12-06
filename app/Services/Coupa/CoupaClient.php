<?php

namespace App\Services\Coupa;

use App\Models\PunchoutConnection;
use App\Support\Coupa\CoupaResponse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class CoupaClient
{
    public function __construct(
        private readonly CoupaMessageRecorder $recorder,
    ) {}

    /**
     * POST a cXML document to Coupa and record the request/response.
     */
    public function post(
        PunchoutConnection $connection,
        string $path,
        string $documentType,
        string $body,
        ?Model $related = null,
    ): CoupaResponse {
        $url = rtrim($connection->coupa_base_url, '/').'/'.ltrim($path, '/');
        $message = $this->recorder->outbound($documentType, $body, $this->payloadIdOf($body), $related);

        $started = microtime(true);

        try {
            $pending = Http::timeout((int) config('coupa.http.timeout', 30))
                ->withHeaders([
                    'Content-Type' => 'text/xml; charset=UTF-8',
                    'Accept' => 'text/xml, application/xml',
                ])
                ->withBody($body, 'text/xml');

            if (filled(config('coupa.http.username'))) {
                $pending = $pending->withBasicAuth(
                    (string) config('coupa.http.username'),
                    (string) config('coupa.http.password'),
                );
            }

            $response = $pending->post($url);
            $duration = $this->duration($started);

            $this->recorder->recordResponse($message, $response->status(), $response->body(), null, $duration);

            return new CoupaResponse($response->status(), $response->body());
        } catch (ConnectionException $exception) {
            $this->recorder->recordResponse($message, null, null, $exception->getMessage(), $this->duration($started));

            throw $exception;
        }
    }

    private function duration(float $started): int
    {
        return (int) round((microtime(true) - $started) * 1000);
    }

    private function payloadIdOf(string $body): ?string
    {
        return preg_match('/payloadID="([^"]+)"/', $body, $matches) === 1 ? $matches[1] : null;
    }
}
