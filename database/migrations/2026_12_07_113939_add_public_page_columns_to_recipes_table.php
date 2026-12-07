<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recipes', function (Blueprint $table) {
            $table->string('slug')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->text('intro')->nullable();
            $table->string('meta_description', 300)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('recipes', function (Blueprint $table) {
            $table->dropIndex(['published_at']);
            $table->dropColumn(['slug', 'published_at', 'intro', 'meta_description']);
        });
    }
};
