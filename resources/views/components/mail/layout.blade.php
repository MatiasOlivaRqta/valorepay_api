@props(['badge', 'title', 'buttonLabel', 'link', 'variant' => 'amber'])

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
</head>
<body style="margin: 0; padding: 40px 16px; background-color: #0F111A; color: #E2E8F0; font-family: Inter, Arial, sans-serif;">
    <div style="max-width: 600px; margin: 0 auto; background-color: #161926; border: 1px solid #1E293B; border-radius: 16px; overflow: hidden;">
        <div style="background-color: #0F111A; padding: 24px 32px; border-bottom: 1px solid #1E293B; color: #FFFFFF; font-size: 20px; font-weight: 800;">
            Valore<span style="color: #F5A623;">Pay</span>
        </div>
        <div style="padding: 36px 32px;">
            <span style="display: inline-block; padding: 6px 12px; border-radius: 999px; font-size: 11px; text-transform: uppercase; font-weight: 700; color: {{ $variant === 'green' ? '#34D399' : '#F5A623' }}; background-color: {{ $variant === 'green' ? 'rgba(16,185,129,0.1)' : 'rgba(245,166,35,0.1)' }}; border: 1px solid {{ $variant === 'green' ? 'rgba(16,185,129,0.2)' : 'rgba(245,166,35,0.2)' }};">{{ $badge }}</span>
            <h1 style="margin: 24px 0 16px; font-size: 22px; font-weight: 700; color: #FFFFFF;">{{ $title }}</h1>
            <p style="margin: 0 0 28px; font-size: 14px; line-height: 1.6; color: #94A3B8;">{{ $slot }}</p>
            <a href="{{ $link }}" style="display: block; background-color: {{ $variant === 'green' ? '#34D399' : '#F5A623' }}; color: #0F111A; font-weight: 800; padding: 14px 24px; border-radius: 12px; text-align: center; text-decoration: none;">{{ $buttonLabel }}</a>
            <p style="margin: 24px 0 0; font-size: 12px; color: #64748B; text-align: center;">{{ $footer }}</p>
        </div>
    </div>
</body>
</html>
