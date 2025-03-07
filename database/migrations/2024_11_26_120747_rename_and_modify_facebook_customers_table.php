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
        Schema::rename('customer_facebook_accounts', 'facebook_customers');
        Schema::table('facebook_customers', function (Blueprint $table) {
            $table->dropColumn('facebook_id');
            $table->string('name')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::rename('facebook_customers', 'customer_facebook_accounts');

        Schema::table('customer_facebook_accounts', function (Blueprint $table) {
            $table->unsignedBigInteger('facebook_id')->nullable();
            $table->string('name')->nullable(false)->change();
        });
    }
};
