<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        return view('users.index', ['users' => User::orderBy('name')->paginate(30)]);
    }

    public function create()
    {
        return view('users.form', ['user' => new User]);
    }

    public function store(Request $r)
    {
        $d = $this->data($r);
        $d['password'] = Hash::make($d['password']);
        User::create($d);

        return redirect()->route('users.index')->with('success', 'User created.');
    }

    public function edit(User $user)
    {
        return view('users.form', compact('user'));
    }

    public function update(Request $r, User $user)
    {
        $d = $this->data($r, $user);
        if (empty($d['password'])) {
            unset($d['password']);
        } else {
            $d['password'] = Hash::make($d['password']);
        }

        DB::transaction(function () use ($user, $d) {
            $administrators = User::query()->where('role', 'admin')->where('is_active', true)->lockForUpdate()->get();
            $isLosingAdminAccess = $user->role === 'admin'
                && $user->is_active
                && ($d['role'] !== 'admin' || ! (bool) $d['is_active']);
            if ($isLosingAdminAccess && $administrators->count() <= 1) {
                throw ValidationException::withMessages([
                    'role' => 'The last active administrator cannot be demoted or deactivated.',
                ]);
            }

            $user->update($d);
        });

        return redirect()->route('users.index')->with('success', 'User updated.');
    }

    public function destroy(User $user)
    {
        abort_if($user->is(auth()->user()), 422, 'You cannot deactivate your own account.');
        DB::transaction(function () use ($user) {
            $administrators = User::query()->where('role', 'admin')->where('is_active', true)->lockForUpdate()->get();
            if ($user->role === 'admin' && $user->is_active && $administrators->count() <= 1) {
                throw ValidationException::withMessages([
                    'is_active' => 'The last active administrator cannot be deactivated.',
                ]);
            }
            $user->update(['is_active' => false]);
        });

        return back()->with('success', 'User deactivated.');
    }

    private function data(Request $r, ?User $user = null)
    {
        return $r->validate(['name' => 'required|string|max:120', 'email' => ['required', 'email', Rule::unique('users')->ignore($user?->id)], 'role' => ['required', Rule::in(array_keys(config('permissions')))], 'is_active' => 'required|boolean', 'password' => [$user ? 'nullable' : 'required', 'string', 'min:8']]);
    }
}
