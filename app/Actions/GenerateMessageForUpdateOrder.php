<?php

namespace App\Actions;

use App\Clients\Shopify\Client;

class GenerateMessageForUpdateOrder
{
    public function __construct(private Client $shopify) {}

    public function execute(array $newLineItems, string $orderId, string $customerName): string
    {
        $draftOrder = $this->shopify->getDraftOrder($orderId);

        $message = 'Customer '.$customerName.'';

        foreach ($newLineItems as $newlineItem) {
            $lineItemFound = false;
            foreach ($draftOrder['lineItems'] as $prevlineItem) {
                foreach ($prevlineItem as $prevItem) {
                    if ($newlineItem['variantId'] == $prevItem['node']['variant']['id']) {
                        $qtyDifference = $newlineItem['qty'] - $prevItem['node']['quantity'];
                        if ($qtyDifference > 0) {
                            $message .= ' increased the quantity of '.$newlineItem['name'].' in their reserved products.';
                        }
                        if ($qtyDifference < 0) {
                            $message .= ' decrease the quantity of '.$newlineItem['name'].' in their reserved products.';
                        }
                        $lineItemFound = true;
                    }
                }
            }

            if (! $lineItemFound) {
                $message .= ' add new product '.$newlineItem['name'].' in their reserved products.';
            }
        }

        foreach ($draftOrder['lineItems'] as $prevLineItem) {
            $lineItemFound = false;
            foreach ($prevLineItem as $prevItem) {
                foreach ($newLineItems as $newLineItem) {
                    if ($prevItem['node']['variant']['id'] === $newLineItem['variantId']) {
                        $lineItemFound = true;
                        break;
                    }
                }
                if (! $lineItemFound) {
                    $message .= ' removed product '.$prevItem['node']['variant']['title'].' from their reserved products.';
                }
            }
        }

        return $message;
    }
}
