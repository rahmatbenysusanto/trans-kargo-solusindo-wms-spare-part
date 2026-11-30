<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('other_cases', function (Blueprint $table) {
            $table->id();
            $table->string('dn_number', 30)->unique();
            $table->string('case_type', 100);
            $table->integer('client_id')->nullable();
            $table->string('recipient_name');
            $table->text('recipient_address')->nullable();
            $table->date('outbound_date');
            $table->string('outbound_by');
            $table->unsignedInteger('qty')->default(0);
            $table->text('remarks')->nullable();
            $table->string('status', 20)->default('new');
            $table->timestamps();
        });

        Schema::create('other_case_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('other_case_id')->constrained('other_cases')->cascadeOnDelete();
            $table->string('part_name');
            $table->string('part_number')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('qty');
            $table->string('serial_number')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('other_case_details');
        Schema::dropIfExists('other_cases');
    }
};
