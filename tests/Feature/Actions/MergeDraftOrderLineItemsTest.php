<?php

namespace Tests\Feature\Actions;

use Tests\TestCase;
use App\Actions\MergeDraftOrderLineItems;

class MergeDraftOrderLineItemsTest extends TestCase
{
    private MergeDraftOrderLineItems $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new MergeDraftOrderLineItems;
    }

    public function test_merges_new_items_to_empty_cart()
    {
        // Arrange
        $existingLineItems = [];
        $newLineItems = [
            [
                'variantId' => 'gid://shopify/ProductVariant/123456',
                'qty' => 1,
                'name' => 'Test Product',
            ],
        ];

        // Act
        $result = $this->action->execute($existingLineItems, $newLineItems);

        // Assert
        $this->assertCount(1, $result);
        $this->assertEquals('gid://shopify/ProductVariant/123456', $result[0]['variantId']);
        $this->assertEquals(1, $result[0]['qty']);
    }

    public function test_adds_new_variant_to_existing_items()
    {
        // Arrange
        $existingLineItems = [
            [
                'node' => [
                    'variant' => [
                        'id' => 'gid://shopify/ProductVariant/123456',
                    ],
                    'quantity' => 1,
                ],
            ],
        ];
        $newLineItems = [
            [
                'variantId' => 'gid://shopify/ProductVariant/789012',
                'qty' => 1,
                'name' => 'Another Product',
            ],
        ];

        // Act
        $result = $this->action->execute($existingLineItems, $newLineItems);

        // Assert
        $this->assertCount(2, $result);

        // Find the respective items in the result
        $variant1 = null;
        $variant2 = null;
        foreach ($result as $item) {
            if ($item['variantId'] === 'gid://shopify/ProductVariant/123456') {
                $variant1 = $item;
            } elseif ($item['variantId'] === 'gid://shopify/ProductVariant/789012') {
                $variant2 = $item;
            }
        }

        $this->assertNotNull($variant1, 'First variant should be in the result');
        $this->assertNotNull($variant2, 'Second variant should be in the result');
        $this->assertEquals(1, $variant1['qty']);
        $this->assertEquals(1, $variant2['qty']);
    }

    public function test_increments_quantity_for_existing_variant()
    {
        // Arrange
        $existingLineItems = [
            [
                'node' => [
                    'variant' => [
                        'id' => 'gid://shopify/ProductVariant/123456',
                    ],
                    'quantity' => 2,
                ],
            ],
        ];
        $newLineItems = [
            [
                'variantId' => 'gid://shopify/ProductVariant/123456',
                'qty' => 3,
                'name' => 'Test Product',
            ],
        ];

        // Act
        $result = $this->action->execute($existingLineItems, $newLineItems);

        // Assert
        $this->assertCount(1, $result);
        $this->assertEquals('gid://shopify/ProductVariant/123456', $result[0]['variantId']);
        $this->assertEquals(5, $result[0]['qty'], 'Quantities should be added together');
    }

    public function test_preserves_applied_discount_for_existing_items()
    {
        // Arrange
        $discountData = [
            'title' => '10% Off',
            'value' => 10,
            'valueType' => 'PERCENTAGE',
        ];

        $existingLineItems = [
            [
                'node' => [
                    'variant' => [
                        'id' => 'gid://shopify/ProductVariant/123456',
                    ],
                    'quantity' => 1,
                    'appliedDiscount' => $discountData,
                ],
            ],
        ];
        $newLineItems = [
            [
                'variantId' => 'gid://shopify/ProductVariant/123456',
                'qty' => 1,
                'name' => 'Test Product',
            ],
        ];

        // Act
        $result = $this->action->execute($existingLineItems, $newLineItems);

        // Assert
        $this->assertCount(1, $result);
        $this->assertEquals('gid://shopify/ProductVariant/123456', $result[0]['variantId']);
        $this->assertEquals(2, $result[0]['qty']);
        $this->assertEquals($discountData, $result[0]['applied_discount']);
    }

    public function test_handles_multiple_new_items()
    {
        // Arrange
        $existingLineItems = [
            [
                'node' => [
                    'variant' => [
                        'id' => 'gid://shopify/ProductVariant/111111',
                    ],
                    'quantity' => 1,
                ],
            ],
        ];
        $newLineItems = [
            [
                'variantId' => 'gid://shopify/ProductVariant/222222',
                'qty' => 1,
                'name' => 'Product 2',
            ],
            [
                'variantId' => 'gid://shopify/ProductVariant/333333',
                'qty' => 2,
                'name' => 'Product 3',
            ],
        ];

        // Act
        $result = $this->action->execute($existingLineItems, $newLineItems);

        // Assert
        $this->assertCount(3, $result);

        // Check that all variant IDs are present
        $variantIds = array_map(function ($item) {
            return $item['variantId'];
        }, $result);

        $this->assertContains('gid://shopify/ProductVariant/111111', $variantIds);
        $this->assertContains('gid://shopify/ProductVariant/222222', $variantIds);
        $this->assertContains('gid://shopify/ProductVariant/333333', $variantIds);
    }

    public function test_handles_complex_merge_scenario()
    {
        // Arrange
        $existingLineItems = [
            [
                'node' => [
                    'variant' => [
                        'id' => 'gid://shopify/ProductVariant/111111',
                    ],
                    'quantity' => 1,
                    'appliedDiscount' => [
                        'title' => '10% Off',
                        'value' => 10,
                        'valueType' => 'PERCENTAGE',
                    ],
                ],
            ],
            [
                'node' => [
                    'variant' => [
                        'id' => 'gid://shopify/ProductVariant/222222',
                    ],
                    'quantity' => 2,
                ],
            ],
        ];
        $newLineItems = [
            [
                'variantId' => 'gid://shopify/ProductVariant/111111',
                'qty' => 2,
                'name' => 'Product 1',
            ],
            [
                'variantId' => 'gid://shopify/ProductVariant/333333',
                'qty' => 1,
                'name' => 'Product 3',
            ],
        ];

        // Act
        $result = $this->action->execute($existingLineItems, $newLineItems);

        // Assert
        $this->assertCount(3, $result);

        // Find the items in the result
        $variant1 = null;
        $variant2 = null;
        $variant3 = null;
        foreach ($result as $item) {
            if ($item['variantId'] === 'gid://shopify/ProductVariant/111111') {
                $variant1 = $item;
            } elseif ($item['variantId'] === 'gid://shopify/ProductVariant/222222') {
                $variant2 = $item;
            } elseif ($item['variantId'] === 'gid://shopify/ProductVariant/333333') {
                $variant3 = $item;
            }
        }

        // Check quantities and discounts
        $this->assertNotNull($variant1);
        $this->assertEquals(3, $variant1['qty']);
        $this->assertEquals('10% Off', $variant1['applied_discount']['title']);

        $this->assertNotNull($variant2);
        $this->assertEquals(2, $variant2['qty']);
        // Instead of asserting it doesn't have the key, check that it's null
        $this->assertNull($variant2['applied_discount']);

        $this->assertNotNull($variant3);
        $this->assertEquals(1, $variant3['qty']);
        $this->assertArrayNotHasKey('applied_discount', $variant3);
    }
}
