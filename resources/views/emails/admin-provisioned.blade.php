# Welcome to Approvox, {{ $name }}!

Your administrator account has been successfully provisioned. You can now log in to the system using the credentials below:

**Email:** {{ $email }}  
**Temporary Password:** {{ $password }}

@component('mail::button', ['url' => config('app.frontend_url')])
Go to Login
@endcomponent

For security reasons, you will be required to change your password upon your first login.

Thanks,<br>
{{ config('app.name') }}
