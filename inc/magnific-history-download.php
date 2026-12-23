<?php
/** Download button for one history `item`. */
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="space-y-1.5">
    <button type="button" class="hub-btn hub-btn--secondary hub-btn--sm hub-btn--block" :disabled="!!item.busy || !item.downloadable" :aria-label="'Download ' + (item.title || item.prompt || 'this item').slice(0, 80)" @click="downloadHistory(item)" data-testid="mg-history-download">
        <span x-show="item.busy === 'download'" class="hub-spinner hub-spinner--sm"></span>
        <span x-text="item.busy === 'download' ? 'Preparing…' : item.downloadable ? 'Download' : 'No file on Magnific'"></span>
    </button>
    <template x-for="f in item.files" :key="f.url"><p class="text-xs text-gray-600 dark:text-gray-400">Not started? <a :href="f.url" :download="f.name" target="_blank" rel="noopener" class="underline">Open the file</a></p></template>
</div>
