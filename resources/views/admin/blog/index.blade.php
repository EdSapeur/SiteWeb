@extends('layouts.app')

@section('title', 'Blog — Back-office')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <x-admin-header active="blog" />

    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:28px;">
        <a href="{{ route('admin.blog.comments') }}" class="link" style="font-size:13px; color:var(--gray-600); font-weight:600;">Gérer les commentaires →</a>
        <a href="{{ route('admin.blog.create') }}" class="btn btn-primary btn-small link">+ Nouvel article</a>
    </div>

    <div style="display:grid; grid-template-columns:220px 1fr; gap:40px; align-items:start;" class="grid-2">
        <nav class="blog-tree">
            <a href="{{ route('admin.blog.index') }}" class="blog-tree-root @if(! $year) active @endif">Tous les articles ({{ $totalCount }})</a>
            @foreach ($tree as $entry)
                <a href="{{ route('admin.blog.index', ['annee' => $entry['year']]) }}" class="blog-tree-year @if($year === $entry['year'] && ! $month) active @endif">{{ $entry['year'] }} ({{ $entry['count'] }})</a>
                <div class="blog-tree-months">
                    @foreach ($entry['months'] as $m)
                        <a href="{{ route('admin.blog.index', ['annee' => $entry['year'], 'mois' => $m['month']]) }}" class="@if($year === $entry['year'] && $month === $m['month']) active @endif">{{ $m['label'] }} ({{ $m['count'] }})</a>
                    @endforeach
                </div>
            @endforeach
        </nav>

        <div style="display:flex; flex-direction:column;">
            <div style="display:flex; justify-content:flex-end; margin-bottom:16px;">
                <div style="display:flex; align-items:center; gap:10px; font-size:13px; color:var(--gray-600);">
                    Articles par page :
                    @foreach (\App\Http\Controllers\Admin\BlogPostAdminController::PER_PAGE_OPTIONS as $n)
                        <a href="{{ request()->fullUrlWithQuery(['par_page' => $n, 'page' => 1]) }}" class="link" style="font-weight:{{ $perPage === $n ? '700' : '400' }}; color:{{ $perPage === $n ? 'var(--orange)' : 'var(--gray-600)' }};">{{ $n }}</a>
                    @endforeach
                </div>
            </div>
            <div class="table-row-head" style="grid-template-columns:2fr 1.2fr 1fr 1fr 0.6fr;">
                <div>Titre</div><div>Mise en ligne</div><div>Nouveautés</div><div>Commentaires</div><div></div>
            </div>
            @forelse ($posts as $post)
                <div class="table-row" style="grid-template-columns:2fr 1.2fr 1fr 1fr 0.6fr;">
                    <div class="serif" style="font-weight:600; font-size:16px;">
                        <a href="{{ route('admin.blog.preview', $post) }}" target="_blank" class="link" style="color:var(--ink);">{{ $post->title }}</a>
                    </div>
                    <div style="font-size:13px; color:var(--gray-700);">
                        {{ $post->publish_at->format('d/m/Y H:i') }}
                        @unless ($post->isPublished())
                            <span class="status-pill" style="background:var(--gray-400);">À venir</span>
                        @endunless
                    </div>
                    <div style="font-size:13px; color:var(--gray-700);">
                        @if ($post->is_new_release)
                            <span class="status-pill" style="background:var(--orange);">En attente d'envoi</span>
                        @endif
                    </div>
                    <div style="font-size:13px; color:var(--gray-700);">
                        {{ $post->comments_count }}
                        @if ($post->pending_comments_count > 0)
                            <span style="color:var(--orange); font-weight:700;">({{ $post->pending_comments_count }} en attente)</span>
                        @endif
                    </div>
                    <a href="{{ route('admin.blog.edit', $post) }}" class="link" style="font-size:12px; color:var(--orange); font-weight:600;">Modifier</a>
                </div>
            @empty
                <p style="color:var(--gray-600); padding:20px 0;">
                    @if ($year)
                        Aucun article pour cette période.
                    @else
                        Aucun article pour le moment.
                    @endif
                </p>
            @endforelse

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
        </div>
    </div>
</div>
@endsection
