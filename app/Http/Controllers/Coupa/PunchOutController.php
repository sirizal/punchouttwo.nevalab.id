<?php

namespace App\Http\Controllers\Coupa;

use App\Exceptions\CoupaAuthenticationException;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Coupa\CoupaMessageRecorder;
use App\Services\Coupa\PunchOutReturnService;
use App\Services\Coupa\PunchOutSessionService;
use App\Services\Coupa\PunchOutSetupService;
use App\Support\Coupa\PunchOutContext;
use App\Support\Cxml\CxmlParser;
use App\Support\Cxml\ErrorResponseBuilder;
use App\Support\Cxml\PunchOutSetupResponseBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

final class PunchOutController extends Controller
{
    public function __construct(
        private readonly PunchOutSetupService $setup,
        private readonly PunchOutSessionService $sessions,
        private readonly PunchOutReturnService $returns,
        private readonly CoupaMessageRecorder $recorder,
    ) {}

    /**
     * Receive the Coupa PunchOutSetupRequest and answer with the StartPage.
     */
    public function setup(Request $request): Response
    {
        $started = microtime(true);
        $raw = null;

        try {
            $raw = CxmlParser::payload($request);
            $document = CxmlParser::parse($raw);

            $result = $this->setup->handle($document);

            $body = PunchOutSetupResponseBuilder::build(
                $result->session->connection,
                $result->startPageUrl,
            );

            $this->recorder->inbound(
                'PunchOutSetupRequest',
                $result->session->payload_id,
                $raw,
                200,
                null,
                $result->session,
                $this->duration($started),
            );

            return $this->xml($body);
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

    /**
     * Open the storefront under the PunchOut session.
     */
    public function start(string $token): RedirectResponse
    {
        $session = $this->sessions->open($token);
        $this->sessions->bind($session);

        if (filled($session->selected_sku)) {
            $product = Product::query()
                ->active()
                ->sellable()
                ->where('sku', $session->selected_sku)
                ->first();

            if ($product !== null) {
                return redirect()->to(route('products.show', $product));
            }
        }

        return redirect()->to(route('home'));
    }

    /**
     * Return the basket to Coupa as a PunchOutOrderMessage.
     */
    public function send(): View
    {
        $session = app(PunchOutContext::class)->current();

        if ($session === null) {
            abort(403, 'Sesi PunchOut tidak aktif.');
        }

        if (blank($session->browser_form_post)) {
            abort(400, 'Coupa tidak menyediakan BrowserFormPost untuk sesi ini.');
        }

        $payload = $this->returns->buildPayload($session);
        $browserFormPost = (string) $session->browser_form_post;

        $this->returns->complete($session);
        $this->sessions->release($session);

        $this->recorder->outbound(
            'PunchOutOrderMessage',
            $payload,
            $session->payload_id,
            $session,
        );

        return view('shop.punchout.return', [
            'browserFormPost' => $browserFormPost,
            'payload' => $payload,
        ]);
    }

    private function xml(string $body): Response
    {
        return response($body, 200)->header('Content-Type', 'text/xml; charset=UTF-8');
    }

    private function error(int $status, string $message): Response
    {
        return response(ErrorResponseBuilder::build($status, $message), $status)
            ->header('Content-Type', 'text/xml; charset=UTF-8');
    }

    private function recordFailure(?string $raw, int $status, string $message, float $started): void
    {
        $this->recorder->inbound(
            'PunchOutSetupRequest',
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
