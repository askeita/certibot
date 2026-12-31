<?php

declare(strict_types=1);

namespace App\Billing\Infrastructure\Payment;

use App\Billing\Application\Exception\InvalidWebhook;
use App\Billing\Application\Exception\UnsupportedEvent;
use App\Billing\Application\Port\PaymentEvent;
use App\Billing\Application\Port\PaymentEventType;
use App\Billing\Application\Port\PaymentWebhookParser;
use App\Billing\Domain\EntitlementScope;
use App\Shared\Domain\Clock;

/**
 * Lemon Squeezy order webhooks. The checkout must carry custom data:
 * {"user_id": "...", "scope": "TRACK_PASS|ALL_ACCESS", "track_id"?: "...", "duration_days"?: 365}.
 */
final readonly class LemonSqueezyWebhookParser implements PaymentWebhookParser
{
    public function __construct(
        private string $secret,
        private Clock $clock,
    ) {
    }

    public function parse(string $rawBody, array $headers): PaymentEvent
    {
        $this->assertAuthentic($rawBody, $headers);

        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            throw new InvalidWebhook('Webhook payload is not a JSON object.');
        }

        $type = $this->eventType($payload);
        $custom = $this->array($payload, 'meta', 'custom_data');
        $userId = $custom['user_id'] ?? null;
        if (!is_string($userId) || '' === $userId) {
            throw new InvalidWebhook('Missing custom_data.user_id.');
        }

        $scope = is_string($custom['scope'] ?? null) ? EntitlementScope::tryFrom($custom['scope']) : null;
        if (null === $scope) {
            throw new InvalidWebhook('Missing or unknown custom_data.scope.');
        }

        $trackId = $custom['track_id'] ?? null;
        if (null !== $trackId && (!is_string($trackId) || '' === $trackId)) {
            throw new InvalidWebhook('Invalid custom_data.track_id.');
        }
        if (EntitlementScope::TrackPass === $scope && null === $trackId) {
            throw new InvalidWebhook('A TRACK_PASS requires custom_data.track_id.');
        }
        if (EntitlementScope::AllAccess === $scope && null !== $trackId) {
            throw new InvalidWebhook('An ALL_ACCESS must not carry custom_data.track_id.');
        }

        $data = $payload['data'] ?? null;
        $id = is_array($data) ? ($data['id'] ?? null) : null;
        if ((!is_string($id) && !is_int($id)) || '' === (string) $id) {
            throw new InvalidWebhook('Missing data.id.');
        }

        return new PaymentEvent(
            $type,
            (string) $id,
            $userId,
            $scope,
            $trackId,
            $this->occurredAt($this->array($payload, 'data', 'attributes')),
            $this->durationDays($custom['duration_days'] ?? null),
        );
    }

    /** @param array<string, string> $headers */
    private function assertAuthentic(string $rawBody, array $headers): void
    {
        if ('' === $this->secret) {
            throw new InvalidWebhook('Webhook secret is not configured.');
        }

        $signature = null;
        foreach ($headers as $name => $value) {
            if ('x-signature' === strtolower($name)) {
                $signature = $value;
                break;
            }
        }
        if (null === $signature || '' === $signature) {
            throw new InvalidWebhook('Missing X-Signature header.');
        }

        if (!hash_equals(hash_hmac('sha256', $rawBody, $this->secret), $signature)) {
            throw new InvalidWebhook('Invalid webhook signature.');
        }
    }

    /** @param array<mixed> $payload */
    private function eventType(array $payload): PaymentEventType
    {
        $meta = $payload['meta'] ?? null;
        $name = is_array($meta) ? ($meta['event_name'] ?? null) : null;
        if (!is_string($name)) {
            throw new InvalidWebhook('Missing meta.event_name.');
        }

        return match ($name) {
            'order_created' => $this->isPaid($payload)
                ? PaymentEventType::OrderPaid
                : throw new UnsupportedEvent('Order is not paid.'),
            'order_refunded' => PaymentEventType::OrderRefunded,
            default => throw new UnsupportedEvent(sprintf('Unsupported event "%s".', $name)),
        };
    }

    /** @param array<mixed> $payload */
    private function isPaid(array $payload): bool
    {
        return 'paid' === ($this->array($payload, 'data', 'attributes')['status'] ?? null);
    }

    /**
     * @param array<mixed> $payload
     *
     * @return array<mixed>
     */
    private function array(array $payload, string $first, string $second): array
    {
        $level = $payload[$first] ?? null;
        $value = is_array($level) ? ($level[$second] ?? null) : null;

        return is_array($value) ? $value : [];
    }

    /** @param array<mixed> $attributes */
    private function occurredAt(array $attributes): \DateTimeImmutable
    {
        $createdAt = $attributes['created_at'] ?? null;
        if (null === $createdAt) {
            return $this->clock->now();
        }

        try {
            return new \DateTimeImmutable(is_string($createdAt) ? $createdAt : throw new \InvalidArgumentException());
        } catch (\Exception) {
            throw new InvalidWebhook('Invalid data.attributes.created_at.');
        }
    }

    private function durationDays(mixed $value): ?int
    {
        if (null === $value) {
            return null;
        }
        if (is_string($value) && ctype_digit($value)) {
            $value = (int) $value;
        }
        if (!is_int($value) || $value < 1) {
            throw new InvalidWebhook('custom_data.duration_days must be a positive integer.');
        }

        return $value;
    }
}
