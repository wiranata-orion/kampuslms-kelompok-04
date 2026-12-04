<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AssignmentResource;
use App\Http\Resources\CourseResource;
use App\Http\Resources\UserResource;
use App\Models\Assignment;
use App\Support\DashboardCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $learning = null;

        if ($user->role === 'mahasiswa') {
            $activeCourseIds = $user->courses()
                ->where('courses.status', 'active')
                ->select('courses.id');

            $courses = $user->courses()
                ->where('courses.status', 'active')
                ->with('lecturer')
                ->withCount(['materials', 'assignments'])
                ->orderBy('courses.name')
                ->limit(12)
                ->get();

            $publishedAssignments = Assignment::query()
                ->whereIn('course_id', $activeCourseIds)
                ->where('status', 'published');
            $activeAssignments = (clone $publishedAssignments)->count();
            $pendingAssignments = (clone $publishedAssignments)
                ->whereDoesntHave('submissions', fn ($query) => $query->where('user_id', $user->id))
                ->count();

            $dashboardAssignments = (clone $publishedAssignments)
                ->where(function ($query) use ($user) {
                    $query->where('due_at', '>=', now())
                        ->orWhereDoesntHave('submissions', fn ($submissions) => $submissions->where('user_id', $user->id));
                })
                ->with([
                    'course',
                    'submissions' => fn ($query) => $query->where('user_id', $user->id),
                ])
                ->orderByRaw('CASE WHEN due_at < ? THEN 1 ELSE 0 END', [now()])
                ->orderBy('due_at')
                ->limit(12)
                ->get()
                ->map(function (Assignment $assignment) use ($request) {
                    $submission = $assignment->submissions->first();

                    return [
                        ...(new AssignmentResource($assignment))->resolve($request),
                        'submission' => $submission ? [
                            'id' => $submission->id,
                            'submitted_at' => $submission->submitted_at?->toIso8601String(),
                        ] : null,
                    ];
                })
                ->values();

            $learning = [
                'courses' => $courses
                    ->map(fn ($course) => (new CourseResource($course))->resolve($request))
                    ->values(),
                'assignments' => $dashboardAssignments,
                'summary' => [
                    'active_courses' => $user->courses()->where('courses.status', 'active')->count(),
                    'active_assignments' => $activeAssignments,
                    'pending_assignments' => $pendingAssignments,
                    'submitted_assignments' => $activeAssignments - $pendingAssignments,
                ],
            ];
        }

        return response()->json([
            'data' => [
                // blok user selalu dibaca langsung (data pribadi, tidak di-cache)
                'user' => (new UserResource($user))->resolve($request),

                'stats' => DashboardCache::stats($user),
                'learning' => $learning,
            ],
        ]);
    }
}
