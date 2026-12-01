<!doctype html>
<html lang="{{ str_replace('_','-',app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="referrer" content="no-referrer">
<title>@yield('title','Secret Santa') · Secret Santa</title>
<link rel="icon" type="image/svg+xml" href="{{ asset('images/gift.svg') }}">
<link rel="stylesheet" href="{{ asset('santa.css') }}">
</head>
<body>
<a class="skip" href="#main">{{ __('Skip to content') }}</a>
<header class="topbar"><a class="brand" href="{{ auth()->check() ? url('/groups') : url('/') }}"><img src="{{ asset('images/gift.svg') }}" width="36" height="36" alt=""> Secret Santa</a>
<nav aria-label="{{ __('Navigation') }}"><form method="post" action="{{ url('/locale/'.(app()->getLocale()==='el'?'en':'el')) }}">@csrf<button class="subtle" lang="{{ app()->getLocale()==='el'?'en':'el' }}">{{ app()->getLocale()==='el'?'EN':'ΕΛ' }}</button></form>@auth<a href="{{ url('/groups') }}">{{ __('My groups') }}</a><form method="post" action="{{ url('/logout') }}">@csrf<button class="subtle">{{ __('Sign out') }}</button></form>@endauth</nav></header>
<main id="main" class="shell">
@if(session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="notice error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')
</main>
<footer>{{ __('A little mystery. A lot of Christmas.') }}<p>{{ __('Powered by') }} <a href="https://makeasite.gr" target="_blank" rel="noopener noreferrer">makeasite.gr</a> · <a href="https://github.com/spaniakos/SecretSanta" target="_blank" rel="noopener noreferrer">{{ __('Fork on GitHub') }}</a></p><p>@include('legal.links')</p></footer>
@if(!session('cookie_notice_acknowledged'))
@include('legal.notice')
@endif
</body></html>
