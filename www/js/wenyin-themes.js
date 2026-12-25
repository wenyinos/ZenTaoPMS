/*!
 * WenYinOS ZenTaoPMS 原生无刷新主题切换引擎（仿 xiuno-bbs 4.1.1）
 * 零第三方依赖（纯 ES5），支持 4 套色彩风格 × 2 种明暗模式 = 8 种组合。
 * 职责：
 *   1. 管理 data-style / data-theme / meta[name="theme-color"] 与 localStorage / cookie 持久化
 *   2. 跟随 prefers-color-scheme 系统明暗偏好（用户手动切换后锁定）
 *   3. 管理风格双色徽章弹层（fixed 定位防移动端裁切）与用户菜单平铺项状态同步
 *   4. 同步同源子 iframe（Modal 弹窗）与 KindEditor / UEditor 编辑区 iframe 暗色样式
 *   5. 兼容 window.selectTheme()，清空 $.themeColor 并派发 zt:themechange 供图表重绘
 */
(function(window, document) {
    'use strict';

    var LEGACY_MAP = {
        wenyin: 'purple',
        lightblue: 'ocean',
        blackberry: 'purple',
        'default': 'purple'
    };

    var STYLE_LIST = [
        {
            key: 'purple',
            name: { 'zh-cn': '紫韵', 'zh-tw': '紫韻', en: 'Purple' },
            sub:  { 'zh-cn': '默认品牌紫', 'zh-tw': '預設品牌紫', en: 'Default Brand Purple' },
            light: '#6f42c1',
            dark: '#a580f2',
            metaLight: '#fcfafd',
            metaDark: '#120d1d'
        },
        {
            key: 'ocean',
            name: { 'zh-cn': '晴空蓝韵', 'zh-tw': '晴空藍韻', en: 'Ocean Blue' },
            sub:  { 'zh-cn': '开源科技蓝', 'zh-tw': '開源科技藍', en: 'Tech Ocean Blue' },
            light: '#1d6ce0',
            dark: '#58a6ff',
            metaLight: '#f5f8fc',
            metaDark: '#0b1220'
        },
        {
            key: 'forest',
            name: { 'zh-cn': '竹影青松', 'zh-tw': '竹影青松', en: 'Forest Green' },
            sub:  { 'zh-cn': '清新护眼绿', 'zh-tw': '清新護眼綠', en: 'Eye-care Green' },
            light: '#1b8a5a',
            dark: '#4ad295',
            metaLight: '#f4faf7',
            metaDark: '#0c1713'
        },
        {
            key: 'amber',
            name: { 'zh-cn': '素墨暖纸', 'zh-tw': '素墨暖紙', en: 'Warm Amber' },
            sub:  { 'zh-cn': '书卷编辑风', 'zh-tw': '書卷編輯風', en: 'Editorial Warm Paper' },
            light: '#c46b1d',
            dark: '#e89c4c',
            metaLight: '#faf7f2',
            metaDark: '#171411'
        }
    ];

    var STYLE_MAP = {};
    for (var i = 0; i < STYLE_LIST.length; i++) {
        STYLE_MAP[STYLE_LIST[i].key] = STYLE_LIST[i];
    }

    var I18N = {
        'zh-cn': {
            title: '选择主题风格',
            hint: '均含明/暗双色',
            isDefault: '默认',
            reset: '跟随站点默认',
            toDark: '切暗色',
            toLight: '切亮色',
            toggleMode: '切换明暗模式',
            toggleStyle: '切换主题风格'
        },
        'zh-tw': {
            title: '選擇主題風格',
            hint: '均含明/暗雙色',
            isDefault: '預設',
            reset: '跟隨站點預設',
            toDark: '切暗色',
            toLight: '切亮色',
            toggleMode: '切換明暗模式',
            toggleStyle: '切換主題風格'
        },
        en: {
            title: 'Theme Style',
            hint: 'Light & Dark',
            isDefault: 'Default',
            reset: 'Follow site default',
            toDark: 'Dark',
            toLight: 'Light',
            toggleMode: 'Toggle light/dark mode',
            toggleStyle: 'Switch theme style'
        }
    };

    function getLangKey() {
        var lang = (document.documentElement.getAttribute('lang') || 'zh-cn').toLowerCase();
        return I18N[lang] ? lang : 'zh-cn';
    }

    function normalizeStyle(style) {
        if (!style) return '';
        var s = String(style).toLowerCase();
        if (LEGACY_MAP[s]) s = LEGACY_MAP[s];
        return STYLE_MAP[s] ? s : '';
    }

    function getCfg() {
        return window.__ZT_THEME_CFG__ || { defaultStyle: 'purple', cookieStyle: '', cookieLife: 0, webRoot: '/' };
    }

    function getMode() {
        return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    }

    function getStyle() {
        var s = normalizeStyle(document.documentElement.getAttribute('data-style'));
        if (s) return s;
        return normalizeStyle(getCfg().defaultStyle) || 'purple';
    }

    function writeStorage(key, val) {
        try {
            if (val === null) localStorage.removeItem(key);
            else localStorage.setItem(key, val);
        } catch (e) {}
    }

    function readStorage(key) {
        try { return localStorage.getItem(key); } catch (e) { return null; }
    }

    function writeThemeCookie(style) {
        var cfg = getCfg();
        var path = (window.config && window.config.webRoot) || cfg.webRoot || '/';
        var life = (window.config && window.config.cookieLife) || cfg.cookieLife || 0;
        var parts = ['theme=' + encodeURIComponent(style), 'path=' + path];
        if (life && typeof life === 'number') {
            var d = new Date();
            d.setTime(d.getTime() + life * 1000);
            parts.push('expires=' + d.toUTCString());
        } else if (life && typeof life === 'string') {
            parts.push('expires=' + life);
        }
        document.cookie = parts.join('; ');
    }

    function updateMetaColor(style, mode) {
        var info = STYLE_MAP[style] || STYLE_MAP.purple;
        var color = mode === 'dark' ? info.metaDark : info.metaLight;
        var meta = document.querySelector('meta[name="theme-color"]');
        if (meta && color) meta.setAttribute('content', color);
    }

    function getPalette() {
        var root = document.documentElement;
        var mode = getMode();
        var style = getStyle();
        var cs = window.getComputedStyle ? window.getComputedStyle(root) : null;
        var pick = function(name, fallback) {
            if (!cs) return fallback;
            var v = cs.getPropertyValue(name);
            return v ? v.trim() : fallback;
        };
        var info = STYLE_MAP[style] || STYLE_MAP.purple;
        return {
            style: style,
            mode: mode,
            isDark: mode === 'dark',
            primary: pick('--zt-primary', mode === 'dark' ? info.dark : info.light),
            primaryBtn: pick('--zt-primary-btn', info.light),
            primaryPale: pick('--zt-primary-pale', mode === 'dark' ? '#2a2042' : '#f3edf9'),
            pageBg: pick('--zt-page-bg', mode === 'dark' ? info.metaDark : info.metaLight),
            surfaceBg: pick('--zt-surface-bg', mode === 'dark' ? '#1c152b' : '#ffffff'),
            inputBg: pick('--zt-input-bg', mode === 'dark' ? '#161024' : '#ffffff'),
            textInk: pick('--zt-text-ink', mode === 'dark' ? '#f1ecf9' : '#2d2140'),
            textBody: pick('--zt-text-body', mode === 'dark' ? '#c9c0dc' : '#504a5e'),
            textMuted: pick('--zt-text-muted', mode === 'dark' ? '#a598c2' : '#6b5b8a'),
            link: pick('--zt-link', mode === 'dark' ? info.dark : info.light),
            borderSoft: pick('--zt-border-soft', mode === 'dark' ? '#30254a' : '#e5ddf0'),
            chartGrid: pick('--zt-chart-grid', mode === 'dark' ? '#2b2142' : '#ece7f4'),
            chartAxis: pick('--zt-chart-axis', mode === 'dark' ? '#a598c2' : '#6b5b8a'),
            chartRef: pick('--zt-chart-ref', mode === 'dark' ? '#5c4e7d' : '#c9bedb'),
            chartArea: pick('--zt-chart-area', mode === 'dark' ? 'rgba(165,128,242,.16)' : 'rgba(111,66,193,.10)'),
            tooltipBg: pick('--zt-chart-tooltip-bg', mode === 'dark' ? 'rgba(24,18,38,.96)' : 'rgba(45,33,64,.92)'),
            tooltipBorder: pick('--zt-chart-tooltip-border', mode === 'dark' ? '#413264' : '#4a2c82')
        };
    }

    function buildEditorCss(p) {
        return [
            'html, body { background-color: ' + p.inputBg + ' !important; color: ' + p.textBody + ' !important; }',
            'a { color: ' + p.link + ' !important; }',
            'table, td, th { border-color: ' + p.borderSoft + ' !important; color: ' + p.textBody + ' !important; }',
            'pre, code { background-color: ' + (p.isDark ? '#0f0a19' : '#f4f1f8') + ' !important; color: ' + p.textInk + ' !important; }',
            'blockquote { border-left: 3px solid ' + p.primary + ' !important; color: ' + p.textMuted + ' !important; }',
            '.kindeditor-ph { color: ' + p.textMuted + ' !important; }'
        ].join('\n');
    }

    function syncKindEditor(doc) {
        if (!doc || !doc.head) return;
        try {
            var p = getPalette();
            var id = 'zt-ke-theme';
            var styleEl = doc.getElementById(id);
            if (!styleEl) {
                styleEl = doc.createElement('style');
                styleEl.id = id;
                styleEl.type = 'text/css';
                doc.head.appendChild(styleEl);
            }
            var css = buildEditorCss(p);
            if (styleEl.styleSheet) styleEl.styleSheet.cssText = css;
            else styleEl.textContent = css;
        } catch (e) {}
    }

    function syncIframe(iframeEl) {
        if (!iframeEl) return;
        try {
            var doc = iframeEl.contentDocument || (iframeEl.contentWindow && iframeEl.contentWindow.document);
            if (!doc || !doc.documentElement) return;
            var mode = getMode();
            var style = getStyle();
            if (iframeEl.className && /ke-edit-iframe|ueditor/i.test(iframeEl.className)) {
                syncKindEditor(doc);
                return;
            }
            var root = doc.documentElement;
            if (root.getAttribute('data-theme') !== mode) root.setAttribute('data-theme', mode);
            if (root.getAttribute('data-style') !== style) root.setAttribute('data-style', style);
            if (iframeEl.contentWindow && iframeEl.contentWindow.ztTheme && iframeEl.contentWindow.ztTheme.syncAllIframes) {
                iframeEl.contentWindow.ztTheme.syncUI();
            }
            var meta = doc.querySelector('meta[name="theme-color"]');
            var info = STYLE_MAP[style] || STYLE_MAP.purple;
            if (meta) meta.setAttribute('content', mode === 'dark' ? info.metaDark : info.metaLight);
        } catch (e) {}
    }

    function syncAllIframes() {
        var iframes = document.getElementsByTagName('iframe');
        for (var idx = 0; idx < iframes.length; idx++) {
            syncIframe(iframes[idx]);
        }
        /* KindEditor 实例兜底 */
        if (window.KindEditor && window.KindEditor.instances) {
            var list = window.KindEditor.instances;
            for (var k = 0; k < list.length; k++) {
                try {
                    if (list[k] && list[k].edit && list[k].edit.doc) syncKindEditor(list[k].edit.doc);
                } catch (e) {}
            }
        }
    }

    var popoverEl = null;
    var activeAnchorBtn = null;

    function buildPopover() {
        if (popoverEl) return popoverEl;
        var langKey = getLangKey();
        var t = I18N[langKey];
        var defStyle = normalizeStyle(getCfg().defaultStyle) || 'purple';

        var el = document.createElement('div');
        el.className = 'wy-style-popover';
        el.setAttribute('role', 'menu');
        el.setAttribute('aria-label', t.title);

        var html = [];
        html.push('<div class="wy-style-popover-head"><strong>' + t.title + '</strong><span>' + t.hint + '</span></div>');
        for (var j = 0; j < STYLE_LIST.length; j++) {
            var item = STYLE_LIST[j];
            var badge = item.key === defStyle ? '<span class="wy-style-badge">' + t.isDefault + '</span>' : '';
            html.push(
                '<button type="button" class="wy-style-option" role="menuitemradio" data-zt-style="' + item.key + '">' +
                '<span class="wy-style-swatch" style="background:linear-gradient(135deg,' + item.light + ' 0% 50%,' + item.dark + ' 50% 100%)"></span>' +
                '<span class="wy-style-meta">' +
                '<span class="wy-style-name">' + item.name[langKey] + badge + '</span>' +
                '<span class="wy-style-sub">' + item.sub[langKey] + '</span>' +
                '</span>' +
                '<span class="wy-style-check" aria-hidden="true">' +
                '<svg viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 8.5 6.5 12 13 4.5"></polyline></svg>' +
                '</span>' +
                '</button>'
            );
        }
        html.push('<div class="wy-style-popover-foot"><button type="button" class="wy-style-reset" data-zt-reset="1">' + t.reset + '</button></div>');
        el.innerHTML = html.join('');

        el.addEventListener('click', function(ev) {
            var target = ev.target;
            while (target && target !== el) {
                if (target.getAttribute && target.getAttribute('data-zt-style')) {
                    ev.stopPropagation();
                    setStyle(target.getAttribute('data-zt-style'), true);
                    closePopover();
                    return;
                }
                if (target.getAttribute && target.getAttribute('data-zt-reset')) {
                    ev.stopPropagation();
                    resetStyle();
                    closePopover();
                    return;
                }
                target = target.parentNode;
            }
        });

        document.body.appendChild(el);
        popoverEl = el;
        return el;
    }

    function positionPopover(btn) {
        if (!popoverEl || !btn || !btn.getBoundingClientRect) return;
        var rect = btn.getBoundingClientRect();
        var vw = window.innerWidth || document.documentElement.clientWidth || 1024;
        var top = Math.round(rect.bottom + 8);
        var right = Math.max(10, Math.round(vw - rect.right));
        if (vw <= 640) {
            right = 10;
        }
        popoverEl.style.top = top + 'px';
        popoverEl.style.right = right + 'px';
        popoverEl.style.left = 'auto';
    }

    function openPopover(btn) {
        buildPopover();
        syncUI();
        activeAnchorBtn = btn;
        popoverEl.className = 'wy-style-popover is-open';
        positionPopover(btn);
    }

    function closePopover() {
        if (popoverEl) popoverEl.className = 'wy-style-popover';
        activeAnchorBtn = null;
    }

    function syncUI() {
        var mode = getMode();
        var style = getStyle();
        var info = STYLE_MAP[style] || STYLE_MAP.purple;
        var dotColor = mode === 'dark' ? info.dark : info.light;
        var langKey = getLangKey();
        var t = I18N[langKey];

        /* 同步顶栏 / 登录页模式按钮 */
        var modeBtns = document.querySelectorAll('.js-zt-mode-toggle');
        for (var m = 0; m < modeBtns.length; m++) {
            modeBtns[m].setAttribute('aria-pressed', mode === 'dark' ? 'true' : 'false');
            modeBtns[m].setAttribute('title', mode === 'dark' ? t.toLight : t.toDark);
            modeBtns[m].setAttribute('aria-label', t.toggleMode);
        }

        /* 同步顶栏 / 登录页风格按钮角标圆点 */
        var dots = document.querySelectorAll('.js-zt-style-toggle .wy-style-dot');
        for (var d = 0; d < dots.length; d++) {
            dots[d].style.backgroundColor = dotColor;
        }

        /* 同步弹层选中态 */
        if (popoverEl) {
            var opts = popoverEl.querySelectorAll('.wy-style-option');
            for (var o = 0; o < opts.length; o++) {
                var isAct = opts[o].getAttribute('data-zt-style') === style;
                opts[o].className = 'wy-style-option' + (isAct ? ' is-active' : '');
                opts[o].setAttribute('aria-checked', isAct ? 'true' : 'false');
            }
        }
    }

    function dispatchChange() {
        var detail = { style: getStyle(), mode: getMode(), isDark: getMode() === 'dark' };
        if (window.jQuery) {
            window.jQuery.themeColor = null;
            window.jQuery(document).trigger('zt:themechange', [detail]);
        }
        try {
            var evt;
            if (typeof window.CustomEvent === 'function') {
                evt = new CustomEvent('zt:themechange', { detail: detail });
            } else {
                evt = document.createEvent('CustomEvent');
                evt.initCustomEvent('zt:themechange', true, true, detail);
            }
            document.dispatchEvent(evt);
        } catch (e) {}
    }

    function setMode(mode, persist) {
        var next = mode === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', next);
        if (persist !== false) writeStorage('wenyin-theme', next);
        updateMetaColor(getStyle(), next);
        syncUI();
        syncAllIframes();
        dispatchChange();
    }

    function toggleMode() {
        setMode(getMode() === 'dark' ? 'light' : 'dark', true);
    }

    function setStyle(style, persist) {
        var next = normalizeStyle(style) || normalizeStyle(getCfg().defaultStyle) || 'purple';
        document.documentElement.setAttribute('data-style', next);
        if (persist !== false) {
            writeStorage('wenyin-style', next);
            writeThemeCookie(next);
            if (window.jQuery && window.jQuery.ajaxSendScore) {
                try { window.jQuery.ajaxSendScore('selectTheme'); } catch (e) {}
            }
        }
        updateMetaColor(next, getMode());
        syncUI();
        syncAllIframes();
        dispatchChange();
    }

    function resetStyle() {
        writeStorage('wenyin-style', null);
        var def = normalizeStyle(getCfg().defaultStyle) || 'purple';
        document.documentElement.setAttribute('data-style', def);
        writeThemeCookie(def);
        updateMetaColor(def, getMode());
        syncUI();
        syncAllIframes();
        dispatchChange();
    }

    /* 暴露全局 API 与兼容旧 selectTheme() */
    window.ztTheme = {
        styles: STYLE_LIST,
        getMode: getMode,
        setMode: setMode,
        toggleMode: toggleMode,
        getStyle: getStyle,
        setStyle: setStyle,
        resetStyle: resetStyle,
        getPalette: getPalette,
        syncUI: syncUI,
        syncIframe: syncIframe,
        syncAllIframes: syncAllIframes,
        syncKindEditor: syncKindEditor
    };

    window.selectTheme = function(theme) {
        setStyle(theme, true);
    };
    if (window.jQuery) {
        window.jQuery.selectTheme = window.selectTheme;
    }

    /* 事件委托：按钮点击、外点关闭、ESC 关闭、窗口 resize 重新定位 */
    function bindGlobalEvents() {
        document.addEventListener('click', function(ev) {
            var node = ev.target;
            while (node && node !== document) {
                if (node.classList && node.classList.contains('js-zt-mode-toggle')) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    toggleMode();
                    return;
                }
                if (node.classList && node.classList.contains('js-zt-style-toggle')) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    if (popoverEl && popoverEl.className.indexOf('is-open') >= 0 && activeAnchorBtn === node) {
                        closePopover();
                    } else {
                        openPopover(node);
                    }
                    return;
                }
                if (popoverEl && node === popoverEl) {
                    return;
                }
                node = node.parentNode;
            }
            closePopover();
        });

        document.addEventListener('keydown', function(ev) {
            if ((ev.key === 'Escape' || ev.keyCode === 27) && popoverEl && popoverEl.className.indexOf('is-open') >= 0) {
                closePopover();
            }
        });

        window.addEventListener('resize', function() {
            if (popoverEl && popoverEl.className.indexOf('is-open') >= 0 && activeAnchorBtn) {
                positionPopover(activeAnchorBtn);
            }
        });

        /* 系统明暗变化实时跟随（仅在用户未手动锁定时） */
        if (window.matchMedia) {
            var mq = window.matchMedia('(prefers-color-scheme: dark)');
            var onSystemChange = function(e) {
                var saved = readStorage('wenyin-theme');
                if (saved === 'dark' || saved === 'light') return;
                setMode(e.matches ? 'dark' : 'light', false);
            };
            if (mq.addEventListener) mq.addEventListener('change', onSystemChange);
            else if (mq.addListener) mq.addListener(onSystemChange);
        }

        /* 监听动态插入的 Modal iframe 与编辑器 iframe，加载后自动同步主题 */
        if (window.MutationObserver && document.body) {
            var mo = new MutationObserver(function(mutations) {
                for (var r = 0; r < mutations.length; r++) {
                    var added = mutations[r].addedNodes;
                    if (!added) continue;
                    for (var c = 0; c < added.length; c++) {
                        var el = added[c];
                        if (!el || el.nodeType !== 1) continue;
                        if (el.tagName === 'IFRAME') {
                            el.addEventListener('load', function() { syncIframe(this); });
                            syncIframe(el);
                        } else if (el.getElementsByTagName) {
                            var sub = el.getElementsByTagName('iframe');
                            for (var z = 0; z < sub.length; z++) {
                                sub[z].addEventListener('load', function() { syncIframe(this); });
                                syncIframe(sub[z]);
                            }
                        }
                    }
                }
            });
            mo.observe(document.body, { childList: true, subtree: true });
        }
    }

    function init() {
        /* 兼容 jQuery.selectTheme 覆盖 */
        if (window.jQuery) window.jQuery.selectTheme = window.selectTheme;
        syncUI();
        syncAllIframes();
        bindGlobalEvents();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})(window, document);
