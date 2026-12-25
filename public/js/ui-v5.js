/* ==========================================================================
   ui-v5.js  ชุดใช้ง่าย v5 (namespace: UX)
   ไม่พึ่งไลบรารี ใช้ไฟล์เดียวกันได้ทั้ง Laravel และ GAS (แปลงเป็น js_ux.html ด้วย tools/make_gas.py)
   กติกาของไฟล์นี้: ES5, ไม่ใช้ template literal, แท็กปิดในสตริงเขียน \x3c/ เสมอ, ไม่แตะ location.hash
   คู่มือใช้งานทุกฟังก์ชัน: reference/docs/ux-api.md
   ========================================================================== */
(function (w, d) {
    'use strict';
    var UX = w.UX = w.UX || {};
    UX.version = '5.0.0';
    var cfg = UX.cfg = {
        app: 'app', color: '', menu: [], actions: [], find: null,
        userColor: true, /* false = ไม่ให้ผู้ใช้เปลี่ยนสีหลักเอง (สีมาจากหน้าตั้งค่าของระบบ) */
        go: function (t) { w.location.href = t; },
        can: function () { return true; }
    };

    /* ================= 1. ตัวช่วย ================= */
    var root = d.documentElement;
    function $(s, r) { return (r || d).querySelector(s); }
    function $$(s, r) { return Array.prototype.slice.call((r || d).querySelectorAll(s)); }
    var esc = UX.esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
    function make(html) { var t = d.createElement('div'); t.innerHTML = html; return t.firstElementChild; }
    function ico(n) { return '<i class="bi bi-' + esc(n) + '" aria-hidden="true">\x3c/i>'; }
    function small() { return w.innerWidth < 768; }
    function later(fn, ms) { var t; return function () { var a = arguments, s = this; clearTimeout(t); t = setTimeout(function () { fn.apply(s, a); }, ms); }; }
    /* ฟอนต์มาทีหลัง ความกว้างข้อความเปลี่ยน ต้องวัดใหม่หนึ่งครั้ง */
    function fonts(fn) { if (d.fonts && d.fonts.status !== 'loaded' && d.fonts.ready) d.fonts.ready.then(fn); }
    var calm = function () { return w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches; };
    var num = UX.num = function (n, dg) { return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: dg || 0, maximumFractionDigits: dg || 0 }); };
    UX.short = function (v) { var a = Math.abs(v); return a >= 1e6 ? (v / 1e6).toFixed(a % 1e6 && a < 1e7 ? 1 : 0) + 'M' : a >= 1e4 ? Math.round(v / 1e3) + 'K' : num(v); };

    /* เก็บค่าในเครื่อง: บางเบราว์เซอร์/iframe ปิด localStorage ให้ถอยไปใช้หน่วยความจำ */
    var mem = {};
    var store = UX.store = {
        k: function (k) { return 'ux:' + cfg.app + ':' + k; },
        get: function (k, def) { try { var v = w.localStorage.getItem(store.k(k)); return v == null ? (k in mem ? mem[k] : def) : JSON.parse(v); } catch (e) { return k in mem ? mem[k] : def; } },
        set: function (k, v) { mem[k] = v; try { w.localStorage.setItem(store.k(k), JSON.stringify(v)); } catch (e) { /* ใช้หน่วยความจำแทน */ } },
        del: function (k) { delete mem[k]; try { w.localStorage.removeItem(store.k(k)); } catch (e) { /* ไม่มีอะไรให้ลบ */ } }
    };

    /* ================= 2. สีหลัก (สูตรเดียวกับ Theme.php) ================= */
    function rgb(h) { h = h.replace('#', ''); return [parseInt(h.slice(0, 2), 16), parseInt(h.slice(2, 4), 16), parseInt(h.slice(4, 6), 16)]; }
    function hex(a) { return '#' + a.map(function (x) { return ('0' + Math.round(Math.max(0, Math.min(255, x))).toString(16)).slice(-2); }).join('').toUpperCase(); }
    function mix(a, b, t) { var x = rgb(a), y = rgb(b); return hex([0, 1, 2].map(function (i) { return x[i] + (y[i] - x[i]) * t; })); }
    function lum(h) { var c = rgb(h).map(function (v) { v /= 255; return v <= 0.04045 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }); return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2]; }
    UX.contrast = function (a, b) { var x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); };
    function hue(h, deg) {
        var c = rgb(h).map(function (v) { return v / 255; }), r = c[0], g = c[1], b = c[2], mx = Math.max(r, g, b), mn = Math.min(r, g, b), l = (mx + mn) / 2, dl = mx - mn;
        if (!dl) return h;
        var s = dl / (1 - Math.abs(2 * l - 1)), H = mx === r ? 60 * (((g - b) / dl) % 6) : mx === g ? 60 * ((b - r) / dl + 2) : 60 * ((r - g) / dl + 4);
        H = (H + deg + 720) % 360;
        var C = (1 - Math.abs(2 * l - 1)) * s, X = C * (1 - Math.abs((H / 60) % 2 - 1)), m = l - C / 2;
        var q = H < 60 ? [C, X, 0] : H < 120 ? [X, C, 0] : H < 180 ? [0, C, X] : H < 240 ? [0, X, C] : H < 300 ? [X, 0, C] : [C, 0, X];
        return hex(q.map(function (v) { return (v + m) * 255; }));
    }
    UX.PRESETS = [['ส้ม', '#F26522'], ['น้ำเงินสด', '#1F6FEB'], ['กรมท่า', '#17427C'], ['คราม', '#4F46E5'], ['ม่วง', '#7C3AED'], ['ชมพู', '#DB2777'], ['แดง', '#C8102E'], ['เขียวน้ำทะเล', '#0D9488'], ['เขียว', '#15803D'], ['ทอง', '#B7791F'], ['น้ำตาล', '#8B5A2B'], ['น้ำเงินเหล็ก', '#2F5C94']];
    UX.tokens = function (h) {
        h = /^#[0-9a-f]{6}$/i.test(h || '') ? h.toUpperCase() : '#F26522';
        var btn = h, n = 0; while (UX.contrast(btn, '#FFFFFF') < 4.5 && n++ < 30) btn = mix(btn, '#000000', 0.05);
        var c = rgb(h).join(', ');
        var t = {
            '--sb-primary': h, '--sb-primary-btn': btn, '--sb-primary-600': mix(h, '#000000', 0.10), '--sb-primary-700': mix(btn, '#000000', btn === h ? 0.27 : 0.14),
            '--sb-primary-50': mix(h, '#FFFFFF', 0.93), '--sb-primary-100': mix(h, '#FFFFFF', 0.86), '--sb-primary-200': mix(h, '#FFFFFF', 0.72),
            '--sb-primary-rgb': c, '--bs-primary-rgb': c, '--sb-grad-from': mix(hue(h, 12), '#FFFFFF', 0.22), '--sb-grad-to': mix(h, '#000000', 0.04)
        };
        if (h === '#F26522') { t['--sb-primary-600'] = '#D9530F'; t['--sb-primary-700'] = '#B0430C'; t['--sb-primary-50'] = '#FEF3ED'; t['--sb-primary-100'] = '#FDE6DA'; t['--sb-primary-200'] = '#FBCCB5'; t['--sb-grad-from'] = '#FF9A4D'; t['--sb-grad-to'] = '#EF5B1C'; }
        return t;
    };
    UX.theme = function (h) {
        var t = UX.tokens(h), el = d.getElementById('theme-vars');
        if (!el) { el = d.createElement('style'); el.id = 'theme-vars'; d.head.appendChild(el); }
        el.textContent = ':root{' + Object.keys(t).map(function (k) { return k + ':' + t[k]; }).join(';') + '}';
        var m = $('meta[name="theme-color"]'); if (m) m.setAttribute('content', t['--sb-primary']);
        cfg.color = t['--sb-primary'];
    };

    /* ================= 3. การแสดงผล: มืด/สว่าง ขนาดตัวอักษร ความแน่น โหมดง่าย ================= */
    var P0 = { theme: 'light', size: 'md', density: 'cozy', easy: 0, color: '' };
    var prefs = UX.prefs = {
        get: function () { var p = store.get('prefs', {}), o = {}; for (var k in P0) o[k] = p && p[k] != null ? p[k] : P0[k]; return o; },
        set: function (part) { var p = prefs.get(); for (var k in part) p[k] = part[k]; store.set('prefs', p); prefs.apply(); return p; },
        isDark: function () { return root.getAttribute('data-bs-theme') === 'dark'; },
        apply: function () {
            var p = prefs.get(), dark = p.theme === 'dark' || (p.theme === 'auto' && w.matchMedia && w.matchMedia('(prefers-color-scheme: dark)').matches);
            root.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
            root.setAttribute('data-ux-size', p.easy && p.size === 'md' ? 'lg' : p.size);
            root.setAttribute('data-ux-density', p.density);
            if (p.easy) root.setAttribute('data-ux-easy', '1'); else root.removeAttribute('data-ux-easy');
            if (p.color) UX.theme(p.color);
            $$('.ui-kpis').forEach(function (g) { if (UX.fit) UX.fit(g); }); d.dispatchEvent(new CustomEvent('ux:prefs', { detail: p }));
        },
        html: function (o) {
            var p = prefs.get(), seg = function (k, list) { return '<div class="ux-segbtn" role="group" data-pk="' + k + '">' + list.map(function (x) { return '<button type="button" data-pv="' + x[0] + '" class="' + (String(p[k]) === x[0] ? 'is-on' : '') + '" aria-pressed="' + (String(p[k]) === x[0]) + '">' + x[1] + '\x3c/button>'; }).join('') + '\x3c/div>'; };
            var cur = (p.color || cfg.color || '').toUpperCase();
            return '<div class="ux-prefs">'
                + '<div class="g"><span>ความสว่างหน้าจอ\x3c/span>' + seg('theme', [['light', ico('sun') + 'สว่าง'], ['dark', ico('moon-stars') + 'มืด'], ['auto', ico('circle-half') + 'ตามเครื่อง']]) + '\x3c/div>'
                + '<div class="g"><span>ขนาดตัวอักษร\x3c/span>' + seg('size', [['md', 'ปกติ'], ['lg', '<span style="font-size:1.1em">ใหญ่\x3c/span>'], ['xl', '<span style="font-size:1.25em">ใหญ่มาก\x3c/span>']]) + '\x3c/div>'
                + '<div class="g"><span>ความแน่นของตาราง\x3c/span>' + seg('density', [['cozy', ico('view-list') + 'โปร่ง'], ['compact', ico('list') + 'แน่น']]) + '\x3c/div>'
                + (o && o.color === false ? '' : '<div class="g"><span>สีหลัก\x3c/span><div class="ux-swatches">' + UX.PRESETS.map(function (c) { var t = UX.tokens(c[1]); return '<button type="button" data-pc="' + c[1] + '" style="--a:' + t['--sb-grad-from'] + ';--b:' + t['--sb-grad-to'] + '" class="' + (cur === c[1] ? 'is-on' : '') + '" title="' + c[0] + '" aria-label="สี' + c[0] + '">' + ico('check-lg') + '\x3c/button>'; }).join('') + '\x3c/div>\x3c/div>')
                + '<button type="button" class="ux-switch" role="switch" aria-checked="' + !!p.easy + '" data-peasy><span>โหมดง่าย<small>ปุ่มใหญ่ ตัวหนังสือใหญ่ เห็นเฉพาะงานที่ใช้บ่อย\x3c/small>\x3c/span><span class="tg">\x3c/span>\x3c/button>\x3c/div>';
        },
        bind: function (box, o) {
            box.addEventListener('click', function (ev) {
                var b = ev.target.closest('[data-pv],[data-pc],[data-peasy]'); if (!b) return;
                if (b.hasAttribute('data-peasy')) prefs.set({ easy: prefs.get().easy ? 0 : 1 });
                else if (b.hasAttribute('data-pc')) { UX.theme(b.getAttribute('data-pc')); prefs.set({ color: b.getAttribute('data-pc') }); }
                else { var part = {}; part[b.parentNode.getAttribute('data-pk')] = b.getAttribute('data-pv'); prefs.set(part); }
                var host = $('.ux-prefs', box); if (host) host.outerHTML = prefs.html(o);
            });
        },
        open: function (anchor, o) { if (!o && cfg.userColor === false) o = { color: false }; var L = UX.pop(anchor, prefs.html(o), { title: 'การแสดงผล', icon: 'sliders2', align: 'end' }); prefs.bind(L.el, o); return L; }
    };
    if (w.matchMedia) { try { w.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () { if (prefs.get().theme === 'auto') prefs.apply(); }); } catch (e) { /* เบราว์เซอร์เก่า */ } }

    /* ================= 4. ชั้นลอย ================= */
    var stack = [];
    function focusables(el) { return $$('a[href],button:not([disabled]),input:not([disabled]):not([type=hidden]),select:not([disabled]),textarea:not([disabled]),[tabindex="0"]', el).filter(function (x) { return x.offsetParent !== null || x === d.activeElement; }); }
    function layer(el, o) {
        o = o || {};
        var back = d.activeElement, scrim = make('<div class="ux-scrim' + (o.clear ? ' is-clear' : '') + '">\x3c/div>'), done = false;
        var z = 1090 + stack.length * 12; scrim.style.zIndex = z; el.style.zIndex = z + 5;
        d.body.appendChild(scrim); d.body.appendChild(el);
        if (o.lock) { root.style.overflow = 'hidden'; }
        var L = {
            el: el,
            close: function (val) {
                if (done) return; done = true;
                stack.splice(stack.indexOf(L), 1);
                el.classList.remove('is-on'); scrim.classList.remove('is-on');
                if (!stack.some(function (x) { return x.lock; })) root.style.overflow = '';
                setTimeout(function () { el.remove(); scrim.remove(); }, calm() ? 0 : 240);
                if (back && back.focus && d.contains(back)) back.focus({ preventScroll: true });
                if (o.onClose) o.onClose(val);
            },
            lock: !!o.lock, must: !!o.must
        };
        scrim.addEventListener('click', function () { if (!o.must) L.close(); });
        /* Bootstrap modal ดึงโฟกัสกลับเมื่อโฟกัสอยู่นอก modal ชั้นลอยนี้อยู่นอก modal จึงต้องกันไว้ ไม่งั้นพิมพ์ในแผ่นล่างไม่ได้ */
        el.addEventListener('focusin', function (ev) { ev.stopPropagation(); });
        el.addEventListener('keydown', function (ev) {
            if (ev.key !== 'Tab') return;
            var f = focusables(el); if (!f.length) return;
            if (ev.shiftKey && d.activeElement === f[0]) { ev.preventDefault(); f[f.length - 1].focus(); }
            else if (!ev.shiftKey && d.activeElement === f[f.length - 1]) { ev.preventDefault(); f[0].focus(); }
        });
        stack.push(L);
        void el.offsetWidth;
        el.classList.add('is-on'); scrim.classList.add('is-on');
        if (o.focus !== false) { var t = typeof o.focus === 'string' ? $(o.focus, el) : focusables(el)[0]; if (t) t.focus({ preventScroll: true }); else { el.tabIndex = -1; el.focus({ preventScroll: true }); } }
        return L;
    }
    w.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && stack.length) { ev.stopPropagation(); ev.preventDefault(); var L = stack[stack.length - 1]; if (!L.must) L.close(); }
    }, true);

    /* ลากแผ่นล่างลงเพื่อปิด */
    function dragClose(el, L) {
        var y0 = null, dy = 0;
        el.addEventListener('touchstart', function (e) { y0 = el.scrollTop <= 0 && e.touches[0].clientY - el.getBoundingClientRect().top < 60 ? e.touches[0].clientY : null; dy = 0; }, { passive: true });
        el.addEventListener('touchmove', function (e) { if (y0 == null) return; dy = Math.max(0, e.touches[0].clientY - y0); el.style.transition = 'none'; el.style.transform = 'translateY(' + dy + 'px)'; }, { passive: true });
        el.addEventListener('touchend', function () { if (y0 == null) return; el.style.transition = ''; el.style.transform = ''; if (dy > 90) L.close(); y0 = null; });
    }

    /** กล่องลอยข้างปุ่ม บนมือถือกลายเป็นแผ่นล่างเอง */
    UX.pop = function (anchor, html, o) {
        o = o || {};
        var sheet = small() && !o.noSheet, el = make('<div class="ux-pop ' + (sheet ? 'is-sheet ' : '') + (o.cls || '') + '" role="dialog" aria-label="' + esc(o.title || 'ตัวเลือก') + '">' + (o.title ? '<h3>' + (o.icon ? ico(o.icon) : '') + esc(o.title) + '\x3c/h3>' : '') + '\x3c/div>');
        if (typeof html === 'string') el.insertAdjacentHTML('beforeend', html); else el.appendChild(html);
        var L = layer(el, { clear: !sheet, lock: sheet, onClose: function (v) { if (anchor && anchor.setAttribute) anchor.setAttribute('aria-expanded', 'false'); if (o.onClose) o.onClose(v); }, focus: o.focus });
        if (anchor && anchor.setAttribute) anchor.setAttribute('aria-expanded', 'true');
        if (sheet) { dragClose(el, L); return L; }
        var r = anchor.getBoundingClientRect(), W = el.offsetWidth, H = el.offsetHeight, x = o.align === 'end' ? r.right - W : r.left, y = r.bottom + 8;
        if (y + H > w.innerHeight - 10) y = r.top - H - 8 > 10 ? r.top - H - 8 : Math.max(10, w.innerHeight - H - 10);
        el.style.left = Math.max(10, Math.min(x, w.innerWidth - W - 10)) + 'px'; el.style.top = y + 'px';
        return L;
    };
    /** เมนูคำสั่ง items: [{label, icon, hint, tone, run}] หรือ '-' เป็นเส้นคั่น */
    UX.menu = function (anchor, items, o) {
        var html = '<div role="menu">' + items.map(function (it, i) { return it === '-' ? '<div class="ux-sep">\x3c/div>' : '<button type="button" role="menuitem" class="ux-mi ' + (it.tone ? 't-' + it.tone : '') + '" data-i="' + i + '">' + ico(it.icon || 'dot') + '<span>' + esc(it.label) + '\x3c/span>' + (it.hint ? '<small>' + esc(it.hint) + '\x3c/small>' : '<span>\x3c/span>') + '\x3c/button>'; }).join('') + '\x3c/div>';
        var L = UX.pop(anchor, html, { cls: 'is-menu', align: (o && o.align) || 'end', title: o && o.title });
        L.el.addEventListener('click', function (ev) { var b = ev.target.closest('[data-i]'); if (!b) return; L.close(); var it = items[+b.getAttribute('data-i')]; if (it.run) it.run(); else if (it.go) cfg.go(it.go); });
        L.el.addEventListener('keydown', function (ev) {
            if (ev.key !== 'ArrowDown' && ev.key !== 'ArrowUp') return; ev.preventDefault();
            var f = $$('.ux-mi', L.el), i = f.indexOf(d.activeElement); f[(i + (ev.key === 'ArrowDown' ? 1 : -1) + f.length) % f.length].focus();
        });
        return L;
    };

    /** แผงขวา .ui-panel บนจอเล็กเป็นแผ่นล่าง: UX.panel(true) เปิด UX.panel(false) ปิด (จอใหญ่ไม่ทำอะไร) */
    UX.panel = function (on, host) {
        var p = $('.ui-panel', host), b = $('.ui-panel-backdrop'); if (!p) return;
        if (!b) { b = make('<div class="ui-panel-backdrop">\x3c/div>'); d.body.appendChild(b); }
        on = !!on && w.innerWidth < 1200; if (!on && !p.classList.contains('is-open')) return;
        p.classList.toggle('is-open', on); b.classList.toggle('is-open', on); root.style.overflow = on ? 'hidden' : '';
    };
    d.addEventListener('click', function (ev) { if (ev.target.classList && ev.target.classList.contains('ui-panel-backdrop') || (ev.target.closest && ev.target.closest('.ui-panel-close'))) UX.panel(false); });
    d.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') UX.panel(false); });

    /* แท็บในแผงหรือการ์ด: <div data-tabs> มีปุ่ม [data-tab="0"] และเนื้อหา [data-tabp="0"] */
    d.addEventListener('click', function (ev) { var b = ev.target.closest('[data-tab]'); if (!b) return; var h = b.closest('[data-tabs]'), i = b.getAttribute('data-tab'); $$('[data-tab]', h).forEach(function (x) { var on = x === b; x.classList.toggle('is-active', on); x.setAttribute('aria-selected', on); }); $$('[data-tabp]', h).forEach(function (x) { x.hidden = x.getAttribute('data-tabp') !== i; }); });

    /* ================= 5. แจ้งผล เลิกทำ ยืนยัน ทำอะไรต่อ ================= */
    function snackHost() { var h = $('.ux-snacks'); if (!h) { h = make('<div class="ux-snacks" aria-live="polite">\x3c/div>'); d.body.appendChild(h); } return h; }
    /** UX.toast('บันทึกแล้ว') หรือ UX.toast('ลบแล้ว', {action:{label:'เลิกทำ', run:fn}, ms:6000}) */
    UX.toast = function (msg, o) {
        o = o || {};
        var tone = o.tone || 'success', ms = o.ms || (o.action ? 6000 : tone === 'danger' ? 6000 : 3200), gone = false;
        var el = make('<div class="ux-snack t-' + tone + '" role="' + (tone === 'danger' ? 'alert' : 'status') + '" style="--ms:' + ms + 'ms">' + ico(o.icon || { success: 'check-circle-fill', danger: 'exclamation-circle-fill', info: 'info-circle-fill' }[tone]) + '<p>\x3c/p>' + (o.action ? '<button type="button"><svg class="ring" viewBox="0 0 18 18"><circle cx="9" cy="9" r="7"/>\x3c/svg>' + esc(o.action.label) + '\x3c/button>' : '') + '\x3c/div>');
        $('p', el).textContent = msg;
        var host = snackHost(); if (tone !== 'danger') $$('.t-danger', host).forEach(function (x) { x.remove(); }); while (host.children.length > 2) host.firstElementChild.remove();
        host.appendChild(el); void el.offsetWidth; el.classList.add('is-on');
        function hide(by) { if (gone) return; gone = true; clearTimeout(t); el.classList.remove('is-on'); setTimeout(function () { el.remove(); }, 220); if (o.onHide) o.onHide(by); }
        var t = setTimeout(function () { hide('time'); }, ms);
        if (o.action) $('button', el).addEventListener('click', function () { hide('action'); o.action.run(); });
        return { hide: hide };
    };
    /** ลบ/ย้าย/เปลี่ยนสถานะที่ย้อนได้: ทำทันทีแล้วให้กดเลิกทำ แทนการถามยืนยัน */
    UX.undo = function (msg, back, o) { o = o || {}; return UX.toast(msg, { icon: o.icon || 'trash3', ms: o.ms || 6000, action: { label: 'เลิกทำ', run: function () { back(); UX.toast(o.done || 'คืนกลับแล้ว', { icon: 'arrow-counterclockwise' }); } }, onHide: function (by) { if (by !== 'action' && o.commit) o.commit(); } }); };

    /** ยืนยันเรื่องที่ย้อนไม่ได้ คืน Promise<boolean> */
    UX.confirm = function (title, o) {
        o = o || {}; var tone = o.tone || 'danger';
        return new Promise(function (ok) {
            var yes = false, el = make('<div class="ux-dlg" role="alertdialog" aria-modal="true" aria-label="' + esc(title) + '"><div class="big t-' + tone + '">' + ico(o.icon || (tone === 'danger' ? 'trash3' : 'question-lg')) + '\x3c/div><h2>' + esc(title) + '\x3c/h2>' + (o.text ? '<p>' + esc(o.text) + '\x3c/p>' : '') + '<div class="ux-dlg-act"><button type="button" class="btn btn-light" data-no>' + esc(o.no || 'ยกเลิก') + '\x3c/button><button type="button" class="btn btn-' + (tone === 'danger' ? 'danger' : 'primary') + '" data-yes>' + esc(o.yes || 'ยืนยัน') + '\x3c/button>\x3c/div>\x3c/div>');
            var L = layer(el, { lock: true, focus: '[data-no]', onClose: function () { ok(yes); } });
            $('[data-no]', el).onclick = function () { L.close(); }; $('[data-yes]', el).onclick = function () { yes = true; L.close(); };
        });
    };
    /** หลังบันทึกสำเร็จ: เสนอขั้นต่อไป actions: [{label, sub, icon, run}] */
    UX.next = function (o) {
        var el = make('<div class="ux-dlg" role="dialog" aria-modal="true" aria-label="' + esc(o.title) + '"><div class="big t-success"><svg width="38" height="38" viewBox="0 0 38 38" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path class="ux-tick" d="M9 20l7 7 13-15"/>\x3c/svg>\x3c/div><h2>' + esc(o.title) + '\x3c/h2>' + (o.text ? '<p>' + esc(o.text) + '\x3c/p>' : '') + '<div class="ux-dlg-next">' + (o.actions || []).map(function (a, i) { return '<button type="button" data-i="' + i + '"><span class="ti">' + ico(a.icon) + '\x3c/span><span>' + esc(a.label) + (a.sub ? '<small>' + esc(a.sub) + '\x3c/small>' : '') + '\x3c/span>' + ico('chevron-right') + '\x3c/button>'; }).join('') + '\x3c/div><div class="ux-dlg-act"><button type="button" class="btn btn-ghost" data-x>' + esc(o.close || 'ปิด') + '\x3c/button>\x3c/div>\x3c/div>');
        var L = layer(el, { lock: true, onClose: o.onClose });
        el.addEventListener('click', function (ev) { var b = ev.target.closest('[data-i],[data-x]'); if (!b) return; L.close(b.hasAttribute('data-i') ? 'act' : ''); if (b.hasAttribute('data-i')) { var a = o.actions[+b.getAttribute('data-i')]; if (a.run) a.run(); else if (a.go) cfg.go(a.go); } });
        return L;
    };

    /* ================= 6. แป้นพิมพ์ไทย/อังกฤษ ================= */
    var EN = "1234567890-=qwertyuiop[]\\asdfghjkl;'zxcvbnm,./!@#$%^&*()_+QWERTYUIOP{}|ASDFGHJKL:\"ZXCVBNM<>?`~";
    var TH = "ๅ/-ภถุึคตจขชๆไำพะัีรนยบลฃฟหกดเ้่าสวงผปแอิืทมใฝ+๑๒๓๔ู฿๕๖๗๘๙๐\"ฎฑธํ๊ณฯญฐ,ฅฤฆฏโฌ็๋ษศซ.()ฉฮฺ์?ฒฬฦ_%";
    function conv(s, a, b) { return String(s).split('').map(function (c) { var i = a.indexOf(c); return i < 0 ? c : b.charAt(i); }).join(''); }
    var kb = UX.kb = {
        toTh: function (s) { return conv(s, EN, TH); }, toEn: function (s) { return conv(s, TH, EN); },
        isThai: function (s) { return /[\u0E00-\u0E7F]/.test(s); },
        /** ช่องที่ต้องเป็นอังกฤษ (ชื่อผู้ใช้ อีเมล รหัส): เตือนเมื่อลืมเปลี่ยนภาษา พร้อมปุ่มแปลงให้ / ช่องรหัสผ่านเตือน Caps Lock */
        watch: function (input) {
            if (input._uxkb) return; input._uxkb = 1;
            var pass = input.type === 'password', hint = make('<div class="ux-kbhint" role="status" hidden>\x3c/div>'), box = input.closest('.ux-affix') || input;
            box.parentNode.insertBefore(hint, box.nextSibling);
            function show(html) { hint.innerHTML = html || ''; hint.hidden = !html; }
            input.addEventListener('input', function () { if (kb.isThai(input.value)) show(ico('keyboard') + '<span>แป้นพิมพ์เป็นภาษาไทยอยู่\x3c/span><button type="button">แปลงเป็นอังกฤษ\x3c/button>'); else show(''); });
            hint.addEventListener('click', function (ev) { if (ev.target.tagName !== 'BUTTON') return; input.value = kb.toEn(input.value); show(''); input.dispatchEvent(new Event('input', { bubbles: true })); input.focus(); });
            if (pass) input.addEventListener('keyup', function (ev) { if (ev.getModifierState && !kb.isThai(input.value)) show(ev.getModifierState('CapsLock') ? ico('capslock') + '<span>Caps Lock เปิดอยู่\x3c/span>' : ''); });
        }
    };

    /* ================= 7. ค้นหาและสั่งงาน (Ctrl K) ================= */
    function norm(s) { return String(s || '').toLowerCase().replace(/[\s\u200b\-]+/g, ''); }
    function bare(s) { return s.replace(/[\u0E47-\u0E4E]/g, ''); }
    function score(it, q) {
        if (!q) return 1;
        var L = norm(it.label), i = L.indexOf(q); if (i === 0) return 100; if (i > 0) return 80 - Math.min(i, 30);
        var K = norm([it.kw, it.group, it.sub].join(' ')); if (K.indexOf(q) !== -1) return 45;
        var b = bare(q); return b.length > 1 && bare(L + K).indexOf(b) !== -1 ? 25 : 0;
    }
    function mark(label, q) { var i = q ? String(label).toLowerCase().indexOf(String(q).trim().toLowerCase()) : -1; return i < 0 || !q.trim() ? esc(label) : esc(label.slice(0, i)) + '<mark>' + esc(label.slice(i, i + q.trim().length)) + '\x3c/mark>' + esc(label.slice(i + q.trim().length)); }
    UX.search = function (list, raw) {
        var q = norm(raw), pickBy = function (key) { return list.map(function (it) { return { it: it, s: score(it, key) }; }).filter(function (x) { return x.s; }).sort(function (a, b) { return b.s - a.s; }).map(function (x) { return x.it; }); };
        var hit = pickBy(q), fixed = '';
        if (!hit.length && q.length > 1) { var alt = kb.isThai(raw) ? kb.toEn(raw) : kb.toTh(raw), h2 = pickBy(norm(alt)); if (h2.length) { hit = h2; fixed = alt; } }
        return { rows: hit, fixed: fixed };
    };
    var pal = null;
    UX.palette = function (q0) {
        if (pal) return pal;
        var el = make('<div class="ux-pal" role="dialog" aria-modal="true" aria-label="ค้นหาและสั่งงาน"><div class="ux-pal-in">' + ico('search') + '<input type="text" autocomplete="off" spellcheck="false" enterkeyhint="go" placeholder="พิมพ์ชื่อเมนู คำสั่ง หรือข้อมูลที่ต้องการ" aria-label="คำค้นหา"><button type="button" data-x>ปิด\x3c/button>\x3c/div><div class="ux-pal-fix" hidden>\x3c/div><div class="ux-pal-list" role="listbox">\x3c/div><div class="ux-pal-foot"><span><span class="ux-kbd">&uarr;\x3c/span> <span class="ux-kbd">&darr;\x3c/span> เลื่อน\x3c/span><span><span class="ux-kbd">Enter\x3c/span> เปิด\x3c/span><span><span class="ux-kbd">Esc\x3c/span> ปิด\x3c/span>\x3c/div>\x3c/div>');
        var inp = $('input', el), box = $('.ux-pal-list', el), fix = $('.ux-pal-fix', el), rows = [], cur = 0, seq = 0;
        var L = pal = layer(el, { lock: true, focus: 'input', onClose: function () { pal = null; } });
        function all() {
            var ok = function (x) { return !x.go || cfg.can(x.go) !== false; };
            return cfg.actions.filter(ok).map(function (a) { return Object.assign({ group: 'สั่งงาน' }, a); }).concat(cfg.menu.filter(ok).map(function (m) { return Object.assign({}, m, { sub: m.sub || m.group, group: 'ไปที่หน้า' }); }));
        }
        function group(list, name) { return list.map(function (x) { return Object.assign({}, x, { _g: name || x.group }); }); }
        function draw(list, raw) {
            rows = list; cur = 0; var g = '';
            box.innerHTML = list.length ? list.map(function (it, i) { var head = it._g !== g ? '<div class="ux-pal-g">' + esc(it._g) + '\x3c/div>' : ''; g = it._g; return head + '<button type="button" role="option" class="ux-pal-i' + (i ? '' : ' is-cur') + '" data-i="' + i + '" tabindex="-1"><span class="ti">' + ico(it.icon || 'dot') + '\x3c/span><span><b>' + mark(it.label, raw) + '\x3c/b>' + (it.sub ? '<small>' + esc(it.sub) + '\x3c/small>' : '') + '\x3c/span>' + (it.key ? '<span class="ux-kbd">' + esc(it.key) + '\x3c/span>' : '<span>\x3c/span>') + '\x3c/button>'; }).join('')
                : '<div class="ux-empty"><span class="pic">' + ico('search') + '\x3c/span><b>ไม่พบสิ่งที่ค้นหา\x3c/b><p>ลองใช้คำสั้นลง หรือพิมพ์ชื่องานที่ต้องการทำ เช่น ออกใบเสร็จ\x3c/p>\x3c/div>';
        }
        function find() {
            var raw = inp.value, my = ++seq;
            if (!raw.trim()) {
                fix.hidden = true;
                var rec = store.get('recent', []).filter(function (r) { return r.go !== UX._now && cfg.can(r.go) !== false; });
                draw(group(rec.slice(0, 4), 'เปิดล่าสุด').concat(group(all().filter(function (x) { return x.group === 'สั่งงาน'; }).slice(0, 5)), group(all().filter(function (x) { return x.group !== 'สั่งงาน'; }).slice(0, 6))), ''); return;
            }
            var r = UX.search(all(), raw), key = r.fixed || raw;
            fix.hidden = !r.fixed; if (r.fixed) { fix.innerHTML = ico('keyboard') + '<span>แป้นพิมพ์ผิดภาษา ค้นหา <b>\x3c/b> ให้แล้ว\x3c/span>'; $('b', fix).textContent = r.fixed; }
            var act = group(r.rows.filter(function (x) { return x.group === 'สั่งงาน'; }).slice(0, 5)), men = group(r.rows.filter(function (x) { return x.group !== 'สั่งงาน'; }).slice(0, 7));
            draw(act.concat(men), key);
            if (cfg.find && key.trim().length > 1) findData(key, my, act.concat(men));
        }
        var findData = later(function (key, my, base) {
            Promise.resolve(cfg.find(key)).then(function (got) { if (my !== seq || !pal) return; got = (got || []).slice(0, 8); if (got.length) draw(base.concat(group(got.map(function (x) { return Object.assign({ group: 'ข้อมูล' }, x); }))), key); }).catch(function () { /* ค้นข้อมูลไม่ได้ ยังใช้เมนูได้ */ });
        }, 200);
        function move(n) { var b = $$('.ux-pal-i', box); if (!b.length) return; cur = (cur + n + b.length) % b.length; b.forEach(function (x, i) { x.classList.toggle('is-cur', i === cur); }); b[cur].scrollIntoView({ block: 'nearest' }); }
        function run(i) { var it = rows[i]; if (!it) return; L.close(); if (it.go) UX.visit(it); if (it.run) it.run(); else if (it.go) cfg.go(it.go); }
        inp.addEventListener('input', find);
        inp.addEventListener('keydown', function (ev) { if (ev.key === 'ArrowDown') { ev.preventDefault(); move(1); } else if (ev.key === 'ArrowUp') { ev.preventDefault(); move(-1); } else if (ev.key === 'Enter' && !ev.isComposing) { ev.preventDefault(); run(cur); } });
        box.addEventListener('mousemove', function (ev) { var b = ev.target.closest('.ux-pal-i'); if (b && +b.getAttribute('data-i') !== cur) { cur = +b.getAttribute('data-i'); $$('.ux-pal-i', box).forEach(function (x, i) { x.classList.toggle('is-cur', i === cur); }); } });
        box.addEventListener('click', function (ev) { var b = ev.target.closest('.ux-pal-i'); if (b) run(+b.getAttribute('data-i')); });
        $('[data-x]', el).onclick = function () { L.close(); };
        if (q0) inp.value = q0; find();
        return L;
    };
    /** จำหน้าที่เปิดล่าสุด เรียกทุกครั้งที่เปลี่ยนหน้า */
    UX.visit = function (it) { if (!it || !it.go) return; UX._now = it.go; var r = store.get('recent', []).filter(function (x) { return x.go !== it.go; }); r.unshift({ label: it.label, icon: it.icon, go: it.go, sub: it.sub || it.group || '' }); store.set('recent', r.slice(0, 6)); };

    /* ================= 8. ปุ่มลัด ================= */
    var keys = [];
    /** UX.keys([{code:'KeyN', show:'N', label:'เพิ่มรายการใหม่', run:fn}]) ใช้ code จึงกดได้แม้แป้นเป็นภาษาไทย */
    UX.keys = function (list) { keys = list || []; };
    UX.keysHelp = function () {
        var L = [{ show: 'Ctrl K', label: 'ค้นหาและสั่งงาน' }, { show: '/', label: 'ค้นหา' }].concat(keys, [{ show: '?', label: 'ดูปุ่มลัดทั้งหมด' }, { show: 'Esc', label: 'ปิดหน้าต่าง' }]);
        var el = make('<div class="ux-dlg" role="dialog" aria-modal="true" aria-label="ปุ่มลัด" style="text-align:left"><h2>ปุ่มลัด\x3c/h2><div style="display:grid;gap:.1rem;margin-top:.8rem">' + L.map(function (k) { return '<div class="d-flex align-items-center justify-content-between" style="padding:.45rem 0;border-bottom:1px solid var(--sb-line)"><span>' + esc(k.label) + '\x3c/span><span>' + String(k.show).split(' ').map(function (x) { return '<span class="ux-kbd">' + esc(x) + '\x3c/span>'; }).join(' ') + '\x3c/span>\x3c/div>'; }).join('') + '\x3c/div><div class="ux-dlg-act"><button type="button" class="btn btn-light">ปิด\x3c/button>\x3c/div>\x3c/div>');
        var ly = layer(el, { lock: true }); $('.btn', el).onclick = function () { ly.close(); };
    };
    w.addEventListener('keydown', function (ev) {
        if ((ev.ctrlKey || ev.metaKey) && ev.code === 'KeyK') { ev.preventDefault(); ev.stopImmediatePropagation(); if (!cfg.off) UX.palette(); return; }
        if (cfg.off || ev.ctrlKey || ev.metaKey || ev.altKey || stack.length || $('.modal.show')) return;
        var t = ev.target; if (t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName))) return;
        if (ev.code === 'Slash') { ev.preventDefault(); if (ev.shiftKey) UX.keysHelp(); else UX.palette(); return; }
        for (var i = 0; i < keys.length; i++) if (keys[i].code === ev.code && !!keys[i].shift === ev.shiftKey) { ev.preventDefault(); keys[i].run(); return; }
    }, true);
    w.addEventListener('click', function (ev) {
        var b = ev.target.closest && ev.target.closest('[data-ux],[data-sb-search]'); if (!b) return;
        var k = b.getAttribute('data-ux') || 'search';
        if (['search', 'prefs', 'keys'].indexOf(k) < 0) return;
        ev.preventDefault(); ev.stopPropagation();
        if (k === 'search') UX.palette(); if (k === 'prefs') prefs.open(b); if (k === 'keys') UX.keysHelp();
    }, true);

    /* ================= 9. วันที่ พ.ศ. ================= */
    var MS = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    var MF = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    function p2(n) { return ('0' + n).slice(-2); }
    function iso(y, m, dd) { return y + '-' + p2(m) + '-' + p2(dd); }
    function real(y, m, dd) { if (y < 1900 || y > 2200 || m < 1 || m > 12 || dd < 1) return ''; return dd <= new Date(Date.UTC(y, m, 0)).getUTCDate() ? iso(y, m, dd) : ''; }
    /** วันนี้ตามเวลาไทยเสมอ ไม่ขึ้นกับเวลาเครื่อง */
    UX.today = function (add) { var t = new Date(Date.now() + 7 * 36e5 + (add || 0) * 864e5); return iso(t.getUTCFullYear(), t.getUTCMonth() + 1, t.getUTCDate()); };
    UX.addDays = function (s, n) { var a = s.split('-'), t = new Date(Date.UTC(+a[0], +a[1] - 1, +a[2] + n)); return iso(t.getUTCFullYear(), t.getUTCMonth() + 1, t.getUTCDate()); };
    /** รับที่คนไทยพิมพ์จริง: 25/12/69, 25-12-2569, 251269, 25 ธ.ค. 69, วันนี้, พรุ่งนี้, +7 คืน yyyy-mm-dd หรือ '' */
    UX.parseDate = function (s) {
        s = String(s || '').trim().replace(/[๐-๙]/g, function (c) { return '๐๑๒๓๔๕๖๗๘๙'.indexOf(c); });
        if (!s) return ''; var m, words = { 'วันนี้': 0, 'พรุ่งนี้': 1, 'มะรืน': 2, 'มะรืนนี้': 2, 'เมื่อวาน': -1, 'เมื่อวานนี้': -1 };
        if (s in words) return UX.today(words[s]);
        if ((m = s.match(/^([+-]\d{1,3})$/))) return UX.today(+m[1]);
        if ((m = s.match(/^(\d{4})-(\d{1,2})-(\d{1,2})/))) return real(+m[1] > 2400 ? m[1] - 543 : +m[1], +m[2], +m[3]);
        var yr = function (y) { if (!y) return +UX.today().slice(0, 4); y = String(y); return y.length <= 2 ? 2500 + +y - 543 : +y > 2400 ? +y - 543 : +y; };
        if ((m = s.match(/^(\d{1,2})\s*[\/.\- ]\s*(\d{1,2})(?:\s*[\/.\- ]\s*(\d{2}|\d{4}))?$/))) return real(yr(m[3]), +m[2], +m[1]);
        if ((m = s.match(/^(\d{2})(\d{2})(\d{2}|\d{4})$/))) return real(yr(m[3]), +m[2], +m[1]);
        if ((m = s.match(/^(\d{1,2})\s*([ก-๙.]+)\s*(\d{2}|\d{4})?$/))) { var k = m[2].replace(/\./g, ''); for (var i = 0; i < 12; i++) if (MS[i].replace(/\./g, '') === k || MF[i] === k || (k.length > 3 && MF[i].indexOf(k) === 0)) return real(yr(m[3]), i + 1, +m[1]); }
        return '';
    };
    /** UX.fmtDate('2026-12-25') = 25 ธ.ค. 69, แบบ 'full' = 25 ธันวาคม 2569, แบบ 'long' = 25 ธ.ค. 2569 */
    UX.fmtDate = function (v, kind) {
        if (!v) return '-'; var a = /^\d{4}-\d{2}-\d{2}$/.test(v) ? v.split('-') : null;
        if (!a) { var t = new Date(v); if (isNaN(t)) return '-'; t = new Date(t.getTime() + 7 * 36e5); a = [t.getUTCFullYear(), t.getUTCMonth() + 1, t.getUTCDate()]; }
        var be = +a[0] + 543; return +a[2] + ' ' + (kind === 'full' ? MF : MS)[+a[1] - 1] + ' ' + (kind ? be : String(be).slice(2));
    };
    /** <input data-ux-date name="due" value="2026-12-25"> ช่องที่เห็นเป็น พ.ศ. ค่าที่ส่งเป็น yyyy-mm-dd */
    UX.date = function (input) {
        if (input._uxd) return; input._uxd = 1;
        var name = input.name, hid = make('<input type="hidden">'), wrap = make('<div class="ux-affix">\x3c/div>'), btn = make('<button type="button" aria-label="เปิดปฏิทิน" title="เปิดปฏิทิน">' + ico('calendar3') + '\x3c/button>');
        hid.name = name; hid.value = UX.parseDate(input.value); input.removeAttribute('name'); input.type = 'text'; input.autocomplete = 'off'; input.inputMode = 'text';
        if (!input.placeholder) input.placeholder = 'เช่น 25/12/69';
        input.parentNode.insertBefore(wrap, input); wrap.appendChild(input); wrap.appendChild(btn); wrap.appendChild(hid);
        var min = input.getAttribute('min') || '', max = input.getAttribute('max') || '', field = wrap.closest('.ux-field');
        function put(v, quiet) { hid.value = v; input.value = v ? UX.fmtDate(v, 'long') : ''; if (field) field.classList.remove('is-bad'); if (!quiet) hid.dispatchEvent(new Event('change', { bubbles: true })); }
        input.uxSet = put; if (hid.value) put(hid.value, true);
        input.addEventListener('focus', function () { input.select(); });
        input.addEventListener('blur', function () { if (!input.value.trim()) { if (hid.value) put(''); return; } var v = UX.parseDate(input.value); if (v && (!min || v >= min) && (!max || v <= max)) put(v, v === hid.value); else if (field) { field.classList.add('is-bad'); var e = $('.err', field); if (e) e.textContent = v ? 'วันที่อยู่นอกช่วงที่เลือกได้' : 'อ่านวันที่ไม่ออก พิมพ์แบบ 25/12/69 หรือเลือกจากปฏิทิน'; hid.value = ''; } });
        input.addEventListener('keydown', function (ev) { if (ev.key === 'ArrowDown') { ev.preventDefault(); open(); } });
        btn.addEventListener('click', open);
        function open() {
            var base = hid.value || UX.today(), y = +base.slice(0, 4), m = +base.slice(5, 7), box = d.createElement('div'); box.className = 'ux-cal';
            var L = UX.pop(wrap, box, { title: '', focus: false, cls: 'is-cal' }); draw();
            function draw() {
                var first = new Date(Date.UTC(y, m - 1, 1)).getUTCDay(), start = UX.addDays(iso(y, m, 1), -first), t = UX.today(), h = '<div class="ux-cal-head"><button type="button" data-mv="-12" aria-label="ปีก่อน">' + ico('chevron-double-left') + '\x3c/button><button type="button" data-mv="-1" aria-label="เดือนก่อน">' + ico('chevron-left') + '\x3c/button><b aria-live="polite">' + MF[m - 1] + ' ' + (y + 543) + '\x3c/b><button type="button" data-mv="1" aria-label="เดือนถัดไป">' + ico('chevron-right') + '\x3c/button><button type="button" data-mv="12" aria-label="ปีถัดไป">' + ico('chevron-double-right') + '\x3c/button>\x3c/div><div class="ux-cal-grid">' + ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'].map(function (x) { return '<span>' + x + '\x3c/span>'; }).join('');
                for (var i = 0; i < 42; i++) { var c = UX.addDays(start, i); if (i === 35 && +c.slice(5, 7) !== m) break; h += '<button type="button" data-d="' + c + '" class="' + (+c.slice(5, 7) !== m ? 'is-out ' : '') + (c === t ? 'is-today ' : '') + (c === hid.value ? 'is-on' : '') + '" aria-label="' + UX.fmtDate(c, 'full') + '"' + ((min && c < min) || (max && c > max) ? ' disabled' : '') + '>' + +c.slice(8) + '\x3c/button>'; }
                box.innerHTML = h + '\x3c/div><div class="ux-cal-quick">' + [['วันนี้', 0], ['พรุ่งนี้', 1], ['อีก 7 วัน', 7], ['อีก 30 วัน', 30]].map(function (q) { return '<button type="button" class="ux-chip" data-d="' + UX.today(q[1]) + '">' + q[0] + '\x3c/button>'; }).join('') + (hid.value ? '<button type="button" class="ux-chip" data-d="">ล้าง\x3c/button>' : '') + '\x3c/div>';
            }
            box.addEventListener('click', function (ev) {
                var mv = ev.target.closest('[data-mv]'), dd = ev.target.closest('[data-d]');
                if (mv) { var k = y * 12 + m - 1 + +mv.getAttribute('data-mv'); y = Math.floor(k / 12); m = k % 12 + 1; draw(); return; }
                if (dd) { put(dd.getAttribute('data-d')); L.close(); }
            });
        }
    };

    /* ================= 10. จัดรูปแบบช่องกรอกระหว่างพิมพ์ ================= */
    var FMT = {
        money: function (v) { v = v.replace(/[^\d.]/g, ''); var i = v.indexOf('.'), a = (i < 0 ? v : v.slice(0, i)).replace(/^0+(?=\d)/, ''), b = i < 0 ? '' : '.' + v.slice(i + 1).replace(/\./g, '').slice(0, 2); return a.replace(/\B(?=(\d{3})+(?!\d))/g, ',') + b; },
        int: function (v) { return v.replace(/\D/g, '').replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, ','); },
        phone: function (v) { v = v.replace(/\D/g, '').slice(0, 10); if (/^02/.test(v)) return v.replace(/^(\d{2})(\d{0,3})(\d{0,4}).*/, function (_, a, b, c) { return [a, b, c].filter(String).join('-'); }); return v.replace(/^(\d{0,3})(\d{0,3})(\d{0,4}).*/, function (_, a, b, c) { return [a, b, c].filter(String).join('-'); }); },
        idcard: function (v) { return v.replace(/\D/g, '').slice(0, 13).replace(/^(\d)(\d{0,4})(\d{0,5})(\d{0,2})(\d?).*/, function (_, a, b, c, e, f) { return [a, b, c, e, f].filter(String).join('-'); }); }
    };
    UX.raw = function (input) { var k = input.getAttribute('data-ux-fmt'); return k === 'money' || k === 'int' ? input.value.replace(/,/g, '') : k ? input.value.replace(/\D/g, '') : input.value; };
    UX.fmt = function (input) {
        if (input._uxf) return; input._uxf = 1; var k = input.getAttribute('data-ux-fmt'), f = FMT[k]; if (!f) return;
        input.inputMode = k === 'money' ? 'decimal' : k === 'phone' ? 'tel' : 'numeric'; if (k === 'money' || k === 'int') input.classList.add('ux-money');
        function run() { var right = input.value.length - input.selectionEnd, v = f(input.value); if (v !== input.value) { input.value = v; if (d.activeElement === input) { var p = Math.max(0, v.length - right); input.setSelectionRange(p, p); } } }
        input.addEventListener('input', run); if (input.value) input.value = f(input.value);
        if (k === 'money') input.addEventListener('blur', function () { if (input.value && input.value.indexOf('.') < 0 && input.hasAttribute('data-2dg')) input.value += '.00'; });
        if (input.form && !input.form._uxfd) { input.form._uxfd = 1; input.form.addEventListener('formdata', function (ev) { $$('[data-ux-fmt][name]', ev.target).forEach(function (x) { ev.formData.set(x.name, UX.raw(x)); }); }); }
    };

    /* ================= 11. ฟอร์ม: ฉบับร่าง กันปิดทิ้ง ตรวจช่อง ================= */
    function fields(form) { return $$('input[name],select[name],textarea[name]', form).filter(function (x) { return x.type !== 'password' && x.type !== 'file' && !/^_/.test(x.name) && !x.hasAttribute('data-no-draft'); }); }
    function snap(form) { var o = {}; fields(form).forEach(function (x) { if (x.type === 'radio') { if (x.checked) o[x.name] = x.value; } else if (x.type === 'checkbox') { (o[x.name] = o[x.name] || []); if (x.checked) o[x.name].push(x.value); } else o[x.name] = x.multiple ? picked(x) : x.value; }); return o; }
    function picked(x) { return Array.prototype.filter.call(x.options, function (q) { return q.selected; }).map(function (q) { return q.value; }); }
    /** เติมค่าลงฟอร์ม {ชื่อช่อง: ค่า} รองรับวันที่ (yyyy-mm-dd) ช่องเงิน ตัวเลือก สวิตช์ และเลือกหลายค่า */
    var fill = UX.fill = function (form, o) { fields(form).forEach(function (x) { var k = x.name in o ? x.name : x.name.replace(/\[\]$/, ''), v = o[k]; if (!(k in o)) return; if (v == null) v = ''; var many = Array.isArray(v) ? v.map(String) : null; if (x.type === 'radio') x.checked = x.value === String(v); else if (x.type === 'checkbox') x.checked = many ? many.indexOf(x.value) !== -1 : v === true || String(v) === x.value; else if (x.multiple) Array.prototype.forEach.call(x.options, function (q) { q.selected = (many || [String(v)]).indexOf(q.value) !== -1; }); else { x.value = v; if (x.hasAttribute('data-ux-fmt')) x.dispatchEvent(new Event('input', { bubbles: true })); var vis = x.type === 'hidden' && x.parentNode.querySelector('[data-ux-date]'); if (vis && vis.uxSet) vis.uxSet(x.value, true); } x.dispatchEvent(new Event('change', { bubbles: true })); }); };
    function ago(t) { var m = Math.round((Date.now() - t) / 6e4); return m < 1 ? 'เมื่อสักครู่' : m < 60 ? m + ' นาทีที่แล้ว' : m < 1440 ? Math.round(m / 60) + ' ชั่วโมงที่แล้ว' : Math.round(m / 1440) + ' วันที่แล้ว'; }
    /** บันทึกร่างอัตโนมัติในเครื่อง o: {key, chip: selector, note: selector} เรียก .clear() หลังบันทึกสำเร็จ */
    UX.draft = function (form, o) {
        var key = 'draft:' + o.key, chip = o.chip && $(o.chip), old = store.get(key), first = JSON.stringify(snap(form)), off = false;
        if (old && old.t && Date.now() - old.t < 14 * 864e5 && JSON.stringify(old.v) !== first) {
            var n = make('<div class="ux-note" role="status">' + ico('file-earmark-text') + '<span class="grow">มีฉบับร่างที่ยังไม่ได้บันทึก (' + ago(old.t) + ')\x3c/span><button type="button" class="btn btn-sm btn-light" data-r>เปิดต่อ\x3c/button><button type="button" class="btn btn-sm btn-ghost" data-n>ทิ้ง\x3c/button>\x3c/div>');
            (o.note ? $(o.note) : form.parentNode).insertBefore(n, o.note ? $(o.note).firstChild : form);
            $('[data-r]', n).onclick = function () { fill(form, old.v); n.remove(); UX.toast('เปิดฉบับร่างแล้ว', { icon: 'file-earmark-check' }); };
            $('[data-n]', n).onclick = function () { store.del(key); n.remove(); };
        }
        var save = later(function () { if (off) return; store.set(key, { t: Date.now(), v: snap(form) }); if (chip) { var t = new Date(); chip.innerHTML = ico('cloud-check') + 'บันทึกร่างแล้ว ' + p2(t.getHours()) + ':' + p2(t.getMinutes()); } }, 700);
        form.addEventListener('input', save); form.addEventListener('change', save);
        return { clear: function () { off = true; store.del(key); if (chip) chip.innerHTML = ''; }, dirty: function () { return JSON.stringify(snap(form)) !== first; } };
    };
    /** กันปิด modal ทั้งที่กรอกค้าง (Bootstrap modal) */
    UX.guard = function (modalEl, form) {
        var base = JSON.stringify(snap(form)), pass = false;
        modalEl.addEventListener('hide.bs.modal', function (ev) { if (pass || JSON.stringify(snap(form)) === base) return; ev.preventDefault(); UX.confirm('ปิดโดยไม่บันทึกใช่ไหม', { tone: 'warning', icon: 'pencil-square', text: 'ข้อมูลที่กรอกไว้จะหายไป', yes: 'ปิดเลย', no: 'กรอกต่อ' }).then(function (y) { if (y) { pass = true; w.bootstrap.Modal.getInstance(modalEl).hide(); } }); });
        return { reset: function () { base = JSON.stringify(snap(form)); pass = false; }, allow: function () { pass = true; } };
    };
    /** ตรวจช่องบังคับ + โฟกัสช่องแรกที่ผิด errors: {name: 'ข้อความ'} จาก server ก็ใช้ได้ */
    UX.check = function (form, errors) {
        /* แก้แล้วข้อความแดงต้องหายทันที ไม่ต้องกดบันทึกซ้ำ รวมช่องที่ระบบเติมค่าให้เอง (เช่น ราคา) */
        if (!form._uxk) { form._uxk = 1; ['input', 'change'].forEach(function (k) { form.addEventListener(k, function (ev) { $$('.ux-field.is-bad', form).forEach(function (f) { var x = $('[name]', f); if (f.contains(ev.target) || (f.hasAttribute('data-req') && x && x.type !== 'radio' && String(x.value).trim() && !$('[data-ux-date]', f))) f.classList.remove('is-bad'); }); }); }); }
        var first = null; $$('.ux-field', form).forEach(function (f) {
            var x = $('[name]', f), er = '', e = $('.err', f); if (!x) return;
            if (errors) er = errors[x.name] || ''; else if (f.hasAttribute('data-req')) { var v = x.type === 'radio' ? ($('[name="' + x.name + '"]:checked', f) || {}).value : x.value; if (!v || !String(v).trim()) er = f.getAttribute('data-req') || 'กรุณากรอกช่องนี้'; }
            f.classList.toggle('is-bad', !!er); if (e && er) e.textContent = er; if (er && !first) first = f;
        });
        if (first) { first.scrollIntoView({ block: 'center', behavior: calm() ? 'auto' : 'smooth' }); var t = $('input:not([type=hidden]),select,textarea', first); if (t) setTimeout(function () { t.focus({ preventScroll: true }); }, 260); }
        return !first;
    };
    /** ช่องแนบไฟล์แบบลากวาง + ตัวอย่างรูป */
    UX.drop = function (box, o) {
        o = o || {}; var inp = $('input[type=file]', box), list = make('<ul class="ux-files">\x3c/ul>'), files = []; box.parentNode.insertBefore(list, box.nextSibling);
        function draw() { list.innerHTML = files.map(function (f, i) { return '<li>' + (f.u ? '<img src="' + f.u + '" alt="">' : '<span class="fi">' + ico('file-earmark') + '\x3c/span>') + '<span class="min-w-0"><b>' + esc(f.f.name) + '\x3c/b><small>' + (f.f.size > 1048576 ? (f.f.size / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(f.f.size / 1024)) + ' KB') + '\x3c/small>\x3c/span><button type="button" class="ux-iconbtn" data-rm="' + i + '" aria-label="เอาไฟล์นี้ออก">' + ico('x-lg') + '\x3c/button>\x3c/li>'; }).join(''); if (o.onChange) o.onChange(files.map(function (x) { return x.f; })); }
        function add(fl) { Array.prototype.forEach.call(fl, function (f) { if (f.size > (o.maxMB || 8) * 1048576) { UX.toast(f.name + ' ใหญ่เกิน ' + (o.maxMB || 8) + ' MB', { tone: 'danger' }); return; } if (!o.multiple) files = []; files.push({ f: f, u: /^image\//.test(f.type) ? URL.createObjectURL(f) : '' }); }); draw(); }
        inp.addEventListener('change', function () { add(inp.files); }); ['dragover', 'dragenter'].forEach(function (k) { box.addEventListener(k, function () { box.classList.add('is-over'); }); }); ['dragleave', 'drop'].forEach(function (k) { box.addEventListener(k, function () { box.classList.remove('is-over'); }); });
        list.addEventListener('click', function (ev) { var b = ev.target.closest('[data-rm]'); if (b) { files.splice(+b.getAttribute('data-rm'), 1); draw(); } });
        return { files: function () { return files.map(function (x) { return x.f; }); }, clear: function () { files = []; draw(); } };
    };

    /* ================= 11.5 dropdown ค้นหาได้ (โชว์รายการทันทีเมื่อแตะ) ================= */
    /** <select data-ux-combo> ตัวเลือกใส่ data-sub (บรรทัดรอง) data-img (รูป) data-icon ได้ ใส่ multiple = เลือกได้หลายรายการ */
    UX.combo = function (sel) {
        if (sel._uxc) return; sel._uxc = 1;
        var multi = sel.multiple, wrap = make('<div class="ux-combo"><div class="ux-tags">\x3c/div><input type="text" class="form-control" role="combobox" aria-expanded="false" autocomplete="off" spellcheck="false">' + ico('chevron-down') + '\x3c/div>'), inp = $('input', wrap), tags = $('.ux-tags', wrap), L = null, list = null, cur = 0, rows = [];
        sel.parentNode.insertBefore(wrap, sel); wrap.appendChild(sel); sel.tabIndex = -1; sel.setAttribute('aria-hidden', 'true');
        var lab = sel.id && $('label[for="' + sel.id + '"]'); if (lab) { inp.id = sel.id + '_c'; lab.htmlFor = inp.id; } inp.placeholder = sel.getAttribute('data-placeholder') || 'พิมพ์เพื่อค้นหา หรือเลือกจากรายการ';
        function opts() { return Array.prototype.filter.call(sel.options, function (o) { return o.value !== ''; }).map(function (o) { return { label: o.text, sub: o.getAttribute('data-sub') || '', kw: o.getAttribute('data-kw') || '', img: o.getAttribute('data-img'), icon: o.getAttribute('data-icon'), o: o }; }); }
        function paint() { if (multi) { tags.innerHTML = opts().filter(function (x) { return x.o.selected; }).map(function (x) { return '<span class="ux-chip is-on">' + esc(x.label) + '<span class="x" role="button" aria-label="เอา ' + esc(x.label) + ' ออก" data-un="' + esc(x.o.value) + '">' + ico('x') + '\x3c/span>\x3c/span>'; }).join(''); inp.value = ''; } else inp.value = sel.value ? sel.options[sel.selectedIndex].text : ''; }
        function draw(q) {
            rows = UX.search(opts(), q || '').rows.slice(0, 80); cur = Math.max(0, rows.findIndex(function (x) { return !multi && x.o.selected; }));
            list.innerHTML = rows.length ? rows.map(function (x, i) { return '<button type="button" tabindex="-1" role="option" aria-selected="' + x.o.selected + '" class="ux-ci' + (i === cur ? ' is-cur' : '') + '" data-i="' + i + '">' + (x.img ? '<img src="' + esc(x.img) + '" alt="" loading="lazy">' : x.icon ? '<span class="ti">' + ico(x.icon) + '\x3c/span>' : '') + '<span class="tx"><b>' + mark(x.label, q || '') + '\x3c/b>' + (x.sub ? '<small>' + esc(x.sub) + '\x3c/small>' : '') + '\x3c/span>' + (x.o.selected ? ico('check-lg') : '') + '\x3c/button>'; }).join('') : '<p class="text-muted px-3 py-2 mb-0">ไม่พบ ลองพิมพ์คำอื่น\x3c/p>';
        }
        function pick(i) { var x = rows[i]; if (!x) return; if (multi) { x.o.selected = !x.o.selected; } else { sel.value = x.o.value; } sel.dispatchEvent(new Event('change', { bubbles: true })); var f = wrap.closest('.ux-field'); if (f) f.classList.remove('is-bad'); paint(); if (multi) draw(''); else close(); }
        function on(host, box) { box.addEventListener('mousedown', function (ev) { if (ev.target.closest('.ux-ci')) ev.preventDefault(); }); box.addEventListener('click', function (ev) { var b = ev.target.closest('.ux-ci'); if (b) pick(+b.getAttribute('data-i')); }); }
        function close() { if (L) { var x = L; L = null; x.close(); } else if (list) { list.remove(); list = null; } inp.setAttribute('aria-expanded', 'false'); if (!multi) paint(); }
        function open() {
            if (list) return; inp.setAttribute('aria-expanded', 'true');
            if (small()) {
                var box = make('<div><div class="ux-affix mb-2"><span>' + ico('search') + '\x3c/span><input class="form-control" type="text" placeholder="พิมพ์เพื่อค้นหา" autocomplete="off">\x3c/div><div class="ux-cl is-in" role="listbox">\x3c/div>\x3c/div>'), q = $('input', box); list = $('.ux-cl', box);
                L = UX.pop(inp, box, { title: lab ? lab.textContent.replace('*', '').trim() : 'เลือก', focus: false, onClose: function () { L = null; list = null; inp.setAttribute('aria-expanded', 'false'); paint(); } }); q.addEventListener('input', function () { draw(q.value); }); on(L.el, list); draw(''); inp.blur(); return;
            }
            list = make('<div class="ux-cl" role="listbox">\x3c/div>'); d.body.appendChild(list); on(d, list); draw(''); place(); var c = $('.is-cur', list); if (c) c.scrollIntoView({ block: 'nearest' });
        }
        function place() { if (!list || L) return; var r = inp.getBoundingClientRect(), H = Math.min(320, list.scrollHeight + 12), up = r.bottom + H + 8 > w.innerHeight && r.top > H; list.style.cssText = 'left:' + r.left + 'px;width:' + r.width + 'px;' + (up ? 'bottom:' + (w.innerHeight - r.top + 6) + 'px' : 'top:' + (r.bottom + 6) + 'px'); }
        inp.addEventListener('focus', function () { if (small()) return; inp.select(); open(); }); inp.addEventListener('click', open); inp.addEventListener('input', function () { open(); if (list) { draw(inp.value); place(); } }); inp.addEventListener('blur', function () { if (!L) setTimeout(function () { if (!L && d.activeElement !== inp) close(); }, 120); }); if (small()) inp.readOnly = true;
        inp.addEventListener('keydown', function (ev) {
            if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') { ev.preventDefault(); open(); if (!list) return; var b = $$('.ux-ci', list); if (!b.length) return; cur = (cur + (ev.key === 'ArrowDown' ? 1 : -1) + b.length) % b.length; b.forEach(function (x, i) { x.classList.toggle('is-cur', i === cur); }); b[cur].scrollIntoView({ block: 'nearest' }); }
            else if (ev.key === 'Enter' && list) { ev.preventDefault(); pick(cur); } else if (ev.key === 'Escape' && list) { ev.stopPropagation(); close(); } else if (ev.key === 'Backspace' && multi && !inp.value) { var s = opts().filter(function (x) { return x.o.selected; }).pop(); if (s) { s.o.selected = false; paint(); sel.dispatchEvent(new Event('change', { bubbles: true })); } }
        });
        tags.addEventListener('click', function (ev) { var u = ev.target.closest('[data-un]'); if (u) { opts().forEach(function (x) { if (x.o.value === u.getAttribute('data-un')) x.o.selected = false; }); paint(); sel.dispatchEvent(new Event('change', { bubbles: true })); } });
        w.addEventListener('scroll', function (ev) { if (list && !L && !list.contains(ev.target)) place(); }, true); sel.addEventListener('change', paint); paint();
    };

    /* ================= 12. ตาราง: เลือกหลายรายการ คอลัมน์ มุมมองที่บันทึก ================= */
    /** ช่องติ๊กในตารางใช้ <input type="checkbox" class="ux-check" data-ck value="id"> หัวตาราง data-ckall */
    UX.bulk = function (host, o) {
        var sel = {}, bar = make('<div class="ux-bulk" role="region" aria-label="ทำหลายรายการ"><b>\x3c/b>' + o.actions.map(function (a, i) { return '<button type="button" class="btn ' + (a.tone ? 't-' + a.tone : '') + '" data-i="' + i + '">' + ico(a.icon) + esc(a.label) + '\x3c/button>'; }).join('') + '<button type="button" class="btn" data-x aria-label="ยกเลิกการเลือก">' + ico('x-lg') + '\x3c/button>\x3c/div>');
        d.body.appendChild(bar); var ids = function () { return Object.keys(sel); };
        function sync() {
            $$('[data-ck]', host).forEach(function (c) { c.checked = !!sel[c.value]; var tr = c.closest('tr'); if (tr) tr.classList.toggle('is-checked', c.checked); });
            var a = $$('[data-ck]', host), n = a.filter(function (c) { return c.checked; }).length, all = $('[data-ckall]', host); if (all) { all.checked = !!a.length && n === a.length; all.indeterminate = n > 0 && n < a.length; }
            $('b', bar).textContent = 'เลือก ' + ids().length + ' ' + (o.unit || 'รายการ'); bar.classList.toggle('is-on', ids().length > 0);
        }
        host.addEventListener('change', function (ev) { var c = ev.target; if (c.hasAttribute('data-ckall')) { $$('[data-ck]', host).forEach(function (x) { if (c.checked) sel[x.value] = 1; else delete sel[x.value]; }); sync(); } else if (c.hasAttribute('data-ck')) { if (c.checked) sel[c.value] = 1; else delete sel[c.value]; sync(); } });
        host.addEventListener('click', function (ev) { if (ev.target.closest('.ck')) ev.stopPropagation(); });
        bar.addEventListener('click', function (ev) { var b = ev.target.closest('[data-i],[data-x]'); if (!b) return; if (b.hasAttribute('data-x')) { sel = {}; sync(); return; } o.actions[+b.getAttribute('data-i')].run(ids(), function () { sel = {}; sync(); }); });
        return { sync: sync, clear: function () { sel = {}; sync(); }, ids: ids, destroy: function () { bar.remove(); } };
    };
    /** เลือกคอลัมน์ที่แสดง จำไว้ในเครื่อง: th[data-col="ชื่อ"] ที่ซ่อนได้ */
    UX.columns = function (table, key) {
        var id = 'ux-col-' + key, st = d.getElementById(id); if (!st) { st = d.createElement('style'); st.id = id; d.head.appendChild(st); } table.setAttribute('data-colkey', key);
        var auto = [], box = table.closest('.table-responsive') || table.parentNode, W0 = 0;
        function css(hide) { var n = []; $$('thead th', table).forEach(function (th, i) { if (hide.indexOf(th.getAttribute('data-col')) !== -1) n.push(i + 1); }); st.textContent = n.map(function (i) { return '[data-colkey="' + key + '"] tr>*:nth-child(' + i + ')'; }).join(',') + (n.length ? '{display:none!important}' : ''); }
        /* จอแคบกว่าตาราง: ซ่อนคอลัมน์รองจากขวาไปซ้ายทีละคอลัมน์จนพอดี ไม่จำค่านี้ พอจอกว้างขึ้นกลับมาเอง */
        function apply() {
            var hide = store.get('cols:' + key, []), rest = $$('thead th[data-col]', table).map(function (t) { return t.getAttribute('data-col'); }).filter(function (c) { return hide.indexOf(c) < 0; }); auto = []; css(hide);
            if (w.innerWidth >= 768) while (rest.length && box.scrollWidth > box.clientWidth + 1) { auto.push(rest.pop()); css(hide.concat(auto)); } W0 = box.clientWidth;
        }
        apply(); fonts(apply); if (w.ResizeObserver) { var ro = new w.ResizeObserver(function () { if (!d.contains(table)) { ro.disconnect(); return; } if (Math.abs(box.clientWidth - W0) > 2) apply(); }); ro.observe(box); }
        return { apply: apply, open: function (anchor) {
            var cols = $$('thead th[data-col]', table).map(function (t) { return t.getAttribute('data-col'); }), html = '<div style="min-width:240px">' + cols.map(function (c) { return '<button type="button" class="ux-switch" role="switch" data-c="' + esc(c) + '" aria-checked="' + (store.get('cols:' + key, []).indexOf(c) < 0) + '"><span>' + esc(c) + (auto.indexOf(c) >= 0 ? '<small>จอนี้แคบ ซ่อนไว้ชั่วคราว\x3c/small>' : '') + '\x3c/span><span class="tg">\x3c/span>\x3c/button>'; }).join('') + '\x3c/div>';
            var L = UX.pop(anchor, html, { title: 'คอลัมน์ที่แสดง', icon: 'layout-three-columns', align: 'end' });
            L.el.addEventListener('click', function (ev) { var b = ev.target.closest('[data-c]'); if (!b) return; var h = store.get('cols:' + key, []), c = b.getAttribute('data-c'), i = h.indexOf(c); if (i < 0) h.push(c); else h.splice(i, 1); store.set('cols:' + key, h); b.setAttribute('aria-checked', i >= 0); apply(); });
        } };
    };
    /** แถวมุมมองที่บันทึก o: {key, presets:[{label, state}], get:()=>state, set:(state)=>void} */
    UX.views = function (el, o) {
        function mine() { return store.get('views:' + o.key, []); }
        function draw() {
            var now = JSON.stringify(o.get()), all = (o.presets || []).concat(mine().map(function (v) { return Object.assign({ own: 1 }, v); })), hit = false;
            el.innerHTML = all.map(function (v, i) { var on = JSON.stringify(v.state) === now; hit = hit || on; return '<button type="button" class="ux-chip' + (on ? ' is-on' : '') + '" data-v="' + i + '">' + (v.own ? ico('bookmark') : '') + esc(v.label) + (v.own ? '<span class="x" data-del="' + i + '" role="button" aria-label="ลบมุมมอง ' + esc(v.label) + '">' + ico('x') + '\x3c/span>' : '') + '\x3c/button>'; }).join('') + (hit ? '' : '<button type="button" class="ux-chip is-add" data-add>' + ico('bookmark-plus') + 'บันทึกมุมมองนี้\x3c/button>');
            el._all = all;
        }
        el.addEventListener('click', function (ev) {
            var x = ev.target.closest('[data-del]'), v = ev.target.closest('[data-v]'), a = ev.target.closest('[data-add]'), np = (o.presets || []).length;
            if (x) { var i = +x.getAttribute('data-del') - np, l = mine(), old = l.splice(i, 1)[0]; store.set('views:' + o.key, l); draw(); UX.undo('ลบมุมมอง ' + old.label + ' แล้ว', function () { l.splice(i, 0, old); store.set('views:' + o.key, l); draw(); }); return; }
            if (v) { o.set(JSON.parse(JSON.stringify(el._all[+v.getAttribute('data-v')].state))); draw(); return; }
            if (a) { var L = UX.pop(a, '<form><input class="form-control" maxlength="30" placeholder="เช่น บิลค้างของฉัน" aria-label="ชื่อมุมมอง"><button class="btn btn-primary w-100 mt-2">บันทึก\x3c/button>\x3c/form>', { title: 'ตั้งชื่อมุมมองนี้' }); $('form', L.el).addEventListener('submit', function (e2) { e2.preventDefault(); var n = $('input', L.el).value.trim(); if (!n) return; var l2 = mine(); l2.push({ label: n, state: o.get() }); store.set('views:' + o.key, l2); L.close(); draw(); UX.toast('บันทึกมุมมองแล้ว'); }); }
        });
        draw(); return { draw: draw };
    };

    /* ================= 13. เริ่มต้นใช้งาน ทัวร์ โหมดง่าย สิทธิ์ ปุ่มลอย ================= */
    UX.start = function (el, o) {
        var n = o.items.filter(function (x) { return x.done; }).length;
        el.innerHTML = '<div class="ux-start"><div class="d-flex justify-content-between align-items-baseline"><span class="text-muted">ทำแล้ว ' + n + ' จาก ' + o.items.length + ' ขั้น\x3c/span>' + (o.onHide ? '<button type="button" class="btn btn-sm btn-ghost" data-hide>ซ่อน\x3c/button>' : '') + '\x3c/div><div class="ux-start-bar"><i style="width:' + (n / o.items.length * 100) + '%">\x3c/i>\x3c/div><ol>' + o.items.map(function (x, i) { return '<li class="' + (x.done ? 'is-done' : '') + '"><button type="button" data-i="' + i + '"><span class="ck">' + ico('check-lg') + '\x3c/span><span><b>' + esc(x.label) + '\x3c/b>' + (x.sub && !x.done ? '<small>' + esc(x.sub) + '\x3c/small>' : '') + '\x3c/span>' + (x.done ? '<span>\x3c/span>' : ico('chevron-right')) + '\x3c/button>\x3c/li>'; }).join('') + '\x3c/ol>\x3c/div>';
        el.onclick = function (ev) { var b = ev.target.closest('[data-i],[data-hide]'); if (!b) return; if (b.hasAttribute('data-hide')) { o.onHide(); return; } var it = o.items[+b.getAttribute('data-i')]; if (it.run) it.run(); else if (it.go) cfg.go(it.go); };
    };
    /** ทัวร์แนะนำ steps: [{sel, title, text}] แสดงครั้งเดียวต่อ key */
    UX.tour = function (steps, o) {
        o = o || {}; if (o.key && store.get('tour:' + o.key)) return; steps = steps.filter(function (s) { var x = $(s.sel); return x && x.offsetParent !== null || (x && getComputedStyle(x).position === 'fixed'); }); if (!steps.length) return;
        var i = 0, hole = make('<div class="ux-tour-hole">\x3c/div>'), card = make('<div class="ux-tour-card" role="dialog" aria-live="polite">\x3c/div>'), sc = make('<div class="ux-scrim is-clear" style="z-index:1129">\x3c/div>'); d.body.appendChild(sc); d.body.appendChild(hole); d.body.appendChild(card);
        function end() { [hole, card, sc].forEach(function (x) { x.remove(); }); w.removeEventListener('resize', place); w.removeEventListener('keydown', key, true); if (o.key) store.set('tour:' + o.key, 1); }
        function key(ev) { if (ev.key === 'Escape') { ev.stopPropagation(); end(); } if (ev.key === 'ArrowRight') step(1); if (ev.key === 'ArrowLeft') step(-1); }
        function step(n) { if (i + n >= steps.length) { end(); return; } i = Math.max(0, i + n); show(); }
        function place() { var r = $(steps[i].sel).getBoundingClientRect(), g = 6; hole.style.cssText = 'left:' + (r.left - g) + 'px;top:' + (r.top - g) + 'px;width:' + (r.width + g * 2) + 'px;height:' + (r.height + g * 2) + 'px'; var W = card.offsetWidth, H = card.offsetHeight, y = r.bottom + 16, x = r.left; if (y + H > w.innerHeight - 12) y = r.top - H - 16; if (y < 12) { y = Math.max(12, Math.min(r.top, w.innerHeight - H - 12)); x = r.right + 16; } card.style.left = Math.max(12, Math.min(x, w.innerWidth - W - 12)) + 'px'; card.style.top = y + 'px'; }
        function show() { var s = steps[i]; card.innerHTML = '<h3>\x3c/h3><p>\x3c/p><div class="ux-tour-nav"><span class="dots">' + steps.map(function (_, k) { return '<i class="' + (k === i ? 'is-on' : '') + '">\x3c/i>'; }).join('') + '\x3c/span>' + (i ? '<button type="button" class="btn btn-ghost" data-b>ย้อน\x3c/button>' : '<button type="button" class="btn btn-ghost" data-e>ข้าม\x3c/button>') + '<button type="button" class="btn btn-primary" data-n>' + (i === steps.length - 1 ? 'เริ่มใช้งาน' : 'ถัดไป') + '\x3c/button>\x3c/div>'; $('h3', card).textContent = s.title; $('p', card).textContent = s.text; $(s.sel).scrollIntoView({ block: 'center' }); place(); $('[data-n]', card).focus({ preventScroll: true }); }
        card.addEventListener('click', function (ev) { if (ev.target.closest('[data-n]')) step(1); else if (ev.target.closest('[data-b]')) step(-1); else if (ev.target.closest('[data-e]')) end(); });
        w.addEventListener('resize', place); w.addEventListener('keydown', key, true); show();
    };
    /** หน้าแรกของโหมดง่าย items: [{label, sub, icon, go, n}] */
    UX.easyHome = function (items) { return '<div class="ux-easy ux-easy-only">' + items.filter(function (x) { return cfg.can(x.go) !== false; }).map(function (x) { return '<button type="button" data-go="' + esc(x.go) + '"><span class="ti">' + ico(x.icon) + '\x3c/span><span><b>' + esc(x.label) + '\x3c/b>' + (x.sub ? '<small>' + esc(x.sub) + '\x3c/small>' : '') + (x.n ? '<br><span class="n">' + esc(x.n) + '\x3c/span>' : '') + '\x3c/span>\x3c/button>'; }).join('') + '\x3c/div>'; };
    /** ซ่อนทุกปุ่มที่กดแล้วจะเจอหน้า "ไม่มีสิทธิ์" เรียกหลังวาดหน้าทุกครั้ง */
    UX.perm = function (r) { $$('[data-go],[data-can]', r).forEach(function (x) { var t = x.getAttribute('data-can') || x.getAttribute('data-go'); if (cfg.can(t) === false) { x.hidden = true; x.setAttribute('data-denied', ''); } }); };
    /** ปุ่มเพิ่มลอยบนมือถือ เลื่อนลงแล้วหุบเหลือไอคอน */
    UX.fab = function (o) {
        var old = $('.ux-fab'), b; if (o && o.nodeType) b = o; else { if (old) old.remove(); if (!o) return; b = make('<button type="button" class="ux-fab" aria-label="' + esc(o.label) + '">' + ico(o.icon || 'plus-lg') + '<span>' + esc(o.label) + '\x3c/span>\x3c/button>'); b.onclick = o.run; d.body.appendChild(b); }
        var y = w.scrollY; if (UX._fabs) w.removeEventListener('scroll', UX._fabs); UX._fabs = function () { var n = w.scrollY; if (Math.abs(n - y) > 8) { b.classList.toggle('is-mini', n > y && n > 80); y = n; } }; w.addEventListener('scroll', UX._fabs, { passive: true });
    };

    /** ตัวเลขใน KPI ยาวเกินการ์ด ย่อทั้งแถวให้เท่ากัน (เรียกเองจาก UX.scan และเมื่อความกว้างเปลี่ยน) */
    UX.fit = function (g) {
        function run() { g.removeAttribute('data-fit'); for (var k = 1; k < 4; k++) { if (!$$('.num', g).some(function (n) { return n.clientWidth && n.scrollWidth > n.clientWidth + 1; })) return; g.setAttribute('data-fit', k); } }
        run(); if (!g._uxr) fonts(run); if (g._uxr || !w.ResizeObserver) return; g._uxr = 1; var W0 = g.clientWidth, ro = new w.ResizeObserver(function () { if (!d.contains(g)) { ro.disconnect(); return; } if (Math.abs(g.clientWidth - W0) > 2) { W0 = g.clientWidth; run(); } }); ro.observe(g);
    };

    /* ================= 14. กำลังโหลด / ออฟไลน์ ================= */
    var bar = null, busy = 0, slow = null, tick = null;
    /** แถบโหลดบนสุด UX.load(true) ก่อนเรียก server, UX.load(false) เมื่อเสร็จ นับซ้อนได้ */
    UX.load = function (on) {
        if (!bar) { bar = make('<div class="ux-load">\x3c/div>'); d.body.appendChild(bar); } busy = Math.max(0, busy + (on ? 1 : -1));
        if (busy && !tick) { var p = 12; bar.style.width = '12%'; bar.classList.add('is-on'); tick = setInterval(function () { p += (92 - p) * .12; bar.style.width = p + '%'; }, 260); slow = setTimeout(function () { UX.toast('ใช้เวลานานกว่าปกติ กรุณารอสักครู่ ไม่ต้องกดซ้ำ', { tone: 'info' }); }, 9000); }
        if (!busy && tick) { clearInterval(tick); clearTimeout(slow); tick = null; bar.style.width = '100%'; setTimeout(function () { if (!busy) { bar.classList.remove('is-on'); setTimeout(function () { if (!busy) bar.style.width = '0'; }, 250); } }, 180); }
    };
    UX.skel = function (rows) { var h = ''; for (var i = 0; i < (rows || 4); i++) h += '<span class="ux-skel" style="height:14px;margin:.7rem 0;width:' + (94 - (i * 17) % 46) + '%">\x3c/span>'; return '<div aria-label="กำลังโหลด" role="status">' + h + '\x3c/div>'; };
    UX.empty = function (o) { return '<div class="ux-empty"><span class="pic">' + ico(o.icon || 'inbox') + '\x3c/span><b>' + esc(o.title) + '\x3c/b>' + (o.text ? '<p>' + esc(o.text) + '\x3c/p>' : '') + (o.act ? '<div class="act">' + o.act + '\x3c/div>' : '') + '\x3c/div>'; };
    function net() { var o = $('.ux-offline'); if (!o) { o = make('<div class="ux-offline" role="status">' + ico('wifi-off') + 'ออฟไลน์อยู่ ข้อมูลที่กรอกยังไม่หาย\x3c/div>'); d.body.appendChild(o); void o.offsetWidth; } o.classList.toggle('is-on', navigator.onLine === false); }
    w.addEventListener('offline', net); w.addEventListener('online', function () { if ($('.ux-offline')) { net(); UX.toast('กลับมาออนไลน์แล้ว', { icon: 'wifi' }); } });

    /* ================= 15. กราฟ (SVG ล้วน วาดตามความกว้างจริง) ================= */
    var tipbox = null, C = UX.chart = {};
    var cvar = function (i) { return 'var(--ux-c' + (i % 8 + 1) + ')'; };
    function tip(x, y, head, list) {
        if (!tipbox) { tipbox = make('<div class="ux-tipbox" role="status">\x3c/div>'); d.body.appendChild(tipbox); } tipbox.textContent = '';
        var h = d.createElement('div'); h.className = 'h'; h.textContent = head; tipbox.appendChild(h);
        list.forEach(function (r) { var e = d.createElement('div'), i = d.createElement('i'), b = d.createElement('b'), s = d.createElement('span'); e.className = 'r'; i.style.setProperty('--c', r.color); b.textContent = r.value; s.textContent = r.name; e.appendChild(i); e.appendChild(b); e.appendChild(s); tipbox.appendChild(e); });
        tipbox.classList.add('is-on'); var W = tipbox.offsetWidth, H = tipbox.offsetHeight; tipbox.style.left = (x + 16 + W > w.innerWidth - 8 ? Math.max(8, x - W - 16) : x + 16) + 'px'; tipbox.style.top = Math.max(8, Math.min(y - H / 2, w.innerHeight - H - 8)) + 'px';
    }
    function untip() { if (tipbox) tipbox.classList.remove('is-on'); }
    w.addEventListener('scroll', untip, { passive: true });
    function nice(max) { if (max <= 0) return { max: 1, step: .25 }; var raw = max / 4, p = Math.pow(10, Math.floor(Math.log(raw) / Math.LN10)), n = raw / p, s = (n <= 1 ? 1 : n <= 2 ? 2 : n <= 2.5 ? 2.5 : n <= 5 ? 5 : 10) * p; if (max % 1 === 0 && s % 1) s = Math.ceil(s); /* จำนวนนับไม่มีเศษบนแกน */ return { max: Math.ceil(max / s) * s, step: s }; }
    /* เส้นโค้งแบบไม่เกินค่าจริง (monotone) */
    function curve(pt) {
        var n = pt.length; if (n < 3) return 'M' + pt.map(function (p) { return p.join(','); }).join('L'); var dx = [], m = [], t = [], i;
        for (i = 0; i < n - 1; i++) { dx[i] = pt[i + 1][0] - pt[i][0]; m[i] = (pt[i + 1][1] - pt[i][1]) / dx[i]; } t[0] = m[0]; t[n - 1] = m[n - 2];
        for (i = 1; i < n - 1; i++) t[i] = m[i - 1] * m[i] <= 0 ? 0 : 3 * (dx[i - 1] + dx[i]) / ((2 * dx[i] + dx[i - 1]) / m[i - 1] + (dx[i] + 2 * dx[i - 1]) / m[i]);
        var s = 'M' + pt[0].join(','); for (i = 0; i < n - 1; i++) { var k = dx[i] / 3; s += 'C' + (pt[i][0] + k).toFixed(1) + ',' + (pt[i][1] + t[i] * k).toFixed(1) + ' ' + (pt[i + 1][0] - k).toFixed(1) + ',' + (pt[i + 1][1] - t[i + 1] * k).toFixed(1) + ' ' + pt[i + 1][0].toFixed(1) + ',' + pt[i + 1][1].toFixed(1); } return s;
    }
    /* กรอบร่วม: คำอธิบายสี ปุ่มดูเป็นตาราง วาดใหม่เมื่อความกว้างเปลี่ยน */
    function frame(el, o, box, paint) {
        var hide = {}, asTable = false; el.innerHTML = '<div class="d-flex align-items-start">' + (o.series.length > 1 ? '<ul class="ux-legend' + (box ? ' is-box' : '') + '">' + o.series.map(function (s, i) { return '<li><button type="button" aria-pressed="true" data-s="' + i + '"><i style="--c:' + (s.color || cvar(i)) + '">\x3c/i>\x3c/button>\x3c/li>'; }).join('') + '\x3c/ul>' : '') + '<span class="ux-cswitch"><button type="button" class="ux-iconbtn" data-t aria-pressed="false" title="ดูเป็นตาราง" aria-label="ดูเป็นตาราง">' + ico('table') + '\x3c/button>\x3c/span>\x3c/div><div class="ux-chart">\x3c/div>';
        $$('[data-s]', el).forEach(function (b) { b.appendChild(d.createTextNode(o.series[+b.getAttribute('data-s')].name)); }); var host = $('.ux-chart', el), W0 = 0;
        function table() { host.innerHTML = '<div style="max-height:' + (o.height || 240) + 'px;overflow:auto"><table class="ux-ctable"><thead><tr><th>' + esc(o.x || '') + '\x3c/th>' + o.series.map(function (s) { return '<th>' + esc(s.name) + '\x3c/th>'; }).join('') + '\x3c/tr>\x3c/thead><tbody>' + o.labels.map(function (l, i) { return '<tr><td>' + esc(l) + '\x3c/td>' + o.series.map(function (s) { return '<td>' + (o.fmt || num)(s.values[i]) + '\x3c/td>'; }).join('') + '\x3c/tr>'; }).join('') + '\x3c/tbody>\x3c/table>\x3c/div>'; }
        function draw() { W0 = host.clientWidth; if (!W0) return; if (asTable) table(); else paint(host, W0, o.series.map(function (s, i) { return Object.assign({ c: s.color || cvar(i), off: !!hide[i] }, s); })); }
        el.onclick = function (ev) { var b = ev.target.closest('[data-s],[data-t]'); if (!b) return; if (b.hasAttribute('data-t')) { asTable = !asTable; b.setAttribute('aria-pressed', asTable); } else { var i = +b.getAttribute('data-s'), left = o.series.filter(function (_, k) { return !hide[k]; }).length; if (!hide[i] && left < 2) return; hide[i] = !hide[i]; b.setAttribute('aria-pressed', !hide[i]); } untip(); draw(); };
        draw(); if (w.ResizeObserver) { var ro = new w.ResizeObserver(function () { if (!d.contains(host)) { ro.disconnect(); return; } if (Math.abs(host.clientWidth - W0) > 1) draw(); }); ro.observe(host); } return { draw: draw };
    }
    function axes(W, H, m, sc, f) { var s = '', v; for (v = 0; v <= sc.max + sc.step / 2; v += sc.step) { var y = Math.round(m.t + (H - m.t - m.b) * (1 - v / sc.max)) + .5; s += '<line class="' + (v ? 'g' : 'b') + '" x1="' + m.l + '" x2="' + (W - m.r) + '" y1="' + y + '" y2="' + y + '"/><text x="' + (m.l - 8) + '" y="' + (y + 4) + '" text-anchor="end">' + esc(f(v)) + '\x3c/text>'; } return s; }
    function hot(host, n, show, hide) {
        var svg = $('svg', host), i = -1; function at(x) { return show(x); } svg.addEventListener('pointermove', function (e) { i = at(e.clientX); }); svg.addEventListener('pointerdown', function (e) { i = at(e.clientX); }); svg.addEventListener('pointerleave', function () { hide(); });
        svg.addEventListener('focus', function () { if (!svg.matches || svg.matches(':focus-visible')) { i = i < 0 ? n - 1 : i; show(null, i); } }); svg.addEventListener('blur', hide); svg.addEventListener('keydown', function (e) { if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return; e.preventDefault(); i = Math.max(0, Math.min(n - 1, (i < 0 ? n - 1 : i) + (e.key === 'ArrowRight' ? 1 : -1))); show(null, i); });
    }
    /** UX.chart.line(el, {labels, series:[{name, values, color?, area?}], fmt, axis, height, title}) */
    C.line = function (el, o) {
        return frame(el, o, false, function (host, W, S) {
            var H = o.height || 240, on = S.filter(function (s) { return !s.off; }), f = o.axis || UX.short, ff = o.fmt || num, sc = nice(Math.max.apply(null, on.reduce(function (a, s) { return a.concat(s.values); }, [0]))), m = { l: 14 + 7 * String(f(sc.max)).length, r: 14, t: 12, b: 26 }, n = o.labels.length;
            var X = function (i) { return m.l + (W - m.l - m.r) * (n > 1 ? i / (n - 1) : .5); }, Y = function (v) { return m.t + (H - m.t - m.b) * (1 - v / sc.max); }, h = '<svg viewBox="0 0 ' + W + ' ' + H + '" height="' + H + '" role="img" tabindex="0" aria-label="' + esc((o.title || 'กราฟเส้น') + ' กดลูกศรซ้ายขวาเพื่อดูค่า') + '">' + axes(W, H, m, sc, f), ev = Math.max(1, Math.ceil(n / Math.max(2, Math.floor((W - m.l) / 68))));
            for (var i = n - 1; i >= 0; i -= ev) h += '<text x="' + X(i) + '" y="' + (H - 7) + '" text-anchor="' + (i === n - 1 ? 'end' : i === 0 ? 'start' : 'middle') + '">' + esc(o.labels[i]) + '\x3c/text>';
            on.forEach(function (s) { var p = s.values.map(function (v, k) { return [X(k), Y(v)]; }), c = curve(p); if (s.area || on.length === 1) h += '<path d="' + c + 'L' + X(n - 1) + ',' + Y(0) + 'L' + X(0) + ',' + Y(0) + 'Z" style="fill:' + s.c + ';opacity:.1"/>'; h += '<path class="ln" d="' + c + '" style="stroke:' + s.c + '"/>'; });
            h += '<line class="cr" y1="' + m.t + '" y2="' + (H - m.b) + '"/>' + on.map(function (s) { return '<circle class="pt" r="5" style="fill:' + s.c + '"/>'; }).join('') + '<rect x="' + m.l + '" y="0" width="' + (W - m.l - m.r) + '" height="' + H + '" fill="transparent"/>\x3c/svg>'; host.innerHTML = h;
            var svg = $('svg', host), cr = $('.cr', host), pt = $$('.pt', host);
            hot(host, n, function (cx, k) { var r = svg.getBoundingClientRect(); if (k == null) k = Math.max(0, Math.min(n - 1, Math.round((cx - r.left - m.l) / (W - m.l - m.r) * (n - 1)))); host.classList.add('is-hot'); cr.setAttribute('x1', X(k)); cr.setAttribute('x2', X(k)); var top = H; on.forEach(function (s, j) { var y = Y(s.values[k]); top = Math.min(top, y); pt[j].setAttribute('cx', X(k)); pt[j].setAttribute('cy', y); }); tip(r.left + X(k), r.top + top + 20, o.labels[k], on.map(function (s) { return { color: s.c, value: ff(s.values[k]), name: s.name }; })); return k; }, function () { host.classList.remove('is-hot'); untip(); });
        });
    };
    /** UX.chart.bars(el, {labels, series, hi: ดัชนีแท่งที่เน้น}) ชุดเดียว = เน้นแท่งล่าสุด หลายชุด = แท่งคู่ */
    C.bars = function (el, o) {
        return frame(el, o, true, function (host, W, S) {
            var H = o.height || 240, on = S.filter(function (s) { return !s.off; }), f = o.axis || UX.short, ff = o.fmt || num, sc = nice(Math.max.apply(null, on.reduce(function (a, s) { return a.concat(s.values); }, [0]))), m = { l: 14 + 7 * String(f(sc.max)).length, r: 6, t: 22, b: 26 }, n = o.labels.length, gw = (W - m.l - m.r) / n, bw = Math.min(24, (gw * .72 - 2 * (on.length - 1)) / on.length), one = o.series.length === 1, hi = o.hi == null ? n - 1 : o.hi, Y = function (v) { return m.t + (H - m.t - m.b) * (1 - v / sc.max); };
            var ev = Math.max(1, Math.ceil(n / Math.max(2, Math.floor((W - m.l) / 38)))), h = '<svg viewBox="0 0 ' + W + ' ' + H + '" height="' + H + '" role="img" tabindex="0" aria-label="' + esc((o.title || 'กราฟแท่ง') + ' กดลูกศรซ้ายขวาเพื่อดูค่า') + '">' + axes(W, H, m, sc, f);
            o.labels.forEach(function (l, i) { var x0 = m.l + gw * i + (gw - (bw * on.length + 2 * (on.length - 1))) / 2; on.forEach(function (s, j) { var x = x0 + j * (bw + 2), y = Y(s.values[i]), b = H - m.b, r = Math.min(4, bw / 2, b - y); if (s.values[i] > 0) h += '<path class="bar" data-i="' + i + '" d="M' + x + ',' + b + 'V' + (y + r) + 'Q' + x + ',' + y + ' ' + (x + r) + ',' + y + 'H' + (x + bw - r) + 'Q' + (x + bw) + ',' + y + ' ' + (x + bw) + ',' + (y + r) + 'V' + b + 'Z" style="fill:' + (one ? (i === hi ? 'var(--sb-primary)' : 'var(--sb-primary-200)') : s.c) + '"/>'; if (one && i === hi) { var lb = String(f(s.values[i])), cx = x + bw / 2, half = lb.length * 3.7; h += '<text class="endv" x="' + (cx + half > W ? W : cx) + '" y="' + (y - 7) + '" text-anchor="' + (cx + half > W ? 'end' : 'middle') + '">' + esc(lb) + '\x3c/text>'; } }); if ((n - 1 - i) % ev === 0) h += '<text x="' + (m.l + gw * (i + .5)) + '" y="' + (H - 7) + '" text-anchor="middle">' + esc(l) + '\x3c/text>'; });
            host.innerHTML = h + '<rect x="' + m.l + '" y="0" width="' + (W - m.l - m.r) + '" height="' + H + '" fill="transparent"/>\x3c/svg>'; var svg = $('svg', host), bars = $$('.bar', host);
            hot(host, n, function (cx, k) { var r = svg.getBoundingClientRect(); if (k == null) k = Math.max(0, Math.min(n - 1, Math.floor((cx - r.left - m.l) / gw))); host.classList.add('is-hot'); bars.forEach(function (b) { b.classList.toggle('is-hot', +b.getAttribute('data-i') === k); }); tip(r.left + m.l + gw * (k + .5) + bw, r.top + H / 2, o.labels[k], on.map(function (s) { return { color: one ? 'var(--sb-primary)' : s.c, value: ff(s.values[k]), name: s.name }; })); return k; }, function () { host.classList.remove('is-hot'); untip(); });
        });
    };
    /** แถบสัดส่วน items: [{label, value, color?}] ไม่เกิน 6 ส่วน ที่เหลือรวมเป็น อื่น ๆ */
    C.seg = function (el, o) {
        var it = o.items.slice(); if (it.length > 6) { var rest = it.splice(5); it.push({ label: 'อื่น ๆ', value: rest.reduce(function (a, x) { return a + x.value; }, 0) }); } var sum = it.reduce(function (a, x) { return a + x.value; }, 0) || 1, W = el.clientWidth || 320;
        el.innerHTML = '<div class="ux-seg" role="img" aria-label="' + esc(it.map(function (x) { return x.label + ' ' + Math.round(x.value / sum * 100) + '%'; }).join(', ')) + '">' + it.map(function (x, i) { var p = x.value / sum * 100; return x.value ? '<span style="flex:' + x.value + ' 0 0;background:' + (x.color || cvar(i)) + ';--k:' + (x.ink || (x.color ? '#fff' : 'var(--ux-k' + (i % 8 + 1) + ')')) + '" data-i="' + i + '">' + (W * p / 100 > 44 ? Math.round(p) + '%' : '') + '\x3c/span>' : ''; }).join('') + '\x3c/div><ul class="ux-seg-list">' + it.map(function (x, i) { return '<li><i style="--c:' + (x.color || cvar(i)) + '">\x3c/i>' + esc(x.label) + '<b>' + esc((o.fmt || num)(x.value)) + (o.unit ? ' ' + esc(o.unit) : '') + '\x3c/b><small>' + Math.round(x.value / sum * 100) + '%\x3c/small>\x3c/li>'; }).join('') + '\x3c/ul>';
        $$('.ux-seg span', el).forEach(function (s) { s.addEventListener('pointermove', function (e) { var x = it[+s.getAttribute('data-i')]; tip(e.clientX, e.clientY, x.label, [{ color: 'transparent', value: (o.fmt || num)(x.value) + (o.unit ? ' ' + o.unit : ''), name: (x.value / sum * 100).toFixed(1) + '%' }]); }); s.addEventListener('pointerleave', untip); });
    };
    /** เส้นเล็กใน KPI คืน HTML */
    C.spark = function (v, color) { if (!v || v.length < 2) return ''; var mx = Math.max.apply(null, v), mn = Math.min.apply(null, v), r = mx - mn || 1, p = v.map(function (x, i) { return [i / (v.length - 1) * 100, 34 - (x - mn) / r * 28]; }), c = curve(p); color = color || 'var(--sb-primary)'; return '<svg class="ux-spark" viewBox="0 0 100 40" preserveAspectRatio="none" aria-hidden="true"><path d="' + c + 'L100,40L0,40Z" style="fill:' + color + ';opacity:.12"/><path d="' + c + '" style="stroke:' + color + ';fill:none;stroke-width:2;vector-effect:non-scaling-stroke;stroke-linecap:round"/>\x3c/svg>'; };

    /* ================= 16. เริ่มทำงาน ================= */
    /** เปิดใช้ชิ้นส่วนใน DOM ที่เพิ่งวาด: ช่องวันที่ ช่องเงิน ช่องอังกฤษ ปุ่มดูรหัสผ่าน สิทธิ์ */
    UX.scan = function (r) {
        $$('[data-ux-date]', r).forEach(UX.date); $$('select[data-ux-combo]', r).forEach(UX.combo); $$('[data-ux-fmt]', r).forEach(UX.fmt); $$('[data-ux-en]', r).forEach(kb.watch);
        $$('[data-ux-pass]', r).forEach(function (b) { if (b._uxp) return; b._uxp = 1; b.addEventListener('click', function () { var x = $('input', b.parentNode), on = x.type === 'password'; x.type = on ? 'text' : 'password'; b.innerHTML = ico(on ? 'eye-slash' : 'eye'); b.setAttribute('aria-label', on ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน'); x.focus(); }); });
        $$('.ui-kpis', r).forEach(UX.fit); UX.perm(r);
    };
    /** UX.init({app, color, menu, actions, find, go, can}) เรียกครั้งเดียวหลังรู้ว่าใครล็อกอิน */
    UX.init = function (o) { for (var k in o || {}) cfg[k] = o[k]; if (cfg.color && !prefs.get().color) UX.theme(cfg.color); prefs.apply(); UX.scan(d); if (navigator.onLine === false) net(); };
    d.addEventListener('shown.bs.modal', function (ev) { UX.scan(ev.target); });
})(window, document);
