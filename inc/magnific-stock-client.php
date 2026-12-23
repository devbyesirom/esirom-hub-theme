<?php
/**
 * Who stock downloads are for. Used in the Stock section and its preview, which
 * share one choice. Set $mg_client_testid first.
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<label class="block w-full sm:w-64">
    <span class="hub-label">Client (optional)</span>
    <select class="hub-select w-full" data-testid="<?php echo esc_attr($mg_client_testid); ?>" @change="stockClient = $event.target.value">
        <option value="" :selected="!stockClient">Not for a particular client</option>
        <template x-for="c in clientOptions()" :key="c.id"><option :value="c.id" :selected="c.id === stockClient" x-text="c.name"></option></template>
    </select>
</label>
