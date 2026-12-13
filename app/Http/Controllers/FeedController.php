<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Project;

class FeedController extends Controller
{
    public function rss()
    {
        $posts = Post::query()
            ->published()
            ->latest('published_at')
            ->take(30)
            ->get();

        return response()
            ->view('feed.rss', compact('posts'))
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    public function sitemap()
    {
        $posts = Post::query()
            ->published()
            ->latest('published_at')
            ->get(['slug', 'category', 'featured_image', 'published_at', 'content_updated_at']);

        // Category landing pages, with the date of their newest post.
        $categories = $posts
            ->whereNotNull('category')
            ->groupBy('category')
            ->map(fn ($group) => $group->max(fn (Post $post) => $post->modifiedAt()));

        $projects = Project::query()->withPublishedCaseStudy()->ordered()->get(['id', 'slug', 'updated_at']);

        return response()
            ->view('feed.sitemap', compact('posts', 'categories', 'projects'))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
