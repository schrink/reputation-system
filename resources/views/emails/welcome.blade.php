<x-mail::message>
# Welcome to Our Platform

Hi {{ $user->name }},

Welcome to the Apex Fusion Network! We are thrilled to have you join our community of Apex Fusers.

Your registration has been successfully completed, and you are now a step closer to leveraging the full potential of the Apex Fusion Network.

## Next Steps:

### Delegate Additional Tokens:
If you are a stake pool operator, after setting up your stake pool, the option to request additional tokens (200,000, 1,000,000, or 2,000,000) for delegation will become visible when you log in [here]({{$url . '/dashboard'}}).

## Resources:

- **Documentation and FAQs**: Find detailed guides and answers to common questions [here]({{$url . '/documentation'}}).
- **Community Support**: Join our [Discord Server]({{$discord}}) to connect with other operators and get support. You can also follow our [Telegram Announcement Channel](https://t.me/apexfusion) for the latest updates.

## Need Assistance?
If you have any questions or need support, feel free to join our Discord community for real-time assistance.

Once again, welcome aboard! We are excited to see what you will achieve on the Apex Fusion Network.

<x-mail::button :url="$discord">
Join Discord Server
</x-mail::button>

If you have any questions, feel free to reach out to us.

Best regards,<br>
{{ config('app.name') }}
</x-mail::message>
