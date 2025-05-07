<?php

namespace App\Http\Controllers;

use App\Contracts\IHandler;
use Illuminate\Http\Request;
use App\Clients\Shopify\Client;
use Shopify\Clients\HttpHeaders;
use Shopify\Exception\InvalidWebhookException;

class WebhookController extends Controller
{
    public static function getWebhooks()
    {
        return [
            [
                'name' => 'DRAFT_ORDERS_CREATE',
                'handler' => \App\Handlers\DraftOrderCreateHandler::class,
                'callback' => \secure_url('/api/webhooks'),
            ],
            [
                'name' => 'DRAFT_ORDERS_UPDATE',
                'handler' => \App\Handlers\DraftOrderUpdateHandler::class,
                'callback' => \secure_url('/api/webhooks'),
            ],
            [
                'name' => 'DRAFT_ORDERS_DELETE',
                'handler' => \App\Handlers\DraftOrderDelete::class,
                'callback' => \secure_url('/api/webhooks'),
            ],
            [
                'name' => 'CUSTOMERS_CREATE',
                'handler' => \App\Handlers\CustomerHandler::class,
                'callback' => \secure_url('/api/webhooks'),
            ],
            [
                'name' => 'CUSTOMERS_UPDATE',
                'handler' => \App\Handlers\CustomerHandler::class,
                'callback' => \secure_url('/api/webhooks'),
            ],
        ];
    }

    public function registerWebhooks(Client $shopify)
    {
        $registeredWebhooks = $shopify->webhookSubscriptions();
        foreach ($registeredWebhooks as $webhook) {
            $shopify->deleteSubscription($webhook['id']);
        }
        foreach ($this->getWebhooks() as $webhook) {
            if (\array_search($webhook['name'], \array_column($registeredWebhooks, 'topic')) === false) {
                $shopify->createWebhookSubscription($webhook['name'], $webhook['callback']);
                \info("{$webhook['name']} webhook registered");
            }
        }

        return \response('done');
    }

    public function processWebhook(Request $request)
    {
        $headers = $this->validateRequest($request);

        $topic = strtoupper(str_replace(['/', '.'], '_', $headers->get(HttpHeaders::X_SHOPIFY_TOPIC)));
        $shop = $headers->get(HttpHeaders::X_SHOPIFY_DOMAIN);
        $payload = \json_decode($request->getContent(), true);

        \logger()->info('webhook request has come', \compact('topic', 'shop'));
        // Getting handler.
        $handler = \array_values(\array_filter($this->getWebhooks(), fn ($webhook) => $webhook['name'] == $topic))[0]['handler'] ?? null;
        if ($handler) {
            /**
             * @var IHandler
             *
             * @phpstan-ignore class.notFound
             */
            $action = app($handler);
            // @phpstan-ignore class.notFound
            $action->handle($shop, $payload, $topic);
        } else {
            \logger()->info('No handler found for webhook', \compact('topic', 'shop'));
        }

        return \response('');
    }

    private function validateRequest(Request $request): HttpHeaders
    {
        if (empty($request->getContent())) {
            throw new InvalidWebhookException('No body was received when processing webhook');
        }

        $headers = new HttpHeaders($request->header());

        $missingHeaders = $headers->diff(
            [HttpHeaders::X_SHOPIFY_HMAC, HttpHeaders::X_SHOPIFY_TOPIC, HttpHeaders::X_SHOPIFY_DOMAIN],
            false,
        );

        if (! empty($missingHeaders)) {
            $missingHeaders = implode(', ', $missingHeaders);
            throw new InvalidWebhookException(
                "Missing one or more of the required HTTP headers to process webhooks: [$missingHeaders]"
            );
        }

        // validating hmac
        $hmac = $headers->get(HttpHeaders::X_SHOPIFY_HMAC);
        if ($hmac !== base64_encode(hash_hmac('sha256', $request->getContent(), \config('services.shopify.secret'), true))) {
            throw new InvalidWebhookException('Could not validate webhook HMAC');
        }

        return $headers;
    }
}
