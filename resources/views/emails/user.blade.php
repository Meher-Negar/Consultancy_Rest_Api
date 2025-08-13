@component('mail::message')
    # Message from {{ $senderName }}

    {{ $body }}

    Thanks,
    {{ config('app.name') }}
@endcomponent
