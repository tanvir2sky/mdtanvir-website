@extends('admin.layouts.app')

@section('title', 'View Post | Admin')

@section('content')
  <div class="mb-6 flex items-center justify-between gap-3">
    <a href="{{ route('admin.posts.index') }}" class="text-sm font-semibold text-primary-600 dark:text-primary-400">
      <i class="fas fa-arrow-left mr-2"></i>Back to posts
    </a>
    <div class="flex items-center gap-2">
      <a href="{{ route('admin.posts.preview', $post) }}" target="_blank" rel="noopener" class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-700 font-semibold">Preview as visitor</a>
      <a href="{{ route('admin.posts.edit', $post) }}" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-semibold">Edit</a>
    </div>
  </div>

  <article class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-6 sm:p-8">
    <h1 class="text-3xl font-black mb-2">{{ $post->title }}</h1>
    <p class="text-sm text-gray-500 mb-6">
      Slug: {{ $post->slug }} |
      {{ ['live' => 'Live', 'scheduled' => 'Scheduled', 'draft' => 'Draft'][$post->status()] }}
      @if ($post->published_at)
        | {{ $post->published_at->format('M d, Y H:i') }}
      @endif
      @if ($post->category)
        | {{ $post->category }}
      @endif
      @if ($post->is_featured)
        | Featured
      @endif
    </p>

    @if ($post->excerpt)
      <p class="text-lg text-gray-700 dark:text-gray-300 mb-6">{{ $post->excerpt }}</p>
    @endif

    @if ($post->featured_image)
      <img src="{{ $post->imageUrl() }}" alt="{{ $post->imageAlt() }}" class="w-full max-h-[420px] object-cover rounded-xl border border-gray-200 dark:border-gray-700 mb-8" />
    @endif

    <div class="article-content">
      {!! $post->content !!}
    </div>
  </article>
@endsection
