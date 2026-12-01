<aside class="panel" aria-labelledby="cookie-notice-heading" style="max-width:760px;margin:12px auto;padding:16px">
<h2 id="cookie-notice-heading">{{ __('Essential cookies only') }}</h2>
<p>{{ __('We use only cookies necessary for sign-in, security and requested functionality. No optional cookies are installed.') }}</p>
<p><a href="{{ url('/cookies') }}">{{ __('Cookie Policy') }}</a></p>
<form method="post" action="{{ url('/cookies/acknowledge') }}">@csrf<button class="subtle">{{ __('Understood') }}</button></form>
</aside>
