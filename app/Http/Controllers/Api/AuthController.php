<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ParentProfile;
use App\Models\Child;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Parent Registration
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => 'nullable|string|max:15',
            'password' => 'required|string|min:6|confirmed',
            'parent_pin' => 'required|string|size:4|regex:/^[0-9]+$/',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error.',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'username' => explode('@', $request->email)[0],
            'password' => Hash::make($request->password),
            'role' => 'parent',
        ]);

        $parentProfile = ParentProfile::create([
            'user_id' => $user->id,
            'phone' => $request->phone,
            'subscription_status' => 'free',
            'parent_pin' => $request->parent_pin,
        ]);

        // Generate Sanctum Token
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Parent registered successfully!',
            'data' => [
                'user' => $user,
                'parent_profile' => $parentProfile,
                'token' => $token,
                'active_child' => null
            ]
        ], 201);
    }

    /**
     * Parent Login
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error.',
                'errors' => $validator->errors()
            ], 422);
        }

        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password credentials.'
            ], 401);
        }

        $user = User::where('email', $request->email)->firstOrFail();
        $parentProfile = $user->parentProfile;

        // Auto-select first child if exists
        $activeChild = null;
        if ($parentProfile) {
            $activeChild = $parentProfile->children()->with('avatar')->first();
        }

        // Generate Sanctum Token
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Logged in successfully!',
            'data' => [
                'user' => $user,
                'parent_profile' => $parentProfile,
                'token' => $token,
                'active_child' => $activeChild
            ]
        ], 200);
    }

    /**
     * Parent Logout
     */
    public function logout(Request $request)
    {
        // Revoke current user's token
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.'
        ], 200);
    }

    /**
     * Simulated Forgot Password
     */
    public function forgotPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error.',
                'errors' => $validator->errors()
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'A password reset link has been simulated and sent to your email!'
        ], 200);
    }
}
