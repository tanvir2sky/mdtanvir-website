{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
  @php
    // Pages that exist in every language, listed once per language with hreflang alternates.
    $localized = [
      ['home', [], 'monthly', '1.0', null],
      ['blog.index', [], 'daily', '0.8', $posts->first()?->published_at],
      ['tools.index', [], 'monthly', '0.7', null],
      ['tools.shopify-check', [], 'monthly', '0.7', null],
      ['tools.hmac', [], 'monthly', '0.6', null],
      ['tools.cron', [], 'monthly', '0.6', null],
      ['guestbook.index', [], 'weekly', '0.4', null],
    ];
    foreach ($categories as $category => $updated) {
      $localized[] = ['blog.index', ['category' => $category], 'weekly', '0.7', $updated];
    }
    foreach ($projects as $project) {
      $localized[] = ['projects.show', $project->slug, 'monthly', '0.7', $project->updated_at];
    }
  @endphp

  @foreach ($localized as [$name, $params, $changefreq, $priority, $updated])
    @foreach (\App\Support\Locale::supported() as $locale)
      <url>
        <loc>{{ lroute($name, $params, $locale) }}</loc>
        @foreach (\App\Support\Locale::supported() as $alternate)
          <xhtml:link rel="alternate" hreflang="{{ $alternate }}" href="{{ lroute($name, $params, $alternate) }}" />
        @endforeach
        @if ($updated)
          <lastmod>{{ $updated->toAtomString() }}</lastmod>
        @endif
        <changefreq>{{ $changefreq }}</changefreq>
        <priority>{{ $priority }}</priority>
      </url>
    @endforeach
  @endforeach

  {{-- Articles are English-only. --}}
  @foreach ($posts as $post)
    <url>
      <loc>{{ route('blog.show', $post->slug) }}</loc>
      <lastmod>{{ $post->modifiedAt()?->toAtomString() }}</lastmod>
      <priority>0.6</priority>
      @if ($post->imageUrl())
        <image:image>
          <image:loc>{{ url($post->imageUrl()) }}</image:loc>
        </image:image>
      @endif
    </url>
  @endforeach
</urlset>
