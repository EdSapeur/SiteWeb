@component('mail::message')
# Nouveau message depuis le formulaire de contact

**De :** {{ $senderName }} ({{ $senderEmail }})

{{ $body }}

Vous pouvez répondre directement à cet e-mail — la réponse partira à {{ $senderEmail }}.
@endcomponent
