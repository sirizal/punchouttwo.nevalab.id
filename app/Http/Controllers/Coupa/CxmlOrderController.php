<?php

namespace App\Http\Controllers\Coupa;

use App\Exceptions\CoupaAuthenticationException;
use App\Http\Controllers\Controller;
use App\Services\Coupa\CoupaConnectionResolver;
use App\Services\Coupa\CoupaMessageRecorder;
use App\Services\Coupa\CoupaOrderService;
use App\Support\Cxml\CxmlParser;
use App\Support\Cxml\ErrorResponseBuilder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;
use Throwable;

final class CxmlOrderController extends Controller
{
    public function __construct(
        private readonly CoupaOrderService $orders,
        private readonly CoupaConnectionResolver $resolver,
        private readonly CoupaMessageRecorder $recorder,
    ) {}

    /**
     * Receive a cXML OrderRequest (purchase order) from Coupa.
     */
    public function store(Request $request): Response
    {
        $started = microtime(true);
        $raw = null;

        try {
            $raw = CxmlParser::payload($request);
            $document = CxmlParser::parse($raw);

            $order = $this->orders->ingest($document, $raw);

            $connection = $order->session?->connection
                ?? $this->resolver->resolveOrFail($order->deployment_mode);

            $this->recorder->inbound(
                'OrderRequest',
                $order->payload_id,
                $raw,
                200,
                null,
                $order,
                $this->duration($started),
            );

            return response($this->orders->response($connection), 200)
                ->header('Content-Type', 'text/xml; charset=UTF-8');
        } catch (CoupaAuthenticationException $exception) {
            $this->recordFailure($raw, $exception->status(), $exception->getMessage(), $started);

            return $this->error($exception->status(), $exception->getMessage());
        } catch (InvalidArgumentException $exception) {
            $this->recordFailure($raw, 400, $exception->getMessage(), $started);

            return $this->error(400, $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);
            $this->recordFailure($raw, 500, 'Kesalahan internal.', $started);

            return $this->error(500, 'Terjadi kesalahan internal.');
        }
    }

    private function error(int $status, string $message): Response
    {
        return response(ErrorResponseBuilder::build($status, $message), $status)
            ->header('Content-Type', 'text/xml; charset=UTF-8');
    }

    private function recordFailure(?string $raw, int $status, string $message, float $started): void
    {
        $this->recorder->inbound(
            'OrderRequest',
            null,
            $raw,
            $status,
            $message,
            null,
            $this->duration($started),
        );
    }

    private function duration(float $started): int
    {
        return (int) round((microtime(true) - $started) * 1000);
    }
}
