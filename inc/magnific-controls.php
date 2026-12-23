<?php
/**
 * Tool, model and settings controls shared by Magnific Studio and the Concept
 * drawer. Requires the parent Alpine.js component to merge HubMagnific.composer().
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
    <label class="block min-w-0">
        <span class="hub-label">Tool</span>
        <select class="hub-select w-full" data-testid="mg-tool" @change="selectTool($event.target.value)" :disabled="!toolsFor(category).length">
            <template x-for="t in toolsFor(category)" :key="t.id">
                <option :value="t.id" :selected="t.id === toolId" x-text="t.label"></option>
            </template>
        </select>
    </label>
    <label class="block min-w-0" x-show="currentModels().length">
        <span class="hub-label">Model</span>
        <select class="hub-select w-full" data-testid="mg-model" @change="selectModel($event.target.value)">
            <template x-for="m in currentModels()" :key="m.id">
                <option :value="m.id" :selected="m.id === modelId" x-text="m.label + (m.credits !== null ? ' · ' + formatCredits(m.credits) + ' credits' : '')"></option>
            </template>
        </select>
    </label>
</div>
<p x-show="currentTool() && currentTool().description" class="text-xs text-gray-500 dark:text-gray-400" x-text="currentTool() && currentTool().description"></p>
<p x-show="mgConfig && !toolsFor(category).length" x-cloak class="hub-alert hub-alert--info">No tools are switched on for this category yet.</p>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-3" x-show="paramFields().length">
    <template x-for="f in paramFields()" :key="toolId + '-' + f.key">
        <div class="min-w-0" :class="['media', 'textarea'].includes(f.type) ? 'sm:col-span-2' : ''">
            <span class="hub-label" x-text="f.type === 'range' ? f.label + ': ' + params[f.key] : f.label"></span>
            <template x-if="f.type === 'select'">
                <select class="hub-select w-full" :aria-label="f.label" @change="setParam(f.key, $event.target.value)">
                    <template x-for="o in f.options" :key="String(o.value)">
                        <option :value="o.value" :selected="String(o.value) === String(params[f.key])" x-text="o.label"></option>
                    </template>
                </select>
            </template>
            <template x-if="f.type === 'text' || f.type === 'number'">
                <input class="hub-input w-full" :type="f.type" :aria-label="f.label" :min="f.min" :max="f.max" :step="f.step" :value="params[f.key]" @change="setParam(f.key, $event.target.value)">
            </template>
            <template x-if="f.type === 'textarea'">
                <textarea class="hub-textarea w-full" rows="2" :aria-label="f.label" :value="params[f.key]" @change="setParam(f.key, $event.target.value)"></textarea>
            </template>
            <template x-if="f.type === 'range'">
                <input type="range" class="w-full accent-indigo-600" :aria-label="f.label" :min="f.min" :max="f.max" :step="f.step" :value="params[f.key]" @change="setParam(f.key, $event.target.value)">
            </template>
            <template x-if="f.type === 'toggle'">
                <label class="flex items-center gap-2 py-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600" :checked="!!params[f.key]" @change="setParam(f.key, $event.target.checked)">
                    <span x-text="f.label"></span>
                </label>
            </template>
            <template x-if="f.type === 'media'">
                <div class="flex items-center gap-3 flex-wrap">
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
        </div>
    </template>
</div>
