@component('mail::message')
# Welcome to Our Platform

Hi {{ $user->name }},

Welcome to our platform! We are excited to have you on board.

@component('mail::button', ['url' => url('/')])
Get Started
@endcomponent

If you have any questions, feel free to reach out to us.

Thanks,<br>
{{ config('app.name') }}
@endcomponent
