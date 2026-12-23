<?php
/**
 * Actions for one image, clip or track `o` of generation `g`. Written out in
 * full for a single result, and as icons where several share a card. Requires
 * the Magnific Studio Alpine.js component.
 */
if (!defined('ABSPATH')) {
    exit;
}
$mg_icon = function ($path) {
    return '<svg class="w-4 h-4 shrink-0" x-show="g.outputs.length > 1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="' . $path . '"/></svg>';
};
$mg_tick = 'M5 13l4 4L19 7';
$mg_size = ":class=\"g.outputs.length > 1 ? 'hub-btn--icon !p-1' : ''\"";
?>
<div class="mt-1.5 flex flex-wrap gap-1" :class="g.outputs.length > 1 ? 'justify-center' : 'gap-2'" data-testid="mg-output-actions">
    <a :href="downloadUrl(o.url)" download target="_blank" rel="noopener" class="hub-btn hub-btn--secondary hub-btn--sm" <?php echo $mg_size; ?> :aria-label="'Download' + outputSuffix(g, i)" title="Download">
        <?php echo $mg_icon('M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 11l5 5 5-5M12 4v12'); ?>
        <span x-show="g.outputs.length < 2">Download</span>
    </a>
    <button type="button" x-show="o.kind === 'image'" class="hub-btn hub-btn--secondary hub-btn--sm" <?php echo $mg_size; ?> :aria-label="'Use as reference' + outputSuffix(g, i)" title="Use as reference" data-testid="mg-use-reference" @click="useAsReference(g, o)">
        <?php echo $mg_icon('M4 6a2 2 0 012-2h9a2 2 0 012 2v9a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm0 7l4-4 5 5M20 9v9a2 2 0 01-2 2H9'); ?>
        <span x-show="g.outputs.length < 2">Use as reference</span>
    </button>
    <button type="button" x-show="canSave(g, o)" class="hub-btn hub-btn--secondary hub-btn--sm" <?php echo $mg_size; ?> :disabled="actionBusy(g.id) || !!o.savedConcept || !canSaveOutput(i)" :aria-label="(o.savedConcept ? 'Saved to Concept' : conceptAction(g)) + outputSuffix(g, i)" :title="!canSaveOutput(i) ? firstOnlyText() : o.savedConcept ? 'Saved to Concept' : conceptAction(g)" data-testid="mg-save-concept" @click="saveAsConcept(g, i)">
        <span x-show="!o.savedConcept" class="contents"><?php echo $mg_icon('M12 3a6 6 0 00-3.5 10.9V17h7v-3.1A6 6 0 0012 3zM9.5 21h5'); ?></span>
        <span x-show="o.savedConcept" class="contents"><?php echo $mg_icon($mg_tick); ?></span>
        <span x-show="g.outputs.length < 2" x-text="o.savedConcept ? 'Saved to Concept' : conceptAction(g)"></span>
    </button>
    <button type="button" x-show="canSave(g, o)" class="hub-btn hub-btn--secondary hub-btn--sm" <?php echo $mg_size; ?> :disabled="actionBusy(g.id) || !!o.banked || !canSaveOutput(i)" :aria-label="(o.banked ? 'In Content Bank' : 'Save to Content Bank') + outputSuffix(g, i)" :title="!canSaveOutput(i) ? firstOnlyText() : o.banked ? 'In Content Bank' : 'Save to Content Bank'" data-testid="mg-save-bank" @click="sendToContentBank(g, i)">
        <span x-show="!o.banked" class="contents"><?php echo $mg_icon('M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7zm9 3v6m-3-3h6'); ?></span>
        <span x-show="o.banked" class="contents"><?php echo $mg_icon($mg_tick); ?></span>
        <span x-show="g.outputs.length < 2" x-text="o.banked ? 'In Content Bank' : 'Save to Content Bank'"></span>
    </button>
    <button type="button" x-show="o.kind !== 'audio'" class="hub-btn hub-btn--ghost hub-btn--sm" <?php echo $mg_size; ?> :aria-label="'Edit' + outputSuffix(g, i)" title="Edit" data-testid="mg-edit-output" @click="useAsSource(g, o)">
        <?php echo $mg_icon('M15.5 5.5l3 3L8 19H5v-3L15.5 5.5z'); ?>
        <span x-show="g.outputs.length < 2">Edit</span>
    </button>
</div>
