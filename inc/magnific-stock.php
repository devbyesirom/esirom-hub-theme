<?php
/**
 * Stock section of Magnific Studio: search, filter, preview and download.
 * Requires HubMagnific.library() on the parent Alpine.js component.
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<div x-show="tab === 'stock'" x-cloak class="space-y-4" data-testid="mg-stock">
    <section class="hub-card p-4 space-y-3">
        <div class="flex items-start justify-between gap-2 flex-wrap">
            <div class="min-w-0">
                <h2 class="hub-section-title">Stock library</h2>
                <p class="mt-0.5 text-sm text-gray-600 dark:text-gray-400">Search Magnific's stock photos, artwork, icons, videos and music. Every download is logged under your name in Usage &amp; Audit.</p>
            </div>
            <span x-show="allowance" class="hub-badge" :class="stockLimitReached() ? 'hub-badge--danger' : allowance && allowance.remainingToday <= 10 ? 'hub-badge--warning' : 'hub-badge--success'" x-text="allowanceText()" data-testid="mg-stock-limit"></span>
        </div>

        <div class="flex gap-1.5 overflow-x-auto pb-1 -mx-4 px-4 sm:mx-0 sm:px-0 sm:flex-wrap" role="group" aria-label="Type of stock">
            <template x-for="t in stock.types" :key="t.id">
                <button type="button" class="shrink-0 rounded-full border px-3 py-1.5 text-sm font-medium transition-colors" :aria-pressed="stock.type === t.id" :data-testid="'mg-stock-type-' + t.id" @click="selectStockType(t.id)" x-text="t.label"
                        :class="stock.type === t.id ? 'border-indigo-600 bg-indigo-600 text-white dark:border-indigo-500' : 'border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:border-indigo-400'"></button>
            </template>
        </div>

        <form x-show="stock.types.length" class="flex gap-2" role="search" @submit.prevent="searchStock()">
            <input type="search" class="hub-input flex-1 min-w-0" :required="!!stockType().needsSearch" maxlength="200" :placeholder="stockType().needsSearch ? 'e.g. pouring coffee in slow motion' : 'What are you looking for? Leave blank to browse'" aria-label="Search the stock library" x-model="stock.query" data-testid="mg-stock-query">
            <button type="submit" class="hub-btn hub-btn--primary" :disabled="stock.loading || needsStockQuery()" data-testid="mg-stock-search">Search</button>
        </form>

        <div x-show="stock.types.length" class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-2" data-testid="mg-stock-filters">
            <template x-for="f in stockFilters()" :key="stock.type + f.name">
                <div class="min-w-0">
                    <template x-if="f.options">
                        <select class="hub-select w-full" :aria-label="f.any" :data-filter="f.name" @change="setStockFilter(f.name, $event.target.value)">
                            <option value="" :selected="!stock.filters[f.name]" x-text="f.any"></option>
                            <template x-for="o in f.options" :key="o.value"><option :value="o.value" :selected="stock.filters[f.name] === o.value" x-text="o.label"></option></template>
                        </select>
                    </template>
                    <template x-if="!f.options">
                        <input type="text" class="hub-input w-full" maxlength="100" :placeholder="f.any" :aria-label="f.any" :data-filter="f.name" @change="setStockFilter(f.name, $event.target.value)">
                    </template>
                </div>
            </template>
            <select class="hub-select w-full min-w-0" aria-label="Order" data-filter="order" @change="stock.order = $event.target.value; refreshStock()">
                <option value="">Most relevant</option>
                <option value="recent">Newest first</option>
            </select>
        </div>
    </section>

    <p x-show="stockLimitReached()" x-cloak class="hub-alert hub-alert--warning" role="status" data-testid="mg-stock-limit-alert" x-text="limitReachedText()"></p>
    <p x-show="stock.missing" x-cloak class="hub-alert hub-alert--info" data-testid="mg-stock-missing" x-text="missingText('The stock library')"></p>

    <p x-show="stock.configError" x-cloak class="hub-alert hub-alert--error flex items-center justify-between gap-3 flex-wrap" role="alert">
        <span x-text="stock.configError"></span>
        <button type="button" class="hub-btn hub-btn--secondary hub-btn--sm" @click="loadStockConfig()">Try again</button>
    </p>

    <div x-show="!stock.started && !stock.missing && !stock.configError" class="hub-card hub-empty">
        <p class="hub-empty__title">Search to get started</p>
        <p class="hub-empty__text">Choose a type, add any filters and press Search.</p>
    </div>
    <div x-show="stock.loading && !stock.items.length" x-cloak class="hub-card p-8 flex justify-center"><span class="hub-spinner"></span></div>
    <div x-show="stock.started && !stock.loading && !stock.items.length && !stock.error && !stock.missing" x-cloak class="hub-card hub-empty" data-testid="mg-stock-empty">
        <p class="hub-empty__title">Nothing matched</p>
        <p class="hub-empty__text">Try different words, or take off a filter.</p>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-6 gap-3" aria-live="polite" :aria-busy="stock.loading">
        <template x-for="item in stock.items" :key="item.key">
            <article class="hub-card p-2 sm:p-3 flex flex-col gap-2 min-w-0" data-testid="mg-stock-item">
                <?php $mg_viewer_source = 'stock'; include get_template_directory() . '/inc/magnific-library-thumb.php'; ?>
                <div class="min-w-0 flex-1 space-y-1.5">
                    <p class="text-sm font-medium line-clamp-2 break-words" :title="item.title" x-text="item.title"></p>
                    <?php include get_template_directory() . '/inc/magnific-stock-badges.php'; ?>
                </div>
                <?php include get_template_directory() . '/inc/magnific-stock-download.php'; ?>
            </article>
        </template>
    </div>

    <p x-show="stock.error" x-cloak class="hub-alert hub-alert--error flex items-center justify-between gap-3 flex-wrap" role="alert" data-testid="mg-stock-error">
        <span x-text="stock.error"></span>
        <button type="button" class="hub-btn hub-btn--secondary hub-btn--sm" @click="searchStock(!!stock.items.length)">Try again</button>
    </p>
    <button type="button" x-show="stock.next && stock.items.length && !stock.error" x-cloak class="hub-btn hub-btn--secondary hub-btn--block" :disabled="stock.loading" @click="searchStock(true)" data-testid="mg-stock-more" x-text="stock.loading ? 'Loading…' : 'Load more'"></button>
</div>
