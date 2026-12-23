/**
 * Shared Magnific helpers for Magnific Studio and the Concept drawer.
 *
 * Exposes window.HubMagnific. `composer()` returns the Alpine state and methods
 * behind the tool / model / size / settings / cost-estimate controls
 * (inc/magnific-controls.php, inc/magnific-pickers.php). It deliberately has no
 * getters, because it is merged into page components with Object.assign.
 *
 * Generations are a permanent audit record: nothing here deletes, hides or
 * archives one, and no such call may be added.
 *
 * The /magnific/config and generation payloads are read tolerantly (several
 * common key spellings) so that naming differences on the server do not blank
 * the UI.
 */
(function () {
    'use strict';

    var INTERNAL_CLIENT = { id: 'internal', name: 'Internal / Esirom' };

    var CATEGORIES = [
        { id: 'image_generate', label: 'Image Generation', short: 'Images', blurb: 'New artwork from a prompt, with up to four models at once.' },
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

    var MAX_REFERENCES = 12;
    var MAX_MODELS = 4;
    var MIN_PX = 50;
    var MAX_PX = 8192;
    var PROVIDERS = ['Magnific', 'Google', 'GPT', 'Seedream', 'Qwen', 'Flux', 'Mystic', 'Ideogram', 'Recraft', 'Other'];

    // Used only when /config does not flag its own featured models. Anything the server does not offer is skipped.
    var FEATURED_FALLBACK = ['auto', 'cinematic', 'magnific one', 'nano banana 3', 'gpt 2', 'gpt 2.5', 'seedream 5.5', 'qwen image 3.0 pro'];

    var SIZE_TABS = [
        { id: 'all', label: 'All' },
        { id: 'ratios', label: 'Ratios' },
        { id: 'social', label: 'Social' },
        { id: 'video', label: 'Video' },
        { id: 'print', label: 'Print' },
        { id: 'wallpaper', label: 'Wallpaper' }
    ];

    var AUTO_SIZE = { id: 'auto', group: 'ratios', label: 'Auto', ratio: 'auto', width: null, height: null };

    function ratioSizes(rows) {
        return rows.map(function (r) { return { id: 'ratio-' + r[0], group: 'ratios', label: r[1], ratio: r[0], width: null, height: null }; });
    }

    function pixelSizes(group, rows) {
        return rows.map(function (r) { return { id: group + '-' + r[0], group: group, label: r[0], width: r[1], height: r[2], ratio: r[3] }; });
    }

    var DEFAULT_SIZES = {
        ratios: [AUTO_SIZE].concat(ratioSizes([
            ['1:1', 'Square'], ['4:5', 'Social post'], ['9:16', 'Social story'], ['16:9', 'Widescreen'], ['21:9', 'Ultrawide'],
            ['3:4', 'Traditional'], ['4:3', 'Classic'], ['5:4', 'Landscape'], ['2:3', 'Portrait'], ['3:2', 'Standard'],
            ['10:16', 'Portrait'], ['16:10', 'Landscape'], ['1:2', 'Vertical'], ['2:1', 'Horizontal'],
            ['3:1', 'Banner'], ['1:3', 'Tall banner'], ['9:21', 'Tall']
        ])),
        social: pixelSizes('social', [
            ['Instagram post', 1080, 1080, '1:1'], ['Instagram portrait', 1080, 1350, '4:5'], ['Story / Reel / TikTok', 1080, 1920, '9:16'],
            ['X post', 1200, 675, '16:9'], ['Link preview', 1200, 630, '2:1'], ['YouTube thumbnail', 1280, 720, '16:9'],
            ['Profile picture', 1080, 1080, '1:1'], ['Facebook cover', 1640, 624, '21:9'], ['X header', 1500, 500, '3:1'],
            ['YouTube banner', 2560, 1440, '16:9']
        ]),
        video: pixelSizes('video', [
            ['Full HD', 1920, 1080, '16:9'], ['4K UHD', 3840, 2160, '16:9'], ['Vertical video', 1080, 1920, '9:16'],
            ['Square video', 1080, 1080, '1:1'], ['Portrait feed video', 1080, 1350, '4:5'], ['Cinematic', 2560, 1080, '21:9']
        ]),
        print: pixelSizes('print', [
            ['A5 portrait', 1748, 2480, '3:4'], ['A4 portrait', 2480, 3508, '3:4'], ['A4 landscape', 3508, 2480, '4:3'],
            ['A3 portrait', 3508, 4961, '3:4'], ['US Letter', 2550, 3300, '3:4'], ['Business card', 1050, 600, '16:9'],
            ['Poster 18 × 24 in', 5400, 7200, '3:4']
        ]),
        wallpaper: pixelSizes('wallpaper', [
            ['Desktop Full HD', 1920, 1080, '16:9'], ['Desktop QHD', 2560, 1440, '16:9'], ['Desktop 4K', 3840, 2160, '16:9'],
            ['Ultrawide monitor', 3440, 1440, '21:9'], ['Laptop', 2880, 1800, '16:10'], ['Phone', 1290, 2796, '9:21'], ['Tablet', 2048, 2732, '3:4']
        ])
    };

    var VIDEO_ASPECTS = ['auto', '1:1', '21:9', '16:9', '4:3', '5:4', '4:5', '3:4', '9:16', '9:21'];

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
            featured: raw.featured === true || raw.isFeatured === true,
            raw: raw
        };
    }

    /** Provider heading for an image model: what the server says, otherwise read from its names. */
    function imageProvider(tool, model) {
        var declared = String(pick(model.raw, ['provider', 'vendor', 'family']) || pick(tool.raw, ['provider', 'vendor', 'family']) || '');
        var names = [declared, [model.id, model.label, tool.id, tool.label].join(' ')];
        for (var i = 0; i < names.length; i++) {
            var n = names[i].toLowerCase();
            if (/mystic/.test(n)) return 'Mystic';
            if (/google|nano.?banana|imagen|gemini/.test(n)) return 'Google';
            if (/gpt|openai/.test(n)) return 'GPT';
            if (/seedream|bytedance/.test(n)) return 'Seedream';
            if (/qwen|alibaba/.test(n)) return 'Qwen';
            if (/flux|black.?forest|bfl/.test(n)) return 'Flux';
            if (/ideogram/.test(n)) return 'Ideogram';
            if (/recraft/.test(n)) return 'Recraft';
            if (/magnific|cinematic/.test(n) || /^auto\b/.test(n)) return 'Magnific';
        }
        return 'Other';
    }

    function isVideoGenerator(tool) {
        return !/upscal|lip.?sync|speak|effect|vfx/.test([tool.id, tool.label].join(' ').toLowerCase());
    }

    /** One flat list of a category's models, across the tools (families) the server groups them in. */
    function modelEntries(category, tools) {
        var entries = [];
        tools.forEach(function (tool) {
            if (category === 'video' && !isVideoGenerator(tool)) return;
            tool.models.forEach(function (m) {
                entries.push({
                    key: tool.id + '|' + m.id,
                    toolId: tool.id,
                    id: m.id,
                    label: m.label,
                    credits: m.credits,
                    featured: m.featured,
                    provider: category === 'image_generate' ? imageProvider(tool, m) : String(pick(m.raw, ['provider', 'vendor']) || tool.label),
                    description: String(m.raw.description || ''),
                    tool: tool,
                    model: m
                });
            });
        });
        return entries;
    }

    /** Featured models in display order: the server's list or flags first, then the usual picks it offers. */
    function featuredEntries(entries, declared) {
        var ids = (Array.isArray(declared) ? declared : []).map(function (d) { return String(typeof d === 'object' && d ? pick(d, ['id', 'model', 'slug']) : d); });
        if (ids.length) {
            var listed = ids.map(function (id) { return entries.find(function (e) { return e.id === id; }); }).filter(Boolean);
            if (listed.length) return listed;
        }
        var flagged = entries.filter(function (e) { return e.featured; });
        if (flagged.length) return flagged;
        return FEATURED_FALLBACK.map(function (name) {
            return entries.find(function (e) { return e.label.toLowerCase().replace(/^google\s+/, '') === name; });
        }).filter(Boolean);
    }

    function ratioNumber(ratio) {
        var m = /^(\d+(?:\.\d+)?)\s*[:x]\s*(\d+(?:\.\d+)?)$/i.exec(String(ratio || ''));
        return m && Number(m[2]) ? Number(m[1]) / Number(m[2]) : null;
    }

    function nearestRatio(value, ratios) {
        var best = '';
        var gap = Infinity;
        ratios.forEach(function (r) {
            var n = ratioNumber(r);
            if (!n || !value) return;
            var d = Math.abs(Math.log(n / value));
            if (d < gap - 1e-9) { gap = d; best = r; }
        });
        return best;
    }

    /** Size presets by tab: the server's own, with the usual ones where it has none. */
    function normaliseSizes(source) {
        var out = {};
        SIZE_TABS.slice(1).forEach(function (tab) {
            var rows = Array.isArray(source)
                ? source.filter(function (r) { return r && String(r.group || r.category || r.type || '').toLowerCase() === tab.id; })
                : source && toList(source[tab.id]);
            var sizes = (rows || []).map(function (r, i) {
                if (typeof r === 'string') r = { ratio: r };
                var width = num(pick(r, ['width', 'w']));
                var height = num(pick(r, ['height', 'h']));
                var ratio = String(pick(r, ['aspectRatio', 'aspect_ratio', 'ratio']) || (tab.id === 'ratios' ? pick(r, ['value', 'id']) : '') || '');
                if (tab.id === 'ratios') { width = null; height = null; }
                if (!ratio && width && height) ratio = nearestRatio(width / height, DEFAULT_SIZES.ratios.map(function (d) { return d.ratio; }));
                if (!ratio) return null;
                var known = DEFAULT_SIZES.ratios.find(function (d) { return d.ratio === ratio; });
                var label = String(pick(r, ['label', 'name', 'title']) || (known ? known.label : ratio));
                // "1:1 Square" reads as "1:1  1:1 Square" once the ratio has its own column.
                if (tab.id === 'ratios' && label.indexOf(ratio) === 0) label = label.slice(ratio.length).trim() || (known ? known.label : ratio);
                return { id: ratio === 'auto' ? 'auto' : tab.id + '-' + i + '-' + label, group: tab.id, label: label, ratio: ratio, width: width, height: height };
            }).filter(Boolean);
            out[tab.id] = sizes.length ? sizes : DEFAULT_SIZES[tab.id];
        });
        if (!out.ratios.some(function (r) { return r.ratio === 'auto'; })) out.ratios = [AUTO_SIZE].concat(out.ratios);
        return out;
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
            entries: { image_generate: modelEntries('image_generate', tools.image_generate), video: modelEntries('video', tools.video) },
            featured: pick(root, ['featuredModels', 'featured']) || [],
            sizes: normaliseSizes(pick(root, ['sizePresets', 'sizes', 'aspectPresets', 'presets'])),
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

    // Refused before anything was charged, usually because of a monthly cap. Kept in the log like any other attempt.
    var BLOCKED_STATUSES = ['blocked', 'rejected', 'cap_rejected', 'cap_exceeded', 'cap_blocked', 'denied'];

    function stateOf(status, outputs) {
        var s = String(status || '').toLowerCase();
        if (['completed', 'complete', 'succeeded', 'success', 'done', 'ready'].indexOf(s) !== -1) return 'done';
        if (['failed', 'failure', 'error', 'cancelled', 'canceled', 'timeout'].concat(BLOCKED_STATUSES).indexOf(s) !== -1) return 'failed';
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
        var error = g.error && typeof g.error === 'object' ? g.error.message : pick(g, ['errorMessage', 'error', 'failureReason', 'blockedReason']);
        var state = stateOf(g.status, outputs);
        var params = g.params || {};
        return {
            id: idOf(g) || String(g.generationId || ''),
            status: String(g.status || ''),
            state: state,
            blocked: state === 'failed' && (BLOCKED_STATUSES.indexOf(String(g.status || '').toLowerCase()) !== -1 || g.blocked === true || g.capRejected === true || /monthly (magnific )?cap/i.test(String(error || ''))),
            category: g.category || '',
            tool: g.tool || '',
            model: g.model || '',
            prompt: g.prompt || '',
            params: params,
            count: num(pick(g, ['count', 'requestedCount'])) || num(params.count) || outputs.length || 1,
            size: { width: num(pick(g, ['width'])) || num(params.width), height: num(pick(g, ['height'])) || num(params.height), ratio: String(pick(g, ['aspectRatio', 'aspect_ratio']) || pick(params, ['aspectRatio', 'aspect_ratio']) || '') },
            styleId: String(pick(g, ['styleId']) || params.styleId || ''),
            styleName: String(pick(g, ['styleName']) || params.styleName || ''),
            referenceUrls: Array.isArray(g.referenceUrls) ? g.referenceUrls.filter(Boolean) : [],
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

    /** The generations a create call made: one, or one per model when several were chosen. */
    function normaliseCreated(data) {
        var root = (data && data.data && !Array.isArray(data.data) ? data.data : data) || {};
        var list = Array.isArray(root.generations) ? root.generations : (root.generation || root._id || root.id ? [root] : []);
        return list.map(normaliseGeneration).filter(function (g) { return g.id; });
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

    // Settings with their own control or place in the composer, and the names servers use for them.
    var ALIASES = {
        aspectRatio: ['aspectratio', 'aspect'],
        resolution: ['resolution'],
        quality: ['quality'],
        negativePrompt: ['negativeprompt'],
        seed: ['seed'],
        transparentBg: ['transparentbg', 'transparentbackground'],
        thinkingLevel: ['thinkinglevel', 'thinking'],
        googleSearch: ['googlesearch', 'usegooglesearch', 'usegooglesearchtool'],
        count: ['count', 'numberofimages', 'numberofvideos', 'variations'],
        width: ['width'],
        height: ['height'],
        styleId: ['styleid'],
        endFrameUrl: ['endframeurl', 'endframe', 'endimageurl'],
        soundEffects: ['soundeffects', 'withsoundeffects', 'sound'],
        cameraMotion: ['cameramotion'],
        maskUrl: ['maskurl', 'maskimageurl', 'mask'],
        editMode: ['editmode', 'retouchmode', 'maskmode', 'mode'],
        preset: ['preset', 'presets'],
        resemblance: ['resemblance'],
        hdr: ['hdr'],
        creativity: ['creativity'],
        precisionPreset: ['precisionpreset', 'preset'],
        sharpness: ['sharpness'],
        grain: ['grain'],
        ultraDetail: ['ultradetail'],
        skinDetail: ['skindetail'],
        sharpen: ['sharpen'],
        smartGrain: ['smartgrain'],
        optimizedFor: ['optimizedfor', 'optimisedfor'],
        customWidth: ['customwidth', 'width'],
        customHeight: ['customheight', 'height'],
        loop: ['loop'],
        promptInfluence: ['promptinfluence']
    };
    var TOOLBAR_KEYS = ['resolution', 'quality'];
    var ADVANCED_KEYS = ['negativePrompt', 'seed', 'transparentBg', 'thinkingLevel', 'googleSearch'];
    // Sent from their own controls, never drawn as a plain setting.
    var OWN_CONTROL_KEYS = ['count', 'styleId', 'maskUrl'];

    function haystack(tool, model) {
        return [tool && tool.id, tool && tool.label, model && model.id].join(' ').toLowerCase();
    }

    function rawOf(tool, model) {
        return Object.assign({}, tool && tool.raw, model && model.raw);
    }

    function isAlias(key, name) {
        return (ALIASES[name] || []).indexOf(String(key || '').toLowerCase().replace(/[^a-z0-9]/g, '')) !== -1;
    }

    function fieldNamed(fields, name) {
        return fields.find(function (f) { return isAlias(f.key, name); }) || null;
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
            def: f.default !== undefined && f.default !== null ? f.default : '',
            min: num(f.min),
            max: num(f.max),
            step: num(f.step),
            required: f.required === true,
            hint: f.hint || f.help || ''
        };
    }

    function declaredFields(tool, model) {
        var declared = (model && model.raw && (model.raw.fields || model.raw.params)) || (tool && tool.raw && (tool.raw.fields || tool.raw.params));
        if (!declared || typeof declared !== 'object') return null;
        if (Array.isArray(declared)) return declared.map(function (f) { return typeof f === 'string' ? normaliseField({}, f) : normaliseField(f); });
        return Object.keys(declared).map(function (k) { return normaliseField(declared[k] || {}, k); });
    }

    function select(key, label, opts, def) { return { key: key, label: label, type: 'select', options: opts, def: def === undefined ? '' : def }; }
    function toggle(key, label, def) { return { key: key, label: label, type: 'toggle', options: [], def: !!def }; }
    function slider(key, label, min, max, step, def) { return { key: key, label: label, type: 'range', options: [], min: min, max: max, step: step, def: def === undefined ? '' : def }; }
    function number(key, label, min, max, step) { return { key: key, label: label, type: 'number', options: [], min: min, max: max, step: step, def: '' }; }
    function text(key, label, type) { return { key: key, label: label, type: type || 'text', options: [], def: '' }; }
    function withDefault(values, labeller) { return [{ value: '', label: 'Default' }].concat(options(values, labeller)); }

    /** Values a model lists for a setting: a capability list (`resolutions`) or the options of a declared field. */
    function listedValues(tool, model, capability, name) {
        var raw = rawOf(tool, model);
        var list = raw[capability];
        if (Array.isArray(list)) return list.map(function (v) { return typeof v === 'object' && v ? { value: v.value !== undefined ? v.value : v.id, label: v.label || String(v.value || v.id) } : { value: v, label: String(v) }; });
        var field = fieldNamed(declaredFields(tool, model) || [], name);
        return field ? field.options : [];
    }

    function resolutionLabel(o) {
        var v = String(o.value);
        if (v === '') return 'Auto';
        return /^[\d.]+k$/i.test(v) ? v.toUpperCase() : o.label;
    }

    function qualityLabel(o) {
        if (o.value === '') return 'Auto';
        return String(o.value).toLowerCase() === 'xhigh' ? 'XHigh' : (String(o.label) === String(o.value) ? humanise(o.label) : o.label);
    }

    /** A select offering only what every chosen model supports, or null when they share nothing. */
    function sharedSelect(entries, capability, name, label, labeller) {
        var lists = entries.map(function (e) { return listedValues(e.tool, e.model, capability, name); });
        if (!lists.length || !lists.every(function (l) { return l.length; })) return null;
        var has = function (list, value) { return list.some(function (o) { return String(o.value).toLowerCase() === String(value).toLowerCase(); }); };
        var shared = lists[0].filter(function (o) { return o.value !== '' && lists.every(function (l) { return has(l, o.value); }); });
        if (!shared.length) return null;
        var field = fieldNamed(declaredFields(entries[0].tool, entries[0].model) || [], name);
        var def = field && has(shared, field.def) ? field.def : '';
        var opts = shared.map(function (o) { return { value: o.value, label: labeller(o) }; });
        if (def === '') opts.unshift({ value: '', label: 'Auto' });
        return { key: field ? field.key : name, label: label, type: 'select', options: opts, def: def, section: 'toolbar' };
    }

    function supports(entries, keys, name) {
        return entries.length > 0 && entries.every(function (e) {
            var raw = rawOf(e.tool, e.model);
            var flag = pick(raw, keys);
            if (flag !== undefined) return flag === true || (Array.isArray(flag) && flag.length > 0);
            return !!fieldNamed(declaredFields(e.tool, e.model) || [], name);
        });
    }

    function refuses(entries, keys) {
        return entries.some(function (e) { return pick(rawOf(e.tool, e.model), keys) === false; });
    }

    /** Settings for image generation. Size, number of images and style have their own controls. */
    function imageFields(entries) {
        if (!entries.length) return [];
        var out = [
            sharedSelect(entries, 'resolutions', 'resolution', 'Resolution', resolutionLabel),
            sharedSelect(entries, 'qualities', 'quality', 'Quality', qualityLabel)
        ].filter(Boolean);
        var own = declaredFields(entries[0].tool, entries[0].model) || [];
        var keyFor = function (name) { var f = fieldNamed(own, name); return f ? f.key : name; };
        var advanced = function (field) { out.push(Object.assign(field, { section: 'advanced' })); };

        if (!refuses(entries, ['supportsNegativePrompt'])) advanced(text(keyFor('negativePrompt'), 'Negative prompt', 'textarea'));
        if (!refuses(entries, ['supportsSeed'])) advanced(Object.assign(number(keyFor('seed'), 'Custom seed', 0, 4294967295, 1), { hint: 'The same seed and settings repeat a result.' }));
        if (supports(entries, ['supportsTransparentBg', 'supportsTransparentBackground'], 'transparentBg')) advanced(toggle(keyFor('transparentBg'), 'Transparent background'));
        var thinking = sharedSelect(entries, 'thinkingLevels', 'thinkingLevel', 'Thinking level', function (o) { return humanise(o.label); });
        if (!thinking && supports(entries, ['supportsThinking', 'supportsThinkingLevel'], 'thinkingLevel')) {
            thinking = select('thinkingLevel', 'Thinking level', withDefault(['low', 'medium', 'high'], humanise));
        }
        if (thinking) advanced(thinking);
        if (supports(entries, ['supportsGoogleSearch', 'supportsGoogleSearchTool'], 'googleSearch')) advanced(toggle(keyFor('googleSearch'), 'Use Google Search'));

        var placed = ['aspectRatio', 'width', 'height'].concat(TOOLBAR_KEYS, ADVANCED_KEYS, OWN_CONTROL_KEYS);
        if (entries.length === 1) {
            own.filter(function (f) { return !placed.some(function (name) { return isAlias(f.key, name); }); })
                .forEach(function (f) { out.push(Object.assign(f, { section: 'main' })); });
        }
        return out;
    }

    /** Settings Magnific documents for a tool, added where the server has not declared its own version. */
    function supplements(category, tool, model) {
        var h = haystack(tool, model);
        var id = model ? model.id : '';
        var raw = rawOf(tool, model);
        if (category === 'image_edit') {
            if (/upscal/.test(h)) {
                if (id === 'creative') {
                    return [
                        select('preset', 'Preset', withDefault(['subtle', 'vivid', 'wild', 'custom'], humanise)),
                        slider('creativity', 'Creativity', -10, 10, 1), slider('resemblance', 'Resemblance', -10, 10, 1), slider('hdr', 'HDR', -10, 10, 1)
                    ];
                }
                if (id === 'crystal') return [slider('creativity', 'Creativity', 0, 10, 1)];
                if (/^ultra/.test(id)) {
                    return [
                        select('precisionPreset', 'Preset', [{ value: '', label: 'Default' }, { value: 'balanced', label: 'Balanced' }, { value: 'portraits', label: 'Portraits' }, { value: 'grainyAnalog', label: 'Grainy analogue' }]),
                        slider('sharpness', 'Sharpness', 0, 100, 1), slider('grain', 'Grain', 0, 100, 1), slider('ultraDetail', 'Fine detail', 0, 100, 1)
                    ];
                }
            }
            if (/skin/.test(h)) {
                return [].concat(
                    id === 'faithful' ? [slider('skinDetail', 'Skin detail', 0, 100, 1)] : [],
                    id === 'flexible' ? [select('optimizedFor', 'Optimise for', [
                        { value: '', label: 'Default' }, { value: 'enhance_skin', label: 'Skin' }, { value: 'enhance_everything', label: 'Everything' },
                        { value: 'improve_lighting', label: 'Lighting' }, { value: 'transform_to_real', label: 'Realism' }, { value: 'no_make_up', label: 'No make-up' }
                    ])] : [],
                    [slider('sharpen', 'Sharpen', 0, 100, 1), slider('smartGrain', 'Smart grain', 0, 100, 1)]
                );
            }
            if (/expand|outpaint/.test(h)) {
                return [
                    number('customWidth', 'Custom width (px, optional)', MIN_PX, 4096, 1), number('customHeight', 'Custom height (px, optional)', MIN_PX, 4096, 1),
                    select('resolution', 'Resolution', withDefault(['1k', '2k', '4k'], function (v) { return v.toUpperCase(); }))
                ];
            }
            if (isMaskTool(category, tool)) return [select('editMode', 'Mask mode', [{ value: 'replace', label: 'Replace' }, { value: 'erase', label: 'Erase' }], 'replace')];
            return [];
        }
        if (category === 'video' && tool && isVideoGenerator(tool)) {
            var motions = raw.cameraMotions || raw.camera_motions;
            return [].concat(
                raw.supportsEndFrame === false ? [] : [Object.assign(text('endFrameUrl', 'End frame (optional)', 'media'), { accept: ACCEPT.image })],
                raw.supportsSoundEffects === false ? [] : [toggle('soundEffects', 'Sound effects', true)],
                Array.isArray(motions) && motions.length ? [select('cameraMotion', 'Camera motion', [{ value: '', label: 'None' }].concat(motions.map(function (m) {
                    return typeof m === 'object' && m ? { value: m.value !== undefined ? m.value : m.id, label: m.label || m.name || humanise(m.value || m.id) } : { value: m, label: humanise(m) };
                })))] : [],
                raw.supportsNegativePrompt === false ? [] : [text('negativePrompt', 'Negative prompt', 'textarea')]
            );
        }
        if (category === 'audio' && isSfx(tool, model)) return [toggle('loop', 'Loop seamlessly'), slider('promptInfluence', 'Prompt influence', 0, 1, 0.05)];
        return [];
    }

    function isSfx(tool, model) { return /sound|sfx/.test(haystack(tool, model)); }
    function isMaskTool(category, tool) { return category === 'image_edit' && !!tool && (/retouch|inpaint|mask/.test(haystack(tool)) || tool.raw.supportsMask === true || tool.raw.requiresMask === true); }

    /** Settings for a tool: what the server declares, otherwise sensible defaults by tool type. */
    function baseFields(category, tool, model) {
        var declared = declaredFields(tool, model);
        if (declared) return declared;
        var h = haystack(tool, model);
        var aspect = { key: 'aspectRatio', label: 'Aspect ratio', type: 'select', options: options(ASPECTS), def: '1:1' };
        var scale = { key: 'scaleFactor', label: 'Upscale by', type: 'select', options: options([2, 4, 8, 16], function (v) { return v + '×'; }), def: 2 };

        if (category === 'image_edit') {
            if (/upscal/.test(h)) return [scale];
            if (/expand|outpaint/.test(h)) return [Object.assign({}, aspect, { label: 'Expand to' })];
            if (/camera/.test(h)) return [slider('horizontalAngle', 'Horizontal angle', -180, 180, 5, 0), slider('verticalAngle', 'Vertical angle', -90, 90, 5, 0)];
            if (/restyle|style/.test(h)) return [Object.assign(text('styleReferenceUrl', 'Style reference image (optional)', 'media'), { accept: ACCEPT.image })];
            if (/variation/.test(h)) return [aspect];
            return [];
        }
        if (category === 'video') {
            if (/upscal/.test(h)) return [scale];
            if (/lip/.test(h)) return [Object.assign(text('audioUrl', 'Audio track', 'media'), { accept: ACCEPT.audio })];
            return [
                Object.assign({}, aspect, { options: options(VIDEO_ASPECTS), def: '16:9' }),
                { key: 'duration', label: 'Length', type: 'select', options: options([5, 10], function (v) { return v + ' seconds'; }), def: 5 }
            ];
        }
        if (isSfx(tool, model)) return [Object.assign(number('duration', 'Length (seconds)', 1, 30, 1), { def: 5 })];
        if (/music/.test(h)) return [];
        return [text('voice', 'Voice (optional)')];
    }

    /** Every setting for the current choice, each tagged with where the composer shows it. */
    function paramFields(category, entries) {
        if (category === 'image_generate') return imageFields(entries);
        var tool = entries.length ? entries[0].tool : null;
        var model = entries.length ? entries[0].model : null;
        if (!tool) return [];
        var fields = baseFields(category, tool, model).filter(function (f) {
            return !OWN_CONTROL_KEYS.some(function (name) { return isAlias(f.key, name); });
        });
        supplements(category, tool, model).forEach(function (extra) {
            if (!fieldNamed(fields, extra.key)) fields.push(extra);
        });
        return fields.map(function (f) {
            var out = Object.assign({ section: 'main' }, f);
            if (ADVANCED_KEYS.some(function (name) { return isAlias(f.key, name); })) out.section = 'advanced';
            if (isAlias(f.key, 'endFrameUrl') && category === 'video') out.section = 'frame';
            if (isMaskTool(category, tool) && isAlias(f.key, 'editMode')) out.section = 'mask';
            if (isAlias(f.key, 'promptInfluence')) out.percent = f.max === 1 ? 100 : 1;
            if (category === 'video' && isVideoGenerator(tool) && isAlias(f.key, 'aspectRatio') && f.options.length) {
                // The full range stays visible, so it is clear which shapes need another model.
                var known = f.options.map(function (o) { return String(o.value); });
                out.options = f.options.concat(VIDEO_ASPECTS.filter(function (r) { return known.indexOf(r) === -1; }).map(function (r) {
                    return { value: r, label: humaniseRatio(r) + ' (not on this model)', disabled: true };
                })).map(function (o) { return o.disabled ? o : Object.assign({}, o, { label: String(o.label) === 'auto' ? 'Auto' : o.label }); });
            }
            return out;
        });
    }

    function humaniseRatio(r) { return r === 'auto' ? 'Auto' : r; }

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
            err.data = data;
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
        // Mask strokes stay outside Alpine's reactivity: thousands of points would make every redraw slow.
        const mask = { strokes: [], drawing: null, url: '', source: '' };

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

            picker: '',
            modelSearch: '',
            multi: false,
            multiKeys: [],
            count: 1,
            size: AUTO_SIZE,
            sizeSearch: '', sizeTab: 'all', customW: '', customH: '', sizeError: '',
            styles: null, stylesLoading: false, stylesError: '', styleSearch: '', style: null,
            advancedOpen: false,
            maskStrokes: 0, maskBrush: 8, maskSize: { width: 0, height: 0 }, maskSaving: false,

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
                const tools = this.toolsFor(category);
                const t = tools.find((x) => x.id === toolId && x.models.some((m) => m.id === modelId)) || tools.find((x) => x.models.some((m) => m.id === modelId));
                const m = t && t.models.find((x) => x.id === modelId);
                return m ? m.label : humanise(modelId);
            },

            selectCategory(id, toolId, modelId) {
                if (id !== this.category) { this.params = {}; this.count = 1; this.clearMask(); }
                this.category = id;
                this.multi = false;
                this.multiKeys = [];
                const tools = this.toolsFor(id);
                const tool = tools.find((t) => t.id === toolId) || tools.find((t) => modelId && t.models.some((m) => m.id === modelId)) || tools[0];
                this.selectTool(tool ? tool.id : '', modelId);
            },

            selectTool(id, modelId) {
                if (id !== this.toolId) this.clearMask();
                this.toolId = id;
                const models = this.currentModels();
                const model = models.find((m) => m.id === modelId) || models[0];
                this.selectModel(model ? model.id : '');
            },

            selectModel(id) {
                this.modelId = id;
                this.resetParams(this.params);
                if (this.countOptions().indexOf(this.count) === -1) this.count = 1;
                this.queueEstimate();
            },

            /* ---- tool choices ----
               Image and video families are browsed in the model picker, so only the
               remaining tools (upscale, lip-sync…) need a Tool menu. */
            toolChoices() {
                const tools = this.toolsFor(this.category);
                if (this.category === 'image_generate') return [];
                if (this.category !== 'video') return tools.map((t) => ({ id: t.id, label: t.label }));
                const generators = tools.filter(isVideoGenerator);
                const others = tools.filter((t) => !isVideoGenerator(t)).map((t) => ({ id: t.id, label: t.label }));
                return (generators.length ? [{ id: '', label: 'Generate video' }] : []).concat(others);
            },
            toolChoice() {
                const tool = this.currentTool();
                return this.category === 'video' && tool && isVideoGenerator(tool) ? '' : this.toolId;
            },
            chooseTool(id) {
                if (id) { this.selectTool(id); return; }
                const first = this.pickerEntries()[0];
                if (first) this.selectTool(first.toolId, first.id);
            },

            /* ---- model picker ---- */
            generatesFromFamilies() {
                const tool = this.currentTool();
                return this.category === 'image_generate' || (this.category === 'video' && !!tool && isVideoGenerator(tool));
            },
            usesModelPicker() { return this.generatesFromFamilies() || this.currentModels().length > 8; },
            pickerEntries() {
                if (!this.mgConfig) return [];
                if (this.generatesFromFamilies() || this.category === 'video' && !this.toolId) return this.mgConfig.entries[this.category] || [];
                const tool = this.currentTool();
                return tool ? tool.models.map((m) => ({ key: tool.id + '|' + m.id, toolId: tool.id, id: m.id, label: m.label, credits: m.credits, featured: m.featured, provider: tool.label, description: String(m.raw.description || ''), tool: tool, model: m })) : [];
            },
            /** Sections for the picker: Featured, then every model by provider. */
            modelGroups() {
                const q = this.modelSearch.trim().toLowerCase();
                const entries = this.pickerEntries();
                const matches = entries.filter((e) => !q || [e.label, e.provider, e.id, e.description].join(' ').toLowerCase().indexOf(q) !== -1);
                const groups = [];
                const featured = this.generatesFromFamilies() ? featuredEntries(entries, this.category === 'image_generate' ? this.mgConfig && this.mgConfig.featured : []) : [];
                const shown = featured.filter((e) => matches.indexOf(e) !== -1);
                if (shown.length) groups.push({ id: 'featured', label: 'Featured', entries: shown });
                const names = matches.map((e) => e.provider).filter((p, i, all) => all.indexOf(p) === i);
                if (this.category === 'image_generate') names.sort((a, b) => PROVIDERS.indexOf(a) - PROVIDERS.indexOf(b));
                names.forEach((name) => groups.push({ id: 'p-' + name, label: name, entries: matches.filter((e) => e.provider === name) }));
                return groups;
            },
            currentEntry() { return this.pickerEntries().find((e) => e.toolId === this.toolId && e.id === this.modelId) || null; },
            selectedEntries() {
                if (this.multi) {
                    const entries = this.pickerEntries();
                    return this.multiKeys.map((k) => entries.find((e) => e.key === k)).filter(Boolean);
                }
                const tool = this.currentTool();
                const model = this.currentModel();
                return tool ? [{ key: tool.id + '|' + this.modelId, toolId: tool.id, id: this.modelId, label: model ? model.label : tool.label, credits: model ? model.credits : null, tool: tool, model: model }] : [];
            },
            isSelected(entry) { return this.multi ? this.multiKeys.indexOf(entry.key) !== -1 : entry.toolId === this.toolId && entry.id === this.modelId; },
            canAddModel() { return this.multiKeys.length < MAX_MODELS; },
            canUseMulti() { return this.category === 'image_generate'; },
            toggleMulti() {
                this.multi = !this.multi;
                const current = this.currentEntry();
                this.multiKeys = this.multi && current ? [current.key] : [];
                this.resetParams(this.params);
                this.queueEstimate();
            },
            chooseEntry(entry) {
                if (!this.multi) {
                    this.selectTool(entry.toolId, entry.id);
                    this.closePicker();
                    return;
                }
                const index = this.multiKeys.indexOf(entry.key);
                if (index === -1 && !this.canAddModel()) return;
                if (index !== -1 && this.multiKeys.length === 1) return;
                this.multiKeys = index === -1 ? this.multiKeys.concat(entry.key) : this.multiKeys.filter((k) => k !== entry.key);
                const first = this.selectedEntries()[0];
                this.toolId = first.toolId;
                this.modelId = first.id;
                this.resetParams(this.params);
                this.queueEstimate();
            },
            modelButtonLabel() {
                const chosen = this.selectedEntries();
                if (!chosen.length) return 'Choose a model';
                return chosen.length === 1 ? chosen[0].label : chosen.length + ' models';
            },

            openPicker(name) {
                this.picker = name;
                this.modelSearch = '';
                this.sizeSearch = '';
                this.styleSearch = '';
                this.sizeError = '';
                if (name === 'style') this.loadStyles();
                if (name === 'size') {
                    this.customW = this.size.width || '';
                    this.customH = this.size.height || '';
                }
                this.$nextTick(() => {
                    const input = document.querySelector('[data-mg-picker="' + name + '"] input[type="search"]');
                    // Focusing a search box on a phone covers the list with the keyboard.
                    if (input && window.matchMedia('(hover: hover)').matches) input.focus();
                });
            },
            closePicker() { this.picker = ''; },

            /* ---- number of outputs ---- */
            countOptions() {
                const tool = this.currentTool();
                if (!tool) return [];
                const declared = rawOf(tool, this.currentModel()).counts;
                if (Array.isArray(declared) && declared.length) return declared.map(Number).filter((n) => n > 0);
                if (this.category === 'image_generate') return [1, 2, 4, 8, 12];
                if (this.category === 'video' && isVideoGenerator(tool)) return [1, 2];
                if (this.category === 'audio' && isSfx(tool, this.currentModel())) return [1, 2, 4];
                return [];
            },
            countLabel() { return this.category === 'image_generate' ? 'Number of images' : (this.category === 'video' ? 'Number of videos' : 'Variations'); },
            setCount(n) {
                const before = this.count;
                this.count = n;
                const credits = this.estimate && this.estimate.credits;
                // Scale the last price straight away; the server's own figure replaces it a moment later.
                const scaled = credits === null || credits === undefined ? null : (credits / before) * n;
                this.queueEstimate(scaled);
            },
            outputTotal() { return this.countOptions().length ? this.count * Math.max(1, this.selectedEntries().length) : 1; },
            generateLabel() {
                const n = this.outputTotal();
                if (n < 2) return 'Generate';
                return 'Generate ' + n + (this.category === 'image_generate' ? ' images' : (this.category === 'video' ? ' videos' : ' variations'));
            },

            /* ---- size ---- */
            sizeTabs() { return SIZE_TABS; },
            sizeOptions() {
                const sizes = this.mgConfig ? this.mgConfig.sizes : DEFAULT_SIZES;
                const q = this.sizeSearch.trim().toLowerCase().replace(/\s*[x×]\s*/g, '×');
                const tabs = this.sizeTab === 'all' ? SIZE_TABS.slice(1).map((t) => t.id) : [this.sizeTab];
                return tabs.map((id) => ({
                    id: id,
                    label: SIZE_TABS.find((t) => t.id === id).label,
                    sizes: sizes[id].filter((s) => !q || [s.label, s.ratio, s.width ? s.width + '×' + s.height : ''].join(' ').toLowerCase().indexOf(q) !== -1)
                })).filter((g) => g.sizes.length);
            },
            sizeDetail(s) { return s.width ? s.width + ' × ' + s.height + ' · ' + s.ratio : (s.ratio === 'auto' ? 'The model decides' : s.ratio); },
            sizeButtonLabel() {
                if (this.size.group === 'ratios') return this.size.ratio === 'auto' ? 'Auto' : this.size.ratio + ' ' + this.size.label;
                return this.size.group === 'custom' ? this.size.width + ' × ' + this.size.height : this.size.label;
            },
            /** Inline style for the little outline that shows a size's shape. */
            sizeShape(s) {
                const n = s.width ? s.width / s.height : (ratioNumber(s.ratio) || 1);
                const box = 22;
                return 'width:' + Math.max(5, Math.round(n >= 1 ? box : box * n)) + 'px;height:' + Math.max(5, Math.round(n >= 1 ? box / n : box)) + 'px';
            },
            chooseSize(s) { this.size = s; this.closePicker(); this.queueEstimate(); },
            setRatio(ratio) {
                const sizes = this.mgConfig ? this.mgConfig.sizes : DEFAULT_SIZES;
                this.size = sizes.ratios.find((s) => s.ratio === ratio) || (ratio ? { id: 'ratio-' + ratio, group: 'ratios', label: '', ratio: ratio, width: null, height: null } : AUTO_SIZE);
            },
            applyCustomSize() {
                const w = Number(this.customW);
                const h = Number(this.customH);
                const ok = (n) => Number.isInteger(n) && n >= MIN_PX && n <= MAX_PX;
                if (!ok(w) || !ok(h)) { this.sizeError = 'Enter a width and height between ' + MIN_PX + ' and ' + MAX_PX + ' pixels.'; return; }
                this.setPixels(w, h);
                this.closePicker();
                this.queueEstimate();
            },
            setPixels(w, h) {
                this.size = { id: 'custom', group: 'custom', label: 'Custom', width: w, height: h, ratio: nearestRatio(w / h, DEFAULT_SIZES.ratios.map((r) => r.ratio)) };
            },
            takesPixels() { return supports(this.selectedEntries(), ['supportsCustomSize'], ''); },
            /** Ratios every chosen model accepts; empty when the server does not list them. */
            supportedRatios() {
                const lists = this.selectedEntries().map((e) => listedValues(e.tool, e.model, 'aspectRatios', 'aspectRatio').map((o) => String(o.value)));
                if (!lists.length || !lists.every((l) => l.length)) return [];
                return lists[0].filter((r) => lists.every((l) => l.indexOf(r) !== -1));
            },
            /** What is actually sent: exact pixels where the model takes them, otherwise its closest ratio. */
            sizeRequest() {
                const s = this.size;
                if (s.width && this.takesPixels()) return { width: s.width, height: s.height };
                const supported = this.supportedRatios();
                if (!supported.length || supported.indexOf(s.ratio) !== -1) return { ratio: s.ratio };
                if (s.ratio === 'auto') return {};
                return { ratio: nearestRatio(s.width ? s.width / s.height : ratioNumber(s.ratio), supported) || s.ratio };
            },
            sizeNote() {
                const sent = this.sizeRequest();
                const many = this.selectedEntries().length > 1;
                if (this.size.width && !sent.width) {
                    return (many ? 'Not every chosen model takes' : 'This model does not take') + ' exact pixels, so ' + this.size.width + ' × ' + this.size.height + ' px uses the matching ratio, ' + sent.ratio + '.';
                }
                if (sent.ratio && sent.ratio !== this.size.ratio) return this.size.ratio + ' is not available on ' + (many ? 'every chosen model' : 'this model') + ', so the closest ratio, ' + sent.ratio + ', is used.';
                return '';
            },

            /* ---- style ---- */
            canUseStyle() { return this.category === 'image_generate' && !refuses(this.selectedEntries(), ['supportsStyles', 'supportsStyle']); },
            async loadStyles() {
                if (this.styles || this.stylesLoading) return;
                this.stylesLoading = true;
                this.stylesError = '';
                try {
                    const data = await api('/styles');
                    const list = data.styles || data.items || data.data || [];
                    this.styles = (Array.isArray(list) ? list : []).map((s) => ({
                        id: String(pick(s, ['id', 'styleId', '_id', 'slug']) || ''),
                        name: String(pick(s, ['name', 'label', 'title']) || 'Untitled style'),
                        group: String(pick(s, ['category', 'group']) || ''),
                        thumbnail: String(pick(s, ['thumbnailUrl', 'thumbnail', 'previewUrl', 'preview', 'imageUrl', 'image', 'cover']) || '')
                    })).filter((s) => s.id);
                } catch (e) {
                    this.stylesError = e.status === 404 ? 'Styles are not available on the server yet.' : e.message;
                } finally {
                    this.stylesLoading = false;
                }
            },
            styleOptions() {
                const q = this.styleSearch.trim().toLowerCase();
                return (this.styles || []).filter((s) => !q || (s.name + ' ' + s.group).toLowerCase().indexOf(q) !== -1);
            },
            chooseStyle(s) { this.style = s; this.closePicker(); this.queueEstimate(); },

            /* ---- settings ---- */
            paramFields() { return paramFields(this.category, this.selectedEntries()); },
            fieldsIn(section) { return this.paramFields().filter((f) => f.section === section); },
            endFrameField() { return this.fieldsIn('frame')[0] || null; },
            advancedCount() {
                return this.fieldsIn('advanced').filter((f) => {
                    const v = this.params[f.key];
                    return v !== undefined && v !== null && v !== '' && v !== false && v !== f.def;
                }).length;
            },
            rangeLabel(f) {
                const v = this.params[f.key];
                if (v === '' || v === undefined || v === null) return 'Auto';
                return f.percent ? Math.round(v * f.percent) + '%' : String(v);
            },
            inputSpec() { return inputSpec(this.category, this.currentTool(), this.currentModel()); },
            promptRequired() { return !this.erasing() && promptRequired(this.category, this.currentTool(), this.currentModel()); },
            maxReferences() {
                return this.selectedEntries().reduce((max, e) => {
                    const n = num(pick(rawOf(e.tool, e.model), ['maxReferences', 'maxReferenceImages']));
                    return n === null ? max : Math.min(max, n);
                }, MAX_REFERENCES);
            },

            /** Keep previous values that are still valid for the new tool or model. */
            resetParams(previous) {
                const next = {};
                this.paramFields().forEach((f) => {
                    const old = previous ? previous[f.key] : undefined;
                    const n = Number(old);
                    const inRange = (f.type !== 'range' && f.type !== 'number') || ((f.min === null || n >= f.min) && (f.max === null || n <= f.max));
                    const valid = old !== undefined && old !== '' && inRange && (!f.options.length || f.options.some((o) => !o.disabled && String(o.value) === String(old)));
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
                    if (v !== '' && field.min !== null) v = Math.max(field.min, v);
                    if (v !== '' && field.max !== null) v = Math.min(field.max, v);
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
            settingsProblem() {
                const has = (name) => { const f = fieldNamed(this.fieldsIn('main'), name); return f ? !!this.params[f.key] : null; };
                if (this.category === 'image_edit' && has('customWidth') !== null && has('customWidth') !== has('customHeight')) return 'Enter both a custom width and height, or leave both blank.';
                const missing = this.paramFields().find((f) => f.required && f.type === 'media' && !this.params[f.key]);
                return missing ? 'Add the ' + missing.label.toLowerCase() + ' to continue.' : '';
            },

            /* ---- retouch mask ----
               Strokes are kept as fractions of the picture, then drawn at its real size for the
               upload: Magnific needs a black and white mask with the same pixels as the source,
               where white is the part to change. */
            maskSource() { return ''; },
            usesMask() { return isMaskTool(this.category, this.currentTool()); },
            maskMode() { const f = this.fieldsIn('mask')[0]; return f ? String(this.params[f.key]) : 'replace'; },
            erasing() { return this.usesMask() && this.maskMode() === 'erase'; },
            maskRequired() {
                const tool = this.currentTool();
                return this.usesMask() && (this.erasing() || rawOf(tool, this.currentModel()).requiresMask === true || /mask/.test(haystack(tool)));
            },
            hasMask() { return this.maskStrokes > 0 && mask.source === this.maskSource(); },
            openMask() {
                if (mask.source !== this.maskSource()) { this.clearMask(); mask.source = this.maskSource(); }
                this.openPicker('mask');
                this.$nextTick(() => this.drawMask());
            },
            maskLoaded(img) {
                this.maskSize = { width: img.naturalWidth, height: img.naturalHeight };
                this.drawMask();
            },
            maskCanvas() { return document.querySelector('[data-mg-picker="mask"] canvas'); },
            paintMask(canvas, width, height, colour) {
                const ctx = canvas.getContext('2d');
                ctx.lineCap = 'round';
                ctx.lineJoin = 'round';
                ctx.strokeStyle = colour;
                ctx.fillStyle = colour;
                mask.strokes.forEach((stroke) => {
                    const points = stroke.points;
                    ctx.lineWidth = stroke.size * width;
                    ctx.beginPath();
                    if (points.length === 1) {
                        ctx.arc(points[0][0] * width, points[0][1] * height, ctx.lineWidth / 2, 0, Math.PI * 2);
                        ctx.fill();
                        return;
                    }
                    points.forEach((p, i) => ctx[i ? 'lineTo' : 'moveTo'](p[0] * width, p[1] * height));
                    ctx.stroke();
                });
            },
            drawMask() {
                const canvas = this.maskCanvas();
                if (!canvas || !canvas.clientWidth) return;
                const ratio = window.devicePixelRatio || 1;
                // Setting the size also wipes the canvas.
                canvas.width = Math.round(canvas.clientWidth * ratio);
                canvas.height = Math.round(canvas.clientHeight * ratio);
                this.paintMask(canvas, canvas.width, canvas.height, '#6366f1');
            },
            maskPoint(event) {
                const box = event.currentTarget.getBoundingClientRect();
                const clamp = (n) => Math.min(1, Math.max(0, n));
                return [clamp((event.clientX - box.left) / box.width), clamp((event.clientY - box.top) / box.height)];
            },
            maskStart(event) {
                if (event.button) return;
                event.currentTarget.setPointerCapture(event.pointerId);
                mask.drawing = { size: this.maskBrush / 100, points: [this.maskPoint(event)] };
                mask.strokes.push(mask.drawing);
                mask.url = '';
                this.maskStrokes = mask.strokes.length;
                this.drawMask();
            },
            maskMove(event) {
                if (!mask.drawing) return;
                mask.drawing.points.push(this.maskPoint(event));
                this.drawMask();
            },
            maskEnd() { mask.drawing = null; },
            undoMask() {
                mask.strokes.pop();
                mask.url = '';
                this.maskStrokes = mask.strokes.length;
                this.drawMask();
            },
            clearMask() {
                Object.assign(mask, { strokes: [], drawing: null, url: '' });
                this.maskStrokes = 0;
                this.drawMask();
            },
            async uploadMask() {
                if (!this.usesMask() || !this.hasMask()) return '';
                if (mask.url) return mask.url;
                const canvas = document.createElement('canvas');
                canvas.width = this.maskSize.width;
                canvas.height = this.maskSize.height;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#000';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                this.paintMask(canvas, canvas.width, canvas.height, '#fff');
                const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
                if (!blob) throw new Error('This browser could not save the painted area. Try a smaller image.');
                this.maskSaving = true;
                try {
                    mask.url = await upload(new File([blob], 'mask.png', { type: 'image/png' }));
                } finally {
                    this.maskSaving = false;
                }
                return mask.url;
            },

            /* ---- requests ---- */

            /**
             * The choice as the API takes it, for both the estimate and the request itself so the
             * price shown is the price of what is sent. The number of outputs, size and style are
             * also in `params`, which the log keeps and Reuse settings restores from.
             */
            requestBody() {
                const entries = this.selectedEntries();
                const body = { category: this.category, tool: this.toolId, model: this.modelId, params: this.cleanParams() };
                const set = (key, value) => { body[key] = value; body.params[key] = value; };
                if (entries.length > 1) body.models = entries.map((e) => e.id);
                if (this.countOptions().length) set('count', this.count);
                if (this.category === 'image_generate') {
                    const size = this.sizeRequest();
                    if (size.width) { set('width', size.width); set('height', size.height); }
                    else if (size.ratio) { body.aspect_ratio = size.ratio; body.params.aspectRatio = size.ratio; }
                    if (this.style && this.canUseStyle()) { set('styleId', this.style.id); body.params.styleName = this.style.name; }
                }
                return body;
            },
            /** requestBody() plus the painted mask, which is only uploaded once Generate is pressed. */
            async finalRequestBody() {
                const url = await this.uploadMask();
                const body = this.requestBody();
                if (url) { body.maskUrl = url; body.params.maskUrl = url; }
                return body;
            },
            /** Put a logged generation's size, style and number of outputs back into the controls. */
            restoreChoices(g) {
                this.count = this.countOptions().indexOf(g.count) === -1 ? 1 : g.count;
                if (g.category !== 'image_generate') return;
                if (g.size.width && g.size.height) this.setPixels(g.size.width, g.size.height);
                else this.setRatio(g.size.ratio || 'auto');
                this.style = g.styleId ? { id: g.styleId, name: g.styleName || 'Previous style', thumbnail: '' } : null;
            },

            queueEstimate(provisional) {
                clearTimeout(this.estimateTimer);
                this.estimateSeq += 1;
                if (typeof provisional === 'number') {
                    const e = this.estimate;
                    this.estimate = Object.assign({}, e, { credits: provisional, wouldExceedCap: e.userCap !== null && (e.userUsed || 0) + provisional > e.userCap });
                } else this.estimate = null;
                this.estimateError = '';
                if (!this.toolId) { this.estimating = false; return; }
                this.estimating = true;
                this.estimateTimer = setTimeout(() => this.fetchEstimate(), 350);
            },

            async fetchEstimate() {
                const seq = this.estimateSeq;
                try {
                    const data = await api('/estimate', { method: 'POST', body: this.requestBody() });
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
                    this.estimate = null;
                    this.estimateError = err.message;
                } finally {
                    if (seq === this.estimateSeq) this.estimating = false;
                }
            },
            estimateText() {
                const credits = this.estimate && this.estimate.credits;
                if (credits === null || credits === undefined) return this.estimating ? 'Calculating…' : '—';
                return (this.estimating ? '≈ ' : '') + formatCredits(credits) + ' credits';
            },
            estimateBreakdown() {
                const models = this.selectedEntries().length;
                if (this.outputTotal() < 2) return '';
                const noun = this.category === 'image_generate' ? 'image' : (this.category === 'video' ? 'video' : 'variation');
                return 'For ' + this.count + ' ' + noun + (this.count === 1 ? '' : 's') + (models > 1 ? ' from each of ' + models + ' models' : '') + '.';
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
        MAX_REFERENCES: MAX_REFERENCES,
        api: api,
        request: request,
        upload: upload,
        composer: composer,
        createPoller: createPoller,
        normaliseConfig: normaliseConfig,
        normaliseGeneration: normaliseGeneration,
        normaliseCreated: normaliseCreated,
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
