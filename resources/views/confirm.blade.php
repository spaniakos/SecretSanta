@extends('layouts.santa')
@section('title',__('Sign in'))
@section('content')
<section class="panel narrow">
<img class="gift" src="{{ asset('images/gift.svg') }}" alt="" width="112" height="112">
<h1>{{ __('Your magic link is ready.') }}</h1><p>{{ __('Confirm to securely open your Christmas groups.') }}</p>
<form method="post" action="{{ url('/login/'.$token) }}">@csrf<button>{{ __('Sign in') }}</button><p class="muted">{{ __('By signing in you agree to the Terms and Conditions. Read our Privacy Policy before continuing.') }} <a href="{{ url('/terms') }}">{{ __('Terms and Conditions') }}</a> · <a href="{{ url('/privacy') }}">{{ __('Privacy Policy') }}</a></p>
</form>
</section>
@endsection
