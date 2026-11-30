@extends('layouts.santa')
@section('title',__('Sign in'))
@section('content')
<section class="panel narrow">
<img class="gift" src="{{ asset('images/gift.svg') }}" alt="" width="112" height="112">
<h1>{{ __('Your magic link is ready.') }}</h1><p>{{ __('Confirm to securely open your Christmas groups.') }}</p>
<form method="post" action="{{ url('/login/'.$token) }}">@csrf<button>{{ __('Sign in') }}</button></form>
</section>
@endsection
