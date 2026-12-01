<?php

namespace App\Http\Controllers\Api;

use App\Events\AssignmentPublished;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssignmentRequest;
use App\Http\Requests\StoreSubmissionRequest;
use App\Http\Requests\UpdateAssignmentRequest;
use App\Http\Resources\AssignmentResource;
use App\Http\Resources\SubmissionResource;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AssignmentController extends Controller
{
    public function show(Request $request, Assignment $assignment): AssignmentResource
    {
        $assignment->load('course');
        Gate::authorize('view', $assignment);

        return new AssignmentResource($assignment);
    }

    public function store(StoreAssignmentRequest $request)
    {
        $validated = $request->validated();

        $course = Course::findOrFail($validated['course_id']);
        Gate::authorize('create', [Assignment::class, $course]);

        $assignment = new Assignment;
        $assignment->course_id = $course->id;
        $assignment->created_by = $request->user()->id;
        $this->applyAssignmentInput($assignment, $validated);
        $assignment->save();

        if ($assignment->status === 'published') {
            AssignmentPublished::dispatch($assignment);
        }

        return (new AssignmentResource($assignment))->response()->setStatusCode(201);
    }

    public function update(UpdateAssignmentRequest $request, Assignment $assignment)
    {
        Gate::authorize('update', $assignment);
        $validated = $request->validated();

        $this->applyAssignmentInput($assignment, $validated);
        $assignment->save();

        return new AssignmentResource($assignment);
    }

    public function destroy(Request $request, Assignment $assignment)
    {
        $assignment->load('course');
        Gate::authorize('delete', $assignment);
        $assignment->delete();

        return response()->noContent();
    }

    public function submissions(Request $request, Assignment $assignment)
    {
        $assignment->load('course');
        Gate::authorize('viewAny', [Submission::class, $assignment]);

        $submissions = $assignment->submissions()
            ->with(['assignment.course', 'student', 'grade.grader'])
            ->latest('submitted_at')
            ->orderByDesc('id')
            ->paginate(20);

        return ApiResponse::collection($submissions, SubmissionResource::class, $request);
    }

    public function submit(StoreSubmissionRequest $request, Assignment $assignment)
    {
        $validated = $request->validated();
        $user = $request->user();

        $existing = Submission::where('assignment_id', $assignment->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing && $existing->grade()->exists()) {
            abort(403, 'Tugas sudah dinilai dan tidak dapat diubah lagi.');
        }

        // Siapkan data yang akan disimpan (selain file)
        $dataToUpdate = [
            'note' => $validated['note'] ?? null,
            'submitted_at' => now(),
            'is_late' => now()->greaterThan($assignment->due_at),
        ];

        // Cek apakah ada file baru yang diunggah
        if ($request->hasFile('file')) {
            $file = $request->file('file');

            // Simpan berkas baru terlebih dahulu. Berkas lama dibersihkan oleh
            // SubmissionObserver setelah update database berhasil di-commit.
            $newFilePath = $file->store("submissions/{$assignment->id}", 'local');
            if (! is_string($newFilePath) || $newFilePath === '') {
                abort(500, 'Berkas tugas gagal disimpan.');
            }

            $dataToUpdate['file_path'] = $newFilePath;
            $dataToUpdate['original_name'] = $file->getClientOriginalName();
            $dataToUpdate['file_size'] = $file->getSize();
        }

        $submission = Submission::updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'user_id' => $user->id,
            ],
            $dataToUpdate
        );

        $submission->load(['student', 'grade.grader']);

        return (new SubmissionResource($submission))
            ->response()
            ->setStatusCode($submission->wasRecentlyCreated ? 201 : 200);
    }

    private function applyAssignmentInput(Assignment $assignment, array $validated): void
    {
        foreach (['title', 'instructions', 'due_at', 'max_score', 'status'] as $field) {
            if (array_key_exists($field, $validated) && ! ($field === 'max_score' && $validated[$field] === null)) {
                $assignment->{$field} = $validated[$field];
            }
        }

        if (array_key_exists('allow_late', $validated)) {
            $assignment->allow_late = $validated['allow_late'];
        } elseif (! $assignment->exists) {
            $assignment->allow_late = true;
        }

        if (! isset($validated['max_score']) && ! $assignment->exists) {
            $assignment->max_score = 100;
        }
    }
}
