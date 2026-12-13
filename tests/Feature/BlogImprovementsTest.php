<?php

namespace Tests\Feature;

use App\Jobs\SendWeeklyDigest;
use App\Mail\WeeklyDigest;
use App\Models\Post;
use App\Models\PostRedirect;
use App\Models\SiteSetting;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlogImprovementsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['email' => config('app.admin_email')]);
    }

    private function makePost(array $attributes = []): Post
    {
        static $n = 0;
        $n++;

        return Post::create($attributes + [
            'title' => "Post {$n}",
            'slug' => "post-{$n}",
            'content' => '<h2>First</h2><p>One</p><h2>Second</h2><p>Two</p>',
            'is_published' => true,
            'published_at' => now()->subDays(30)->addMinutes($n),
        ]);
    }

    private function subscriber(string $email = 'reader@example.com', array $attributes = []): Subscriber
    {
        return Subscriber::create($attributes + ['email' => $email, 'locale' => 'en', 'confirmed_at' => now()]);
    }

    // A. Publishing safety ---------------------------------------------------------------

    public function test_email_subscribers_is_unticked_by_default_on_new_posts(): void
    {
        $html = $this->actingAs($this->admin())->get(route('admin.posts.create'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/name="notify_subscribers" value="1"\s*\/?>/', $html);
        $this->assertStringContainsString('otherwise it goes into the weekly digest', $html);
    }

    public function test_weekly_digest_sends_the_weeks_posts_once_to_active_subscribers(): void
    {
        Mail::fake();
        $this->subscriber('active@example.com');
        $this->subscriber('pending@example.com', ['confirmed_at' => null]);

        $monday = $this->makePost(['title' => 'Monday post', 'published_at' => now()->subDays(6), 'notify_subscribers' => false]);
        $friday = $this->makePost(['title' => 'Friday post', 'published_at' => now()->subDays(2), 'notify_subscribers' => false]);
        $old = $this->makePost(['title' => 'Old post', 'published_at' => now()->subDays(9), 'notify_subscribers' => false]);
        $own = $this->makePost(['title' => 'Own email post', 'published_at' => now()->subDay(), 'notify_subscribers' => true]);
        $future = $this->makePost(['title' => 'Future post', 'published_at' => now()->addDay(), 'notify_subscribers' => false]);
        $draft = $this->makePost(['title' => 'Draft post', 'is_published' => false, 'published_at' => null]);

        $this->artisan('newsletter:send-digest')->assertSuccessful();

        Mail::assertQueued(WeeklyDigest::class, 1);
        Mail::assertQueued(WeeklyDigest::class, function (WeeklyDigest $mail) {
            return $mail->hasTo('active@example.com')
                && $mail->posts->pluck('title')->all() === ['Monday post', 'Friday post'];
        });

        $this->assertNotNull($monday->fresh()->digest_sent_at);
        $this->assertNotNull($friday->fresh()->digest_sent_at);
        foreach ([$old, $own, $future, $draft] as $skipped) {
            $this->assertNull($skipped->fresh()->digest_sent_at, $skipped->title);
        }

        // Running again (or a retried job) sends nothing new.
        (new SendWeeklyDigest)->handle();
        Mail::assertQueued(WeeklyDigest::class, 1);
    }

    public function test_weekly_digest_skips_weeks_without_posts_and_renders_links(): void
    {
        Mail::fake();
        $this->subscriber();

        (new SendWeeklyDigest)->handle();
        Mail::assertNothingQueued();

        $subscriber = $this->subscriber('de@example.com', ['locale' => 'de']);
        $post = $this->makePost(['title' => 'Digest article', 'slug' => 'digest-article', 'category' => 'Laravel', 'published_at' => now()->subDay()]);

        $mail = new WeeklyDigest(Post::whereKey($post->id)->get(), $subscriber);
        $mail->assertSeeInHtml('Digest article');
        $mail->assertSeeInHtml(route('de.blog.show', 'digest-article'));
        $mail->assertSeeInHtml($subscriber->unsubscribeUrl());
        $this->assertSame('<'.$subscriber->unsubscribeUrl().'>', $mail->headers()->text['List-Unsubscribe']);
    }

    public function test_weekly_digest_is_scheduled_on_mondays(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains($event->command ?? '', 'newsletter:send-digest'));

        $this->assertNotNull($event);
        $this->assertSame('0 9 * * 1', $event->expression);
    }

    public function test_editing_the_title_keeps_the_url(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.posts.store'), [
            'title' => 'Original title', 'content' => '<p>x</p>', 'is_published' => '1',
        ]);
        $post = Post::where('slug', 'original-title')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.posts.update', $post), [
            'title' => 'A much better title', 'slug' => 'original-title', 'content' => '<p>x</p>', 'is_published' => '1',
        ])->assertRedirect(route('admin.posts.index'));

        $this->assertSame('original-title', $post->fresh()->slug);
        $this->assertSame(0, PostRedirect::count());
    }

    public function test_link_only_edits_do_not_mark_a_post_as_updated(): void
    {
        $admin = $this->admin();
        $post = $this->makePost(['content' => "<p>Run it in a queued job.</p>\n<p>Done.</p>"]);
        $update = fn (string $content) => $this->actingAs($admin)->put(route('admin.posts.update', $post), [
            'title' => $post->title, 'content' => $content, 'is_published' => '1',
            'published_at' => $post->published_at->format('Y-m-d H:i'),
        ])->assertSessionHasNoErrors();

        // Adding a link, then changing its target and whitespace: same text for readers.
        $update('<p>Run it in a <a href="/blog/queues">queued job</a>.</p><p>Done.</p>');
        $update('<p>Run it in a <a href="/blog/jobs" target="_blank">queued job</a>.</p>  <p>Done.</p>');
        $this->assertNull($post->fresh()->content_updated_at);
        $this->assertStringContainsString('/blog/jobs', $post->fresh()->content);

        // Changing the words does count.
        $update('<p>Run it in a <a href="/blog/jobs">queued job</a> with retries.</p><p>Done.</p>');
        $this->assertNotNull($post->fresh()->content_updated_at);
        $this->assertTrue($post->fresh()->showUpdatedDate());
    }

    public function test_links_to_posts_that_are_not_live_show_as_plain_text(): void
    {
        $this->makePost(['slug' => 'live-post']);
        $scheduled = $this->makePost(['slug' => 'scheduled-post', 'published_at' => now()->addDays(3)]);
        $this->makePost(['slug' => 'draft-post', 'is_published' => false]);
        $renamed = $this->makePost(['slug' => 'renamed-post']);
        $renamed->redirects()->create(['old_slug' => 'old-name']);

        $post = $this->makePost(['content' => '<p>'
            .'<a href="/blog/live-post">live</a> '
            .'<a href="/de/blog/scheduled-post#setup">scheduled</a> '
            .'<a href="'.url('/blog/draft-post').'">draft</a> '
            .'<a href="/blog/missing-post">missing</a> '
            .'<a href="/blog/old-name">renamed</a> '
            .'<a href="https://laravel.com/blog/scheduled-post">external</a>'
            .'</p>']);

        $html = $this->get(route('blog.show', $post->slug))->assertOk()->getContent();
        $this->assertStringContainsString('<a href="/blog/live-post">live</a>', $html);
        $this->assertStringContainsString('<a href="/blog/old-name">renamed</a>', $html);
        $this->assertStringContainsString('<a href="https://laravel.com/blog/scheduled-post">external</a>', $html);
        foreach (['scheduled-post#setup', 'draft-post"', 'missing-post'] as $hidden) {
            $this->assertStringNotContainsString($hidden, $html);
        }
        $this->assertStringContainsString(' scheduled ', $html);
        $this->assertStringNotContainsString('/blog/draft-post', $this->get(route('feed'))->getContent());

        // The link starts working once its post goes live; the stored content never changes.
        $scheduled->update(['published_at' => now()->subMinute()]);
        $this->assertStringContainsString('<a href="/de/blog/scheduled-post#setup">scheduled</a>', $this->get(route('blog.show', $post->slug))->getContent());
        $this->assertStringContainsString('/blog/draft-post', $post->fresh()->content);
    }

    public function test_changing_the_slug_redirects_the_old_url(): void
    {
        $admin = $this->admin();
        $post = $this->makePost(['title' => 'Queues', 'slug' => 'old-slug']);

        $this->actingAs($admin)->put(route('admin.posts.update', $post), [
            'title' => 'Queues', 'slug' => 'New Slug!', 'content' => $post->content, 'is_published' => '1',
            'published_at' => $post->published_at->format('Y-m-d H:i'),
        ])->assertSessionHasNoErrors();

        $this->assertSame('new-slug', $post->fresh()->slug);
        auth()->logout();

        $this->get('/blog/old-slug')->assertStatus(301)->assertRedirect(route('blog.show', 'new-slug'));
        $this->get('/de/blog/old-slug')->assertStatus(301)->assertRedirect(route('de.blog.show', 'new-slug'));
        $this->get('/blog/new-slug')->assertOk();

        // Changing it again keeps every old URL pointing at the current one.
        $this->actingAs($admin)->put(route('admin.posts.update', $post), [
            'title' => 'Queues', 'slug' => 'newest-slug', 'content' => $post->content, 'is_published' => '1',
            'published_at' => $post->published_at->format('Y-m-d H:i'),
        ]);
        auth()->logout();
        $this->get('/blog/old-slug')->assertRedirect(route('blog.show', 'newest-slug'));
        $this->get('/blog/new-slug')->assertRedirect(route('blog.show', 'newest-slug'));
    }

    public function test_redirects_to_unpublished_posts_are_not_followed_and_slugs_can_be_reclaimed(): void
    {
        $admin = $this->admin();
        $hidden = $this->makePost(['slug' => 'current', 'is_published' => false, 'published_at' => null]);
        PostRedirect::create(['old_slug' => 'former', 'post_id' => $hidden->id]);

        $this->get('/blog/former')->assertNotFound();

        // A new post with the old slug takes the URL over.
        $this->actingAs($admin)->post(route('admin.posts.store'), [
            'title' => 'Fresh', 'slug' => 'former', 'content' => '<p>x</p>', 'is_published' => '1',
        ])->assertSessionHasNoErrors();
        auth()->logout();

        $this->assertSame(0, PostRedirect::count());
        $this->get('/blog/former')->assertOk()->assertSee('Fresh');

        // Auto-generated slugs avoid old URLs that still redirect.
        $other = $this->makePost(['slug' => 'target']);
        PostRedirect::create(['old_slug' => 'taken-url', 'post_id' => $other->id]);
        $this->actingAs($admin)->post(route('admin.posts.store'), ['title' => 'Taken URL', 'content' => '<p>x</p>']);
        $this->assertTrue(Post::where('slug', 'taken-url-2')->exists());
    }

    public function test_duplicate_slug_is_rejected_with_a_message(): void
    {
        $this->makePost(['slug' => 'in-use']);

        $this->actingAs($this->admin())->post(route('admin.posts.store'), [
            'title' => 'Another', 'slug' => 'in-use', 'content' => '<p>x</p>',
        ])->assertSessionHasErrors(['slug' => 'Another post already uses this URL slug.']);
    }

    public function test_admin_list_shows_status_and_filters_scheduled_posts(): void
    {
        $admin = $this->admin();
        $this->makePost(['title' => 'Live one']);
        $this->makePost(['title' => 'Coming soon', 'published_at' => now()->addDays(3)]);
        $this->makePost(['title' => 'Unfinished', 'is_published' => false, 'published_at' => null]);

        $this->actingAs($admin)->get(route('admin.posts.index'))
            ->assertOk()
            ->assertSeeInOrder(['Unfinished', 'Coming soon', 'Live one'])
            ->assertSee('Scheduled')
            ->assertSee(route('admin.posts.preview', Post::where('title', 'Coming soon')->first()), false);

        $this->actingAs($admin)->get(route('admin.posts.index', ['status' => 'scheduled']))
            ->assertOk()
            ->assertSee('Coming soon')
            ->assertDontSee('Live one')
            ->assertDontSee('Unfinished');
    }

    // B. SEO ---------------------------------------------------------------------------------

    public function test_blog_listing_canonicals_and_robots(): void
    {
        config(['blog.per_page' => 1]);
        $this->makePost(['category' => 'Laravel', 'title' => 'Laravel one']);
        $this->makePost(['category' => 'Laravel', 'title' => 'Laravel two']);

        $this->get(route('blog.index', ['page' => 2]))
            ->assertSee('<link rel="canonical" href="'.route('blog.index', ['page' => 2]).'" />', false)
            ->assertSee('Blog · Page 2')
            ->assertDontSee('noindex');

        $categoryUrl = route('blog.index', ['category' => 'Laravel']);
        $this->get($categoryUrl)
            ->assertSee('<link rel="canonical" href="'.$categoryUrl.'" />', false)
            ->assertSee('hreflang="de" href="'.route('de.blog.index', ['category' => 'Laravel']).'"', false)
            ->assertSee('Laravel tutorials from production')
            ->assertDontSee('noindex');

        $this->get(route('blog.index', ['q' => 'laravel']))->assertSee('content="noindex, follow"', false)->assertDontSee('<link rel="alternate" hreflang', false);
        $this->get(route('blog.index', ['tag' => 'queues']))->assertSee('content="noindex, follow"', false);
        $this->get(route('blog.index', ['sort' => 'popular']))->assertSee('content="noindex, follow"', false);
        $this->get(route('blog.index', ['category' => 'Nope']))->assertSee('content="noindex, follow"', false);
        $this->get(route('de.blog.index', ['category' => 'Laravel']))->assertSee('Laravel-Tutorials aus der Praxis');
    }

    public function test_article_page_meta_structured_data_and_reading_aids(): void
    {
        $post = $this->makePost([
            'title' => 'Rate limiting in Laravel',
            'slug' => 'rate-limiting',
            'category' => 'Laravel',
            'tags' => ['api', 'redis'],
            'image_alt' => 'A gauge showing 60 requests per minute',
            'featured_image' => 'posts/cover.jpg',
            'featured_image_meta' => ['width' => 1600, 'height' => 900, 'variants' => [800 => 'posts/cover-800.webp', 1600 => 'posts/cover-1600.webp']],
            'content_updated_at' => now(),
        ]);

        $response = $this->get(route('blog.show', 'rate-limiting'))->assertOk();

        $response
            ->assertSee('<meta property="og:image:alt" content="A gauge showing 60 requests per minute" />', false)
            ->assertSee('<meta property="og:image:width" content="1600" />', false)
            ->assertSee('<meta property="article:tag" content="redis" />', false)
            ->assertSee('<meta property="article:section" content="Laravel" />', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"author":{"@type":"Person","@id":"'.rtrim(config('app.url'), '/').'/#person"', false)
            ->assertSee('"dateModified":"'.$post->content_updated_at->toIso8601String().'"', false)
            ->assertSee('class="heading-anchor"', false)
            ->assertSee('srcset="/storage/posts/cover-800.webp 800w, /storage/posts/cover-1600.webp 1600w"', false)
            ->assertSee('fetchpriority="high"', false)
            ->assertSee('width="1600" height="900"', false)
            ->assertSee('aspect-[16/9]', false)
            ->assertSee('<details', false)
            ->assertSee('Updated');

        // Typo fixes on publishing day don't show an "Updated" date.
        $post->update(['content_updated_at' => $post->published_at->copy()->addDay()]);
        $this->get(route('blog.show', 'rate-limiting'))->assertDontSee('fa-rotate', false);
    }

    public function test_document_title_drops_the_suffix_when_too_long(): void
    {
        $short = new Post(['title' => 'Laravel Rate Limiting']);
        $long = new Post(['title' => 'Laravel Rate Limiting: Protect Your API and Your Wallet']);

        $this->assertSame('Laravel Rate Limiting | MD Tanvir Hossain', $short->documentTitle());
        $this->assertSame('Laravel Rate Limiting: Protect Your API and Your Wallet', $long->documentTitle());
    }

    public function test_related_posts_prefer_shared_tags(): void
    {
        $this->makePost(['slug' => 'main', 'title' => 'Main', 'category' => 'Laravel', 'tags' => ['queues', 'redis']]);
        $this->makePost(['title' => 'Same category only', 'category' => 'Laravel', 'published_at' => now()->subDay()]);
        $this->makePost(['title' => 'Two shared tags', 'category' => 'Performance', 'tags' => ['Redis', 'queues'], 'published_at' => now()->subDays(20)]);
        $this->makePost(['title' => 'One shared tag', 'category' => 'AI', 'tags' => ['redis'], 'published_at' => now()->subDays(25)]);
        $this->makePost(['title' => 'Unrelated but newest', 'category' => 'Workflow', 'published_at' => now()->subHour()]);

        $this->get(route('blog.show', 'main'))
            ->assertSeeInOrder(['Keep reading', 'Two shared tags', 'One shared tag', 'Same category only'])
            ->assertDontSee('Unrelated but newest');
    }

    public function test_series_navigation_lists_published_parts_in_order(): void
    {
        $this->makePost(['slug' => 'part-two', 'title' => 'Part two', 'series' => 'Shopify app with Laravel', 'series_order' => 2]);
        $this->makePost(['slug' => 'part-one', 'title' => 'Part one', 'series' => 'Shopify app with Laravel', 'series_order' => 1]);
        $this->makePost(['title' => 'Part three', 'series' => 'Shopify app with Laravel', 'series_order' => 3, 'published_at' => now()->addWeek()]);

        $this->get(route('blog.show', 'part-two'))
            ->assertSee('Part 2 of 2 in the series')
            ->assertSeeInOrder(['Part one', 'Part two'])
            ->assertSee(route('blog.show', 'part-one'), false)
            ->assertDontSee('Part three');
    }

    public function test_rss_has_full_content_categories_and_image(): void
    {
        $this->makePost(['slug' => 'other']);
        $this->makePost([
            'slug' => 'feed-post', 'title' => 'Feed post', 'category' => 'AI', 'tags' => ['rag'],
            'content' => '<p>Body with <a href="/blog/other">a link</a> and ]]> inside</p>',
            'featured_image' => 'posts/feed.jpg', 'featured_image_meta' => ['width' => 1600, 'height' => 900],
        ]);

        $xml = $this->get(route('feed'))->assertOk()->getContent();

        $this->assertStringContainsString('<category>AI</category>', $xml);
        $this->assertStringContainsString('<category>rag</category>', $xml);
        $this->assertStringContainsString('<content:encoded><![CDATA[', $xml);
        $this->assertStringContainsString('href="'.rtrim(config('app.url'), '/').'/blog/other"', $xml);
        $this->assertStringContainsString('<media:content url="'.url('/storage/posts/feed.jpg').'" medium="image"', $xml);
        $this->assertNotFalse(simplexml_load_string($xml), 'Feed must stay valid XML');
    }

    public function test_sitemap_lists_category_pages_images_and_modified_dates(): void
    {
        $post = $this->makePost(['slug' => 'mapped', 'category' => 'Shopify', 'featured_image' => 'posts/map.jpg', 'content_updated_at' => now()]);
        $this->makePost(['slug' => 'scheduled', 'category' => 'AI', 'published_at' => now()->addDay()]);

        $xml = $this->get(route('sitemap'))->assertOk()->getContent();

        $this->assertStringContainsString('<loc>'.e(route('blog.index', ['category' => 'Shopify'])).'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.e(route('de.blog.index', ['category' => 'Shopify'])).'</loc>', $xml);
        $this->assertStringNotContainsString('category=AI', $xml);
        $this->assertStringContainsString('<image:loc>'.url('/storage/posts/map.jpg').'</image:loc>', $xml);
        $this->assertStringContainsString('<lastmod>'.$post->content_updated_at->toAtomString().'</lastmod>', $xml);
        $this->assertNotFalse(simplexml_load_string($xml));
    }

    // C. Speed -------------------------------------------------------------------------------

    public function test_uploaded_images_get_dimensions_and_webp_variants(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD without WebP support.');
        }

        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.posts.store'), [
            'title' => 'With image', 'content' => '<p>x</p>', 'is_published' => '1',
            'featured_image' => UploadedFile::fake()->image('cover.jpg', 1600, 900),
            'image_alt' => 'Diagram of a queue',
        ])->assertSessionHasNoErrors();

        $post = Post::where('slug', 'with-image')->firstOrFail();
        $this->assertSame(1600, $post->imageWidth());
        $this->assertSame(900, $post->imageHeight());
        $this->assertSame('Diagram of a queue', $post->imageAlt());
        $this->assertCount(2, $post->featured_image_meta['variants']);
        foreach ($post->featured_image_meta['variants'] as $path) {
            Storage::disk('public')->assertExists($path);
        }

        // Replacing the image removes the old file and its variants.
        $old = [$post->featured_image, ...array_values($post->featured_image_meta['variants'])];
        $this->actingAs($admin)->put(route('admin.posts.update', $post), [
            'title' => 'With image', 'slug' => 'with-image', 'content' => '<p>x</p>', 'is_published' => '1',
            'featured_image' => UploadedFile::fake()->image('new.png', 400, 225),
        ]);
        foreach ($old as $path) {
            Storage::disk('public')->assertMissing($path);
        }
        $this->assertSame([400], array_map('intval', array_keys($post->fresh()->featured_image_meta['variants'])));
    }

    public function test_optimize_images_command_backfills_existing_images(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD without WebP support.');
        }

        Storage::fake('public');
        Storage::disk('public')->put('posts/legacy.jpg', UploadedFile::fake()->image('legacy.jpg', 1600, 900)->getContent());
        $post = $this->makePost(['featured_image' => 'posts/legacy.jpg']);
        $updatedAt = $post->updated_at;

        $this->travel(1)->minute();
        $this->artisan('posts:optimize-images')->assertSuccessful();

        $post->refresh();
        $this->assertSame(1600, $post->imageWidth());
        Storage::disk('public')->assertExists('posts/legacy-800.webp');
        $this->assertEquals($updatedAt, $post->updated_at);
    }

    public function test_layout_settings_are_cached_and_refreshed_on_save(): void
    {
        $this->assertNull(SiteSetting::cached());

        SiteSetting::current()->update(['enable_gtm' => true, 'gtm_id' => 'GTM-TEST1']);
        $this->get(route('home'))->assertSee('GTM-TEST1');

        SiteSetting::current()->update(['gtm_id' => 'GTM-TEST2']);
        $this->assertSame('GTM-TEST2', SiteSetting::cached()->gtm_id);
    }

    // E. Admin tools ---------------------------------------------------------------------------

    public function test_admin_can_preview_scheduled_posts_without_counting_views(): void
    {
        $post = $this->makePost(['slug' => 'next-week', 'title' => 'Next week', 'published_at' => now()->addWeek()]);

        $this->get(route('blog.show', 'next-week'))->assertNotFound();
        $this->get(route('admin.posts.preview', $post))->assertRedirect(route('login'));

        $this->actingAs($this->admin())->get(route('admin.posts.preview', $post))
            ->assertOk()
            ->assertSee('Next week')
            ->assertSee('Scheduled for')
            ->assertSee('content="noindex, nofollow"', false);

        $this->assertSame(0, $post->fresh()->views_count);
    }

    public function test_post_form_has_seo_tools(): void
    {
        $post = $this->makePost();

        $this->actingAs($this->admin())->get(route('admin.posts.edit', $post))
            ->assertOk()
            ->assertSee('data-seo-counter="title"', false)
            ->assertSee('data-seo-preview="title"', false)
            ->assertSee('name="slug"', false)
            ->assertSee('name="image_alt"', false)
            ->assertSee('name="series"', false)
            ->assertSee(route('admin.posts.preview', $post), false);
    }
}
