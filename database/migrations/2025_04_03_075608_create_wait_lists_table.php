<?php

use App\Models\FacebookCustomer;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('wait_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(FacebookCustomer::class)->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('shopify_product_id');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wait_lists');
    }
};
