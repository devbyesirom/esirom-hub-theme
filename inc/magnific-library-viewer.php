<?php
/**
 * Preview of one stock or history item. Include once, inside the component's
 * x-data but outside any stacking context. Requires HubMagnific.library().
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<div @keydown.escape.window="closeViewer()">
    <template x-if="viewer && isStaff()">
        <div class="hub-modal" role="dialog" aria-modal="true" aria-label="Preview" tabindex="-1" data-mg-viewer data-testid="mg-viewer" x-data="{ view: viewer, item: viewer.item }">
            <div class="hub-modal__backdrop" @click="closeViewer()"></div>
            <div class="hub-modal__panel hub-modal__panel--xl">
                <div class="hub-modal__header">
                    <h2 class="hub-modal__title min-w-0 break-words line-clamp-2" x-text="item.title || (view.source === 'history' ? 'Earlier Magnific creation' : 'Stock item')"></h2>
                    <button type="button" class="hub-btn hub-btn--ghost hub-btn--icon shrink-0" @click="closeViewer()" aria-label="Close"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                </div>
                <div class="hub-modal__body"><div class="grid grid-cols-1 md:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)] gap-4 items-start">
                    <div class="flex min-h-[10rem] items-center justify-center overflow-hidden rounded-lg bg-gray-100 dark:bg-gray-900">
                        <template x-if="item.media === 'video' && item.preview && item.preview !== item.thumbnail">
                            <video :src="item.preview" :poster="item.thumbnail || null" controls playsinline preload="metadata" class="max-h-[45vh] md:max-h-[60vh] w-full bg-black"></video>
                        </template>
                        <template x-if="item.media === 'audio' && item.preview && item.preview !== item.thumbnail">
                            <audio :src="item.preview" controls preload="metadata" class="w-full m-4"></audio>
                        </template>
                        <template x-if="(item.preview === item.thumbnail || ['image', 'other'].includes(item.media)) && (item.preview || item.thumbnail) && !item.broken">
                            <img :src="item.preview || item.thumbnail" :alt="item.title || 'Preview'" referrerpolicy="no-referrer" class="max-h-[45vh] md:max-h-[60vh] w-full object-contain" :class="item.type === 'icon' ? 'p-8 dark:bg-gray-200' : ''" @error="item.broken = true">
                        </template>
                        <p x-show="item.broken || !(item.preview || item.thumbnail)" class="p-6 text-sm text-gray-600 dark:text-gray-400">No preview available. You can still download the file.</p>
                    </div>

                    <template x-if="view.source === 'stock'">
                        <div class="space-y-3 min-w-0">
                            <?php include get_template_directory() . '/inc/magnific-stock-badges.php'; ?>
                            <p x-show="item.author" class="text-sm text-gray-600 dark:text-gray-400" x-text="'By ' + item.author"></p>
                            <a x-show="item.page" :href="item.page || null" target="_blank" rel="noopener noreferrer" class="block text-sm text-indigo-700 dark:text-indigo-300 underline">View on magnific.com</a>
                            <div x-show="stockChoices(item).length" class="grid grid-cols-2 gap-2">
                                <template x-for="c in stockChoices(item)" :key="c.name">
                                    <label class="block min-w-0">
                                        <span class="hub-label" x-text="c.label"></span>
                                        <select class="hub-select w-full" :data-choice="c.name" @change="item.choice[c.name] = $event.target.value">
                                            <option value="" :selected="!item.choice[c.name]" x-text="c.any"></option>
                                            <template x-for="o in c.options" :key="o.value"><option :value="o.value" :selected="o.value === item.choice[c.name]" x-text="o.label"></option></template>
                                        </select>
                                    </label>
                                </template>
                            </div>
                            <p x-show="view.error" class="hub-alert hub-alert--error" role="alert" data-testid="mg-viewer-error" x-text="view.error"></p>
                            <p x-show="stockLimitReached() && !view.error" class="hub-alert hub-alert--warning" x-text="limitReachedText()"></p>
                            <?php include get_template_directory() . '/inc/magnific-stock-download.php'; ?>
                            <p class="text-xs text-gray-600 dark:text-gray-400" x-text="'Each download is logged under your name.' + (allowanceText() ? ' ' + allowanceText() + '.' : '')" data-testid="mg-viewer-log-note"></p>

                            <div x-show="canBankStock(item)" class="space-y-2 border-t border-gray-200 dark:border-gray-700 pt-3">
                                <label class="block">
                                    <span class="hub-label">Save for a client</span>
                                    <select class="hub-select w-full" data-testid="mg-viewer-client" @change="stockClient = $event.target.value">
                                        <option value="" :selected="!stockClient">Choose a client…</option>
                                        <template x-for="c in stockClients()" :key="c.id"><option :value="c.id" :selected="c.id === stockClient" x-text="c.name"></option></template>
                                    </select>
                                </label>
                                <button type="button" class="hub-btn hub-btn--secondary hub-btn--sm hub-btn--block" :disabled="cannotTake(item) || !stockClient || item.bankedFor === stockClient" @click="stockToContentBank(item)" data-testid="mg-stock-bank" x-text="item.busy === 'bank' ? 'Saving…' : stockClient && item.bankedFor === stockClient ? 'In Content Bank' : 'Save to Content Bank'"></button>
                                <button type="button" x-show="canReferenceStock(item)" class="hub-btn hub-btn--secondary hub-btn--sm hub-btn--block" :disabled="cannotTake(item) || !stockClient" @click="stockAsReference(item)" data-testid="mg-stock-reference" x-text="item.busy === 'reference' ? 'Adding…' : 'Use as reference'"></button>
                                <p class="text-xs text-gray-600 dark:text-gray-400">Saving counts as a download. <span x-text="canReferenceStock(item) ? 'The client is told about anything new in their Content Bank. A reference is also kept in their brand assets.' : 'The client is told about anything new in their Content Bank.'"></span></p>
                                <a x-show="item.bankedConcept" :href="item.bankedConcept ? conceptLink(item.bankedConcept) : null" class="block text-xs text-indigo-700 dark:text-indigo-300 underline">Open the Concept</a>
                            </div>
                        </div>
                    </template>
                    <template x-if="view.source === 'history'">
                        <div class="space-y-3 min-w-0">
                            <div class="space-y-1.5"><?php include get_template_directory() . '/inc/magnific-history-labels.php'; ?></div>
                            <div>
                                <span class="hub-label">Prompt</span>
                                <p class="text-sm break-words whitespace-pre-line max-h-60 overflow-y-auto" x-text="item.prompt || 'No prompt recorded'" data-testid="mg-viewer-prompt"></p>
                            </div>
                            <p x-show="view.error" class="hub-alert hub-alert--error" role="alert" data-testid="mg-viewer-error" x-text="view.error"></p>
                            <?php include get_template_directory() . '/inc/magnific-history-download.php'; ?>
                        </div>
                    </template>
                </div></div>
            </div>
        </div>
    </template>
</div>
