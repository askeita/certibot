<?php

declare(strict_types=1);

namespace App\Tests\Billing\Infrastructure;

use App\Billing\Application\Exception\InvalidWebhook;
use App\Billing\Application\Exception\UnsupportedEvent;
use App\Billing\Application\Port\PaymentEventType;
use App\Billing\Domain\EntitlementScope;
use App\Billing\Infrastructure\Payment\LemonSqueezyWebhookParser;
use App\Tests\Shared\FrozenClock;
use PHPUnit\Framework\TestCase;

final class LemonSqueezyWebhookParserTest extends TestCase
{
    private const SECRET = 's3cret';

    private LemonSqueezyWebhookParser $parser;

    protected function setUp(): void
    {
        $this->parser = new LemonSqueezyWebhookParser(self::SECRET, new FrozenClock('2026-01-15 12:00:00'));
    }

    /**
     * @param array<string, mixed> $custom
     * @param array<string, mixed> $attributes
     */
    private static function body(string $event = 'order_created', array $custom = [], array $attributes = []): string
    {
        return json_encode([
            'meta' => [
                'event_name' => $event,
                'custom_data' => $custom + ['user_id' => 'u1', 'scope' => 'TRACK_PASS', 'track_id' => 'symfony', 'duration_days' => 365],
            ],
            'data' => ['id' => 4242, 'attributes' => $attributes + ['status' => 'paid', 'created_at' => '2026-01-10T08:00:00.000000Z']],
        ], JSON_THROW_ON_ERROR);
    }

    /** @return array<string, string> */
    private static function sign(string $body, string $secret = self::SECRET): array
    {
        return ['X-Signature' => hash_hmac('sha256', $body, $secret)];
    }

    public function testParsesPaidOrder(): void
    {
        $body = self::body();
        $event = $this->parser->parse($body, self::sign($body));

        self::assertSame(PaymentEventType::OrderPaid, $event->type);
        self::assertSame('4242', $event->providerReference);
        self::assertSame('u1', $event->userId);
        self::assertSame(EntitlementScope::TrackPass, $event->scope);
        self::assertSame('symfony', $event->trackId);
        self::assertSame(365, $event->durationDays);
        self::assertEquals(new \DateTimeImmutable('2026-01-10T08:00:00Z'), $event->occurredAt);
    }

    public function testHeaderLookupIsCaseInsensitive(): void
    {
        $body = self::body();

        $event = $this->parser->parse($body, ['x-signature' => hash_hmac('sha256', $body, self::SECRET)]);

        self::assertSame(PaymentEventType::OrderPaid, $event->type);
    }

    public function testParsesRefundWithLifetimeAllAccessAndClockFallback(): void
    {
        $body = json_encode([
            'meta' => ['event_name' => 'order_refunded', 'custom_data' => ['user_id' => 'u1', 'scope' => 'ALL_ACCESS']],
            'data' => ['id' => '7', 'attributes' => []],
        ], JSON_THROW_ON_ERROR);

        $event = $this->parser->parse($body, self::sign($body));

        self::assertSame(PaymentEventType::OrderRefunded, $event->type);
        self::assertSame(EntitlementScope::AllAccess, $event->scope);
        self::assertNull($event->trackId);
        self::assertNull($event->durationDays);
        self::assertEquals(new \DateTimeImmutable('2026-01-15 12:00:00'), $event->occurredAt);
    }

    public function testRejectsTamperedBody(): void
    {
        $signature = self::sign(self::body());

        $this->expectException(InvalidWebhook::class);
        $this->parser->parse(self::body(custom: ['user_id' => 'attacker']), $signature);
    }

    public function testRejectsWrongSecret(): void
    {
        $body = self::body();

        $this->expectException(InvalidWebhook::class);
        $this->parser->parse($body, self::sign($body, 'other'));
    }

    public function testRejectsMissingSignature(): void
    {
        $this->expectException(InvalidWebhook::class);
        $this->parser->parse(self::body(), []);
    }

    public function testRejectsEverythingWhenSecretIsEmpty(): void
    {
        $body = self::body();
        $parser = new LemonSqueezyWebhookParser('', new FrozenClock());

        $this->expectException(InvalidWebhook::class);
        $parser->parse($body, self::sign($body, ''));
    }

    public function testUnsupportedEventIsDistinguishable(): void
    {
        $body = self::body('subscription_created');

        $this->expectException(UnsupportedEvent::class);
        $this->parser->parse($body, self::sign($body));
    }

    public function testUnpaidOrderIsIgnored(): void
    {
        $body = self::body(attributes: ['status' => 'pending']);

        $this->expectException(UnsupportedEvent::class);
        $this->parser->parse($body, self::sign($body));
    }

    public function testRejectsMalformedJson(): void
    {
        $body = '{not json';

        $this->expectException(InvalidWebhook::class);
        $this->parser->parse($body, self::sign($body));
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function invalidCustomData(): iterable
    {
        yield 'missing user' => [['user_id' => '']];
        yield 'unknown scope' => [['scope' => 'VIP']];
        yield 'track pass without track' => [['track_id' => null]];
        yield 'all access with track' => [['scope' => 'ALL_ACCESS']];
        yield 'negative duration' => [['duration_days' => -3]];
        yield 'non numeric duration' => [['duration_days' => 'soon']];
    }

    /** @param array<string, mixed> $custom */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalidCustomData')]
    public function testRejectsInvalidCustomData(array $custom): void
    {
        $body = self::body(custom: $custom);

        $this->expectException(InvalidWebhook::class);
        $this->parser->parse($body, self::sign($body));
    }
}
