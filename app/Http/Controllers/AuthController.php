<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(LoginRequest $request)
    {
        $user = User::where('email', $request->input('email'))->first();

        if (!$user || !Hash::check($request->input('password'), $user->password)) {
            return $this->Unauthorized('Invalid credentials!');
        }

        if (!$user->is_active) {
            return $this->Forbidden('This account is disabled!');
        }

        return $this->Success([
            'token' => $user->createToken('api')->plainTextToken,
            'user' => $this->profile($user),
        ], 'Logged in!');
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->Success([], 'Logged out!');
    }

    public function me(Request $request)
    {
        return $this->Success($this->profile($request->user()));
    }

    private function profile(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
            'student' => $user->student,
            'staff' => $user->staff,     
        ];
    }
}