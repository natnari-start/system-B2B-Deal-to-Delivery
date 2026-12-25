/* ==========================================================================
   ui-laravel.js  ต่อชุดใช้ง่าย (UX) เข้ากับหน้า Laravel ที่ server เป็นคนวาด
   โหลดหลัง ui-v5.js เริ่มทำงานเองตอนหน้าโหลดเสร็จ ถ้า JS ไม่ทำงาน ฟอร์มและลิงก์ทุกตัวยังใช้ได้ตามปกติ
     UX.boot      อ่าน <script id="sbMenuData"> แล้วเปิดค้นหา ปุ่มลัด และการแสดงผล
     UX.list      หน้ารายการ <div data-ux-list>: กรอง ค้น เรียง แบ่งหน้า แผงขวา เลือกหลายรายการ โดยไม่โหลดทั้งหน้า
     UX.post      ส่ง JSON พร้อม CSRF
     data-ux-post ปุ่มทำทันที (ลบ อนุมัติ เปลี่ยนสถานะ) มีเลิกทำหรือถามยืนยัน
     data-ux-form เปิด modal เพิ่ม/แก้ไขตัวเดียวกัน พร้อมเติมค่าเดิมให้
     data-ux-chart กราฟจาก JSON ใน attribute
     data-go      ปุ่มไปหน้าอื่น
   GAS ไม่ใช้ไฟล์นี้ (ใช้ sp-shell.js + sp-ui.js)
   ========================================================================== */
(function (UX, d, w) {
    'use strict';
    function $(s, r) { return (r || d).querySelector(s); }
    function $$(s, r) { return Array.prototype.slice.call((r || d).querySelectorAll(s)); }
    function json(s, def) { try { return s ? JSON.parse(s) : def; } catch (e) { return def; } }
    function bad(e) { UX.toast((e && e.message) || 'ทำรายการไม่สำเร็จ ลองใหม่อีกครั้ง', { tone: 'danger' }); }
    var AJAX = { 'X-Requested-With': 'XMLHttpRequest' }, NET = 'เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ ตรวจอินเทอร์เน็ตแล้วลองใหม่';
    function why(st, msg) { return st === 419 || st === 401 ? 'หมดเวลาเข้าสู่ระบบ รีเฟรชหน้าแล้วลองใหม่' : st === 403 ? 'บัญชีนี้ไม่มีสิทธิ์ทำรายการนี้' : st === 404 ? 'ไม่พบรายการนี้แล้ว อาจถูกลบไปก่อนหน้า' : st >= 500 ? 'เซิร์ฟเวอร์ทำงานผิดพลาด ลองใหม่อีกครั้ง' : msg || 'ทำรายการไม่สำเร็จ ลองใหม่อีกครั้ง'; }

    /* ================= เรียก server ================= */
    /** ส่ง JSON พร้อม CSRF คืน Promise ของคำตอบ ผิดพลาดจะ reject ด้วยข้อความไทย (และ .errors ถ้ามี) */
    UX.post = function (url, data) {
        var m = $('meta[name="csrf-token"]'); UX.load(true);
        return w.fetch(url, { method: 'POST', credentials: 'same-origin', headers: Object.assign({ 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': m ? m.content : '' }, AJAX), body: JSON.stringify(data || {}) }).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (j) { UX.load(false); if (r.ok && j.ok !== false) return j; var e = new Error(j.ok === false && j.message ? j.message : why(r.status, j.message)); e.errors = j.errors; e.status = r.status; throw e; });
        }, function () { UX.load(false); throw new Error(NET); });
    };
    function page(u) { return w.fetch(u, { credentials: 'same-origin', headers: Object.assign({ Accept: 'text/html' }, AJAX) }).then(function (r) { if (!r.ok) throw new Error(why(r.status)); return r.text(); }, function () { throw new Error(NET); }); }

    /* ================= แจ้งผล (ข้ามการโหลดหน้าได้) ================= */
    /** แจ้งผลหลังโหลดหน้าใหม่ undo = {url, data} จะมีปุ่มเลิกทำ */
    UX.flash = function (msg, undo) { try { w.sessionStorage.setItem('ux:flash', JSON.stringify({ m: msg, u: undo || null })); } catch (e) { /* ปิดที่เก็บไว้ ไม่มีข้อความก็ไม่เสียหาย */ } };
    /** แจ้งผลพร้อมปุ่มเลิกทำที่ server ยืนยันจริง again = ฟังก์ชันรีเฟรชหลังคืนกลับ */
    UX.undoPost = function (msg, undo, again) {
        if (!undo || !undo.url) return UX.toast(msg);
        return UX.toast(msg, { ms: 8000, action: { label: 'เลิกทำ', run: function () { UX.post(undo.url, undo.data).then(function (r) { var t = r.message || 'คืนกลับแล้ว'; if (again) { UX.toast(t, { icon: 'arrow-counterclockwise' }); again(); } else { UX.flash(t); w.location.reload(); } }, bad); } } });
    };

    /* ================= ปุ่มทำทันที =================
       <button data-ux-post="{{ route('x.destroy', $x) }}" data-method="DELETE" data-undo="{{ route('x.restore', $x) }}" data-done="ลบแล้ว">
       ย้อนได้ = ใส่ data-undo (ไม่ต้องถามก่อน) / ย้อนไม่ได้ = ใส่ data-ask="ลบ ... ถาวรใช่ไหม" */
    /* ================= modal เพิ่ม/แก้ไขตัวเดียว =================
       เพิ่ม:  <button type="button" data-ux-form="#custForm">
       แก้ไข: <button type="button" data-ux-form="#custForm" data-title="แก้ไขลูกค้า" data-action="{{ route('customers.update', $c) }}" data-method="PUT" data-values='@json($c->only(...))'> */
    UX.form = function (sel, o) {
        o = o || {}; var m = typeof sel === 'string' ? $(sel) : sel, f = m && $('form', m), tt = m && $('.modal-title', m), md; if (!f || !w.bootstrap) return;
        if (!m._0) m._0 = { action: f.getAttribute('action'), title: tt ? tt.textContent : '', method: ($('[name="_method"]', f) || {}).value || '' };
        f.reset(); $$('[data-ux-fmt]', f).forEach(function (x) { x.dispatchEvent(new Event('input', { bubbles: true })); }); $$('[data-ux-date]', f).forEach(function (x) { if (x.uxSet) x.uxSet(UX.parseDate(x.defaultValue) || '', true); }); $$('select', f).forEach(function (x) { x.dispatchEvent(new Event('change', { bubbles: true })); });
        $$('.is-bad', f).forEach(function (x) { x.classList.remove('is-bad'); });
        f.setAttribute('action', o.action || m._0.action); if (tt) tt.textContent = o.title || m._0.title;
        md = $('[name="_method"]', f); var mt = o.method || m._0.method; if (mt && !md) { md = d.createElement('input'); md.type = 'hidden'; md.name = '_method'; f.appendChild(md); } if (md) { if (mt) md.value = mt; else md.remove(); }
        if (o.values) UX.fill(f, o.values); w.bootstrap.Modal.getOrCreateInstance(m).show(); return f;
    };
    d.addEventListener('click', function (ev) {
        var t = ev.target.closest && ev.target.closest('[data-ux-post]'), g = ev.target.closest && ev.target.closest('[data-go]'), fm = ev.target.closest && ev.target.closest('[data-ux-form]');
        if (fm) { ev.preventDefault(); UX.panel(false); UX.form(fm.getAttribute('data-ux-form'), { action: fm.getAttribute('data-action'), method: fm.getAttribute('data-method'), title: fm.getAttribute('data-title'), values: json(fm.getAttribute('data-values'), null) }); return; }
        if (t) {
            ev.preventDefault(); if (t.disabled) return;
            var ask = t.getAttribute('data-ask'), run = function () {
                var body = json(t.getAttribute('data-body'), {}), mt = t.getAttribute('data-method'), old = t.innerHTML, host = t.closest('[data-ux-list]'); if (mt) body._method = mt;
                t.disabled = true; t.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true">\x3c/span>' + (t.textContent.trim() ? ' กำลังทำรายการ' : '');
                UX.post(t.getAttribute('data-ux-post'), body).then(function (r) {
                    var msg = r.message || t.getAttribute('data-done') || 'บันทึกแล้ว', back = t.getAttribute('data-undo') || r.undo, undo = back ? { url: back, data: { token: r.token } } : null; t.disabled = false; t.innerHTML = old;
                    if (r.redirect) { UX.flash(msg, undo); w.location.href = r.redirect; } else if (host && host._uxl) { UX.panel(false); UX.undoPost(msg, undo, host._uxl.load); host._uxl.load(); } else { UX.flash(msg, undo); w.location.reload(); }
                }, function (e) { t.disabled = false; t.innerHTML = old; bad(e); });
            };
            if (ask) UX.confirm(ask, { text: t.getAttribute('data-ask-text') || '', yes: t.getAttribute('data-ask-ok') || t.textContent.trim() || 'ยืนยัน', tone: t.getAttribute('data-ask-tone') || 'danger' }).then(function (y) { if (y) run(); }); else run();
            return;
        }
        if (g && !g.closest('a')) { ev.preventDefault(); UX.cfg.go(g.getAttribute('data-go')); }
    });

    /* ช่องบังคับ: ตรวจในเครื่องก่อนส่ง (ทำงานก่อนตัวส่งแบบ AJAX ของ superapp.js) server ยังตรวจซ้ำเสมอ */
    d.addEventListener('submit', function (ev) { var f = ev.target; if (!f.matches || !f.matches('form.ux-mform, form.ux-form') || f.hasAttribute('data-no-check')) return; if (!UX.check(f)) { ev.preventDefault(); ev.stopImmediatePropagation(); } }, true);

    /* ================= หน้ารายการที่ server วาด =================
       โครง: <div data-ux-list data-key="customers" data-unit="ราย" data-ux-bulk='[...]'>
               <form class="ui-filter" method="get"> ... </form>  <div data-ux-views='[...]'>
               <div data-ux-swap="kpi|chips|body">  <aside data-ux-panel>
             </div>   ส่วน data-ux-swap ถูกแทนด้วยของใหม่จาก HTML หน้าเดียวกัน ไม่ต้องทำ API เพิ่ม */
    UX.list = function (el) {
        if (el._uxl) return el._uxl;
        var key = el.getAttribute('data-key') || 'list', form = $('form.ui-filter', el), panel = $('[data-ux-panel]', el), body = $('[data-ux-swap="body"]', el), vel = $('[data-ux-views]', el), seq = 0, pseq = 0, bulk = null, vw = null, cols = null, sel = (panel && panel.getAttribute('data-id')) || '', shown = null, CLOSE = '<button type="button" class="ux-iconbtn ui-panel-close float-end" aria-label="ปิด"><i class="bi bi-x-lg" aria-hidden="true">\x3c/i>\x3c/button>';
        function url() { return new URL(w.location.href); }
        function here(a) { return a.origin === w.location.origin && a.pathname === w.location.pathname; }
        /* query แบบเทียบกันได้: ตัดค่าว่างกับเลขหน้า แล้วเรียงชื่อ */
        function clean(sp) { var l = []; sp.forEach(function (v, k) { if (v !== '' && k !== 'page') l.push([k, v]); }); l.sort(function (a, b) { return a[0] < b[0] ? -1 : a[0] > b[0] ? 1 : 0; }); return new URLSearchParams(l).toString(); }
        function load(u, stay) {
            var my = ++seq; UX.load(true); body.style.opacity = '.55'; body.setAttribute('aria-busy', 'true');
            return page(u.href).then(function (t) {
                UX.load(false); if (my !== seq) return; var doc = new DOMParser().parseFromString(t, 'text/html'), src = $('[data-ux-list][data-key="' + key + '"]', doc);
                if (!src) { w.location.href = u.href; return; } /* ได้หน้าอื่นกลับมา เช่น หน้าเข้าสู่ระบบ */
                $$('[data-ux-swap]', el).forEach(function (x) { var n = $('[data-ux-swap="' + x.getAttribute('data-ux-swap') + '"]', src); if (n) x.innerHTML = n.innerHTML; });
                if (!stay) w.history.replaceState(null, '', u.href); $$('.ui-filter a[download]', el).forEach(function (a) { var x = new URL(a.href); x.search = u.search; a.href = x.href; }); after();
            }, function (e) { UX.load(false); if (my !== seq) return; body.style.opacity = ''; body.removeAttribute('aria-busy'); bad(e); });
        }
        function fromForm() { var u = url(), q = u.searchParams, keep = ['k', 'sort', 'dir', 'view', 'd'].map(function (n) { return [n, q.get(n)]; }); u.search = ''; new FormData(form).forEach(function (v, k) { if (String(v) !== '' && k !== 'page') u.searchParams.append(k, v); }); keep.forEach(function (x) { if (x[1] && !u.searchParams.has(x[0])) u.searchParams.set(x[0], x[1]); }); return u; }
        function toForm() {
            if (!form) return; var q = url().searchParams, n = 0;
            $$('input[name],select[name]', form).forEach(function (x) { if (x.type === 'hidden') { var dv = x.parentNode.querySelector('[data-ux-date]'); if (dv && dv.uxSet) { if (q.get(x.name)) n++; dv.uxSet(q.get(x.name) || '', true); } return; } if (x.tagName === 'SELECT' && x.name !== 'per_page' && q.get(x.name)) n++; if (x === d.activeElement && x.type === 'search') return; x.value = q.get(x.name) || ''; if (x.tagName === 'SELECT' && x.selectedIndex < 0) x.selectedIndex = 0; });
            var b = $('[data-fn]', form); if (b) b.innerHTML = n ? ' <span class="badge text-bg-primary">' + n + '\x3c/span>' : '';
        }
        function show(tr, open) {
            if (!panel || !tr) return; var my = ++pseq, u = tr.getAttribute('data-panel'); sel = tr.getAttribute('data-id'); $$('tr.is-selected', body).forEach(function (x) { x.classList.remove('is-selected'); }); tr.classList.add('is-selected');
            if (open) UX.panel(true, el); if (shown === sel || !u) return; shown = null; panel.innerHTML = UX.skel(7);
            page(u).then(function (t) {
                if (my !== pseq) return; shown = sel; panel.innerHTML = CLOSE + t; panel.scrollTop = 0; UX.scan(panel); charts(panel);
            }, function (e) { if (my === pseq) panel.innerHTML = UX.empty({ icon: 'cloud-slash', title: 'เปิดรายละเอียดไม่สำเร็จ', text: e.message }); });
        }
        function after(first) {
            body.style.opacity = ''; body.removeAttribute('aria-busy'); toForm(); UX.scan(el); var t = $('table.ui-table', body), rows = $$('tr[data-id]', body), sp = $('.ui-split', el);
            cols = t && $('th[data-col]', t) ? UX.columns(t, key) : null; if (bulk) bulk.sync(); if (vw) vw.draw(); if (sp) sp.classList.toggle('no-panel', !panel || !rows.length); shown = first && sel && $('tr[data-id="' + sel + '"]', body) ? sel : null; if (shown) panel.insertAdjacentHTML('afterbegin', CLOSE);
            if (panel && rows.length && w.innerWidth >= 1200) show(rows.filter(function (r) { return r.getAttribute('data-id') === sel; })[0] || rows[0]);
        }
        /* ตัวกรองบนมือถือ: ย้ายช่องเลือกมาอยู่ในแผ่นล่าง */
        function sheet(btn) {
            var f = $$('.f-field', form), L = UX.pop(btn, '<div class="d-grid gap-3">' + f.map(function (x, i) { var s = $('select', x), lb = $('label', x), dt = $('[data-ux-date]', x), h = dt && $('input[type=hidden][name]', x), hd = '<div class="ux-field"><label for="us_' + i + '">' + UX.esc(lb ? lb.textContent.trim() : '') + '\x3c/label>'; return s ? hd + '<select class="form-select ux-ctl" id="us_' + i + '" data-sf="' + UX.esc(s.name) + '">' + s.innerHTML + '\x3c/select>\x3c/div>' : h ? hd + '<input class="form-control ux-ctl" id="us_' + i + '" data-ux-date name="sd_' + i + '" value="' + UX.esc(h.value) + '">\x3c/div>' : ''; }).join('') + '<div class="d-flex gap-2"><button type="button" class="btn btn-light flex-fill" data-clr>ล้าง\x3c/button><button type="button" class="btn btn-primary flex-fill" data-ok>ดูผลลัพธ์\x3c/button>\x3c/div>\x3c/div>', { title: 'ตัวกรอง', icon: 'sliders' });
            UX.scan(L.el); $$('[data-sf]', L.el).forEach(function (x) { x.value = $('select[name="' + x.getAttribute('data-sf') + '"]', form).value; });
            L.el.addEventListener('click', function (ev) { if (ev.target.closest('[data-clr]')) { $$('[data-sf]', L.el).forEach(function (x) { x.selectedIndex = 0; }); $$('[data-ux-date]', L.el).forEach(function (x) { if (x.uxSet) x.uxSet('', true); }); } if (ev.target.closest('[data-ok]')) { $$('[data-sf]', L.el).forEach(function (x) { $('select[name="' + x.getAttribute('data-sf') + '"]', form).value = x.value; }); f.forEach(function (x, i) { var n = $('[name="sd_' + i + '"]', L.el), dt = $('[data-ux-date]', x); if (n && dt && dt.uxSet) dt.uxSet(n.value, true); }); L.close(); load(fromForm()); } });
        }
        if (form) {
            form.addEventListener('submit', function (ev) { ev.preventDefault(); clearTimeout(form._t); load(fromForm()); });
            form.addEventListener('change', function (ev) { if (ev.target.type !== 'search' && ev.target.name) load(fromForm()); });
            form.addEventListener('input', function (ev) { if (ev.target.type === 'search') { clearTimeout(form._t); form._t = setTimeout(function () { load(fromForm()); }, 300); } });
        }
        el.addEventListener('click', function (ev) {
            var t = ev.target, a = t.closest('a[href]'), tr = t.closest('tr[data-id]'), x;
            if ((x = t.closest('[data-ux-cols]'))) { if (cols) cols.open(x); return; } if ((x = t.closest('[data-ux-filters]'))) { sheet(x); return; }
            if (a && a.closest('[data-ux-swap],.ui-filter') && here(a) && !a.target && !a.hasAttribute('download') && !ev.ctrlKey && !ev.metaKey && !ev.shiftKey) { ev.preventDefault(); load(new URL(a.href)); if (a.closest('.ui-pager')) el.scrollIntoView({ block: 'start' }); return; }
            if (tr && !t.closest('a,button,input,select,label,.ck')) { if (panel) show(tr, true); else if (tr.getAttribute('data-href')) w.location.href = tr.getAttribute('data-href'); }
        });
        el.addEventListener('change', function (ev) { if (ev.target.hasAttribute('data-ux-per')) { var u = url(); u.searchParams.set('per_page', ev.target.value); u.searchParams.delete('page'); load(u); } });
        el.addEventListener('keydown', function (ev) {
            var tr = ev.target; if (!tr.matches || !tr.matches('tr[data-id]')) return;
            if (ev.key === 'Enter') { if (panel) show(tr, true); else if (tr.getAttribute('data-href')) w.location.href = tr.getAttribute('data-href'); }
            if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') { var n = ev.key === 'ArrowDown' ? tr.nextElementSibling : tr.previousElementSibling; if (n && n.hasAttribute('data-id')) { ev.preventDefault(); n.focus(); show(n); } }
        });
        /* ทำหลายรายการ: data-ux-bulk='[{"label":"ลบ","icon":"trash3","tone":"danger","url":"...","undo":"...","ask":"..."}]' ส่ง {ids:[...]} */
        var acts = json(el.getAttribute('data-ux-bulk'), []);
        if (acts.length) bulk = UX.bulk(body, { unit: el.getAttribute('data-unit') || 'รายการ', actions: acts.map(function (a) { return { label: a.label, icon: a.icon, tone: a.tone, run: function (ids, clear) {
            if (a.get) { w.location.href = a.get + (a.get.indexOf('?') < 0 ? '?' : '&') + 'ids=' + encodeURIComponent(ids.join(',')); return; }
            var go = function () { UX.post(a.url, { ids: ids }).then(function (r) { clear(); UX.undoPost(r.message || a.label + 'แล้ว ' + ids.length + ' รายการ', a.undo ? { url: a.undo, data: { ids: ids, token: r.token } } : null, api.load); api.load(); }, bad); };
            if (a.ask) UX.confirm(a.ask.replace('{n}', ids.length), { yes: a.label, tone: a.tone === 'danger' ? 'danger' : 'primary' }).then(function (y) { if (y) go(); }); else go();
        } }; }) });
        if (vel) vw = UX.views(vel, { key: key, presets: json(vel.getAttribute('data-ux-views'), []).map(function (v) { return { label: v.label, state: clean(new URLSearchParams(v.q || '')) }; }), get: function () { return clean(url().searchParams); }, set: function (q) { var u = url(); u.search = q; load(u); } });
        var api = el._uxl = { load: function () { return load(url(), true); }, go: function (q) { var u = url(); u.search = q; return load(u); }, select: function (id) { show($('tr[data-id="' + String(id).replace(/["\\]/g, '') + '"]', body), true); } };
        w.addEventListener('popstate', function () { if (d.contains(el)) load(url(), true); });
        after(true); return api;
    };

    /* ================= กราฟจาก JSON =================
       <div data-ux-chart='{"type":"line","labels":[...],"series":[{"name":"รายรับ","values":[...]}],"unit":"baht"}'></div> */
    var FMT = { baht: function (v) { return '฿' + UX.num(v); }, int: function (v) { return UX.num(v); }, pct: function (v) { return UX.num(v, 1) + '%'; } };
    function charts(r) {
        $$('[data-ux-spark]', r).forEach(function (x) { x.outerHTML = UX.chart.spark(json(x.getAttribute('data-ux-spark'), []), x.getAttribute('data-color') || undefined); });
        $$('[data-ux-chart]', r).forEach(function (x) {
            if (x._uxc) return; x._uxc = 1; var o = json(x.getAttribute('data-ux-chart'), null); if (!o) return; o.fmt = FMT[o.unit] || FMT.int;
            var none = o.type === 'seg' ? !(o.items || []).some(function (i) { return +i.value; }) : !(o.labels || []).length;
            if (none) { x.innerHTML = UX.empty({ icon: 'bar-chart', title: 'ยังไม่มีข้อมูล', text: o.empty || 'เมื่อมีรายการ กราฟจะแสดงตรงนี้' }); return; }
            if (o.type === 'seg') UX.chart.seg(x, o); else if (UX.chart[o.type]) UX.chart[o.type](x, o);
        });
    }
    UX.charts = charts;

    /* ================= เริ่มทำงาน ================= */
    function openModal(id) { var m = /^[\w-]+$/.test(id || '') && d.getElementById(id); if (!m || !m.classList.contains('modal') || !w.bootstrap) return; if ($('form.ux-mform', m)) UX.form(m); else w.bootstrap.Modal.getOrCreateInstance(m).show(); }
    UX.boot = function () {
        var o = json(($('#sbMenuData') || {}).textContent, {}), out = {};
        (o.links || []).forEach(function (x) { if (x.external) out[x.url] = 1; });
        var acts = (o.actions || []).map(function (a) { var x = { label: a.label, icon: a.icon || 'lightning', key: a.key, kw: a.kw || '' }; if (a.modal && d.getElementById(a.modal)) x.run = function () { openModal(a.modal); }; else x.go = a.url; return x; }).filter(function (a) { return a.run || a.go; });
        UX.init({
            app: o.app || 'app', color: o.color || '', userColor: !!o.userColor, actions: acts,
            menu: (o.links || []).map(function (x) { return { label: x.label, icon: x.icon, group: x.group, go: x.url, kw: x.keywords || '' }; }),
            go: function (u) { if (out[u]) w.open(u, '_blank', 'noopener'); else w.location.href = u; },
            find: o.find ? function (q) { return w.fetch(o.find + (o.find.indexOf('?') < 0 ? '?' : '&') + 'q=' + encodeURIComponent(q), { credentials: 'same-origin', headers: Object.assign({ Accept: 'application/json' }, AJAX) }).then(function (r) { return r.ok ? r.json() : []; }).then(function (l) { return (l || []).map(function (x) { return { label: x.label, sub: x.sub, icon: x.icon, go: x.url }; }); }); } : null
        });
        if (o.here && o.here.url) UX.visit({ label: o.here.label, icon: o.here.icon, go: o.here.url, sub: o.here.group });
        UX.keys(acts.filter(function (a) { return /^[A-Z]$/.test(a.key || ''); }).map(function (a) { return { code: 'Key' + a.key, show: a.key, label: a.label, run: a.run || function () { UX.cfg.go(a.go); } }; }));
        $$('[data-ux-list]').forEach(UX.list); charts(d); if ($('.ux-fab')) UX.fab($('.ux-fab'));
        $$('form[data-ux-draft]').forEach(function (f) { f._draft = UX.draft(f, { key: f.getAttribute('data-ux-draft') }); f.addEventListener('submit', function () { f._draft.clear(); }); });
        $$('.ux-drop').forEach(function (b) { if (!b._ux) { b._ux = 1; UX.drop(b, { multiple: !!$('input[multiple]', b) }); } });
        $$('.modal form.ux-mform').forEach(function (f) { var m = f.closest('.modal'); m.addEventListener('shown.bs.modal', function () { if (m._g) m._g.reset(); else m._g = UX.guard(m, f); }); });
        var fl = null; try { fl = json(w.sessionStorage.getItem('ux:flash'), null); w.sessionStorage.removeItem('ux:flash'); } catch (e) { fl = null; } if (fl && fl.m) UX.undoPost(fl.m, fl.u);
        /* ลิงก์จากค้นหาหรือปุ่มลัดเปิดฟอร์มได้ทันที: ?open=addCustomer */
        var u = new URL(w.location.href), op = u.searchParams.get('open'); if (op) { u.searchParams.delete('open'); w.history.replaceState(null, '', u.href); openModal(op); }
    };
    if (d.readyState === 'loading') d.addEventListener('DOMContentLoaded', UX.boot); else UX.boot();
})(window.UX, document, window);
