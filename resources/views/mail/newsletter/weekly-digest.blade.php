<x-mail::message>
# {{ __('New on the blog this week') }}

{{ trans_choice(':count new article|:count new articles', $items->count()) }}

@foreach ($items as $item)
---

@if ($item['post']->category)
**{{ $item['post']->category }}** · {{ __(':minutes min read', ['minutes' => $item['post']->readingTime()]) }}
@endif

## [{{ $item['post']->title }}]({{ $item['url'] }})

{{ $item['post']->summary(220) }}

@endforeach
---

<x-mail::button :url="$blogUrl">
{{ __('Browse all articles') }}
</x-mail::button>

{{ __('Thanks for reading,') }}<br>
MD Tanvir Hossain

<x-mail::subcopy>
{{ __('You are receiving this because you subscribed to new articles on my blog.') }} [{{ __('Unsubscribe') }}]({{ $unsubscribeUrl }})
</x-mail::subcopy>
</x-mail::message>
