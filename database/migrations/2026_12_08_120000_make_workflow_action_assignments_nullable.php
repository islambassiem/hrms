<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workflow_actions', function (Blueprint $table): void {
            $table->foreignId('actor_id')->nullable()->change();
            $table->foreignId('role_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('workflow_actions', function (Blueprint $table): void {
            $table->foreignId('actor_id')->nullable(false)->change();
            $table->foreignId('role_id')->nullable(false)->change();
        });
    }
};
