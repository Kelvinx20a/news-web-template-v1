<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('undo_batches', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->string('module', 40);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('ids');
            $table->json('snapshot')->nullable();
            $table->unsignedInteger('count')->default(0);
            $table->timestamps();

            $table->index('module');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('undo_batches');
    }
};
