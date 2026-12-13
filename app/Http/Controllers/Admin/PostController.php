<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\BlogController;
use App\Http\Controllers\Controller;
use App\Jobs\SendPostToSubscribers;
use App\Models\Post;
use App\Models\PostRedirect;
use App\Support\PostImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PostController extends Controller
{
    /** Status filters on the index page. */
    private const FILTERS = ['all', 'live', 'scheduled', 'draft'];

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $filter = in_array($request->query('status'), self::FILTERS, true) ? $request->query('status') : 'all';

        $posts = Post::query()
            ->withCount('reactions')
            ->when($filter === 'live', fn ($query) => $query->published()->latest('published_at'))
            // Next to go live first.
            ->when($filter === 'scheduled', fn ($query) => $query->scheduled()->oldest('published_at'))
            ->when($filter === 'draft', fn ($query) => $query->draft()->latest('updated_at'))
            // Drafts on top, then newest publish date first (scheduled posts above live ones).
            ->when($filter === 'all', fn ($query) => $query->orderByRaw('published_at is null desc')->latest('published_at'))
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'all' => Post::count(),
            'live' => Post::published()->count(),
            'scheduled' => Post::scheduled()->count(),
            'draft' => Post::draft()->count(),
        ];

        return view('admin.posts.index', compact('posts', 'filter', 'counts'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.posts.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $data['slug'] = $data['slug'] ?? $this->uniqueSlug($data['title']);
        $data['published_at'] = $data['is_published'] ? ($data['published_at'] ?? now()) : null;
        $data += $this->storeFeaturedImage($request);

        $post = DB::transaction(function () use ($data) {
            // A new post may take over a slug that used to redirect elsewhere.
            PostRedirect::query()->where('old_slug', $data['slug'])->delete();

            return Post::create($data);
        });

        $this->queueNewsletter($post);

        return redirect()->route('admin.posts.index')->with('status', 'Post created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Post $post)
    {
        return view('admin.posts.show', compact('post'));
    }

    /** The post rendered exactly like the public page, whatever its status. */
    public function preview(Post $post)
    {
        return app(BlogController::class)->article(request(), $post, preview: true);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Post $post)
    {
        return view('admin.posts.edit', compact('post'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Post $post)
    {
        $data = $this->validatedData($request, $post);
        // The URL only changes when the slug is edited on purpose, never because the title changed.
        $data['slug'] = $data['slug'] ?? $post->slug;
        $data['published_at'] = $data['is_published'] ? ($data['published_at'] ?? ($post->published_at ?? now())) : null;

        $newImage = $this->storeFeaturedImage($request);
        if ($newImage) {
            PostImage::delete($post->featured_image, $post->featured_image_meta);
            $data += $newImage;
        }

        $oldSlug = $post->slug;
        $post->fill($data);

        // Link-only edits (such as adding internal links) don't make a post "Updated".
        $textChanged = $post->isDirty('content')
            && Post::readableContent($post->getOriginal('content')) !== Post::readableContent($post->content);

        if ($post->isDirty('title') || $textChanged) {
            $post->content_updated_at = now();
        }

        DB::transaction(function () use ($post, $oldSlug) {
            if ($post->slug !== $oldSlug) {
                PostRedirect::query()->where('old_slug', $post->slug)->delete();
                PostRedirect::query()->updateOrCreate(['old_slug' => $oldSlug], ['post_id' => $post->id]);
            }

            $post->save();
        });

        $this->queueNewsletter($post->fresh());

        return redirect()->route('admin.posts.index')->with('status', 'Post updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Post $post)
    {
        PostImage::delete($post->featured_image, $post->featured_image_meta);

        $post->delete();

        return redirect()->route('admin.posts.index')->with('status', 'Post deleted.');
    }

    private function validatedData(Request $request, ?Post $post = null): array
    {
        $request->merge(['slug' => filled($request->input('slug')) ? Str::slug((string) $request->input('slug')) : null]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('posts', 'slug')->ignore($post?->id)],
            'category' => ['nullable', 'string', 'max:60'],
            'tags' => ['nullable', 'string', 'max:500'],
            'series' => ['nullable', 'string', 'max:120'],
            'series_order' => ['nullable', 'integer', 'min:1', 'max:999'],
            'excerpt' => ['nullable', 'string', 'max:320'],
            'content' => ['required', 'string'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'featured_image' => ['nullable', 'image', 'max:5120'],
            'image_alt' => ['nullable', 'string', 'max:255'],
            'is_published' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'notify_subscribers' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
        ], [
            'slug.unique' => 'Another post already uses this URL slug.',
        ]);

        unset($data['featured_image']);

        $tags = collect(explode(',', (string) ($data['tags'] ?? '')))
            ->map(fn ($tag) => trim($tag))
            ->filter()
            ->unique(fn ($tag) => mb_strtolower($tag))
            ->values()
            ->all();

        return [
            'category' => filled($data['category'] ?? null) ? trim($data['category']) : null,
            'tags' => $tags ?: null,
            'series' => filled($data['series'] ?? null) ? trim($data['series']) : null,
            'series_order' => filled($data['series'] ?? null) ? ($data['series_order'] ?? null) : null,
            'image_alt' => filled($data['image_alt'] ?? null) ? trim($data['image_alt']) : null,
            'is_published' => $request->boolean('is_published'),
            'is_featured' => $request->boolean('is_featured'),
            'notify_subscribers' => $request->boolean('notify_subscribers'),
        ] + $data;
    }

    /** A slug from the title that no post uses and no old URL redirects from. */
    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'post';
        $slug = $base;

        for ($i = 2; Post::query()->where('slug', $slug)->exists()
            || PostRedirect::query()->where('old_slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    /** @return array{featured_image?: string, featured_image_meta?: array} */
    private function storeFeaturedImage(Request $request): array
    {
        if (! $request->hasFile('featured_image')) {
            return [];
        }

        $path = $request->file('featured_image')->store('posts', 'public');

        return ['featured_image' => $path, 'featured_image_meta' => PostImage::process($path) ?: null];
    }

    /** Email subscribers about the post once it is published and due; later posts go out via the scheduler. */
    private function queueNewsletter(Post $post): void
    {
        if (SendPostToSubscribers::shouldSend($post)) {
            SendPostToSubscribers::dispatch($post);
        }
    }
}
