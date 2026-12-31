<?php

declare(strict_types=1);

namespace App\Billing\Infrastructure\Http;

use App\Billing\Application\Exception\InvalidWebhook;
use App\Billing\Application\Exception\UnsupportedEvent;
use App\Billing\Application\Handler\ProcessPaymentEventHandler;
use App\Billing\Application\Port\PaymentWebhookParser;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class LemonSqueezyWebhookController
{
    public function __construct(
        private PaymentWebhookParser $parser,
        private ProcessPaymentEventHandler $handler,
        private LoggerInterface $logger,
    ) {
    }

    #[Route('/webhooks/lemonsqueezy', name: 'billing_webhook_lemonsqueezy', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        $headers = [];
        foreach ($request->headers->all() as $name => $values) {
            $headers[(string) $name] = (string) ($values[0] ?? '');
        }

        try {
            $event = $this->parser->parse($request->getContent(), $headers);
        } catch (UnsupportedEvent) {
            return new JsonResponse(['status' => 'ignored']);
        } catch (InvalidWebhook $e) {
            $this->logger->warning('Rejected payment webhook.', ['reason' => $e->getMessage()]);

            return new JsonResponse(['status' => 'invalid'], JsonResponse::HTTP_BAD_REQUEST);
        }

        ($this->handler)($event);

        return new JsonResponse(['status' => 'ok']);
    }
}
