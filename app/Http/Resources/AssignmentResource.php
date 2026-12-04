<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssignmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'course_id' => $this->course_id,
            'created_by' => $this->created_by,
            'title' => $this->title,
            'instructions' => $this->instructions,
            'due_at' => $this->due_at?->toIso8601String(),
            'max_score' => $this->max_score,
            'allow_late' => $this->allow_late,
            'status' => $this->status,
            'course' => $this->whenLoaded('course', fn () => [
                'id' => $this->course->id,
                'code' => $this->course->code,
                'name' => $this->course->name,
            ]),
            'student_submission' => $this->when(
                $request->user()?->role === 'mahasiswa'
                    && $request->routeIs('api.v1.courses.assignments')
                    && $this->resource->relationLoaded('submissions'),
                function () {
                    $submission = $this->submissions->first();

                    return $submission ? [
                        'submitted_at' => $submission->submitted_at?->toIso8601String(),
                        'is_late' => $submission->is_late,
                        'is_graded' => $submission->relationLoaded('grade') && $submission->grade !== null,
                    ] : null;
                },
            ),
            'permissions' => $this->when($request->routeIs('api.v1.assignments.show', 'api.v1.courses.assignments'), fn () => [
                'view' => true,
                'update' => $request->user()?->can('update', $this->resource) ?? false,
                'delete' => $request->user()?->can('delete', $this->resource) ?? false,
                'can_update' => $request->user()?->can('update', $this->resource) ?? false,
                'can_delete' => $request->user()?->can('delete', $this->resource) ?? false,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
