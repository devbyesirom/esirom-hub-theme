<?php
/**
 * Inputs for one section of the Magnific settings. Set $mg_section to 'toolbar',
 * 'main', 'advanced' or 'frame' before including. Requires the parent Alpine.js
 * component to merge HubMagnific.composer().
 */
if (!defined('ABSPATH')) {
    exit;
}
$mg_section = isset($mg_section) ? $mg_section : 'main';
?>
<template x-for="f in fieldsIn('<?php echo esc_js($mg_section); ?>')" :key="toolId + '-' + f.key">
    <div class="min-w-0" :data-field="f.key" :class="['media', 'textarea'].includes(f.type) && f.section !== 'frame' ? 'sm:col-span-2' : ''">
        <span class="hub-label flex items-baseline justify-between gap-2">
            <span x-text="f.type === 'range' ? f.label + ': ' + rangeLabel(f) : f.label"></span>
            <button type="button" class="text-xs font-normal underline" x-show="f.type === 'range' && f.def === '' && params[f.key] !== ''" :aria-label="'Set ' + f.label + ' back to auto'" @click="setParam(f.key, '')">Use auto</button>
        </span>
        <template x-if="f.type === 'select'">
            <select class="hub-select w-full" :aria-label="f.label" @change="setParam(f.key, $event.target.value)">
                <template x-for="o in f.options" :key="String(o.value)">
                    <option :value="o.value" :disabled="o.disabled" :selected="String(o.value) === String(params[f.key])" x-text="o.label"></option>
                </template>
            </select>
        </template>
        <template x-if="f.type === 'text' || f.type === 'number'">
            <input class="hub-input w-full" :type="f.type" :aria-label="f.label" :min="f.min" :max="f.max" :step="f.step" :value="params[f.key]" @change="setParam(f.key, $event.target.value); $event.target.value = params[f.key]">
        </template>
        <template x-if="f.type === 'textarea'">
            <textarea class="hub-textarea w-full" rows="2" :aria-label="f.label" :value="params[f.key]" @change="setParam(f.key, $event.target.value)"></textarea>
        </template>
        <template x-if="f.type === 'range'">
            <input type="range" class="w-full accent-indigo-600" :aria-label="f.label" :aria-valuetext="rangeLabel(f)" :min="f.min" :max="f.max" :step="f.step" :value="params[f.key]" @input="setParam(f.key, $event.target.value)">
        </template>
        <template x-if="f.type === 'toggle'">
            <label class="flex items-center gap-2 py-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="checkbox" class="hub-checkbox" :aria-label="f.label" :checked="!!params[f.key]" @change="setParam(f.key, $event.target.checked)">
                <span x-text="params[f.key] ? 'On' : 'Off'"></span>
            </label>
        </template>
        <template x-if="f.type === 'media'">
            <div class="flex items-center gap-3 flex-wrap">
                <template x-if="params[f.key] && f.accept === 'image/*'"><img :src="params[f.key]" alt="" class="h-16 w-16 rounded-lg object-cover"></template>
                <label class="hub-btn hub-btn--secondary hub-btn--sm cursor-pointer">
                    <span x-text="paramUploads[f.key] ? 'Uploading…' : (params[f.key] ? 'Replace file' : 'Choose file')"></span>
                    <input type="file" class="sr-only" :accept="f.accept" @change="uploadParam(f.key, $event.target.files[0]); $event.target.value = ''">
                </label>
                <template x-if="params[f.key]">
                    <span class="flex items-center gap-2 text-sm">
                        <a :href="params[f.key]" target="_blank" rel="noopener" class="text-indigo-600 dark:text-indigo-300 underline">View file</a>
                        <button type="button" class="text-gray-600 dark:text-gray-300 underline" @click="setParam(f.key, '')">Remove</button>
                    </span>
                </template>
            </div>
        </template>
        <p x-show="f.hint" class="mt-1 text-xs text-gray-500 dark:text-gray-400" x-text="f.hint"></p>
    </div>
</template>
