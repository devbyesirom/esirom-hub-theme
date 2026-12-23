<?php
/**
 * "Generate with Magnific" drawer for Concepts (staff and admins).
 *
 * Include inside the workflow page's Alpine component: it reads user, viewMode,
 * teamMembers, lightboxImage, openLightbox() and showToast() from the parent.
 * Open it with $dispatch('magnific-open', { id }) and listen for
 * `magnific-applied` to refresh the Concept. Needs js/magnific.js.
 */
if (!defined('ABSPATH')) {
    exit;
}
$hub_magnific_url = esc_url(esirom_hub_page_url('magnific-studio'));
?>
<div x-data="magnificConceptDrawer('<?php echo esc_js($hub_magnific_url); ?>')"
     @magnific-open.window="openFor($event.detail.id)"
     @keydown.escape.window.capture="if (drawerOpen && !lightboxImage) closeDrawer()">
    <div x-show="drawerOpen" x-cloak class="fixed inset-0 z-[90] flex justify-end" role="dialog" aria-modal="true" aria-labelledby="magnific-drawer-title" data-testid="mg-drawer">
        <div class="absolute inset-0 bg-black/50" @click="closeDrawer()"></div>

        <div class="relative flex h-full w-full max-w-xl flex-col bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 shadow-2xl">
            <header class="flex items-start justify-between gap-3 border-b border-gray-200 dark:border-gray-700 px-4 sm:px-5 py-3">
                <div class="min-w-0">
                    <h2 id="magnific-drawer-title" class="text-lg font-semibold text-gray-900 dark:text-white">Generate with Magnific</h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400 truncate" x-text="concept ? concept.title + ' · ' + brandName() : 'Loading concept…'"></p>
                </div>
                <button type="button" class="hub-btn hub-btn--ghost hub-btn--icon" @click="closeDrawer()" aria-label="Close">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </header>

            <div class="flex-1 overflow-y-auto overscroll-contain px-4 sm:px-5 py-4 flex flex-col gap-4 [&>*]:shrink-0" x-ref="body">
                <div x-show="loadingConcept || (mgConfigLoading && !mgConfig)" class="flex justify-center py-8"><span class="hub-spinner"></span></div>
                <p x-show="loadError" x-cloak class="hub-alert hub-alert--error" x-text="loadError"></p>
                <div x-show="mgConfigError && !mgConfig" x-cloak class="hub-alert hub-alert--error flex items-center justify-between gap-2 flex-wrap">
                    <span x-text="mgConfigError"></span>
                    <button type="button" class="underline text-sm" @click="loadMagnificConfig().then(() => mgConfig && applyDefaults())">Try again</button>
                </div>

                <template x-if="concept && mgConfig && !loadingConcept">
                    <div class="flex flex-col gap-4">
                        <!-- Latest draft -->
                        <section x-show="current" x-ref="result" class="space-y-3" aria-live="polite" data-testid="mg-drawer-result">
                            <div x-show="current && current.state === 'pending' && !current.stalled" class="flex items-center gap-3 rounded-lg bg-gray-100 dark:bg-gray-900 px-4 py-10">
                                <span class="hub-spinner"></span>
                                <span class="text-sm text-gray-700 dark:text-gray-300">Creating your draft… you can close this panel and come back.</span>
                            </div>
                            <div x-show="current && current.stalled" class="hub-alert hub-alert--warning flex items-center justify-between gap-2 flex-wrap">
                                <span>We've stopped checking on this draft.</span>
                                <button type="button" class="underline text-sm" @click="recheck()">Check again</button>
                            </div>
                            <p x-show="current && current.state === 'failed'" class="hub-alert hub-alert--error" x-text="(current && current.error) || 'This generation failed. Tweak the prompt and try again.'"></p>
                            <template x-for="o in (current ? current.outputs : [])" :key="o.url">
                                <div><?php include get_template_directory() . '/inc/magnific-output.php'; ?></div>
                            </template>

                            <div x-show="current && current.state === 'done'" class="space-y-3 rounded-xl border border-gray-200 dark:border-gray-700 p-3">
                                <p class="text-sm text-gray-600 dark:text-gray-300">Check the logo, spelling and brand colours before it goes to the client.</p>
                                <p x-show="applied" x-cloak class="hub-alert hub-alert--success" data-testid="mg-applied" x-text="applied"></p>
                                <div x-show="!applied" class="space-y-3">
                                    <label class="block">
                                        <span class="hub-label">Designer for finishing touches</span>
                                        <select class="hub-select w-full" data-testid="mg-designer" @change="designerId = $event.target.value">
                                            <option value="" :selected="!designerId">No specific designer</option>
                                            <template x-for="m in teamMembers" :key="m._id">
                                                <option :value="m._id" :selected="m._id === designerId" x-text="m.firstName + ' ' + (m.lastName || '')"></option>
                                            </template>
                                        </select>
                                    </label>
                                    <button type="button" class="hub-btn hub-btn--secondary hub-btn--block" :disabled="!!applying" @click="apply('designer')" x-text="applying === 'designer' ? 'Sending…' : 'Send to Designer (finishing touches)'"></button>
                                    <button type="button" class="hub-btn hub-btn--success hub-btn--block" x-show="!confirmingApproval" :disabled="!!applying" @click="confirmingApproval = true">Send for Client Approval</button>
                                    <div x-show="confirmingApproval" x-cloak class="hub-alert hub-alert--warning flex-col">
                                        <p x-text="brandName() + ' will be able to see this draft and approve it.'"></p>
                                        <div class="flex gap-2 flex-wrap">
                                            <button type="button" class="hub-btn hub-btn--success hub-btn--sm" data-testid="mg-confirm-approval" :disabled="!!applying" @click="apply('client_approval')" x-text="applying === 'client_approval' ? 'Sending…' : 'Yes, send to client'"></button>
                                            <button type="button" class="hub-btn hub-btn--ghost hub-btn--sm" :disabled="!!applying" @click="confirmingApproval = false">Cancel</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex gap-2 flex-wrap" x-show="current && current.state !== 'pending'">
                                <button type="button" class="hub-btn hub-btn--soft hub-btn--sm" @click="tweak()">Regenerate / Tweak</button>
                                <a class="hub-btn hub-btn--ghost hub-btn--sm" :href="studioLink()" x-text="'Open in Magnific Studio'"></a>
                                <a x-show="current && current.outputs.length" class="hub-btn hub-btn--ghost hub-btn--sm" :href="current && current.outputs.length ? downloadUrl(current.outputs[0].url) : '#'" download target="_blank" rel="noopener">Download</a>
                            </div>

                            <div x-show="history.length > 1">
                                <span class="hub-label">Drafts for this concept</span>
                                <div class="flex gap-2 overflow-x-auto pb-1">
                                    <template x-for="(g, i) in history" :key="g.id">
                                        <button type="button" class="h-16 w-16 shrink-0 overflow-hidden rounded-lg border-2 bg-gray-100 dark:bg-gray-900 text-xs text-gray-600 dark:text-gray-300" :aria-label="'Show draft ' + (history.length - i)"
                                                :class="current && current.id === g.id ? 'border-indigo-600' : 'border-transparent'" @click="showDraft(g)">
                                            <template x-if="g.outputs.length && g.outputs[0].kind === 'image'"><img :src="g.outputs[0].url" alt="" class="h-full w-full object-cover"></template>
                                            <span x-show="!(g.outputs.length && g.outputs[0].kind === 'image')" x-text="g.state === 'pending' ? 'In progress' : g.state === 'failed' ? 'Failed' : 'Draft ' + (history.length - i)"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </section>

                        <!-- Composer -->
                        <form class="space-y-4" x-ref="form" @submit.prevent="generate()">
                            <p x-show="current" class="border-t border-gray-200 dark:border-gray-700 pt-4 hub-section-title">Make another draft</p>
                            <div class="hub-segmented" role="tablist">
                                <template x-for="c in categories().filter((c) => c.id !== 'audio')" :key="c.id">
                                    <button type="button" role="tab" class="hub-segmented__item" :class="category === c.id ? 'is-active' : ''" :aria-selected="category === c.id" @click="chooseCategory(c.id)" x-text="c.short"></button>
                                </template>
                            </div>

                            <div x-show="references.length || inputSpec().show">
                                <span class="hub-label">Reference images</span>
                                <div class="flex gap-2 flex-wrap">
                                    <template x-for="r in references" :key="r.url">
                                        <button type="button" data-testid="mg-reference" class="relative h-20 w-20 overflow-hidden rounded-lg border-2 bg-gray-100 dark:bg-gray-900" :title="r.name" :aria-label="'Use ' + r.name + ' as the main reference'" :aria-pressed="referenceUrl === r.url"
                                                :class="referenceUrl === r.url ? 'border-indigo-600 ring-2 ring-indigo-500' : 'border-gray-200 dark:border-gray-700'" @click="referenceUrl = r.url">
                                            <template x-if="r.kind === 'image'"><img :src="r.url" alt="" class="h-full w-full object-cover"></template>
                                            <template x-if="r.kind === 'video'"><video :src="r.url" muted preload="metadata" class="h-full w-full object-cover"></video></template>
                                            <span class="absolute inset-x-0 bottom-0 bg-black/70 px-1 text-[10px] text-white truncate" x-text="r.label"></span>
                                        </button>
                                    </template>
                                    <label x-show="inputSpec().show" class="flex h-20 w-20 cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-gray-300 dark:border-gray-600 text-center text-xs text-gray-600 dark:text-gray-300 hover:border-indigo-400">
                                        <span x-text="uploadingReference ? 'Uploading…' : 'Upload'"></span>
                                        <input type="file" class="sr-only" :accept="inputSpec().accept" @change="uploadReference($event.target.files[0]); $event.target.value = ''">
                                    </label>
                                </div>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">The highlighted image is the main reference.</p>
                            </div>

                            <label class="block">
                                <span class="flex items-baseline justify-between gap-2">
                                    <span class="hub-label">Prompt (from the brief)</span>
                                    <button type="button" class="text-xs text-indigo-700 dark:text-indigo-300 underline" x-show="prompt !== autoPrompt" @click="prompt = autoPrompt">Reset to brief</button>
                                </span>
                                <textarea class="hub-textarea w-full" rows="7" x-model="prompt" x-ref="prompt" data-testid="mg-drawer-prompt"></textarea>
                            </label>

                            <?php include get_template_directory() . '/inc/magnific-controls.php'; ?>
                            <?php include get_template_directory() . '/inc/magnific-estimate.php'; ?>

                            <p x-show="generateError" x-cloak class="hub-alert hub-alert--error" x-text="generateError"></p>
                            <button type="submit" class="hub-btn hub-btn--primary hub-btn--lg hub-btn--block" :disabled="!!blockedReason() || generating" data-testid="mg-drawer-generate">
                                <span x-show="generating" class="hub-spinner hub-spinner--sm"></span>
                                <span x-text="generating ? 'Starting…' : (current ? 'Generate again' : 'Generate')"></span>
                            </button>
                            <p x-show="blockedReason()" class="text-xs text-center text-gray-600 dark:text-gray-400" x-text="blockedReason()"></p>
                            <a x-show="!current" class="block text-center text-sm text-indigo-700 dark:text-indigo-300 underline" :href="studioLink()">Open in Magnific Studio</a>
                        </form>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>

<script>
function magnificConceptDrawer(studioUrl) {
    const M = window.HubMagnific;

    return Object.assign(M.composer(), {
        drawerOpen: false, loadingConcept: false, loadError: '', concept: null, conceptId: '',
        prompt: '', autoPrompt: '', references: [], referenceUrl: '', uploadingReference: false,
        current: null, history: [], generating: false, generateError: '',
        designerId: '', applying: '', confirmingApproval: false, applied: '',
        appliedByDraft: {}, titles: {}, poller: null, openSeq: 0,

        zoom(url) { this.openLightbox(url); },
        brandName() {
            const c = this.concept && this.concept.clientId;
            return (c && (c.brandName || c.name)) || 'The client';
        },

        async openFor(id) {
            if (!id || !this.user || this.user.role === 'client' || this.viewMode === 'client') return;
            if (!this.poller) this.poller = M.createPoller((gen) => this.onPolled(gen));
            const seq = ++this.openSeq;
            const sameConcept = this.conceptId === id;
            this.drawerOpen = true;
            this.loadError = '';
            this.generateError = '';
            this.confirmingApproval = false;
            if (!sameConcept) {
                Object.assign(this, { concept: null, conceptId: id, current: null, history: [], references: [], referenceUrl: '', prompt: '', autoPrompt: '', applied: '', designerId: '' });
            }
            this.loadingConcept = true;
            try {
                const [data] = await Promise.all([
                    M.request('/workflow/concepts/' + encodeURIComponent(id)),
                    this.loadMagnificConfig()
                ]);
                if (seq !== this.openSeq) return;
                const concept = data.concept;
                if (!concept) throw new Error('That concept could not be loaded.');
                const wasEdited = sameConcept && this.prompt !== this.autoPrompt;
                this.concept = concept;
                this.titles[id] = concept.title;
                this.references = M.conceptReferences(concept);
                if (!this.references.some((r) => r.url === this.referenceUrl)) this.referenceUrl = this.references.length ? this.references[0].url : '';
                this.autoPrompt = M.conceptPrompt(concept);
                if (!wasEdited) this.prompt = this.autoPrompt;
                this.designerId = M.idOf(concept.assignedTo);
                if (this.mgConfig && !sameConcept) this.applyDefaults();
                else if (this.mgConfig) this.queueEstimate();
            } catch (e) {
                if (seq === this.openSeq) this.loadError = e.message;
                return;
            } finally {
                if (seq === this.openSeq) this.loadingConcept = false;
            }
            await this.loadHistory(seq, id);
        },
        closeDrawer() {
            this.drawerOpen = false;
            this.confirmingApproval = false;
        },

        applyDefaults() {
            if (!this.concept) return;
            this.chooseCategory(M.conceptCategory(this.concept));
        },
        chooseCategory(id) {
            let toolId;
            if (id === 'video' && this.references.length) {
                const tool = this.toolsFor(id).find((t) => /image.?to.?video|i2v/i.test(t.id + ' ' + t.label));
                toolId = tool && tool.id;
            }
            this.selectCategory(id, toolId);
            const aspect = M.conceptAspect(this.concept);
            const field = this.paramFields().find((f) => f.key === 'aspectRatio');
            if (field && field.options.some((o) => o.value === aspect)) this.setParam('aspectRatio', aspect);
        },

        async loadHistory(seq, id) {
            try {
                const list = M.normaliseList(await M.api('/generations?' + new URLSearchParams({ conceptId: id, limit: 8 })), 8);
                if (seq !== this.openSeq) return;
                const known = this.history.filter((g) => !list.items.some((n) => n.id === g.id));
                this.history = [...known, ...list.items];
                const selected = this.current && this.history.find((g) => g.id === this.current.id);
                this.current = selected || this.history[0] || null;
                this.applied = (this.current && this.appliedByDraft[this.current.id]) || '';
                this.history.filter((g) => g.state === 'pending').forEach((g) => this.poller.watch(g.id));
            } catch (e) { /* earlier drafts are a convenience; generating still works without them */ }
        },
        showDraft(g) {
            this.current = g;
            this.confirmingApproval = false;
            this.applied = this.appliedByDraft[g.id] || '';
        },

        referenceFits() {
            const spec = this.inputSpec();
            const ref = this.references.find((r) => r.url === this.referenceUrl);
            return spec.show && !!ref && spec.accept.indexOf(ref.kind + '/') !== -1;
        },
        async uploadReference(file) {
            if (!file || this.uploadingReference) return;
            const kind = (file.type || '').split('/')[0];
            if (this.inputSpec().accept.indexOf(kind + '/') === -1) {
                this.generateError = 'That file type cannot be used with this tool.';
                return;
            }
            this.uploadingReference = true;
            this.generateError = '';
            const conceptId = this.conceptId;
            try {
                const url = await M.upload(file);
                if (conceptId !== this.conceptId) return;
                this.references = [...this.references, { url, kind, label: 'Uploaded', name: file.name, isLogo: false }];
                this.referenceUrl = url;
            } catch (e) {
                this.generateError = e.message;
            } finally {
                this.uploadingReference = false;
            }
        },

        blockedReason() {
            if (this.accessDisabled()) return 'Your Magnific access is switched off.';
            if (!this.toolId) return 'No tool is available for this category.';
            if (this.uploadingReference || this.uploadingParam()) return 'Waiting for your upload to finish.';
            const spec = this.inputSpec();
            if (spec.required && !this.referenceFits()) return 'Choose or upload a ' + spec.label.toLowerCase() + ' to continue.';
            if (this.promptRequired() && !this.prompt.trim()) return 'Add a prompt to continue.';
            if (this.wouldExceedCap()) return 'Over your monthly cap.';
            return '';
        },
        async generate() {
            if (this.generating || this.blockedReason()) return;
            this.generating = true;
            this.generateError = '';
            const conceptId = this.conceptId;
            const request = { category: this.category, tool: this.toolId, model: this.modelId, prompt: this.prompt.trim(), params: this.cleanParams() };
            if (this.referenceFits()) request.referenceUrl = this.referenceUrl;
            try {
                const gen = M.normaliseGeneration(await M.api('/from-concept/' + encodeURIComponent(conceptId), { method: 'POST', body: request }));
                if (!gen.id) throw new Error('The server did not return a generation to follow.');
                const filled = Object.assign(gen, {
                    category: gen.category || request.category,
                    tool: gen.tool || request.tool,
                    model: gen.model || request.model,
                    conceptId
                });
                if (filled.state === 'pending') this.poller.watch(filled.id);
                if (conceptId !== this.conceptId) return;
                this.history = [filled, ...this.history.filter((g) => g.id !== filled.id)];
                this.showDraft(filled);
                this.$nextTick(() => this.$refs.body.scrollTo({ top: 0, behavior: 'smooth' }));
            } catch (e) {
                this.generateError = e.message;
            } finally {
                this.generating = false;
            }
        },
        onPolled(update) {
            const index = this.history.findIndex((g) => g.id === update.id);
            const previous = index === -1 ? null : this.history[index];
            const next = Object.assign({}, previous || {});
            Object.keys(update).forEach((k) => {
                const v = update[k];
                if (v !== '' && v !== null && v !== undefined && !(Array.isArray(v) && !v.length)) next[k] = v;
            });
            next.stalled = !!update.stalled;
            if (previous) {
                this.history.splice(index, 1, next);
                if (this.current && this.current.id === next.id) this.current = next;
            }
            if (update.state && update.state !== 'pending') {
                const title = this.titles[next.conceptId] || next.conceptTitle;
                const about = title ? ' for “' + title + '”' : '';
                this.showToast(update.state === 'done' ? 'Magnific draft ready' + about + '.' : 'Magnific draft failed' + about + '.', update.state === 'done' ? 'success' : 'error');
                if (this.drawerOpen) this.loadMagnificConfig().then(() => this.queueEstimate());
            }
        },
        recheck() {
            this.current.stalled = false;
            this.poller.watch(this.current.id);
        },

        tweak() {
            this.confirmingApproval = false;
            const g = this.current;
            if (g && g.prompt) this.prompt = g.prompt;
            this.$refs.form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            this.$nextTick(() => this.$refs.prompt.focus({ preventScroll: true }));
        },
        studioLink() {
            const q = new URLSearchParams();
            if (this.current) q.set('generation', this.current.id);
            else {
                q.set('concept', this.conceptId);
                q.set('client', M.idOf(this.concept && this.concept.clientId));
                q.set('category', this.category);
            }
            return studioUrl + (studioUrl.indexOf('?') === -1 ? '?' : '&') + q.toString();
        },

        async apply(nextAction) {
            if (this.applying || !this.current) return;
            this.applying = nextAction;
            this.generateError = '';
            const draft = this.current;
            const conceptId = this.conceptId;
            const concept = this.concept;
            try {
                // Assign first so the routing below (and its notification) sees the chosen designer.
                if (nextAction === 'designer' && this.designerId && this.designerId !== M.idOf(concept.assignedTo)) {
                    await M.request('/workflow/concepts/' + encodeURIComponent(conceptId), { method: 'PUT', body: { assignedTo: this.designerId } });
                }
                await M.api('/generations/' + encodeURIComponent(draft.id) + '/apply-to-concept', { method: 'POST', body: { conceptId, nextAction } });
                const message = nextAction === 'designer' ? 'Sent to the designer for finishing touches.' : 'Sent to the client for approval.';
                this.appliedByDraft[draft.id] = message;
                if (this.current && this.current.id === draft.id) this.applied = message;
                this.confirmingApproval = false;
                this.showToast(message, 'success');
                this.$dispatch('magnific-applied', { conceptId });
            } catch (e) {
                this.showToast(e.message, 'error', 6000);
            } finally {
                this.applying = '';
            }
        }
    });
}
</script>
