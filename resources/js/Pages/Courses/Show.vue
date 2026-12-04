<script setup>
import { useRouter, useRoute } from 'vue-router';
import PageFrame from '../../components/PageFrame.vue';
import { usePageData } from '../../composables/usePageData';

const page = usePageData('course');
const router = useRouter();
const route = useRoute();
const isStudent = () => page.user.value?.role === 'mahasiswa';

function goBack() {
    const previous = router.options.history.state.back;
    if (typeof previous === 'string' && previous.startsWith('/') && previous !== route.fullPath && !previous.startsWith('/login')) {
        router.back();
        return;
    }

    router.push('/my/courses');
}
</script>

<template>
    <div :class="isStudent() ? ['student-refined-page', 'student-course-detail'] : []">
        <PageFrame :title="page.data.value?.name ?? 'Detail mata kuliah'" :subtitle="page.data.value ? `${page.data.value.code} · ${page.data.value.sks} SKS` : ''" :loading="page.loading.value" :error="page.error.value">
            <template #actions>
                <Teleport defer to="#topbar-back-slot">
                    <button v-if="isStudent()" class="button button-quiet back-button" type="button" aria-label="Kembali" @click="goBack">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                        Kembali
                    </button>
                </Teleport>
                <Teleport defer to="#topbar-back-slot">
                    <RouterLink v-if="!isStudent()" class="button button-quiet" aria-label="Kembali" to="/courses">Kembali</RouterLink>
                </Teleport>
                <RouterLink v-if="page.data.value && page.user.value?.role === 'admin'" class="button" :to="`/courses/${page.data.value.id}/edit`">Edit Mata Kuliah</RouterLink>
                <button v-if="page.data.value && page.user.value?.role === 'admin'" class="button button-danger" type="button" @click="page.remove('courses', page.data.value)">Hapus Mata Kuliah</button>
            </template>
            <section v-if="page.data.value" class="panel">
                <div v-if="isStudent()" class="student-progress-summary" aria-label="Ringkasan aktivitas mata kuliah">
                    <div class="student-progress-item progress-materials">
                        <strong>{{ page.data.value.counts?.materials ?? 0 }}</strong>
                        <span>materi tersedia</span>
                    </div>
                    <div class="student-progress-item progress-pending">
                        <strong>{{ page.data.value.student_progress?.pending_assignments ?? 0 }}</strong>
                        <span>tugas belum dikumpulkan</span>
                    </div>
                    <div class="student-progress-item progress-submitted">
                        <strong>{{ page.data.value.student_progress?.submitted_assignments ?? 0 }}</strong>
                        <span>tugas sudah dikumpulkan</span>
                    </div>
                </div>
                <span class="pill">{{ page.data.value.status }}</span>
                <p class="course-description">{{ page.data.value.description || 'Belum ada deskripsi.' }}</p>
                <p>Dosen pengampu: {{ page.data.value.lecturer?.name ?? 'Belum ditentukan' }}</p>
                <div class="actions course-navigation">
                    <RouterLink class="button" :to="`/courses/${page.data.value.id}/materials`">Materi</RouterLink>
                    <RouterLink class="button" :to="`/courses/${page.data.value.id}/assignments`">Tugas</RouterLink>
                    <RouterLink class="button" :class="{ 'button-quiet': isStudent() }" :to="`/courses/${page.data.value.id}/schedule`">Jadwal & presensi</RouterLink>
                    <RouterLink v-if="['admin', 'dosen'].includes(page.user.value?.role)" class="button" :to="`/courses/${page.data.value.id}/enrollments`">Daftar Mahasiswa</RouterLink>
                    <RouterLink v-if="['admin', 'dosen'].includes(page.user.value?.role)" class="button" :to="`/courses/${page.data.value.id}/grade-summary`">Rekap nilai</RouterLink>
                </div>
            </section>
        </PageFrame>
    </div>
</template>

<style scoped>
.panel { padding:22px; border:1px solid #e7e4ee; border-radius:14px; background:#fff; }
.pill { display:inline-block; padding:5px 10px; border-radius:99px; background:#f0edff; color:#5744ad; }
.course-navigation { margin:20px 0; }
.actions { display:flex; flex-wrap:wrap; align-items:center; gap:10px; }
.student-refined-page :deep(.page-heading) { align-items: center; }
.student-refined-page :deep(.page-heading h1) { margin: 4px 0; font-size: clamp(1.9rem, 3vw, 2.45rem); letter-spacing: -.04em; }
.student-refined-page :deep(.eyebrow) { color: var(--blue-deep); }
.student-refined-page :deep(.panel) { padding: clamp(20px, 3vw, 34px); border-color: var(--dashboard-line); border-radius: 20px; background: var(--dashboard-card); color: var(--dashboard-ink); box-shadow: var(--shadow); }
.student-course-detail :deep(.muted) { color: var(--dashboard-muted); }
.student-course-detail .back-button { display: inline-flex; align-items: center; gap: 8px; }
.student-course-detail .back-button svg { width: 18px; height: 18px; }
.student-course-detail .student-progress-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin: 0 0 26px; }
.student-course-detail .student-progress-item { display: flex; min-height: 92px; align-items: center; gap: 14px; padding: 16px 18px; border: 1px solid var(--dashboard-line); border-radius: 15px; background: color-mix(in srgb, var(--dashboard-card) 88%, var(--blue) 12%); }
.student-course-detail .student-progress-item strong { color: var(--blue-deep); font-size: 1.8rem; line-height: 1; }
.student-course-detail .student-progress-item span { color: var(--dashboard-ink); font-size: .88rem; font-weight: 650; }
.student-course-detail .progress-pending { background: color-mix(in srgb, var(--dashboard-card) 88%, var(--blush) 12%); }
.student-course-detail .progress-pending strong { color: #aa526f; }
.student-course-detail .progress-submitted { background: color-mix(in srgb, var(--dashboard-card) 88%, var(--powder) 18%); }
.student-course-detail .course-description { max-width: 860px; color: var(--dashboard-ink); font-size: 1rem; line-height: 1.8; white-space: pre-line; }
.student-course-detail .course-navigation { margin: 25px 0 0; }
@media (max-width: 680px) {
    .student-course-detail :deep(.page-heading) { align-items: flex-start; }
    .student-course-detail .student-progress-summary { grid-template-columns: 1fr; }
}
</style>
