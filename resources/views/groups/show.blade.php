@extends('layouts.santa')
@section('title',$group->name)
@section('content')
<a class="back" href="{{ url('/groups') }}">{{ __('Back to groups') }}</a>
<section class="panel">
<span class="tag">{{ $group->archived_at ? __('Archived') : ($group->closed_at ? __('Draw complete') : __('Open for participants')) }}</span>
<h1>{{ $group->name }}</h1><p class="description">{{ $group->description }}</p>
<div class="meta"><span>{{ __('Participants') }}: {{ $members->count() }}</span>@if($group->budget !== null)<span>{{ __('Gift budget') }}: €{{ number_format($group->budget,2) }}</span>@endif @if($group->exchange_date)<span>{{ __('Exchange date') }}: {{ $group->exchange_date }}</span>@endif</div>
</section>
@if($isOwner)
<section class="panel"><h2>{{ __('Share group link') }}</h2><label for="access_link">{{ __('Existing participant access link') }}</label><input id="access_link" readonly value="{{ url('/groups/'.$group->id) }}">
@if(!$group->closed_at)
<p>{{ __('Self-registration is disabled by default. Generate a new link to enable it. Previously generated links are revoked.') }}</p>
@if(session('share_token'))<label for="join_link">{{ __('Group invitation link') }}</label><input id="join_link" readonly value="{{ url('/join/'.session('share_token')) }}"><p>{{ __('Copy this link now; it is shown only once.') }}</p>@endif
<form method="post" action="{{ url('/groups/'.$group->id.'/sharing') }}">@csrf<button name="enabled" value="1">{{ __('Generate invitation link') }}</button><button class="subtle" name="enabled" value="0">{{ __('Disable registration') }}</button></form>
@endif
</section>
@endif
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
@if(!$group->closed_at && ($isOwner || ($member && $member->id == $person->id)))
<form method="post" action="{{ url('/groups/'.$group->id.'/members/'.$person->id.'/name') }}">@csrf<label for="rename-{{ $person->id }}">{{ __('Edit display name') }}</label><input id="rename-{{ $person->id }}" name="name" value="{{ $person->name }}" required><button class="subtle">{{ __('Save changes') }}</button></form>
@endif
@if($isOwner && !$group->closed_at)<form method="post" action="{{ url('/groups/'.$group->id.'/members/'.$person->id.'/remove') }}">@csrf<button class="subtle">{{ __('Remove participant') }}</button></form>@endif
@if($isOwner)<form method="post" action="{{ url('/groups/'.$group->id.'/members/'.$person->id.'/resend') }}">@csrf<button class="subtle">{{ __('Resend invitation') }}</button></form>@endif</li>
@empty<li>{{ __('No participants yet') }}</li>@endforelse</ul></section>
@if(!$group->closed_at && $member)
<section class="panel"><form method="post" action="{{ url('/groups/'.$group->id.'/leave') }}">@csrf<button class="subtle">{{ __('Leave gift exchange') }}</button></form></section>
@endif
@if($isOwner && !$group->closed_at)
<section class="panel"><details><summary>{{ __('Edit group') }}</summary><form method="post" class="stack" action="{{ url('/groups/'.$group->id.'/edit') }}">@csrf
<label for="edit_name">{{ __('Group name') }}</label><input id="edit_name" name="name" required value="{{ $group->name }}">
<label for="edit_description">{{ __('Description') }}</label><textarea id="edit_description" name="description" required>{{ $group->description }}</textarea>
<label for="edit_budget">{{ __('Gift budget (EUR, optional)') }}</label><input id="edit_budget" type="number" step=".01" min="0" name="budget" value="{{ $group->budget }}">
<label for="edit_date">{{ __('Exchange date (optional)') }}</label><input id="edit_date" type="date" name="exchange_date" value="{{ $group->exchange_date }}"><button>{{ __('Save changes') }}</button></form></details>
@if(!$member)<form method="post" class="stack" action="{{ url('/groups/'.$group->id.'/participate') }}">@csrf<label for="owner_join_name">{{ __('Your display name (if participating)') }}</label><input id="owner_join_name" name="name" required><button>{{ __('Join gift exchange') }}</button></form>@endif
<details><summary>{{ __('Delete open group') }}</summary><form method="post" action="{{ url('/groups/'.$group->id.'/delete') }}">@csrf<label class="check"><input type="checkbox" name="confirm" value="1" required>{{ __('I confirm permanent deletion.') }}</label><button>{{ __('Delete open group') }}</button></form></details></section>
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
