{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:media="http://search.yahoo.com/mrss/">
  <channel>
    <title>MD Tanvir Hossain | Blog</title>
    <link>{{ route('blog.index') }}</link>
    <description>Insights on Laravel, PHP, Shopify, AI and modern web engineering by MD Tanvir Hossain.</description>
    <language>en</language>
    <atom:link href="{{ route('feed') }}" rel="self" type="application/rss+xml" />
    @if ($posts->isNotEmpty())
      <lastBuildDate>{{ $posts->first()->published_at->toRssString() }}</lastBuildDate>
    @endif
    @foreach ($posts as $post)
      @php
        // Feed readers need absolute URLs for images and links inside the article.
        $siteUrl = rtrim(config('app.url'), '/');
        $html = preg_replace('/\b(src|href)="\/(?!\/)/i', '$1="'.$siteUrl.'/', \App\Models\Post::withoutLinksToUnpublishedPosts($post->content));
        if ($post->imageUrl()) {
          $html = '<p><img src="'.e(url($post->imageUrl())).'" alt="'.e($post->imageAlt()).'" /></p>'.$html;
        }
      @endphp
      <item>
        <title>{{ $post->title }}</title>
        <link>{{ route('blog.show', $post->slug) }}</link>
        <guid isPermaLink="true">{{ route('blog.show', $post->slug) }}</guid>
        <pubDate>{{ $post->published_at->toRssString() }}</pubDate>
        <dc:creator>MD Tanvir Hossain</dc:creator>
        @if ($post->category)
          <category>{{ $post->category }}</category>
        @endif
        @foreach ($post->tags ?? [] as $feedTag)
          <category>{{ $feedTag }}</category>
        @endforeach
        <description>{{ $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->content), 300) }}</description>
        <content:encoded><![CDATA[{!! str_replace(']]>', ']]]]><![CDATA[>', $html) !!}]]></content:encoded>
        @if ($post->imageUrl())
          <media:content url="{{ url($post->imageUrl()) }}" medium="image" @if ($post->imageWidth()) width="{{ $post->imageWidth() }}" height="{{ $post->imageHeight() }}" @endif />
        @endif
      </item>
    @endforeach
  </channel>
</rss>
