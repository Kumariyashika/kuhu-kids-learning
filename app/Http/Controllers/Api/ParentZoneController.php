<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Child;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class ParentZoneController extends Controller
{
    /**
     * Verify parent PIN to enter dashboard
     */
    public function verifyPin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'pin' => 'required|string|size:4|regex:/^[0-9]+$/',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'PIN must be a 4-digit number.',
                'errors' => $validator->errors()
            ], 422);
        }

        $parentProfile = Auth::user()->parentProfile;
        
        if (!$parentProfile) {
            return response()->json([
                'success' => false,
                'message' => 'Parent profile not found.'
            ], 404);
        }

        if ($parentProfile->parent_pin === $request->pin) {
            return response()->json([
                'success' => true,
                'message' => 'PIN verified successfully!'
            ], 200);
        }

        return response()->json([
            'success' => false,
            'message' => 'Invalid PIN. Please try again.'
        ], 401);
    }

    /**
     * Update parent security PIN
     */
    public function updatePin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'old_pin' => 'required|string|size:4',
            'new_pin' => 'required|string|size:4|confirmed|regex:/^[0-9]+$/',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error.',
                'errors' => $validator->errors()
            ], 422);
        }

        $parentProfile = Auth::user()->parentProfile;
        
        if (!$parentProfile) {
            return response()->json([
                'success' => false,
                'message' => 'Parent profile not found.'
            ], 404);
        }

        if ($parentProfile->parent_pin === $request->old_pin) {
            $parentProfile->update(['parent_pin' => $request->new_pin]);
            return response()->json([
                'success' => true,
                'message' => 'Parent PIN updated successfully!'
            ], 200);
        }

        return response()->json([
            'success' => false,
            'message' => 'Incorrect old PIN.'
        ], 400);
    }

    /**
     * Seed stars to a child profile
     */
    public function seedCoins(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'child_id' => 'required|exists:children,id',
            'amount' => 'required|integer|min:10|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error.',
                'errors' => $validator->errors()
            ], 422);
        }

        $child = Child::findOrFail($request->child_id);
        $parentProfile = Auth::user()->parentProfile;
        
        if ($parentProfile && $child->parent_id !== $parentProfile->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access.'
            ], 403);
        }

        $child->increment('stars', $request->amount);

        // Insert into activities log
        DB::table('activities')->insert([
            'child_id' => $child->id,
            'activity_type' => 'reward',
            'activity_name' => 'Seeded ' . $request->amount . ' stars by Parent Admin',
            'xp_earned' => 0,
            'stars_earned' => $request->amount,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Successfully seeded ' . $request->amount . ' stars to ' . $child->name . '!',
            'data' => [
                'child_id' => $child->id,
                'new_stars' => $child->stars
            ]
        ], 200);
    }

    /**
     * Reset child progress completely
     */
    public function resetProgress(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'child_id' => 'required|exists:children,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error.',
                'errors' => $validator->errors()
            ], 422);
        }

        $child = Child::findOrFail($request->child_id);
        $parentProfile = Auth::user()->parentProfile;
        
        if ($parentProfile && $child->parent_id !== $parentProfile->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access.'
            ], 403);
        }

        // Reset child attributes
        $child->update([
            'stars' => 0,
            'xp' => 0,
            'streak' => 0,
            'coins' => 0,
            'level' => 1,
            'current_outfit' => 'default'
        ]);

        // Delete learning activities and outfit inventory
        DB::table('activities')->where('child_id', $child->id)->delete();
        DB::table('child_reward')->where('child_id', $child->id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Successfully reset all learning progress for ' . $child->name . '!',
            'data' => $child
        ], 200);
    }

    /**
     * Get recent activities feed of children
     */
    public function getActivitiesFeed()
    {
        $parentProfile = Auth::user()->parentProfile;
        
        if (!$parentProfile) {
            return response()->json([
                'success' => false,
                'message' => 'Parent profile not found.'
            ], 404);
        }

        $childrenIds = $parentProfile->children()->pluck('id')->toArray();
        
        $activities = DB::table('activities')
            ->join('children', 'activities.child_id', '=', 'children.id')
            ->select('activities.*', 'children.name as child_name')
            ->whereIn('activities.child_id', $childrenIds)
            ->orderBy('activities.created_at', 'desc')
            ->limit(15)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $activities
        ], 200);
    }
}
