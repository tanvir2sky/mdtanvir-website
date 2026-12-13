<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->string('image_alt', 255)->nullable()->after('featured_image');
            // Width, height and resized WebP variants of the featured image.
            $table->json('featured_image_meta')->nullable()->after('image_alt');
            $table->string('series', 120)->nullable()->after('tags')->index();
            $table->unsignedSmallInteger('series_order')->nullable()->after('series');
            // Last time the title or content changed; drives "Updated" and dateModified.
            $table->timestamp('content_updated_at')->nullable()->after('published_at');
            $table->timestamp('digest_sent_at')->nullable()->after('newsletter_sent_at')->index();
        });

        // Posts that already went out on their own must never reappear in a digest.
        DB::table('posts')->whereNotNull('newsletter_sent_at')->update(['digest_sent_at' => DB::raw('newsletter_sent_at')]);

        Schema::create('post_redirects', function (Blueprint $table) {
            $table->id();
            $table->string('old_slug')->unique();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_redirects');

        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex(['series']);
            $table->dropIndex(['digest_sent_at']);
            $table->dropColumn(['image_alt', 'featured_image_meta', 'series', 'series_order', 'content_updated_at', 'digest_sent_at']);
        });
    }
};
