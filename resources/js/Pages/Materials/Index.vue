<script setup>
import { useRouter } from 'vue-router';
import PageFrame from '../../components/PageFrame.vue';
import { usePageData } from '../../composables/usePageData';

const page = usePageData('course-materials');
const router = useRouter();

function openMaterial(material) {
    if (page.user.value?.role === 'mahasiswa') router.push(`/materials/${material.id}`);
}
</script>

<template>
    <div :class="page.user.value?.role === 'mahasiswa' ? ['student-refined-page', 'student-material-list'] : []">
    <PageFrame title="Materi mata kuliah" :subtitle="page.data.value?.name" :loading="page.loading.value" keep-content-while-loading :error="page.error.value">
        <template #actions>
            <Teleport defer to="#topbar-back-slot">
                <RouterLink v-if="page.data.value" class="button button-quiet" aria-label="Kembali" :to="`/courses/${page.data.value.id}`">
                    <svg v-if="page.user.value?.role === 'mahasiswa'" class="back-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                    Kembali
                </RouterLink>
            </Teleport>
            <RouterLink v-if="page.data.value && ['admin', 'dosen'].includes(page.user.value?.role)" class="button" :to="`/courses/${page.data.value.id}/materials/create`">Tambah materi</RouterLink>
        </template>
        <section class="panel">
            <p v-if="page.loading.value" role="status">Memuat materi…</p>
            <div v-else-if="page.rows.value.length" class="table-wrap"><table><thead><tr><th>Materi</th><th>Jenis</th><th>Diunggah</th><th v-if="page.user.value?.role !== 'mahasiswa'">Aksi</th></tr></thead><tbody>
                <tr v-for="material in page.rows.value" :key="material.id" :class="{ 'student-clickable-row': page.user.value?.role === 'mahasiswa' }" :tabindex="page.user.value?.role === 'mahasiswa' ? 0 : undefined" :aria-label="page.user.value?.role === 'mahasiswa' ? `Buka materi ${material.title}` : undefined" @click="openMaterial(material)" @keydown.enter="openMaterial(material)" @keydown.space.prevent="openMaterial(material)">
                    <td><span v-if="page.user.value?.role === 'mahasiswa'" class="student-row-title">{{ material.title }}</span><RouterLink v-else :to="`/materials/${material.id}`">{{ material.title }}</RouterLink><span class="meta">{{ material.description }}</span></td>
                    <td>{{ material.type === 'file' ? 'Berkas' : 'Tautan' }}</td>
                    <td>{{ material.created_at ? new Date(material.created_at).toLocaleDateString('id-ID') : '—' }}</td>
                    <td v-if="page.user.value?.role !== 'mahasiswa'" class="row-actions"><RouterLink :to="`/materials/${material.id}`">Buka</RouterLink><RouterLink v-if="material.permissions?.can_update" :to="`/materials/${material.id}/edit`">Edit</RouterLink><button v-if="material.permissions?.can_delete" class="text-button" @click="page.remove('materials', material)">Hapus</button></td>
                </tr>
            </tbody></table></div>
            <div v-else class="empty"><h2>Materi belum tersedia</h2><p>Tambahkan dokumen atau tautan referensi untuk mata kuliah ini.</p></div>
            <nav class="pagination" aria-label="Pagination materi">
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
.meta { display:block; max-width:400px; overflow:hidden; color:#777; text-overflow:ellipsis; white-space:nowrap; }.empty { padding:32px; text-align:center; }
.pagination { display:flex; align-items:center; justify-content:center; gap:14px; margin:20px 0 0; padding-top:18px; border-top:1px solid #eee; }
.student-refined-page :deep(.page-heading) { align-items: center; }
.student-refined-page :deep(.page-heading h1) { margin: 4px 0; font-size: clamp(1.9rem, 3vw, 2.45rem); letter-spacing: -.04em; }
.student-refined-page :deep(.eyebrow) { color: var(--blue-deep); }
.student-refined-page :deep(.panel) { padding: clamp(18px, 2.5vw, 28px); border-color: var(--dashboard-line); border-radius: 18px; background: var(--dashboard-card); color: var(--dashboard-ink); box-shadow: var(--shadow); }
.student-material-list .back-arrow { width: 18px; height: 18px; }
.student-material-list table { border-collapse: separate; border-spacing: 0 5px; }
.student-material-list th { color: var(--dashboard-muted); font-size: .78rem; font-weight: 700; }
.student-material-list td, .student-material-list th { padding: 14px 12px; border-bottom: 1px solid var(--dashboard-line); }
.student-material-list td { color: var(--dashboard-ink); }
.student-material-list .student-clickable-row { cursor: pointer; transition: background 160ms ease, box-shadow 160ms ease; }
.student-material-list .student-clickable-row:hover, .student-material-list .student-clickable-row:focus-visible { background: color-mix(in srgb, var(--blue) 9%, var(--dashboard-card)); outline: none; box-shadow: inset 3px 0 var(--pink); }
.student-material-list .student-row-title { color: var(--blue-deep); font-weight: 700; }
.student-material-list .meta { color: var(--dashboard-muted); }
.student-material-list .empty { color: var(--dashboard-muted); }
@media (max-width: 760px) {
    .student-material-list :deep(.page-heading) { align-items: flex-start; }
    .student-material-list table { min-width: 560px; }
}
</style>
