<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use App\Support\DashboardCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class DashboardCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['cache.default' => 'array']);
        Cache::flush();
    }

    /** @return array<string, int> */
    private function stats(User $user): array
    {
        Sanctum::actingAs($user);

        return $this->getJson('/api/v1/dashboard')->assertOk()->json('data.stats');
    }

    public function test_tamu_tidak_bisa_membuka_dashboard(): void
    {
        $this->getJson('/api/v1/dashboard')->assertUnauthorized();
    }

    public function test_stats_admin_di_cache_lalu_dibersihkan_saat_user_dibuat(): void
    {
        $admin = User::factory()->admin()->create();
        $before = $this->stats($admin)['total_users'];

        // Tanpa event: cache tidak tahu ada perubahan, jadi angka lama masih dipakai.
        User::withoutEvents(fn () => User::factory()->create());
        $this->assertSame($before, $this->stats($admin)['total_users']);

        // Dengan event: observer membersihkan cache.
        User::factory()->create();
        $this->assertSame($before + 2, $this->stats($admin)['total_users']);
    }

    public function test_stats_dosen_diperbarui_saat_course_dan_assignment_dibuat(): void
    {
        $dosen = User::factory()->dosen()->create();
        $this->assertSame(0, $this->stats($dosen)['total_courses']);

        $course = Course::factory()->create(['lecturer_id' => $dosen->id]);
        $this->assertSame(1, $this->stats($dosen)['total_courses']);
        $this->assertSame(0, $this->stats($dosen)['total_assignments']);

        Assignment::factory()->create(['course_id' => $course->id]);
        $this->assertSame(1, $this->stats($dosen)['total_assignments']);
    }

    public function test_batas_perubahan_tanpa_event_baru_terlihat_setelah_forget_manual(): void
    {
        $dosen = User::factory()->dosen()->create();
        $course = Course::factory()->create(['lecturer_id' => $dosen->id]);
        $this->assertSame(0, $this->stats($dosen)['total_assignments']);

        Assignment::withoutEvents(fn () => Assignment::factory()->create(['course_id' => $course->id]));
        $this->assertSame(0, $this->stats($dosen)['total_assignments']);

        DashboardCache::forgetLecturer($dosen->id);
        $this->assertSame(1, $this->stats($dosen)['total_assignments']);
    }

    public function test_stats_mahasiswa_diperbarui_saat_didaftarkan_dan_dikeluarkan_dari_course(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create();
        $course = Course::factory()->create(['status' => 'active']);

        $this->assertSame(0, $this->stats($student)['total_courses']);

        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/courses/{$course->id}/enrollments", ['user_id' => $student->id])
            ->assertCreated();
        $this->assertSame(1, $this->stats($student)['total_courses']);

        Sanctum::actingAs($admin);
        $this->deleteJson("/api/v1/courses/{$course->id}/enrollments/{$student->id}")->assertOk();
        $this->assertSame(0, $this->stats($student)['total_courses']);
    }

    public function test_stats_mahasiswa_diperbarui_saat_submission_dibuat_dan_dihapus(): void
    {
        $student = User::factory()->create();
        $this->assertSame(0, $this->stats($student)['total_submissions']);

        $submission = Submission::factory()->create(['user_id' => $student->id]);
        $this->assertSame(1, $this->stats($student)['total_submissions']);

        $submission->delete();
        $this->assertSame(0, $this->stats($student)['total_submissions']);
    }

    public function test_cascade_hapus_assignment_membersihkan_cache_mahasiswa(): void
    {
        Storage::fake('local');
        $student = User::factory()->create();
        $submission = Submission::factory()->create(['user_id' => $student->id]);
        $filePath = UploadedFile::fake()->create('assignment.pdf', 10, 'application/pdf')
            ->store('submissions/'.$submission->assignment_id, 'local');
        $submission->update(['file_path' => $filePath]);
        $this->assertSame(1, $this->stats($student)['total_submissions']);
        Storage::disk('local')->assertExists($filePath);

        // Submission dihapus oleh cascadeOnDelete di database (tanpa event Submission).
        $submission->assignment->delete();

        $this->assertSame(0, $this->stats($student)['total_submissions']);
        Storage::disk('local')->assertMissing($filePath);
    }

    public function test_cascade_hapus_course_membersihkan_cache_dosen_dan_mahasiswa(): void
    {
        $dosen = User::factory()->dosen()->create();
        $course = Course::factory()->create(['lecturer_id' => $dosen->id]);
        $assignment = Assignment::factory()->create(['course_id' => $course->id]);
        $student = User::factory()->create();
        Submission::factory()->create(['assignment_id' => $assignment->id, 'user_id' => $student->id]);

        $this->assertSame(1, $this->stats($dosen)['total_courses']);
        $this->assertSame(1, $this->stats($student)['total_submissions']);

        $course->delete();

        $this->assertSame(0, $this->stats($dosen)['total_courses']);
        $this->assertSame(0, $this->stats($student)['total_submissions']);
    }

    public function test_rollback_transaksi_tidak_membersihkan_cache(): void
    {
        $admin = User::factory()->admin()->create();
        $this->stats($admin);
        $this->assertTrue(Cache::has(DashboardCache::adminKey()));

        try {
            DB::transaction(function () {
                User::factory()->create();

                throw new RuntimeException('paksa rollback');
            });
        } catch (RuntimeException) {
            // diharapkan
        }

        $this->assertTrue(Cache::has(DashboardCache::adminKey()));
    }

    public function test_blok_user_tidak_di_cache(): void
    {
        $dosen = User::factory()->dosen()->create();
        $this->stats($dosen);

        $dosen->update(['name' => 'Nama Baru']);

        Sanctum::actingAs($dosen->fresh());
        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.user.name', 'Nama Baru');
    }

    public function test_dashboard_mahasiswa_menyediakan_kelas_tugas_dan_status_pengumpulan_miliknya(): void
    {
        $student = User::factory()->create();
        $course = Course::factory()->create(['status' => 'active']);
        $course->students()->attach($student->id, ['enrolled_at' => now()]);
        $submitted = Assignment::factory()->create([
            'course_id' => $course->id,
            'due_at' => Carbon::now()->addDay(),
            'status' => 'published',
        ]);
        $pending = Assignment::factory()->create([
            'course_id' => $course->id,
            'due_at' => Carbon::now()->addDays(2),
            'status' => 'published',
        ]);
        $overdue = Assignment::factory()->create([
            'course_id' => $course->id,
            'due_at' => Carbon::now()->subDays(3),
            'status' => 'published',
        ]);
        $draft = Assignment::factory()->create([
            'course_id' => $course->id,
            'status' => 'draft',
        ]);
        $otherCourse = Course::factory()->create(['status' => 'active']);
        $unrelated = Assignment::factory()->create([
            'course_id' => $otherCourse->id,
            'due_at' => Carbon::now()->addDays(3),
            'status' => 'published',
        ]);
        Submission::factory()->create([
            'assignment_id' => $submitted->id,
            'user_id' => $student->id,
        ]);

        Sanctum::actingAs($student);
        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.learning.summary.active_courses', 1)
            ->assertJsonPath('data.learning.summary.active_assignments', 3)
            ->assertJsonPath('data.learning.summary.pending_assignments', 2)
            ->assertJsonPath('data.learning.summary.submitted_assignments', 1)
            ->assertJsonPath('data.learning.assignments.0.id', $submitted->id)
            ->assertJsonPath('data.learning.assignments.0.submission.id', $student->submissions()->first()->id)
            ->assertJsonPath('data.learning.assignments.1.id', $pending->id)
            ->assertJsonPath('data.learning.assignments.2.id', $overdue->id)
            ->assertJsonMissing(['id' => $draft->id]);
        $this->assertNotContains(
            $unrelated->id,
            collect($this->getJson('/api/v1/dashboard')->json('data.learning.assignments'))->pluck('id'),
        );
    }

    public function test_dashboard_non_student_does_not_receive_student_learning_data(): void
    {
        $dosen = User::factory()->dosen()->create();

        Sanctum::actingAs($dosen);
        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.learning', null);
    }
}
