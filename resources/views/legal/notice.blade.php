<aside class="panel cookie-notice" aria-labelledby="cookie-notice-heading">
<h2 id="cookie-notice-heading">{{ __('Essential cookies only') }}</h2>
<p>{{ __('We use only cookies necessary for sign-in, security and requested functionality. No optional cookies are installed.') }}</p>
<div class="cookie-notice-actions"><a href="{{ url('/cookies') }}">{{ __('Cookie Policy') }}</a>
<form method="post" action="{{ url('/cookies/acknowledge') }}">@csrf<button class="cookie-dismiss">{{ __('Understood') }}</button></form></div>
</aside>
