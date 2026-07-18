<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\Avatar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class ChildController extends Controller
{
    /**
     * List all children profiles of the authenticated parent
     */
    public function index()
    {
        $parentProfile = Auth::user()->parentProfile;
        
        if (!$parentProfile) {
            return response()->json([
                'success' => false,
                'message' => 'Parent profile not found.'
            ], 404);
        }

        $children = $parentProfile->children()->with('avatar')->get();

        return response()->json([
            'success' => true,
            'data' => $children
        ], 200);
    }

    /**
     * Get all cute avatars
     */
    public function getAvatars()
    {
        $avatars = Avatar::all();
        
        return response()->json([
            'success' => true,
            'data' => $avatars
        ], 200);
    }

    /**
     * Create a new child profile
     */
    public function store(Request $request)
    {
        $parentProfile = Auth::user()->parentProfile;
        if (!$parentProfile) {
            return response()->json([
                'success' => false,
                'message' => 'Parent profile not found.'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:50',
            'age' => 'required|integer|min:2|max:12',
            'avatar_id' => 'required|exists:avatars,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error.',
                'errors' => $validator->errors()
            ], 422);
        }

        $child = Child::create([
            'parent_id' => $parentProfile->id,
            'name' => $request->name,
            'age' => $request->age,
            'avatar_id' => $request->avatar_id,
            'streak' => 1,
            'xp' => 0,
            'stars' => 10, // Starting bonus stars
            'coins' => 10,
            'level' => 1,
            'current_outfit' => 'default'
        ]);

        $child->load('avatar');

        return response()->json([
            'success' => true,
            'message' => 'New child profile created successfully!',
            'data' => $child
        ], 210); // Using 201 Created format
    }

    /**
     * Update an existing child profile
     */
    public function update(Request $request, $id)
    {
        $parentProfile = Auth::user()->parentProfile;
        $child = Child::find($id);

        if (!$child) {
            return response()->json([
                'success' => false,
                'message' => 'Child profile not found.'
            ], 404);
        }

        if ($parentProfile && $child->parent_id !== $parentProfile->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized profile access.'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:50',
            'age' => 'required|integer|min:2|max:12',
            'avatar_id' => 'required|exists:avatars,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error.',
                'errors' => $validator->errors()
            ], 422);
        }

        $child->update([
            'name' => $request->name,
            'age' => $request->age,
            'avatar_id' => $request->avatar_id,
        ]);

        $child->load('avatar');

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully!',
            'data' => $child
        ], 200);
    }

    /**
     * Get reward items in shop for a child
     */
    public function shop(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'child_id' => 'required|exists:children,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'A valid child_id is required.',
                'errors' => $validator->errors()
            ], 422);
        }

        $childId = $request->input('child_id');
        $child = Child::find($childId);

        // Ensure rewards exist in the database
        $rewards = DB::table('rewards')->get();
        if ($rewards->isEmpty()) {
            DB::table('rewards')->insert([
                [
                    'title' => 'Royal Crown',
                    'description' => 'A shiny golden crown to wear on your head!',
                    'type' => 'outfit',
                    'identifier' => 'crown',
                    'coins_cost' => 100,
                    'created_at' => now(),
                    'updated_at' => now()
                ],
                [
                    'title' => 'Cool Sunglasses',
                    'description' => 'Super cool star-shaped sunglasses!',
                    'type' => 'outfit',
                    'identifier' => 'glasses',
                    'coins_cost' => 150,
                    'created_at' => now(),
                    'updated_at' => now()
                ],
                [
                    'title' => 'Superhero Outfit',
                    'description' => 'Become a super learner with a magical cape!',
                    'type' => 'outfit',
                    'identifier' => 'superhero',
                    'coins_cost' => 200,
                    'created_at' => now(),
                    'updated_at' => now()
                ]
            ]);
            $rewards = DB::table('rewards')->get();
        }

        // Get child's unlocked rewards
        $unlockedRewardIds = DB::table('child_reward')
            ->where('child_id', $childId)
            ->pluck('reward_id')
            ->toArray();

        // Get equipped reward identifier
        $equippedReward = DB::table('child_reward')
            ->where('child_id', $childId)
            ->where('is_active', true)
            ->first();
            
        $equippedIdentifier = $equippedReward ? DB::table('rewards')->where('id', $equippedReward->reward_id)->value('identifier') : 'default';

        return response()->json([
            'success' => true,
            'data' => [
                'rewards' => $rewards,
                'unlocked_reward_ids' => $unlockedRewardIds,
                'equipped_identifier' => $equippedIdentifier,
                'child_stars' => $child->stars
            ]
        ], 200);
    }

    /**
     * Buy a reward item using stars
     */
    public function buyReward(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'child_id' => 'required|exists:children,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'A valid child_id is required.',
                'errors' => $validator->errors()
            ], 422);
        }

        $childId = $request->input('child_id');
        $child = Child::find($childId);

        // Verify parent owns this child profile
        $parentProfile = Auth::user()->parentProfile;
        if ($parentProfile && $child->parent_id !== $parentProfile->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access.'
            ], 403);
        }

        $reward = DB::table('rewards')->where('id', $id)->first();
        if (!$reward) {
            return response()->json([
                'success' => false,
                'message' => 'Reward item not found.'
            ], 404);
        }

        // Check if already bought
        $alreadyBought = DB::table('child_reward')
            ->where('child_id', $childId)
            ->where('reward_id', $id)
            ->exists();

        if ($alreadyBought) {
            return response()->json([
                'success' => false,
                'message' => 'You already own this item!'
            ], 400);
        }

        // Check if child has enough stars
        if ($child->stars < $reward->coins_cost) {
            return response()->json([
                'success' => false,
                'message' => 'Not enough stars! Play more games to earn stars.'
            ], 400);
        }

        // Deduct stars and unlock item
        $child->decrement('stars', $reward->coins_cost);
        DB::table('child_reward')->insert([
            'child_id' => $childId,
            'reward_id' => $id,
            'is_active' => false,
            'unlocked_at' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Unlocked ' . $reward->title . '! Go ahead and equip it.',
            'data' => [
                'new_stars' => $child->stars,
                'unlocked_reward_id' => (int) $id
            ]
        ], 200);
    }

    /**
     * Equip or unequip a purchased reward item
     */
    public function equipReward(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'child_id' => 'required|exists:children,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'A valid child_id is required.',
                'errors' => $validator->errors()
            ], 422);
        }

        $childId = $request->input('child_id');
        $child = Child::find($childId);

        // Verify parent owns this child profile
        $parentProfile = Auth::user()->parentProfile;
        if ($parentProfile && $child->parent_id !== $parentProfile->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access.'
            ], 403);
        }

        // Verify child owns it
        $owned = DB::table('child_reward')
            ->where('child_id', $childId)
            ->where('reward_id', $id)
            ->first();

        if (!$owned) {
            if ($id == 0) {
                // Special ID 0 for unequipping (unequip all)
                DB::table('child_reward')
                    ->where('child_id', $childId)
                    ->update(['is_active' => false]);
                
                $child->update(['current_outfit' => 'default']);
                
                return response()->json([
                    'success' => true,
                    'message' => 'Outfit unequipped.',
                    'data' => [
                        'current_outfit' => 'default'
                    ]
                ], 200);
            }
            
            return response()->json([
                'success' => false,
                'message' => 'You need to buy this item first!'
            ], 400);
        }

        // Unequip all items
        DB::table('child_reward')
            ->where('child_id', $childId)
            ->update(['is_active' => false]);

        // Equip the selected one
        DB::table('child_reward')
            ->where('child_id', $childId)
            ->where('reward_id', $id)
            ->update(['is_active' => true]);

        // Get identifier to update child table
        $rewardIdentifier = DB::table('rewards')->where('id', $id)->value('identifier');
        $child->update(['current_outfit' => $rewardIdentifier]);

        return response()->json([
            'success' => true,
            'message' => 'Outfit equipped successfully!',
            'data' => [
                'current_outfit' => $rewardIdentifier
            ]
        ], 200);
    }
}
