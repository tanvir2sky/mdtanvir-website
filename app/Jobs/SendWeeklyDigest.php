<?php

namespace App\Jobs;

use App\Mail\WeeklyDigest;
use App\Models\Post;
use App\Models\Subscriber;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

/**
 * Emails one digest of the posts published in the past 7 days to every active subscriber.
 * Each post goes out in at most one digest; posts emailed on their own (notify_subscribers) are skipped.
 */
class SendWeeklyDigest implements ShouldQueue
{
    use Queueable;

    public const LOOKBACK_DAYS = 7;

    public function handle(): void
    {
        // Claim the posts atomically with one timestamp, so a second run (or a retry) finds nothing left to send.
        $batch = Carbon::now()->startOfSecond();

        $claimed = Post::query()
            ->published()
            ->where('published_at', '>', $batch->copy()->subDays(self::LOOKBACK_DAYS))
            ->whereNull('digest_sent_at')
            ->whereNull('newsletter_sent_at')
            // Posts flagged for their own email are sent by newsletter:send-due instead.
            ->where('notify_subscribers', false)
            ->update(['digest_sent_at' => $batch]);

        if ($claimed === 0) {
            return;
        }

        $posts = Post::query()
            ->where('digest_sent_at', $batch)
            ->oldest('published_at')
            ->get();

        if ($posts->isEmpty()) {
            return;
        }

        Subscriber::query()->active()->chunkById(200, function ($subscribers) use ($posts) {
            foreach ($subscribers as $subscriber) {
                Mail::to($subscriber->email)->queue(new WeeklyDigest($posts, $subscriber));
            }
        });
    }
}
