<?php

namespace App\Models;

use App\Support\HtmlToc;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Post extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'category',
        'tags',
        'excerpt',
        'content',
        'meta_title',
        'meta_description',
        'featured_image',
        'image_alt',
        'featured_image_meta',
        'series',
        'series_order',
        'is_published',
        'is_featured',
        'notify_subscribers',
        'published_at',
        'content_updated_at',
    ];

    /** Cached result of contentWithToc(). */
    private ?array $renderedContent = null;

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'notify_subscribers' => 'boolean',
            'published_at' => 'datetime',
            'content_updated_at' => 'datetime',
            'newsletter_sent_at' => 'datetime',
            'digest_sent_at' => 'datetime',
            'featured_image_meta' => 'array',
            'series_order' => 'integer',
            'views_count' => 'integer',
        ];
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(PostReaction::class);
    }

    /** Old slugs that 301-redirect to this post. */
    public function redirects(): HasMany
    {
        return $this->hasMany(PostRedirect::class);
    }

    /** "live", "scheduled" or "draft". */
    public function status(): string
    {
        return match (true) {
            ! $this->is_published || $this->published_at === null => 'draft',
            $this->published_at->isFuture() => 'scheduled',
            default => 'live',
        };
    }

    public function isLive(): bool
    {
        return $this->status() === 'live';
    }

    /**
     * The content as readers see it, ignoring links and whitespace. Adding, removing or
     * retargeting a link keeps the same text, so it doesn't count as an update.
     */
    public static function readableContent(?string $html): string
    {
        $withoutLinks = preg_replace('/<\/?a\b[^>]*>/i', '', (string) $html);

        $collapsed = preg_replace('/\s+/u', ' ', $withoutLinks);

        return trim(preg_replace('/\s*(<[^>]+>)\s*/u', '$1', $collapsed));
    }

    /**
     * Turns links to blog posts that aren't live yet (scheduled, draft or missing) into plain text.
     * Links to scheduled posts can then be added ahead of time: each one starts working when its post goes live.
     */
    public static function withoutLinksToUnpublishedPosts(?string $html): string
    {
        $html = (string) $html;
        $host = preg_quote((string) parse_url((string) config('app.url'), PHP_URL_HOST), '#');
        $pattern = '#<a\b[^>]*\bhref=(["\'])(?:https?://(?:www\.)?'.$host.')?(?:/[a-z]{2})?/blog/([a-z0-9-]+)/?(?:[?\#][^"\']*)?\1[^>]*>(.*?)</a>#is';

        if (! preg_match_all($pattern, $html, $matches)) {
            return $html;
        }

        $slugs = array_unique($matches[2]);
        $live = static::query()->published()->whereIn('slug', $slugs)->pluck('slug')->all();
        $redirectedToLive = PostRedirect::query()
            ->whereIn('old_slug', array_diff($slugs, $live))
            ->whereHas('post', fn (Builder $query) => $query->published())
            ->pluck('old_slug')
            ->all();
        $linkable = array_flip([...$live, ...$redirectedToLive]);

        return preg_replace_callback(
            $pattern,
            fn (array $link) => isset($linkable[$link[2]]) ? $link[0] : $link[3],
            $html
        ) ?? $html;
    }

    /** When the content last changed in a way readers would notice, or null if never after publishing. */
    public function lastUpdatedAt(): ?Carbon
    {
        if (! $this->published_at || ! $this->content_updated_at) {
            return null;
        }

        return $this->content_updated_at->greaterThan($this->published_at) ? $this->content_updated_at : null;
    }

    /** Show "Updated" only for real revisions, not typo fixes on publishing day. */
    public function showUpdatedDate(): bool
    {
        $updated = $this->lastUpdatedAt();

        return $updated !== null && $updated->greaterThan($this->published_at->copy()->addDays(7));
    }

    /** dateModified for structured data and the sitemap. */
    public function modifiedAt(): ?Carbon
    {
        return $this->lastUpdatedAt() ?? $this->published_at;
    }

    public function scopeScheduled(Builder $query): void
    {
        $query->where('is_published', true)->where('published_at', '>', now());
    }

    public function scopeDraft(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->where('is_published', false)->orWhereNull('published_at'));
    }

    /** Reaction counts per type, e.g. ['like' => 3, 'fire' => 0, 'idea' => 1]. */
    public function reactionCounts(): array
    {
        $counts = $this->relationLoaded('reactions')
            ? $this->reactions->countBy('type')->all()
            : $this->reactions()->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type')->all();

        return collect(PostReaction::TYPES)->map(fn ($emoji, $type) => (int) ($counts[$type] ?? 0))->all();
    }

    /** Compact view count: 950, 1.2k, 3.4M. */
    public function formattedViews(): string
    {
        $views = (int) $this->views_count;

        return match (true) {
            $views >= 1_000_000 => rtrim(rtrim(number_format($views / 1_000_000, 1), '0'), '.').'M',
            $views >= 1_000 => rtrim(rtrim(number_format($views / 1_000, 1), '0'), '.').'k',
            default => (string) $views,
        };
    }

    public function scopePublished(Builder $query): void
    {
        $query
            ->where('is_published', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%'.$term.'%';

        $query->where(function (Builder $query) use ($like) {
            $query->where('title', 'like', $like)
                ->orWhere('excerpt', 'like', $like)
                ->orWhere('content', 'like', $like);
        });
    }

    public function readingTime(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags((string) $this->content)) / 200));
    }

    /** Colour and icon for this post's category, from config/blog.php. */
    public function categoryStyle(): array
    {
        return config("blog.categories.{$this->category}") ?? config('blog.default');
    }

    public function summary(int $limit = 160): string
    {
        return $this->excerpt ?: Str::limit(trim(strip_tags((string) $this->content)), $limit);
    }

    public function imageUrl(): ?string
    {
        return $this->featured_image ? Storage::url($this->featured_image) : null;
    }

    /** Brand suffix for <title>, dropped when it would push the title past what Google shows. */
    public const TITLE_SUFFIX = ' | MD Tanvir Hossain';

    public const TITLE_LIMIT = 60;

    /** The <title> of the article page. */
    public function documentTitle(): string
    {
        $base = $this->meta_title ?: $this->title;
        $full = $base.self::TITLE_SUFFIX;

        return mb_strlen($full) <= self::TITLE_LIMIT ? $full : $base;
    }

    public function imageAlt(): string
    {
        return $this->image_alt ?: $this->title;
    }

    public function imageWidth(): ?int
    {
        return $this->featured_image_meta['width'] ?? null;
    }

    public function imageHeight(): ?int
    {
        return $this->featured_image_meta['height'] ?? null;
    }

    /** "url 800w, url 1600w" from the WebP variants, or null when there are none. */
    public function imageSrcset(): ?string
    {
        $variants = $this->featured_image_meta['variants'] ?? [];

        if ($variants === []) {
            return null;
        }

        ksort($variants);

        return collect($variants)
            ->map(fn (string $path, int|string $width) => Storage::url($path)." {$width}w")
            ->implode(', ');
    }

    /** Other published parts of this post's series, in reading order (including this one). */
    public function seriesParts(): Collection
    {
        if (! $this->series) {
            return new Collection;
        }

        return static::query()
            ->published()
            ->where('series', $this->series)
            ->orderByRaw('series_order is null')
            ->orderBy('series_order')
            ->orderBy('published_at')
            ->get(['id', 'title', 'slug', 'series', 'series_order', 'published_at']);
    }

    /**
     * Content with ids added to every h2/h3, plus a table of contents built from them.
     *
     * @return array{html: string, toc: array<int, array{id: string, text: string, level: int}>}
     */
    public function contentWithToc(): array
    {
        return $this->renderedContent ??= HtmlToc::build(static::withoutLinksToUnpublishedPosts($this->content));
    }
}
