<script setup>
import PageFrame from '../../components/PageFrame.vue';
import ResourceForm from '../../components/ResourceForm.vue';
import { usePageData } from '../../composables/usePageData';

const page = usePageData('enrollment-form');
</script>

<template>
    <PageFrame title="Daftarkan mahasiswa" :subtitle="page.data.value?.name" :loading="page.loading.value" :error="page.error.value">
        <section class="panel">
            <form class="candidate-search" role="search" @submit.prevent="page.searchEnrollmentCandidates">
                <input
                    v-model="page.candidateSearch.value"
                    type="search"
                    aria-label="Cari mahasiswa berdasarkan nama atau NIM"
                    placeholder="Cari nama atau NIM mahasiswa"
                >
                <button class="button" type="submit" :disabled="page.candidateSearchLoading.value">Cari</button>
                <button
                    class="button button-quiet"
                    type="button"
                    :disabled="page.candidateSearchLoading.value"
                    @click="page.candidateSearch.value = ''; page.searchEnrollmentCandidates()"
                >
                    Atur ulang
                </button>
            </form>
            <p v-if="page.candidateSearchLoading.value" role="status">Mencari mahasiswa…</p>
            <p v-else-if="!page.candidates.value.length" class="empty">
                {{ page.candidateSearch.value ? 'Tidak ada mahasiswa yang cocok dengan pencarian.' : 'Semua mahasiswa sudah terdaftar pada mata kuliah ini.' }}
            </p>
            <ResourceForm
                v-else
                :fields="page.fields.value"
                :model="page.form"
                :busy="page.loading.value || page.candidateSearchLoading.value"
                :cancel-to="`/courses/${page.data.value?.id}/enrollments`"
                submit-label="Daftarkan mahasiswa"
                @submit="page.submit"
            />
        </section>
    </PageFrame>
</template>

<style scoped>
.candidate-search { display:grid; grid-template-columns:minmax(180px,1fr) auto auto; gap:10px; margin-bottom:18px; }
.candidate-search input { min-width:0; padding:10px 12px; border:1px solid var(--dashboard-line); border-radius:10px; background:var(--dashboard-card); color:var(--dashboard-ink); }
.empty { padding:24px 12px; color:var(--dashboard-muted); text-align:center; }
@media(max-width:600px) { .candidate-search { grid-template-columns:1fr; } }
</style>
