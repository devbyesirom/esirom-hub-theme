<?php
/** Download button for one stock `item`, and the logged confirmation once it has been used. */
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="space-y-1.5">
    <button type="button" class="hub-btn hub-btn--secondary hub-btn--sm hub-btn--block" :disabled="cannotTake(item)" :aria-label="'Download ' + item.title" @click="downloadStock(item)" data-testid="mg-stock-download">
        <span x-show="item.busy === 'download'" class="hub-spinner hub-spinner--sm"></span>
        <span x-text="item.busy === 'download' ? 'Preparing…' : item.files.length ? 'Download again' : 'Download'"></span>
    </button>
    <p x-show="item.logged" x-cloak class="text-xs text-emerald-700 dark:text-emerald-300" data-testid="mg-stock-logged">
        Logged under your name.
        <template x-for="(f, i) in item.files" :key="f.url"><a :href="f.url" :download="f.name" target="_blank" rel="noopener" class="mr-1 underline" x-text="item.files.length > 1 ? 'Open file ' + (i + 1) : 'Open the file'"></a></template>
    </p>
</div>
