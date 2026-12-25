/* Storefront kit: แกลเลอรี เมนูมือถือ และฟอร์มติดต่อ ไม่พึ่งไลบรารีอื่น - Developed by Naiyachon Ponthong */
(function (d, w) {
    'use strict';
    function $(s, r) { return (r || d).querySelector(s); }
    function $$(s, r) { return Array.prototype.slice.call((r || d).querySelectorAll(s)); }
    var root = d.body, timer;
    function toast(t) { var b = $('.sf-toast'); if (!b) { b = d.createElement('div'); b.className = 'sf-toast'; b.setAttribute('role', 'status'); root.appendChild(b); } b.textContent = t; b.offsetWidth; b.classList.add('is-on'); clearTimeout(timer); timer = setTimeout(function () { b.classList.remove('is-on'); }, 2600); }

    /* ---------- ตัวกรอง ---------- */
    d.addEventListener('toggle', function (ev) { var x = ev.target; if (x.matches && x.matches('.sf-dd') && x.open) $$('.sf-dd[open]').forEach(function (y) { if (y !== x) y.open = false; }); }, true);
    d.addEventListener('click', function (ev) { $$('.sf-dd[open]').forEach(function (x) { if (!x.contains(ev.target) || ev.target.closest('[data-shut]')) x.open = false; }); });
    d.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') { $$('.sf-dd[open]').forEach(function (x) { x.open = false; $('summary', x).focus(); }); nav(false); } });
    // ช่องที่ว่างไม่ต้องติดไปในลิงก์
    $$('form[data-clean]').forEach(function (f) { f.addEventListener('submit', function () { $$('input,select', f).forEach(function (x) { if (!x.value || (x.name === 'sort' && x.value === 'new')) x.disabled = true; }); setTimeout(function () { $$('input,select', f).forEach(function (x) { x.disabled = false; }); }, 400); }); });
    $$('[data-go]').forEach(function (x) { x.addEventListener('change', function () { x.form.requestSubmit(); }); });
    $$('[data-comma]').forEach(function (x) { var f = function () { var v = x.value.replace(/\D/g, ''); x.value = v ? Number(v).toLocaleString('en-US') : ''; }; x.addEventListener('input', f); f(); });

    /* ---------- เมนูมือถือ ---------- */
    function nav(on) { var n = $('.sf-nav'); if (!n) return; n.classList.toggle('is-open', on); $$('[data-nav]').forEach(function (b) { b.setAttribute('aria-expanded', on); }); if (on) $('a', n).focus(); }
    d.addEventListener('click', function (ev) { var b = ev.target.closest('[data-nav]'), n = $('.sf-nav.is-open'); if (b) nav(!n); else if (n && !n.contains(ev.target)) nav(false); });

    /* ---------- แถบเลื่อน ---------- */
    function rail(r) {
        if (r._sf) return; r._sf = 1;
        var u = $(r.getAttribute('data-rail') || 'ul', r), p = d.createElement('button'), n = d.createElement('button');
        p.type = n.type = 'button'; p.className = 'sf-arrow is-prev'; n.className = 'sf-arrow'; p.setAttribute('aria-label', 'เลื่อนกลับ'); n.setAttribute('aria-label', 'เลื่อนต่อ'); p.innerHTML = '<i class="bi bi-chevron-left" aria-hidden="true"></i>'; n.innerHTML = '<i class="bi bi-chevron-right" aria-hidden="true"></i>'; r.appendChild(p); r.appendChild(n);
        function go(k) { u.scrollBy({ left: k * u.clientWidth * .8, behavior: 'smooth' }); }
        p.onclick = function () { go(-1); }; n.onclick = function () { go(1); };
        function see() { p.hidden = u.scrollLeft < 8; n.hidden = u.scrollLeft + u.clientWidth > u.scrollWidth - 8; var c = $('.n', r), li = u.children; if (c && li.length) { var i = Math.round(u.scrollLeft / Math.max(1, (u.scrollWidth - u.clientWidth)) * (li.length - 1)) || 0; c.textContent = (i + 1) + ' / ' + li.length; } }
        u.addEventListener('scroll', see, { passive: true }); w.addEventListener('resize', see); see(); var cur = $('[aria-current]', u); if (cur) u.scrollLeft = Math.max(0, cur.offsetLeft - 40);
    }

    /* ---------- ดูรูปเต็มจอ ---------- */
    var pics = [], dl, at = 0;
    function show(i) { at = (i + pics.length) % pics.length; $('img', dl).src = pics[at].getAttribute('data-full'); $('span', dl).textContent = (at + 1) + ' / ' + pics.length; }
    function viewer() {
        if (dl) return; var x0;
        dl = d.createElement('dialog'); dl.className = 'sf-dlg sf-view'; dl.setAttribute('aria-label', 'รูปเต็มจอ'); dl.innerHTML = '<img alt=""><span></span><button class="sf-round p" aria-label="รูปก่อนหน้า"><i class="bi bi-chevron-left"></i></button><button class="sf-round q" aria-label="รูปถัดไป"><i class="bi bi-chevron-right"></i></button><button class="sf-round x" aria-label="ปิด"><i class="bi bi-x-lg"></i></button>'; root.appendChild(dl);
        $('.p', dl).onclick = function () { show(at - 1); }; $('.q', dl).onclick = function () { show(at + 1); }; $('.x', dl).onclick = function () { dl.close(); };
        dl.addEventListener('keydown', function (ev) { if (ev.key === 'ArrowLeft') show(at - 1); if (ev.key === 'ArrowRight') show(at + 1); });
        dl.addEventListener('touchstart', function (ev) { x0 = ev.changedTouches[0].clientX; }, { passive: true }); dl.addEventListener('touchend', function (ev) { var m = ev.changedTouches[0].clientX - x0; if (Math.abs(m) > 45) show(at + (m < 0 ? 1 : -1)); }, { passive: true });
    }
    d.addEventListener('click', function (ev) { var b = ev.target.closest('[data-full]'); if (!b) return; pics = $$('[data-full]'); viewer(); show(pics.indexOf(b)); $('.p', dl).hidden = $('.q', dl).hidden = pics.length < 2; dl.showModal(); });

    /* ---------- แชร์ ---------- */
    d.addEventListener('click', function (ev) { var b = ev.target.closest('[data-share]'); if (!b) return; var u = b.getAttribute('data-share'); if (navigator.share) navigator.share({ title: d.title, url: u }).catch(function () { /* ผู้ใช้กดปิด */ }); else if (navigator.clipboard) navigator.clipboard.writeText(u).then(function () { toast('คัดลอกลิงก์แล้ว'); }); else w.prompt('คัดลอกลิงก์นี้', u); });

    /* ---------- ฟอร์มติดต่อ ---------- */
    d.addEventListener('click', function (ev) {
        var o = ev.target.closest('[data-dlg]'); if (o) { $(o.getAttribute('data-dlg')).showModal(); return; }
        if (ev.target.closest('[data-close]')) ev.target.closest('dialog').close(); else if (ev.target.matches && ev.target.matches('dialog.sf-dlg')) ev.target.close();
    });
    function bad(f, n, m) { var x = $('[name="' + n + '"],[name="' + n + '[]"]', f), b = x && (x.closest('.sf-f') || x.closest('.sf-check')); if (!b) return false; b.classList.add('is-bad'); var e = d.createElement('div'); e.className = 'sf-err'; e.setAttribute('role', 'alert'); e.textContent = m; if (b.matches('.sf-check')) b.after(e); else b.appendChild(e); return x; }
    $$('form[data-lead]').forEach(function (f) {
        f.addEventListener('submit', function (ev) {
            ev.preventDefault(); var b = $('[type=submit]', f), old = b.innerHTML; if (b.disabled) return; b.disabled = true; b.textContent = 'กำลังส่ง'; $$('.is-bad', f).forEach(function (x) { x.classList.remove('is-bad'); }); $$('.sf-err', f).forEach(function (x) { x.remove(); });
            fetch(f.action, { method: 'POST', body: new FormData(f), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { s: r.status, j: j }; }); }).then(function (r) {
                if (r.j.ok) { var k = d.createElement('div'); k.className = 'sf-done'; k.setAttribute('role', 'status'); k.innerHTML = '<i class="bi bi-check-circle" aria-hidden="true"></i><h2></h2><p>ถ้ารีบโทรหาเราได้เลย</p>' + (f.closest('dialog') ? '<p style="margin-top:16px"><button type="button" class="sf-btn" data-close>ปิด</button></p>' : ''); $('h2', k).textContent = r.j.message; f.replaceWith(k); k.scrollIntoView({ block: 'center' }); return; }
                b.disabled = false; b.innerHTML = old; var first; Object.keys(r.j.errors || {}).forEach(function (n) { var x = bad(f, n.split('.')[0], r.j.errors[n][0]); first = first || x; }); if (first) first.focus(); else toast(r.s === 419 ? 'เปิดหน้านี้ไว้นานเกินไป รีเฟรชแล้วส่งใหม่' : r.j.message || 'ส่งไม่สำเร็จ ลองใหม่อีกครั้ง');
            }, function () { b.disabled = false; b.innerHTML = old; toast('เชื่อมต่อไม่ได้ ตรวจอินเทอร์เน็ตแล้วลองใหม่'); });
        });
    });

    /* เรียกซ้ำได้หลังวาดเนื้อหาใหม่ (หน้าที่วาดด้วย storefront-render.js) */
    function refresh() { $$('[data-rail]').forEach(rail); }
    refresh(); w.SF = w.SF || {}; w.SF.refresh = refresh;
})(document, window);
