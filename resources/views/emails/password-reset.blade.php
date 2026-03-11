<x-mail::message>
# Password Reset Notification

Hello {{ $name }},

An administrator has reset your password for Approvox. 

Your new temporary password is: **{{ $password }}**

For security reasons, you will be required to change this password immediately upon your next login.

<x-mail::button :url="$loginUrl">
Login to Approvox
</x-mail::button>

If you did not request this change, please contact your administrator immediately.

Thanks,<br>
{{ config('app.name') }} Administrator
</x-mail::message>
