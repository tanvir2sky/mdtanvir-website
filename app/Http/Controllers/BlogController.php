<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostRedirect;
use App\Support\Locale;
use App\Support\Visitor;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $category = $request->query('category');
        $tag = $request->query('tag');
        $sort = $request->query('sort') === 'popular' ? 'popular' : 'latest';
        $filtering = $search !== '' || filled($category) || filled($tag);
        $page = max(1, $request->integer('page', 1));

        // The featured hero only shows on the unfiltered first page.
        $featured = ! $filtering && $sort === 'latest' && $page === 1
            ? Post::query()->published()->where('is_featured', true)->latest('published_at')->first()
            : null;

        $posts = Post::query()
            ->published()
            ->search($search)
            ->when($category, fn ($query) => $query->where('category', $category))
            ->when($tag, fn ($query) => $query->whereJsonContains('tags', $tag))
            ->when($featured, fn ($query) => $query->whereKeyNot($featured->id))
            ->withCount('reactions')
            ->when(
                $sort === 'popular',
                fn ($query) => $query->orderByDesc('views_count')->orderByDesc('reactions_count')->latest('published_at'),
                fn ($query) => $query->latest('published_at'),
            )
            ->paginate(config('blog.per_page', 9))
            ->withQueryString();

        $categories = Post::query()
            ->published()
            ->whereNotNull('category')
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->pluck('total', 'category');

        $seo = $this->indexSeo($category, $page, $categories->has($category ?? ''), $search === '' && blank($tag) && $sort === 'latest' && ($posts->isNotEmpty() || $featured));

        return view('blog.index', compact('posts', 'featured', 'categories', 'search', 'category', 'tag', 'filtering', 'sort', 'seo'));
    }

    public function show(Request $request, string $slug)
    {
        $post = Post::query()
            ->published()
            ->where('slug', $slug)
            ->first();

        if (! $post) {
            // Old URL of a post whose slug was changed: send readers and search engines to the new one.
            $redirect = PostRedirect::query()->with('post')->where('old_slug', $slug)->first();

            abort_unless($redirect?->post?->isLive(), 404);

            return redirect(lroute('blog.show', $redirect->post->slug), 301);
        }

        return $this->article($request, $post);
    }

    /** Renders an article page; also used by the admin preview, which can show drafts and scheduled posts. */
    public function article(Request $request, Post $post, bool $preview = false)
    {
        $visitor = Visitor::hash($request);

        if (! $preview) {
            $this->countView($request, $post, $visitor);
        }

        $live = $post->isLive();

        $previous = $live ? Post::query()
            ->published()
            ->where('published_at', '<', $post->published_at)
            ->latest('published_at')
            ->first(['id', 'title', 'slug']) : null;

        $next = $live ? Post::query()
            ->published()
            ->where('published_at', '>', $post->published_at)
            ->oldest('published_at')
            ->first(['id', 'title', 'slug']) : null;

        return view('blog.show', [
            'post' => $post,
            'preview' => $preview,
            'relatedPosts' => $this->relatedPosts($post),
            'seriesParts' => $post->seriesParts(),
            'previous' => $previous,
            'next' => $next,
            'reactionCounts' => $post->reactionCounts(),
            'myReactions' => ReactionController::mine($post, $visitor),
        ]);
    }

    /**
     * Up to three published posts, ranked by tags in common, then same category, then recency.
     */
    private function relatedPosts(Post $post, int $limit = 3): Collection
    {
        $tags = collect($post->tags ?? [])->map(fn ($tag) => mb_strtolower($tag));

        $ids = Post::query()
            ->published()
            ->whereKeyNot($post->id)
            ->get(['id', 'category', 'tags', 'published_at'])
            ->map(fn (Post $candidate) => [
                'id' => $candidate->id,
                'score' => 3 * $tags->intersect(collect($candidate->tags ?? [])->map(fn ($tag) => mb_strtolower($tag)))->count()
                    + ($post->category && $candidate->category === $post->category ? 2 : 0),
                'time' => $candidate->published_at->getTimestamp(),
            ])
            ->sort(fn ($a, $b) => [$b['score'], $b['time']] <=> [$a['score'], $a['time']])
            ->take($limit)
            ->pluck('id');

        return Post::query()->whereKey($ids)->get()->sortBy(fn (Post $related) => $ids->search($related->id))->values();
    }

    /**
     * Canonical URL, robots and hreflang for a blog listing page. Page 2+ and category pages are their own
     * canonical pages so search engines index them; search, tag and sorted views are noindex.
     *
     * @return array{title: string, description: string, canonical: string, robots: ?string, alternates: array<string, string>}
     */
    private function indexSeo(?string $category, int $page, bool $knownCategory, bool $indexable): array
    {
        $indexable = $indexable && (blank($category) || $knownCategory);
        $query = array_filter([
            'category' => $knownCategory ? $category : null,
            'page' => $page > 1 ? $page : null,
        ]);

        $title = $knownCategory ? __(':category articles', ['category' => $category]) : __('Blog');
        if ($page > 1) {
            $title .= ' · '.__('Page :page', ['page' => $page]);
        }

        $description = $knownCategory && ($text = config("blog.categories.{$category}.description"))
            ? __($text)
            : __('Practical writing on Laravel, PHP, Shopify, AI/LLM integration, architecture and performance by MD Tanvir Hossain.');

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => lroute('blog.index', $query),
            'robots' => $indexable ? null : 'noindex, follow',
            'alternates' => $indexable
                ? collect(Locale::supported())->mapWithKeys(fn ($locale) => [$locale => lroute('blog.index', $query, $locale)])->all()
                : [],
        ];
    }

    /** One view per visitor per post per day; bots and the logged-in admin aren't counted. */
    private function countView(Request $request, Post $post, string $visitor): void
    {
        if (Visitor::isBot($request) || $request->user()) {
            return;
        }

        if (Cache::add("post-view:{$post->id}:{$visitor}", true, now()->addDay())) {
            // Plain query so a view doesn't touch updated_at.
            DB::table('posts')->where('id', $post->id)->increment('views_count');
            $post->views_count++;
        }
    }
}
