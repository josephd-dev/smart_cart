<?php

namespace Tests\Feature\Actions;

use Tests\TestCase;
use App\Models\WaitList;
use App\Models\DraftOrder;
use Mockery\MockInterface;
use App\Clients\Shopify\Client;
use App\Actions\CreateDraftOrder;
use App\Actions\UpdateDraftOrder;
use Illuminate\Support\Facades\Log;
use App\Actions\MergeDraftOrderLineItems;
use App\Actions\ProcessWaitListItemReservation;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProcessWaitListItemReservationTest extends TestCase
{
    use RefreshDatabase;

    private ProcessWaitListItemReservation $action;

    /**
     * @var MockInterface&Client
     */
    private $shopifyClientMock;

    /**
     * @var MockInterface&CreateDraftOrder
     */
    private $createDraftOrderMock;

    /**
     * @var MockInterface&UpdateDraftOrder
     */
    private $updateDraftOrderMock;

    /**
     * @var MockInterface&MergeDraftOrderLineItems
     */
    private $mergeDraftOrderLineItemsMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->shopifyClientMock = $this->mock(Client::class);
        $this->createDraftOrderMock = $this->mock(CreateDraftOrder::class);
        $this->updateDraftOrderMock = $this->mock(UpdateDraftOrder::class);
        $this->mergeDraftOrderLineItemsMock = $this->mock(MergeDraftOrderLineItems::class);

        $this->action = new ProcessWaitListItemReservation(
            $this->shopifyClientMock,
            $this->createDraftOrderMock,
            $this->updateDraftOrderMock,
            $this->mergeDraftOrderLineItemsMock
        );
    }

    public function test_creates_new_draft_order_when_none_exists()
    {
        // Arrange
        $waitList = WaitList::factory()->create();
        $customerId = 'gid://shopify/Customer/1234567890';
        $customerInfo = ['lvlFound' => 'lvl4', 'firstName' => 'John', 'lastName' => 'Doe'];
        $productDetails = [
            'variant_id' => 123456,
            'variant_name' => 'Test Variant',
            'product_name' => 'Test Product',
        ];

        $expectedLineItems = [[
            'variantId' => 'gid://shopify/ProductVariant/'.$productDetails['variant_id'],
            'name' => $productDetails['variant_name'],
            'product_name' => $productDetails['product_name'],
            'qty' => 1,
        ]];

        $expectedDraftOrder = new DraftOrder([
            'order_id' => 'gid://shopify/DraftOrder/12345',
            'customer_shopify_id' => '1234567890',
            'status' => 'draft',
        ]);

        $this->createDraftOrderMock
            ->shouldReceive('execute')
            ->with($expectedLineItems, $customerInfo)
            ->once()
            ->andReturn($expectedDraftOrder);

        // Act
        $response = $this->action->execute(
            null,
            $customerId,
            $customerInfo,
            $productDetails,
            $waitList
        );

        // Assert
        $responseData = json_decode($response->getContent(), true);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals([
            'error' => false,
            'message' => 'Draft order created successfully',
            'data' => null,
        ], $responseData);

        // Verify the waitlist item was deleted
        $this->assertDatabaseMissing('wait_lists', ['id' => $waitList->id]);

        // Verify an activity log was created
        $this->assertDatabaseHas('activity_logs', [
            'performer' => 'customer',
            'verb' => 'order created',
            'customer_id' => $expectedDraftOrder['customer_shopify_id'],
            'order_id' => $expectedDraftOrder['order_id'],
        ]);
    }

    public function test_updates_existing_draft_order()
    {
        // Arrange
        $waitList = WaitList::factory()->create();
        $draftOrderId = 'gid://shopify/DraftOrder/12345';
        $customerDraftOrder = DraftOrder::factory()->create([
            'order_id' => $draftOrderId,
            'customer_shopify_id' => '1234567890',
            'status' => 'draft',
        ]);

        $customerId = 'gid://shopify/Customer/1234567890';
        $customerInfo = ['lvlFound' => 'lvl4', 'firstName' => 'John', 'lastName' => 'Doe'];
        $productDetails = [
            'variant_id' => 123456,
            'variant_name' => 'Test Variant',
            'product_name' => 'Test Product',
        ];

        $mockShopifyDraftOrder = [
            'id' => $draftOrderId,
            'reserveInventoryUntil' => now()->addDay()->toIso8601String(),
            'lineItems' => ['edges' => [['node' => ['id' => 'existing-item-1']]]],
        ];

        $this->shopifyClientMock
            ->shouldReceive('getDraftOrder')
            ->with($draftOrderId)
            ->once()
            ->andReturn($mockShopifyDraftOrder);

        $expectedLineItems = [[
            'variantId' => 'gid://shopify/ProductVariant/'.$productDetails['variant_id'],
            'name' => $productDetails['variant_name'],
            'product_name' => $productDetails['product_name'],
            'qty' => 1,
        ]];

        $mergedLineItems = [['id' => 'existing-item-1'], ['id' => 'new-item']];

        $this->mergeDraftOrderLineItemsMock
            ->shouldReceive('execute')
            ->with($mockShopifyDraftOrder['lineItems']['edges'], $expectedLineItems)
            ->once()
            ->andReturn($mergedLineItems);

        $this->updateDraftOrderMock
            ->shouldReceive('execute')
            ->with($mergedLineItems, $customerInfo, $customerDraftOrder)
            ->once();

        // Act
        $response = $this->action->execute(
            $customerDraftOrder,
            $customerId,
            $customerInfo,
            $productDetails,
            $waitList
        );

        // Assert
        $responseData = json_decode($response->getContent(), true);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals([
            'error' => false,
            'message' => 'Draft order updated successfully',
            'data' => null,
        ], $responseData);

        // Verify the waitlist item was deleted
        $this->assertDatabaseMissing('wait_lists', ['id' => $waitList->id]);

        // Verify an activity log was created
        $this->assertDatabaseHas('activity_logs', [
            'performer' => 'customer',
            'verb' => 'order updated',
            'customer_id' => $customerId,
            'order_id' => $customerDraftOrder->order_id,
        ]);
    }

    public function test_handles_expired_draft_orders()
    {
        // Arrange
        $waitList = WaitList::factory()->create();
        $draftOrderId = 'gid://shopify/DraftOrder/12345';
        $customerDraftOrder = DraftOrder::factory()->create([
            'order_id' => $draftOrderId,
            'customer_shopify_id' => '1234567890',
            'status' => 'draft',
        ]);

        $customerId = 'gid://shopify/Customer/1234567890';
        $customerInfo = ['lvlFound' => 'lvl4', 'firstName' => 'John', 'lastName' => 'Doe'];
        $productDetails = [
            'variant_id' => 123456,
            'variant_name' => 'Test Variant',
            'product_name' => 'Test Product',
        ];

        $mockShopifyDraftOrder = [
            'id' => $draftOrderId,
            // Set expiration to a past date
            'reserveInventoryUntil' => now()->subDay()->toIso8601String(),
            'lineItems' => ['edges' => []],
        ];

        $this->shopifyClientMock
            ->shouldReceive('getDraftOrder')
            ->with($draftOrderId)
            ->once()
            ->andReturn($mockShopifyDraftOrder);

        Log::shouldReceive('info')
            ->with('Draft Order Expired', [
                'customer_id' => $customerId,
                'draft_order_id' => $customerDraftOrder->order_id,
            ]);

        // Act
        $response = $this->action->execute(
            $customerDraftOrder,
            $customerId,
            $customerInfo,
            $productDetails,
            $waitList
        );

        // Assert
        $responseData = json_decode($response->getContent(), true);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals([
            'error' => true,
            'message' => 'Draft order expired',
            'data' => null,
        ], $responseData);

        // Verify the waitlist item was NOT deleted
        $this->assertDatabaseHas('wait_lists', ['id' => $waitList->id]);
    }
}
