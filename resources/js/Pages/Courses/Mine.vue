<script setup>
import PageFrame from '../../components/PageFrame.vue';
import { usePageData } from '../../composables/usePageData';

const page = usePageData('my-courses');
</script>

<template>
    <div :class="{ 'student-course-list': page.user.value?.role === 'mahasiswa' }">
        <PageFrame title="Mata kuliah saya" subtitle="Daftar mata kuliah yang terkait dengan akun Anda." :loading="page.loading.value" :error="page.error.value" :pagination="page.pagination.value" @page="page.goToPage">
            <template #actions>
                <RouterLink v-if="page.user.value?.role === 'mahasiswa'" class="button button-quiet search-courses-button" to="/courses">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <circle cx="10.8" cy="10.8" r="6.3" /><path d="m16 16 4.2 4.2" />
                    </svg>
                    Cari mata kuliah
                </RouterLink>
            </template>

            <section v-if="page.user.value?.role === 'mahasiswa' && page.rows.value.length" class="course-showcase student-course-showcase">
                <RouterLink
                    v-for="(course, index) in page.rows.value"
                    :key="course.id"
                    :to="`/courses/${course.id}`"
                    class="course-feature glow-card"
                    :class="`course-tone-${index % 4}`"
                >
                    <div class="course-feature-top">
                        <span class="course-code">{{ course.code }}</span>
                        <span class="course-arrow" aria-hidden="true">↗</span>
                    </div>
                    <div class="course-decoration" aria-hidden="true"><span>{{ String(index + 1).padStart(2, '0') }}</span><i></i></div>
                    <div class="course-feature-copy">
                        <span class="course-sks">{{ course.sks }} SKS <i></i> MATA KULIAH</span>
                        <h3>{{ course.name }}</h3>
                        <p>{{ course.lecturer?.name ?? 'Dosen belum ditentukan' }}</p>
                    </div>
                    <span class="course-bottom-line" aria-hidden="true"></span>
                </RouterLink>
            </section>

            <section v-else-if="page.user.value?.role === 'mahasiswa'" class="panel empty student-course-empty">
                <h2>Belum ada mata kuliah</h2>
                <p>Mata kuliah yang Anda ikuti akan tampil di halaman ini.</p>
                <RouterLink class="button" to="/courses">Cari mata kuliah</RouterLink>
            </section>

            <section v-else-if="page.rows.value.length" class="course-grid">
                <article v-for="course in page.rows.value" :key="course.id" class="panel staff-course-card">
                    <span class="pill">{{ course.code }}</span><h2><RouterLink :to="`/courses/${course.id}`">{{ course.name }}</RouterLink></h2>
                    <p>{{ course.lecturer?.name ?? 'Dosen belum ditentukan' }} · {{ course.sks }} SKS</p>
                    <div class="actions">
                        <RouterLink class="button button-quiet" :to="`/courses/${course.id}`">Lihat mata kuliah</RouterLink>
                        <template v-if="page.user.value?.role === 'dosen'"><RouterLink class="button button-quiet" :to="`/courses/${course.id}/materials`">Materi</RouterLink><RouterLink class="button button-quiet" :to="`/courses/${course.id}/assignments`">Tugas</RouterLink></template>
                    </div>
                </article>
            </section>

            <section v-else class="panel empty"><h2>Belum ada mata kuliah</h2><p>Mata kuliah yang Anda ikuti atau ampu akan tampil di sini.</p></section>
        </PageFrame>
    </div>
</template>

<style scoped>
.course-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:14px; }
.staff-course-card { padding:22px; border:1px solid #e7e4ee; border-radius:14px; background:#fff; }
.pill { display:inline-block; padding:5px 10px; border-radius:99px; background:#f0edff; color:#5744ad; }
.actions { display:flex; flex-wrap:wrap; gap:8px; }
.empty { text-align:center; }
.student-course-showcase { grid-template-columns: repeat(auto-fit, minmax(min(100%, 290px), 1fr)); }
.student-course-list :deep(.page-heading) { align-items: center; }
.student-course-list :deep(.page-heading h1) { font-size: clamp(1.9rem, 3vw, 2.45rem); letter-spacing: -.04em; }
.student-course-list :deep(.eyebrow) { color: var(--blue-deep); }
.search-courses-button { display: inline-flex; min-height: 43px; align-items: center; gap: 9px; padding: 10px 16px; }
.search-courses-button svg { width: 18px; height: 18px; }
.student-course-empty { padding: 44px 24px; }
.student-course-empty p { margin-bottom: 20px; }
@media (max-width: 680px) {
    .student-course-list :deep(.page-heading) { align-items: flex-start; }
    .student-course-showcase { grid-template-columns: 1fr; }
}
</style>
