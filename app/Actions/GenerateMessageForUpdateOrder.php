<?php

namespace App\Actions;

use App\Clients\Shopify\Client;

class GenerateMessageForUpdateOrder
{
    public function __construct(private Client $shopify) {}

    public function execute(array $newLineItems, string $orderId, string $customerName): string
    {
        $draftOrder = $this->shopify->getDraftOrder($orderId);

        $message = 'Customer  '.$customerName.'';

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

        foreach ($draftOrder['lineItems'] as $prevlineItem) {
            $lineItemFound = false;
            foreach ($prevlineItem as $prevItem) {
                foreach ($newLineItems as $newlineItem) {
                    if ($prevItem['node']['variant']['id'] == $newlineItem['variantId']) {
                        $lineItemFound = true;
                    }
                }
            }

            if (! $lineItemFound) {
                $message .= ' removed product '.$prevlineItem['title'].' from their reserved products.';
            }
        }

        return $message;
    }
}
