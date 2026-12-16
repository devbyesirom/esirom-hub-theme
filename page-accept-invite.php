<?php
/**
 * Template Name: Accept Invite Page
 * Template Post Type: page
 *
 * Admin-issued client invite: the invitee chooses a password and is signed straight in.
 * Backend: GET /invites/lookup, POST /invites/accept (needs backend 1.13.0).
 *
 * @package Esirom_Client_Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

show_admin_bar(false);
nocache_headers();

$login_url = esirom_hub_page_url('login');
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> class="h-full">
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>Accept your invite | <?php bloginfo('name'); ?></title>
    <?php esirom_hub_head_assets(); ?>
    <?php wp_head(); ?>
</head>
<body class="min-h-full antialiased text-gray-900 dark:text-gray-100">
    <div class="hub-auth">
        <aside class="hub-auth__brand" aria-hidden="true">
            <div class="hub-auth__logo-card self-start">
                <img src="<?php echo esc_url(get_template_directory_uri()); ?>/img/agencyhub-by-esirom.png" alt="" class="h-14 w-auto">
            </div>
            <div class="max-w-md">
                <h2 class="text-3xl xl:text-4xl font-bold leading-tight tracking-tight">Welcome to Agency Hub.</h2>
                <p class="mt-4 text-base text-white/80 leading-relaxed">
                    Follow your content, approvals, reports and results in one place. Choose a password and you'll be signed straight in.
                </p>
            </div>
            <p class="text-xs text-white/60">Invite links work once and expire after 7 days. If yours has expired, ask Esirom to send a new one.</p>
        </aside>

        <main class="hub-auth__panel">
            <div class="hub-auth__card">
                <div class="lg:hidden mb-8 flex justify-center">
                    <img src="<?php echo esc_url(get_template_directory_uri()); ?>/img/agencyhub-by-esirom.png" alt="Agency Hub by Esirom" class="h-16 w-auto">
                </div>

                <div class="mb-6">
                    <h1 class="hub-auth__title" id="inviteTitle">Accept your invite</h1>
                    <p class="hub-auth__subtitle" id="inviteSubtitle">Checking your invite…</p>
                </div>

                <form id="acceptInviteForm" class="space-y-4 hidden" novalidate>
                    <div id="successMessage" class="hidden hub-alert hub-alert--success" role="status" aria-live="polite">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <p class="text-sm font-medium"></p>
                    </div>
                    <div id="errorMessage" class="hidden hub-alert hub-alert--error" role="alert" aria-live="assertive">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <p class="text-sm"></p>
                    </div>

                    <div>
                        <label for="inviteEmail" class="hub-label">Email</label>
                        <input id="inviteEmail" type="email" class="hub-input" readonly autocomplete="username">
                    </div>

                    <div>
                        <label for="password" class="hub-label">Choose a password</label>
                        <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"
                               class="hub-input" placeholder="At least 8 characters">
                        <p class="hub-field-hint">Use at least 8 characters. A mix of letters, numbers and symbols is strongest.</p>
                    </div>

                    <div>
                        <label for="confirmPassword" class="hub-label">Confirm password</label>
                        <input id="confirmPassword" name="confirmPassword" type="password" required minlength="8" autocomplete="new-password"
                               class="hub-input" placeholder="Repeat your password">
                    </div>

                    <button type="submit" id="submitBtn" class="hub-btn hub-btn--primary hub-btn--lg hub-btn--block">
                        <span id="btnText">Create my account</span>
                        <svg id="btnSpinner" class="hidden animate-spin !h-4 !w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </button>
                </form>

                <div id="inviteProblem" class="hidden hub-alert hub-alert--error" role="alert">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <p class="text-sm"></p>
                </div>

                <p class="mt-6 text-center">
                    <a href="<?php echo esc_url($login_url); ?>" class="text-sm font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-300 dark:hover:text-brand-200">Already have an account? Sign in</a>
                </p>
            </div>
        </main>
    </div>

    <script>
        (function () {
            const API_URL = typeof ESIROM_API_URL !== 'undefined' ? ESIROM_API_URL : 'https://esirom-hub-backend-production.up.railway.app/api';
            const LOGIN_URL = <?php echo wp_json_encode(esc_url_raw($login_url)); ?>;
            const token = new URLSearchParams(window.location.search).get('token') || '';
            // Keep the token out of the address bar and browser history once read.
            try { history.replaceState(null, '', window.location.pathname); } catch (e) {}

            const form = document.getElementById('acceptInviteForm');
            const title = document.getElementById('inviteTitle');
            const subtitle = document.getElementById('inviteSubtitle');
            const problem = document.getElementById('inviteProblem');
            const emailInput = document.getElementById('inviteEmail');
            const passwordInput = document.getElementById('password');
            const confirmInput = document.getElementById('confirmPassword');
            const submitBtn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            const btnSpinner = document.getElementById('btnSpinner');
            const errorMessage = document.getElementById('errorMessage');
            const successMessage = document.getElementById('successMessage');

            function showProblem(message) {
                subtitle.textContent = 'This invite can’t be used.';
                problem.querySelector('p').textContent = message;
                problem.classList.remove('hidden');
                form.classList.add('hidden');
            }
            function showError(message) {
                errorMessage.querySelector('p').textContent = message;
                errorMessage.classList.remove('hidden');
                successMessage.classList.add('hidden');
            }
            function showSuccess(message) {
                successMessage.querySelector('p').textContent = message;
                successMessage.classList.remove('hidden');
                errorMessage.classList.add('hidden');
            }
            function setBusy(busy, label) {
                submitBtn.disabled = busy;
                btnText.textContent = label || 'Create my account';
                btnSpinner.classList.toggle('hidden', !busy);
            }
            function brandList(names) {
                if (!names.length) return 'your brand';
                if (names.length === 1) return names[0];
                return names.slice(0, -1).join(', ') + ' and ' + names[names.length - 1];
            }

            async function lookup() {
                if (!/^[a-f0-9]{64}$/.test(token)) {
                    showProblem('This invite link is incomplete. Please open it again from your email, or ask Esirom to send a new one.');
                    return;
                }
                try {
                    const res = await fetch(API_URL + '/invites/lookup?token=' + encodeURIComponent(token));
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) {
                        showProblem(data.message || 'This invite link is no longer valid.');
                        return;
                    }
                    const d = data.data;
                    title.textContent = 'Welcome, ' + d.firstName;
                    subtitle.textContent = 'Choose a password to access ' + brandList(d.brands || []) + ' on Agency Hub.';
                    emailInput.value = d.email;
                    form.classList.remove('hidden');
                    passwordInput.focus();
                } catch (e) {
                    showProblem('We could not reach the server. Please try again shortly.');
                }
            }

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const password = passwordInput.value;
                if (password.length < 8) { showError('Your password must be at least 8 characters long.'); passwordInput.focus(); return; }
                if (password !== confirmInput.value) { showError('The two passwords do not match.'); confirmInput.focus(); return; }
                setBusy(true, 'Creating your account…');
                errorMessage.classList.add('hidden');
                try {
                    const res = await fetch(API_URL + '/invites/accept', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ token, password })
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data.success) {
                        if (data.token) {
                            localStorage.setItem('token', data.token);
                            localStorage.removeItem('user');
                            localStorage.removeItem('requirePasswordChange');
                            showSuccess('Your account is ready. Signing you in…');
                        } else {
                            showSuccess(data.message || 'Done. Please sign in.');
                        }
                        setBusy(true, 'Done');
                        setTimeout(() => { window.location.href = LOGIN_URL; }, data.token ? 1200 : 3500);
                    } else {
                        const msg = data.message || (Array.isArray(data.errors) && data.errors.length ? data.errors.map(x => x.msg).join(' ') : '') || 'We could not create your account.';
                        if (res.status === 410) { showProblem(msg); return; }
                        showError(msg);
                        setBusy(false);
                    }
                } catch (err) {
                    showError('We could not reach the server. Please try again shortly.');
                    setBusy(false);
                }
            });

            lookup();
        })();
    </script>

    <?php wp_footer(); ?>
</body>
</html>
