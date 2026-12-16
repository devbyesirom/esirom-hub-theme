<?php
/**
 * Shared <head> assets for every Agency Hub page template.
 *
 * Outputs: viewport/theme meta, favicons (and PWA manifest when requested),
 * Inter font, Tailwind Play CDN with the shared brand config, the Hub design
 * system stylesheet, the dark-mode bootstrap (runs before first paint), the
 * `ESIROM_API_URL` / `ESIROM_SUPER_ADMIN_EMAILS` / `ESIROM_LOGIN_URL` globals
 * and the `HubAuth` helper (js/hub-auth.js) used by every page script. On app
 * pages (everything except sign-in, registration and password reset) it also
 * installs the HubAuth disabled-account guard, which signs the user out as
 * soon as the backend answers 403 ACCOUNT_DISABLED.
 *
 * Expects (all optional):
 *   $hub_head = [
 *     'pwa'              => bool    include manifest + iOS web-app meta (default false)
 *     'tailwind_plugins' => string  e.g. 'forms,typography' (default '')
 *     'description'      => string  meta description
 *   ]
 */

if (!defined('ABSPATH')) {
    exit;
}

$hub_head = isset($hub_head) && is_array($hub_head) ? $hub_head : array();
$hub_head_pwa = !empty($hub_head['pwa']);
$hub_head_plugins = isset($hub_head['tailwind_plugins']) ? trim((string) $hub_head['tailwind_plugins']) : '';
$hub_head_description = isset($hub_head['description']) ? (string) $hub_head['description'] : '';

$hub_theme_uri = get_template_directory_uri();
$hub_theme_ver = wp_get_theme()->get('Version');
$hub_api_url = get_option('esirom_api_url', 'https://esirom-hub-backend-production.up.railway.app/api');
$hub_login_url = esirom_hub_page_url('login');
$hub_head_auth_page = is_page_template(array('page-login.php', 'page-register.php', 'page-reset-password.php', 'page-accept-invite.php'));
$hub_tailwind_src = 'https://cdn.tailwindcss.com' . ($hub_head_plugins !== '' ? '?plugins=' . rawurlencode($hub_head_plugins) : '');
?>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#4F46E5">
<meta name="color-scheme" content="light dark">
<?php if ($hub_head_description !== '') : ?>
<meta name="description" content="<?php echo esc_attr($hub_head_description); ?>">
<?php endif; ?>
<link rel="icon" type="image/png" href="<?php echo esc_url($hub_theme_uri . '/img/agencyhub-icon.png'); ?>">
<link rel="apple-touch-icon" href="<?php echo esc_url($hub_theme_uri . '/img/agencyhub-icon.png'); ?>">
<?php if ($hub_head_pwa) : ?>
<link rel="manifest" href="<?php echo esc_url($hub_theme_uri . '/manifest.json'); ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="Agency Hub">
<?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script>
    window.tailwindCDNWarning = false;
    window.ESIROM_API_URL = <?php echo wp_json_encode(esc_url_raw($hub_api_url)); ?>;
    window.ESIROM_SUPER_ADMIN_EMAILS = <?php echo wp_json_encode(array_values(esirom_hub_super_admin_emails())); ?>;
    window.ESIROM_LOGIN_URL = <?php echo wp_json_encode(esc_url_raw($hub_login_url)); ?>;
    // Verbose diagnostics are opt-in: run localStorage.setItem('hubDebug', '1') in the console.
    window.hubDebug = function () {
        try {
            if (localStorage.getItem('hubDebug') === '1') { console.log.apply(console, arguments); }
        } catch (e) { /* storage unavailable */ }
    };
    // Only real http(s) URLs may become links. A bare file name or relative path would resolve against the Hub
    // itself (hub.esirom.com/Poster.psd) and land on the 404 page. "drive.google.com/..." gets https:// added.
    window.hubSafeUrl = function (value) {
        var v = typeof value === 'string' ? value.trim() : '';
        if (!v) { return ''; }
        if (/^(?:www\.)?(?:drive|docs)\.google\.com\//i.test(v)) { v = 'https://' + v; }
        try {
            var u = new URL(v);
            return (u.protocol === 'http:' || u.protocol === 'https:') && /\./.test(u.hostname) ? v : '';
        } catch (e) { return ''; }
    };
    // The PSD / source files field must be a Google Drive link (mirrors isGoogleDriveUrl in the Hub backend, utils/safeUrl.js).
    // Accepts drive.google.com folders / files / open?id=, docs.google.com documents, and drive.app.goo.gl short links.
    window.hubIsDriveUrl = function (value) {
        var v = typeof value === 'string' ? value.trim() : '';
        if (!v) { return false; }
        if (/^(?:www\.)?(?:drive|docs)\.google\.com\//i.test(v)) { v = 'https://' + v; }
        var u;
        try { u = new URL(v); } catch (e) { return false; }
        if (u.protocol !== 'https:' && u.protocol !== 'http:') { return false; }
        var host = u.hostname.toLowerCase();
        var path = u.pathname;
        var id = '[A-Za-z0-9_-]{10,}';
        var idParam = new RegExp('^' + id + '$').test(u.searchParams.get('id') || '');
        if (host === 'drive.app.goo.gl') { return path.replace(/\//g, '').length > 0; }
        if (host === 'drive.google.com') {
            if (new RegExp('^/drive/(?:u/\\d+/)?folders/' + id + '/?$').test(path)) { return true; }
            if (new RegExp('^/file/(?:u/\\d+/)?d/' + id + '(?:/.*)?$').test(path)) { return true; }
            return (path === '/open' || path === '/uc' || path === '/folderview') && idParam;
        }
        if (host === 'docs.google.com') {
            if (new RegExp('^/(?:document|spreadsheets|presentation|forms|file)/(?:u/\\d+/)?d/' + id + '(?:/.*)?$').test(path)) { return true; }
            return path === '/open' && idParam;
        }
        return false;
    };
    // Text colours chosen in the colour picker (concept description / caption) must stay readable in both modes.
    // Returns CSS custom properties; .hub-readable-text (hub-layout CSS below) picks the light or dark one.
    window.hubReadableStyle = function (value, kind) {
        var fallbackLight = kind === 'caption' ? '#6B7280' : '#111827';
        var fallbackDark = kind === 'caption' ? '#D1D5DB' : '#F3F4F6';
        var rgb = hubParseColour(value);
        var light = fallbackLight, dark = fallbackDark;
        if (rgb) {
            var css = '#' + rgb.map(function (n) { return ('0' + n.toString(16)).slice(-2); }).join('');
            light = hubContrast(rgb, [255, 255, 255]) >= 3 ? css : fallbackLight;
            dark = hubContrast(rgb, [55, 65, 81]) >= 3 ? css : fallbackDark;
        }
        return '--hub-text-light:' + light + ';--hub-text-dark:' + dark;
    };
    function hubParseColour(value) {
        var v = typeof value === 'string' ? value.trim().toLowerCase() : '';
        var m;
        if (!v) { return null; }
        if (v === 'white') { return [255, 255, 255]; }
        if (v === 'black') { return [0, 0, 0]; }
        if ((m = v.match(/^#([0-9a-f]{3})$/))) { return m[1].split('').map(function (c) { return parseInt(c + c, 16); }); }
        if ((m = v.match(/^#([0-9a-f]{6})(?:[0-9a-f]{2})?$/))) { return [0, 2, 4].map(function (i) { return parseInt(m[1].substr(i, 2), 16); }); }
        if ((m = v.match(/^rgba?\(\s*(\d+)[\s,]+(\d+)[\s,]+(\d+)/))) { return [m[1], m[2], m[3]].map(function (n) { return Math.min(255, parseInt(n, 10)); }); }
        return null;
    }
    function hubLuminance(c) {
        var f = c.map(function (n) { n = n / 255; return n <= 0.03928 ? n / 12.92 : Math.pow((n + 0.055) / 1.055, 2.4); });
        return 0.2126 * f[0] + 0.7152 * f[1] + 0.0722 * f[2];
    }
    function hubContrast(a, b) {
        var l1 = hubLuminance(a), l2 = hubLuminance(b);
        return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
    }
    (function () {
        try {
            if (localStorage.getItem('theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        } catch (e) { /* storage unavailable */ }
    })();
</script>
<script src="<?php echo esc_url($hub_theme_uri . '/js/hub-auth.js?ver=' . rawurlencode($hub_theme_ver)); ?>"></script>
<?php if (!$hub_head_auth_page) : ?>
<script>window.HubAuth && window.HubAuth.installDisabledAccountGuard();</script>
<?php endif; ?>
<script src="<?php echo esc_url($hub_tailwind_src); ?>"></script>
<script>
    tailwind.config = {
        darkMode: 'class',
        theme: {
            extend: {
                fontFamily: { sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'sans-serif'] },
                colors: {
                    brand: {
                        50: '#eef2ff', 100: '#e0e7ff', 200: '#c7d2fe', 300: '#a5b4fc', 400: '#818cf8',
                        500: '#6366f1', 600: '#4f46e5', 700: '#4338ca', 800: '#3730a3', 900: '#312e81', 950: '#1e1b4b'
                    }
                },
                boxShadow: {
                    hub: '0 1px 2px rgba(15, 23, 42, 0.04), 0 8px 24px rgba(15, 23, 42, 0.06)',
                    'hub-lg': '0 12px 40px rgba(15, 23, 42, 0.14)'
                },
                borderRadius: { hub: '0.75rem' }
            }
        }
    };
</script>
<link rel="stylesheet" href="<?php echo esc_url($hub_theme_uri . '/style.css?ver=' . rawurlencode($hub_theme_ver)); ?>">
<link rel="stylesheet" href="<?php echo esc_url($hub_theme_uri . '/css/hub-ui.css?ver=' . rawurlencode($hub_theme_ver)); ?>">
