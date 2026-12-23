<?php
/**
 * Tool, model, size, style and settings controls shared by Magnific Studio and
 * the Concept drawer. Requires the parent Alpine.js component to merge
 * HubMagnific.composer(), and inc/magnific-pickers.php outside the form.
 */
if (!defined('ABSPATH')) {
    exit;
}
$mg_picker_button = 'hub-select hub-select--button';
?>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-3" data-testid="mg-toolbar">
    <label class="block min-w-0" x-show="toolChoices().length > 1">
        <span class="hub-label">Tool</span>
        <select class="hub-select w-full" data-testid="mg-tool" @change="chooseTool($event.target.value)">
            <template x-for="t in toolChoices()" :key="t.id">
                <option :value="t.id" :selected="t.id === toolChoice()" x-text="t.label"></option>
            </template>
        </select>
    </label>
    <div class="min-w-0" x-show="usesModelPicker() && currentModels().length" :class="toolChoices().length > 1 ? '' : 'sm:col-span-2'">
        <span class="hub-label" x-text="selectedEntries().length > 1 ? 'Models' : 'Model'"></span>
        <button type="button" class="<?php echo esc_attr($mg_picker_button); ?>" data-testid="mg-model-button" aria-haspopup="dialog" @click="openPicker('model')" x-text="modelButtonLabel()" :title="selectedEntries().map((e) => e.label).join(', ')"></button>
    </div>
    <label class="block min-w-0" x-show="!usesModelPicker() && currentModels().length">
        <span class="hub-label">Model</span>
        <select class="hub-select w-full" data-testid="mg-model" @change="selectModel($event.target.value)">
            <template x-for="m in currentModels()" :key="m.id">
                <option :value="m.id" :selected="m.id === modelId" x-text="m.label + (m.credits !== null ? ' · ' + formatCredits(m.credits) + ' credits' : '')"></option>
            </template>
        </select>
    </label>

    <div class="min-w-0" x-show="category === 'image_generate'">
        <span class="hub-label">Size</span>
        <button type="button" class="<?php echo esc_attr($mg_picker_button); ?>" data-testid="mg-size-button" aria-haspopup="dialog" @click="openPicker('size')" x-text="sizeButtonLabel()"></button>
    </div>
    <div class="min-w-0" x-show="canUseStyle()">
        <span class="hub-label">Style</span>
        <button type="button" class="<?php echo esc_attr($mg_picker_button); ?>" data-testid="mg-style-button" aria-haspopup="dialog" @click="openPicker('style')" x-text="style ? style.name : 'No style'"></button>
    </div>
    <?php $mg_section = 'toolbar'; include get_template_directory() . '/inc/magnific-fields.php'; ?>
</div>
<div x-show="selectedEntries().length > 1" x-cloak class="flex gap-1.5 flex-wrap">
    <template x-for="e in selectedEntries()" :key="e.key"><span class="hub-badge hub-badge--brand" x-text="e.label"></span></template>
</div>
<p x-show="category === 'image_generate' && sizeNote()" x-cloak class="text-xs text-gray-500 dark:text-gray-400" data-testid="mg-size-note" x-text="sizeNote()"></p>
<p x-show="currentTool() && currentTool().description && !generatesFromFamilies()" class="text-xs text-gray-500 dark:text-gray-400" x-text="currentTool() && currentTool().description"></p>
<p x-show="mgConfig && !toolsFor(category).length" x-cloak class="hub-alert hub-alert--info">No tools are switched on for this category yet.</p>

<div x-show="countOptions().length > 1" role="group" :aria-label="countLabel()" data-testid="mg-count">
    <span class="hub-label" x-text="countLabel()"></span>
    <div class="hub-segmented">
        <template x-for="n in countOptions()" :key="n">
            <button type="button" class="hub-segmented__item" :class="count === n ? 'is-active' : ''" :aria-pressed="count === n" @click="setCount(n)" x-text="'x' + n"></button>
        </template>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-3" x-show="fieldsIn('main').length">
    <?php $mg_section = 'main'; include get_template_directory() . '/inc/magnific-fields.php'; ?>
</div>

<div x-show="usesMask()" x-cloak class="rounded-xl border border-gray-200 dark:border-gray-700 p-3 space-y-2" data-testid="mg-mask">
    <template x-for="f in fieldsIn('mask')" :key="f.key">
        <div class="hub-segmented" role="group" :aria-label="f.label">
            <template x-for="o in f.options" :key="String(o.value)">
                <button type="button" class="hub-segmented__item" :class="String(params[f.key]) === String(o.value) ? 'is-active' : ''" :aria-pressed="String(params[f.key]) === String(o.value)" @click="setParam(f.key, o.value)" x-text="o.label"></button>
            </template>
        </div>
    </template>
    <div class="flex items-center gap-3 flex-wrap">
        <button type="button" class="hub-btn hub-btn--secondary hub-btn--sm" data-testid="mg-mask-open" :disabled="!maskSource()" @click="openMask()" x-text="hasMask() ? 'Edit painted area' : 'Paint the area to ' + (erasing() ? 'erase' : 'change')"></button>
        <span class="text-xs text-gray-600 dark:text-gray-400" x-text="!maskSource() ? 'Add a source image first.' : (hasMask() ? 'Area painted.' : 'Nothing painted yet.')"></span>
    </div>
</div>

<div x-show="fieldsIn('advanced').length" class="rounded-xl border border-gray-200 dark:border-gray-700">
    <button type="button" class="flex w-full items-center justify-between gap-2 px-3 py-2.5 text-sm font-medium text-gray-700 dark:text-gray-200" data-testid="mg-advanced" :aria-expanded="advancedOpen" @click="advancedOpen = !advancedOpen">
        <span x-text="'Advanced options' + (advancedCount() ? ' (' + advancedCount() + ' set)' : '')"></span>
        <svg class="w-4 h-4 transition-transform" :class="advancedOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
    </button>
    <div x-show="advancedOpen" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3 px-3 pb-3">
        <?php $mg_section = 'advanced'; include get_template_directory() . '/inc/magnific-fields.php'; ?>
    </div>
</div>
