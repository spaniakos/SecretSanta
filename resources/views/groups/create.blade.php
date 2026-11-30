@extends('layouts.santa')
@section('title',__('Create a group'))
@section('content')
<a class="back" href="{{ url('/groups') }}">{{ __('Back to groups') }}</a>
<section class="panel narrow">
<h1>{{ __('Create a Christmas group') }}</h1>
<p>{{ __('Gather your favourite people.') }}</p>
<form class="stack" method="post" action="{{ url('/groups') }}">@csrf
<label for="name">{{ __('Group name') }}</label><input id="name" name="name" maxlength="150" required value="{{ old('name') }}">
<label for="description">{{ __('Description') }}</label><textarea id="description" name="description" maxlength="4000" required rows="4">{{ old('description') }}</textarea>
<div class="fields"><div><label for="budget">{{ __('Gift budget (EUR, optional)') }}</label><input id="budget" name="budget" type="number" min="0" max="99999999" step=".01" value="{{ old('budget') }}"></div>
<div><label for="exchange_date">{{ __('Exchange date (optional)') }}</label><input id="exchange_date" name="exchange_date" type="date" value="{{ old('exchange_date') }}"></div></div>
<input type="hidden" name="participate" value="0"><label class="check"><input type="checkbox" name="participate" value="1" @checked(old('participate',1))> {{ __('Include me in the gift exchange') }}</label>
<label for="organiser_name">{{ __('Your display name (if participating)') }}</label><input id="organiser_name" name="organiser_name" maxlength="150" value="{{ old('organiser_name', auth()->user()->name) }}" autocomplete="name">
<button>{{ __('Create group') }}</button>
</form></section>
@endsection
