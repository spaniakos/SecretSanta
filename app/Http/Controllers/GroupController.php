<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Draw;
use App\Services\MagicLinks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class GroupController
{
    private function group(int $id): object
    {
        $group = DB::table('groups')->find($id);
        abort_unless(is_object($group), 404);

        return $group;
    }

    private function owner(int $id, Request $request): object
    {
        $group = $this->group($id);
        abort_unless((int) $group->owner_id === (int) $request->user()->id, 403);

        return $group;
    }

    private function notify(User $user, MagicLinks $links, ?int $groupId = null, string $purpose = 'login'): bool
    {
        try {
            $links->send($user, $groupId, $purpose);

            return true;
        } catch (\Exception $e) {
            logger()->warning('Secret Santa notification failed');

            return false;
        }
    }

    public function index(Request $request)
    {
        $uid = $request->user()->id;
        $groups = DB::table('groups')->where(function ($q) use ($uid) {
            $q->where('owner_id', $uid)->orWhereIn('id', DB::table('group_members')->select('group_id')->where('user_id', $uid));
        })->orderByDesc('id')->get();

        $archivedGroups = $groups->whereNotNull('archived_at')->values();
        $groups = $groups->whereNull('archived_at')->values();

        return view('groups.index', compact('groups', 'archivedGroups'));
    }

    public function create()
    {
        return view('groups.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:150', 'description' => 'required|string|max:4000', 'budget' => 'nullable|numeric|min:0|max:99999999', 'exchange_date' => 'nullable|date', 'participate' => 'sometimes|boolean', 'organiser_name' => 'nullable|string|max:150']);
        $user = $request->user();
        $id = DB::transaction(function () use ($data, $user) {
            $id = DB::table('groups')->insertGetId(['owner_id' => $user->id, 'name' => $data['name'], 'description' => $data['description'], 'budget' => $data['budget'] ?? null, 'exchange_date' => $data['exchange_date'] ?? null, 'created_at' => now(), 'updated_at' => now()]);
            if ($data['participate'] ?? true) {
                DB::table('group_members')->insert(['group_id' => $id, 'user_id' => $user->id, 'name' => $data['organiser_name'] ?? $user->name ?? __('Organiser'), 'created_at' => now(), 'updated_at' => now()]);
            }

            return $id;
        });

        return redirect('/groups/'.$id);
    }

    public function show(Request $request, int $id)
    {
        $group = $this->group($id);
        $member = DB::table('group_members')->where('group_id', $id)->where('user_id', $request->user()->id)->first();
        $isOwner = (int) $group->owner_id === (int) $request->user()->id;
        abort_unless($isOwner || $member, 403);
        if ($member && $group->closed_at !== null) {
            DB::table('group_members')->where('id', $member->id)->whereNull('accessed_at')->update(['accessed_at' => now()]);
        }
        $members = DB::table('group_members')->where('group_id', $id)->select('id', 'user_id', 'name', 'invited_at')->get();
        $progress = $isOwner && $group->closed_at !== null ? DB::table('group_members')->leftJoin('assignments', function ($join) {
            $join->on('assignments.giver_id', '=', 'group_members.id')->on('assignments.group_id', '=', 'group_members.group_id');
        })->where('group_members.group_id', $id)->select('group_members.name', 'group_members.notified_at', 'group_members.accessed_at', 'assignments.revealed_at', 'assignments.confirmed_at')->get() : collect();
        $revealed = $member ? DB::table('assignments')->where('group_id', $id)->where('giver_id', $member->id)->whereNotNull('revealed_at')->first() : null;
        $recipient = $revealed ? DB::table('group_members')->where('group_id', $id)->where('id', $revealed->recipient_id)->value('name') : null;

        return response()->view('groups.show', compact('group', 'member', 'isOwner', 'members', 'recipient', 'progress', 'revealed'))->header('Cache-Control', 'private, no-store');
    }

    public function add(Request $request, int $id, MagicLinks $links)
    {
        $this->owner($id, $request);
        $data = $request->validate(['name' => 'required|string|max:150', 'email' => 'required|email|max:254']);

        return $this->append($id, [$data], $links);
    }

    public function bulk(Request $request, int $id, MagicLinks $links)
    {
        $this->owner($id, $request);
        $data = $request->validate(['participants' => 'required|string|max:20000']);
        $rows = [];
        foreach (preg_split('/\\r\\n|\\r|\\n/', trim($data['participants'])) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $parts = str_getcsv($line, ',', '"', '');
            if (count($parts) !== 2) {
                throw ValidationException::withMessages(['participants' => __('Enter one name and email per line, separated by a comma.')]);
            }
            $rows[] = ['name' => trim($parts[0]), 'email' => strtolower(trim($parts[1]))];
        }
        validator(['rows' => $rows], ['rows' => 'required|array|min:1|max:50', 'rows.*.name' => 'required|string|max:150', 'rows.*.email' => 'required|email|max:254|distinct'])->validate();

        return $this->append($id, $rows, $links);
    }

    private function append(int $id, array $rows, MagicLinks $links)
    {
        $users = DB::transaction(function () use ($id, $rows) {
            DB::table('groups')->where('id', $id)->update(['updated_at' => now()]);
            abort_if($this->group($id)->closed_at, 409);
            $users = [];
            foreach ($rows as $data) {
                $email = strtolower(trim($data['email']));
                $user = User::firstOrCreate(['email' => $email], ['name' => $data['name']]);
                if (DB::table('group_members')->where('group_id', $id)->where('user_id', $user->id)->exists()) {
                    throw ValidationException::withMessages(['email' => __('Participant already belongs to this group.')]);
                }
                DB::table('group_members')->insert(['group_id' => $id, 'user_id' => $user->id, 'name' => $data['name'], 'created_at' => now(), 'updated_at' => now()]);
                DB::table('group_bans')->where('group_id', $id)->where('user_id', $user->id)->delete();
                $users[] = $user;
            }

            return $users;
        }, 3);
        $failed = 0;
        foreach ($users as $user) {
            if ($this->notify($user, $links, $id, 'invitation')) {
                DB::table('group_members')->where('group_id', $id)->where('user_id', $user->id)->update(['invited_at' => now()]);
            } else {
                $failed++;
            }
        }

        return redirect('/groups/'.$id)->with('status', $failed ? __('Participant added. Email delivery failed; retry the invitation.') : __('Invitation sent.'));
    }

    public function resend(Request $request, int $id, int $member, MagicLinks $links)
    {
        $this->owner($id, $request);
        $row = DB::table('group_members')->where('group_id', $id)->where('id', $member)->first();
        abort_unless($row !== null, 404);
        $sent = $this->notify(User::findOrFail($row->user_id), $links, $id, 'invitation');
        if ($sent) {
            DB::table('group_members')->where('id', $member)->update(['invited_at' => now()]);
        }

        return redirect('/groups/'.$id)->with('status', $sent ? __('Invitation sent.') : __('Email delivery failed.'));
    }

    public function close(Request $request, int $id, Draw $draw, MagicLinks $links)
    {
        $this->owner($id, $request);
        $users = DB::transaction(function () use ($id, $draw) {
            // Conditional write serialises additions and closure on both databases.
            $changed = DB::table('groups')->where('id', $id)->whereNull('closed_at')->update(['closed_at' => now(), 'updated_at' => now()]);
            if (! $changed) {
                return [];
            }
            $members = DB::table('group_members')->where('group_id', $id)->get();
            if ($members->count() < 3) {
                throw ValidationException::withMessages(['members' => __('At least three participants are required.')]);
            }
            foreach ($draw->assign($members->pluck('id')->map(fn ($id) => (int) $id)->all()) as $giver => $recipient) {
                DB::table('assignments')->insert(['group_id' => $id, 'giver_id' => $giver, 'recipient_id' => $recipient, 'created_at' => now(), 'updated_at' => now()]);
            }

            return $members->pluck('user_id')->all();
        }, 3);
        $failed = 0;
        foreach (User::whereIn('id', $users)->get() as $user) {
            if ($this->notify($user, $links, $id, 'draw')) {
                DB::table('group_members')->where('group_id', $id)->where('user_id', $user->id)->update(['notified_at' => now()]);
            } else {
                $failed++;
            }
        }

        return redirect('/groups/'.$id)->with('status', $failed ? __('Group closed. Some notifications failed; resend invitations.') : __('Group closed.'));
    }

    public function reveal(Request $request, int $id)
    {
        $member = DB::table('group_members')->where('group_id', $id)->where('user_id', $request->user()->id)->first();
        abort_unless($member !== null, 403);
        $assignment = DB::table('assignments')->where('group_id', $id)->where('giver_id', $member->id);
        abort_unless((clone $assignment)->exists(), 409);
        $assignment->whereNull('revealed_at')->update(['revealed_at' => now()]);

        return redirect('/groups/'.$id);
    }

    public function acknowledge(Request $request, int $id)
    {
        $member = DB::table('group_members')->where('group_id', $id)->where('user_id', $request->user()->id)->first();
        abort_unless($member !== null, 403);
        $assignment = DB::table('assignments')->where('group_id', $id)->where('giver_id', $member->id)->whereNotNull('revealed_at');
        abort_unless((clone $assignment)->exists(), 409);
        $assignment->whereNull('confirmed_at')->update(['confirmed_at' => now()]);

        return redirect('/groups/'.$id)->with('status', __('Participation confirmed.'));
    }

    public function remind(Request $request, int $id, MagicLinks $links)
    {
        $group = $this->owner($id, $request);
        abort_unless($group->closed_at !== null, 409);
        $key = 'group-reminder:'.$id;
        abort_unless(Cache::add($key, true, 900), 429);
        $pending = DB::table('group_members')->join('assignments', function ($join) {
            $join->on('assignments.giver_id', '=', 'group_members.id')->on('assignments.group_id', '=', 'group_members.group_id');
        })->where('group_members.group_id', $id)->whereNull('assignments.confirmed_at')->pluck('group_members.user_id');
        $sent = 0;
        $failed = 0;
        foreach (User::whereIn('id', $pending)->get() as $user) {
            if ($this->notify($user, $links, $id, 'reminder')) {
                DB::table('group_members')->where('group_id', $id)->where('user_id', $user->id)->update(['notified_at' => now()]);
                $sent++;
            } else {
                $failed++;
            }
        }

        return redirect('/groups/'.$id)->with('status', __('Reminders sent: :sent. Failed: :failed.', ['sent' => $sent, 'failed' => $failed]));
    }

    public function verify(Request $request, int $id)
    {
        $group = $this->owner($id, $request);
        abort_unless($group->closed_at !== null, 409);
        $members = DB::table('group_members')->where('group_id', $id)->pluck('id')->map(fn ($value) => (int) $value)->sort()->values()->all();
        $assignments = DB::table('assignments')->where('group_id', $id)->get();
        $givers = $assignments->pluck('giver_id')->map(fn ($value) => (int) $value)->sort()->values()->all();
        $recipients = $assignments->pluck('recipient_id')->map(fn ($value) => (int) $value)->sort()->values()->all();
        $valid = count($members) >= 3 && $members === $givers && $members === $recipients;
        if ($valid) {
            $pairs = $assignments->pluck('recipient_id', 'giver_id')->all();
            $visited = [];
            $current = $members[0];
            for ($step = 0; $step < count($members); $step++) {
                if (isset($visited[$current])) {
                    $valid = false;
                    break;
                }
                $visited[$current] = true;
                $current = (int) $pairs[$current];
            }
            $valid = $valid && $current === $members[0] && count($visited) === count($members);
        }

        if (! $valid) {
            return redirect('/groups/'.$id)->withErrors(['integrity' => __('Draw verification failed. Assignments have not been changed.')]);
        }

        return redirect('/groups/'.$id)->with('status', __('Draw verified: all :count participants give and receive exactly once.', ['count' => count($members)]));
    }

    private function openLock(int $id): object
    {
        DB::table('groups')->where('id', $id)->update(['updated_at' => now()]);
        $group = $this->group($id);
        abort_if($group->closed_at !== null, 409);

        return $group;
    }

    public function sharing(Request $request, int $id)
    {
        $this->owner($id, $request);
        $data = $request->validate(['enabled' => 'required|boolean']);
        $token = $data['enabled'] ? bin2hex(random_bytes(32)) : null;
        DB::transaction(function () use ($id, $token) {
            $this->openLock($id);
            DB::table('groups')->where('id', $id)->update(['join_token_hash' => $token ? hash('sha256', $token) : null]);
        }, 3);

        return redirect('/groups/'.$id)->with('share_token', $token)->with('status', __('Sharing settings updated.'));
    }

    public function joinPage(Request $request, string $token)
    {
        $group = DB::table('groups')->where('join_token_hash', hash('sha256', $token))->first();
        abort_unless($group !== null, 404);
        if (! $request->user()) {
            $request->session()->put('url.intended', url('/join/'.$token));

            return redirect('/');
        }
        if ((int) $group->owner_id === (int) $request->user()->id || DB::table('group_members')->where('group_id', $group->id)->where('user_id', $request->user()->id)->exists()) {
            return redirect('/groups/'.$group->id);
        }
        abort_if($group->closed_at !== null, 409);
        abort_if(DB::table('group_bans')->where('group_id', $group->id)->where('user_id', $request->user()->id)->exists(), 403);

        return response()->view('groups.join', ['group' => $group, 'token' => $token])->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function join(Request $request, string $token)
    {
        $data = $request->validate(['name' => 'required|string|max:150']);
        $uid = $request->user()->id;
        $hash = hash('sha256', $token);
        $group = DB::table('groups')->where('join_token_hash', $hash)->first();
        abort_unless($group !== null, 404);
        DB::transaction(function () use ($group, $uid, $hash, $data) {
            $current = $this->openLock($group->id);
            abort_unless($current->join_token_hash === $hash, 404);
            abort_if(DB::table('group_bans')->where('group_id', $group->id)->where('user_id', $uid)->exists(), 403);
            if (! DB::table('group_members')->where('group_id', $group->id)->where('user_id', $uid)->exists()) {
                DB::table('group_members')->insert(['group_id' => $group->id, 'user_id' => $uid, 'name' => $data['name'], 'created_at' => now(), 'updated_at' => now()]);
            }
        }, 3);

        return redirect('/groups/'.$group->id);
    }

    public function edit(Request $request, int $id)
    {
        $this->owner($id, $request);
        $data = $request->validate(['name' => 'required|string|max:150', 'description' => 'required|string|max:4000', 'budget' => 'nullable|numeric|min:0|max:99999999', 'exchange_date' => 'nullable|date']);
        DB::transaction(function () use ($id, $data) {
            $this->openLock($id);
            DB::table('groups')->where('id', $id)->update($data);
        }, 3);

        return redirect('/groups/'.$id);
    }

    public function rename(Request $request, int $id, int $member)
    {
        $data = $request->validate(['name' => 'required|string|max:150']);
        DB::transaction(function () use ($request, $id, $member, $data) {
            $group = $this->openLock($id);
            $row = DB::table('group_members')->where('group_id', $id)->where('id', $member)->first();
            abort_unless($row !== null, 404);
            abort_unless((int) $group->owner_id === (int) $request->user()->id || (int) $row->user_id === (int) $request->user()->id, 403);
            DB::table('group_members')->where('id', $member)->update(['name' => $data['name']]);
        }, 3);

        return redirect('/groups/'.$id);
    }

    public function remove(Request $request, int $id, int $member)
    {
        $this->owner($id, $request);
        DB::transaction(function () use ($id, $member) {
            $group = $this->openLock($id);
            $row = DB::table('group_members')->where('group_id', $id)->where('id', $member)->first();
            abort_unless($row !== null, 404);
            if ((int) $row->user_id !== (int) $group->owner_id) {
                DB::table('group_bans')->insertOrIgnore(['group_id' => $id, 'user_id' => $row->user_id]);
            }
            DB::table('group_members')->where('id', $member)->delete();
        }, 3);

        return redirect('/groups/'.$id);
    }

    public function leave(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $this->openLock($id);
            abort_unless(DB::table('group_members')->where('group_id', $id)->where('user_id', $request->user()->id)->delete() === 1, 403);
        }, 3);

        return redirect('/groups');
    }

    public function participate(Request $request, int $id)
    {
        $this->owner($id, $request);
        $data = $request->validate(['name' => 'required|string|max:150']);
        DB::transaction(function () use ($request, $id, $data) {
            $this->openLock($id);
            DB::table('group_members')->insertOrIgnore(['group_id' => $id, 'user_id' => $request->user()->id, 'name' => $data['name'], 'created_at' => now(), 'updated_at' => now()]);
        }, 3);

        return redirect('/groups/'.$id);
    }

    public function delete(Request $request, int $id)
    {
        $this->owner($id, $request);
        $request->validate(['confirm' => 'accepted']);
        DB::transaction(function () use ($id) {
            $this->openLock($id);
            DB::table('group_bans')->where('group_id', $id)->delete();
            DB::table('group_members')->where('group_id', $id)->delete();
            DB::table('magic_links')->where('group_id', $id)->delete();
            DB::table('groups')->where('id', $id)->delete();
        }, 3);

        return redirect('/groups');
    }

    public function archive(Request $request, int $id)
    {
        $group = $this->owner($id, $request);
        abort_unless($group->closed_at !== null, 409);
        DB::table('groups')->where('id', $id)->whereNull('archived_at')->update(['archived_at' => now()]);

        return redirect('/groups');
    }
}
