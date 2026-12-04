<script setup>
import PageFrame from '../../components/PageFrame.vue';
import { usePageData } from '../../composables/usePageData';

const page = usePageData('enrollments');
</script>

<template>
    <PageFrame title="Daftar Mahasiswa" :subtitle="page.data.value?.name" :loading="page.loading.value" :error="page.error.value" :pagination="page.pagination.value" @page="page.goToPage">
        <template #actions>
            <RouterLink
                v-if="page.data.value && ['admin', 'dosen'].includes(page.user.value?.role)"
                class="button"
                :to="`/courses/${page.data.value.id}/enrollments/create`"
            >
                Daftarkan mahasiswa
            </RouterLink>
        </template>
        <section class="panel">
            <form class="toolbar" role="search" @submit.prevent="page.searchEnrollments">
                <input
                    v-model="page.enrollmentSearch.value"
                    type="search"
                    aria-label="Cari mahasiswa berdasarkan nama atau NIM"
                    placeholder="Cari nama atau NIM mahasiswa"
                >
                <button class="button" type="submit">Cari</button>
                <button
                    class="button button-quiet"
                    type="button"
                    @click="page.enrollmentSearch.value = ''; page.searchEnrollments()"
                >
                    Atur ulang
                </button>
            </form>

            <div v-if="page.data.value?.students?.length" class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>NIM</th>
                            <th>Nama mahasiswa</th>
                            <th>Email</th>
                            <th v-if="page.user.value?.role === 'admin'">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="student in page.data.value.students" :key="student.id">
                            <td>{{ student.nim_nip || '—' }}</td>
                            <td>{{ student.name }}</td>
                            <td>{{ student.email }}</td>
                            <td v-if="page.user.value?.role === 'admin'">
                                <button class="text-button" type="button" @click="page.removeStudent(student)">Keluarkan</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-else class="empty">
                <h2>{{ page.enrollmentSearch.value ? 'Mahasiswa tidak ditemukan' : 'Belum ada mahasiswa terdaftar' }}</h2>
                <p>{{ page.enrollmentSearch.value ? 'Coba nama atau NIM yang berbeda.' : 'Mahasiswa yang mengikuti mata kuliah ini akan tampil di sini.' }}</p>
            </div>
        </section>
    </PageFrame>
</template>

<style scoped>
.toolbar { display:grid; grid-template-columns:minmax(180px,1fr) auto auto; gap:10px; margin-bottom:18px; }
.toolbar input { min-width:0; padding:10px 12px; border:1px solid var(--dashboard-line); border-radius:10px; background:var(--dashboard-card); color:var(--dashboard-ink); }
.table-wrap { overflow-x:auto; }
table { min-width:560px; }
.text-button { border:0; background:none; color:#a33; cursor:pointer; }
.empty { padding:32px; text-align:center; color:var(--dashboard-muted); }
@media(max-width:600px) { .toolbar { grid-template-columns:1fr; } }
</style>
