<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Child;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class ProgressController extends Controller
{
    /**
     * Update child stars & record activity
     */
    public function addStars(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'child_id' => 'required|exists:children,id',
            'stars' => 'required|integer|min:1',
            'activity_name' => 'required|string|max:100',
            'increase_level' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error.',
                'errors' => $validator->errors()
            ], 422);
        }

        $childId = $request->input('child_id');
        $child = Child::find($childId);

        // Ensure parent owns the profile
        $parentProfile = Auth::user()->parentProfile;
        if ($parentProfile && $child->parent_id !== $parentProfile->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access.'
            ], 403);
        }

        // Increment stars
        $child->increment('stars', $request->stars);

        $levelIncreased = false;
        if ($request->input('increase_level')) {
            $child->increment('level');
            $levelIncreased = true;
        }

        // Save log in activities table
        DB::table('activities')->insert([
            'child_id' => $child->id,
            'activity_type' => 'game',
            'activity_name' => $request->activity_name,
            'xp_earned' => $request->stars * 2,
            'stars_earned' => $request->stars,
            'details' => $levelIncreased ? 'Completed and reached level ' . $child->level : 'Completed tracking',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Progress updated and stars added!',
            'data' => [
                'new_stars' => $child->stars,
                'new_level' => $child->level,
                'xp_earned' => $request->stars * 2
            ]
        ], 200);
    }

    /**
     * Get quiz questions
     */
    public function getQuizQuestions()
    {
        $questions = [
            [
                'id' => 1,
                'question' => 'Which color is a ripe banana?',
                'options' => ['Red 🍎', 'Green 🍏', 'Yellow 🍌', 'Blue 💧'],
                'correct_index' => 2,
                'speech' => 'Which color is a ripe banana?'
            ],
            [
                'id' => 2,
                'question' => 'How many legs does a dog have?',
                'options' => ['2 Legs', '4 Legs', '6 Legs', '8 Legs'],
                'correct_index' => 1,
                'speech' => 'How many legs does a dog have?'
            ],
            [
                'id' => 3,
                'question' => 'Which shape is round like a wheel?',
                'options' => ['Triangle 🔺', 'Square ⬜', 'Star ⭐', 'Circle ⚪'],
                'correct_index' => 3,
                'speech' => 'Which shape is round like a wheel?'
            ],
            [
                'id' => 4,
                'question' => 'Which animal is the King of the Jungle?',
                'options' => ['Elephant 🐘', 'Lion 🦁', 'Giraffe 🦒', 'Monkey 🐒'],
                'correct_index' => 1,
                'speech' => 'Which animal is the King of the Jungle?'
            ],
            [
                'id' => 5,
                'question' => 'What fruit is red and starts with the letter A?',
                'options' => ['Mango 🥭', 'Banana 🍌', 'Apple 🍎', 'Orange 🍊'],
                'correct_index' => 2,
                'speech' => 'What fruit is red and starts with the letter A?'
            ]
        ];

        return response()->json([
            'success' => true,
            'data' => $questions
        ], 200);
    }
}
