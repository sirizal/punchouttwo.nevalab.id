<?php

namespace App\Services\Coupa;

use App\Enums\CoupaMessageDirection;
use App\Models\CoupaMessage;
use Illuminate\Database\Eloquent\Model;

final class CoupaMessageRecorder
{
    public function inbound(
        string $documentType,
        ?string $payloadId,
        ?string $body,
        ?int $status = null,
        ?string $error = null,
        ?Model $related = null,
        ?int $durationMs = null,
    ): CoupaMessage {
        return CoupaMessage::query()->create([
            'direction' => CoupaMessageDirection::Inbound,
            'document_type' => $documentType,
            'payload_id' => $payloadId,
            'related_type' => $related?->getMorphClass(),
            'related_id' => $related?->getKey(),
            'http_status' => $status,
            'request_body' => $body === null ? null : $this->redact($body),
            'response_body' => null,
            'error_message' => $error,
            'duration_ms' => $durationMs,
        ]);
    }

    public function outbound(
        string $documentType,
        string $body,
        ?string $payloadId = null,
        ?Model $related = null,
    ): CoupaMessage {
        return CoupaMessage::query()->create([
            'direction' => CoupaMessageDirection::Outbound,
            'document_type' => $documentType,
            'payload_id' => $payloadId,
            'related_type' => $related?->getMorphClass(),
            'related_id' => $related?->getKey(),
            'http_status' => null,
            'request_body' => $this->redact($body),
            'response_body' => null,
            'error_message' => null,
            'duration_ms' => null,
        ]);
    }

    public function recordResponse(
        CoupaMessage $message,
        ?int $status,
        ?string $responseBody,
        ?string $error,
        ?int $durationMs,
    ): void {
        $message->forceFill([
            'http_status' => $status,
            'response_body' => $responseBody,
            'error_message' => $error,
            'duration_ms' => $durationMs,
        ])->save();
    }

    /**
     * Never persist the shared secret.
     */
    public function redact(string $body): string
    {
        return (string) preg_replace('/(<SharedSecret>).*?(<\/SharedSecret>)/s', '$1***$2', $body);
    }
}
