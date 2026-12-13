<?php

namespace App\Mail;

use App\Models\Post;
use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/** One email with the week's new articles. */
class WeeklyDigest extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param  Collection<int, Post>  $posts */
    public function __construct(public Collection $posts, public Subscriber $subscriber)
    {
        $this->locale($subscriber->locale);
    }

    public function envelope(): Envelope
    {
        $subject = $this->posts->count() === 1
            ? __('New article: :title', ['title' => $this->posts->first()->title])
            : __('This week on the blog: :title and :count more', [
                'title' => $this->posts->first()->title,
                'count' => $this->posts->count() - 1,
            ]);

        return new Envelope(subject: $subject);
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->subscriber->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.newsletter.weekly-digest', with: [
            'items' => $this->posts->map(fn (Post $post) => [
                'post' => $post,
                'url' => lroute('blog.show', $post->slug, $this->subscriber->locale),
            ]),
            'blogUrl' => lroute('blog.index', [], $this->subscriber->locale),
            'unsubscribeUrl' => $this->subscriber->unsubscribeUrl(),
        ]);
    }
}
