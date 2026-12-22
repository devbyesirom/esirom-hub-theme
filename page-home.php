<?php
/**
 * Template Name: Home
 * Description: Landing page after sign-in. One card per Hub section the signed-in person can use,
 * with the same visibility rules as the sidebar (staff vs client view, admin-only items, client extras).
 */
if (!defined('ABSPATH')) exit;

show_admin_bar(false);

$api_url = get_option('esirom_api_url', 'https://esirom-hub-backend-production.up.railway.app/api');
$login_url = esc_url(esirom_hub_page_url('login'));
$dashboard_url = esirom_hub_page_url('dashboard');
$workflow_url = esirom_hub_page_url('workflow');

$hub_home_icon = function ($d) {
    return '<svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="' . esc_attr($d) . '"/></svg>';
};
$icons = array(
    'workflow'  => 'M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z',
    'overview'  => 'M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z',
    'vault'     => 'M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z',
    'website'   => 'M17.25 6.75L22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3l-4.5 16.5',
    'insights'  => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
    'reports'   => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
    'events'    => 'M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316zM16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z',
    'posts'     => 'M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z',
    'calendar'  => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5',
    'messages'  => 'M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z',
    'ads'       => 'M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 110-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 01-1.44-4.282m3.102.069a18.03 18.03 0 01-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 018.835 2.535M10.34 6.66a23.847 23.847 0 008.835-2.535m0 0A23.74 23.74 0 0018.795 3m.38 1.125a23.91 23.91 0 011.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 001.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 010 3.46',
    'magnific'  => 'M9.53 16.122a3 3 0 00-5.78 1.128 2.25 2.25 0 01-2.4 2.245 4.5 4.5 0 008.4-2.245c0-.399-.078-.78-.22-1.128zm0 0a15.998 15.998 0 003.388-1.62m-5.043-.025a15.994 15.994 0 011.622-3.395m3.42 3.42a15.995 15.995 0 004.764-4.648l3.876-5.814a1.151 1.151 0 00-1.597-1.597L14.146 6.32a15.996 15.996 0 00-4.649 4.763m3.42 3.42a6.776 6.776 0 00-3.42-3.42',
    'studio'    => 'M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z',
    'news'      => 'M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 01-2.25 2.25M16.5 7.5V18a2.25 2.25 0 002.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 002.25 2.25h13.5M6 7.5h3v3H6v-3z',
    'progress'  => 'M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941',
    'inventory' => 'M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z',
    'admin'     => 'M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281zM15 12a3 3 0 11-6 0 3 3 0 016 0z',
    'brand'     => 'M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3zM6 6h.008v.008H6V6z',
    'content'   => 'M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z',
);

/*
 * Cards and who sees them. `show` is an Alpine expression with the SAME rules as the sidebar
 * (inc/hub-staff-sidebar-nav.php, inc/hub-client-sidebar-nav.php, inc/hub-staff-sidebar-footer.php):
 *   staff  = viewMode !== 'client' && user.role !== 'client'
 *   client = viewMode === 'client' || user.role === 'client'
 */
$staff = "isStaffView";
$client = "isClientView";
$sections = array(
    array('title' => 'Workflow', 'items' => array(
        array('k' => 'workflow', 'name' => 'Workflow', 'desc' => 'Plan concepts, follow production and get content approved for every brand.', 'url' => $workflow_url, 'show' => $staff),
        array('k' => 'overview', 'name' => 'Agency Overview', 'desc' => 'Every brand at a glance: posts against target this month and the team’s workload.', 'url' => esirom_hub_page_url('overview'), 'show' => $staff),
        array('k' => 'vault', 'name' => 'Password Vault', 'desc' => 'Find a brand’s logins and copy the username or password in one click.', 'url' => esirom_hub_page_url('password-vault'), 'show' => $staff),
        array('k' => 'website', 'name' => 'Website Projects', 'desc' => 'Track website builds, tasks and client feedback.', 'url' => esirom_hub_page_url('website-projects'), 'show' => $staff),
        array('k' => 'content', 'name' => 'Content Bank', 'desc' => 'Review your upcoming content and approve it or ask for changes before it goes out.', 'url' => $workflow_url . (strpos($workflow_url, '?') === false ? '?' : '&') . 'tab=contentBank', 'show' => $client),
        array('k' => 'website', 'name' => 'Website Projects', 'desc' => 'Follow your website build and leave feedback for the team.', 'url' => esirom_hub_page_url('website-projects'), 'show' => "isClientView && \$store.clientNav.hasWebsiteProjects"),
    )),
    array('title' => 'Insights', 'items' => array(
        array('k' => 'insights', 'name' => 'Insights', 'desc' => 'Live audience and content performance from Facebook and Instagram.', 'url' => $dashboard_url . '#overview', 'show' => 'true'),
        array('k' => 'reports', 'name' => 'Reports', 'desc' => 'Monthly and End of Year reports, from draft to published.', 'url' => $dashboard_url . '#reports', 'show' => $staff),
        array('k' => 'reports', 'name' => 'Reports', 'desc' => 'Your monthly and End of Year reports from the Esirom team.', 'url' => $dashboard_url . '#reports', 'show' => $client),
        array('k' => 'events', 'name' => 'Event Coverage', 'desc' => 'Photo and video coverage of events, from booking to delivery.', 'url' => $dashboard_url . '#event-coverage', 'show' => 'true'),
    )),
    array('title' => 'Social media', 'items' => array(
        array('k' => 'posts', 'name' => 'Published Posts', 'desc' => 'Everything that has gone out, with each post’s reach and engagement.', 'url' => $dashboard_url . '#content-calendar', 'show' => 'true'),
        array('k' => 'calendar', 'name' => 'Content Calendar', 'desc' => 'What is scheduled and what has gone out, day by day.', 'url' => esirom_hub_page_url('content-calendar'), 'show' => 'true'),
        array('k' => 'messages', 'name' => 'Messages', 'desc' => 'Comments and DMs from Facebook and Instagram in one inbox.', 'url' => esirom_hub_page_url('messages'), 'show' => $staff),
        array('k' => 'ads', 'name' => 'Ads', 'desc' => 'Boost posts and see which ones are running or were boosted before.', 'url' => esirom_hub_page_url('ads'), 'show' => $staff),
        array('k' => 'studio', 'name' => 'AI Studio', 'desc' => 'Draft captions and replies in each brand’s voice.', 'url' => esirom_hub_page_url('ai-studio'), 'show' => "isStaffView && user?.role === 'admin'"),
        array('k' => 'magnific', 'name' => 'Magnific Studio', 'desc' => 'Generate and upscale images, video and audio for any client.', 'url' => esirom_hub_page_url('magnific-studio'), 'show' => $staff),
    )),
    array('title' => 'More', 'items' => array(
        array('k' => 'news', 'name' => 'Latest News', 'desc' => 'Online marketing news from the Esirom blog.', 'url' => esirom_hub_page_url('news'), 'show' => 'true'),
        array('k' => 'vault', 'name' => 'Password Vault', 'desc' => 'Your brand’s logins, shared securely with the Esirom team.', 'url' => esirom_hub_page_url('password-vault'), 'show' => $client),
        array('k' => 'brand', 'name' => 'Brand info', 'desc' => 'Keep your brand details up to date for the team.', 'url' => esirom_hub_page_url('brand-info'), 'show' => 'isClientView && brandInfoOn'),
        array('k' => 'progress', 'name' => 'My Progress', 'desc' => 'Your monthly goals and how the team is tracking.', 'url' => esirom_hub_page_url('progress'), 'show' => $staff),
        array('k' => 'inventory', 'name' => 'Inventory', 'desc' => 'Cameras and kit: what is available and who has it.', 'url' => esirom_hub_page_url('inventory'), 'show' => $staff),
        array('k' => 'admin', 'name' => 'Admin Panel', 'desc' => 'Users, brands, connections and settings.', 'url' => esirom_hub_page_url('admin'), 'show' => "user?.role === 'admin' && viewMode === 'admin'"),
    )),
);
?>
<!DOCTYPE html>
<html lang="en-GB" class="h-full">
<head>
    <meta charset="UTF-8">
    <title>Home — Agency Hub</title>
    <?php esirom_hub_head_assets(array('pwa' => true)); ?>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        const API_URL = '<?php echo esc_js($api_url); ?>';
        const LOGIN_URL = '<?php echo esc_js($login_url); ?>';
    </script>
    <style>
        <?php esirom_hub_layout_styles(); ?>
        .hub-home-card{display:flex;gap:14px;align-items:flex-start;padding:18px;border-radius:16px;border:1px solid #e5e7eb;background:#fff;transition:box-shadow .15s,border-color .15s,transform .15s;text-decoration:none;color:inherit;height:100%}
        .hub-home-card:hover{border-color:#a5b4fc;box-shadow:0 8px 24px rgba(79,70,229,.10);transform:translateY(-1px)}
        .dark .hub-home-card{background:rgba(31,41,55,.6);border-color:#374151}
        .dark .hub-home-card:hover{border-color:#6366f1}
        .hub-home-icon{flex-shrink:0;width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;background:#eef2ff;color:#4f46e5}
        .dark .hub-home-icon{background:rgba(99,102,241,.15);color:#a5b4fc}
    </style>
</head>
<body class="hub-has-mobile-nav h-full bg-gray-50 dark:bg-gray-900 text-gray-900 dark:text-gray-100 pb-16 md:pb-0" x-data="homeApp()" x-init="init()">

<div x-show="!authChecked" class="hub-boot" aria-busy="true">
    <span class="hub-spinner hub-spinner--lg"></span>
    <span>Loading…</span>
</div>

<div x-show="authChecked && !user" x-cloak class="hub-boot">
    <div class="hub-card hub-card--elevated p-8 text-center max-w-sm w-full mx-4">
        <p class="hub-empty__title">You need to sign in</p>
        <p class="hub-empty__text mt-1" x-text="loadError || 'Your session has ended or could not be verified.'"></p>
        <a href="<?php echo $login_url; ?>" class="hub-btn hub-btn--primary hub-btn--block mt-5">Go to sign in</a>
    </div>
</div>

<div x-show="authChecked && user" x-cloak class="hub-app-shell flex flex-col md:flex-row">
    <aside :class="isSidebarOpen ? 'sidebar-expanded' : 'sidebar-collapsed'" class="hub-app-sidebar sidebar hidden md:flex border-r border-gray-200 dark:border-gray-700/50 flex-col flex-shrink-0">
        <?php esirom_hub_staff_sidebar_header(false); ?>
        <nav class="flex-1 px-3 py-4 space-y-3 overflow-y-auto" aria-label="Sections">
            <?php esirom_hub_client_sidebar_nav('home', 'site', false); ?>
            <?php esirom_hub_staff_sidebar_nav('home', 'site', false); ?>
        </nav>
        <div class="p-3 border-t border-gray-200 dark:border-gray-700/50">
            <?php esirom_hub_staff_sidebar_footer('site', false); ?>
        </div>
    </aside>

    <main class="hub-app-main">
        <header class="hub-sticky-header px-4 sm:px-6 py-3">
            <div class="flex items-center justify-between gap-4 flex-wrap">
                <div class="min-w-0">
                    <h1 class="hub-page-title" x-text="greeting()"></h1>
                    <p class="hub-page-subtitle">Everything in the Agency Hub, in one place. Pick where you want to start.</p>
                </div>
                <div class="flex items-center gap-2"><?php esirom_hub_account_menu(); ?></div>
            </div>
        </header>

        <div class="hub-page-content p-4 sm:p-6 space-y-8 max-w-6xl">
            <?php foreach ($sections as $section) :
                $shows = array_map(function ($i) { return '(' . $i['show'] . ')'; }, $section['items']); ?>
            <section x-show="<?php echo esc_attr(implode(' || ', $shows)); ?>">
                <h2 class="text-xs font-semibold uppercase tracking-[0.14em] text-gray-500 dark:text-gray-400 mb-3"><?php echo esc_html($section['title']); ?></h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                    <?php foreach ($section['items'] as $item) : ?>
                    <a x-show="<?php echo esc_attr($item['show']); ?>" x-cloak href="<?php echo esc_url($item['url']); ?>" class="hub-home-card" data-section="<?php echo esc_attr($item['name']); ?>">
                        <span class="hub-home-icon"><?php echo $hub_home_icon($icons[$item['k']]); ?></span>
                        <span class="min-w-0">
                            <span class="block text-[15px] font-semibold text-gray-900 dark:text-white"><?php echo esc_html($item['name']); ?></span>
                            <span class="block mt-1 text-sm leading-snug text-gray-600 dark:text-gray-400"><?php echo esc_html($item['desc']); ?></span>
                        </span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endforeach; ?>
        </div>
    </main>
</div>

<script>
function homeApp() {
    return {
        authChecked: false, loadError: '', user: null, viewMode: 'client', isSidebarOpen: true, brandInfoOn: false,
        showPwModal: false, pwCurrent: '', pwNew: '', pwConfirm: '', pwLoading: false, pwError: '', pwSuccess: '',
        get isStaffView() { return !!this.user && this.viewMode !== 'client' && this.user.role !== 'client'; },
        get isClientView() { return !!this.user && (this.viewMode === 'client' || this.user.role === 'client'); },
        greeting() {
            const h = Number(new Date().toLocaleString('en-GB', { hour: 'numeric', hour12: false, timeZone: 'America/Jamaica' }));
            const part = h < 12 ? 'Good morning' : (h < 17 ? 'Good afternoon' : 'Good evening');
            return this.user && this.user.firstName ? `${part}, ${this.user.firstName}` : part;
        },
        authHeaders() { return { Authorization: `Bearer ${localStorage.getItem('token')}` }; },
        async init() {
            const token = localStorage.getItem('token');
            if (!token) { this.authChecked = true; return; }
            try {
                const res = await fetch(`${API_URL}/auth/me`, { headers: this.authHeaders() });
                if (res.status === 401 || res.status === 403) throw new Error('auth');
                if (!res.ok) throw new Error('server');
                const data = await res.json();
                this.user = data.user; window.HubAuth.setUser(data.user); localStorage.setItem('user', JSON.stringify(data.user));
                this.viewMode = window.HubAuth.applyViewMode(this.user.role === 'client' ? 'client' : undefined);
                if (this.isClientView) {
                    fetch(`${API_URL}/ai-knowledge/status`, { headers: this.authHeaders() })
                        .then((r) => (r.ok ? r.json() : {})).then((d) => { this.brandInfoOn = Boolean(d.enabled); }).catch(() => {});
                }
            } catch (e) {
                if (e && e.message === 'auth') { localStorage.removeItem('token'); localStorage.removeItem('user'); this.user = null; this.loadError = 'Your session has expired. Please sign in again.'; if (window.HubAuth.rememberReturnTo) window.HubAuth.rememberReturnTo(); }
                else { this.user = null; this.loadError = 'We could not verify your session. Please try again in a moment.'; }
            } finally { this.authChecked = true; }
        },
        async changePassword() {
            this.pwError = ''; this.pwSuccess = '';
            if (!this.pwCurrent || !this.pwNew || !this.pwConfirm) { this.pwError = 'All fields are required.'; return; }
            if (this.pwNew.length < 6) { this.pwError = 'Your new password must be at least 6 characters.'; return; }
            if (this.pwNew !== this.pwConfirm) { this.pwError = 'The new passwords do not match.'; return; }
            this.pwLoading = true;
            try {
                const res = await fetch(`${API_URL}/auth/update-password`, {
                    method: 'PUT',
                    headers: { 'Authorization': `Bearer ${localStorage.getItem('token')}`, 'Content-Type': 'application/json' },
                    body: JSON.stringify({ currentPassword: this.pwCurrent, newPassword: this.pwNew })
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.message || 'Failed to update password');
                if (data.token) localStorage.setItem('token', data.token);
                this.pwSuccess = 'Password updated.';
                this.pwCurrent = ''; this.pwNew = ''; this.pwConfirm = '';
                setTimeout(() => { this.showPwModal = false; this.pwSuccess = ''; }, 1500);
            } catch (e) { this.pwError = e.message; } finally { this.pwLoading = false; }
        },
        logout() { localStorage.removeItem('token'); localStorage.removeItem('user'); window.location.href = LOGIN_URL; }
    };
}
</script>
<?php include get_template_directory() . '/inc/change-password-modal.php'; ?>
<?php esirom_hub_mobile_nav('home', 'site'); ?>
</body>
</html>
