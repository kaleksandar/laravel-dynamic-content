<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('handle')->unique();
            $table->timestamps();
        });

        Schema::create('collection_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_id')->constrained('collections')->cascadeOnDelete();
            $table->string('name');
            $table->string('handle');
            $table->text('instructions')->nullable();
            $table->string('type');
            $table->json('settings')->nullable();
            $table->boolean('multiple')->default(false);
            $table->json('options')->nullable();
            $table->text('default')->nullable();
            $table->json('validation')->nullable();
            $table->timestamps();

            $table->unique(['collection_id', 'handle']);
        });
    }

    public function down(): void
    {
        // Drop the per-collection entry tables first.
        if (Schema::hasTable('collections')) {
            foreach (DB::table('collections')->pluck('id') as $id) {
                Schema::dropIfExists("entries_{$id}_multiple");
                Schema::dropIfExists("entries_{$id}");
            }
        }

        Schema::dropIfExists('collection_fields');
        Schema::dropIfExists('collections');
    }
};
