/**
 * Shared Magnific helpers for Magnific Studio and the Concept drawer.
 *
 * Exposes window.HubMagnific. `composer()` returns the Alpine state and methods
 * behind the tool / model / settings / cost-estimate controls
 * (inc/magnific-controls.php). It deliberately has no getters, because it is
 * merged into page components with Object.assign.
 *
 * The /magnific/config and generation payloads are read tolerantly (several
 * common key spellings) so that naming differences on the server do not blank
 * the UI.
 */
(function () {
    'use strict';

    var INTERNAL_CLIENT = { id: 'internal', name: 'Internal / Esirom' };

    var CATEGORIES = [
        { id: 'image_generate', label: 'Image Generation', short: 'Images', blurb: 'New artwork from a prompt: Mystic, Magnific One, Flux, Nano Banana, Seedream, Ideogram, Recraft and more.' },
        { id: 'image_edit', label: 'Image Editing & Upscaling', short: 'Edit & upscale', blurb: 'Upscale, relight, restyle, retouch, expand, swap backgrounds or change the camera angle of an image you upload.' },
        { id: 'video', label: 'Video', short: 'Video', blurb: 'Text-to-video and image-to-video, plus video upscaling, lip-sync and effects.' },
        { id: 'audio', label: 'Audio', short: 'Audio', blurb: 'Voiceovers, music and sound effects.' }
    ];

    var ACCEPT = {
        image: 'image/*',
        video: 'video/*',
        audio: 'audio/*',
        visual: 'image/*,video/*'
    };

    function pick(obj, keys) {
        if (!obj) return undefined;
        for (var i = 0; i < keys.length; i++) {
            var v = obj[keys[i]];
            if (v !== undefined && v !== null && v !== '') return v;
        }
        return undefined;
    }

    function num(v) {
        if (v === null || v === undefined || v === '' || typeof v === 'boolean' || typeof v === 'object') return null;
        var n = Number(v);
        return isFinite(n) ? n : null;
    }

    function idOf(v) {
        if (!v) return '';
        if (typeof v === 'string' || typeof v === 'number') return String(v);
        return String(v._id || v.id || '');
    }

    function humanise(s) {
        return String(s || '')
            .replace(/[_-]+/g, ' ')
            .replace(/\b\w/g, function (c) { return c.toUpperCase(); });
    }

    function personName(u) {
        if (!u || typeof u !== 'object') return '';
        var full = [u.firstName, u.lastName].filter(Boolean).join(' ');
        return full || u.name || u.email || '';
    }

    function toList(value) {
        if (Array.isArray(value)) return value;
        if (value && typeof value === 'object') {
            return Object.keys(value).map(function (k) {
                var item = value[k];
                if (Array.isArray(item)) return { id: k, models: item };
                if (item && typeof item === 'object') return Object.assign({ id: k }, item);
                return { id: k, label: typeof item === 'string' ? item : undefined };
            });
        }
        return [];
    }

    /* ---------- config ---------- */

    function normaliseModel(m, prices, toolId) {
        var raw = typeof m === 'object' && m ? m : { id: m };
        var id = String(pick(raw, ['model', 'id', 'value', 'key', 'slug']) || '');
        var price = num(pick(raw, ['credits', 'creditPrice', 'price', 'cost', 'estimatedCredits']));
        if (price === null && prices) {
            price = num(prices[toolId + ':' + id]);
            if (price === null && prices[toolId] && typeof prices[toolId] === 'object') price = num(prices[toolId][id]);
            if (price === null) price = num(prices[id]);
        }
        return {
            id: id,
            label: String(pick(raw, ['label', 'name', 'title']) || humanise(id)),
            credits: price,
            raw: raw
        };
    }

    function normaliseTools(source, prices) {
        var list = toList(source && !Array.isArray(source) && (source.tools || source.items) ? (source.tools || source.items) : source);
        var tools = [];
        var byId = {};
        list.forEach(function (item) {
            var raw = typeof item === 'object' && item ? item : { id: item };
            var flat = raw.model !== undefined && !raw.models;
            var id = String(pick(raw, flat ? ['tool', 'model', 'id'] : ['tool', 'id', 'key', 'value', 'slug']) || '');
            if (!id) return;
            var tool = byId[id];
            if (!tool) {
                tool = byId[id] = {
                    id: id,
                    label: String((flat ? pick(raw, ['toolLabel', 'toolName']) : pick(raw, ['label', 'name', 'title'])) || humanise(id)),
                    description: flat ? '' : String(raw.description || ''),
                    models: [],
                    raw: flat ? {} : raw
                };
                tools.push(tool);
            }
            if (flat) tool.models.push(normaliseModel(raw, prices, id));
            else toList(raw.models).forEach(function (m) { tool.models.push(normaliseModel(m, prices, id)); });
        });
        return tools;
    }

    function normaliseClients(list) {
        var clients = (Array.isArray(list) ? list : []).map(function (c) {
            return { id: idOf(c), name: String(pick(c, ['brandName', 'name', 'label']) || 'Unnamed client') };
        }).filter(function (c) { return c.id && c.id !== INTERNAL_CLIENT.id; });
        clients.sort(function (a, b) { return a.name.localeCompare(b.name); });
        clients.push(INTERNAL_CLIENT);
        return clients;
    }

    function normaliseConfig(data) {
        var root = (data && (data.config || data.data)) || data || {};
        var groups = root.tools || root.categories || root.groups || root.models || root;
        var prices = root.creditPrices || root.prices || null;
        var tools = {};
        CATEGORIES.forEach(function (cat) {
            var source;
            if (Array.isArray(groups)) {
                var group = groups.filter(function (g) { return g && (g.category === cat.id || g.id === cat.id || g.key === cat.id); });
                source = group.length === 1 && (group[0].tools || group[0].items || group[0].models)
                    ? (group[0].tools || group[0].items || group[0].models)
                    : group.filter(function (g) { return g.category === cat.id; });
            } else {
                source = groups[cat.id];
            }
            tools[cat.id] = normaliseTools(source, prices);
        });

        var credits = pick(root, ['credits', 'account', 'accountCredits']);
        var remaining = num(root.accountCreditsRemaining);
        if (remaining === null) {
            remaining = typeof credits === 'object'
                ? num(pick(credits, ['remaining', 'creditsRemaining', 'accountCreditsRemaining', 'balance', 'available']))
                : num(credits);
        }

        var usage = root.usage || root.userUsage || root.me || root;
        var used = num(pick(usage, ['userMonthCreditsUsed', 'monthCreditsUsed', 'creditsUsed', 'used']));
        var cap = num(pick(usage, ['userMonthlyCap', 'monthlyCreditCap', 'monthlyCap', 'cap']));

        return {
            tools: tools,
            clients: normaliseClients(root.clients),
            accountRemaining: remaining,
            userUsed: used,
            userCap: cap,
            userEnabled: usage.enabled !== false
        };
    }

    /* ---------- generations ---------- */

    function outputKind(url, type, category) {
        var ext = String(url || '').split('?')[0].split('.').pop().toLowerCase();
        if (['mp3', 'wav', 'm4a', 'ogg', 'aac', 'flac'].indexOf(ext) !== -1) return 'audio';
        if (['mp4', 'webm', 'mov', 'm4v'].indexOf(ext) !== -1) return category === 'audio' ? 'audio' : 'video';
        if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg'].indexOf(ext) !== -1) return 'image';
        var t = String(type || '').toLowerCase();
        if (category === 'audio' || t.indexOf('audio') === 0) return 'audio';
        if (t.indexOf('video') === 0 || category === 'video') return 'video';
        return 'image';
    }

    function normaliseOutputs(g) {
        var source = pick(g, ['outputs', 'output', 'results', 'outputUrls', 'outputUrl', 'resultUrl']);
        if (!source) return [];
        return (Array.isArray(source) ? source : [source]).map(function (o) {
            var raw = typeof o === 'string' ? { url: o } : (o || {});
            var url = pick(raw, ['secure_url', 'secureUrl', 'url']);
            if (!url) return null;
            return {
                url: url,
                poster: pick(raw, ['posterUrl', 'thumbnailUrl', 'poster']) || '',
                kind: outputKind(url, pick(raw, ['resourceType', 'resource_type', 'type', 'mimetype']), g.category)
            };
        }).filter(Boolean);
    }

    function stateOf(status, outputs) {
        var s = String(status || '').toLowerCase();
        if (['completed', 'complete', 'succeeded', 'success', 'done', 'ready'].indexOf(s) !== -1) return 'done';
        if (['failed', 'failure', 'error', 'cancelled', 'canceled', 'rejected', 'timeout'].indexOf(s) !== -1) return 'failed';
        if (!s && outputs.length) return 'done';
        return 'pending';
    }

    function normaliseGeneration(data) {
        var g = (data && (data.generation || data.data || data.item)) || data || {};
        var outputs = normaliseOutputs(g);
        var client = g.client || g.clientId || null;
        var user = g.user || g.userId || g.createdBy || null;
        var concept = g.concept || g.conceptId || null;
        var internal = g.isInternal === true || idOf(client) === INTERNAL_CLIENT.id || client === INTERNAL_CLIENT.name;
        var error = g.error && typeof g.error === 'object' ? g.error.message : pick(g, ['errorMessage', 'error', 'failureReason']);
        return {
            id: idOf(g) || String(g.generationId || ''),
            status: String(g.status || ''),
            state: stateOf(g.status, outputs),
            category: g.category || '',
            tool: g.tool || '',
            model: g.model || '',
            prompt: g.prompt || '',
            params: g.params || {},
            inputMediaUrl: g.inputMediaUrl || g.inputUrl || '',
            outputs: outputs,
            clientId: internal ? INTERNAL_CLIENT.id : idOf(client),
            clientName: internal ? INTERNAL_CLIENT.name : (pick(client, ['brandName', 'name']) && typeof client === 'object' ? (client.brandName || client.name) : (g.clientName || '')),
            userId: idOf(user),
            userName: personName(user) || g.userName || '',
            conceptId: idOf(concept),
            conceptTitle: (concept && typeof concept === 'object' && concept.title) || g.conceptTitle || '',
            credits: num(pick(g, ['creditsUsed', 'actualCredits', 'credits', 'creditCost', 'estimatedCredits'])),
            createdAt: g.createdAt || g.created_at || '',
            error: typeof error === 'string' ? error : ''
        };
    }

    function normaliseList(data, limit) {
        var root = data && data.data && !Array.isArray(data.data) ? data.data : (data || {});
        var items = root.generations || root.items || root.results || (Array.isArray(root.data) ? root.data : (Array.isArray(root) ? root : []));
        var paging = root.pagination || root;
        var total = num(pick(paging, ['total', 'totalCount']));
        var pages = num(pick(paging, ['totalPages', 'pages']));
        if (pages === null && total !== null && limit) pages = Math.ceil(total / limit);
        if (pages === null) pages = items.length >= limit ? (num(paging.page) || 1) + 1 : (num(paging.page) || 1);
        return { items: items.map(normaliseGeneration), total: total, pages: Math.max(1, pages) };
    }

    /* ---------- tool settings ---------- */

    function options(values, labeller) {
        return values.map(function (v) { return { value: v, label: labeller ? labeller(v) : String(v) }; });
    }

    var ASPECTS = ['1:1', '4:5', '9:16', '16:9', '3:2', '2:3'];

    function haystack(tool, model) {
        return [tool && tool.id, tool && tool.label, model && model.id].join(' ').toLowerCase();
    }

    function normaliseField(f, key) {
        var k = f.key || f.name || f.id || key;
        var opts = f.options || f.values || f.enum;
        var type = f.type || (opts ? 'select' : 'text');
        if (type === 'enum') type = 'select';
        if (type === 'boolean') type = 'toggle';
        if (type === 'integer') type = 'number';
        return {
            key: k,
            label: f.label || humanise(k),
            type: type,
            accept: ACCEPT[f.accept || f.mediaType] || f.accept || ACCEPT.image,
            options: opts ? opts.map(function (o) {
                return typeof o === 'object' ? { value: o.value !== undefined ? o.value : o.id, label: o.label || o.name || String(o.value) } : { value: o, label: String(o) };
            }) : [],
            def: f.default !== undefined ? f.default : '',
            min: num(f.min),
            max: num(f.max),
            step: num(f.step)
        };
    }

    /** Settings for a tool: what the server declares, otherwise sensible defaults by tool type. */
    function paramFields(category, tool, model) {
        if (!tool) return [];
        var declared = (model && model.raw && (model.raw.fields || model.raw.params)) || (tool.raw && (tool.raw.fields || tool.raw.params));
        if (declared && typeof declared === 'object') {
            if (Array.isArray(declared)) {
                return declared.map(function (f) { return typeof f === 'string' ? normaliseField({}, f) : normaliseField(f); });
            }
            return Object.keys(declared).map(function (k) { return normaliseField(declared[k] || {}, k); });
        }

        var h = haystack(tool, model);
        var aspect = { key: 'aspectRatio', label: 'Aspect ratio', type: 'select', options: options(ASPECTS), def: '1:1' };
        var scale = { key: 'scaleFactor', label: 'Upscale by', type: 'select', options: options([2, 4, 8], function (v) { return v + '×'; }), def: 2 };

        if (category === 'image_generate') {
            return [aspect, { key: 'resolution', label: 'Resolution', type: 'select', options: [{ value: '', label: 'Default' }].concat(options(['1k', '2k', '4k'], function (v) { return v.toUpperCase(); })), def: '' }];
        }
        if (category === 'image_edit') {
            if (/upscal/.test(h)) return /creative/.test(h) ? [scale, { key: 'creativity', label: 'Creativity', type: 'range', min: -10, max: 10, step: 1, def: 0 }] : [scale];
            if (/expand|outpaint/.test(h)) return [Object.assign({}, aspect, { label: 'Expand to' })];
            if (/camera/.test(h)) {
                return [
                    { key: 'horizontalAngle', label: 'Horizontal angle', type: 'range', min: -180, max: 180, step: 5, def: 0 },
                    { key: 'verticalAngle', label: 'Vertical angle', type: 'range', min: -90, max: 90, step: 5, def: 0 }
                ];
            }
            if (/restyle|style/.test(h)) return [{ key: 'styleReferenceUrl', label: 'Style reference image (optional)', type: 'media', accept: ACCEPT.image, def: '' }];
            if (/variation/.test(h)) return [aspect];
            return [];
        }
        if (category === 'video') {
            if (/upscal/.test(h)) return [scale];
            if (/lip/.test(h)) return [{ key: 'audioUrl', label: 'Audio track', type: 'media', accept: ACCEPT.audio, def: '' }];
            return [
                Object.assign({}, aspect, { options: options(['16:9', '9:16', '1:1']), def: '16:9' }),
                { key: 'duration', label: 'Length', type: 'select', options: options([5, 10], function (v) { return v + ' seconds'; }), def: 5 }
            ];
        }
        if (/music/.test(h)) return [{ key: 'duration', label: 'Length (seconds)', type: 'number', min: 5, max: 300, step: 5, def: 30 }];
        if (/sound|sfx|effect/.test(h)) return [{ key: 'duration', label: 'Length (seconds)', type: 'number', min: 1, max: 30, step: 1, def: 5 }];
        return [{ key: 'voice', label: 'Voice (optional)', type: 'text', def: '' }];
    }

    /** What source file the selected tool takes, if any. */
    function inputSpec(category, tool, model) {
        var h = haystack(tool, model);
        var raw = Object.assign({}, tool && tool.raw, model && model.raw);
        var declared = String(raw.inputType || raw.input || '').toLowerCase();
        var make = function (kind, required, label) {
            return { show: true, required: required, accept: ACCEPT[kind], label: label };
        };
        var none = { show: false, required: false, accept: '', label: '' };

        if (declared === 'none') return none;
        if (ACCEPT[declared]) return make(declared, raw.requiresInput !== false, raw.inputLabel || 'Source ' + (declared === 'visual' ? 'image or clip' : declared));

        var spec;
        if (category === 'audio') spec = none;
        else if (category === 'image_edit') spec = make('image', true, 'Source image');
        else if (category === 'video') {
            if (/text.?to.?video|t2v/.test(h)) spec = none;
            else if (/lip/.test(h)) spec = make('visual', true, 'Source video or portrait');
            else if (/upscal/.test(h)) spec = make('video', true, 'Source video');
            else if (/effect/.test(h)) spec = make('visual', true, 'Source image or clip');
            else if (/image.?to.?video|i2v/.test(h)) spec = make('image', true, 'Start frame');
            else spec = make('image', false, 'Start frame (optional)');
        } else spec = make('image', false, 'Reference image (optional)');

        if (spec.show && typeof raw.requiresInput === 'boolean') spec.required = raw.requiresInput;
        return spec;
    }

    function promptRequired(category, tool, model) {
        var declared = Object.assign({}, tool && tool.raw, model && model.raw).promptRequired;
        if (typeof declared === 'boolean') return declared;
        var h = haystack(tool, model);
        if (category === 'image_generate' || category === 'audio') return true;
        if (category === 'video') return !/upscal|lip|effect/.test(h);
        return /replace|restyle|style/.test(h);
    }

    /* ---------- formatting ---------- */

    function formatCredits(v) {
        var n = num(v);
        return n === null ? '—' : n.toLocaleString('en-GB', { maximumFractionDigits: 2 });
    }

    function formatDateTime(v) {
        if (!v) return '—';
        var d = new Date(v);
        if (isNaN(d.getTime())) return '—';
        return d.toLocaleString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
    }

    function downloadUrl(url) {
        var u = String(url || '');
        if (/^https?:\/\/res\.cloudinary\.com\/[^?]+\/(image|video|raw)\/upload\//.test(u)) {
            return u.replace('/upload/', '/upload/fl_attachment/');
        }
        return u;
    }

    /* ---------- network ---------- */

    function apiBase() {
        return String(window.ESIROM_API_URL || '').replace(/\/$/, '');
    }

    async function request(path, opts) {
        opts = opts || {};
        var headers = Object.assign({ 'Authorization': 'Bearer ' + localStorage.getItem('token') }, opts.headers || {});
        var body = opts.body;
        if (body !== undefined && !(body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(body);
        }
        var res;
        try {
            res = await fetch(apiBase() + path, { method: opts.method || 'GET', headers: headers, body: body });
        } catch (e) {
            throw new Error('Could not reach the server. Check your connection and try again.');
        }
        var data = await res.json().catch(function () { return null; });
        if (!res.ok || (data && data.success === false)) {
            var message = data && (data.message || (typeof data.error === 'string' ? data.error : ''));
            if (!message) message = res.status === 404 ? 'Magnific is not available on the server yet.' : 'Something went wrong (error ' + res.status + ').';
            var err = new Error(message);
            err.status = res.status;
            throw err;
        }
        return data || {};
    }

    function api(path, opts) {
        return request('/magnific' + path, opts);
    }

    async function upload(file) {
        var form = new FormData();
        form.append('file', file);
        var data = await api('/upload-input', { method: 'POST', body: form });
        var url = data.url || (data.data && data.data.url);
        if (!url) throw new Error('The upload finished but no file address came back.');
        return url;
    }

    /**
     * Poll pending generations until each one finishes. `onUpdate` receives the
     * normalised generation; `stalled` is set when polling gives up.
     */
    function createPoller(onUpdate) {
        var watching = {};
        var timer = null;
        var busy = false;
        var INTERVAL = 4000;
        var MAX_ERRORS = 8;
        var MAX_AGE = 45 * 60 * 1000;

        function schedule() {
            if (!timer && !busy && Object.keys(watching).length) timer = setTimeout(tick, INTERVAL);
        }

        async function tick() {
            timer = null;
            if (document.hidden) { schedule(); return; }
            busy = true;
            await Promise.all(Object.keys(watching).map(async function (id) {
                var entry = watching[id];
                if (!entry) return;
                try {
                    var gen = normaliseGeneration(await api('/generations/' + encodeURIComponent(id)));
                    if (!gen.id) gen.id = id;
                    entry.errors = 0;
                    if (gen.state !== 'pending') delete watching[id];
                    else if (Date.now() - entry.since > MAX_AGE) { delete watching[id]; gen.stalled = true; }
                    onUpdate(gen);
                } catch (e) {
                    entry.errors += 1;
                    if (entry.errors >= MAX_ERRORS || e.status === 404 || e.status === 403) {
                        delete watching[id];
                        onUpdate({ id: id, stalled: true });
                    }
                }
            }));
            busy = false;
            schedule();
        }

        return {
            watch: function (id) {
                if (!id || watching[id]) return;
                watching[id] = { errors: 0, since: Date.now() };
                schedule();
            },
            unwatch: function (id) { delete watching[id]; },
            isWatching: function (id) { return !!watching[id]; }
        };
    }

    /* ---------- concepts ---------- */

    var CONTENT_LABELS = { graphic: 'social media graphic', carousel: 'carousel slide', story: 'story', motion_graphic: 'motion graphic', video: 'video', reel: 'reel' };
    var PLATFORM_LABELS = { facebook: 'Facebook', instagram: 'Instagram', linkedin: 'LinkedIn', youtube: 'YouTube', x: 'X' };

    function conceptCategory(concept) {
        if (!concept) return 'image_generate';
        if (concept.mediaCategory) return concept.mediaCategory === 'video' ? 'video' : 'image_generate';
        return ['video', 'reel', 'motion_graphic'].indexOf(concept.contentType) !== -1 ? 'video' : 'image_generate';
    }

    function conceptAspect(concept) {
        var type = concept && concept.contentType;
        var platforms = (concept && concept.platform) || [];
        if (type === 'story' || type === 'reel') return '9:16';
        if (conceptCategory(concept) === 'video') return platforms.indexOf('instagram') !== -1 ? '9:16' : '16:9';
        return platforms.indexOf('instagram') !== -1 ? '4:5' : '1:1';
    }

    function fileUrl(url) {
        if (!url) return '';
        if (/^https?:\/\//i.test(url)) return url;
        return apiBase().replace(/\/api$/, '') + (url.charAt(0) === '/' ? url : '/' + url);
    }

    /** Images (and clips) on the Concept that can seed a generation: briefs first, then linked brand assets. */
    function conceptReferences(concept) {
        var refs = [];
        var seen = {};
        var add = function (item, label, isLogo) {
            var mime = String(item.mimetype || '').toLowerCase();
            var url = fileUrl(item.url);
            if (!url || seen[url]) return;
            var kind = mime.indexOf('video/') === 0 ? 'video' : outputKind(url, mime, '');
            if (mime && mime.indexOf('image/') !== 0 && mime.indexOf('video/') !== 0) return;
            seen[url] = true;
            refs.push({ url: url, kind: kind, label: label, name: item.originalName || item.name || label, isLogo: isLogo });
        };
        ((concept && concept.attachments) || [])
            .filter(function (a) { return a.kind === 'reference'; })
            .sort(function (a, b) { return (a.sortOrder || 0) - (b.sortOrder || 0); })
            .forEach(function (a) { add(a, 'Reference', false); });
        ((concept && concept.assetIds) || []).forEach(function (a) {
            if (!a || typeof a !== 'object') return;
            var isLogo = /logo/i.test([a.category, a.name].join(' '));
            add(a, isLogo ? 'Logo' : 'Brand asset', isLogo);
        });
        return refs;
    }

    function conceptPrompt(concept) {
        if (!concept) return '';
        var brand = (concept.clientId && (concept.clientId.brandName || concept.clientId.name)) || 'the brand';
        var brief = concept.briefDetails || {};
        var platforms = (concept.platform || []).map(function (p) { return PLATFORM_LABELS[p] || p; }).join(', ');
        var type = CONTENT_LABELS[concept.contentType] || 'social media post';
        var lines = ['Create a finished ' + type + ' for ' + brand + (platforms ? ' (' + platforms + ')' : '') + '.'];
        var add = function (label, value) {
            var v = String(value || '').trim();
            if (v) lines.push(label + ': ' + v);
        };
        add('Title', concept.title);
        add('Brief', concept.description);
        add('Key message', brief.keyMessage);
        add('Call to action', brief.callToAction);
        add('Target audience', brief.targetAudience);
        add('Brand guidelines', brief.brandGuidelines);
        add('Notes', brief.additionalNotes);
        add('Post caption (for context only, do not print it on the artwork)', concept.caption);
        if (conceptReferences(concept).some(function (r) { return r.isLogo; })) {
            lines.push('Include the ' + brand + ' logo clearly, without distorting or redrawing it.');
        }
        return lines.join('\n');
    }

    /* ---------- composer mixin ---------- */

    function composer() {
        return {
            mgConfig: null,
            mgConfigLoading: false,
            mgConfigError: '',
            category: 'image_generate',
            toolId: '',
            modelId: '',
            params: {},
            paramUploads: {},
            estimate: null,
            estimating: false,
            estimateError: '',
            estimateSeq: 0,
            estimateTimer: null,

            categories() { return CATEGORIES; },
            categoryInfo() { return CATEGORIES.find((c) => c.id === this.category) || CATEGORIES[0]; },
            categoryLabel(id) { const c = CATEGORIES.find((x) => x.id === id); return c ? c.label : humanise(id); },
            formatCredits: formatCredits,
            formatDateTime: formatDateTime,
            downloadUrl: downloadUrl,

            async loadMagnificConfig() {
                this.mgConfigLoading = true;
                this.mgConfigError = '';
                try {
                    this.mgConfig = normaliseConfig(await api('/config'));
                } catch (e) {
                    this.mgConfigError = e.message;
                } finally {
                    this.mgConfigLoading = false;
                }
                return this.mgConfig;
            },

            clientOptions() { return this.mgConfig ? this.mgConfig.clients : []; },
            toolsFor(category) { return (this.mgConfig && this.mgConfig.tools[category]) || []; },
            currentTool() { return this.toolsFor(this.category).find((t) => t.id === this.toolId) || null; },
            currentModels() { const t = this.currentTool(); return t ? t.models : []; },
            currentModel() { return this.currentModels().find((m) => m.id === this.modelId) || null; },
            toolLabel(category, toolId) { const t = this.toolsFor(category).find((x) => x.id === toolId); return t ? t.label : humanise(toolId); },
            modelLabel(category, toolId, modelId) {
                const t = this.toolsFor(category).find((x) => x.id === toolId);
                const m = t && t.models.find((x) => x.id === modelId);
                return m ? m.label : humanise(modelId);
            },

            selectCategory(id, toolId, modelId) {
                if (id !== this.category) this.params = {};
                this.category = id;
                const tools = this.toolsFor(id);
                const tool = tools.find((t) => t.id === toolId) || tools[0];
                this.selectTool(tool ? tool.id : '', modelId);
            },

            selectTool(id, modelId) {
                this.toolId = id;
                const models = this.currentModels();
                const model = models.find((m) => m.id === modelId) || models[0];
                this.selectModel(model ? model.id : '');
            },

            selectModel(id) {
                this.modelId = id;
                this.resetParams(this.params);
                this.queueEstimate();
            },

            paramFields() { return paramFields(this.category, this.currentTool(), this.currentModel()); },
            inputSpec() { return inputSpec(this.category, this.currentTool(), this.currentModel()); },
            promptRequired() { return promptRequired(this.category, this.currentTool(), this.currentModel()); },

            /** Keep previous values that are still valid for the new tool or model. */
            resetParams(previous) {
                const next = {};
                this.paramFields().forEach((f) => {
                    const old = previous ? previous[f.key] : undefined;
                    const valid = old !== undefined && old !== '' && (!f.options.length || f.options.some((o) => String(o.value) === String(old)));
                    next[f.key] = valid ? old : f.def;
                });
                this.params = next;
                this.paramUploads = {};
            },

            setParam(key, value) {
                const field = this.paramFields().find((f) => f.key === key);
                let v = value;
                if (field && field.options.length) {
                    const match = field.options.find((o) => String(o.value) === String(value));
                    if (match) v = match.value;
                } else if (field && (field.type === 'number' || field.type === 'range')) {
                    v = value === '' ? '' : Number(value);
                }
                this.params = Object.assign({}, this.params, { [key]: v });
                this.queueEstimate();
            },

            async uploadParam(key, file) {
                if (!file) return;
                this.paramUploads = Object.assign({}, this.paramUploads, { [key]: true });
                try {
                    this.setParam(key, await upload(file));
                } catch (e) {
                    this.estimateError = e.message;
                } finally {
                    this.paramUploads = Object.assign({}, this.paramUploads, { [key]: false });
                }
            },

            uploadingParam() { return Object.values(this.paramUploads).some(Boolean); },

            cleanParams() {
                const out = {};
                Object.keys(this.params).forEach((k) => {
                    const v = this.params[k];
                    if (v !== '' && v !== null && v !== undefined) out[k] = v;
                });
                return out;
            },

            queueEstimate() {
                clearTimeout(this.estimateTimer);
                this.estimateSeq += 1;
                this.estimate = null;
                this.estimateError = '';
                if (!this.toolId) { this.estimating = false; return; }
                this.estimating = true;
                this.estimateTimer = setTimeout(() => this.fetchEstimate(), 350);
            },

            async fetchEstimate() {
                const seq = this.estimateSeq;
                try {
                    const data = await api('/estimate', {
                        method: 'POST',
                        body: { category: this.category, tool: this.toolId, model: this.modelId, params: this.cleanParams() }
                    });
                    if (seq !== this.estimateSeq) return;
                    const e = data.data || data.estimate || data;
                    this.estimate = {
                        credits: num(e.estimatedCredits),
                        accountRemaining: num(e.accountCreditsRemaining),
                        userUsed: num(e.userMonthCreditsUsed),
                        userCap: num(e.userMonthlyCap),
                        wouldExceedCap: e.wouldExceedCap === true
                    };
                } catch (err) {
                    if (seq !== this.estimateSeq) return;
                    this.estimateError = err.message;
                } finally {
                    if (seq === this.estimateSeq) this.estimating = false;
                }
            },

            usedThisMonth() {
                if (this.estimate && this.estimate.userUsed !== null) return this.estimate.userUsed;
                return this.mgConfig ? this.mgConfig.userUsed : null;
            },
            monthlyCap() {
                if (this.estimate) return this.estimate.userCap;
                return this.mgConfig ? this.mgConfig.userCap : null;
            },
            accountRemaining() {
                if (this.estimate && this.estimate.accountRemaining !== null) return this.estimate.accountRemaining;
                return this.mgConfig ? this.mgConfig.accountRemaining : null;
            },
            usagePercent() {
                const cap = this.monthlyCap();
                return cap ? Math.min(100, Math.round(((this.usedThisMonth() || 0) / cap) * 100)) : 0;
            },
            accessDisabled() { return !!this.mgConfig && !this.mgConfig.userEnabled; },
            wouldExceedCap() { return !!(this.estimate && this.estimate.wouldExceedCap); }
        };
    }

    window.HubMagnific = {
        INTERNAL_CLIENT: INTERNAL_CLIENT,
        CATEGORIES: CATEGORIES,
        ACCEPT: ACCEPT,
        api: api,
        request: request,
        upload: upload,
        composer: composer,
        createPoller: createPoller,
        normaliseConfig: normaliseConfig,
        normaliseGeneration: normaliseGeneration,
        normaliseList: normaliseList,
        inputSpec: inputSpec,
        outputKind: outputKind,
        conceptCategory: conceptCategory,
        conceptAspect: conceptAspect,
        conceptReferences: conceptReferences,
        conceptPrompt: conceptPrompt,
        humanise: humanise,
        personName: personName,
        idOf: idOf,
        num: num,
        pick: pick,
        formatCredits: formatCredits,
        formatDateTime: formatDateTime,
        downloadUrl: downloadUrl
    };
})();
