@extends('layouts.santa')
@section('title',$group->name)
@section('content')
<a class="back" href="{{ url('/groups') }}">{{ __('Back to groups') }}</a>
<section class="panel">
<span class="tag">{{ $group->archived_at ? __('Archived') : ($group->closed_at ? __('Draw complete') : __('Open for participants')) }}</span>
<h1>{{ $group->name }}</h1><p class="description">{{ $group->description }}</p>
<div class="meta"><span>{{ __('Participants') }}: {{ $members->count() }}</span>@if($group->budget !== null)<span>{{ __('Gift budget') }}: €{{ number_format($group->budget,2) }}</span>@endif @if($group->exchange_date)<span>{{ __('Exchange date') }}: {{ $group->exchange_date }}</span>@endif</div>
</section>
@if($isOwner && $group->closed_at)
<section class="panel"><h2>{{ __('Draw integrity') }}</h2><p>{{ __('Check that every participant gives and receives exactly once, without revealing any assignments.') }}</p><form method="post" action="{{ url('/groups/'.$group->id.'/verify') }}">@csrf<button class="subtle">{{ __('Verify draw') }}</button></form></section>
@endif
@if($isOwner && $group->closed_at)
<section class="panel"><h2>{{ __('Participation status') }}</h2>
<p>{{ $progress->whereNotNull('confirmed_at')->count() }} / {{ $progress->count() }} {{ __('Confirmed participants') }}</p>
<ul class="members">@foreach($progress as $person)<li><span>{{ $person->name }}</span><span>{{ $person->confirmed_at ? __('Confirmed') : ($person->revealed_at ? __('Recipient revealed') : ($person->accessed_at ? __('Group accessed') : ($person->notified_at ? __('Email sent') : __('Notification pending')))) }}</span></li>@endforeach</ul>
<form method="post" action="{{ url('/groups/'.$group->id.'/remind') }}">@csrf<button @disabled($progress->whereNull('confirmed_at')->isEmpty())>{{ __('Remind unconfirmed participants') }}</button></form>
</section>
@endif
@if($member)
<section class="panel reveal">
@if(!$group->closed_at)
<h2>{{ __('Waiting for the draw') }}</h2><p>{{ __('Your organiser will close the group when everyone has joined.') }}</p>
@elseif($recipient !== null)
<img class="gift opened" src="{{ asset('images/open-gift.svg') }}" alt="" width="180" height="180"><h2>{{ __('You are Secret Santa for...') }}</h2><p class="recipient">{{ $recipient }}</p><p>{{ __("Remember, it's a secret!") }}</p>
@if($revealed->confirmed_at)<p>{{ __('Participation confirmed.') }}</p>@else<form method="post" action="{{ url('/groups/'.$group->id.'/acknowledge') }}">@csrf<button>{{ __('I confirm my participation') }}</button></form>@endif
@else
<img class="gift" src="{{ asset('images/gift.svg') }}" alt="" width="180" height="180"><h2>{{ __('Your Christmas mission awaits!') }}</h2><form method="post" action="{{ url('/groups/'.$group->id.'/reveal') }}">@csrf<button>{{ __('Unwrap my recipient') }}</button></form>
@endif
</section>
@endif
<section class="panel"><h2>{{ __('Participants') }}</h2>
<ul class="members">@forelse($members as $person)<li><span>{{ $person->name }}</span>
@if($isOwner)<form method="post" action="{{ url('/groups/'.$group->id.'/members/'.$person->id.'/resend') }}">@csrf<button class="subtle">{{ __('Resend invitation') }}</button></form>@endif</li>
@empty<li>{{ __('No participants yet') }}</li>@endforelse</ul></section>
@if($isOwner && !$group->closed_at)
<section class="panel"><h2>{{ __('Add a participant') }}</h2><form class="stack" method="post" action="{{ url('/groups/'.$group->id.'/members') }}">@csrf
<label for="member_name">{{ __('Name') }}</label><input id="member_name" name="name" required maxlength="150" autocomplete="off">
<label for="member_email">{{ __('Email') }}</label><input id="member_email" name="email" type="email" required autocomplete="off">
<button>{{ __('Add and send invitation') }}</button>
</form></section>
<section class="panel"><details><summary>{{ __('Add multiple participants') }}</summary><form method="post" class="stack" action="{{ url('/groups/'.$group->id.'/bulk') }}">@csrf<label for="participants">{{ __('Enter one name and email per line, separated by a comma.') }}</label><textarea id="participants" name="participants" rows="5" required maxlength="20000" placeholder="Alex, alex@example.com">{{ old('participants') }}</textarea><button>{{ __('Add and send invitations') }}</button></form></details></section>
<section class="panel closing"><h2>{{ __('Close group and draw names') }}</h2><p>{{ __('This is permanent. No participants can be added and assignments cannot be changed after closing.') }}</p>
@if($members->count() < 3)<p>{{ __('At least three participants are required.') }}</p>@endif
<form method="post" action="{{ url('/groups/'.$group->id.'/close') }}">@csrf<label class="check"><input type="checkbox" required> {{ __('I confirm that the group is final.') }}</label><button @disabled($members->count()<3)>{{ __('Close and draw') }}</button></form>
</section>
@elseif($isOwner && !$group->archived_at)
<section class="panel"><form method="post" action="{{ url('/groups/'.$group->id.'/archive') }}">@csrf<button class="subtle">{{ __('Archive group') }}</button></form></section>
@endif
@endsection
