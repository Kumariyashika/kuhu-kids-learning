<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    /**
     * List all active courses
     */
    public function index(Request $request)
    {
        $category = $request->input('category');
        
        $query = Course::where('is_active', true);
        
        if ($category) {
            $query->where('category', $category);
        }
        
        $courses = $query->orderBy('title', 'asc')->get();
        
        return response()->json([
            'success' => true,
            'data' => $courses
        ], 200);
    }

    /**
     * Get a specific course details with lessons
     */
    public function show($slug)
    {
        $course = Course::with(['lessons' => function ($query) {
            $query->orderBy('sorting_order', 'asc');
        }])->where('slug', $slug)->first();

        if (!$course) {
            return response()->json([
                'success' => false,
                'message' => 'Course content not found.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $course
        ], 200);
    }
}
