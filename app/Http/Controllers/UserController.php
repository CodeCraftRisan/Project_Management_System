<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserCrudResource;
use App\Models\User;
use App\Support\ListQuery;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $query = User::query();

        $users = ListQuery::paginate($query, users: true);

        return inertia("User/Index", [
            "users" => UserCrudResource::collection($users),
            'queryParams' => request()->query() ?: null,
            'success' => session('success'),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return inertia("User/Create");
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request)
    {
        $data = $request->validated();
        $user = new User();
        $user->role = $data['role'] ?? 'employee';
        unset($data['role']);
        $data['email_verified_at'] = now();
        $data['password'] = bcrypt($data['password']);
        $user->fill($data)->save();

        return to_route('user.index')
            ->with('success', 'User was created');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user)
    {
        return inertia('User/Edit', [
            'user' => new UserCrudResource($user),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, User $user)
    {
        $data = $request->validated();
        if (isset($data['role'])) {
            if ($user->is($request->user()) && $data['role'] !== $user->role) {
                return back()->withErrors(['role' => 'Ask another administrator to change your role.']);
            }
            $user->role = $data['role'];
            unset($data['role']);
        }
        $password = $data['password'] ?? null;
        if ($password) {
            $data['password'] = bcrypt($password);
        } else {
            unset($data['password']);
        }
        $user->update($data);

        return to_route('user.index')
            ->with('success', "User \"$user->name\" was updated");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        if ($user->is(request()->user()) || $user->role === 'admin' || $user->hasWorkHistory()) {
            return back()->withErrors(['account' => 'Cannot remove your account, an administrator or a user with work history.']);
        }
        $name = $user->name;
        $user->delete();
        return to_route('user.index')
            ->with('success', "User \"$name\" was deleted");
    }
}
