<x-mail::message>
# Welcome to Approvox

You have been invited to join Approvox. Please activate your account and set your password by clicking the button below.

<x-mail::button :url="$activationUrl">
Activate Account
</x-mail::button>

This link will expire in 48 hours.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
