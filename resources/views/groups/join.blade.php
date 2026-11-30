@extends('layouts.santa')
@section('title',__('Join group'))
@section('content')
<section class="panel narrow"><h1>{{ __('Join group') }}</h1><p>{{ $group->name }}</p>
<form class="stack" method="post" action="{{ url('/join/'.$token) }}">@csrf<label for="join_name">{{ __('Name') }}</label><input id="join_name" name="name" required maxlength="150" value="{{ auth()->user()->name }}"><button>{{ __('Join group') }}</button></form></section>
@endsection
