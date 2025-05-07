<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\DraftOrder;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);

        DraftOrder::all()->each(function (DraftOrder $draftOrder) {
            $updated = false;

            // Check and convert order_id
            if (is_numeric($draftOrder->order_id) && ! str_starts_with($draftOrder->order_id, 'gid://')) {
                $draftOrder->order_id = "gid://shopify/DraftOrder/{$draftOrder->order_id}";
                $updated = true;
            }

            // Check and convert customer_shopify_id
            if (is_numeric($draftOrder->customer_shopify_id) && ! str_starts_with($draftOrder->customer_shopify_id, 'gid://')) {
                $draftOrder->customer_shopify_id = "gid://shopify/Customer/{$draftOrder->customer_shopify_id}";
                $updated = true;
            }

            if ($updated) {
                $draftOrder->save();
            }
        });
    }
}
