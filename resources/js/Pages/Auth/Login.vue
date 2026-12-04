<script setup>
import { ref } from 'vue';
import { usePageData } from '../../composables/usePageData';

const page = usePageData('login');
const passwordVisible = ref(false);
const submitting = ref(false);

async function submitLogin() {
    if (submitting.value) return;

    submitting.value = true;
    try {
        await page.login();
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <section class="login-page">
        <div class="login-frame">
            <aside class="login-brand-panel">
                <div class="login-brand">
                    <span class="login-mark" aria-hidden="true">L</span>
                    <span class="login-brand-name">
                        <strong>LaciKampus</strong>
                        <small>Sistem pembelajaran kampus</small>
                    </span>
                </div>

                <div class="login-message">
                    <span class="login-overline">PLATFORM PEMBELAJARAN KAMPUS</span>
                    <h2>Kelola pembelajaran kampus.</h2>
                    <p>Akses materi, ikuti perkuliahan, dan lihat perkembangan belajar.</p>

                    <div class="login-highlight">
                        <span class="highlight-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21z" />
                                <path d="M4 5.5v13A2.5 2.5 0 0 1 6.5 16H20M8 7h8M8 10h6" />
                            </svg>
                        </span>
                        <span>
                            <strong>Fitur pembelajaran</strong>
                            <small>Akses mata kuliah, materi, dan tugas.</small>
                        </span>
                    </div>
                </div>

                <p class="login-brand-footer">Institut Teknologi Kalimantan</p>
                <span class="login-decoration login-decoration-one" aria-hidden="true" />
                <span class="login-decoration login-decoration-two" aria-hidden="true" />
            </aside>

            <div class="login-form-panel">
                <header class="login-heading">
                    <span class="login-kicker">LOGIN</span>
                    <h1>Masuk ke LaciKampus</h1>
                    <p>Gunakan email kampus dan kata sandi akun Anda.</p>
                </header>

                <form class="login-form" @submit.prevent="submitLogin">
                    <p v-if="page.error.value" class="login-error" role="alert">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" />
                            <path d="M12 8v4M12 16h.01" />
                        </svg>
                        {{ page.error.value }}
                    </p>

                    <div class="login-field">
                        <label for="login-email">Email kampus</label>
                        <div class="login-input-wrap">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="14" rx="2" />
                                <path d="m3 7 9 6 9-6" />
                            </svg>
                            <input
                                id="login-email"
                                v-model="page.form.email"
                                type="email"
                                name="email"
                                autocomplete="username"
                                placeholder="nama@kampus.ac.id"
                                required
                            >
                        </div>
                    </div>

                    <div class="login-field">
                        <label for="login-password">Kata sandi</label>
                        <div class="login-input-wrap">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="4" y="10" width="16" height="11" rx="2" />
                                <path d="M8 10V7a4 4 0 1 1 8 0v3M12 14v3" />
                            </svg>
                            <input
                                id="login-password"
                                v-model="page.form.password"
                                :type="passwordVisible ? 'text' : 'password'"
                                name="password"
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi"
                                required
                            >
                            <button
                                class="password-toggle"
                                type="button"
                                :aria-label="passwordVisible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                :aria-pressed="passwordVisible"
                                @click="passwordVisible = !passwordVisible"
                            >
                                <svg v-if="passwordVisible" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8" />
                                    <path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c5.5 0 9 7 9 7a15.7 15.7 0 0 1-3.1 3.8M6.2 6.2C3.9 7.7 2 12 2 12s3.5 7 10 7a10.5 10.5 0 0 0 4-.8" />
                                </svg>
                                <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
                                    <circle cx="12" cy="12" r="2.5" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button class="button login-submit" type="submit" :disabled="submitting">
                        <svg v-if="submitting" class="login-spinner" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" opacity=".25" />
                            <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                        </svg>
                        <span>{{ submitting ? 'Memeriksa akun…' : 'Masuk ke LaciKampus' }}</span>
                        <svg v-if="!submitting" class="login-submit-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6" />
                        </svg>
                    </button>
                </form>

                <p class="login-form-footer">Gunakan akun kampus yang terdaftar.</p>
            </div>
        </div>
    </section>
</template>

<style scoped>
.login-page {
    display: grid;
    min-height: calc(100dvh - 76px);
    place-items: center;
    padding: clamp(18px, 4vw, 52px);
    background:
        radial-gradient(circle at 10% 12%, color-mix(in srgb, var(--powder) 24%, transparent), transparent 28%),
        radial-gradient(circle at 92% 84%, color-mix(in srgb, var(--pink) 14%, transparent), transparent 27%),
        var(--dashboard-canvas);
}
.login-frame {
    display: grid;
    width: min(1080px, 100%);
    min-height: 610px;
    grid-template-columns: 1fr .92fr;
    overflow: hidden;
    border: 1px solid var(--dashboard-line);
    border-radius: 26px;
    background: var(--dashboard-card);
    box-shadow: var(--shadow);
}
.login-brand-panel {
    position: relative;
    display: flex;
    min-width: 0;
    flex-direction: column;
    justify-content: space-between;
    overflow: hidden;
    padding: clamp(32px, 5vw, 58px);
    background: linear-gradient(145deg, var(--blue-deep), var(--blue) 62%, var(--mauve));
    color: var(--surface);
}
.login-brand, .login-brand-name { display: flex; }
.login-brand { position: relative; z-index: 1; align-items: center; gap: 12px; }
.login-mark {
    display: grid;
    width: 46px;
    height: 46px;
    flex: 0 0 auto;
    place-items: center;
    border: 1px solid color-mix(in srgb, var(--surface) 38%, transparent);
    border-radius: 14px;
    background: color-mix(in srgb, var(--surface) 16%, transparent);
    font-size: 1.45rem;
    font-weight: 800;
}
.login-brand-name { flex-direction: column; gap: 2px; }
.login-brand-name strong { font-size: 1.04rem; letter-spacing: -.02em; }
.login-brand-name small { color: color-mix(in srgb, var(--surface) 78%, transparent); font-size: .73rem; }
.login-message { position: relative; z-index: 1; max-width: 390px; margin: 56px 0; }
.login-overline, .login-kicker { font-size: .7rem; font-weight: 800; letter-spacing: .15em; }
.login-overline { color: color-mix(in srgb, var(--surface) 80%, transparent); }
.login-message h2 { max-width: 360px; margin: 16px 0 14px; font-size: clamp(2rem, 3.3vw, 3rem); letter-spacing: -.045em; line-height: 1.12; }
.login-message > p { max-width: 365px; color: color-mix(in srgb, var(--surface) 82%, transparent); font-size: .98rem; line-height: 1.75; }
.login-highlight {
    display: flex;
    align-items: center;
    gap: 13px;
    margin-top: 32px;
    padding: 14px;
    border: 1px solid color-mix(in srgb, var(--surface) 22%, transparent);
    border-radius: 15px;
    background: color-mix(in srgb, var(--surface) 11%, transparent);
    backdrop-filter: blur(8px);
}
.highlight-icon { display: grid; width: 40px; height: 40px; flex: 0 0 auto; place-items: center; border-radius: 12px; background: color-mix(in srgb, var(--surface) 18%, transparent); }
.highlight-icon svg { width: 21px; height: 21px; }
.login-highlight > span:last-child { display: flex; min-width: 0; flex-direction: column; gap: 3px; }
.login-highlight strong { font-size: .88rem; }
.login-highlight small { color: color-mix(in srgb, var(--surface) 76%, transparent); font-size: .78rem; }
.login-brand-footer { position: relative; z-index: 1; margin: 0; color: color-mix(in srgb, var(--surface) 76%, transparent); font-size: .8rem; }
.login-decoration { position: absolute; z-index: 0; display: block; border: 1px solid color-mix(in srgb, var(--surface) 16%, transparent); border-radius: 50%; pointer-events: none; }
.login-decoration-one { top: 17%; right: -130px; width: 310px; height: 310px; }
.login-decoration-two { right: -72px; bottom: -132px; width: 270px; height: 270px; }
.login-form-panel { display: flex; min-width: 0; flex-direction: column; justify-content: center; padding: clamp(32px, 5vw, 66px); }
.login-heading { margin-bottom: 30px; }
.login-kicker { color: var(--blue-deep); }
.login-heading h1 { margin: 10px 0 8px; color: var(--dashboard-ink); font-size: clamp(1.8rem, 2.5vw, 2.25rem); letter-spacing: -.04em; line-height: 1.15; }
.login-heading p, .login-form-footer { color: var(--dashboard-muted); font-size: .92rem; line-height: 1.6; }
.login-heading p { margin: 0; }
.login-form { display: flex; flex-direction: column; gap: 19px; }
.login-field { display: flex; min-width: 0; flex-direction: column; gap: 8px; }
.login-field label { color: var(--dashboard-ink); font-size: .87rem; font-weight: 700; }
.login-input-wrap {
    display: flex;
    min-width: 0;
    min-height: 50px;
    align-items: center;
    gap: 11px;
    padding: 0 13px;
    border: 1px solid var(--dashboard-line);
    border-radius: 12px;
    background: var(--dashboard-canvas);
    color: var(--dashboard-muted);
    transition: border-color 160ms ease, box-shadow 160ms ease, background 160ms ease;
}
.login-input-wrap > svg { width: 19px; height: 19px; flex: 0 0 auto; }
#app .login-form .login-input-wrap input {
    width: 100%;
    min-width: 0;
    max-width: none;
    padding: 12px 0;
    border: 0;
    background: transparent;
    box-shadow: none;
    color: var(--dashboard-ink);
    outline: 0;
}
#app .login-form .login-input-wrap input::placeholder { color: var(--dashboard-muted); opacity: .76; }
#app .login-form .login-input-wrap:focus-within {
    border-color: var(--blue);
    background: var(--dashboard-card);
    box-shadow: 0 0 0 4px color-mix(in srgb, var(--blue) 16%, transparent);
}
#app .login-form .login-input-wrap input:focus { border: 0; box-shadow: none; }
.password-toggle { display: grid; width: 34px; height: 34px; flex: 0 0 auto; place-items: center; padding: 0; border: 0; border-radius: 9px; background: transparent; color: var(--dashboard-muted); cursor: pointer; transition: background 160ms ease, color 160ms ease; }
.password-toggle:hover { background: color-mix(in srgb, var(--blue) 12%, transparent); color: var(--blue-deep); }
.password-toggle svg { width: 19px; height: 19px; }
.login-error { display: flex; align-items: flex-start; gap: 9px; margin: 0; padding: 12px 13px; border: 1px solid color-mix(in srgb, var(--danger) 24%, var(--dashboard-line)); border-radius: 11px; background: color-mix(in srgb, var(--danger) 8%, var(--dashboard-card)); color: var(--danger); font-size: .88rem; line-height: 1.5; }
.login-error svg { width: 18px; height: 18px; flex: 0 0 auto; margin-top: 1px; }
#app .login-submit { width: 100%; min-height: 50px; justify-content: center; gap: 10px; margin-top: 5px; border-radius: 12px; color: var(--surface); }
#app .login-submit:hover { color: var(--surface); }
.login-submit-arrow { width: 18px; height: 18px; }
.login-spinner { width: 18px; height: 18px; animation: login-spin .8s linear infinite; }
.login-form-footer { margin: 22px 0 0; text-align: center; }
@keyframes login-spin { to { transform: rotate(360deg); } }
@media (max-width: 820px) {
    .login-page { min-height: calc(100dvh - 67px); padding: 24px; }
    .login-frame { max-width: 620px; min-height: 0; grid-template-columns: 1fr; }
    .login-brand-panel { min-height: 280px; padding: 30px 34px; }
    .login-message { max-width: 480px; margin: 28px 0; }
    .login-message h2 { max-width: 480px; font-size: clamp(1.8rem, 6vw, 2.5rem); }
    .login-highlight { max-width: 390px; margin-top: 22px; }
    .login-brand-footer { display: none; }
    .login-form-panel { padding: 38px clamp(28px, 7vw, 58px) 42px; }
}
@media (max-width: 480px) {
    .login-page { min-height: calc(100dvh - 67px); padding: 13px; }
    .login-frame { border-radius: 20px; }
    .login-brand-panel { min-height: 245px; padding: 23px 22px; }
    .login-mark { width: 41px; height: 41px; border-radius: 12px; }
    .login-brand-name strong { font-size: .98rem; }
    .login-brand-name small { font-size: .68rem; }
    .login-message { margin: 26px 0 18px; }
    .login-message h2 { margin: 11px 0 9px; font-size: 1.8rem; }
    .login-message > p { margin: 0; font-size: .88rem; line-height: 1.6; }
    .login-highlight { margin-top: 18px; padding: 11px; }
    .highlight-icon { width: 36px; height: 36px; }
    .login-highlight small { font-size: .72rem; }
    .login-form-panel { padding: 30px 22px 28px; }
    .login-heading { margin-bottom: 23px; }
    .login-heading h1 { font-size: 1.8rem; }
    .login-form { gap: 16px; }
    .login-form-footer { margin-top: 18px; font-size: .83rem; }
}
@media (prefers-reduced-motion: reduce) {
    .login-input-wrap, .password-toggle { transition: none; }
    .login-spinner { animation-duration: 1.6s; }
}
</style>
