<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Secret Santa</title></head>
<body style="margin:0;padding:0;background:#f5f2eb;font-family:Arial,sans-serif;color:#243b32">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f2eb"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #e4ded2;border-radius:16px">
<tr><td align="center" style="background:#216345;color:white;padding:28px 20px;border-radius:15px 15px 0 0">
<img src="{{ isset($message) ? $message->embed(public_path('images/mail-logo.png')) : asset('images/mail-logo.png') }}" width="72" height="72" alt="Secret Santa" style="display:block;margin:0 auto 12px">
<h1 style="font-size:28px;margin:0;color:white">Secret Santa</h1></td></tr>
<tr><td style="padding:32px 24px;text-align:center;font-size:16px;line-height:1.6">
@if($purpose === 'draw' || $purpose === 'reminder')
<h2 style="font-size:22px;margin-top:0">{{ __($purpose === 'draw' ? 'Your Secret Santa draw is ready' : 'Please confirm your Secret Santa participation') }}</h2>
<p>{{ __('Your recipient is ready. Sign in, reveal your recipient and confirm your participation.') }}</p>
<p style="margin:28px 0"><a style="display:inline-block;background:#216345;color:#ffffff;padding:14px 24px;text-decoration:none;border-radius:8px;font-weight:bold" href="{{ url('/login/'.$token) }}">{{ __('Reveal my recipient') }}</a></p>
@elseif($purpose === 'invitation')
<h2 style="font-size:22px;margin-top:0">{{ __('You are invited to Secret Santa') }}</h2>
<p>{{ __('Your organiser has added you to a Christmas gift exchange. Sign in to view your group.') }}</p>
<p style="margin:28px 0"><a style="display:inline-block;background:#216345;color:#ffffff;padding:14px 24px;text-decoration:none;border-radius:8px;font-weight:bold" href="{{ url('/login/'.$token) }}">{{ __('View my group') }}</a></p>
@else
<h2 style="font-size:22px;margin-top:0">{{ __('Your Secret Santa magic link') }}</h2>
<p>{{ __('Open your Christmas groups using this link:') }}</p>
<p style="margin:28px 0"><a style="display:inline-block;background:#216345;color:#ffffff;padding:14px 24px;text-decoration:none;border-radius:8px;font-weight:bold" href="{{ url('/login/'.$token) }}">{{ __('Sign in') }}</a></p>
@endif
<p style="font-size:14px;color:#52675c">{{ __($purpose === 'login' ? 'This link expires in 30 minutes.' : 'This link expires in 48 hours.') }}</p>
<p style="font-size:13px;color:#52675c">{{ __('If you did not request this email, you can ignore it.') }}</p>
</td></tr>
<tr><td align="center" style="border-top:1px solid #e4ded2;padding:20px;font-size:13px;color:#52675c">
{{ __('Powered by') }} <a href="https://makeasite.gr" target="_blank" rel="noopener noreferrer" style="color:#216345">makeasite.gr</a><br>
<a href="https://github.com/spaniakos/SecretSanta" target="_blank" rel="noopener noreferrer" style="color:#216345">{{ __('Fork on GitHub') }}</a>
<br><a href="{{ url('/terms') }}" target="_blank" rel="noopener noreferrer" style="color:#216345">{{ __('Terms and Conditions') }}</a> · <a href="{{ url('/privacy') }}" target="_blank" rel="noopener noreferrer" style="color:#216345">{{ __('Privacy Policy') }}</a> · <a href="{{ url('/cookies') }}" target="_blank" rel="noopener noreferrer" style="color:#216345">{{ __('Cookie Policy') }}</a>
</td></tr></table></td></tr></table>
</body></html>
