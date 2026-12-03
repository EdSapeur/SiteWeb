@extends('layouts.app')

@section('title', 'À propos — Les Éditions du Sapeur')

@section('content')
<div class="container" style="padding:80px 56px 96px; max-width:900px; display:flex; flex-direction:column; gap:28px;">
    <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange);">À propos de nous</div>
    <div class="serif" style="font-weight:900; font-size:42px; line-height:1.2;">Des histoires qui laissent une trace.</div>
    <div style="font-size:17px; line-height:1.85; color:var(--gray-700);">Les Éditions du Sapeur sont une maison d'édition indépendante, ancrée à Lure, en Haute-Saône — terre natale du Sapeur Camember. Notre catalogue rassemble des romans qui font voyager, portés par une exigence littéraire et une volonté farouche d'indépendance.</div>

    <div style="display:flex; flex-direction:column; gap:14px;">
        <div class="serif" style="font-weight:900; font-size:42px; line-height:1.2;">Qui sommes-nous ?</div>
        <div style="font-size:17px; line-height:1.85; color:var(--gray-700);">Les Éditions du Sapeur ont été créées par Emeric Salmon qui, après avoir écrit plusieurs romans et souhaitant les éditer sans trouver d'éditeur, a décidé de se lancer dans l'aventure. Pour le moment, le catalogue n'est composé que de romans écrits par Emeric Salmon, mais il a vocation, au fil du temps, à accueillir de nouveaux auteurs qui respecteront les 6 mots-clés définissant Les Éditions du Sapeur, que vous retrouvez ci-dessous.</div>
    </div>

    <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:40px; margin-top:24px; padding-top:40px; border-top:1px solid var(--line);" class="grid-2">
        <div class="serif" style="font-weight:700; font-size:18px;">Littérature &amp; imaginaire</div>
        <div class="serif" style="font-weight:700; font-size:18px;">Héritage &amp; territoire</div>
        <div class="serif" style="font-weight:700; font-size:18px;">Courage &amp; indépendance</div>
    </div>
</div>
@endsection
