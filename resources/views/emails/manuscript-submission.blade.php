@component('mail::message')
# Nouvel envoi de manuscrit

**Référence :** {{ $manuscript->ref }}<br>
**De :** {{ $sender->name }} ({{ $sender->email }})<br>
**Titre :** {{ $manuscript->title }}<br>
**État :** {{ $manuscript->statusLabel() }}

@if ($manuscript->message)
{{ $manuscript->message }}
@endif

@if ($manuscript->file_path)
Le manuscrit est joint à cet e-mail au format PDF.
@else
Aucun fichier n'a été joint à cet envoi.
@endif

Vous pouvez répondre directement à cet e-mail — la réponse partira à {{ $sender->email }}.
@endcomponent
