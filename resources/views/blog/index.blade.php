@extends('layouts.app')

@section('title', 'Blog — Les Éditions du Sapeur')

@section('content')
<div class="container" style="padding:80px 56px 96px;">
    <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange); margin-bottom:14px;">Actualités</div>
    <div class="serif" style="font-weight:900; font-size:42px; margin-bottom:40px;">Blog</div>

    <div style="display:grid; grid-template-columns:220px 1fr; gap:40px; align-items:start;" class="grid-2">
        <nav class="blog-tree">
            <a href="{{ route('blog.index') }}" class="blog-tree-root @if(! $year) active @endif">Tous les articles ({{ $totalCount }})</a>
            @foreach ($tree as $entry)
                <a href="{{ route('blog.index', ['annee' => $entry['year']]) }}" class="blog-tree-year @if($year === $entry['year'] && ! $month) active @endif">{{ $entry['year'] }} ({{ $entry['count'] }})</a>
                <div class="blog-tree-months">
                    @foreach ($entry['months'] as $m)
                        <a href="{{ route('blog.index', ['annee' => $entry['year'], 'mois' => $m['month']]) }}" class="@if($year === $entry['year'] && $month === $m['month']) active @endif">{{ $m['label'] }} ({{ $m['count'] }})</a>
                    @endforeach
                </div>
            @endforeach
        </nav>

        <div>
            <div style="display:flex; justify-content:flex-end; align-items:center; gap:10px; margin-bottom:28px; font-size:13px; color:var(--gray-600);">
                Articles par page :
                @foreach (\App\Http\Controllers\BlogController::PER_PAGE_OPTIONS as $n)
                    <a href="{{ request()->fullUrlWithQuery(['par_page' => $n, 'page' => 1]) }}" class="link" style="font-weight:{{ $perPage === $n ? '700' : '400' }}; color:{{ $perPage === $n ? 'var(--orange)' : 'var(--gray-600)' }};">{{ $n }}</a>
                @endforeach
            </div>

            @if ($posts->isEmpty())
                <p style="color:var(--gray-600);">
                    @if ($year)
                        Aucun article publié pour cette période.
                    @else
                        Aucun article publié pour le moment.
                    @endif
                </p>
            @else
                <div style="display:flex; flex-direction:column; gap:32px;">
                    @foreach ($posts as $post)
                        <a href="{{ route('blog.show', $post) }}" class="link" style="display:flex; gap:24px; border-bottom:1px solid var(--line); padding-bottom:32px; align-items:flex-start;">
                            @if ($post->image_path)
                                <div style="width:220px; flex:none;">
                                    <x-blog-thumb :path="$post->image_path" :label="$post->title" aspect="4 / 3" />
                                </div>
                            @endif
                            <div>
                                <div style="font-size:12px; color:var(--gray-500); margin-bottom:6px;">{{ $post->publish_at->translatedFormat('d F Y') }}</div>
                                <div class="serif" style="font-weight:700; font-size:22px; margin-bottom:8px; color:var(--ink);">{{ $post->title }}</div>
                                <div style="font-size:14px; color:var(--gray-700); line-height:1.6;">{{ $post->excerpt() }}</div>
                                <div style="font-size:12px; color:var(--gray-500); margin-top:10px;">❤️ {{ $post->likes_count }}</div>
                            </div>
                        </a>
                    @endforeach
                </div>

                @if ($posts->hasPages())
                    <div style="display:flex; gap:14px; margin-top:40px; justify-content:center; align-items:center;">
                        @if ($posts->onFirstPage())
                            <span class="btn btn-outline btn-small" style="opacity:0.4;">Précédent</span>
                        @else
                            <a href="{{ $posts->previousPageUrl() }}" class="btn btn-outline btn-small link">Précédent</a>
                        @endif
                        <span style="font-size:13px; color:var(--gray-600);">Page {{ $posts->currentPage() }} / {{ $posts->lastPage() }}</span>
                        @if ($posts->hasMorePages())
                            <a href="{{ $posts->nextPageUrl() }}" class="btn btn-outline btn-small link">Suivant</a>
                        @else
                            <span class="btn btn-outline btn-small" style="opacity:0.4;">Suivant</span>
                        @endif
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection
