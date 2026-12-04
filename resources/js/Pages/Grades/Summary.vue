<script setup>
import { ref, watch } from 'vue';
import PageFrame from '../../components/PageFrame.vue';
import { usePageData } from '../../composables/usePageData';
import api, { getErrorMessage } from '../../api';

const page = usePageData('grade-summary');
const enrolledCourses = ref([]);
const selectedCourseId = ref('');
let gradeRequest = 0;

async function loadEnrolledCourses() {
    try {
        const courses = [];
        let currentPage = 1;
        let lastPage = 1;

        do {
            const response = await api.get('/my/courses', { params: { page: currentPage } });
            if (!Array.isArray(response.data?.data) || !response.data?.meta) {
                throw new Error('Respons daftar kelas tidak valid.');
            }

            courses.push(...response.data.data);
            lastPage = response.data.meta.last_page;
            currentPage++;
        } while (currentPage <= lastPage);

        enrolledCourses.value = courses;
        await loadStudentGrades(1);
    } catch (error) {
        page.error.value = getErrorMessage(error);
    }
}

async function loadStudentGrades(pageNumber) {
    const requestId = ++gradeRequest;
    page.loading.value = true;
    page.error.value = '';
    page.currentPage.value = pageNumber;

    try {
        const response = await api.get('/my/grade-summary', {
            params: {
                page: pageNumber,
                course_id: selectedCourseId.value || undefined,
            },
        });
        if (!Array.isArray(response.data?.data) || !response.data?.meta) {
            throw new Error('Respons rekap nilai tidak valid.');
        }
        if (requestId !== gradeRequest) return;

        page.rows.value = response.data.data;
        page.pagination.value = response.data.meta;
    } catch (error) {
        if (requestId === gradeRequest) page.error.value = getErrorMessage(error);
    } finally {
        if (requestId === gradeRequest) page.loading.value = false;
    }
}

function changePage(pageNumber) {
    if (page.user.value?.role === 'mahasiswa') {
        loadStudentGrades(pageNumber);
        return;
    }

    page.goToPage(pageNumber);
}

watch(
    () => page.user.value?.role,
    (role) => {
        if (role === 'mahasiswa') loadEnrolledCourses();
    },
);
</script>

<template>
    <div :class="page.user.value?.role === 'mahasiswa' ? ['student-grade-summary', 'student-refined-page'] : []">
        <PageFrame
            :title="page.user.value?.role === 'mahasiswa' ? 'Rekap Nilai' : 'Rekap nilai'"
            :subtitle="page.user.value?.role === 'mahasiswa'
                ? 'Lihat hasil penilaian dari seluruh mata kuliah yang kamu ikuti.'
                : `Nilai tugas pada ${page.data.value?.name ?? 'mata kuliah'}.`"
            :loading="page.loading.value"
            :error="page.error.value"
            :pagination="page.pagination.value"
            @page="changePage"
        >
            <template #actions>
                <Teleport defer to="#topbar-back-slot">
                    <RouterLink
                        v-if="page.data.value?.id && page.user.value?.role !== 'mahasiswa'"
                        class="button button-quiet"
                        aria-label="Kembali"
                        :to="`/courses/${page.data.value.id}`"
                    >
                        Kembali
                    </RouterLink>
                </Teleport>
            </template>
            <section v-if="page.user.value?.role === 'mahasiswa'" class="grade-toolbar" aria-label="Navigasi dan filter rekap nilai">
                <RouterLink class="button history-button" to="/my/submissions">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 7.5h6l2 2H20v9.2a1.8 1.8 0 0 1-1.8 1.8H5.8A1.8 1.8 0 0 1 4 18.7z" /><path d="M4 7.5V6.8A1.8 1.8 0 0 1 5.8 5h4.5l2 2H18" />
                    </svg>
                    Riwayat Pengumpulan
                </RouterLink>
                <label class="course-filter">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 5h16l-6.2 7.2v5.3l-3.6 1.8v-7.1z" />
                    </svg>
                    <span class="sr-only">Filter mata kuliah</span>
                    <select
                        v-model="selectedCourseId"
                        aria-label="Filter mata kuliah"
                        :disabled="page.loading.value && !enrolledCourses.length"
                        @change="loadStudentGrades(1)"
                    >
                        <option value="">Semua Mata Kuliah</option>
                        <option v-for="course in enrolledCourses" :key="course.id" :value="String(course.id)">
                            {{ course.code }} · {{ course.name }}
                        </option>
                    </select>
                    <svg class="select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m7 10 5 5 5-5" />
                    </svg>
                </label>
            </section>

            <section class="panel grade-panel">
                <div v-if="page.rows.value.length" class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th v-if="page.user.value?.role !== 'mahasiswa'">Mahasiswa</th>
                                <th v-if="page.user.value?.role === 'mahasiswa'">Mata kuliah</th>
                                <th>Tugas</th>
                                <th>Nilai</th>
                                <th>Umpan balik</th>
                                <th v-if="page.user.value?.role === 'mahasiswa'">Tanggal dinilai</th>
                                <th v-if="page.user.value?.role !== 'mahasiswa'">Publikasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="grade in page.rows.value" :key="grade.id">
                                <td v-if="page.user.value?.role !== 'mahasiswa'">{{ grade.student?.name ?? 'Mahasiswa' }}</td>
                                <td v-if="page.user.value?.role === 'mahasiswa'">
                                    <span class="course-name">{{ grade.course?.name }}</span>
                                    <span class="course-code">{{ grade.course?.code }}</span>
                                </td>
                                <td>{{ grade.assignment?.title }}</td>
                                <td><span class="grade-score">{{ grade.score }}</span><span class="grade-max"> / {{ grade.assignment?.max_score }}</span></td>
                                <td class="feedback-cell">{{ grade.feedback || '—' }}</td>
                                <td v-if="page.user.value?.role === 'mahasiswa'">{{ grade.graded_at ? new Date(grade.graded_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '—' }}</td>
                                <td v-if="page.user.value?.role !== 'mahasiswa'">{{ grade.is_published ? 'Dipublikasikan' : 'Draft' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else-if="!page.loading.value" class="empty grade-empty">
                    <span class="empty-mark" aria-hidden="true">✓</span>
                    <h2>{{ selectedCourseId ? 'Belum ada nilai untuk mata kuliah ini' : 'Belum ada nilai yang tersedia' }}</h2>
                    <p v-if="selectedCourseId">Nilai mata kuliah ini akan tampil setelah dosen memublikasikan hasil penilaian.</p>
                    <p v-else>Nilai yang sudah dipublikasikan untuk kelas yang kamu ikuti akan tampil di sini.</p>
                </div>
                <div v-else class="empty grade-empty" role="status">Memuat hasil penilaian…</div>
            </section>
        </PageFrame>
    </div>
</template>

<style scoped>
.student-grade-summary :deep(.page-heading) { align-items: flex-start; }
.student-grade-summary :deep(.page-heading h1) { margin: 4px 0 7px; color: var(--dashboard-ink); font-size: clamp(1.9rem, 3vw, 2.45rem); letter-spacing: -.04em; }
.student-grade-summary :deep(.page-heading .muted) { max-width: 650px; color: var(--dashboard-muted); line-height: 1.6; }
.student-grade-summary :deep(.eyebrow) { color: var(--blue-deep); }
.grade-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin: 0 0 18px; }
.history-button { display: inline-flex; min-height: 44px; align-items: center; gap: 9px; padding: 10px 16px; }
.history-button svg { width: 18px; height: 18px; }
.course-filter { position: relative; display: flex; min-width: min(100%, 300px); min-height: 44px; align-items: center; gap: 9px; padding: 0 13px; border: 1px solid var(--dashboard-line); border-radius: 13px; background: var(--dashboard-card); color: var(--dashboard-muted); transition: border-color 160ms ease, box-shadow 160ms ease; }
.course-filter:focus-within { border-color: var(--blue); box-shadow: 0 0 0 3px color-mix(in srgb, var(--blue) 18%, transparent); }
.course-filter > svg { width: 17px; height: 17px; flex: 0 0 auto; color: var(--blue-deep); }
.course-filter select { width: 100%; min-width: 0; appearance: none; border: 0; outline: 0; background: transparent; color: var(--dashboard-ink); font-size: .88rem; font-weight: 650; cursor: pointer; }
.course-filter select:disabled { cursor: wait; }
.course-filter .select-chevron { width: 16px; height: 16px; color: var(--dashboard-muted); pointer-events: none; }
.grade-panel { min-height: 225px; padding: clamp(16px, 2.5vw, 26px); border: 1px solid var(--dashboard-line); border-radius: 19px; background: var(--dashboard-card); box-shadow: var(--shadow); color: var(--dashboard-ink); }
.table-wrap { overflow-x: auto; }
.student-grade-summary table { width: 100%; border-collapse: separate; border-spacing: 0 4px; }
.student-grade-summary th { padding: 12px 13px; border-bottom: 1px solid var(--dashboard-line); color: var(--dashboard-muted); font-size: .76rem; font-weight: 750; text-align: left; }
.student-grade-summary td { padding: 15px 13px; border-bottom: 1px solid var(--dashboard-line); color: var(--dashboard-ink); font-size: .88rem; vertical-align: top; }
.student-grade-summary tbody tr { transition: background 160ms ease; }
.student-grade-summary tbody tr:hover { background: color-mix(in srgb, var(--blue) 7%, var(--dashboard-card)); }
.course-name, .course-code { display: block; }
.course-name { font-weight: 700; }
.course-code { margin-top: 4px; color: var(--dashboard-muted); font-size: .72rem; }
.grade-score { color: var(--blue-deep); font-size: .98rem; font-weight: 800; }
.grade-max { color: var(--dashboard-muted); }
.feedback-cell { min-width: 180px; max-width: 320px; line-height: 1.55; }
.grade-empty { display: grid; min-height: 195px; align-content: center; justify-items: center; padding: 30px 18px; text-align: center; }
.grade-empty .empty-mark { display: grid; width: 42px; height: 42px; place-items: center; margin-bottom: 12px; border: 1px solid color-mix(in srgb, var(--blue) 22%, transparent); border-radius: 14px; background: color-mix(in srgb, var(--powder) 28%, var(--dashboard-card)); color: var(--blue-deep); font-size: 1.2rem; font-weight: 800; }
.grade-empty h2 { margin: 0 0 7px; color: var(--dashboard-ink); font-size: 1.1rem; }
.grade-empty p { max-width: 470px; margin: 0; color: var(--dashboard-muted); line-height: 1.6; }
.sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; clip-path: inset(50%); }
@media (max-width: 760px) {
    .grade-toolbar { align-items: stretch; flex-direction: column; }
    .history-button, .course-filter { width: 100%; }
    .student-grade-summary table { min-width: 760px; }
}
</style>
