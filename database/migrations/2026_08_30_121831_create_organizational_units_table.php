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
        Schema::create('organizational_units', function (Blueprint $table): void {
            $table->id();
            $table->string('name_en');
            $table->string('name_ar');
            $table->string('code')->nullable();
            $table->integer('sort_order')->default(0)->index();
            $table->string('type')->nullable()->index();
            $table->boolean('is_active')->default(true);
            $table->foreignId('parent_id')->nullable()->constrained('organizational_units');
            $table->foreignId('organization_id')->nullable()->constrained('organizations');
            $table->foreignId('head_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organizational_units');
    }
};
