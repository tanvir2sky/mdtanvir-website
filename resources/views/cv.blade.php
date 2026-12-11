@extends('layouts.app')

@section('title', 'MD Tanvir Hossain – '.__('CV'))
@section('meta_description', __('CV of MD Tanvir Hossain, Senior Software Engineer: Laravel, PHP, Shopify and AI features in production.'))
@section('meta_url', lroute('cv'))
@section('robots', 'noindex, follow')

@php
  $headline = config('portfolio.headline') ? __(config('portfolio.headline')) : null;
  $otherLocale = app()->getLocale() === 'de' ? 'en' : 'de';
  // Always the public address, so a PDF made on any machine points to the live site.
  $publicCvUrl = config('portfolio.website')
    ? rtrim(config('portfolio.website'), '/').lroute('cv', [], null, false)
    : lroute('cv');
  $bareUrl = fn (?string $url) => $url ? preg_replace('#^https?://(www\.)?#', '', rtrim($url, '/')) : null;

  $contacts = array_values(array_filter([
    config('portfolio.location') ? ['fas fa-location-dot', config('portfolio.location'), null] : null,
    config('portfolio.email') ? ['fas fa-envelope', config('portfolio.email'), 'mailto:'.config('portfolio.email')] : null,
    config('portfolio.phone') ? ['fas fa-phone', config('portfolio.phone'), 'tel:'.preg_replace('/[^\d+]/', '', config('portfolio.phone'))] : null,
    config('portfolio.website') ? ['fas fa-globe', $bareUrl(config('portfolio.website')), config('portfolio.website')] : null,
    config('portfolio.linkedin') ? ['fab fa-linkedin', $bareUrl(config('portfolio.linkedin')), config('portfolio.linkedin')] : null,
    config('portfolio.github') ? ['fab fa-github', $bareUrl(config('portfolio.github')), config('portfolio.github')] : null,
  ]));

  $education = collect(config('portfolio.education', []))->filter(fn ($item) => filled($item['school'] ?? null));
  $degree = fn (array $item) => is_array($item['degree'] ?? null)
    ? ($item['degree'][app()->getLocale()] ?? $item['degree']['en'] ?? '')
    : ($item['degree'] ?? '');

  $sectionHeading = 'mb-4 flex items-center gap-3 text-xs font-bold uppercase tracking-[0.2em] text-primary-700 after:h-px after:flex-1 after:bg-gray-200 break-after-avoid';
  $chip = 'rounded-md border border-gray-200 px-2 py-0.5 text-[11px] font-medium text-gray-600';
@endphp

@section('content')
  <style>
    @page { size: A4; margin: 14mm; }
    @media print {
      html, body { background: #fff !important; }
      #scroll-top, #command-palette { display: none !important; }
      a { text-decoration: none !important; }
    }
  </style>

  <div class="min-h-screen bg-gray-100 px-4 py-6 text-gray-900 sm:px-6 sm:py-10 print:min-h-0 print:bg-white print:p-0">
    {{-- Toolbar (screen only) --}}
    <nav aria-label="{{ __('CV actions') }}" class="mx-auto mb-4 flex max-w-208 flex-wrap items-center justify-between gap-3 print:hidden">
      <a href="{{ lroute('home') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-gray-600 hover:text-primary-700">
        <i class="fas fa-arrow-left text-xs"></i>mdtanvir.com
      </a>
      <div class="flex flex-wrap items-center gap-2">
        <a href="{{ locale_switch_url($otherLocale) }}" hreflang="{{ $otherLocale }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-gray-600 hover:bg-white hover:text-primary-700">
          <i class="fas fa-language mr-1.5"></i>{{ $otherLocale === 'de' ? 'Deutsch' : 'English' }}
        </a>
        <button type="button" data-cv-copy="{{ lroute('cv') }}" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-700 hover:border-gray-400">
          <i class="fas fa-link mr-1.5 text-primary-600"></i><span data-cv-copy-label>{{ __('Copy link') }}</span>
        </button>
        @if ($cvUrl)
          <a href="{{ $cvUrl }}" download class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-700 hover:border-gray-400">
            <i class="fas fa-file-arrow-down mr-1.5 text-primary-600"></i>{{ __('Download PDF') }}
          </a>
        @endif
        <button type="button" data-cv-print class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-700">
          <i class="fas fa-print mr-1.5"></i>{{ __('Save as PDF') }}
        </button>
      </div>
    </nav>

    {{-- The paper --}}
    <main id="main-content" class="mx-auto max-w-208 rounded-2xl bg-white p-6 shadow-xl shadow-gray-300/40 ring-1 ring-gray-200 sm:p-10 print:max-w-none print:rounded-none print:p-0 print:shadow-none print:ring-0 print:text-[10.5pt]">
      {{-- Header --}}
      <header class="flex flex-col gap-5 border-b border-gray-200 pb-6 sm:flex-row sm:items-center print:flex-row print:items-center">
        <img src="{{ asset('img/profile-cv.jpg') }}" alt="MD Tanvir Hossain" width="96" height="96" class="h-24 w-24 shrink-0 rounded-2xl object-cover ring-1 ring-gray-200 print:h-20 print:w-20" />
        <div class="min-w-0">
          <h1 class="text-3xl font-black tracking-tight text-gray-900 sm:text-4xl print:text-[22pt]">{{ config('portfolio.name') }}</h1>
          @if ($headline)
            <p class="mt-1 text-lg font-semibold text-primary-700">{{ $headline }}</p>
          @endif
          <ul class="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-sm text-gray-600" aria-label="{{ __('Contact details') }}">
            @foreach ($contacts as [$icon, $label, $href])
              <li class="inline-flex items-center gap-1.5">
                <i class="{{ $icon }} w-3.5 text-center text-xs text-primary-600" aria-hidden="true"></i>
                @if ($href)
                  <a href="{{ $href }}" @if (str_starts_with($href, 'http')) target="_blank" rel="noopener" @endif class="hover:text-primary-700 hover:underline">{{ $label }}</a>
                @else
                  {{ $label }}
                @endif
              </li>
            @endforeach
          </ul>
        </div>
      </header>

      {{-- Summary --}}
      <section class="mt-6" aria-labelledby="cv-summary">
        <h2 id="cv-summary" class="{{ $sectionHeading }}">{{ __('Profile') }}</h2>
        <p class="leading-relaxed text-gray-700">
          {{ __('Software Engineer with 9+ years building scalable web apps with Laravel, PHP and Shopify, now shipping LLM-powered features in production.') }}
        </p>
      </section>

      {{-- Experience --}}
      @if ($experiences->isNotEmpty())
        <section class="mt-8" aria-labelledby="cv-experience">
          <h2 id="cv-experience" class="{{ $sectionHeading }}">{{ __('Experience') }}</h2>
          <div class="space-y-6">
            @foreach ($experiences as $job)
              <article class="break-inside-avoid">
                <header class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                  <h3 class="text-base font-bold text-gray-900">{{ $job->t('role') }}</h3>
                  <span class="font-mono text-xs text-gray-500">{{ $job->displayPeriod() }}</span>
                </header>
                <p class="text-sm font-semibold text-primary-700">
                  @if ($job->url)
                    <a href="{{ $job->url }}" target="_blank" rel="noopener" class="hover:underline">{{ $job->company }}</a>
                  @else
                    {{ $job->company }}
                  @endif
                </p>
                @if ($highlights = $job->t('highlights'))
                  <ul class="mt-2 list-disc space-y-1 pl-5 text-sm leading-relaxed text-gray-700 marker:text-gray-400">
                    @foreach ($highlights as $highlight)
                      <li>{{ $highlight }}</li>
                    @endforeach
                  </ul>
                @endif
                @if (! empty($job->tags))
                  <ul class="mt-2.5 flex flex-wrap gap-1.5" aria-label="{{ __('Technologies') }}">
                    @foreach ($job->tags as $tag)
                      <li class="{{ $chip }}">{{ $tag }}</li>
                    @endforeach
                  </ul>
                @endif
              </article>
            @endforeach
          </div>
        </section>
      @endif

      {{-- Skills --}}
      @if ($skillGroups->isNotEmpty())
        <section class="mt-8 break-inside-avoid" aria-labelledby="cv-skills">
          <h2 id="cv-skills" class="{{ $sectionHeading }}">{{ __('Skills') }}</h2>
          <dl class="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-[9rem_1fr] print:grid-cols-[9rem_1fr]">
            @foreach ($skillGroups as $group)
              <dt class="font-semibold text-gray-900">{{ $group->t('name') }}</dt>
              <dd class="text-gray-700 mb-1 sm:mb-0">{{ implode(', ', $group->t('items') ?? []) }}</dd>
            @endforeach
          </dl>
        </section>
      @endif

      {{-- Projects --}}
      @if ($projects->isNotEmpty())
        <section class="mt-8" aria-labelledby="cv-projects">
          <h2 id="cv-projects" class="{{ $sectionHeading }}">{{ __('Selected projects') }}</h2>
          <div class="space-y-4">
            @foreach ($projects as $project)
              <article class="break-inside-avoid">
                <h3 class="text-sm font-bold text-gray-900">
                  @if ($project->hasCaseStudy())
                    <a href="{{ lroute('projects.show', $project->slug) }}" class="hover:text-primary-700 hover:underline">{{ $project->t('title') }}</a>
                  @else
                    {{ $project->t('title') }}
                  @endif
                  @if ($category = $project->t('category'))
                    <span class="font-normal text-gray-500">· {{ $category }}</span>
                  @endif
                </h3>
                @if ($summary = $project->t('summary'))
                  <p class="mt-0.5 text-sm leading-relaxed text-gray-700">{{ $summary }}</p>
                @endif
                @if (! empty($project->tags))
                  <p class="mt-1 text-xs text-gray-500">{{ implode(' · ', $project->tags) }}</p>
                @endif
              </article>
            @endforeach
          </div>
        </section>
      @endif

      {{-- Education --}}
      @if ($education->isNotEmpty())
        <section class="mt-8 break-inside-avoid" aria-labelledby="cv-education">
          <h2 id="cv-education" class="{{ $sectionHeading }}">{{ __('Education') }}</h2>
          <div class="space-y-3">
            @foreach ($education as $item)
              <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                <div>
                  <p class="text-sm font-bold text-gray-900">{{ $degree($item) }}</p>
                  <p class="text-sm text-gray-700">{{ $item['school'] }}</p>
                </div>
                @if (! empty($item['period']))
                  <span class="font-mono text-xs text-gray-500">{{ $item['period'] }}</span>
                @endif
              </div>
            @endforeach
          </div>
        </section>
      @endif

      <footer class="mt-10 border-t border-gray-200 pt-4 text-xs text-gray-500">
        {{ __('Online version:') }}
        <a href="{{ $publicCvUrl }}" class="font-medium text-primary-700 hover:underline">{{ $bareUrl($publicCvUrl) }}</a>
      </footer>
    </main>
  </div>

  <script>
    document.querySelector('[data-cv-print]')?.addEventListener('click', () => window.print());

    document.querySelector('[data-cv-copy]')?.addEventListener('click', async (event) => {
      const button = event.currentTarget;
      const label = button.querySelector('[data-cv-copy-label]');
      const original = label.textContent;
      try {
        await navigator.clipboard.writeText(button.dataset.cvCopy);
      } catch {
        // Older browsers or http: fall back to a temporary text field.
        const field = Object.assign(document.createElement('textarea'), { value: button.dataset.cvCopy });
        document.body.append(field);
        field.select();
        document.execCommand('copy');
        field.remove();
      }
      label.textContent = @json(__('Copied'));
      setTimeout(() => (label.textContent = original), 2000);
    });
  </script>
@endsection
