<?php
/**
 * Earlier Magnific history: creations made on magnific.com, before or outside
 * the Hub. Read-only. Requires HubMagnific.library() on the parent component.
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<div x-show="tab === 'history'" x-cloak class="space-y-4" data-testid="mg-history">
    <section class="hub-card p-4 space-y-3">
        <div class="flex items-baseline justify-between gap-2 flex-wrap">
            <h2 class="hub-section-title">Earlier Magnific history</h2>
            <span x-show="history.total !== null" class="text-xs text-gray-500 dark:text-gray-400" x-text="formatCredits(history.total) + (history.total === 1 ? ' item' : ' items')" data-testid="mg-history-total"></span>
        </div>
        <p class="text-sm text-gray-600 dark:text-gray-400">Everything here is from magnific.com, under the shared Esirom account, so it is not assigned to a staff member or counted in Usage &amp; Audit.</p>
        <div class="grid grid-cols-2 lg:grid-cols-4 2xl:grid-cols-7 gap-2">
            <label class="block col-span-2 min-w-0">
                <span class="hub-label">Prompt or title</span>
                <input type="search" class="hub-input w-full" placeholder="Search…" x-model="history.search" @input.debounce.400ms="loadHistory()" data-testid="mg-history-search">
            </label>
            <label class="block min-w-0">
                <span class="hub-label">From</span>
                <input type="date" class="hub-input w-full dark:[color-scheme:dark]" x-model="history.from" @change.debounce.400ms="loadHistory()" data-testid="mg-history-from">
            </label>
            <label class="block min-w-0">
                <span class="hub-label">To</span>
                <input type="date" class="hub-input w-full dark:[color-scheme:dark]" x-model="history.to" @change.debounce.400ms="loadHistory()" data-testid="mg-history-to">
            </label>
            <label class="block min-w-0" >
                <span class="hub-label">Type</span>
                <select class="hub-select w-full" @change="history.type = $event.target.value; loadHistory()" data-testid="mg-history-type">
                    <option value="" :selected="!history.type">All types</option>
                    <template x-for="k in historyTypes()" :key="k.id"><option :value="k.id" :selected="k.id === history.type" x-text="k.label"></option></template>
                </select>
            </label>
            <label class="block min-w-0">
                <span class="hub-label">Source</span>
                <select class="hub-select w-full" @change="history.kind = $event.target.value; loadHistory()" data-testid="mg-history-kind">
                    <option value="" :selected="!history.kind">All sources</option>
                    <option value="creation" :selected="history.kind === 'creation'">Made there</option>
                    <option value="upload" :selected="history.kind === 'upload'">Uploaded there</option>
                </select>
            </label>
            <label x-show="history.tools.length" class="block min-w-0">
                <span class="hub-label">Tool</span>
                <select class="hub-select w-full" @change="history.tool = $event.target.value; loadHistory()" data-testid="mg-history-tool">
                    <option value="" :selected="!history.tool">All tools</option>
                    <template x-for="t in history.tools" :key="t.id"><option :value="t.id" :selected="t.id === history.tool" x-text="t.label"></option></template>
                </select>
            </label>
        </div>
        <button type="button" x-show="historyFiltered()" x-cloak class="text-sm text-indigo-700 dark:text-indigo-300 underline" @click="clearHistoryFilters()" data-testid="mg-history-clear">Clear filters</button>
    </section>

    <p x-show="history.missing" x-cloak class="hub-alert hub-alert--info" data-testid="mg-history-missing" x-text="missingText('Earlier Magnific history')"></p>
    <div x-show="history.loading && !history.items.length" class="hub-card p-8 flex justify-center"><span class="hub-spinner"></span></div>
    <div x-show="!history.loading && !history.items.length && !history.error && !history.missing" x-cloak class="hub-card hub-empty" data-testid="mg-history-empty">
        <p class="hub-empty__title" x-text="historyFiltered() ? 'Nothing matched' : 'No earlier history yet'"></p>
        <p class="hub-empty__text" x-text="historyFiltered() ? 'Try different words, a wider date range or another type.' : 'Past creations appear here once they have been imported from magnific.com.'"></p>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-6 gap-3" :aria-busy="history.loading">
        <template x-for="item in history.items" :key="item.key">
            <article class="hub-card p-2 sm:p-3 flex flex-col gap-2 min-w-0" data-testid="mg-history-item">
                <?php $mg_viewer_source = 'history'; include get_template_directory() . '/inc/magnific-library-thumb.php'; ?>
                <div class="min-w-0 flex-1 space-y-1.5">
                    <p class="text-sm line-clamp-3 break-words" x-text="item.prompt || item.title || 'No prompt recorded'" :class="item.prompt || item.title ? '' : 'text-gray-500 dark:text-gray-400'"></p>
                    <?php include get_template_directory() . '/inc/magnific-history-labels.php'; ?>
                </div>
                <?php include get_template_directory() . '/inc/magnific-history-download.php'; ?>
            </article>
        </template>
    </div>

    <p x-show="history.error" x-cloak class="hub-alert hub-alert--error flex items-center justify-between gap-3 flex-wrap" role="alert" data-testid="mg-history-error">
        <span x-text="history.error"></span>
        <button type="button" class="hub-btn hub-btn--secondary hub-btn--sm" @click="loadHistory(!!history.items.length)">Try again</button>
    </p>
    <button type="button" x-show="history.next && history.items.length && !history.error" x-cloak class="hub-btn hub-btn--secondary hub-btn--block" :disabled="history.loading" @click="loadHistory(true)" data-testid="mg-history-more" x-text="history.loading ? 'Loading…' : 'Load more'"></button>
</div>
