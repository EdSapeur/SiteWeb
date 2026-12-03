@props(['title'])
<div style="display:flex; flex-direction:column; gap:10px;">
    <div class="serif" style="font-weight:700; font-size:22px;">{{ $title }}</div>
    <div style="font-size:16px; line-height:1.85; color:var(--gray-700);">{{ $slot }}</div>
</div>
