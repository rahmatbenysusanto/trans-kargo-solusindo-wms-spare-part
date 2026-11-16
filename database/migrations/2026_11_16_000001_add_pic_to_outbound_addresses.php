<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('outbound', function (Blueprint $table) {
            $table->string('from_contact')->nullable()->after('from_address');
            $table->string('to_contact')->nullable()->after('pickup_address');
        });
    }

    public function down(): void
    {
        Schema::table('outbound', function (Blueprint $table) {
            $table->dropColumn(['from_contact', 'to_contact']);
        });
    }
};