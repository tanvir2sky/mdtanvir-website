@php
  $post = $post ?? null;
  $input = 'w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 py-3 focus:ring-2 focus:ring-primary-500 focus:outline-none';
  $seoBaseUrl = preg_replace('#^https?://#', '', rtrim(config('app.url'), '/'));
  $seriesOptions = \App\Models\Post::query()->whereNotNull('series')->distinct()->orderBy('series')->pluck('series');
@endphp

<div class="space-y-5" data-post-form>
  <div>
    <label for="title" class="block mb-2 text-sm font-medium">Title</label>
    <input id="title" name="title" type="text" required value="{{ old('title', $post?->title) }}" class="{{ $input }}" data-seo-source="title" />
    @error('title')
      <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
  </div>

  <div>
    <label for="slug" class="block mb-2 text-sm font-medium">URL slug</label>
    <div class="flex items-stretch overflow-hidden rounded-xl border border-gray-300 dark:border-gray-700 focus-within:ring-2 focus-within:ring-primary-500">
      <span class="flex items-center bg-gray-50 dark:bg-gray-800/60 px-3 font-mono text-sm text-gray-500">/blog/</span>
      <input id="slug" name="slug" type="text" maxlength="255" value="{{ old('slug', $post?->slug) }}"
        placeholder="{{ $post ? '' : 'generated from the title' }}" data-seo-source="slug"
        class="w-full bg-white dark:bg-gray-800 px-3 py-3 font-mono text-sm focus:outline-none" />
    </div>
    <p class="mt-1 text-xs text-gray-500">
      @if ($post)
        Changing the title never changes the URL. If you edit the slug, the old URL keeps working with a 301 redirect.
      @else
        Leave empty to create it from the title. Lowercase words separated by hyphens, ideally with the focus keyword.
      @endif
    </p>
    @error('slug')
      <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
  </div>

  <div class="grid sm:grid-cols-2 gap-5">
    <div>
      <label for="category" class="block mb-2 text-sm font-medium">Category</label>
      <input id="category" name="category" type="text" list="category-options" maxlength="60"
        value="{{ old('category', $post?->category) }}" placeholder="e.g. Laravel" class="{{ $input }}" />
      <datalist id="category-options">
        @foreach (array_keys(config('blog.categories')) as $categoryOption)
          <option value="{{ $categoryOption }}"></option>
        @endforeach
      </datalist>
      <p class="mt-1 text-xs text-gray-500">Pick a suggestion to get its colour and icon, or type a new one.</p>
      @error('category')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
      @enderror
    </div>
    <div>
      <label for="tags" class="block mb-2 text-sm font-medium">Tags</label>
      <input id="tags" name="tags" type="text"
        value="{{ old('tags', implode(', ', $post?->tags ?? [])) }}" placeholder="queues, redis, horizon" class="{{ $input }}" />
      <p class="mt-1 text-xs text-gray-500">Comma-separated. Shared tags decide which posts appear under "Keep reading".</p>
      @error('tags')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
      @enderror
    </div>
  </div>

  <div class="grid sm:grid-cols-[1fr_10rem] gap-5">
    <div>
      <label for="series" class="block mb-2 text-sm font-medium">Series <span class="text-xs font-normal text-gray-500">(optional)</span></label>
      <input id="series" name="series" type="text" list="series-options" maxlength="120"
        value="{{ old('series', $post?->series) }}" placeholder="e.g. Building a Shopify app with Laravel" class="{{ $input }}" />
      <datalist id="series-options">
        @foreach ($seriesOptions as $seriesOption)
          <option value="{{ $seriesOption }}"></option>
        @endforeach
      </datalist>
      <p class="mt-1 text-xs text-gray-500">Posts with the same series name get "Part X of Y" navigation.</p>
      @error('series')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
      @enderror
    </div>
    <div>
      <label for="series_order" class="block mb-2 text-sm font-medium">Part</label>
      <input id="series_order" name="series_order" type="number" min="1" max="999"
        value="{{ old('series_order', $post?->series_order) }}" class="{{ $input }}" />
      @error('series_order')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
      @enderror
    </div>
  </div>

  <div>
    <label for="excerpt" class="block mb-2 text-sm font-medium">Excerpt</label>
    <textarea id="excerpt" name="excerpt" rows="3" maxlength="320" class="{{ $input }}" data-seo-source="excerpt">{{ old('excerpt', $post?->excerpt) }}</textarea>
    <p class="mt-1 text-xs text-gray-500">Shown under the title and on cards. Used as the meta description when that is empty.</p>
    @error('excerpt')
      <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
  </div>

  <div>
    <label for="content" class="block mb-2 text-sm font-medium">Content</label>
    <textarea id="content" name="content" rows="14" required class="js-summernote {{ $input }}">{{ old('content', $post?->content) }}</textarea>
    <p class="mt-1 text-xs text-gray-500">Code blocks: <code>&lt;pre&gt;&lt;code class="language-php"&gt;…&lt;/code&gt;&lt;/pre&gt;</code> get syntax highlighting, a language label and a copy button (the language is detected when the class is missing).</p>
    @error('content')
      <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
  </div>

  {{-- SEO --}}
  <fieldset class="rounded-2xl border border-gray-200 dark:border-gray-800 p-5 space-y-5">
    <legend class="px-2 text-sm font-semibold">Search appearance</legend>

    <div>
      <div class="mb-2 flex items-baseline justify-between gap-3">
        <label for="meta_title" class="text-sm font-medium">Meta title</label>
        <span class="font-mono text-xs" data-seo-counter="title"></span>
      </div>
      <input id="meta_title" name="meta_title" type="text" maxlength="255" value="{{ old('meta_title', $post?->meta_title) }}"
        placeholder="Defaults to the title" class="{{ $input }}" data-seo-source="meta_title" />
      <p class="mt-1 text-xs text-gray-500">" | MD Tanvir Hossain" is added automatically when the whole title still fits in {{ \App\Models\Post::TITLE_LIMIT }} characters.</p>
      @error('meta_title')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
      @enderror
    </div>

    <div>
      <div class="mb-2 flex items-baseline justify-between gap-3">
        <label for="meta_description" class="text-sm font-medium">Meta description</label>
        <span class="font-mono text-xs" data-seo-counter="description"></span>
      </div>
      <textarea id="meta_description" name="meta_description" rows="3" maxlength="320"
        placeholder="Defaults to the excerpt" class="{{ $input }}" data-seo-source="meta_description">{{ old('meta_description', $post?->meta_description) }}</textarea>
      @error('meta_description')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
      @enderror
    </div>

    <div>
      <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-500">Google preview</p>
      <div class="max-w-[600px] rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-950 p-4 font-[arial,sans-serif]">
        <p class="truncate text-xs text-gray-600 dark:text-gray-400" data-seo-preview="url"></p>
        <p class="mt-1 truncate text-xl leading-snug text-[#1a0dab] dark:text-[#8ab4f8]" data-seo-preview="title"></p>
        <p class="mt-1 line-clamp-2 text-sm text-gray-700 dark:text-gray-300" data-seo-preview="description"></p>
      </div>
    </div>
  </fieldset>

  <div class="grid sm:grid-cols-2 gap-5">
    <div>
      <label for="featured_image" class="block mb-2 text-sm font-medium">Featured image</label>
      <input id="featured_image" name="featured_image" type="file" accept="image/*" class="{{ $input }}" />
      <p class="mt-1 text-xs text-gray-500">1600×900 (16:9). WebP versions at 800 and 1600 px are created automatically.</p>
      @error('featured_image')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
      @enderror

      @if ($post?->featured_image)
        <div class="mt-3">
          <p class="text-xs text-gray-500 mb-2">Current image @if ($post->imageWidth()) ({{ $post->imageWidth() }}×{{ $post->imageHeight() }}) @endif</p>
          <img src="{{ $post->imageUrl() }}" alt="{{ $post->imageAlt() }}" class="h-28 w-auto rounded-lg border border-gray-200 dark:border-gray-700" />
        </div>
      @endif
    </div>
    <div>
      <label for="image_alt" class="block mb-2 text-sm font-medium">Image alt text</label>
      <input id="image_alt" name="image_alt" type="text" maxlength="255" value="{{ old('image_alt', $post?->image_alt) }}"
        placeholder="Defaults to the title" class="{{ $input }}" />
      <p class="mt-1 text-xs text-gray-500">Describe what the image shows, for screen readers and image search.</p>
      @error('image_alt')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
      @enderror
    </div>
  </div>

  <div>
    <label for="published_at" class="block mb-2 text-sm font-medium">Publish date/time <span class="text-xs font-normal text-gray-500">(UTC)</span></label>
    <input id="published_at" name="published_at" type="datetime-local"
      value="{{ old('published_at', $post?->published_at?->format('Y-m-d\\TH:i')) }}" class="{{ $input }} sm:max-w-xs" />
    <p class="mt-1 text-xs text-gray-500">With "Published" ticked, a future date schedules the post: it stays hidden everywhere until then.</p>
    @error('published_at')
      <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
  </div>

  <div class="flex flex-wrap items-center gap-6">
    <label class="flex items-center gap-2">
      <input type="checkbox" name="is_published" value="1" {{ old('is_published', $post?->is_published) ? 'checked' : '' }} />
      <span>Published</span>
    </label>
    <label class="flex items-center gap-2">
      <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $post?->is_featured) ? 'checked' : '' }} />
      <span>Featured <span class="text-xs text-gray-500">(the latest featured post is shown large at the top of the blog)</span></span>
    </label>
    @if ($post?->newsletter_sent_at)
      <span class="flex items-center gap-2 text-sm text-gray-500">
        <i class="fas fa-paper-plane text-green-600"></i>
        Emailed to subscribers on {{ $post->newsletter_sent_at->format('M d, Y H:i') }}
      </span>
    @elseif ($post?->digest_sent_at)
      <span class="flex items-center gap-2 text-sm text-gray-500">
        <i class="fas fa-envelope-open-text text-green-600"></i>
        Included in the weekly digest of {{ $post->digest_sent_at->format('M d, Y') }}
      </span>
    @else
      <label class="flex items-center gap-2">
        <input type="checkbox" name="notify_subscribers" value="1" {{ old('notify_subscribers', $post?->notify_subscribers ?? false) ? 'checked' : '' }} />
        <span>Send its own email when published <span class="text-xs text-gray-500">(otherwise it goes into the weekly digest)</span></span>
      </label>
    @endif
  </div>

  <div class="flex items-center gap-3 pt-3">
    <button type="submit" class="px-5 py-3 rounded-xl bg-primary-600 hover:bg-primary-700 text-white font-semibold">
      {{ $submitLabel }}
    </button>
    @if ($post)
      <a href="{{ route('admin.posts.preview', $post) }}" target="_blank" rel="noopener" class="px-5 py-3 rounded-xl border border-gray-300 dark:border-gray-700 font-semibold">
        <i class="fas fa-eye mr-2"></i>Preview
      </a>
    @endif
    <a href="{{ route('admin.posts.index') }}" class="px-5 py-3 rounded-xl border border-gray-300 dark:border-gray-700 font-semibold">
      Cancel
    </a>
  </div>
</div>

@push('scripts')
  <script>
    // Live length counters and a Google result preview for the SEO fields.
    (() => {
      const form = document.querySelector('[data-post-form]');
      if (!form) return;

      const field = (name) => form.querySelector(`[data-seo-source="${name}"]`);
      const suffix = @json(\App\Models\Post::TITLE_SUFFIX);
      const titleLimit = {{ \App\Models\Post::TITLE_LIMIT }};
      const descriptionLimit = 155;
      const baseUrl = @json($seoBaseUrl);
      const slugify = (text) => text.toLowerCase().normalize('NFKD').replace(/\p{M}/gu, '')
        .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');

      const setCounter = (name, length, limit, min) => {
        const counter = form.querySelector(`[data-seo-counter="${name}"]`);
        const ok = length <= limit && length >= min;
        counter.textContent = `${length}/${limit}`;
        counter.className = `font-mono text-xs ${ok ? 'text-green-600' : 'text-amber-600'}`;
        counter.title = length > limit ? 'Google will cut this off' : (length < min ? 'Short: use the space to sell the click' : 'Good length');
      };

      const update = () => {
        const base = field('meta_title').value.trim() || field('title').value.trim();
        const full = (base + suffix).length <= titleLimit ? base + suffix : base;
        const description = field('meta_description').value.trim() || field('excerpt').value.trim();
        const slug = field('slug').value.trim() || slugify(field('title').value);

        setCounter('title', full.length, titleLimit, 30);
        setCounter('description', description.length, descriptionLimit, 110);

        form.querySelector('[data-seo-preview="url"]').textContent = `${baseUrl} › blog › ${slug}`;
        form.querySelector('[data-seo-preview="title"]').textContent = full || 'Title';
        form.querySelector('[data-seo-preview="description"]').textContent = description || 'Add a meta description or an excerpt.';
      };

      form.querySelectorAll('[data-seo-source]').forEach((input) => input.addEventListener('input', update));
      update();
    })();
  </script>
@endpush
