@extends('layouts.santa')
@section('title',__('Welcome'))
@section('content')
<section class="hero">
<img class="hero-art" src="{{ asset('images/winter.svg') }}" alt="" width="600" height="240">
<h1>Secret Santa</h1><p>{{ __('A little mystery. A lot of Christmas.') }}</p>
</section>
<section class="panel narrow">
<h2>{{ __('Let the magic begin.') }}</h2>
<p>{{ __("Enter your email and we'll send you a magic link.") }}</p>
<form method="post" action="{{ url('/login') }}" class="stack">@csrf
<label for="email">{{ __('Email') }}</label>
<input id="email" name="email" type="email" required autocomplete="email" value="{{ old('email') }}">
<p class="muted">{{ __('By requesting a link you agree to the Terms and Conditions. Read our Privacy Policy before continuing.') }} <a href="{{ url('/terms') }}">{{ __('Terms and Conditions') }}</a> · <a href="{{ url('/privacy') }}">{{ __('Privacy Policy') }}</a></p>
<button>{{ __('Send me a magic link') }}</button>
</form>
<p class="muted">{{ __('No passwords. Just Christmas magic.') }}</p>
</section>
@endsection
