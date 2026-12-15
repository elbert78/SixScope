<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_items', function (Blueprint $table) {
            $table->id();
            $table->string('source');
            $table->string('headline', 500);
            $table->string('snippet', 300)->nullable();
            $table->text('url');
            // SHA-1 of the normalized URL: the index-friendly unique key for deduplication (NEWS-3).
            $table->char('url_hash', 40)->unique();
            $table->dateTime('published_at');
            $table->boolean('is_listing_event')->default(false);
            $table->timestamps();

            $table->index('published_at');
            $table->index(['source', 'published_at']);
            $table->index(['is_listing_event', 'published_at']);
        });

        Schema::create('news_item_stock', function (Blueprint $table) {
            $table->foreignId('news_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stock_id')->constrained()->cascadeOnDelete();
            // How the match was made: "ticker" or "name" (NEWS-4).
            $table->string('matched_on', 10);
            $table->primary(['news_item_id', 'stock_id']);
            $table->index(['stock_id', 'news_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_item_stock');
        Schema::dropIfExists('news_items');
    }
};
