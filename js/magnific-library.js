/**
 * Stock library and Earlier Magnific history for Magnific Studio.
 *
 * Adds HubMagnific.library(): Alpine state and methods merged into the page
 * component with Object.assign, so it has no getters. Load after js/magnific.js.
 *
 * Earlier history is read-only. Nothing here deletes, hides or archives a
 * creation or a logged download, and no such call may be added.
 */
(function () {
    'use strict';

    var M = window.HubMagnific;
    var BACKEND_VERSION = '1.18.0';
    var STOCK_PAGE_SIZE = 24;
    var HISTORY_PAGE_SIZE = 24;

    // Every server route these two sections use, relative to /api/magnific.
    var ROUTES = {
        stockSearch: function () { return '/stock/search'; },
        stockDownload: function (item) { return stockItemPath(item) + '/download'; },
        stockToContentBank: function (item) { return stockItemPath(item) + '/save-to-content-bank'; },
        stockAsReference: function (item) { return stockItemPath(item) + '/use-as-reference'; },
        history: function () { return '/history'; },
        historyDownload: function (item) { return '/history/' + encodeURIComponent(item.id) + '/download'; }
    };

    function stockItemPath(item) {
        return '/stock/' + encodeURIComponent(item.type) + '/' + encodeURIComponent(item.id);
    }

    function filter(key, any, options) {
        return { key: key, any: any, options: options.map(function (o) { return { value: o[0], label: o[1] }; }) };
    }

    var ORIENTATION = filter('orientation', 'Any orientation', [['landscape', 'Landscape'], ['portrait', 'Portrait'], ['square', 'Square'], ['panoramic', 'Panoramic']]);
    var AI = filter('ai', 'AI: any', [['only', 'AI-generated only'], ['excluded', 'No AI-generated']]);
    var LICENCE = filter('license', 'Any licence', [['free', 'Free only'], ['premium', 'Premium only']]);
    var PEOPLE = filter('people', 'People: any', [['include', 'With people'], ['exclude', 'Without people']]);
    var COLOUR = filter('color', 'Any colour', ['black', 'blue', 'cyan', 'gray', 'green', 'orange', 'pink', 'purple', 'red', 'white', 'yellow'].map(function (c) {
        return [c, c === 'gray' ? 'Grey' : M.humanise(c)];
    }));
    var ORDER = filter('order', 'Most relevant', [['recent', 'Newest first']]);
    var ICON_SHAPE = filter('shape', 'Any icon style', [['outline', 'Outline'], ['fill', 'Filled'], ['lineal-color', 'Outline with colour'], ['hand-drawn', 'Hand-drawn']]);
    var FOOTAGE = filter('category', 'Any footage', [['footage', 'Footage'], ['motion_graphics', 'Motion graphics']]);

    // Used unless the server sends its own filters for a type.
    var STOCK_TYPES = [
        { id: 'photo', label: 'Photos', one: 'Photo', media: 'image', filters: [ORIENTATION, AI, LICENCE, PEOPLE, COLOUR, ORDER] },
        { id: 'vector', label: 'Vectors', one: 'Vector', media: 'image', filters: [ORIENTATION, AI, LICENCE, COLOUR, ORDER] },
        { id: 'psd', label: 'PSDs', one: 'PSD', media: 'image', filters: [ORIENTATION, AI, LICENCE, COLOUR, ORDER] },
        { id: 'template', label: 'Templates', one: 'Template', media: 'image', filters: [ORIENTATION, AI, LICENCE, COLOUR, ORDER] },
        { id: 'icon', label: 'Icons', one: 'Icon', media: 'image', filters: [ICON_SHAPE, LICENCE, ORDER] },
        { id: 'video', label: 'Videos', one: 'Video', media: 'video', filters: [ORIENTATION, AI, LICENCE, FOOTAGE, ORDER] },
        { id: 'music', label: 'Music', one: 'Music', media: 'audio', filters: [ORDER] },
        { id: 'sound_effect', label: 'Sound effects', one: 'Sound effect', media: 'audio', filters: [ORDER] }
    ];

    var HISTORY_KINDS = [{ id: 'image', label: 'Images' }, { id: 'video', label: 'Videos' }, { id: 'audio', label: 'Audio' }];

    function stockType(id) {
        return STOCK_TYPES.filter(function (t) { return t.id === id; })[0] || null;
    }

    /* ---------- reading replies ---------- */

    function webUrl(v) {
        return typeof v === 'string' && /^https?:\/\//i.test(v) ? v : '';
    }

    function firstUrl(v) {
        var first = Array.isArray(v) ? v[0] : v;
        return webUrl(first && typeof first === 'object' ? first.url : first);
    }

    function nameOf(v) {
        return v && typeof v === 'object' ? String(v.name || '') : String(v || '');
    }

    /** One page of a list, and what to send for the page after it (null on the last). */
    function normalisePage(data, page, normalise) {
        var root = data && data.data && !Array.isArray(data.data) ? data.data : (data || {});
        var list = M.pick(root, ['items', 'results', 'data', 'creations', 'history']);
        var paging = root.pagination || (root.meta && root.meta.pagination) || root;
        var cursor = M.pick(paging, ['nextCursor', 'next_cursor']);
        var pages = M.num(M.pick(paging, ['pages', 'totalPages', 'total_pages']));
        var more = M.pick(paging, ['hasMore', 'has_more']);
        var next = null;
        if (cursor && more !== false) next = { cursor: cursor };
        else if (pages !== null ? page < pages : more === true) next = { page: page + 1 };
        return {
            items: (Array.isArray(list) ? list : []).map(normalise).filter(function (i) { return i.id; }),
            total: M.num(M.pick(paging, ['total', 'totalItems', 'total_items'])),
            next: next
        };
    }

    function normaliseStockItem(raw, type) {
        var own = String(M.pick(raw, ['type', 'contentType']) || '');
        var kind = stockType(own) ? own : type;
        var id = M.idOf(raw);
        var licence = String(M.pick(raw, ['license', 'licence']) || '').toLowerCase();
        var premium = M.pick(raw, ['premium', 'isPremium', 'is_premium']);
        var ai = M.pick(raw, ['aiGenerated', 'isAiGenerated', 'is_ai_generated']);
        var formats = M.pick(raw, ['formats', 'availableFormats']);
        var thumbnail = webUrl(M.pick(raw, ['thumbnailUrl', 'thumbnail_url', 'coverUrl', 'cover_url'])) || firstUrl(raw.thumbnails);
        return {
            key: kind + ':' + id,
            id: id,
            type: kind,
            media: (stockType(kind) || STOCK_TYPES[0]).media,
            title: String(M.pick(raw, ['title', 'name']) || 'Untitled'),
            thumbnail: thumbnail,
            preview: webUrl(M.pick(raw, ['previewUrl', 'preview_url'])) || firstUrl(raw.previews) || thumbnail,
            page: webUrl(M.pick(raw, ['pageUrl', 'page_url', 'url'])),
            author: nameOf(M.pick(raw, ['author', 'artist'])),
            duration: String(M.pick(raw, ['duration', 'time']) || ''),
            premium: premium === undefined ? (licence ? licence === 'premium' : null) : !!premium,
            ai: ai === true,
            formats: Array.isArray(formats) ? formats.map(String) : [],
            format: '',
            broken: false, busy: '', logged: false, file: null, bankedFor: '', bankedConcept: ''
        };
    }

    function normaliseHistoryItem(raw) {
        var id = String(M.pick(raw, ['creationId', 'creation_id']) || M.idOf(raw));
        var kind = String(M.pick(raw, ['type', 'kind', 'mediaType']) || '').toLowerCase();
        var tool = String(M.pick(raw, ['tool', 'toolId']) || '');
        var thumbnail = webUrl(M.pick(raw, ['thumbnailUrl', 'thumbnail_url']));
        var preview = webUrl(M.pick(raw, ['previewUrl', 'preview_url'])) || (kind === 'image' ? thumbnail : '');
        return {
            key: 'history:' + id,
            id: id,
            media: ['image', 'video', 'audio'].indexOf(kind) !== -1 ? kind : (preview ? M.outputKind(preview) : 'other'),
            title: String(raw.title || ''),
            prompt: String(M.pick(raw, ['prompt', 'promptText']) || ''),
            tool: String(M.pick(raw, ['toolLabel', 'toolName']) || M.humanise(tool)),
            model: String(M.pick(raw, ['modelLabel', 'modelName']) || M.humanise(raw.model)),
            thumbnail: thumbnail,
            preview: preview,
            createdAt: M.pick(raw, ['createdAt', 'created_at']) || '',
            broken: false, busy: '', file: null
        };
    }

    function normaliseTools(data) {
        var root = data && data.data && !Array.isArray(data.data) ? data.data : (data || {});
        var list = root.tools || (root.filters && root.filters.tools);
        if (!Array.isArray(list)) return null;
        return list.map(function (t) {
            var id = String(typeof t === 'object' && t ? M.pick(t, ['id', 'value', 'tool', '_id']) || '' : t || '');
            return { id: id, label: (t && t.label) || M.humanise(id) };
        }).filter(function (t) { return t.id; });
    }

    /** Today's stock downloads: { limit, remaining, resetsAt }, or null when the server sends no limit. */
    function normaliseLimit(data) {
        var root = data && data.data && !Array.isArray(data.data) ? Object.assign({}, data.data, data) : (data || {});
        var raw = M.pick(root, ['downloads', 'downloadLimit', 'quota']);
        if (!raw || typeof raw !== 'object') return null;
        var limit = M.num(M.pick(raw, ['limit', 'dailyLimit']));
        var used = M.num(M.pick(raw, ['used', 'usedToday']));
        var remaining = M.num(raw.remaining);
        if (remaining === null && limit !== null && used !== null) remaining = limit - used;
        if (remaining === null) return null;
        return { limit: limit, remaining: Math.max(0, remaining), resetsAt: M.pick(raw, ['resetsAt', 'resetAt']) || '' };
    }

    function fileOf(data) {
        var root = data && data.data && !Array.isArray(data.data) ? data.data : (data || {});
        var url = webUrl(M.pick(root, ['url', 'downloadUrl']));
        if (!url) throw new Error('The server did not send a file back. Try again in a moment.');
        return { url: M.downloadUrl(url), source: url, name: String(M.pick(root, ['filename', 'fileName']) || '') };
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
            stock: { type: 'photo', query: '', filters: {}, searched: '', items: [], next: null, page: 1, loading: false, error: '', missing: false, seq: 0 },
            stockClient: '', stockLimit: null,
            history: { search: '', from: '', to: '', kind: '', tool: '', tools: [], items: [], next: null, page: 1, total: null, loaded: false, loading: false, error: '', missing: false, seq: 0 },
            viewer: null, viewerReturn: null,

            /* ---- shared ---- */
            openStock() { this.tab = 'stock'; },
            openHistory() {
                this.tab = 'history';
                if (!this.history.loaded && !this.history.loading) this.loadHistory();
            },
            missingText(what) { return what + ' is not on the server yet. It needs Hub backend ' + BACKEND_VERSION + ' or later.'; },
            async loadPage(section, more, query, normalise) {
                const seq = ++section.seq;
                const page = more ? section.page + 1 : 1;
                section.loading = true;
                section.error = '';
                section.missing = false;
                if (!more) Object.assign(section, { items: [], next: null });
                const q = new URLSearchParams(Object.assign({}, query.params, more ? section.next : (section === this.history ? { page: 1 } : {})));
                try {
                    const data = await M.api(query.path + '?' + q.toString());
                    if (seq !== section.seq) return null;
                    const result = normalisePage(data, page, normalise);
                    const known = more ? section.items : [];
                    Object.assign(section, {
                        items: known.concat(result.items.filter((n) => !known.some((i) => i.key === n.key))),
                        next: result.next, page
                    });
                    if (result.total !== null || !more) section.total = result.total;
                    return data;
                } catch (e) {
                    if (seq === section.seq) {
                        if (e.status === 404) section.missing = true;
                        else section.error = e.message;
                    }
                    return null;
                } finally {
                    if (seq === section.seq) section.loading = false;
                }
            },
            openViewer(source, item) {
                this.viewerReturn = document.activeElement;
                this.viewer = { source, item, error: '' };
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
                    const limit = normaliseLimit(e.data);
                    if (limit) this.stockLimit = limit;
                    this.libraryError(item, limit && !limit.remaining ? this.limitReachedText() : e.message);
                } finally {
                    item.busy = '';
                }
            },

            /* ---- stock ---- */
            stockConfig() { return (this.mgConfig && this.mgConfig.stock) || {}; },
            stockTypes() {
                const offered = this.stockConfig().types;
                return Array.isArray(offered) && offered.length ? STOCK_TYPES.filter((t) => offered.includes(t.id)) : STOCK_TYPES;
            },
            stockTypeLabel(id) { const t = stockType(id); return t ? t.one : ''; },
            stockFilters() {
                const sent = (this.stockConfig().filters || {})[this.stock.type];
                if (!Array.isArray(sent)) return stockType(this.stock.type).filters;
                return sent.filter((f) => f && f.key && Array.isArray(f.options)).map((f) => ({ key: f.key, any: f.any || f.label || M.humanise(f.key), options: f.options }));
            },
            selectStockType(id) {
                if (this.stock.type === id) return;
                this.stock.type = id;
                const kept = {};
                this.stockFilters().forEach((f) => {
                    const value = this.stock.filters[f.key];
                    if (f.options.some((o) => o.value === value)) kept[f.key] = value;
                });
                this.stock.filters = kept;
                this.refreshStock();
            },
            setStockFilter(key, value) {
                this.stock.filters = Object.assign({}, this.stock.filters, { [key]: value });
                this.refreshStock();
            },
            refreshStock() {
                if (this.stock.searched && this.stock.query.trim()) return this.searchStock();
                Object.assign(this.stock, { seq: this.stock.seq + 1, items: [], next: null, searched: '', loading: false, error: '' });
            },
            async searchStock(more = false) {
                const s = this.stock;
                if (!more) s.searched = s.query.trim();
                if (!s.searched || (more && (s.loading || !s.next))) return;
                const type = s.type;
                const params = { type, query: s.searched, limit: STOCK_PAGE_SIZE };
                Object.keys(s.filters).forEach((k) => { if (s.filters[k]) params[k] = s.filters[k]; });
                const data = await this.loadPage(s, more, { path: ROUTES.stockSearch(), params }, (raw) => normaliseStockItem(raw, type));
                const limit = normaliseLimit(data);
                if (limit) this.stockLimit = limit;
            },
            stockLimitReached() {
                const l = this.stockLimit;
                if (!l || l.remaining > 0) return false;
                return !(l.resetsAt && new Date(l.resetsAt) <= new Date());
            },
            limitText() {
                const l = this.stockLimit;
                if (!l) return '';
                return M.formatCredits(l.remaining) + (l.limit !== null ? ' of ' + M.formatCredits(l.limit) : '') + ' stock downloads left today';
            },
            limitReachedText() {
                const l = this.stockLimit;
                return "Today's stock download limit has been reached. " + (l && l.resetsAt ? 'Downloads open again on ' + M.formatDateTime(l.resetsAt) + '.' : 'Try again tomorrow.') + ' You can still search and preview.';
            },
            stockClientName() {
                const match = this.clientOptions().find((c) => c.id === this.stockClient);
                return match ? match.name : '';
            },
            logText() { return 'Every download is logged under your name' + (this.stockClientName() ? ' for ' + this.stockClientName() : '') + '.'; },
            stockBody(item) {
                const body = {};
                if (item.format) body.format = item.format;
                if (this.stockClient) body.clientId = this.stockClient;
                return body;
            },
            stockLogged(item, data) {
                item.logged = true;
                const limit = normaliseLimit(data);
                if (limit) this.stockLimit = limit;
            },
            downloadStock(item) {
                if (this.stockLimitReached()) return;
                return this.libraryAction(item, 'download', async () => {
                    const data = await M.api(ROUTES.stockDownload(item), { method: 'POST', body: this.stockBody(item) });
                    this.stockLogged(item, data);
                    item.file = fileOf(data);
                    openFile(item.file);
                    this.showToast('Download logged' + (this.stockClientName() ? ' for ' + this.stockClientName() : ' under your name') + '.');
                });
            },
            stockSupports(key, fallback, item) {
                const value = this.stockConfig()[key];
                return (Array.isArray(value) ? value : (value === true ? fallback : [])).includes(item.type);
            },
            canBankStock(item) { return this.stockSupports('contentBank', ['photo', 'video'], item); },
            canReferenceStock(item) { return this.stockSupports('reference', ['photo'], item); },
            bankClientChosen() { return !!this.stockClient && this.stockClient !== M.INTERNAL_CLIENT.id; },
            stockToContentBank(item) {
                if (!this.bankClientChosen() || this.stockLimitReached() || item.bankedFor === this.stockClient) return;
                const clientId = this.stockClient;
                return this.libraryAction(item, 'bank', async () => {
                    const data = await M.api(ROUTES.stockToContentBank(item), { method: 'POST', body: this.stockBody(item) });
                    this.stockLogged(item, data);
                    item.bankedFor = clientId;
                    item.bankedConcept = M.idOf(data.concept || (data.data && data.data.concept));
                    this.showToast(data.message || 'Saved to the Content Bank.');
                });
            },
            stockAsReference(item) {
                if (this.stockLimitReached()) return;
                // Checked first, so a download is not used up on an image there is no room for.
                if (this.category !== 'image_generate') this.selectCategory('image_generate');
                if (!this.canUseReferences()) { this.libraryError(item, 'The chosen model does not take reference images. Choose another model on the Create tab first.'); return; }
                if (this.refs.length >= this.maxReferences()) { this.libraryError(item, 'You already have ' + this.maxReferences() + ' reference images. Remove one on the Create tab first.'); return; }
                return this.libraryAction(item, 'reference', async () => {
                    const data = await M.api(ROUTES.stockAsReference(item), { method: 'POST', body: this.stockBody(item) });
                    this.stockLogged(item, data);
                    const url = fileOf(data).source;
                    this.closeViewer();
                    this.tab = 'create';
                    this.useAsReference({ clientId: this.stockClient }, { url, name: item.title });
                });
            },

            /* ---- earlier history ---- */
            historyKinds() { return HISTORY_KINDS; },
            historyFiltered() { const h = this.history; return !!(h.search.trim() || h.from || h.to || h.kind || h.tool); },
            clearHistoryFilters() {
                Object.assign(this.history, { search: '', from: '', to: '', kind: '', tool: '' });
                this.loadHistory();
            },
            async loadHistory(more = false) {
                const h = this.history;
                if (more && (h.loading || !h.next)) return;
                if (!more && h.from && h.to && h.from > h.to) {
                    Object.assign(h, { seq: h.seq + 1, items: [], next: null, total: null, loading: false, missing: false, error: 'The From date must be on or before the To date.' });
                    return;
                }
                const params = { limit: HISTORY_PAGE_SIZE };
                const values = { search: h.search.trim(), from: h.from, to: h.to, type: h.kind, tool: h.tool };
                Object.keys(values).forEach((k) => { if (values[k]) params[k] = values[k]; });
                const data = await this.loadPage(h, more, { path: ROUTES.history(), params }, normaliseHistoryItem);
                if (!data) return;
                h.loaded = true;
                h.tools = normaliseTools(data) || h.tools;
            },
            downloadHistory(item) {
                return this.libraryAction(item, 'download', async () => {
                    item.file = fileOf(await M.api(ROUTES.historyDownload(item)));
                    openFile(item.file);
                    this.showToast('Your download has started.');
                });
            }
        };
    }

    M.library = library;
})();
