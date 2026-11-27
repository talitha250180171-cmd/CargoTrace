<?php

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('shipment_exceptions', function (Blueprint $table) {
            $table->id();
            // Restrictive FK preserves historical exception records.
            $table->foreignId('shipment_id')->constrained('shipments')->restrictOnDelete();
            $table->enum('type', array_column(ExceptionType::cases(), 'value'));
            $table->enum('severity', array_column(Severity::cases(), 'value'));
            $table->enum('status', array_column(ExceptionStatus::cases(), 'value'))
                ->default(ExceptionStatus::OPEN->value)
                ->index();
            $table->text('description');
            $table->dateTime('detected_at');
            $table->dateTime('resolved_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['shipment_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipment_exceptions');
    }
};
