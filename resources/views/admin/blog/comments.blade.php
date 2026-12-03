@extends('layouts.app')

@section('title', 'Commentaires du blog — Back-office')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <x-admin-header active="blog" />

    <a href="{{ route('admin.blog.index') }}" class="link" style="font-size:13px; color:var(--gray-600); font-weight:600; margin-bottom:24px; display:inline-block;">← Retour aux articles</a>

    <div style="display:flex; flex-direction:column; gap:20px; max-width:860px;">
        @forelse ($comments as $comment)
            <div style="border:1px solid #11111126; padding:24px; display:flex; flex-direction:column; gap:12px;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap;">
                    <a href="{{ route('blog.show', $comment->post) }}" target="_blank" class="link serif" style="font-weight:600; font-size:17px; color:var(--ink);">{{ $comment->post->title }}</a>
                    <span class="status-pill" style="background:{{ ['en_attente' => 'var(--orange)', 'publie' => 'var(--green)', 'masque' => 'var(--gray-400)'][$comment->status] }};">{{ $comment->statusLabel() }}</span>
                </div>
                <div style="font-size:15px; line-height:1.7; color:var(--gray-700);">{{ $comment->body }}</div>
                <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; padding-top:12px; border-top:1px solid var(--line-soft); flex-wrap:wrap;">
                    <div style="font-size:12px; color:var(--gray-600);">{{ $comment->user->name }} · {{ $comment->created_at->format('d/m/Y H:i') }}</div>
                    <div style="display:flex; gap:18px;">
                        @if ($comment->status !== 'publie')
                            <form method="POST" action="{{ route('admin.blog.comments.approve', $comment) }}">
                                @csrf
                                <button type="submit" class="link" style="font-size:12px; font-weight:600; color:var(--green); background:none; border:none; cursor:pointer; padding:0;">Valider</button>
                            </form>
                        @endif
                        @if ($comment->status !== 'masque')
                            <form method="POST" action="{{ route('admin.blog.comments.hide', $comment) }}">
                                @csrf
                                <button type="submit" class="link" style="font-size:12px; font-weight:600; color:var(--gray-600); background:none; border:none; cursor:pointer; padding:0;">Rendre invisible</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('admin.blog.comments.destroy', $comment) }}" onsubmit="return confirm('Supprimer définitivement ce commentaire ?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="link" style="font-size:12px; font-weight:600; color:var(--red); background:none; border:none; cursor:pointer; padding:0;">Supprimer</button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <p style="color:var(--gray-600);">Aucun commentaire pour le moment.</p>
        @endforelse
    </div>
</div>
@endsection
