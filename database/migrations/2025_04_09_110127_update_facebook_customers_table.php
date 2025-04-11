<?php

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
        // Check if 'customers' table already exists before renaming the 'facebook_customers' table
        if (! Schema::hasTable('customers')) {
            Schema::rename('facebook_customers', 'customers');
        }

        // Alter the table to add new columns and modify existing ones
        Schema::table('customers', function (Blueprint $table) {
            // Rename 'name' column to 'facebook_name'
            $table->renameColumn('name', 'facebook_name');

            $table->string('shopify_name')->nullable()->after('facebook_name');
            $table->string('level')->nullable()->after('shopify_name');

            $table->string('shopify_id')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('shopify_name');
            $table->dropColumn('level');

            $table->unsignedBigInteger('shopify_id')->change();

            $table->renameColumn('facebook_name', 'name');
        });

        Schema::rename('customers', 'facebook_customers');
    }
};
