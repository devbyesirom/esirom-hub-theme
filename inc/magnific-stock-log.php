<?php
/**
 * Stock downloads and saves for the month, on Usage & Audit. Read-only.
 * Requires HubMagnific.library() on the parent Alpine.js component.
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<section x-show="!stockLog.missing" class="hub-card p-4 space-y-3 min-w-0" data-testid="mg-stock-log">
    <div class="flex items-baseline justify-between gap-2 flex-wrap">
        <h2 class="hub-section-title">Stock Downloads and Saves</h2>
        <span x-show="stockLog.total !== null" class="text-xs text-gray-500 dark:text-gray-400" x-text="formatCredits(stockLog.total) + (stockLog.total === 1 ? ' entry' : ' entries')"></span>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-2">
        <input type="search" class="hub-input" placeholder="Search titles…" aria-label="Search stock titles" x-model="stockLog.search" @input.debounce.400ms="loadStockLog(1)">
        <select class="hub-select" aria-label="Filter by action" @change="stockLog.action = $event.target.value; loadStockLog(1)">
            <option value="">Downloads and saves</option>
            <option value="download">Downloads</option>
            <option value="save">Saves</option>
        </select>
    </div>
    <p x-show="stockLog.error" x-cloak class="hub-alert hub-alert--error" x-text="stockLog.error"></p>
    <div class="hub-table-wrap">
        <table class="hub-table">
            <thead><tr><th>Item</th><th>Type</th><th>Staff</th><th>Action</th><th>Client</th><th>Concept</th><th>When</th></tr></thead>
            <tbody>
                <template x-for="r in stockLog.items" :key="r.id">
                    <tr data-testid="mg-stock-log-row">
                        <td><p class="min-w-[12rem] max-w-sm break-words"><a x-show="r.page" :href="r.page || null" target="_blank" rel="noopener noreferrer" class="text-indigo-700 dark:text-indigo-300 underline" x-text="r.title"></a><span x-show="!r.page" x-text="r.title"></span></p></td>
                        <td class="whitespace-nowrap" x-text="r.type"></td>
                        <td class="whitespace-nowrap" x-text="r.who"></td>
                        <td class="whitespace-nowrap" x-text="r.action"></td>
                        <td class="whitespace-nowrap" x-text="r.client || '—'"></td>
                        <td><a x-show="r.concept" :href="r.concept ? conceptLink(r.concept) : null" class="text-indigo-700 dark:text-indigo-300 underline text-xs" x-text="r.conceptTitle"></a><span x-show="!r.concept">—</span></td>
                        <td class="whitespace-nowrap text-xs" x-text="formatDateTime(r.when)"></td>
                    </tr>
                </template>
                <tr x-show="!stockLog.items.length"><td colspan="7" class="text-center text-gray-500 dark:text-gray-400 py-4" x-text="stockLog.loading ? 'Loading…' : 'No stock downloads match.'"></td></tr>
            </tbody>
        </table>
    </div>
    <div class="flex items-center justify-between gap-2" x-show="stockLog.pages > 1">
        <button type="button" class="hub-btn hub-btn--secondary hub-btn--sm" :disabled="stockLog.page <= 1 || stockLog.loading" @click="loadStockLog(stockLog.page - 1)">Previous</button>
        <span class="text-xs text-gray-600 dark:text-gray-400" x-text="'Page ' + stockLog.page + ' of ' + stockLog.pages"></span>
        <button type="button" class="hub-btn hub-btn--secondary hub-btn--sm" :disabled="stockLog.page >= stockLog.pages || stockLog.loading" @click="loadStockLog(stockLog.page + 1)">Next</button>
    </div>
</section>
