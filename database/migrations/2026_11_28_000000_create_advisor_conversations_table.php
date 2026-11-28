<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advisor_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('advisor_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('advisor_conversations')->cascadeOnDelete();
            $table->uuid('request_id');
            $table->string('role', 16);
            $table->text('content');
            $table->string('status', 16)->default('completed');
            $table->timestamps();
            $table->unique(['conversation_id', 'request_id', 'role']);
            $table->index(['conversation_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advisor_messages');
        Schema::dropIfExists('advisor_conversations');
    }
};
