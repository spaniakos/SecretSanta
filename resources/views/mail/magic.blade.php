<h1>Secret Santa</h1>
@if($purpose === 'draw' || $purpose === 'reminder')
<p>{{ __('Your recipient is ready. Sign in, reveal your recipient and confirm your participation.') }}</p>
<p><a style="display:inline-block;background:#216345;color:#fff;padding:12px 20px;text-decoration:none;border-radius:6px" href="{{ url('/login/'.$token) }}">{{ __('Reveal my recipient') }}</a></p>
@else
<p>{{ __('Open your Christmas groups using this link:') }}</p><p><a href="{{ url('/login/'.$token) }}">{{ __('Sign in') }}</a></p>
@endif
<p>{{ __('This link expires in 30 minutes.') }}</p>
