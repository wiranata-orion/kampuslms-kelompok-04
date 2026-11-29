<script setup>
import { computed, inject, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { usePageData } from '../../composables/usePageData';
import api, { getErrorMessage } from '../../api';

const page = usePageData('dashboard');
const recentNotifications = inject('recentNotifications', ref([]));
const dashboardRoot = ref(null);
const scrollProgress = ref(0);
const recentSubmissions = ref([]);
const submissionsLoading = ref(false);
const submissionsError = ref('');
let revealObserver;

const user = computed(() => page.user.value ?? page.data.value?.user);
const learning = computed(() => page.data.value?.learning);
const summary = computed(() => learning.value?.summary);
const assignments = computed(() => learning.value?.assignments ?? []);
const courses = computed(() => learning.value?.courses ?? []);
const notifications = computed(() => recentNotifications.value.slice(0, 5));
const completion = computed(() => summary.value?.active_assignments
    ? Math.round((summary.value.submitted_assignments / summary.value.active_assignments) * 100)
    : 0);
const greeting = computed(() => {
    const hour = new Date().getHours();
    return hour < 11 ? 'Selamat pagi' : hour < 15 ? 'Selamat siang' : hour < 19 ? 'Selamat sore' : 'Selamat malam';
});
const quickLinks = computed(() => user.value?.role === 'admin'
    ? [
        { to: '/courses', title: 'Jelajahi mata kuliah', detail: 'Lihat katalog perkuliahan', icon: 'book', tone: 'blue' },
        { to: '/users', title: 'Kelola pengguna', detail: 'Buka ruang administrasi', icon: 'users', tone: 'rose' },
        { to: '/notifications', title: 'Pusat notifikasi', detail: 'Lihat kabar terbaru', icon: 'bell', tone: 'lavender' },
    ]
    : [
        { to: '/my/courses', title: 'Kelas saya', detail: 'Lanjutkan belajar di kelas', icon: 'book', tone: 'blue' },
        ...(user.value?.role === 'mahasiswa'
            ? [
                { to: '/my/submissions', title: 'Pengumpulan', detail: 'Periksa tugas yang dikirim', icon: 'assignments', tone: 'rose' },
                { to: '/my/grade-summary', title: 'Ringkasan nilai', detail: 'Lihat hasil belajarmu', icon: 'grades', tone: 'lavender' },
            ]
            : [{ to: '/courses', title: 'Kelola kelas', detail: 'Buka mata kuliah', icon: 'book', tone: 'rose' }]),
        { to: '/notifications', title: 'Pusat notifikasi', detail: 'Lihat kabar terbaru', icon: 'bell', tone: 'powder' },
    ]);

function formatDue(value) {
    if (!value) return 'Jadwal belum tersedia';
    const date = new Date(value);
    return date.toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short' });
}

function formatActivityTime(value) {
    if (!value) return '';
    return new Date(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
}

function dueState(value) {
    const due = new Date(value);
    const today = new Date();
    due.setHours(0, 0, 0, 0);
    today.setHours(0, 0, 0, 0);
    const days = Math.round((due.getTime() - today.getTime()) / (1000 * 60 * 60 * 24));
    if (days < 0) return 'Terlambat';
    if (days <= 0) return 'Hari ini';
    if (days === 1) return 'Besok';
    if (days <= 7) return `${days} hari lagi`;
    return '';
}

async function loadRecentSubmissions() {
    submissionsLoading.value = true;
    submissionsError.value = '';
    try {
        const response = await api.get('/my/submissions');
        if (!Array.isArray(response.data?.data)) {
            throw new Error('Respons daftar pengumpulan tidak valid.');
        }
        recentSubmissions.value = response.data.data.slice(0, 4);
    } catch (requestError) {
        submissionsError.value = getErrorMessage(requestError);
    } finally {
        submissionsLoading.value = false;
    }
}

function revealSectionsInViewport() {
    const sections = dashboardRoot.value?.querySelectorAll('[data-reveal]');
    if (!sections) return;
    sections.forEach((section) => {
        const bounds = section.getBoundingClientRect();
        if (bounds.top < window.innerHeight * 0.9 && bounds.bottom > window.innerHeight * 0.08) {
            section.classList.add('is-visible');
        }
    });
}

function observeSections() {
    revealObserver?.disconnect();
    const sections = dashboardRoot.value?.querySelectorAll('[data-reveal]');
    if (!sections?.length) return;
    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        sections.forEach((section) => section.classList.add('is-visible'));
        return;
    }
    revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -36px 0px' });
    sections.forEach((section) => revealObserver.observe(section));
    revealSectionsInViewport();
}

function updateScrollProgress() {
    revealSectionsInViewport();
    const scrollable = document.documentElement.scrollHeight - window.innerHeight;
    scrollProgress.value = scrollable > 0 ? Math.min(100, (window.scrollY / scrollable) * 100) : 0;
}

function handlePointerMove(event) {
    if (event.pointerType === 'touch') return;
    const hero = event.target.closest('.welcome-hero');
    if (hero) {
        const bounds = hero.getBoundingClientRect();
        hero.style.setProperty('--parallax-x', `${((event.clientX - bounds.left) / bounds.width - 0.5) * 9}px`);
        hero.style.setProperty('--parallax-y', `${((event.clientY - bounds.top) / bounds.height - 0.5) * 9}px`);
    }
    const card = event.target.closest('.glow-card');
    if (!card) return;
    const bounds = card.getBoundingClientRect();
    card.style.setProperty('--pointer-x', `${event.clientX - bounds.left}px`);
    card.style.setProperty('--pointer-y', `${event.clientY - bounds.top}px`);
}

watch(() => page.data.value, async (data) => {
    if (!data) return;
    await nextTick();
    observeSections();
    updateScrollProgress();
});

watch(() => user.value?.role, (role) => {
    if (role === 'mahasiswa') loadRecentSubmissions();
}, { immediate: true });

onMounted(() => {
    window.addEventListener('scroll', updateScrollProgress, { passive: true });
    document.addEventListener('scroll', updateScrollProgress, { passive: true, capture: true });
    window.addEventListener('resize', updateScrollProgress, { passive: true });
    updateScrollProgress();
});

onBeforeUnmount(() => {
    revealObserver?.disconnect();
    window.removeEventListener('scroll', updateScrollProgress);
    document.removeEventListener('scroll', updateScrollProgress, true);
    window.removeEventListener('resize', updateScrollProgress);
});
</script>

<template>
    <div v-if="page.loading.value && !page.data.value" class="dashboard-state" role="status">
        <span class="loading-orbit" aria-hidden="true"></span>
        <p>Menyiapkan ruang belajarmu…</p>
    </div>
    <div v-else-if="page.error.value && !page.data.value" class="dashboard-state dashboard-state-error" role="alert">
        <p>{{ page.error.value }}</p>
    </div>

    <div
        v-else-if="page.data.value"
        ref="dashboardRoot"
        class="dashboard-page"
        :style="{ '--scroll-progress': `${scrollProgress}%` }"
        @pointermove="handlePointerMove"
    >
        <div class="scroll-progress" aria-hidden="true"><span /></div>

        <section class="welcome-hero" data-reveal>
            <div class="hero-wash" aria-hidden="true"></div>
            <span class="hero-orbit hero-orbit-one" aria-hidden="true"></span>
            <span class="hero-orbit hero-orbit-two" aria-hidden="true"></span>
            <span class="hero-sparkle sparkle-one" aria-hidden="true">✦</span>
            <span class="hero-sparkle sparkle-two" aria-hidden="true">✧</span>
            <span class="hero-sparkle sparkle-three" aria-hidden="true">✦</span>
            <div class="hero-content">
                <span class="hero-label"><span class="hero-label-dot"></span> HARI INI, KAMU BISA</span>
                <h1>{{ greeting }},<br><span>{{ user?.name ?? 'Mahasiswa' }}.</span></h1>
                <p>Setiap hal besar dimulai dari satu langkah kecil. Siap melanjutkan perjalanan belajarmu?</p>
                <RouterLink class="button hero-button" to="/my/courses">
                    Lanjutkan belajar <span aria-hidden="true">↗</span>
                </RouterLink>
            </div>
            <div class="hero-art" aria-hidden="true">
                <div class="hero-art-ring ring-back"></div>
                <div class="hero-art-ring ring-front"></div>
                <div class="hero-art-center"><span>L</span><i></i></div>
                <div class="hero-art-chip chip-top">belajar</div>
                <div class="hero-art-chip chip-bottom">bertumbuh ✦</div>
                <span class="hero-art-dot dot-a"></span>
                <span class="hero-art-dot dot-b"></span>
            </div>
            <div class="hero-footnote"><span>01</span><span class="hero-footnote-line"></span><span>Institut Teknologi Kalimantan</span></div>
        </section>

        <section class="dashboard-section overview-section" data-reveal>
            <div class="section-heading">
                <div>
                    <span class="section-kicker">GAMBARAN BESAR</span>
                    <h2>Perjalanan akademikmu</h2>
                    <p>Semua yang sedang kamu bangun, dirangkum di satu tempat.</p>
                </div>
                <span class="section-index">02 <i>—</i> 06</span>
            </div>

            <div v-if="learning && summary" class="overview-layout">
                <div class="overview-stats dashboard-stagger">
                    <article class="overview-stat stat-blue glow-card">
                        <div class="stat-topline"><span>Mata kuliah terdaftar</span><span class="stat-symbol">↗</span></div>
                        <strong>{{ page.data.value.stats.total_courses ?? summary.active_courses }}</strong>
                        <span class="stat-caption">mata kuliah yang kamu ikuti</span>
                        <span class="stat-decoration" aria-hidden="true">01</span>
                    </article>
                    <article class="overview-stat stat-rose glow-card">
                        <div class="stat-topline"><span>Perlu dikumpulkan</span><span class="stat-symbol">✳</span></div>
                        <strong>{{ summary.pending_assignments }}</strong>
                        <span class="stat-caption">tugas tanpa pengumpulan</span>
                        <span class="stat-decoration" aria-hidden="true">02</span>
                    </article>
                    <article class="overview-stat stat-lavender glow-card">
                        <div class="stat-topline"><span>Sudah terkirim</span><span class="stat-symbol">✓</span></div>
                        <strong>{{ summary.submitted_assignments }}</strong>
                        <span class="stat-caption">tugas yang telah kamu kumpulkan</span>
                        <span class="stat-decoration" aria-hidden="true">03</span>
                    </article>
                </div>

                <article class="completion-panel glow-card">
                    <div class="completion-copy">
                        <span class="completion-eyebrow">RITME BELAJARMU</span>
                        <h3>{{ summary.active_assignments ? `${completion}%` : 'Mulai dari sini' }}</h3>
                        <p v-if="summary.active_assignments">tugas aktif sudah kamu kumpulkan.</p>
                        <p v-else>Belum ada tugas aktif untuk dirangkum. Nanti, kemajuanmu akan terlihat di sini.</p>
                    </div>
                    <div v-if="summary.active_assignments" class="completion-chart" role="img" :aria-label="`${completion}% tugas aktif telah dikumpulkan`">
                        <svg viewBox="0 0 120 120" aria-hidden="true">
                            <circle class="chart-track" cx="60" cy="60" r="48" />
                            <circle class="chart-value" cx="60" cy="60" r="48" :style="{ strokeDasharray: `${completion * 3.016} 301.6` }" />
                        </svg>
                        <div class="chart-center"><strong>{{ completion }}<small>%</small></strong><span>terkirim</span></div>
                    </div>
                    <div v-else class="completion-mark" aria-hidden="true">✦</div>
                    <span class="completion-decoration" aria-hidden="true">✳</span>
                </article>
            </div>

            <div v-else class="overview-layout overview-general">
                <div class="overview-stats dashboard-stagger">
                    <article v-for="(value, key, index) in page.data.value.stats" :key="key" class="overview-stat glow-card" :class="`stat-${['blue', 'rose', 'lavender'][index % 3]}`">
                        <div class="stat-topline"><span>{{ key.replaceAll('_', ' ') }}</span><span class="stat-symbol">✦</span></div>
                        <strong>{{ value }}</strong>
                        <span class="stat-caption">ringkasan akunmu</span>
                    </article>
                </div>
                <article class="completion-panel completion-general glow-card">
                    <span class="completion-eyebrow">LANJUTKAN LANGKAHMU</span>
                    <h3>Ruang belajarmu siap.</h3>
                    <p>Kelas dan aktivitas akademikmu menunggu untuk dijelajahi.</p>
                    <RouterLink class="text-link" :to="user?.role === 'admin' ? '/courses' : '/my/courses'">Buka mata kuliah <span aria-hidden="true">→</span></RouterLink>
                </article>
            </div>
        </section>

        <section class="dashboard-section courses-section" data-reveal>
            <div class="section-heading">
                <div>
                    <span class="section-kicker">TEMPAT KAMU BERTUMBUH</span>
                    <h2>Kelas yang kamu ikuti<span class="heading-period">.</span></h2>
                    <p>Ide baru, teman baru, dan kesempatan baru menunggumu di sini.</p>
                </div>
                <RouterLink class="section-link" to="/my/courses">Semua kelas <span aria-hidden="true">↗</span></RouterLink>
            </div>

            <div v-if="courses.length" class="course-showcase dashboard-stagger">
                <RouterLink
                    v-for="(course, index) in courses"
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
                        <p>{{ course.lecturer?.name ?? 'Pengajar belum ditentukan' }}</p>
                    </div>
                    <span class="course-bottom-line" aria-hidden="true"></span>
                </RouterLink>
            </div>
            <div v-else class="section-empty course-empty">
                <span class="empty-orbit" aria-hidden="true">✦</span>
                <div><h3>Perjalanan kelasmu dimulai di sini.</h3><p>Kelas yang kamu ikuti akan tampil di ruang ini.</p></div>
                <RouterLink class="button button-quiet" to="/courses">Jelajahi mata kuliah <span aria-hidden="true">↗</span></RouterLink>
            </div>
        </section>

        <section class="dashboard-section deadlines-section" data-reveal>
            <div class="section-heading">
                <div>
                    <span class="section-kicker">SEDIKIT DEMI SEDIKIT</span>
                    <h2>Tugas & tenggat</h2>
                    <p>Rencanakan waktumu, kerjakan dengan tenang.</p>
                </div>
                <RouterLink v-if="user?.role === 'mahasiswa'" class="section-link" to="/my/submissions">Pengumpulan saya <span aria-hidden="true">↗</span></RouterLink>
            </div>

            <div v-if="assignments.length" class="deadline-list">
                <RouterLink
                    v-for="(assignment, index) in assignments"
                    :key="assignment.id"
                    :to="`/assignments/${assignment.id}`"
                    class="deadline-item glow-card"
                >
                    <div class="deadline-date" :class="{ 'date-urgent': !assignment.submission && ['Terlambat', 'Hari ini', 'Besok'].includes(dueState(assignment.due_at)) }">
                        <span>{{ formatDue(assignment.due_at).split(' ')[0] }}</span>
                        <strong>{{ new Date(assignment.due_at).getDate() }}</strong>
                        <small>{{ new Date(assignment.due_at).toLocaleDateString('id-ID', { month: 'short' }) }}</small>
                    </div>
                    <div class="deadline-copy">
                        <span class="deadline-course">{{ assignment.course?.code }} <i></i> {{ assignment.course?.name }}</span>
                        <h3>{{ assignment.title }}</h3>
                        <p>{{ assignment.submission ? `Dikumpulkan ${formatDue(assignment.submission.submitted_at)}` : dueState(assignment.due_at) === 'Terlambat' ? 'Tenggat telah lewat' : 'Belum dikumpulkan' }}</p>
                    </div>
                    <span class="deadline-status" :class="assignment.submission ? 'status-done' : 'status-pending'">
                        <i></i>{{ assignment.submission ? 'Terkumpul' : 'Perlu dikerjakan' }}
                    </span>
                    <span class="deadline-countdown">{{ assignment.submission ? 'Terkumpul' : dueState(assignment.due_at) }}</span>
                    <span class="deadline-arrow" aria-hidden="true">↗</span>
                </RouterLink>
            </div>
            <div v-else class="section-empty deadlines-empty">
                <span class="empty-orbit" aria-hidden="true">✓</span>
                <div><h3>{{ summary?.active_assignments ? 'Semua tenggat terlewati untuk saat ini.' : 'Ruang tenggat masih lengang.' }}</h3><p>{{ summary?.active_assignments ? 'Cek kelasmu secara berkala untuk tugas berikutnya.' : 'Tugas baru dari kelasmu akan muncul di sini.' }}</p></div>
            </div>
        </section>

        <section class="dashboard-section activity-section" data-reveal>
            <div class="activity-backdrop" aria-hidden="true"></div>
            <div class="section-heading">
                <div>
                    <span class="section-kicker">KABAR TERBARU</span>
                    <h2>Yang baru di ruangmu</h2>
                    <p>Pembaruan nyata dari kelas dan aktivitas akunmu.</p>
                </div>
                <RouterLink class="section-link" to="/notifications">Semua aktivitas <span aria-hidden="true">↗</span></RouterLink>
            </div>

            <div v-if="notifications.length" class="activity-timeline">
                <article v-for="(item, index) in notifications" :key="item.id" class="activity-item dashboard-stagger">
                    <span class="timeline-marker" :class="{ 'marker-unread': !item.read_at }">{{ index === 0 ? '✦' : '' }}</span>
                    <div class="activity-copy">
                        <div class="activity-meta"><span>{{ item.data?.title ?? item.data?.judul ?? 'Pembaruan Kampus' }}</span><time>{{ formatActivityTime(item.created_at) }}</time></div>
                        <p>{{ item.data?.message ?? item.data?.pesan ?? item.data?.body ?? 'Ada pembaruan baru untuk akunmu.' }}</p>
                    </div>
                    <span v-if="!item.read_at" class="activity-unread">BARU</span>
                    <RouterLink v-if="item.data?.url?.startsWith('/')" :to="item.data.url" class="activity-arrow" aria-label="Buka detail">↗</RouterLink>
                </article>
            </div>
            <div v-else class="activity-empty">
                <span class="activity-empty-icon" aria-hidden="true">✧</span>
                <div><h3>Semua kabar sudah sampai.</h3><p>Notifikasi terbaru tentang kelas dan aktivitasmu akan muncul di sini.</p></div>
            </div>

            <div v-if="user?.role === 'mahasiswa'" class="submission-activity">
                <div class="activity-subheading">
                    <h3>Pengumpulan terbaru</h3>
                    <RouterLink to="/my/submissions">Lihat semua <span aria-hidden="true">↗</span></RouterLink>
                </div>
                <p v-if="submissionsLoading" class="submission-state" role="status">Memuat pengumpulan…</p>
                <p v-else-if="submissionsError" class="submission-state submission-state-error" role="alert">{{ submissionsError }}</p>
                <div v-else-if="recentSubmissions.length" class="activity-timeline submission-timeline">
                    <RouterLink
                        v-for="submission in recentSubmissions"
                        :key="submission.id"
                        :to="`/submissions/${submission.id}`"
                        class="activity-item"
                    >
                        <span class="timeline-marker" :class="{ 'marker-unread': submission.grade }">{{ submission.grade ? '✓' : '' }}</span>
                        <div class="activity-copy">
                            <div class="activity-meta">
                                <span>{{ submission.assignment?.title ?? 'Pengumpulan tugas' }}</span>
                                <time>{{ formatActivityTime(submission.submitted_at) }}</time>
                            </div>
                            <p>{{ submission.assignment?.course?.name ?? 'Mata kuliah' }} · {{ submission.grade ? `Nilai ${submission.grade.score}` : submission.is_late ? 'Dikumpulkan terlambat' : 'Sudah dikumpulkan' }}</p>
                        </div>
                        <span class="activity-arrow" aria-hidden="true">↗</span>
                    </RouterLink>
                </div>
                <div v-else class="activity-empty submission-empty">
                    <span class="activity-empty-icon" aria-hidden="true">✧</span>
                    <div><h3>Belum ada aktivitas pengumpulan.</h3><p>Pengumpulan tugasmu akan muncul di sini.</p></div>
                </div>
            </div>
        </section>

        <section class="dashboard-section shortcuts-section" data-reveal>
            <div class="shortcuts-heading">
                <div>
                    <span class="section-kicker">SELALU DEKAT</span>
                    <h2>Langkah berikutnya?</h2>
                    <p>Semua pintasan penting, tinggal satu sentuhan.</p>
                </div>
                <span class="shortcuts-spark" aria-hidden="true">✳</span>
            </div>
            <div class="shortcut-grid dashboard-stagger">
                <RouterLink v-for="link in quickLinks" :key="link.to" :to="link.to" class="shortcut-link glow-card" :class="`shortcut-${link.tone}`">
                    <span class="shortcut-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <template v-if="link.icon === 'book'"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21z" /><path d="M4 5.5v13A2.5 2.5 0 0 1 6.5 16H20M8 7h8" /></template>
                            <template v-else-if="link.icon === 'users'"><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" /><circle cx="10" cy="7" r="4" /><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" /></template>
                            <template v-else-if="link.icon === 'assignments'"><path d="M8 4h8M9 3h6v3H9z" /><rect x="5" y="5" width="14" height="16" rx="2" /><path d="m8 13 2 2 5-5" /></template>
                            <template v-else-if="link.icon === 'grades'"><path d="M4 19V5M4 19h17" /><path d="m7 15 4-4 3 2 6-7" /></template>
                            <template v-else><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9" /><path d="M10 21h4" /></template>
                        </svg>
                    </span>
                    <span class="shortcut-copy"><strong>{{ link.title }}</strong><small>{{ link.detail }}</small></span>
                    <span class="shortcut-arrow" aria-hidden="true">↗</span>
                </RouterLink>
            </div>
            <div class="dashboard-footer"><span>LaciKampus</span><span>Ruang untuk belajar, tumbuh, dan melangkah.</span><span>06 <i>—</i> 06</span></div>
        </section>
    </div>
</template>
