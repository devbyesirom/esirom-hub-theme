/**
 * Stock library and Earlier Magnific history for Magnific Studio.
 *
 * Adds HubMagnific.library(): Alpine state and methods merged into the page
 * component with Object.assign, so it has no getters. Load after js/magnific.js.
 * Uses /api/magnific/stock, /history and /admin/stock-log (backend 1.18.0).
 *
 * Earlier history and the stock log are read-only. Nothing here deletes, hides
 * or archives anything, and no such call may be added.
 */
(function () {
    'use strict';

    var M = window.HubMagnific;
    var BACKEND_VERSION = '1.18.0';
    var PAGE_SIZE = 24;
    var LOG_PAGE_SIZE = 15;

    // What each filter shows when it is not in use. The server says which filters a type has.
    var ANY = {
        orientation: 'Any orientation', contentType: 'Any content', license: 'Any licence', people: 'People: any', color: 'Any colour',
        period: 'Any date', ai: 'AI: any', resolution: 'Any resolution', topic: 'Any topic', shape: 'Any icon style'
    };
    var FREE_TEXT = { genre: 'Genre, e.g. Rock', mood: 'Mood, e.g. Happy', category: 'Category, e.g. rain-and-storm' };
    var OPTION_LABELS = {
        contentType: { photo: 'Photos', vector: 'Vectors', psd: 'PSDs', template: 'Templates', mockup: 'Mockups', footage: 'Footage', motion_graphics: 'Motion graphics', standard: 'Standard', animated: 'Animated', sticker: 'Stickers', uicon: 'Interface icons' },
        license: { free: 'Free only', premium: 'Premium only' },
        people: { include: 'With people', exclude: 'Without people' },
        color: { gray: 'Grey', 'solid-black': 'Solid black', multicolor: 'Multicolour' },
        ai: { only: 'AI-generated only', excluded: 'No AI-generated' },
        shape: { fill: 'Filled', 'lineal-color': 'Outline with colour', 'hand-drawn': 'Hand-drawn' },
        resolution: { 720: '720p', 1080: '1080p', '2k': '2K', '4k': '4K' },
        period: { '7d': 'Last 7 days', '30d': 'Last 30 days', '90d': 'Last 90 days', 'last-semester': 'Last six months', 'three-months': 'Last three months', 'six-months': 'Last six months', 'one-year': 'Last year' },
        imageSize: { small: 'Small (1000px)', medium: 'Medium (1500px)', large: 'Large (2000px)', original: 'Original' }
    };
    var ONE_OF = { image: 'Image', photo: 'Photo', vector: 'Vector', psd: 'PSD', template: 'Template', mockup: 'Mockup', video: 'Video', icon: 'Icon', music: 'Music', sfx: 'Sound effect' };
    var MEDIA = { image: 'image', icon: 'image', video: 'video', music: 'audio', sfx: 'audio' };
    var HISTORY_TYPES = [{ id: 'image', label: 'Images' }, { id: 'video', label: 'Videos' }, { id: 'audio', label: 'Audio' }, { id: 'other', label: 'Other' }];

    function optionLabel(name, value) {
        var known = OPTION_LABELS[name] && OPTION_LABELS[name][value];
        if (known) return known;
        var words = String(value).replace(/[_-]+/g, ' ');
        return words.charAt(0).toUpperCase() + words.slice(1);
    }
    function optionList(name, values) {
        return values.map(function (v) { return { value: String(v), label: optionLabel(name, v) }; });
    }

    function webUrl(v) { return typeof v === 'string' && /^https?:\/\//i.test(v) ? v : ''; }

    function clock(seconds) {
        var s = M.num(seconds);
        return s === null ? '' : Math.floor(s / 60) + ':' + String(Math.round(s % 60)).padStart(2, '0');
    }

    /** The parts of a stock item that its details can fill in or correct. */
    function stockFacts(raw) {
        var thumbnail = webUrl(raw.thumbnailUrl);
        return {
            title: raw.title || 'Untitled',
            author: raw.author || '',
            page: webUrl(raw.pageUrl),
            thumbnail: thumbnail,
            preview: webUrl(raw.previewUrl) || thumbnail,
            contentType: raw.contentType || '',
            license: raw.license || '',
            ai: typeof raw.isAiGenerated === 'boolean' ? raw.isAiGenerated : null,
            duration: clock(raw.durationSeconds),
            formats: raw.formats || [],
            versions: raw.versions || []
        };
    }

    function stockItem(raw) {
        return Object.assign({
            key: raw.type + ':' + raw.id, id: String(raw.id), type: raw.type, media: MEDIA[raw.type] || 'image',
            choice: {}, detailed: false, broken: false, busy: '', logged: false, files: [], bankedFor: '', bankedConcept: ''
        }, stockFacts(raw));
    }

    function historyItem(raw) {
        var thumbnail = webUrl(raw.thumbnailUrl);
        return {
            key: 'history:' + raw._id, id: String(raw._id), media: raw.type || 'other',
            uploaded: raw.kind === 'upload', downloadable: raw.downloadable !== false,
            title: raw.title || '', prompt: raw.prompt || '', tool: M.humanise(raw.tool), createdAt: raw.createdAt || '',
            thumbnail: thumbnail, preview: webUrl(raw.previewUrl) || thumbnail,
            broken: false, busy: '', files: []
        };
    }

    function filesOf(data) {
        var files = (data.files && data.files.length ? data.files : [data])
            .filter(function (f) { return webUrl(f.url); })
            .map(function (f) { return { url: f.url, name: f.filename || '' }; });
        if (!files.length) throw new Error('The server did not send a file back. Try again in a moment.');
        return files;
    }

    /** The file is on another domain, so it opens in a new tab in case the browser shows it rather than saving it. */
    function openFile(file) {
        var a = document.createElement('a');
        a.href = file.url;
        a.download = file.name;
        a.target = '_blank';
        a.rel = 'noopener';
        document.body.appendChild(a);
        a.click();
        a.remove();
    }

    function library() {
        return {
            stock: { types: [], options: {}, type: 'image', query: '', order: '', filters: {}, started: false, items: [], next: null, page: 1, loading: false, error: '', missing: false, configError: '', seq: 0 },
            stockClient: '', allowance: null,
            history: { search: '', from: '', to: '', type: '', kind: '', tool: '', tools: [], items: [], next: null, page: 1, total: null, loaded: false, loading: false, error: '', missing: false, seq: 0 },
            stockLog: { items: [], page: 1, pages: 1, total: null, search: '', action: '', loading: false, error: '', missing: false, seq: 0 },
            viewer: null, viewerReturn: null,

            /* ---- shared ---- */
            missingText(what) { return what + ' is not on the server yet. It needs Hub backend ' + BACKEND_VERSION + ' or later.'; },
            async loadPage(section, more, path, params, normalise) {
                const seq = ++section.seq;
                const page = more ? section.page + 1 : 1;
                Object.assign(section, { loading: true, error: '', missing: false }, more ? {} : { items: [], next: null });
                const q = new URLSearchParams({ limit: PAGE_SIZE });
                Object.entries(Object.assign({}, params, more ? section.next : {})).forEach(([k, v]) => { if (v) q.set(k, v); });
                try {
                    const data = await M.api(path + '?' + q.toString());
                    if (seq !== section.seq) return;
                    const known = more ? section.items : [];
                    const added = (data.items || []).map(normalise).filter((n) => !known.some((i) => i.key === n.key));
                    const next = data.nextCursor ? { cursor: data.nextCursor } : (page < (data.pages || 1) ? { page: page + 1 } : null);
                    Object.assign(section, { items: known.concat(added), next, page, total: M.num(data.total) });
                } catch (e) {
                    if (seq !== section.seq) return;
                    if (e.status === 404) section.missing = true;
                    else section.error = e.message;
                } finally {
                    if (seq === section.seq) section.loading = false;
                }
            },
            openViewer(source, item) {
                this.viewerReturn = document.activeElement;
                this.viewer = { source, item, error: '' };
                if (source === 'stock') this.loadStockDetails(item);
                this.$nextTick(() => { const d = document.querySelector('[data-mg-viewer]'); if (d) d.focus(); });
            },
            closeViewer() {
                if (!this.viewer) return;
                this.viewer = null;
                if (this.viewerReturn) this.viewerReturn.focus();
                this.viewerReturn = null;
            },
            /** Errors belong beside the button that caused them: in the open preview, or as a toast from the grid. */
            libraryError(item, message) {
                if (this.viewer && this.viewer.item.key === item.key) this.viewer.error = message;
                else this.showToast(message, 'error');
            },
            async libraryAction(item, name, run) {
                if (item.busy) return;
                item.busy = name;
                if (this.viewer) this.viewer.error = '';
                try {
                    await run();
                } catch (e) {
                    if (e.data && e.data.code === 'stock_daily_limit') this.allowance = Object.assign({ dailyLimit: null }, this.allowance, { remainingToday: 0 });
                    this.libraryError(item, e.message);
                } finally {
                    item.busy = '';
                }
            },

            /* ---- stock: searching ---- */
            openStock() {
                this.tab = 'stock';
                this.loadStockConfig();
            },
            /** Also refreshes how many downloads the team has left. */
            async loadStockConfig() {
                const s = this.stock;
                s.configError = '';
                try {
                    const data = await M.api('/stock/config');
                    s.types = data.types || [];
                    s.options = data.downloadOptions || {};
                    s.missing = false;
                    this.allowance = data.allowance || null;
                } catch (e) {
                    if (e.status === 404) s.missing = true;
                    else s.configError = e.message;
                }
            },
            stockType(id) { return this.stock.types.find((t) => t.id === (id || this.stock.type)) || { filters: [] }; },
            stockTypeLabel(type, contentType) { return (type === 'image' && ONE_OF[contentType]) || ONE_OF[type] || ''; },
            stockFilters() {
                return this.stockType().filters.map((f) => ({
                    name: f.name,
                    any: ANY[f.name] || FREE_TEXT[f.name] || optionLabel('', f.name),
                    options: f.options ? optionList(f.name, f.options) : null
                }));
            },
            selectStockType(id) {
                const s = this.stock;
                if (s.type === id) return;
                s.type = id;
                const kept = {};
                this.stockType().filters.forEach((f) => {
                    if (f.options && f.options.includes(s.filters[f.name])) kept[f.name] = s.filters[f.name];
                });
                s.filters = kept;
                this.refreshStock();
            },
            setStockFilter(name, value) {
                this.stock.filters = Object.assign({}, this.stock.filters, { [name]: value.trim() });
                this.refreshStock();
            },
            needsStockQuery() { return !!this.stockType().needsSearch && !this.stock.query.trim(); },
            refreshStock() {
                const s = this.stock;
                if (s.started && !this.needsStockQuery()) return this.searchStock();
                Object.assign(s, { seq: s.seq + 1, started: false, items: [], next: null, loading: false, error: '' });
            },
            searchStock(more = false) {
                const s = this.stock;
                if (more ? s.loading || !s.next : this.needsStockQuery()) return;
                // Load more has to repeat the search it continues, whatever has been typed since.
                if (!more) s.sent = Object.assign({ type: s.type, q: s.query.trim(), order: s.order }, s.filters);
                s.started = true;
                return this.loadPage(s, more, '/stock/search', s.sent, stockItem);
            },
            async loadStockDetails(item) {
                if (item.detailed) return;
                try {
                    const data = await M.api(this.stockPath(item));
                    const facts = stockFacts(data.item);
                    if (facts.ai === null) facts.ai = item.ai;
                    if (!facts.thumbnail) { facts.thumbnail = item.thumbnail; facts.preview = facts.preview || item.preview; }
                    Object.assign(item, facts, { detailed: true });
                    if (data.allowance) this.allowance = data.allowance;
                } catch (e) {
                    this.libraryError(item, e.message);
                }
            },
            stockPath(item, action) { return '/stock/' + encodeURIComponent(item.type) + '/' + encodeURIComponent(item.id) + (action ? '/' + action : ''); },

            /* ---- stock: taking an item ---- */
            allowanceText() {
                const a = this.allowance;
                if (!a) return '';
                return M.formatCredits(a.remainingToday) + (a.dailyLimit !== null ? ' of ' + M.formatCredits(a.dailyLimit) : '') + ' team downloads left today';
            },
            stockLimitReached() { return !!this.allowance && this.allowance.remainingToday === 0; },
            limitReachedText() {
                const limit = this.allowance && this.allowance.dailyLimit;
                return 'The team has used all ' + (limit ? M.formatCredits(limit) + ' ' : '') + 'stock downloads for today. They start again at midnight, Jamaica time. You can still search and preview.';
            },
            cannotTake(item) { return !!item.busy || this.stockLimitReached() || this.accessDisabled(); },
            /** The versions of an item someone can pick between before downloading. */
            stockChoices(item) {
                const o = this.stock.options;
                const pick = (name, label, any, options) => (options.length > 1 ? [{ name, label, any, options }] : []);
                if (item.type === 'icon') {
                    const png = !item.choice.format || item.choice.format === 'png';
                    return [
                        ...pick('format', 'Format', 'PNG', (o.iconFormats || []).filter((f) => f !== 'png').map((f) => ({ value: f, label: f.toUpperCase() }))),
                        ...(png ? pick('pngSize', 'Size', '512px', (o.pngSizes || []).filter((n) => n !== 512).map((n) => ({ value: String(n), label: n + 'px' }))) : [])
                    ];
                }
                if (item.type === 'video') {
                    return pick('optionId', 'Version', 'Best available', item.versions.map((v) => ({
                        value: v.id, label: [v.quality || (v.height ? v.height + 'p' : ''), v.width && v.height ? v.width + ' × ' + v.height : '', (v.container || '').toUpperCase(), v.isOriginal ? 'original' : ''].filter(Boolean).join(', ') || 'Version ' + v.id
                    })));
                }
                if (item.type === 'image' && item.contentType === 'photo') return pick('imageSize', 'Size', 'Largest available', optionList('imageSize', o.imageSizes || []));
                if (item.type === 'image') return pick('format', 'Format', 'Everything available', item.formats.map((f) => ({ value: f, label: f.toUpperCase() })));
                return [];
            },
            stockLogged(item, data) {
                item.logged = true;
                if (data.allowance) this.allowance = data.allowance;
            },
            downloadStock(item) {
                if (this.cannotTake(item)) return;
                return this.libraryAction(item, 'download', async () => {
                    const body = {};
                    this.stockChoices(item).forEach((c) => { if (item.choice[c.name]) body[c.name] = item.choice[c.name]; });
                    const data = await M.api(this.stockPath(item, 'download'), { method: 'POST', body });
                    this.stockLogged(item, data);
                    item.files = filesOf(data);
                    openFile(item.files[0]);
                    this.showToast('Download logged under your name.');
                });
            },
            canBankStock(item) { return !!this.stockType(item.type).canSave; },
            canReferenceStock(item) { return this.canBankStock(item) && item.media === 'image'; },
            stockClients() { return this.clientOptions().filter((c) => c.id !== M.INTERNAL_CLIENT.id); },
            stockToContentBank(item) {
                const clientId = this.stockClient;
                if (!clientId || this.cannotTake(item) || item.bankedFor === clientId) return;
                return this.libraryAction(item, 'bank', async () => {
                    const body = { target: 'content_bank', clientId };
                    if (item.choice.optionId) body.optionId = item.choice.optionId;
                    const data = await M.api(this.stockPath(item, 'save'), { method: 'POST', body });
                    this.stockLogged(item, data);
                    item.bankedFor = clientId;
                    item.bankedConcept = M.idOf(data.concept);
                    this.showToast(data.message || 'Sent to the Content Bank.');
                });
            },
            /** The server keeps the image with the client's brand assets, which also gives Magnific a file it can read. */
            stockAsReference(item) {
                const clientId = this.stockClient;
                if (!clientId || this.cannotTake(item)) return;
                // Checked first, so a download is not used up on an image there is no room for.
                if (this.category !== 'image_generate') this.selectCategory('image_generate');
                if (!this.canUseReferences()) return this.libraryError(item, 'The chosen model does not take reference images. Choose another model on the Create tab first.');
                if (this.refs.length >= this.maxReferences()) return this.libraryError(item, 'You already have ' + this.maxReferences() + ' reference images. Take one off on the Create tab first.');
                return this.libraryAction(item, 'reference', async () => {
                    const data = await M.api(this.stockPath(item, 'save'), { method: 'POST', body: { target: 'reference', clientId } });
                    this.stockLogged(item, data);
                    if (!webUrl(data.fileUrl)) throw new Error('The image was saved, but the server did not send it back. Look in the client\'s brand assets.');
                    this.viewerReturn = null;
                    this.closeViewer();
                    this.tab = 'create';
                    this.useAsReference({ clientId }, { url: data.fileUrl, name: item.title });
                });
            },

            /* ---- earlier history ---- */
            openHistory() {
                this.tab = 'history';
                if (this.history.loaded || this.history.loading) return;
                this.loadHistory();
                this.loadHistoryFilters();
            },
            async loadHistoryFilters() {
                try {
                    const data = await M.api('/history/filters');
                    this.history.tools = (data.tools || []).map((t) => ({ id: t.id, label: M.humanise(t.id) + ' (' + M.formatCredits(t.count) + ')' }));
                } catch (e) { /* the list works without the tool filter, and says so itself if the server is too old */ }
            },
            historyTypes() { return HISTORY_TYPES; },
            historyFiltered() { const h = this.history; return !!(h.search.trim() || h.from || h.to || h.type || h.kind || h.tool); },
            clearHistoryFilters() {
                Object.assign(this.history, { search: '', from: '', to: '', type: '', kind: '', tool: '' });
                this.loadHistory();
            },
            async loadHistory(more = false) {
                const h = this.history;
                if (more && (h.loading || !h.next)) return;
                if (!more && h.from && h.to && h.from > h.to) {
                    Object.assign(h, { seq: h.seq + 1, items: [], next: null, total: null, loading: false, missing: false, error: 'The From date must be on or before the To date.' });
                    return;
                }
                if (!more) h.sent = { search: h.search.trim(), from: h.from, to: h.to, type: h.type, kind: h.kind, tool: h.tool };
                await this.loadPage(h, more, '/history', h.sent, historyItem);
                h.loaded = !h.missing && !h.error;
            },
            downloadHistory(item) {
                if (!item.downloadable) return;
                return this.libraryAction(item, 'download', async () => {
                    item.files = filesOf(await M.api('/history/' + encodeURIComponent(item.id) + '/download'));
                    openFile(item.files[0]);
                    this.showToast('Your download has started.');
                });
            },

            /* ---- stock log, on Usage & Audit ---- */
            async loadStockLog(page = 1) {
                const log = this.stockLog;
                const seq = ++log.seq;
                Object.assign(log, { loading: true, error: '', missing: false });
                const q = new URLSearchParams({ month: this.month, page, limit: LOG_PAGE_SIZE });
                ['search', 'action'].forEach((k) => { if (log[k]) q.set(k, log[k]); });
                try {
                    const data = await M.api('/admin/stock-log?' + q.toString());
                    if (seq !== log.seq) return;
                    const items = (data.entries || []).map((r) => ({
                        id: String(r._id), when: r.createdAt, who: r.userName || 'Former user', title: r.title || 'Untitled', page: webUrl(r.pageUrl), type: this.stockTypeLabel(r.stockType, r.contentType),
                        action: r.action === 'save' ? (r.target === 'reference' ? 'Saved as a reference' : 'Saved to Content Bank') : 'Downloaded',
                        client: r.clientName || '', concept: M.idOf(r.conceptId), conceptTitle: (r.conceptId && r.conceptId.title) || 'Open Concept'
                    }));
                    Object.assign(log, { items, page, pages: data.pages || 1, total: M.num(data.total) });
                } catch (e) {
                    if (seq !== log.seq) return;
                    Object.assign(log, { items: [], pages: 1, total: null, missing: e.status === 404, error: e.status === 404 ? '' : e.message });
                } finally {
                    if (seq === log.seq) log.loading = false;
                }
            }
        };
    }

    M.library = library;
})();
