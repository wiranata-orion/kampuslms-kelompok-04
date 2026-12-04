<script setup>
import { useRouter } from 'vue-router';
import PageFrame from '../../components/PageFrame.vue';
import { usePageData } from '../../composables/usePageData';

const page = usePageData('course-assignments');
const router = useRouter();

function openAssignment(assignment) {
    if (page.user.value?.role === 'mahasiswa') router.push(`/assignments/${assignment.id}`);
}

function studentSubmissionLabel(assignment) {
    const submission = assignment.student_submission;
    if (!submission) return 'Belum dikumpulkan';
    if (submission.is_graded) return 'Sudah dinilai';
    return submission.is_late ? 'Terlambat dikumpulkan' : 'Sudah dikumpulkan';
}
</script>

<template>
    <div :class="page.user.value?.role === 'mahasiswa' ? ['student-refined-page', 'student-assignment-list'] : []">
    <PageFrame title="Tugas mata kuliah" :subtitle="page.data.value?.name" :loading="page.loading.value" keep-content-while-loading :error="page.error.value">
        <template #actions>
            <Teleport defer to="#topbar-back-slot">
                <RouterLink v-if="page.data.value" class="button button-quiet" aria-label="Kembali" :to="`/courses/${page.data.value.id}`">
                    <svg v-if="page.user.value?.role === 'mahasiswa'" class="back-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                    Kembali
                </RouterLink>
            </Teleport>
            <RouterLink v-if="page.data.value && ['admin', 'dosen'].includes(page.user.value?.role)" class="button" :to="`/courses/${page.data.value.id}/assignments/create`">Buat tugas</RouterLink>
        </template>
        <section class="panel">
            <p v-if="page.loading.value" role="status">Memuat tugas…</p>
            <div v-else-if="page.rows.value.length" class="table-wrap"><table><thead><tr><th>Tugas</th><th>Tenggat</th><th>Nilai maks.</th><th>Status</th><th v-if="page.user.value?.role !== 'mahasiswa'">Aksi</th></tr></thead><tbody>
                <tr v-for="assignment in page.rows.value" :key="assignment.id" :class="{ 'student-clickable-row': page.user.value?.role === 'mahasiswa' }" :tabindex="page.user.value?.role === 'mahasiswa' ? 0 : undefined" :aria-label="page.user.value?.role === 'mahasiswa' ? `Buka tugas ${assignment.title}` : undefined" @click="openAssignment(assignment)" @keydown.enter="openAssignment(assignment)" @keydown.space.prevent="openAssignment(assignment)">
                    <td><span v-if="page.user.value?.role === 'mahasiswa'" class="student-row-title">{{ assignment.title }}</span><RouterLink v-else :to="`/assignments/${assignment.id}`">{{ assignment.title }}</RouterLink><span class="meta">{{ assignment.instructions }}</span></td>
                    <td>{{ assignment.due_at ? new Date(assignment.due_at).toLocaleString('id-ID') : '—' }}</td>
                    <td>{{ assignment.max_score }}</td>
                    <td>
                        <span v-if="page.user.value?.role === 'mahasiswa'" class="submission-badge" :class="assignment.student_submission ? (assignment.student_submission.is_graded ? 'is-graded' : assignment.student_submission.is_late ? 'is-late' : 'is-submitted') : 'is-pending'">{{ studentSubmissionLabel(assignment) }}</span>
                        <span v-else>{{ assignment.status === 'published' ? 'Terbit' : 'Draft' }}</span>
                    </td>
                    <td v-if="page.user.value?.role !== 'mahasiswa'" class="row-actions"><RouterLink :to="`/assignments/${assignment.id}`">Detail</RouterLink><RouterLink v-if="assignment.permissions?.can_update" :to="`/assignments/${assignment.id}/edit`">Edit</RouterLink><button v-if="assignment.permissions?.can_delete" class="text-button" @click="page.remove('assignments', assignment)">Hapus</button></td>
                </tr>
            </tbody></table></div>
            <div v-else class="empty"><h2>Belum ada tugas</h2><p>Tugas yang dibuat untuk mata kuliah ini akan muncul di sini.</p></div>
            <nav class="pagination" aria-label="Pagination tugas">
                <button class="button button-quiet" :disabled="page.loading.value || page.pagination.value.current_page <= 1" @click="page.goToPage(page.pagination.value.current_page - 1)">Sebelumnya</button>
                <span aria-current="page">Halaman {{ page.pagination.value.current_page }} dari {{ page.pagination.value.last_page }} · {{ page.pagination.value.total }} data</span>
                <button class="button button-quiet" :disabled="page.loading.value || page.pagination.value.current_page >= page.pagination.value.last_page" @click="page.goToPage(page.pagination.value.current_page + 1)">Selanjutnya</button>
            </nav>
        </section>
    </PageFrame>
    </div>
</template>

<style scoped>
.panel { padding:22px; border:1px solid #e7e4ee; border-radius:14px; background:#fff; }
.table-wrap { overflow-x:auto; } table { width:100%; border-collapse:collapse; } td,th { padding:10px; border-bottom:1px solid #eee; text-align:left; }
.meta { display:block; max-width:400px; overflow:hidden; color:#777; text-overflow:ellipsis; white-space:nowrap; }
.empty { padding:32px; text-align:center; }
.pagination { display:flex; align-items:center; justify-content:center; gap:14px; margin:20px 0 0; padding-top:18px; border-top:1px solid #eee; }
.student-refined-page :deep(.page-heading) { align-items: center; }
.student-refined-page :deep(.page-heading h1) { margin: 4px 0; font-size: clamp(1.9rem, 3vw, 2.45rem); letter-spacing: -.04em; }
.student-refined-page :deep(.eyebrow) { color: var(--blue-deep); }
.student-refined-page :deep(.panel) { padding: clamp(18px, 2.5vw, 28px); border-color: var(--dashboard-line); border-radius: 18px; background: var(--dashboard-card); color: var(--dashboard-ink); box-shadow: var(--shadow); }
.student-assignment-list .back-arrow { width: 18px; height: 18px; }
.student-assignment-list table { border-collapse: separate; border-spacing: 0 5px; }
.student-assignment-list th { color: var(--dashboard-muted); font-size: .78rem; font-weight: 700; }
.student-assignment-list td, .student-assignment-list th { padding: 14px 12px; border-bottom: 1px solid var(--dashboard-line); }
.student-assignment-list td { color: var(--dashboard-ink); }
.student-assignment-list .student-clickable-row { cursor: pointer; transition: background 160ms ease, box-shadow 160ms ease; }
.student-assignment-list .student-clickable-row:hover, .student-assignment-list .student-clickable-row:focus-visible { background: color-mix(in srgb, var(--blue) 9%, var(--dashboard-card)); outline: none; box-shadow: inset 3px 0 var(--pink); }
.student-assignment-list .student-row-title { color: var(--blue-deep); font-weight: 700; }
.student-assignment-list .meta { color: var(--dashboard-muted); }
.submission-badge { display: inline-flex; align-items: center; padding: 5px 9px; border: 1px solid transparent; border-radius: 999px; font-size: .73rem; font-weight: 700; white-space: nowrap; }
.submission-badge.is-pending { border-color: color-mix(in srgb, var(--pink) 28%, transparent); background: color-mix(in srgb, var(--blush) 38%, transparent); color: #93475f; }
.submission-badge.is-submitted, .submission-badge.is-graded { border-color: color-mix(in srgb, var(--blue) 28%, transparent); background: color-mix(in srgb, var(--powder) 38%, transparent); color: #405d83; }
.submission-badge.is-late { border-color: #efc7a6; background: #fff3e8; color: #9a5c2e; }
[data-theme='dark'] .submission-badge.is-pending { color: #f0b0c5; }
[data-theme='dark'] .submission-badge.is-submitted, [data-theme='dark'] .submission-badge.is-graded { color: #b6d2f3; }
[data-theme='dark'] .submission-badge.is-late { border-color: #825e47; background: #49382d; color: #f2c39d; }
@media (max-width: 760px) {
    .student-assignment-list :deep(.page-heading) { align-items: flex-start; }
    .student-assignment-list table { min-width: 720px; }
}
</style>
