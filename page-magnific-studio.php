<?php
/**
 * Template Name: Magnific Studio
 * Description: Image, video and audio generation with Magnific — staff and admins only
 */
if (!defined('ABSPATH')) exit;

show_admin_bar(false);

$api_url = get_option('esirom_api_url', 'https://esirom-hub-backend-production.up.railway.app/api');
$login_url = esc_url(esirom_hub_page_url('login'));
$dashboard_url = esc_url(esirom_hub_page_url('dashboard'));
$workflow_url = esc_url(esirom_hub_page_url('workflow'));
?>
<!DOCTYPE html>
<html lang="en-GB" class="h-full">
<head>
    <meta charset="UTF-8">
    <title>Magnific Studio — Agency Hub</title>
    <?php esirom_hub_head_assets(array('pwa' => true)); ?>
    <script src="<?php echo esc_url(get_template_directory_uri() . '/js/magnific.js?ver=' . rawurlencode(wp_get_theme()->get('Version'))); ?>"></script>
    <script src="<?php echo esc_url(get_template_directory_uri() . '/js/magnific-library.js?ver=' . rawurlencode(wp_get_theme()->get('Version'))); ?>"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        const API_URL = '<?php echo esc_js($api_url); ?>';
        const LOGIN_URL = '<?php echo esc_js($login_url); ?>';
        const DASHBOARD_URL = '<?php echo esc_js($dashboard_url); ?>';
        const WORKFLOW_URL = '<?php echo esc_js($workflow_url); ?>';
    </script>
    <style>
        <?php esirom_hub_layout_styles(); ?>
    </style>
</head>
<body class="hub-has-mobile-nav h-full bg-gray-50 dark:bg-gray-900 text-gray-900 dark:text-gray-100 pb-16 md:pb-0" x-data="magnificStudio()" x-init="init()">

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
            <?php esirom_hub_staff_sidebar_nav('magnific_studio', 'site', false); ?>
        </nav>
        <div class="p-3 border-t border-gray-200 dark:border-gray-700/50">
            <?php esirom_hub_staff_sidebar_footer('site', false); ?>
        </div>
    </aside>

    <main class="hub-app-main">
        <header class="hub-sticky-header px-4 sm:px-6 py-3">
            <div class="flex items-center justify-between gap-3 flex-wrap">
                <div class="min-w-0 flex-1">
                    <h1 class="hub-page-title">Magnific Studio</h1>
                    <p class="hub-page-subtitle hidden sm:block">Images, video and audio for our clients. Every generation is logged against a client.</p>
                </div>
                <div class="order-last w-full sm:order-none sm:w-auto flex items-center gap-2 sm:gap-3">
                    <div x-show="mgConfig && usedThisMonth() !== null" class="rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-1.5 leading-tight" data-testid="mg-usage-pill"
                         :title="monthlyCap() !== null ? 'Your credits used this month out of your cap' : 'Your credits used this month'">
                        <p class="text-xs font-semibold tabular-nums text-gray-900 dark:text-white"
                           x-text="formatCredits(usedThisMonth()) + (monthlyCap() !== null ? ' / ' + formatCredits(monthlyCap()) : '') + ' credits'"></p>
                        <div x-show="monthlyCap() !== null" class="mt-1 h-1 w-full rounded-full bg-gray-200 dark:bg-gray-700 overflow-hidden">
                            <div class="h-full" :class="usagePercent() >= 100 ? 'bg-red-500' : usagePercent() >= 80 ? 'bg-amber-500' : 'bg-indigo-500'" :style="'width:' + usagePercent() + '%'"></div>
                        </div>
                        <p class="text-[10px] text-gray-500 dark:text-gray-400">your month</p>
                    </div>
                    <div x-show="isAdmin() && mgConfig && accountRemaining() !== null" class="rounded-full border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/40 px-3 py-1.5 leading-tight" data-testid="mg-account-pill">
                        <p class="text-xs font-semibold tabular-nums text-emerald-800 dark:text-emerald-200" x-text="formatCredits(accountRemaining())"></p>
                        <p class="text-[10px] text-emerald-700 dark:text-emerald-300">account credits left</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 ml-auto">
                    <?php esirom_hub_account_menu(true); ?>
                </div>
            </div>
            <div class="hub-segmented mt-3 max-w-full overflow-x-auto" role="tablist" x-show="isStaff()">
                <button type="button" role="tab" class="hub-segmented__item !px-2 sm:!px-3" :class="tab === 'create' ? 'is-active' : ''" :aria-selected="tab === 'create'" @click="tab = 'create'">Create</button>
                <button type="button" role="tab" class="hub-segmented__item !px-2 sm:!px-3" :class="tab === 'stock' ? 'is-active' : ''" :aria-selected="tab === 'stock'" @click="openStock()" data-testid="mg-tab-stock">Stock</button>
                <button type="button" role="tab" class="hub-segmented__item !px-2 sm:!px-3" :class="tab === 'history' ? 'is-active' : ''" :aria-selected="tab === 'history'" @click="openHistory()" data-testid="mg-tab-history">Earlier <span class="hidden sm:inline">Magnific </span>history</button>
                <button type="button" role="tab" class="hub-segmented__item !px-2 sm:!px-3" :class="tab === 'usage' ? 'is-active' : ''" :aria-selected="tab === 'usage'" @click="openUsage()">Usage &amp; Audit</button>
            </div>
        </header>

        <div class="hub-page-content p-4 sm:p-6 space-y-4">
            <div x-show="mgConfigError && !mgConfig" x-cloak class="hub-alert hub-alert--error flex items-center justify-between gap-3 flex-wrap" data-testid="mg-config-error">
                <span x-text="mgConfigError"></span>
                <button type="button" class="hub-btn hub-btn--secondary hub-btn--sm" @click="bootStudio()">Try again</button>
            </div>
            <div x-show="accessDisabled()" x-cloak class="hub-alert hub-alert--warning">Your Magnific access is switched off. Ask an admin to turn it back on.</div>

            <!-- ============ CREATE ============ -->
            <div x-show="tab === 'create'" class="space-y-4">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-3" role="tablist" aria-label="Type of work">
                    <template x-for="c in categories()" :key="c.id">
                        <button type="button" role="tab" :data-testid="'mg-category-' + c.id" :aria-selected="category === c.id" @click="selectCategory(c.id)"
                                class="text-left rounded-xl border px-3 py-2.5 transition-colors min-w-0"
                                :class="category === c.id ? 'border-indigo-600 bg-indigo-600 text-white dark:border-indigo-500 dark:bg-indigo-600' : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-800 dark:text-gray-200 hover:border-indigo-400'">
                            <span class="block text-sm font-semibold" x-text="c.label"></span>
                            <span class="hidden lg:block mt-0.5 text-xs leading-snug" :class="category === c.id ? 'text-indigo-100' : 'text-gray-500 dark:text-gray-400'" x-text="c.blurb"></span>
                        </button>
                    </template>
                </div>

                <div class="grid grid-cols-1 xl:grid-cols-[minmax(0,26rem)_minmax(0,1fr)] gap-4 items-start">
                    <!-- Composer -->
                    <form class="hub-card p-4 space-y-4" @submit.prevent="generate()">
                        <div class="rounded-xl border-2 p-3" :class="clientId ? 'border-gray-200 dark:border-gray-700' : 'border-amber-400 dark:border-amber-500 bg-amber-50 dark:bg-amber-950/30'">
                            <label class="block">
                                <span class="hub-label">Client <span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span></span>
                                <select class="hub-select w-full" required data-testid="mg-client" @change="clientId = $event.target.value">
                                    <option value="" :selected="!clientId">Choose who this is for…</option>
                                    <template x-for="c in clientOptions()" :key="c.id">
                                        <option :value="c.id" :selected="c.id === clientId" x-text="c.name"></option>
                                    </template>
                                </select>
                            </label>
                        </div>

                        <div x-show="conceptId" x-cloak class="hub-alert hub-alert--info flex items-center justify-between gap-2">
                            <span class="min-w-0">Linked to concept: <a class="underline font-medium break-words" :href="conceptLink(conceptId)" x-text="conceptTitle || 'Open concept'"></a></span>
                            <button type="button" class="text-sm underline shrink-0" @click="conceptId = ''; conceptTitle = ''">Unlink</button>
                        </div>

                        <?php include get_template_directory() . '/inc/magnific-controls.php'; ?>

                        <!-- Reference images -->
                        <div x-show="canUseReferences()" x-cloak data-testid="mg-references" @dragover.prevent @drop.prevent="addReferences($event.dataTransfer.files)">
                            <span class="hub-label flex items-baseline justify-between gap-2">
                                <span x-text="'Reference images' + (inputSpec().required ? ' *' : ' (optional)')"></span>
                                <span class="text-xs font-normal tabular-nums" x-text="refs.length + ' of ' + maxReferences()"></span>
                            </span>
                            <div class="flex gap-2 flex-wrap">
                                <template x-for="(r, i) in refs" :key="r.url">
                                    <div class="relative h-20 w-20" data-testid="mg-reference">
                                        <img :src="r.url" :alt="r.name" class="h-full w-full rounded-lg border border-gray-200 dark:border-gray-700 object-cover">
                                        <button type="button" class="absolute -right-1.5 -top-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900" :aria-label="'Remove reference ' + (i + 1)" title="Remove" @click="removeReference(i)">&times;</button>
                                    </div>
                                </template>
                                <template x-for="n in refsUploading" :key="'up' + n">
                                    <span class="flex h-20 w-20 items-center justify-center rounded-lg bg-gray-100 dark:bg-gray-900"><span class="hub-spinner hub-spinner--sm"></span></span>
                                </template>
                                <label x-show="refs.length + refsUploading < maxReferences()" class="flex h-20 w-20 cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-gray-300 dark:border-gray-600 text-center text-xs text-gray-600 dark:text-gray-300 hover:border-indigo-400 focus-within:border-indigo-500">
                                    <span>Add images</span>
                                    <input type="file" class="sr-only" accept="image/*" multiple data-testid="mg-reference-input" @change="addReferences($event.target.files); $event.target.value = ''">
                                </label>
                            </div>
                            <p x-show="refsError" class="mt-1 text-xs text-red-700 dark:text-red-300" x-text="refsError"></p>
                        </div>

                        <!-- Source upload, with the end frame beside the start frame -->
                        <div x-show="category !== 'image_generate' && (inputSpec().show || endFrameField())" x-cloak class="grid grid-cols-1 gap-3" :class="endFrameField() && inputSpec().show ? 'sm:grid-cols-2' : ''">
                        <div x-show="inputSpec().show" class="min-w-0">
                            <span class="hub-label" x-text="inputSpec().label + (inputSpec().required ? ' *' : '')"></span>
                            <label x-show="!sourceUsable()" data-testid="mg-dropzone"
                                   class="flex flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed px-4 py-6 text-center cursor-pointer transition-colors"
                                   :class="source.dragging ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-950/40' : 'border-gray-300 dark:border-gray-600 hover:border-indigo-400'"
                                   @dragover.prevent="source.dragging = true" @dragleave.prevent="source.dragging = false" @drop.prevent="dropSource($event)">
                                <span x-show="source.uploading" class="hub-spinner"></span>
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-200" x-text="source.uploading ? 'Uploading…' : 'Drag a file here or browse'"></span>
                                <input type="file" class="sr-only" :accept="inputSpec().accept" @change="uploadSource($event.target.files[0]); $event.target.value = ''">
                            </label>
                            <template x-if="sourceUsable()">
                                <div class="flex flex-wrap items-center gap-3 rounded-xl border border-gray-200 dark:border-gray-700 p-2">
                                    <template x-if="source.kind === 'image'"><img :src="source.url" alt="Source" class="h-16 w-16 rounded-lg object-cover"></template>
                                    <template x-if="source.kind === 'video'"><video :src="source.url" muted preload="metadata" class="h-16 w-24 rounded-lg object-cover bg-black"></video></template>
                                    <template x-if="source.kind === 'audio'"><audio :src="source.url" controls class="max-w-[12rem]"></audio></template>
                                    <span class="min-w-0 flex-1 truncate text-sm" x-text="source.name"></span>
                                    <button type="button" class="hub-btn hub-btn--ghost hub-btn--sm" @click="clearSource()">Remove</button>
                                </div>
                            </template>
                            <p x-show="source.error" class="mt-1 text-xs text-red-700 dark:text-red-300" x-text="source.error"></p>
                        </div>
                        <?php $mg_section = 'frame'; include get_template_directory() . '/inc/magnific-fields.php'; ?>
                        </div>

                        <label class="block">
                            <span class="hub-label" x-text="promptLabel()"></span>
                            <textarea class="hub-textarea w-full" rows="5" x-model="prompt" data-testid="mg-prompt" :placeholder="promptPlaceholder()"></textarea>
                        </label>

                        <?php include get_template_directory() . '/inc/magnific-estimate.php'; ?>

                        <p x-show="generateError" x-cloak class="hub-alert hub-alert--error" x-text="generateError"></p>
                        <button type="submit" class="hub-btn hub-btn--primary hub-btn--lg hub-btn--block" :disabled="!!blockedReason() || generating" data-testid="mg-generate">
                            <span x-show="generating" class="hub-spinner hub-spinner--sm"></span>
                            <span x-text="generating ? 'Starting…' : generateLabel()"></span>
                        </button>
                        <p x-show="blockedReason()" class="text-xs text-center text-gray-600 dark:text-gray-400" x-text="blockedReason()"></p>
                    </form>

                    <!-- Feed -->
                    <section class="min-w-0 space-y-3" aria-label="Generations">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="hub-section-title mr-auto">Generations</h2>
                            <div class="hub-segmented">
                                <button type="button" class="hub-segmented__item" :class="feedScope === 'mine' ? 'is-active' : ''" @click="feedScope = 'mine'; loadFeed()">Mine</button>
                                <button type="button" class="hub-segmented__item" :class="feedScope === 'all' ? 'is-active' : ''" @click="feedScope = 'all'; loadFeed()">Team</button>
                            </div>
                            <select class="hub-select !w-auto max-w-full" aria-label="Filter by client" @change="feedClient = $event.target.value; loadFeed()">
                                <option value="" :selected="!feedClient">All clients</option>
                                <template x-for="c in clientOptions()" :key="c.id">
                                    <option :value="c.id" :selected="c.id === feedClient" x-text="c.name"></option>
                                </template>
                            </select>
                        </div>

                        <p x-show="feedError" x-cloak class="hub-alert hub-alert--error" x-text="feedError"></p>
                        <div x-show="feedLoading && !feed.length" class="hub-card p-8 flex justify-center"><span class="hub-spinner"></span></div>
                        <div x-show="!feedLoading && !feed.length && !feedError" x-cloak class="hub-card hub-empty">
                            <p class="hub-empty__title">Nothing here yet</p>
                            <p class="hub-empty__text">Choose a client, describe what you need and press Generate.</p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-start">
                            <template x-for="g in feed" :key="g.id">
                                <article class="hub-card p-3 space-y-2 min-w-0" data-testid="mg-generation" :data-generation-id="g.id" :class="[highlightId === g.id ? 'ring-2 ring-indigo-500' : '', isWide(g) ? 'md:col-span-2' : '']">
                                    <div x-show="g.state === 'pending' && !g.stalled" class="rounded-lg bg-gray-100 dark:bg-gray-900 px-4 py-6 space-y-3">
                                        <div class="flex items-center gap-3">
                                            <span class="hub-spinner"></span>
                                            <span class="text-sm text-gray-700 dark:text-gray-300" x-text="g.count > 1 && g.outputs.length ? g.outputs.length + ' of ' + g.count + ' ready… this updates on its own.' : g.count > 1 ? 'Generating ' + g.count + ' results… this updates on its own.' : 'Generating… this updates on its own.'"></span>
                                        </div>
                                        <div x-show="g.count > 1 && g.count > g.outputs.length && g.category !== 'audio'" class="grid gap-2" :class="gridColumns(g)" aria-hidden="true">
                                            <template x-for="n in Math.max(0, g.count - g.outputs.length)" :key="n"><span class="aspect-square rounded-lg bg-gray-200 dark:bg-gray-800 animate-pulse"></span></template>
                                        </div>
                                    </div>
                                    <div x-show="g.stalled" x-cloak class="hub-alert hub-alert--warning flex items-center justify-between gap-2 flex-wrap">
                                        <span>We've stopped checking on this one.</span>
                                        <button type="button" class="underline text-sm" @click="recheck(g)">Check again</button>
                                    </div>
                                    <div x-show="g.state === 'failed'" class="hub-alert" :class="g.blocked ? 'hub-alert--warning' : 'hub-alert--error'">
                                        <p><strong x-text="g.blocked ? 'Blocked, no credits used. ' : 'Failed. '"></strong><span x-text="g.error || (g.blocked ? 'This would have gone over the monthly cap.' : 'This generation did not finish.')"></span></p>
                                    </div>

                                    <p x-show="g.state === 'done' && g.error" x-cloak class="hub-alert hub-alert--warning" x-text="g.error"></p>
                                    <p x-show="g.state === 'done' && g.outputs.length > 1 && canSave(g, g.outputs[0]) && !canSaveOutput(1)" x-cloak class="text-xs text-gray-600 dark:text-gray-400" x-text="firstOnlyText()"></p>
                                    <div x-show="g.outputs.length" class="grid gap-3 items-start" :class="gridColumns(g)" data-testid="mg-outputs">
                                        <template x-for="(o, i) in g.outputs" :key="o.url">
                                            <div class="min-w-0">
                                                <?php include get_template_directory() . '/inc/magnific-output.php'; ?>
                                                <?php include get_template_directory() . '/inc/magnific-output-actions.php'; ?>
                                            </div>
                                        </template>
                                    </div>

                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="hub-badge hub-badge--brand" x-text="clientName(g)"></span>
                                        <span class="hub-badge" x-text="toolLabel(g.category, g.tool)"></span>
                                        <span x-show="g.model" class="hub-badge" x-text="modelLabel(g.category, g.tool, g.model)"></span>
                                    </div>
                                    <div x-show="g.prompt" x-data="{ open: false }">
                                        <p class="text-sm text-gray-700 dark:text-gray-300 break-words whitespace-pre-line" :class="open ? '' : 'line-clamp-3'" x-text="g.prompt" data-testid="mg-feed-prompt"></p>
                                        <button type="button" x-show="isLongPrompt(g.prompt)" class="text-xs text-indigo-700 dark:text-indigo-300 underline" @click="open = !open" x-text="open ? 'Show less' : 'Show full prompt'"></button>
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400" x-text="[g.userName, g.credits !== null && !g.blocked ? formatCredits(g.credits) + ' credits' : '', formatDateTime(g.createdAt)].filter(Boolean).join(' · ')"></p>
                                    <a x-show="g.conceptId" class="block text-xs text-indigo-700 dark:text-indigo-300 underline" :href="conceptLink(g.conceptId)" x-text="g.conceptTitle ? 'Concept: ' + g.conceptTitle : 'Open linked concept'"></a>

                                    <button type="button" class="hub-btn hub-btn--ghost hub-btn--sm" @click="reuseSettings(g)">Reuse settings</button>
                                </article>
                            </template>
                        </div>
                        <button type="button" x-show="feedPage < feedPages" x-cloak class="hub-btn hub-btn--secondary hub-btn--block" :disabled="feedLoading" @click="loadFeed(feedPage + 1)">Load more</button>
                    </section>
                </div>
            </div>

            <!-- ============ STOCK AND EARLIER HISTORY (staff only) ============ -->
            <template x-if="isStaff()">
                <div>
                    <?php include get_template_directory() . '/inc/magnific-stock.php'; ?>
                    <?php include get_template_directory() . '/inc/magnific-history.php'; ?>
                </div>
            </template>

            <!-- ============ USAGE & AUDIT (all staff; limits editable by admins) ============ -->
            <template x-if="isStaff()">
                <div x-show="tab === 'usage'" class="space-y-4" data-testid="mg-usage">
                    <div class="flex items-end gap-3 flex-wrap">
                        <label class="block">
                            <span class="hub-label">Month</span>
                            <input type="month" class="hub-input dark:[color-scheme:dark]" x-model="month" @change="loadUsage(); loadStockLog(1); loadAudit(1)">
                        </label>
                        <span x-show="usageLoading" class="hub-spinner hub-spinner--sm mb-3"></span>
                    </div>
                    <p x-show="usageError" x-cloak class="hub-alert hub-alert--error" x-text="usageError"></p>

                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                        <template x-for="k in kpis()" :key="k.label">
                            <div class="hub-stat flex flex-col min-w-0">
                                <span class="hub-stat__label" x-text="k.label"></span>
                                <span class="hub-stat__value tabular-nums" x-text="k.value"></span>
                                <span class="text-xs text-gray-500 dark:text-gray-400" x-text="k.note"></span>
                            </div>
                        </template>
                    </div>

                    <section class="hub-card p-4 space-y-3">
                        <h2 class="hub-section-title">By Staff Member</h2>
                        <div class="hub-table-wrap">
                            <table class="hub-table">
                                <thead>
                                    <tr><th>Staff member</th><th class="is-numeric">Client work</th><th class="is-numeric">Internal / Esirom</th><th class="is-numeric">Total</th><th class="is-numeric">Generations</th><th>Monthly cap</th><th>Enabled</th><template x-if="isAdmin()"><th><span class="sr-only">Save</span></th></template></tr>
                                </thead>
                                <tbody>
                                    <template x-for="r in usage.staff" :key="r.userId">
                                        <tr data-testid="mg-staff-row">
                                            <td><span class="font-medium" x-text="r.name"></span></td>
                                            <td class="is-numeric" x-text="formatCredits(r.clientCredits)"></td>
                                            <td class="is-numeric" x-text="formatCredits(r.internalCredits)"></td>
                                            <td class="is-numeric font-semibold" x-text="formatCredits(r.total)"></td>
                                            <td class="is-numeric" x-text="formatCredits(r.count)"></td>
                                            <td>
                                                <template x-if="isAdmin()"><input type="number" min="0" step="1" class="hub-input w-28 dark:[color-scheme:dark]" placeholder="No cap" :aria-label="'Monthly cap for ' + r.name" x-model="r.capDraft" @keydown.enter.prevent="saveLimit(r)"></template>
                                                <template x-if="!isAdmin()"><span class="tabular-nums whitespace-nowrap" data-testid="mg-cap-text" x-text="r.cap === null ? 'No cap' : formatCredits(r.cap)"></span></template>
                                            </td>
                                            <td>
                                                <template x-if="!isAdmin()"><span class="hub-badge" :class="r.enabled ? 'hub-badge--success' : 'hub-badge--danger'" data-testid="mg-enabled-badge" x-text="r.enabled ? 'Enabled' : 'Off'"></span></template>
                                                <template x-if="isAdmin()"><button type="button" role="switch" :aria-checked="r.enabled" :aria-label="'Magnific access for ' + r.name" @click="toggleEnabled(r)" :disabled="r.saving"
                                                        class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors" :class="r.enabled ? 'bg-indigo-600' : 'bg-gray-300 dark:bg-gray-600'">
                                                    <span class="inline-block h-4 w-4 rounded-full bg-white transition-transform" :class="r.enabled ? 'translate-x-6' : 'translate-x-1'"></span>
                                                </button></template>
                                            </td>
                                            <template x-if="isAdmin()"><td><button type="button" class="hub-btn hub-btn--secondary hub-btn--sm" :disabled="r.saving || String(r.capDraft ?? '') === String(r.cap ?? '')" @click="saveLimit(r)" x-text="r.saving ? 'Saving…' : 'Save cap'"></button></td></template>
                                        </tr>
                                    </template>
                                    <tr x-show="!usage.staff.length"><td :colspan="isAdmin() ? 8 : 7" class="text-center text-gray-500 dark:text-gray-400 py-4">No staff usage for this month.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <div class="grid grid-cols-1 2xl:grid-cols-2 gap-4 items-start">
                        <section class="hub-card p-4 space-y-3 min-w-0">
                            <h2 class="hub-section-title">By Client</h2>
                            <div class="hub-table-wrap">
                                <table class="hub-table">
                                    <thead><tr><th>Client</th><th class="is-numeric">Generations</th><th class="is-numeric">Credits</th></tr></thead>
                                    <tbody>
                                        <template x-for="r in usage.clients" :key="r.key">
                                            <tr><td x-text="r.name"></td><td class="is-numeric" x-text="formatCredits(r.count)"></td><td class="is-numeric font-semibold" x-text="formatCredits(r.credits)"></td></tr>
                                        </template>
                                        <tr x-show="!usage.clients.length"><td colspan="3" class="text-center text-gray-500 dark:text-gray-400 py-4">No client usage for this month.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                        <section class="hub-card p-4 space-y-3 min-w-0">
                            <h2 class="hub-section-title">By Tool / Category</h2>
                            <div class="hub-table-wrap">
                                <table class="hub-table">
                                    <thead><tr><th>Category</th><th>Tool</th><th class="is-numeric">Generations</th><th class="is-numeric">Credits</th></tr></thead>
                                    <tbody>
                                        <template x-for="r in usage.tools" :key="r.key">
                                            <tr><td x-text="r.category ? categoryLabel(r.category) : '—'"></td><td x-text="r.tool ? toolLabel(r.category, r.tool) : 'All tools'"></td><td class="is-numeric" x-text="formatCredits(r.count)"></td><td class="is-numeric font-semibold" x-text="formatCredits(r.credits)"></td></tr>
                                        </template>
                                        <tr x-show="!usage.tools.length"><td colspan="4" class="text-center text-gray-500 dark:text-gray-400 py-4">No tool usage for this month.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>

                    <?php include get_template_directory() . '/inc/magnific-stock-log.php'; ?>

                    <section class="hub-card p-4 space-y-3 min-w-0" data-testid="mg-audit">
                        <div class="flex items-baseline justify-between gap-2 flex-wrap">
                            <h2 class="hub-section-title">Full Audit Log</h2>
                            <span class="text-xs text-gray-500 dark:text-gray-400" x-show="audit.total !== null" x-text="formatCredits(audit.total) + ' entries'"></span>
                        </div>
                        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-2">
                            <input type="search" class="hub-input col-span-2 md:col-span-3 xl:col-span-1" placeholder="Search prompts…" aria-label="Search prompts" x-model="audit.search" @input.debounce.400ms="loadAudit(1)">
                            <select class="hub-select" aria-label="Filter by staff member" @change="audit.userId = $event.target.value; loadAudit(1)">
                                <option value="">All staff</option>
                                <template x-for="r in usage.staff" :key="r.userId"><option :value="r.userId" :selected="r.userId === audit.userId" x-text="r.name"></option></template>
                            </select>
                            <select class="hub-select" aria-label="Filter by client" @change="audit.clientId = $event.target.value; loadAudit(1)">
                                <option value="">All clients</option>
                                <template x-for="c in auditClients()" :key="c.id"><option :value="c.id" :selected="c.id === audit.clientId" x-text="c.name"></option></template>
                            </select>
                            <select class="hub-select" aria-label="Filter by category" @change="audit.category = $event.target.value; audit.tool = ''; loadAudit(1)">
                                <option value="">All categories</option>
                                <template x-for="c in categories()" :key="c.id"><option :value="c.id" :selected="c.id === audit.category" x-text="c.label"></option></template>
                            </select>
                            <select class="hub-select" aria-label="Filter by tool" @change="audit.tool = $event.target.value; loadAudit(1)">
                                <option value="">All tools</option>
                                <template x-for="t in auditTools()" :key="t.key"><option :value="t.id" :selected="t.id === audit.tool" x-text="t.label"></option></template>
                            </select>
                            <select class="hub-select" aria-label="Filter by status" @change="audit.status = $event.target.value; loadAudit(1)">
                                <option value="">Any status</option>
                                <option value="queued">Queued</option>
                                <option value="processing">Processing</option>
                                <option value="completed">Completed</option>
                                <option value="failed">Failed or blocked</option>
                            </select>
                        </div>
                        <p x-show="audit.error" x-cloak class="hub-alert hub-alert--error" x-text="audit.error"></p>
                        <div class="hub-table-wrap">
                            <table class="hub-table">
                                <thead><tr><th>Preview</th><th>Prompt</th><th>Staff</th><th>Client</th><th>Concept</th><th>Tool</th><th>Status</th><th class="is-numeric">Credits</th><th>When</th></tr></thead>
                                <tbody>
                                    <template x-for="g in audit.items" :key="g.id">
                                        <tr data-testid="mg-audit-row">
                                            <td>
                                                <template x-if="g.outputs.length && g.outputs[0].kind === 'image'">
                                                    <button type="button" @click="zoom(g.outputs[0].url)" aria-label="View full size"><img :src="g.outputs[0].url" alt="" loading="lazy" class="h-12 w-12 min-w-[3rem] rounded-md object-cover"></button>
                                                </template>
                                                <template x-if="g.outputs.length && g.outputs[0].kind !== 'image'">
                                                    <a :href="g.outputs[0].url" target="_blank" rel="noopener" class="text-indigo-700 dark:text-indigo-300 underline text-xs whitespace-nowrap" x-text="g.outputs[0].kind === 'video' ? 'Play video' : 'Play audio'"></a>
                                                </template>
                                                <span x-show="g.outputs.length > 1" class="block text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap" x-text="g.outputs.length + ' results'"></span>
                                                <span x-show="!g.outputs.length">—</span>
                                            </td>
                                            <td x-data="{ open: false }">
                                                <p class="min-w-[14rem] max-w-sm text-xs break-words whitespace-pre-line" :class="open ? '' : 'line-clamp-3'" x-text="g.prompt || '—'"></p>
                                                <button type="button" x-show="isLongPrompt(g.prompt)" class="text-xs text-indigo-700 dark:text-indigo-300 underline" @click="open = !open" x-text="open ? 'Show less' : 'Show full prompt'"></button>
                                            </td>
                                            <td class="whitespace-nowrap" x-text="g.userName || '—'"></td>
                                            <td class="whitespace-nowrap" x-text="clientName(g)"></td>
                                            <td>
                                                <a x-show="g.conceptId" :href="conceptLink(g.conceptId)" class="text-indigo-700 dark:text-indigo-300 underline text-xs" x-text="g.conceptTitle || 'Open'"></a>
                                                <span x-show="!g.conceptId">—</span>
                                            </td>
                                            <td class="whitespace-nowrap text-xs">
                                                <span x-text="toolLabel(g.category, g.tool)"></span>
                                                <span class="block text-gray-500 dark:text-gray-400" x-text="g.model ? modelLabel(g.category, g.tool, g.model) : ''"></span>
                                            </td>
                                            <td>
                                                <span class="hub-badge" :class="g.state === 'done' ? 'hub-badge--success' : g.state === 'failed' ? 'hub-badge--danger' : 'hub-badge--warning'" x-text="g.state === 'done' ? 'Completed' : g.blocked ? 'Blocked' : g.state === 'failed' ? 'Failed' : 'In progress'"></span>
                                                <span x-show="g.state === 'failed' && g.error" class="mt-1 block min-w-[10rem] max-w-xs text-xs text-gray-600 dark:text-gray-400" x-text="g.error"></span>
                                            </td>
                                            <td class="is-numeric" x-text="g.blocked ? '0' : formatCredits(g.credits)"></td>
                                            <td class="whitespace-nowrap text-xs" x-text="formatDateTime(g.createdAt)"></td>
                                        </tr>
                                    </template>
                                    <tr x-show="!audit.items.length"><td colspan="9" class="text-center text-gray-500 dark:text-gray-400 py-4" x-text="audit.loading ? 'Loading…' : 'No entries match these filters.'"></td></tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="flex items-center justify-between gap-2" x-show="audit.pages > 1">
                            <button type="button" class="hub-btn hub-btn--secondary hub-btn--sm" :disabled="audit.page <= 1 || audit.loading" @click="loadAudit(audit.page - 1)">Previous</button>
                            <span class="text-xs text-gray-600 dark:text-gray-400" x-text="'Page ' + audit.page + ' of ' + audit.pages"></span>
                            <button type="button" class="hub-btn hub-btn--secondary hub-btn--sm" :disabled="audit.page >= audit.pages || audit.loading" @click="loadAudit(audit.page + 1)">Next</button>
                        </div>
                    </section>
                </div>
            </template>
        </div>
    </main>
</div>

<?php include get_template_directory() . '/inc/magnific-pickers.php'; ?>
<?php include get_template_directory() . '/inc/magnific-library-viewer.php'; ?>

<!-- Image lightbox -->
<div x-show="lightbox" x-cloak class="fixed inset-0 z-[110] bg-black/90 flex items-center justify-center p-4" @click="lightbox = ''" @keydown.escape.window="lightbox = ''" role="dialog" aria-modal="true" aria-label="Full size image">
    <button type="button" class="absolute top-4 right-4 text-white text-3xl leading-none" aria-label="Close">&times;</button>
    <img :src="lightbox || ''" alt="Full size result" class="max-h-full max-w-full object-contain rounded-lg" @click.stop>
</div>

<?php esirom_hub_toasts(); ?>
<?php include get_template_directory() . '/inc/change-password-modal.php'; ?>
<?php esirom_hub_staff_mobile_nav('magnific_studio'); ?>

<script>
function magnificStudio() {
    const M = window.HubMagnific;
    const PAGE_SIZE = 12;
    const AUDIT_PAGE_SIZE = 25;
    const emptySource = () => ({ url: '', name: '', kind: '', uploading: false, error: '', dragging: false });

    return Object.assign(M.composer(), M.library(), {
        authChecked: false, loadError: '', user: null, viewMode: 'admin', isSidebarOpen: true,
        theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light',
        showPwModal: false, pwCurrent: '', pwNew: '', pwConfirm: '', pwLoading: false, pwError: '', pwSuccess: '',
        toasts: [],
        tab: 'create',
        clientId: '', prompt: '', conceptId: '', conceptTitle: '',
        source: emptySource(), refs: [], refsUploading: 0, refsError: '',
        generating: false, generateError: '',
        feed: [], feedScope: 'mine', feedClient: '', feedPage: 1, feedPages: 1, feedLoading: false, feedError: '', feedSeq: 0,
        highlightId: '', busy: {}, lightbox: '',
        month: new Date().toISOString().slice(0, 7),
        usage: { staff: [], clients: [], tools: [], summary: {} }, usageLoading: false, usageError: '', usageSeq: 0,
        audit: { items: [], page: 1, pages: 1, total: null, loading: false, error: '', search: '', userId: '', clientId: '', category: '', tool: '', status: '', seq: 0 },
        poller: null, deepLinked: null,

        async init() {
            const token = localStorage.getItem('token');
            if (!token) { window.location.href = LOGIN_URL; return; }
            try {
                const res = await fetch(`${API_URL}/auth/me`, { headers: { 'Authorization': `Bearer ${token}` } });
                if (res.status === 401 || res.status === 403) {
                    localStorage.removeItem('token');
                    window.location.href = LOGIN_URL;
                    return;
                }
                const data = await res.json();
                if (!res.ok || !data.user) throw new Error(data.message || 'Could not verify your session.');
                window.HubAuth.setUser(data.user);
                if (data.user.role === 'client') { window.location.href = DASHBOARD_URL; return; }
                this.user = data.user;
                this.viewMode = window.HubAuth.applyViewMode(window.HubAuth.readStoredViewMode() === 'client' ? 'admin' : undefined);
            } catch (e) {
                this.loadError = e.message;
                return;
            } finally {
                this.authChecked = true;
            }
            this.poller = M.createPoller((gen) => this.onPolled(gen));
            await this.bootStudio();
        },

        async bootStudio() {
            const config = await this.loadMagnificConfig();
            if (!config) return;
            this.selectCategory(this.category);
            await this.applyDeepLink();
            await this.loadFeed();
        },

        async applyDeepLink() {
            const q = new URLSearchParams(window.location.search);
            const client = q.get('client');
            if (client && this.clientOptions().some((c) => c.id === client)) this.clientId = client;
            if (q.get('category') && M.CATEGORIES.some((c) => c.id === q.get('category'))) this.selectCategory(q.get('category'));
            if (q.get('concept')) this.linkConcept(q.get('concept'));
            const id = q.get('generation');
            if (!id) return;
            try {
                const gen = M.normaliseGeneration(await M.api('/generations/' + encodeURIComponent(id)));
                if (!gen.id) return;
                this.reuseSettings(gen, false);
                this.highlightId = gen.id;
                this.deepLinked = gen;
                if (gen.state === 'pending') this.poller.watch(gen.id);
            } catch (e) {
                this.showToast(e.message, 'error');
            }
        },

        async linkConcept(id) {
            this.conceptId = id;
            try {
                const data = await M.request('/workflow/concepts/' + encodeURIComponent(id));
                const concept = data.concept || {};
                this.conceptTitle = concept.title || '';
                const clientId = M.idOf(concept.clientId);
                if (clientId && !this.clientId) this.clientId = clientId;
                if (!this.prompt) this.prompt = M.conceptPrompt(concept);
            } catch (e) { /* the link still works without the title */ }
        },

        // An admin previewing another role sees what that role sees.
        isAdmin() { return !!this.user && this.user.role === 'admin' && this.viewMode === 'admin'; },
        isStaff() { return !!this.user && this.user.role !== 'client' && this.viewMode !== 'client'; },
        toggleTheme() {
            this.theme = this.theme === 'dark' ? 'light' : 'dark';
            localStorage.setItem('theme', this.theme);
            document.documentElement.classList.toggle('dark', this.theme === 'dark');
        },
        logout() { localStorage.removeItem('token'); window.location.href = LOGIN_URL; },
        async changePassword() {
            this.pwError = ''; this.pwSuccess = '';
            if (!this.pwCurrent || !this.pwNew || !this.pwConfirm) { this.pwError = 'All fields are required.'; return; }
            if (this.pwNew.length < 6) { this.pwError = 'Your new password must be at least 6 characters.'; return; }
            if (this.pwNew !== this.pwConfirm) { this.pwError = 'The new passwords do not match.'; return; }
            this.pwLoading = true;
            try {
                const data = await M.request('/auth/update-password', { method: 'PUT', body: { currentPassword: this.pwCurrent, newPassword: this.pwNew } });
                if (data.token) localStorage.setItem('token', data.token);
                this.pwSuccess = 'Password updated.';
                this.pwCurrent = ''; this.pwNew = ''; this.pwConfirm = '';
                setTimeout(() => { this.showPwModal = false; this.pwSuccess = ''; }, 1500);
            } catch (e) { this.pwError = e.message; } finally { this.pwLoading = false; }
        },
        showToast(message, type = 'success') {
            const id = Date.now() + Math.random();
            this.toasts = [...this.toasts, { id, message, type }];
            setTimeout(() => { this.toasts = this.toasts.filter((t) => t.id !== id); }, type === 'error' ? 6000 : 3500);
        },
        zoom(url) { this.lightbox = url; },
        conceptLink(id) { return WORKFLOW_URL + (WORKFLOW_URL.indexOf('?') === -1 ? '?' : '&') + 'concept=' + encodeURIComponent(id); },
        clientName(g) {
            if (g.clientName) return g.clientName;
            const match = this.clientOptions().find((c) => c.id === g.clientId);
            return match ? match.name : 'Unknown client';
        },

        /* ---- source file ---- */
        sourceUsable() {
            const spec = this.inputSpec();
            return spec.show && !!this.source.url && spec.accept.indexOf(this.source.kind + '/') !== -1;
        },
        clearSource() { this.source = emptySource(); },
        dropSource(event) {
            this.source.dragging = false;
            this.uploadSource(event.dataTransfer.files[0]);
        },
        async uploadSource(file) {
            if (!file || this.source.uploading) return;
            const kind = (file.type || '').split('/')[0];
            if (this.inputSpec().accept.indexOf(kind + '/') === -1) {
                this.source.error = 'That file type cannot be used with this tool.';
                return;
            }
            this.source = Object.assign(emptySource(), { uploading: true });
            try {
                const url = await M.upload(file);
                this.source = Object.assign(emptySource(), { url, name: file.name, kind });
            } catch (e) {
                this.source = Object.assign(emptySource(), { error: e.message });
            }
        },

        maskSource() { return this.sourceUsable() && this.source.kind === 'image' ? this.source.url : ''; },

        /* ---- reference images ---- */
        canUseReferences() { return this.category === 'image_generate' && this.inputSpec().show && this.maxReferences() > 0; },
        addReference(url, name) {
            if (this.refs.some((r) => r.url === url)) return true;
            if (this.refs.length >= this.maxReferences()) {
                this.refsError = 'You can use up to ' + this.maxReferences() + ' reference images. Remove one to add another.';
                return false;
            }
            this.refs = [...this.refs, { url, name }];
            return true;
        },
        removeReference(index) {
            this.refs = this.refs.filter((r, i) => i !== index);
            this.refsError = '';
        },
        async addReferences(fileList) {
            const files = Array.from(fileList || []);
            const images = files.filter((f) => (f.type || '').indexOf('image/') === 0);
            const room = this.maxReferences() - this.refs.length - this.refsUploading;
            const batch = images.slice(0, Math.max(0, room));
            this.refsError = images.length > batch.length ? 'Only ' + this.maxReferences() + ' reference images fit, so some were left out.'
                : (files.length > images.length ? 'Reference files must be images.' : '');
            this.refsUploading += batch.length;
            // One at a time keeps them in the order they were chosen.
            for (const file of batch) {
                try {
                    this.addReference(await M.upload(file), file.name);
                } catch (e) {
                    this.refsError = file.name + ': ' + e.message;
                } finally {
                    this.refsUploading -= 1;
                }
            }
        },

        /* ---- generating ---- */
        promptLabel() { return (this.category === 'audio' ? 'Script or description' : 'Prompt') + (this.promptRequired() ? ' *' : ' (optional)'); },
        promptPlaceholder() {
            return {
                image_generate: 'Describe the image: subject, setting, lighting, style and any wording it must carry.',
                image_edit: 'What should change? e.g. warmer evening light, plain studio background…',
                video: 'Describe the action, camera movement and mood.',
                audio: 'Paste the voiceover script, or describe the music or sound effect.'
            }[this.category];
        },
        blockedReason() {
            if (this.accessDisabled()) return 'Your access is switched off.';
            if (!this.clientId) return 'Choose a client first (or Internal / Esirom).';
            if (!this.toolId) return 'No tool is available for this category.';
            const spec = this.inputSpec();
            if (this.source.uploading || this.refsUploading || this.uploadingParam()) return 'Waiting for your upload to finish.';
            if (this.category === 'image_generate') {
                if (spec.required && !this.refs.length) return 'Add a reference image to continue.';
                if (this.canUseReferences() && this.refs.length > this.maxReferences()) return 'This choice of model takes up to ' + this.maxReferences() + ' reference images.';
            } else if (spec.required && !this.sourceUsable()) return 'Upload a ' + spec.label.toLowerCase() + ' to continue.';
            if (this.settingsProblem()) return this.settingsProblem();
            if (this.usesMask() && !this.hasMask()) return 'Paint the area to ' + (this.erasing() ? 'erase' : 'change') + ' to continue.';
            if (this.promptRequired() && !this.prompt.trim()) return 'Add a prompt to continue.';
            if (this.wouldExceedCap()) return 'Over your monthly cap.';
            return '';
        },
        async generate() {
            if (this.blockedReason() || this.generating) return;
            this.generating = true;
            this.generateError = '';
            let request = {};
            try {
                request = Object.assign({ clientId: this.clientId, prompt: this.prompt.trim() }, await this.finalRequestBody());
                if (this.conceptId) request.conceptId = this.conceptId;
                if (this.canUseReferences() && this.refs.length) {
                    request.referenceUrls = this.refs.map((r) => r.url);
                    request.inputMediaUrl = request.referenceUrls[0];
                } else if (this.category !== 'image_generate' && this.sourceUsable()) request.inputMediaUrl = this.source.url;
                const created = M.normaliseCreated(await M.api('/generate', { method: 'POST', body: request }));
                if (!created.length) throw new Error('The server did not return a generation to follow.');
                this.showCreated(created, request);
            } catch (e) {
                this.generateError = e.message;
                // A refused attempt is still logged, so show it with its prompt rather than losing it.
                const logged = M.normaliseCreated(e.data);
                if (logged.length) this.showCreated(logged, request);
                else if (e.status) this.loadFeed(1, { quiet: true });
            } finally {
                this.generating = false;
            }
        },
        showCreated(created, request) {
            const filled = created.map((gen) => Object.assign(gen, {
                category: gen.category || request.category,
                tool: gen.tool || request.tool,
                model: gen.model || request.model,
                prompt: gen.prompt || request.prompt,
                clientId: gen.clientId || request.clientId,
                conceptId: gen.conceptId || request.conceptId || '',
                conceptTitle: gen.conceptTitle || this.conceptTitle,
                userName: gen.userName || M.personName(this.user),
                createdAt: gen.createdAt || new Date().toISOString()
            }));
            if (this.feedClient && this.feedClient !== filled[0].clientId) this.feedClient = '';
            this.feed = [...filled, ...this.feed.filter((g) => !filled.some((n) => n.id === g.id))];
            const pending = filled.filter((g) => g.state === 'pending');
            pending.forEach((g) => this.poller.watch(g.id));
            if (!pending.length) this.refreshCredits();
            this.$nextTick(() => {
                const card = document.querySelector('[data-generation-id="' + CSS.escape(filled[0].id) + '"]');
                if (card) card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            });
        },
        async refreshCredits() {
            await this.loadMagnificConfig();
            this.queueEstimate();
        },

        /* ---- feed ---- */
        async loadFeed(page = 1, { quiet = false } = {}) {
            const seq = ++this.feedSeq;
            this.feedLoading = true;
            if (!quiet) this.feedError = '';
            const q = new URLSearchParams({ page, limit: PAGE_SIZE });
            if (this.feedScope === 'mine') q.set('userId', this.user._id || this.user.id);
            if (this.feedClient) q.set('clientId', this.feedClient);
            if (page === 1 && !quiet) this.feed = [];
            try {
                const list = M.normaliseList(await M.api('/generations?' + q.toString()), PAGE_SIZE);
                if (seq !== this.feedSeq) return;
                let items = page === 1 ? list.items : [...this.feed, ...list.items.filter((n) => !this.feed.some((g) => g.id === n.id))];
                if (page === 1 && this.deepLinked) items = [this.deepLinked, ...items.filter((g) => g.id !== this.deepLinked.id)];
                this.feed = items;
                this.deepLinked = null;
                this.feedPage = page;
                this.feedPages = list.pages;
                items.filter((g) => g.state === 'pending').forEach((g) => this.poller.watch(g.id));
            } catch (e) {
                if (seq === this.feedSeq && !quiet) this.feedError = e.message;
            } finally {
                if (seq === this.feedSeq) this.feedLoading = false;
            }
        },
        onPolled(gen) {
            const index = this.feed.findIndex((g) => g.id === gen.id);
            if (index === -1) return;
            const current = this.feed[index];
            const next = Object.assign({}, current);
            Object.keys(gen).forEach((k) => {
                const v = gen[k];
                if (v !== '' && v !== null && v !== undefined && !(Array.isArray(v) && !v.length)) next[k] = v;
            });
            next.stalled = !!gen.stalled;
            this.feed.splice(index, 1, next);
            if (this.deepLinked && this.deepLinked.id === next.id) this.deepLinked = next;
            if (current.state === 'pending' && next.state !== 'pending') {
                this.showToast(next.state === 'done' ? 'Your generation is ready.' : 'A generation failed.', next.state === 'done' ? 'success' : 'error');
                this.refreshCredits();
            }
        },
        recheck(g) {
            g.stalled = false;
            this.poller.watch(g.id);
        },
        actionBusy(id) { return !!this.busy[id]; },
        isWide(g) { return g.state !== 'failed' && Math.max(g.outputs.length, g.state === 'pending' ? g.count : 0) > 2 && g.category !== 'audio'; },
        gridColumns(g) {
            const n = Math.max(g.outputs.length, g.state === 'pending' ? g.count : 0);
            if (n < 2 || g.category === 'audio') return 'grid-cols-1';
            return n === 2 ? 'grid-cols-2' : 'grid-cols-2 lg:grid-cols-4';
        },
        isLongPrompt(prompt) { return String(prompt || '').length > 140 || String(prompt || '').split('\n').length > 3; },
        /** Audio cannot go on a Concept, and Internal / Esirom work has no client to show it to. */
        canSave(g, output) { return g.state === 'done' && output.kind !== 'audio' && g.clientId !== M.INTERNAL_CLIENT.id; },
        outputSuffix(g, i) { return g.outputs.length > 1 ? ', result ' + (i + 1) : ''; },
        conceptAction(g) { return g.conceptId ? 'Save to Concept' : 'Save as Concept'; },
        async generationAction(g, index, path, flag, message) {
            if (this.busy[g.id] || !this.canSaveOutput(index)) return;
            this.busy = Object.assign({}, this.busy, { [g.id]: true });
            const output = g.outputs[index];
            try {
                const body = { outputIndex: index, outputUrl: output.url };
                if (g.conceptId) body.conceptId = g.conceptId;
                const data = await M.api('/generations/' + encodeURIComponent(g.id) + path, { method: 'POST', body });
                output[flag] = true;
                const concept = data.concept || (data.data && data.data.concept);
                if (concept && M.idOf(concept)) {
                    // A Concept shows the client one image of a set, so the one it had before can be chosen again.
                    if (flag === 'banked') {
                        g.outputs.forEach((o) => { if (o !== output && o.banked === M.idOf(concept)) o.banked = false; });
                        output.banked = M.idOf(concept);
                    }
                    g.conceptId = M.idOf(concept);
                    g.conceptTitle = concept.title || g.conceptTitle;
                }
                this.showToast(data.message || message);
            } catch (e) {
                this.showToast(e.message, 'error');
            } finally {
                this.busy = Object.assign({}, this.busy, { [g.id]: false });
            }
        },
        sendToContentBank(g, index) { return this.generationAction(g, index, '/save-to-content-bank', 'banked', 'Saved to the Content Bank.'); },
        saveAsConcept(g, index) { return this.generationAction(g, index, '/save-to-concept', 'savedConcept', 'Saved to Concepts.'); },
        scrollToComposer() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
            document.querySelector('.hub-app-main').scrollTo({ top: 0, behavior: 'smooth' });
        },
        useAsReference(g, output) {
            if (this.category !== 'image_generate') this.selectCategory('image_generate');
            if (!this.canUseReferences()) { this.showToast('This model does not take reference images. Choose another model first.', 'error'); return; }
            if (!this.addReference(output.url, output.name || 'Generated image')) { this.showToast(this.refsError, 'error'); return; }
            if (g.clientId && !this.clientId) this.clientId = g.clientId;
            this.showToast('Added to your reference images.');
            this.scrollToComposer();
        },
        useAsSource(g, output) {
            const category = output.kind === 'video' ? 'video' : 'image_edit';
            const fits = (tool) => M.inputSpec(category, tool, tool.models[0]).accept.indexOf(output.kind + '/') !== -1;
            const tool = this.toolsFor(category).find(fits);
            this.selectCategory(category, tool && tool.id);
            this.source = Object.assign(emptySource(), { url: output.url, name: 'Previous result', kind: output.kind });
            if (g.clientId) this.clientId = g.clientId;
            this.prompt = '';
            this.scrollToComposer();
        },
        reuseSettings(g, scroll = true) {
            if (g.clientId && this.clientOptions().some((c) => c.id === g.clientId)) this.clientId = g.clientId;
            if (M.CATEGORIES.some((c) => c.id === g.category)) this.selectCategory(g.category, g.tool, g.model);
            this.resetParams(g.params);
            this.restoreChoices(g);
            this.queueEstimate();
            this.prompt = g.prompt;
            this.conceptId = g.conceptId;
            this.conceptTitle = g.conceptTitle;
            const previous = g.referenceUrls.length ? g.referenceUrls : (g.inputMediaUrl ? [g.inputMediaUrl] : []);
            this.refs = g.category === 'image_generate' ? previous.map((url) => ({ url, name: 'Previous reference' })) : [];
            this.refsError = '';
            this.source = g.category !== 'image_generate' && g.inputMediaUrl
                ? Object.assign(emptySource(), { url: g.inputMediaUrl, name: 'Previous source', kind: M.outputKind(g.inputMediaUrl, '', g.category === 'video' ? '' : g.category) })
                : emptySource();
            if (scroll) this.scrollToComposer();
        },

        /* ---- usage & audit ---- */
        openUsage() {
            this.tab = 'usage';
            this.loadUsage();
            this.loadStockLog(1);
            this.loadAudit(1);
        },
        normaliseUsage(data) {
            const root = (data && (data.usage || data.data)) || data || {};
            const list = (keys) => {
                const found = M.pick(root, keys);
                return Array.isArray(found) ? found : [];
            };
            const credits = (r) => M.num(M.pick(r, ['credits', 'totalCredits', 'creditsUsed'])) || 0;
            const count = (r) => M.num(M.pick(r, ['generations', 'generationCount', 'count'])) || 0;
            const staff = list(['byUser', 'byStaff', 'staff', 'users']).map((r) => {
                const user = r.user || (typeof r.userId === 'object' ? r.userId : null) || {};
                const limit = r.limit || r;
                const cap = M.num(M.pick(limit, ['monthlyCreditCap', 'monthlyCap', 'cap']));
                const clientCredits = M.num(M.pick(r, ['clientCredits', 'client'])) || 0;
                const internalCredits = M.num(M.pick(r, ['internalCredits', 'internal'])) || 0;
                const total = M.num(M.pick(r, ['totalCredits', 'creditsUsed', 'credits']));
                return {
                    userId: M.idOf(r.userId || r.user || r),
                    name: r.name || M.personName(user) || M.personName(r) || 'Unknown',
                    clientCredits, internalCredits,
                    total: total === null ? clientCredits + internalCredits : total,
                    count: count(r),
                    cap, capDraft: cap === null ? '' : cap,
                    enabled: limit.enabled !== false,
                    saving: false
                };
            });
            const clients = list(['byClient', 'clients']).map((r, i) => {
                const client = r.client || (typeof r.clientId === 'object' ? r.clientId : null) || {};
                const id = M.idOf(r.clientId || r.client) || String(r._id || '');
                const known = this.clientOptions().find((c) => c.id === id);
                return { key: id || 'row' + i, name: r.name || r.brandName || r.clientName || client.brandName || client.name || (known ? known.name : 'Unknown client'), credits: credits(r), count: count(r) };
            });
            const toolRows = list(['byTool', 'tools']).length ? list(['byTool', 'tools']) : list(['byCategory', 'categories']);
            const tools = toolRows.map((r, i) => ({
                key: [r.category, r.tool, r.model, i].join('|'),
                category: r.category || (r._id && r._id.category) || '',
                tool: r.tool || (r._id && r._id.tool) || '',
                credits: credits(r), count: count(r)
            }));
            const byCredits = (a, b) => (b.total ?? b.credits) - (a.total ?? a.credits);
            return { staff: staff.sort(byCredits), clients: clients.sort(byCredits), tools: tools.sort(byCredits), summary: root.summary || root.totals || root.kpis || root };
        },
        kpis() {
            const s = this.usage.summary || {};
            const sum = (rows, key) => rows.reduce((total, r) => total + (r[key] || 0), 0);
            const value = (keys, fallback) => {
                const found = M.num(M.pick(s, keys));
                return found === null ? fallback : found;
            };
            const total = value(['totalCredits', 'creditsUsed', 'credits'], sum(this.usage.staff, 'total'));
            const internal = value(['internalCredits'], sum(this.usage.staff, 'internalCredits'));
            const client = value(['clientCredits'], Math.max(0, total - internal));
            const generations = value(['totalGenerations', 'generationCount', 'generations', 'count'], sum(this.usage.staff, 'count'));
            const remaining = value(['accountCreditsRemaining', 'creditsRemaining'], this.mgConfig ? this.mgConfig.accountRemaining : null);
            const share = total ? Math.round((client / total) * 100) : 0;
            return [
                { label: 'Credits used', value: M.formatCredits(total), note: M.formatCredits(generations) + ' generations' },
                { label: 'Client work', value: M.formatCredits(client), note: share + '% of credits' },
                { label: 'Internal / Esirom', value: M.formatCredits(internal), note: (total ? 100 - share : 0) + '% of credits' },
                { label: 'Account credits left', value: M.formatCredits(remaining), note: 'Current balance' }
            ];
        },
        async loadUsage() {
            const seq = ++this.usageSeq;
            this.usageLoading = true;
            this.usageError = '';
            try {
                const data = await M.api('/admin/usage?month=' + encodeURIComponent(this.month));
                if (seq === this.usageSeq) this.usage = this.normaliseUsage(data);
            } catch (e) {
                if (seq === this.usageSeq) {
                    this.usageError = e.status === 403 && !this.isAdmin() ? 'The server is not sharing team usage with your role yet. Ask an admin to check the Hub backend is up to date.' : e.message;
                    this.usage = { staff: [], clients: [], tools: [], summary: {} };
                }
            } finally {
                if (seq === this.usageSeq) this.usageLoading = false;
            }
        },
        async saveLimit(row, enabled = row.enabled) {
            if (!this.isAdmin()) return;
            const draft = String(row.capDraft ?? '').trim();
            const cap = draft === '' ? null : Number(draft);
            if (cap !== null && (!Number.isFinite(cap) || cap < 0)) {
                this.showToast('The cap must be zero or more, or left blank for no cap.', 'error');
                return;
            }
            row.saving = true;
            try {
                await M.api('/admin/limits/' + encodeURIComponent(row.userId), { method: 'PUT', body: { monthlyCreditCap: cap, enabled } });
                row.cap = cap;
                row.enabled = enabled;
                this.showToast('Saved limits for ' + row.name + '.');
                if (row.userId === String(this.user._id || this.user.id)) this.refreshCredits();
            } catch (e) {
                this.showToast(e.message, 'error');
            } finally {
                row.saving = false;
            }
        },
        toggleEnabled(row) {
            if (!this.isAdmin()) return;
            // Flipping the switch must not also commit a cap the admin is still typing.
            const draft = row.capDraft;
            row.capDraft = row.cap === null ? '' : row.cap;
            const done = this.saveLimit(row, !row.enabled);
            row.capDraft = draft;
            return done;
        },
        /** Everyone sees the whole log, so this includes clients outside a person's own brands. */
        auditClients() {
            const own = this.clientOptions();
            const others = this.usage.clients.filter((r) => !own.some((c) => c.id === r.key)).map((r) => ({ id: r.key, name: r.name }));
            return [...own, ...others].sort((a, b) => a.name.localeCompare(b.name));
        },
        auditTools() {
            const categories = this.audit.category ? [this.audit.category] : M.CATEGORIES.map((c) => c.id);
            const seen = {};
            const out = [];
            categories.forEach((c) => this.toolsFor(c).forEach((t) => {
                if (seen[t.id]) return;
                seen[t.id] = true;
                out.push({ key: c + ':' + t.id, id: t.id, label: t.label });
            }));
            return out;
        },
        async loadAudit(page) {
            const seq = ++this.audit.seq;
            this.audit.loading = true;
            this.audit.error = '';
            const q = new URLSearchParams({ month: this.month, page, limit: AUDIT_PAGE_SIZE, scope: 'team' });
            ['search', 'userId', 'clientId', 'category', 'tool', 'status'].forEach((k) => { if (this.audit[k]) q.set(k, this.audit[k]); });
            try {
                const list = M.normaliseList(await M.api('/generations?' + q.toString()), AUDIT_PAGE_SIZE);
                if (seq !== this.audit.seq) return;
                Object.assign(this.audit, { items: list.items, page, pages: list.pages, total: list.total });
            } catch (e) {
                if (seq === this.audit.seq) Object.assign(this.audit, { items: [], error: e.message, total: null, pages: 1 });
            } finally {
                if (seq === this.audit.seq) this.audit.loading = false;
            }
        }
    });
}
</script>
</body>
</html>
