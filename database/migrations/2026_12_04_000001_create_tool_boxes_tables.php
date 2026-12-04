<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tool_boxes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('tool_box_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tool_box_id')->constrained('tool_boxes')->cascadeOnDelete();
            $table->foreignId('tool_id')->constrained('tools')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['tool_box_id', 'tool_id']);
        });

        Schema::create('tool_box_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tool_box_id')->nullable()->constrained('tool_boxes')->nullOnDelete();
            $table->string('name', 150);
            $table->string('borrower_type', 20)->default('teknisi');
            $table->foreignId('technician_id')->nullable()->constrained('technicians')->nullOnDelete();
            $table->string('borrower_name', 150);
            $table->foreignId('borrower_department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('borrower_department_nama', 150)->nullable();
            $table->timestamp('borrowed_at');
            $table->string('handled_by_type', 20)->default('keeper');
            $table->foreignId('handled_by_technician_id')->nullable()->constrained('technicians')->nullOnDelete();
            $table->foreignId('handled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('returned_at')->nullable();
            $table->timestamps();
        });

        Schema::table('tool_loans', function (Blueprint $table) {
            $table->foreignId('tool_box_loan_id')
                ->nullable()
                ->after('tool_code')
                ->constrained('tool_box_loans')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tool_loans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tool_box_loan_id');
        });

        Schema::dropIfExists('tool_box_loans');
        Schema::dropIfExists('tool_box_items');
        Schema::dropIfExists('tool_boxes');
    }
};
