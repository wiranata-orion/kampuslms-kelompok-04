<script setup>
import { useRouter, useRoute } from 'vue-router';
import PageFrame from '../../components/PageFrame.vue';
import { usePageData } from '../../composables/usePageData';

const page = usePageData('material');
const router = useRouter();
const route = useRoute();

function goBack() {
    const previous = router.options.history.state.back;
    if (typeof previous === 'string' && previous.startsWith('/') && previous !== route.fullPath && !previous.startsWith('/login')) {
        router.back();
        return;
    }

    router.push(`/courses/${page.data.value.course_id}/materials`);
}
</script>

<template>
    <div :class="page.user.value?.role === 'mahasiswa' ? ['student-refined-page', 'student-material-detail'] : []">
        <PageFrame :title="page.data.value?.title ?? 'Materi'" :subtitle="page.data.value ? (page.user.value?.role === 'mahasiswa' ? `${page.data.value.course?.name ?? 'Mata kuliah'} · ${page.data.value.course?.code ?? ''} · ${page.data.value.uploader?.name ?? 'Dosen'}` : `${page.data.value.course?.code ?? ''} · ${page.data.value.uploader?.name ?? 'Dosen'}`) : ''" :loading="page.loading.value" :error="page.error.value">
            <template #actions>
                <Teleport defer to="#topbar-back-slot">
                    <button v-if="page.user.value?.role === 'mahasiswa' && page.data.value" class="button button-quiet back-button" type="button" aria-label="Kembali" @click="goBack">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                        Kembali
                    </button>
                </Teleport>
            </template>
            <section v-if="page.data.value" class="panel">
                <span class="pill">{{ page.data.value.type === 'file' ? 'File pembelajaran' : 'Tautan eksternal' }}</span>
                <p class="description">{{ page.data.value.description || 'Tidak ada deskripsi tambahan.' }}</p>
                <dl v-if="page.data.value.type === 'file'" class="file-metadata"><div><dt>Nama berkas</dt><dd>{{ page.data.value.original_name || 'Belum diisi' }}</dd></div><div><dt>Ukuran</dt><dd>{{ page.data.value.file_size_formatted || (page.data.value.file_size ? `${Number(page.data.value.file_size).toLocaleString('id-ID')} byte` : 'Belum diisi') }}</dd></div><div><dt>Tipe konten</dt><dd>{{ page.data.value.mime_type || 'Belum diisi' }}</dd></div></dl>
                <div class="actions">
                    <button v-if="page.data.value.download_available" class="button" @click="page.download(`/materials/${page.data.value.id}/download`, page.data.value.original_name || 'materi')">Unduh {{ page.data.value.original_name || 'file materi' }}</button>
                    <a v-else-if="page.data.value.external_url" class="button" :href="page.data.value.external_url" target="_blank" rel="noopener noreferrer">Buka tautan materi</a>
                </div>
                <div v-if="page.data.value.permissions?.can_update || page.data.value.permissions?.can_delete" class="actions"><RouterLink v-if="page.data.value.permissions?.can_update" class="button button-quiet" :to="`/materials/${page.data.value.id}/edit`">Edit materi</RouterLink><button v-if="page.data.value.permissions?.can_delete" class="button button-danger" @click="page.remove('materials', page.data.value)">Hapus</button></div>
                <Teleport defer to="#topbar-back-slot">
                    <RouterLink v-if="page.user.value?.role !== 'mahasiswa'" class="button button-quiet" aria-label="Kembali" :to="`/courses/${page.data.value.course_id}/materials`">Kembali</RouterLink>
                </Teleport>
            </section>
        </PageFrame>
    </div>
</template>

<style scoped>
.panel { padding:22px; border:1px solid #e7e4ee; border-radius:14px; background:#fff; }
.description { white-space:pre-line; }.pill { padding:5px 10px; border-radius:99px; background:#f0edff; color:#5744ad; }
.actions { display:flex; flex-wrap:wrap; gap:10px; margin:16px 0; }
.student-refined-page :deep(.page-heading) { align-items: center; }
.student-refined-page :deep(.page-heading h1) { margin: 4px 0; font-size: clamp(1.9rem, 3vw, 2.45rem); letter-spacing: -.04em; }
.student-refined-page :deep(.eyebrow) { color: var(--blue-deep); }
.student-refined-page :deep(.panel) { padding: clamp(20px, 3vw, 34px); border-color: var(--dashboard-line); border-radius: 20px; background: var(--dashboard-card); color: var(--dashboard-ink); box-shadow: var(--shadow); }
.student-material-detail :deep(.muted) { color: var(--dashboard-muted); }
.student-material-detail .back-button { display: inline-flex; align-items: center; gap: 8px; }
.student-material-detail .back-button svg { width: 18px; height: 18px; }
.student-material-detail .description { max-width: 860px; color: var(--dashboard-ink); font-size: 1rem; line-height: 1.8; }
.student-material-detail .file-metadata { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; margin: 26px 0; }
.student-material-detail .file-metadata > div { padding: 15px; border: 1px solid var(--dashboard-line); border-radius: 13px; background: var(--surface-soft); }
.student-material-detail .file-metadata dt { color: var(--dashboard-muted); font-size: .75rem; font-weight: 700; }
.student-material-detail .file-metadata dd { margin: 6px 0 0; color: var(--dashboard-ink); overflow-wrap: anywhere; }
@media (max-width: 680px) { .student-material-detail :deep(.page-heading) { align-items: flex-start; } }
</style>
