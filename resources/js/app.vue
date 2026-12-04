<template>
    <div class="app-shell" :class="{ 'sidebar-collapsed': sidebarCollapsed, 'sidebar-open': mobileNavOpen, 'admin-ui': user?.role === 'admin', 'lecturer-ui': user?.role === 'dosen' }">
        <Transition name="nav-scrim">
            <button
                v-if="mobileNavOpen"
                class="sidebar-scrim"
                type="button"
                aria-label="Tutup navigasi"
                @click="mobileNavOpen = false"
            />
        </Transition>

        <aside v-if="user" v-show="!isMobileViewport || mobileNavOpen" class="sidebar" :class="{ 'student-sidebar': user.role === 'mahasiswa' }" :style="sidebarStyle" :aria-hidden="isMobileViewport && !mobileNavOpen" :inert="isMobileViewport && !mobileNavOpen" aria-label="Navigasi utama">
            <div class="sidebar-head">
                <RouterLink class="brand" to="/dashboard" aria-label="LaciKampus, dashboard">
                    <span class="brand-mark">L</span>
                    <span class="brand-copy"><strong>LaciKampus</strong><small>Learning Management System</small></span>
                </RouterLink>
                <button
                    v-if="user.role === 'mahasiswa'"
                    class="sidebar-toggle student-sidebar-toggle"
                    type="button"
                    :aria-label="sidebarCollapsed ? 'Buka sidebar' : 'Ciutkan sidebar'"
                    :aria-expanded="!sidebarCollapsed"
                    :title="sidebarCollapsed ? 'Buka navigasi' : 'Ciutkan navigasi'"
                    @click="toggleSidebar"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path :d="sidebarCollapsed ? 'm9 18 6-6-6-6' : 'm15 18-6-6 6-6'" />
                    </svg>
                </button>
            </div>

            <p class="sidebar-caption">MENU UTAMA</p>
            <nav class="sidebar-nav">
                <RouterLink
                    v-for="item in navigation"
                    :key="item.to"
                    :to="item.to"
                    class="sidebar-link"
                    :class="{ 'is-current': isCurrent(item.to) }"
                    :title="sidebarCollapsed ? item.label : undefined"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <template v-if="item.icon === 'home'">
                            <path d="m3 10 9-7 9 7" /><path d="M5 9v11h14V9M9 20v-6h6v6" />
                        </template>
                        <template v-else-if="item.icon === 'courses'">
                            <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21z" /><path d="M4 5.5v13A2.5 2.5 0 0 1 6.5 16H20M8 7h8M8 10h6" />
                        </template>
                        <template v-else-if="item.icon === 'assignments'">
                            <path d="M8 4h8M9 3h6v3H9z" /><rect x="5" y="5" width="14" height="16" rx="2" /><path d="m8 13 2 2 5-5" />
                        </template>
                        <template v-else-if="item.icon === 'users'">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" /><circle cx="10" cy="7" r="4" /><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                        </template>
                        <template v-else-if="item.icon === 'grades'">
                            <path d="M4 19V5M4 19h17" /><path d="m7 15 4-4 3 2 6-7" />
                        </template>
                        <template v-else-if="item.icon === 'inbox'">
                            <path d="M4 4h16v16H4z" /><path d="M4 13h4l2 3h4l2-3h4" />
                        </template>
                        <template v-else-if="item.icon === 'bell'">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9" /><path d="M10 21h4" />
                        </template>
                        <template v-else>
                            <circle cx="12" cy="12" r="3" /><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.5.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.5-.9l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.8l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.5-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.5.9l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1-.1 1.7Z" transform="translate(-1 -1) scale(1.08)" />
                        </template>
                    </svg>
                    <span class="sidebar-link-label">{{ item.label }}</span>
                </RouterLink>
            </nav>

            <div class="sidebar-bottom">
                <div class="sidebar-profile">
                    <span class="profile-avatar">{{ initials }}</span>
                    <span class="profile-copy"><strong>{{ user.name }}</strong><small>{{ roleLabel }}</small></span>
                </div>
                <p class="sidebar-note">Institut Teknologi Kalimantan</p>
            </div>
        </aside>

        <main class="app-main">
            <header v-if="user" class="topbar">
                <div class="topbar-leading">
                    <button
                        v-if="user.role !== 'mahasiswa' || isMobileViewport"
                        class="sidebar-toggle"
                        type="button"
                        :aria-label="isNavigationOpen ? 'Ciutkan sidebar' : 'Buka sidebar'"
                        :aria-expanded="isNavigationOpen"
                        title="Ciutkan atau buka navigasi"
                        @click="toggleSidebar"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path :d="isNavigationOpen ? 'm15 18-6-6 6-6' : 'm9 18 6-6-6-6'" />
                        </svg>
                    </button>
                    <div class="topbar-context">
                        <span class="topbar-kicker">LaciKampus</span>
                        <strong>{{ currentPageTitle }}</strong>
                    </div>
                </div>

                <div class="topbar-actions">
                    <div class="notif-menu-container" ref="notifDropdownRef">
                        <button
                            class="header-icon-button notif-bell-btn"
                            type="button"
                            @click.stop="toggleDropdown"
                            :aria-expanded="dropdownOpen"
                            aria-label="Notifikasi"
                            title="Notifikasi"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9" /><path d="M10 21h4" />
                            </svg>
                            <span v-if="unreadCount > 0" class="notif-badge">{{ unreadCount > 99 ? '99+' : unreadCount }}</span>
                        </button>

                        <transition name="dropdown-anim">
                            <div v-if="dropdownOpen" class="notif-dropdown" @click.stop>
                                <div class="notif-dropdown-header">
                                    <div class="notif-title-area">
                                        <span class="notif-title">Notifikasi</span>
                                        <span v-if="unreadCount > 0" class="notif-counter-tag">{{ unreadCount }} baru</span>
                                    </div>
                                    <button v-if="unreadCount > 0" class="notif-mark-all-btn" type="button" @click="markAllAsRead">
                                        Tandai semua dibaca
                                    </button>
                                </div>
                                <div class="notif-dropdown-body">
                                    <div v-if="loadingNotifs" class="notif-loading" role="status">Memuat notifikasi…</div>
                                    <div v-else-if="notificationError" class="notif-empty-state" role="alert">{{ notificationError }}</div>
                                    <div v-else-if="!recentNotifications.length" class="notif-empty-state">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9" /><path d="M10 21h4" /></svg>
                                        <p>Tidak ada notifikasi baru.</p>
                                    </div>
                                    <div v-else class="notif-items-list">
                                        <article
                                            v-for="item in recentNotifications"
                                            :key="item.id"
                                            class="notif-card"
                                            :class="{ 'is-unread': !item.read_at }"
                                            @click="handleNotificationClick(item)"
                                        >
                                            <span v-if="!item.read_at" class="notif-card-indicator" />
                                            <div class="notif-card-content">
                                                <div class="notif-card-top">
                                                    <h4 class="notif-card-title">{{ item.data?.title ?? item.data?.judul ?? 'Pemberitahuan' }}</h4>
                                                    <span class="notif-card-time">{{ formatTime(item.created_at) }}</span>
                                                </div>
                                                <p class="notif-card-message">{{ item.data?.message ?? item.data?.pesan ?? 'Ada pembaruan aktivitas.' }}</p>
                                                <button v-if="!item.read_at" class="notif-item-read-action" type="button" @click.stop="markAsRead(item)">Tandai dibaca</button>
                                            </div>
                                        </article>
                                    </div>
                                </div>
                                <div class="notif-dropdown-footer">
                                    <RouterLink to="/notifications" class="notif-see-all-link" @click="dropdownOpen = false">Lihat semua notifikasi <span aria-hidden="true">→</span></RouterLink>
                                </div>
                            </div>
                        </transition>
                    </div>

                    <button
                        class="header-icon-button theme-toggle"
                        type="button"
                        :aria-label="theme === 'dark' ? 'Gunakan tema terang' : 'Gunakan tema gelap'"
                        :title="theme === 'dark' ? 'Tema terang' : 'Tema gelap'"
                        @click="toggleTheme"
                    >
                        <svg v-if="theme === 'dark'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="4" /><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42" />
                        </svg>
                        <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z" />
                        </svg>
                    </button>

                    <RouterLink class="header-profile" to="/settings" :title="user.name">
                        <span class="profile-avatar">{{ initials }}</span>
                        <span class="header-profile-copy"><strong>{{ user.name }}</strong><small>{{ roleLabel }}</small></span>
                    </RouterLink>
                    <button class="button button-quiet logout-button" type="button" @click="logout">Keluar</button>
                </div>
            </header>

            <div v-if="authError" class="auth-error-wrap"><p class="error" role="alert">{{ authError }}</p></div>
            <div class="page-wrap" :class="{ 'page-wrap-wide': route.name === 'dashboard' }">
                <RouterView @authenticated="loadUser" />
            </div>
        </main>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, provide, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { getErrorMessage, setToken } from './api';

const router = useRouter();
const route = useRoute();
const user = ref(null);
const authError = ref('');
const notifDropdownRef = ref(null);
const dropdownOpen = ref(false);
const loadingNotifs = ref(false);
const unreadCount = ref(0);
const recentNotifications = ref([]);
const notificationError = ref('');
const mobileNavOpen = ref(false);
const sidebarCollapsed = ref(localStorage.getItem('lacikampus-sidebar-collapsed') === 'true');
const isMobileViewport = ref(window.matchMedia('(max-width: 760px)').matches);
const storedTheme = localStorage.getItem('lacikampus-theme');
const theme = ref(storedTheme === 'dark' || storedTheme === 'light'
    ? storedTheme
    : (window.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'));

const navigation = computed(() => {
    const items = [{ to: '/dashboard', label: 'Dashboard', icon: 'home' }];
    if (user.value?.role === 'admin') {
        items.push(
            { to: '/courses', label: 'Mata kuliah', icon: 'courses' },
            { to: '/users', label: 'Pengguna', icon: 'users' },
        );
    } else {
        items.push({ to: '/my/courses', label: 'Kelas saya', icon: 'courses' });
        if (user.value?.role === 'mahasiswa') {
            items.push(
                { to: '/my/submissions', label: 'Pengumpulan', icon: 'assignments' },
                { to: '/my/grade-summary', label: 'Rekap Nilai', icon: 'grades' },
            );
        }
    }
    items.push(
        { to: '/notifications', label: 'Notifikasi', icon: 'bell' },
        { to: '/settings', label: 'Pengaturan', icon: 'settings' },
    );
    return items;
});

const roleLabel = computed(() => ({
    mahasiswa: 'Mahasiswa',
    dosen: 'Dosen pengajar',
    admin: 'Administrator',
}[user.value?.role] ?? 'Pengguna'));

const initials = computed(() => (user.value?.name ?? 'L')
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0])
    .join('')
    .toUpperCase());

const currentPageTitle = computed(() => {
    const titles = {
        dashboard: 'Dashboard',
        'my-courses': 'Kelas saya',
        courses: 'Mata kuliah',
        'my-submissions': 'Pengumpulan saya',
        'my-grade-summary': 'Rekap Nilai',
        notifications: 'Notifikasi',
        settings: 'Pengaturan',
        users: 'Pengguna',
    };
    return titles[route.name] ?? 'Ruang belajar';
});

const isNavigationOpen = computed(() => isMobileViewport.value
    ? mobileNavOpen.value
    : !sidebarCollapsed.value);
const sidebarStyle = computed(() => {
    return !isMobileViewport.value && sidebarCollapsed.value
        ? { width: '78px', flexBasis: '78px' }
        : {};
});

provide('recentNotifications', recentNotifications);

function applyTheme(value) {
    document.documentElement.dataset.theme = value;
    document.documentElement.style.colorScheme = value;
}

applyTheme(theme.value);

function toggleTheme() {
    theme.value = theme.value === 'dark' ? 'light' : 'dark';
    localStorage.setItem('lacikampus-theme', theme.value);
    applyTheme(theme.value);
}

function toggleSidebar() {
    if (isMobileViewport.value) {
        mobileNavOpen.value = !mobileNavOpen.value;
        return;
    }
    sidebarCollapsed.value = !sidebarCollapsed.value;
    const preferenceKey = user.value?.role === 'mahasiswa'
        ? 'lacikampus-student-sidebar-collapsed'
        : 'lacikampus-sidebar-collapsed';
    localStorage.setItem(preferenceKey, String(sidebarCollapsed.value));
}

function updateViewportMode() {
    isMobileViewport.value = window.matchMedia('(max-width: 760px)').matches;
    if (!isMobileViewport.value) mobileNavOpen.value = false;
}

function isCurrent(path) {
    return path === '/dashboard' ? route.path === path : route.path === path || route.path.startsWith(`${path}/`);
}

async function loadUser() {
    try {
        const { data } = await api.get('/me');
        user.value = data.data;
        const preferenceKey = user.value.role === 'mahasiswa'
            ? 'lacikampus-student-sidebar-collapsed'
            : 'lacikampus-sidebar-collapsed';
        sidebarCollapsed.value = localStorage.getItem(preferenceKey) === 'true';
        authError.value = '';
        await fetchNotifications();
    } catch {
        setToken(null);
        user.value = null;
        if (router.currentRoute.value.name !== 'login') router.replace({ name: 'login' });
    }
}

async function fetchNotifications() {
    if (!localStorage.getItem('kampuslms_token')) return;
    loadingNotifs.value = true;
    notificationError.value = '';
    try {
        const [countRes, listRes] = await Promise.all([
            api.get('/notifications/unread-count'),
            api.get('/notifications', { params: { per_page: 5 } }),
        ]);
        if (countRes.data?.data) {
            unreadCount.value = countRes.data.data.unread_count ?? countRes.data.data.count ?? 0;
        }
        if (Array.isArray(listRes.data?.data)) {
            recentNotifications.value = listRes.data.data;
            if (!countRes.data?.data) unreadCount.value = recentNotifications.value.filter((item) => !item.read_at).length;
        }
    } catch (error) {
        notificationError.value = getErrorMessage(error);
        console.error('Unable to load notifications.', error);
    } finally {
        loadingNotifs.value = false;
    }
}

function toggleDropdown() {
    dropdownOpen.value = !dropdownOpen.value;
    if (dropdownOpen.value) fetchNotifications();
}

function handleDocumentClick(event) {
    if (notifDropdownRef.value && !notifDropdownRef.value.contains(event.target)) dropdownOpen.value = false;
}

function handleKeyDown(event) {
    if (event.key === 'Escape') {
        dropdownOpen.value = false;
        mobileNavOpen.value = false;
    }
}

async function markAsRead(item) {
    try {
        await api.post(`/notifications/${item.id}/read`);
        item.read_at = new Date().toISOString();
        if (unreadCount.value > 0) unreadCount.value--;
        window.dispatchEvent(new CustomEvent('notifications-updated'));
    } catch (error) {
        console.error('Unable to mark notification as read.', error);
    }
}

async function markAllAsRead() {
    try {
        await api.post('/notifications/read-all');
        recentNotifications.value.forEach((item) => { item.read_at = new Date().toISOString(); });
        unreadCount.value = 0;
        window.dispatchEvent(new CustomEvent('notifications-updated'));
    } catch (error) {
        console.error('Unable to mark all notifications as read.', error);
    }
}

function handleNotificationClick(item) {
    if (!item.read_at) markAsRead(item);
    const targetUrl = item.data?.url;
    if (targetUrl) {
        const path = targetUrl.replace(/^https?:\/\/[^/]+/, '');
        if (path.startsWith('/')) router.push(path);
        else window.location.href = targetUrl;
    }
    dropdownOpen.value = false;
}

function formatTime(isoString) {
    if (!isoString) return '';
    return new Date(isoString).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    });
}

async function logout() {
    try {
        await api.post('/auth/logout');
    } finally {
        setToken(null);
        user.value = null;
        dropdownOpen.value = false;
        router.push({ name: 'login' });
    }
}

onMounted(() => {
    applyTheme(theme.value);
    if (localStorage.getItem('kampuslms_token')) loadUser();
    window.addEventListener('keydown', handleKeyDown);
    window.addEventListener('click', handleDocumentClick);
    window.addEventListener('resize', updateViewportMode, { passive: true });
    window.addEventListener('notifications-updated', fetchNotifications);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleKeyDown);
    window.removeEventListener('click', handleDocumentClick);
    window.removeEventListener('resize', updateViewportMode);
    window.removeEventListener('notifications-updated', fetchNotifications);
});

watch(() => route.fullPath, () => {
    dropdownOpen.value = false;
    mobileNavOpen.value = false;
    if (localStorage.getItem('kampuslms_token')) {
        if (!user.value) loadUser();
        else fetchNotifications();
    }
});
</script>
