@extends('admin.layouts.app')

@section('title', 'Blog Posts | Admin')

@php
  $badges = [
    'live' => ['Live', 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300', 'fa-circle-check'],
    'scheduled' => ['Scheduled', 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300', 'fa-clock'],
    'draft' => ['Draft', 'bg-gray-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300', 'fa-pen'],
  ];
  $tabs = ['all' => 'All', 'live' => 'Live', 'scheduled' => 'Scheduled', 'draft' => 'Drafts'];
@endphp

@section('content')
  <div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
      <h1 class="text-3xl font-black">Blog Posts</h1>
      <p class="text-gray-600 dark:text-gray-400">Create, edit, schedule and publish SEO-friendly blog content.</p>
    </div>
    <a href="{{ route('admin.posts.create') }}" class="px-5 py-3 rounded-xl bg-primary-600 text-white font-semibold hover:bg-primary-700 transition">
      <i class="fas fa-plus mr-2"></i>New Post
    </a>
  </div>

  <nav aria-label="Filter posts by status" class="mb-4 flex flex-wrap gap-2">
    @foreach ($tabs as $value => $label)
      <a
        href="{{ route('admin.posts.index', $value === 'all' ? [] : ['status' => $value]) }}"
        @if ($filter === $value) aria-current="page" @endif
        @class([
          'inline-flex items-center gap-2 rounded-full border px-4 py-1.5 text-sm font-semibold transition',
          'border-gray-900 bg-gray-900 text-white dark:border-white dark:bg-white dark:text-gray-900' => $filter === $value,
          'border-gray-200 dark:border-gray-700 hover:border-gray-400' => $filter !== $value,
        ])
      >{{ $label }} <span class="font-mono text-xs opacity-60">{{ $counts[$value] }}</span></a>
    @endforeach
  </nav>

  <div class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 overflow-x-auto">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50 dark:bg-gray-800/50 text-left">
        <tr>
          <th class="px-5 py-3 font-semibold">Image</th>
          <th class="px-5 py-3 font-semibold">Title</th>
          <th class="px-5 py-3 font-semibold">Category</th>
          <th class="px-5 py-3 font-semibold">Status</th>
          <th class="px-5 py-3 font-semibold">Views</th>
          <th class="px-5 py-3 font-semibold">Reactions</th>
          <th class="px-5 py-3 font-semibold">Publish date (UTC)</th>
          <th class="px-5 py-3 font-semibold">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($posts as $post)
          @php [$badgeLabel, $badgeClass, $badgeIcon] = $badges[$post->status()]; @endphp
          <tr class="border-t border-gray-200 dark:border-gray-800">
            <td class="px-5 py-4">
              @if ($post->featured_image)
                <img src="{{ $post->imageUrl() }}" alt="{{ $post->imageAlt() }}" loading="lazy" class="h-14 w-24 object-cover rounded-lg border border-gray-200 dark:border-gray-700" />
              @else
                <span class="text-xs text-gray-500">No image</span>
              @endif
            </td>
            <td class="px-5 py-4">
              <p class="font-semibold">
                {{ $post->title }}
                @if ($post->is_featured)
                  <i class="fas fa-star ml-1 text-amber-500" title="Featured"></i>
                @endif
              </p>
              <p class="text-xs text-gray-500">/blog/{{ $post->slug }}</p>
              @if ($post->series)
                <p class="text-xs text-gray-500"><i class="fas fa-layer-group mr-1"></i>{{ $post->series }}@if ($post->series_order) · part {{ $post->series_order }}@endif</p>
              @endif
            </td>
            <td class="px-5 py-4 text-gray-600 dark:text-gray-400">{{ $post->category ?? '-' }}</td>
            <td class="px-5 py-4 whitespace-nowrap">
              <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold {{ $badgeClass }}">
                <i class="fas {{ $badgeIcon }}"></i>{{ $badgeLabel }}
              </span>
              @if ($post->newsletter_sent_at)
                <i class="fas fa-paper-plane ml-1 text-green-600" title="Emailed on its own {{ $post->newsletter_sent_at->format('M d, Y') }}"></i>
              @elseif ($post->digest_sent_at)
                <i class="fas fa-envelope-open-text ml-1 text-green-600" title="In the weekly digest of {{ $post->digest_sent_at->format('M d, Y') }}"></i>
              @endif
            </td>
            <td class="px-5 py-4 font-mono">{{ number_format($post->views_count) }}</td>
            <td class="px-5 py-4 font-mono">{{ $post->reactions_count }}</td>
            <td class="px-5 py-4 whitespace-nowrap">
              {{ $post->published_at?->format('D, M d, Y H:i') ?? '-' }}
              @if ($post->status() === 'scheduled')
                <span class="block text-xs text-gray-500">{{ $post->published_at->diffForHumans() }}</span>
              @endif
            </td>
            <td class="px-5 py-4">
              <div class="flex items-center gap-2">
                @if ($post->isLive())
                  <a href="{{ route('blog.show', $post->slug) }}" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700">View</a>
                @else
                  <a href="{{ route('admin.posts.preview', $post) }}" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700">Preview</a>
                @endif
                <a href="{{ route('admin.posts.edit', $post) }}" class="px-3 py-1.5 rounded-lg bg-primary-100 text-primary-700 dark:bg-primary-900 dark:text-primary-300">Edit</a>
                <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" onsubmit="return confirm('Delete this post?');">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="8" class="px-5 py-10 text-center text-gray-500">No posts found.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="mt-6">
    {{ $posts->links() }}
  </div>
@endsection
