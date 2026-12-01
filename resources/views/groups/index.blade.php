@extends('layouts.santa')
@section('title',__('My groups'))
@section('content')
<div class="pagehead"><div><h1>{{ __('My Christmas groups') }}</h1><p>{{ __('Good things come wrapped in mystery.') }}</p></div><a class="button" href="{{ url('/groups/create') }}">{{ __('Create a group') }}</a></div>
<div class="cards">
@forelse($groups as $group)
<a class="panel groupcard" href="{{ url('/groups/'.$group->id) }}">
<img src="{{ asset('images/gift.svg') }}" alt="" width="56" height="56">
<div><h2>{{ $group->name }}</h2><p>{{ Str::limit($group->description,160) }}</p>
<span class="tag">{{ $group->archived_at ? __('Archived') : ($group->closed_at ? __('Draw complete') : __('Open for participants')) }}</span></div>
</a>
@empty
<section class="panel"><h2>{{ __('No groups yet') }}</h2><p>{{ __('Create a group or wait for an invitation.') }}</p></section>
@endforelse
</div>
@if($archivedGroups->isNotEmpty())
<section class="panel"><h2>{{ __('Archived groups') }}</h2><ul class="members">
@foreach($archivedGroups as $group)<li><a href="{{ url('/groups/'.$group->id) }}">{{ $group->name }}</a><span class="tag">{{ __('Archived') }}</span></li>@endforeach
</ul></section>
@endif
@endsection
