<?php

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
        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $table->foreignId('section_subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('grading_period_id')->constrained()->restrictOnDelete();
            $table->foreignId('encoded_by')->nullable()->constrained('staff')->nullOnDelete();
            $table->decimal('score', 5, 2)->nullable();
            $table->string('remarks')->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();

            $table->unique(
                ['enrollment_id', 'section_subject_id', 'grading_period_id'],
                'grades_unique_entry'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grades');
    }
};
