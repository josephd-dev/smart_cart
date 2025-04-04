<?php

namespace Tests\Feature\Controllers;

use Tests\TestCase;
use App\Models\WaitList;
use App\Models\DraftOrder;
use App\Actions\GetCustomerInfo;
use App\Models\FacebookCustomer;
use App\Actions\ProcessWaitListItemReservation;
use Illuminate\Foundation\Testing\RefreshDatabase;

class WaitListControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var \Mockery\MockInterface
     */
    protected $mockGetCustomerInfo;

    /**
     * @var \Mockery\MockInterface
     */
    protected $mockProcessReservation;

    protected function setUp(): void
    {
        parent::setUp();

        // Mock the GetCustomerInfo action
        $this->mockGetCustomerInfo = $this->mock(GetCustomerInfo::class);

        // Mock the ProcessWaitListItemReservation action
        $this->mockProcessReservation = $this->mock(ProcessWaitListItemReservation::class);
    }

    public function test_adds_product_to_waitlist_for_eligible_customer()
    {
        // Arrange
        $facebookCustomer = FacebookCustomer::factory()->create([
            'shopify_id' => '12345678',
        ]);

        $this->mockGetCustomerInfo
            ->shouldReceive('execute')
            ->with('12345678')
            ->andReturn(['lvlFound' => 'lvl4']);

        $productId = 987654321;

        // Act
        $response = $this->postJson(
            "/api/customer/{$facebookCustomer->id}/waitlist/add-product",
            ['product_id' => $productId]
        );

        // Assert
        $response->assertStatus(200);
        $response->assertJson([
            'error' => false,
            'message' => 'Product have been added to the wait list.',
            'is_wait_list' => true,
        ]);

        // Verify the record was created in the database
        $this->assertDatabaseHas('wait_lists', [
            'facebook_customer_id' => $facebookCustomer->id,
            'shopify_product_id' => $productId,
        ]);
    }

    public function test_rejects_waitlist_request_for_ineligible_customer()
    {
        // Arrange
        $facebookCustomer = FacebookCustomer::factory()->create([
            'shopify_id' => '12345678',
        ]);

        $this->mockGetCustomerInfo
            ->shouldReceive('execute')
            ->with('12345678')
            ->andReturn(['lvlFound' => 'lvl3']);

        $productId = 987654321;

        // Act
        $response = $this->postJson(
            "/api/customer/{$facebookCustomer->id}/waitlist/add-product",
            ['product_id' => $productId]
        );

        // Assert
        $response->assertStatus(200);
        $response->assertJson([
            'error' => true,
            'message' => 'We could not reserve this product because it is out of stock',
            'is_wait_list' => false,
        ]);

        // Verify no record was created in the database
        $this->assertDatabaseMissing('wait_lists', [
            'facebook_customer_id' => $facebookCustomer->id,
            'shopify_product_id' => $productId,
        ]);
    }

    public function test_validates_product_id_when_adding_to_waitlist()
    {
        // Arrange
        $facebookCustomer = FacebookCustomer::factory()->create();

        // Act
        $response = $this->postJson(
            "/api/customer/{$facebookCustomer->id}/waitlist/add-product",
            ['product_id' => ''] // Invalid product_id (empty)
        );

        // Assert
        $response->assertStatus(422); // Validation error
        $response->assertJsonValidationErrors(['product_id']);
    }

    public function test_reserves_product_from_waitlist_successfully()
    {
        // Arrange
        $facebookCustomer = FacebookCustomer::factory()->create([
            'shopify_id' => '12345678',
        ]);

        $waitList = WaitList::factory()->create([
            'facebook_customer_id' => $facebookCustomer->id,
            'shopify_product_id' => 987654321,
        ]);

        DraftOrder::factory()->create([
            'customer_shopify_id' => '12345678',
            'status' => 'draft',
        ]);

        $this->mockGetCustomerInfo
            ->shouldReceive('execute')
            ->with('12345678')
            ->andReturn(['lvlFound' => 'lvl4']);

        $this->mockProcessReservation
            ->shouldReceive('execute')
            ->once()
            ->andReturn(response()->json([
                'error' => false,
                'message' => 'Product reserved successfully',
                'data' => ['waitlist_id' => $waitList->id],
            ]));

        $requestData = [
            'product_id' => 987654321,
            'variant_id' => 123456,
            'product_name' => 'Test Product',
            'variant_name' => 'Test Variant',
        ];

        // Act
        $response = $this->postJson('/api/waitlist/reserve-product', $requestData);

        // Assert
        $response->assertStatus(200);
        $response->assertJson([
            'error' => false,
            'message' => 'Product reserved successfully',
        ]);
    }

    public function test_returns_error_when_no_waitlist_entries_found()
    {
        // Arrange
        $requestData = [
            'product_id' => 987654321, // No wait list entry for this product
            'variant_id' => 123456,
            'product_name' => 'Test Product',
            'variant_name' => 'Test Variant',
        ];

        // Act
        $response = $this->postJson('/api/waitlist/reserve-product', $requestData);

        // Assert
        $response->assertStatus(200);
        $response->assertJson([
            'error' => true,
            'message' => 'No waitlist entries found for this product.',
        ]);
    }

    public function test_validates_inputs_when_reserving_from_waitlist()
    {
        // Arrange
        $requestData = [
            'product_id' => 987654321,
            // Missing other required fields
        ];

        // Act
        $response = $this->postJson('/api/waitlist/reserve-product', $requestData);

        // Assert
        $response->assertStatus(422); // Validation error
        $response->assertJsonValidationErrors(['variant_id', 'product_name', 'variant_name']);
    }

    public function test_adds_product_to_waitlist_for_lvl5_customer()
    {
        // Arrange
        $facebookCustomer = FacebookCustomer::factory()->create([
            'shopify_id' => '12345678',
        ]);

        $this->mockGetCustomerInfo
            ->shouldReceive('execute')
            ->with('12345678')
            ->andReturn(['lvlFound' => 'lvl5']);

        $productId = 987654321;

        // Act
        $response = $this->postJson(
            "/api/customer/{$facebookCustomer->id}/waitlist/add-product",
            ['product_id' => $productId]
        );

        // Assert
        $response->assertStatus(200);
        $response->assertJson([
            'error' => false,
            'message' => 'Product have been added to the wait list.',
            'is_wait_list' => true,
        ]);

        // Verify the record was created in the database
        $this->assertDatabaseHas('wait_lists', [
            'facebook_customer_id' => $facebookCustomer->id,
            'shopify_product_id' => $productId,
        ]);
    }

    public function test_handles_missing_customer_info()
    {
        // Arrange
        $facebookCustomer = FacebookCustomer::factory()->create([
            'shopify_id' => '12345678',
        ]);

        $this->mockGetCustomerInfo
            ->shouldReceive('execute')
            ->with('12345678')
            ->andReturn([]); // Empty customer info

        $productId = 987654321;

        // Act
        $response = $this->postJson(
            "/api/customer/{$facebookCustomer->id}/waitlist/add-product",
            ['product_id' => $productId]
        );

        // Assert
        $response->assertStatus(200);
        $response->assertJson([
            'error' => true,
            'message' => 'We could not reserve this product because it is out of stock',
            'is_wait_list' => false,
        ]);

        // Verify no record was created in the database
        $this->assertDatabaseMissing('wait_lists', [
            'facebook_customer_id' => $facebookCustomer->id,
            'shopify_product_id' => $productId,
        ]);
    }

    public function test_processes_multiple_waitlist_entries_in_order()
    {
        // Arrange
        $customer1 = FacebookCustomer::factory()->create(['shopify_id' => '11111']);
        $customer2 = FacebookCustomer::factory()->create(['shopify_id' => '22222']);
        $customer3 = FacebookCustomer::factory()->create(['shopify_id' => '33333']);

        // Create waitlist entries in a specific order
        $waitList1 = WaitList::factory()->create([
            'facebook_customer_id' => $customer1->id,
            'shopify_product_id' => 987654321,
            'created_at' => now()->subDays(3), // Oldest
        ]);

        $waitList2 = WaitList::factory()->create([
            'facebook_customer_id' => $customer2->id,
            'shopify_product_id' => 987654321,
            'created_at' => now()->subDays(2), // Middle
        ]);

        $waitList3 = WaitList::factory()->create([
            'facebook_customer_id' => $customer3->id,
            'shopify_product_id' => 987654321,
            'created_at' => now()->subDay(), // Newest
        ]);

        DraftOrder::factory()->create([
            'customer_shopify_id' => '11111',
            'status' => 'draft',
        ]);

        // Setup mocks for the first customer who should get processed
        $this->mockGetCustomerInfo
            ->shouldReceive('execute')
            ->with('11111')
            ->once()
            ->andReturn(['lvlFound' => 'lvl4']);

        $this->mockProcessReservation
            ->shouldReceive('execute')
            ->once()
            ->andReturn(response()->json([
                'error' => false,
                'message' => 'First customer processed',
                'data' => ['waitlist_id' => $waitList1->id],
            ]));

        $requestData = [
            'product_id' => 987654321,
            'variant_id' => 123456,
            'product_name' => 'Test Product',
            'variant_name' => 'Test Variant',
        ];

        // Act
        $response = $this->postJson('/api/waitlist/reserve-product', $requestData);

        // Assert
        $response->assertStatus(200);
        $response->assertJson([
            'error' => false,
            'message' => 'First customer processed',
        ]);

        // Verify only the first customer's waitlist entry was processed
        $this->mockGetCustomerInfo->shouldNotHaveReceived('execute', ['22222']);
        $this->mockGetCustomerInfo->shouldNotHaveReceived('execute', ['33333']);
    }

    public function test_validates_numeric_product_id_when_adding_to_waitlist()
    {
        // Arrange
        $facebookCustomer = FacebookCustomer::factory()->create();

        // Act
        $response = $this->postJson(
            "/api/customer/{$facebookCustomer->id}/waitlist/add-product",
            ['product_id' => 'not-a-number'] // Invalid product_id (not a number)
        );

        // Assert
        $response->assertStatus(422); // Validation error
        $response->assertJsonValidationErrors(['product_id']);
    }

    public function test_returns_correct_meta_with_waitlist_add_response()
    {
        // Arrange
        $facebookCustomer = FacebookCustomer::factory()->create([
            'shopify_id' => '12345678',
        ]);

        $this->mockGetCustomerInfo
            ->shouldReceive('execute')
            ->with('12345678')
            ->andReturn(['lvlFound' => 'lvl4']);

        $productId = 987654321;
        $now = now();

        // Act
        $response = $this->postJson(
            "/api/customer/{$facebookCustomer->id}/waitlist/add-product",
            ['product_id' => $productId]
        );

        // Assert
        $response->assertStatus(200);
        $responseData = $response->json('data');

        $this->assertEquals($productId, $responseData['product_id']);
        $this->assertEquals($facebookCustomer->id, $responseData['customer_id']);
        $this->assertNotNull($responseData['created_at']);
    }
}
