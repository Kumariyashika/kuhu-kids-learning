<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Load Child Home Dashboard & Module Categories
     */
    public function index(Request $request)
    {
        $childId = $request->input('child_id');
        $activeChild = null;

        // 1. Try retrieving the requested child
        if ($childId) {
            $activeChild = Child::with('avatar')->find($childId);
        }

        // 2. Fallback to parent's first child if parent is logged in
        if (!$activeChild && Auth::guard('sanctum')->check()) {
            $parentProfile = Auth::guard('sanctum')->user()->parentProfile;
            if ($parentProfile) {
                $activeChild = $parentProfile->children()->with('avatar')->first();
            }
        }

        // 3. Fallback: Find Pihu child from seeded data
        if (!$activeChild) {
            $activeChild = Child::with('avatar')->where('name', 'Pihu')->first();
        }

        if (!$activeChild) {
            return response()->json([
                'success' => false,
                'message' => 'No active child profile found.'
            ], 404);
        }

        // Fetch courses for the modules list
        $courses = Course::where('is_active', true)->get();

        // Standard categories/modules structure corresponding to HomeScreen layout
        $modules = [
            [
                'title' => 'Write Letters ✏️',
                'description' => 'Trace A-Z with your finger!',
                'type' => 'tracing',
                'bg_color' => '#8C52FF',
                'route_name' => 'TracingScreen'
            ],
            [
                'title' => 'A for Apple 🔊',
                'description' => 'Hear and say letters!',
                'type' => 'phonics',
                'bg_color' => '#FF914D',
                'route_name' => 'PhonicsScreen'
            ],
            [
                'title' => 'Pop Balloons! 🎈',
                'description' => 'Tap and pop letters!',
                'type' => 'balloon_pop',
                'bg_color' => '#7ED957',
                'route_name' => 'BalloonPopScreen'
            ],
            [
                'title' => 'Match Same Letters 🧩',
                'description' => 'Put matching letters together!',
                'type' => 'letter_match',
                'bg_color' => '#5271FF',
                'route_name' => 'LetterMatchScreen'
            ],
            [
                'title' => 'English Songs 🎶',
                'description' => 'Sing and dance along!',
                'type' => 'course',
                'slug' => 'english-rhymes',
                'bg_color' => '#FF66C4',
                'route_name' => 'RhymesScreen'
            ],
            [
                'title' => 'Hindi Songs 🎤',
                'description' => 'मजेदार बाल कविताएँ सुनो!',
                'type' => 'course',
                'slug' => 'hindi-rhymes',
                'bg_color' => '#00C2CB',
                'route_name' => 'RhymesScreen'
            ],
            [
                'title' => 'God Stories & Prayers 🙏',
                'description' => 'Hear sweet prayers and mantras',
                'type' => 'course',
                'slug' => 'devotional-learning',
                'bg_color' => '#5E17EB',
                'route_name' => 'DevotionalScreen'
            ],
            [
                'title' => 'Fun Stories & Festivals 🎡',
                'description' => 'Learn moral values and festivals',
                'type' => 'course',
                'slug' => 'cultural-stories',
                'bg_color' => '#FF5757',
                'route_name' => 'StoriesScreen'
            ],
            [
                'title' => 'Count 1-2-3! 🔢',
                'description' => 'Learn counting numbers!',
                'type' => 'numbers',
                'bg_color' => '#7ED957',
                'route_name' => 'NumbersScreen'
            ],
            [
                'title' => 'Play with Shapes 🔴',
                'description' => 'Find circles, squares and stars!',
                'type' => 'shapes',
                'bg_color' => '#FF914D',
                'route_name' => 'ShapesScreen'
            ],
            [
                'title' => 'Color Fun! 🎨',
                'description' => 'Tap and learn beautiful colors!',
                'type' => 'colors',
                'bg_color' => '#FF66C4',
                'route_name' => 'ColorsScreen'
            ],
            [
                'title' => 'Kids Quiz Game ❓',
                'description' => 'Answer questions & win stars!',
                'type' => 'quiz',
                'bg_color' => '#8C52FF',
                'route_name' => 'QuizScreen'
            ]
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'active_child' => $activeChild,
                'modules' => $modules,
                'courses' => $courses
            ]
        ], 200);
    }
}
