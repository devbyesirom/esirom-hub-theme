<?php
/**
 * Model, size and style pickers and the retouch mask painter for Magnific.
 * Include once per component, inside its x-data but outside the composer form
 * and any stacking context. Requires HubMagnific.composer().
 */
if (!defined('ABSPATH')) {
    exit;
}
$mg_close = '<button type="button" class="hub-btn hub-btn--ghost hub-btn--icon" @click="closePicker()" aria-label="Close"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>';
$mg_option = 'flex w-full min-w-0 items-center gap-3 rounded-xl border px-3 py-2.5 text-left transition-colors disabled:opacity-50';
$mg_on = 'border-indigo-600 bg-indigo-50 dark:border-indigo-500 dark:bg-indigo-950/50';
$mg_off = 'border-gray-200 dark:border-gray-700 hover:border-indigo-400';
?>
<div @keydown.escape.window.capture="if (picker) { $event.stopPropagation(); closePicker(); }">
    <!-- Models -->
    <template x-if="picker === 'model'">
        <div class="hub-modal" role="dialog" aria-modal="true" aria-label="Choose a model" data-mg-picker="model">
            <div class="hub-modal__backdrop" @click="closePicker()"></div>
            <div class="hub-modal__panel hub-modal__panel--lg">
                <div class="hub-modal__header"><h2 class="hub-modal__title">Choose a model</h2><?php echo $mg_close; ?></div>
                <div class="px-6 pb-3 space-y-3">
                    <input type="search" class="hub-input w-full" placeholder="Search models…" aria-label="Search models" x-model="modelSearch">
                    <label x-show="canUseMulti()" class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                        <input type="checkbox" class="hub-checkbox" data-testid="mg-multi" :checked="multi" @change="toggleMulti()">
                        <span><strong>Multiple:</strong> One prompt, many models</span>
                        <span x-show="multi" class="ml-auto text-xs tabular-nums" x-text="multiKeys.length + ' of 4 chosen'"></span>
                    </label>
                </div>
                <div class="hub-modal__body space-y-5">
                    <template x-for="g in modelGroups()" :key="g.id">
                        <section>
                            <h3 class="hub-label" x-text="g.label"></h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <template x-for="e in g.entries" :key="g.id + e.key">
                                    <button type="button" class="<?php echo esc_attr($mg_option); ?>" data-testid="mg-model-option" :aria-pressed="isSelected(e)" :disabled="multi && !isSelected(e) && !canAddModel()"
                                            :class="isSelected(e) ? '<?php echo esc_attr($mg_on); ?>' : '<?php echo esc_attr($mg_off); ?>'" @click="chooseEntry(e)">
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-sm font-medium text-gray-900 dark:text-white" x-text="e.label"></span>
                                            <span x-show="e.credits === null && e.creditsHint" class="block text-xs text-gray-500 dark:text-gray-400" x-text="e.creditsHint"></span>
                                        </span>
                                        <span x-show="e.credits !== null" class="shrink-0 text-xs tabular-nums text-gray-500 dark:text-gray-400" x-text="formatCredits(e.credits) + ' cr'"></span>
                                    </button>
                                </template>
                            </div>
                        </section>
                    </template>
                    <p x-show="!modelGroups().length" class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">No models match that search.</p>
                </div>
                <div class="hub-modal__footer" x-show="multi"><button type="button" class="hub-btn hub-btn--primary" @click="closePicker()" x-text="'Use ' + multiKeys.length + (multiKeys.length === 1 ? ' model' : ' models')"></button></div>
            </div>
        </div>
    </template>

    <!-- Sizes -->
    <template x-if="picker === 'size'">
        <div class="hub-modal" role="dialog" aria-modal="true" aria-label="Choose a size" data-mg-picker="size">
            <div class="hub-modal__backdrop" @click="closePicker()"></div>
            <div class="hub-modal__panel hub-modal__panel--lg">
                <div class="hub-modal__header"><h2 class="hub-modal__title">Choose a size</h2><?php echo $mg_close; ?></div>
                <div class="px-6 pb-3 space-y-3">
                    <input type="search" class="hub-input w-full" placeholder="Search sizes, e.g. story or 16:9" aria-label="Search sizes" x-model="sizeSearch">
                    <div class="overflow-x-auto"><div class="hub-segmented" role="tablist">
                        <template x-for="t in sizeTabs()" :key="t.id">
                            <button type="button" role="tab" class="hub-segmented__item" :class="sizeTab === t.id ? 'is-active' : ''" :aria-selected="sizeTab === t.id" @click="sizeTab = t.id" x-text="t.label"></button>
                        </template>
                    </div></div>
                </div>
                <div class="hub-modal__body space-y-5">
                    <template x-for="g in sizeOptions()" :key="g.id">
                        <section>
                            <h3 class="hub-label" x-text="g.label"></h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <template x-for="s in g.sizes" :key="s.id">
                                    <button type="button" class="<?php echo esc_attr($mg_option); ?>" data-testid="mg-size-option" :aria-pressed="size.id === s.id" :class="size.id === s.id ? '<?php echo esc_attr($mg_on); ?>' : '<?php echo esc_attr($mg_off); ?>'" @click="chooseSize(s)">
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center" aria-hidden="true"><span class="rounded-sm border-2 border-gray-400 dark:border-gray-500" :class="s.ratio === 'auto' ? 'border-dashed' : ''" :style="sizeShape(s)"></span></span>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-medium text-gray-900 dark:text-white" x-text="s.label"></span>
                                            <span class="block text-xs tabular-nums text-gray-500 dark:text-gray-400" x-text="sizeDetail(s)"></span>
                                        </span>
                                    </button>
                                </template>
                            </div>
                        </section>
                    </template>
                    <p x-show="!sizeOptions().length" class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">No sizes match. You can enter a custom size below.</p>
                </div>
                <div class="hub-modal__footer !justify-start items-end">
                    <label class="block"><span class="hub-label">Width (px)</span><input type="number" min="50" max="8192" class="hub-input w-28" data-testid="mg-custom-w" x-model="customW" @keydown.enter.prevent="applyCustomSize()"></label>
                    <label class="block"><span class="hub-label">Height (px)</span><input type="number" min="50" max="8192" class="hub-input w-28" data-testid="mg-custom-h" x-model="customH" @keydown.enter.prevent="applyCustomSize()"></label>
                    <button type="button" class="hub-btn hub-btn--primary" data-testid="mg-custom-apply" @click="applyCustomSize()">Use custom size</button>
                    <p class="w-full text-xs" :class="sizeError ? 'text-red-700 dark:text-red-300' : 'text-gray-500 dark:text-gray-400'" x-text="sizeError || (takesPixels() ? 'From 50 to 8192 pixels each way.' : (selectedEntries().length > 1 ? 'Models that do not take exact pixels use the closest ratio.' : 'This model does not take exact pixels, so the closest ratio is used.'))"></p>
                </div>
            </div>
        </div>
    </template>

    <!-- Styles -->
    <template x-if="picker === 'style'">
        <div class="hub-modal" role="dialog" aria-modal="true" aria-label="Choose a style" data-mg-picker="style">
            <div class="hub-modal__backdrop" @click="closePicker()"></div>
            <div class="hub-modal__panel hub-modal__panel--lg">
                <div class="hub-modal__header"><h2 class="hub-modal__title">Choose a style</h2><?php echo $mg_close; ?></div>
                <div class="px-6 pb-3 flex gap-2">
                    <input type="search" class="hub-input w-full" placeholder="Search styles…" aria-label="Search styles" x-model="styleSearch" @input.debounce.350ms="loadStyles()">
                    <button type="button" class="hub-btn hub-btn--secondary shrink-0" data-testid="mg-style-clear" :disabled="!style" @click="chooseStyle(null)">Clear style</button>
                </div>
                <div class="hub-modal__body">
                    <div x-show="stylesLoading" class="flex justify-center py-8"><span class="hub-spinner"></span></div>
                    <div x-show="stylesError" class="hub-alert hub-alert--error flex items-center justify-between gap-2"><span x-text="stylesError"></span><button type="button" class="underline text-sm" @click="loadStyles()">Try again</button></div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <template x-for="s in styles" :key="s.id">
                            <button type="button" class="min-w-0 overflow-hidden rounded-xl border-2 text-left" data-testid="mg-style-option" :aria-pressed="!!style && style.id === s.id" :class="style && style.id === s.id ? 'border-indigo-600' : 'border-gray-200 dark:border-gray-700 hover:border-indigo-400'" @click="chooseStyle(s)">
                                <span class="block aspect-[4/3] bg-gray-100 dark:bg-gray-900"><template x-if="s.thumbnail"><img :src="s.thumbnail" alt="" loading="lazy" class="h-full w-full object-cover"></template></span>
                                <span class="block truncate px-2 py-1.5 text-sm font-medium text-gray-900 dark:text-white" x-text="s.name"></span>
                            </button>
                        </template>
                    </div>
                    <p x-show="!styles.length && !stylesLoading && !stylesError" class="py-6 text-center text-sm text-gray-500 dark:text-gray-400" x-text="styleSearch ? 'No styles match that search.' : 'No styles are available.'"></p>
                </div>
            </div>
        </div>
    </template>

    <!-- Mask painter -->
    <template x-if="picker === 'mask'">
        <div class="hub-modal" role="dialog" aria-modal="true" aria-label="Paint the area" data-mg-picker="mask">
            <div class="hub-modal__backdrop"></div>
            <div class="hub-modal__panel hub-modal__panel--xl">
                <div class="hub-modal__header">
                    <div>
                        <h2 class="hub-modal__title" x-text="'Paint the area to ' + (erasing() ? 'erase' : 'change')"></h2>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Everything you leave unpainted stays as it is.</p>
                    </div>
                    <?php echo $mg_close; ?>
                </div>
                <div class="hub-modal__body text-center">
                    <div class="relative inline-block max-w-full">
                        <img :src="maskSource()" alt="Source image" class="block max-w-full max-h-[55vh] rounded-lg select-none" draggable="false" @load="maskLoaded($event.target)">
                        <canvas class="absolute inset-0 h-full w-full cursor-crosshair touch-none opacity-60" data-testid="mg-mask-canvas" @resize.window="drawMask()"
                                @pointerdown.prevent="maskStart($event)" @pointermove="maskMove($event)" @pointerup="maskEnd()" @pointercancel="maskEnd()"></canvas>
                    </div>
                </div>
                <div class="hub-modal__footer items-center">
                    <label class="mr-auto flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">Brush size <input type="range" min="1" max="25" class="w-32 accent-indigo-600" data-testid="mg-brush" x-model.number="maskBrush"></label>
                    <button type="button" class="hub-btn hub-btn--ghost" :disabled="!maskStrokes" @click="undoMask()">Undo</button>
                    <button type="button" class="hub-btn hub-btn--secondary" data-testid="mg-mask-clear" :disabled="!maskStrokes" @click="clearMask()">Clear mask</button>
                    <button type="button" class="hub-btn hub-btn--primary" data-testid="mg-mask-done" @click="closePicker()">Done</button>
                </div>
            </div>
        </div>
    </template>
</div>
