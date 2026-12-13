<?php

use App\Jobs\SendPostToSubscribers;
use App\Jobs\SendWeeklyDigest;
use App\Models\Post;
use App\Support\PostImage;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('newsletter:send-due', function () {
    $posts = Post::query()
        ->published()
        ->where('notify_subscribers', true)
        ->whereNull('newsletter_sent_at')
        ->get();

    foreach ($posts as $post) {
        SendPostToSubscribers::dispatch($post);
    }

    $this->info("Queued newsletter for {$posts->count()} post(s).");
})->purpose('Email subscribers about published posts that have not been sent yet');

Schedule::command('newsletter:send-due')->everyTenMinutes()->withoutOverlapping();

Artisan::command('posts:optimize-images {--force : Rebuild variants that already exist}', function () {
    $posts = Post::query()->whereNotNull('featured_image')
        ->when(! $this->option('force'), fn ($query) => $query->whereNull('featured_image_meta'))
        ->get();

    foreach ($posts as $post) {
        $meta = PostImage::process($post->featured_image);
        // Plain query so this maintenance task doesn't touch updated_at.
        Post::query()->whereKey($post->id)->toBase()->update(['featured_image_meta' => $meta ? json_encode($meta) : null]);
        $this->line(($meta['variants'] ?? false ? '<info>✓</info> ' : '<comment>–</comment> ').$post->slug);
    }

    $this->info("Processed {$posts->count()} image(s).");
})->purpose('Measure featured images and create their WebP variants');

Artisan::command('newsletter:send-digest', function () {
    SendWeeklyDigest::dispatch();

    $this->info('Queued the weekly digest.');
})->purpose('Email subscribers one digest of the posts published in the past 7 days');

if (config('blog.digest.enabled')) {
    Schedule::command('newsletter:send-digest')
        ->weeklyOn(config('blog.digest.day', 1), config('blog.digest.time', '09:00'))
        ->withoutOverlapping();
}
