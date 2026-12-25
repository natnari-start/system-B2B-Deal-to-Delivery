/* DealOne: ช่องที่แสดงตามค่าของช่องอื่น data-when="kind=customer|source" ช่องที่ซ่อนไม่ถูกตรวจ */
(function (d) {
    'use strict';
    function all(s, r) { return Array.prototype.slice.call(r.querySelectorAll(s)); }
    function val(f, n) { var r = f.querySelector('[name="' + n + '"]:checked') || f.querySelector('[name="' + n + '"]:not([type=radio]):not([type=checkbox])'); return r ? r.value : ''; }
    function paint(f) {
        all('[data-when]', f).forEach(function (x) {
            var on = x.getAttribute('data-when').split('&').every(function (c) { var p = c.split('='); return p[1].split('|').indexOf(val(f, p[0])) >= 0; }), a = on ? 'data-req-off' : 'data-req', b = on ? 'data-req' : 'data-req-off';
            x.hidden = !on;
            if (x.hasAttribute(a)) { x.setAttribute(b, x.getAttribute(a)); x.removeAttribute(a); }
        });
    }
    all('form', d).filter(function (f) { return f.querySelector('[data-when]'); }).forEach(function (f) {
        paint(f); f.addEventListener('change', function () { paint(f); });
        var m = f.closest('.modal'); if (m) m.addEventListener('show.bs.modal', function () { paint(f); });
    });
})(document);

/* DealOne: ปุ่มแท็กในฟอร์มลีด กดเพิ่ม กดซ้ำเอาออก */
(function (d) {
    'use strict';
    var box = d.querySelector('[name="tags"]');
    if (!box) return;
    function list() { return box.value.split(',').map(function (x) { return x.trim(); }).filter(Boolean); }
    function paint() { var a = list(); Array.prototype.forEach.call(d.querySelectorAll('[data-tag]'), function (b) { var on = a.indexOf(b.getAttribute('data-tag')) >= 0; b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', on); }); }
    d.addEventListener('click', function (ev) {
        var b = ev.target.closest && ev.target.closest('[data-tag]'); if (!b) return;
        var a = list(), t = b.getAttribute('data-tag'), i = a.indexOf(t);
        if (i >= 0) a.splice(i, 1); else a.push(t);
        box.value = a.join(', '); box.dispatchEvent(new Event('change', { bubbles: true })); paint();
    });
    box.addEventListener('input', paint); box.addEventListener('change', paint); paint();
})(document);

/* ฟอร์มโทร: เพิ่มสินค้าที่คุย / ฟอร์มอีเมล: เพิ่มช่องลิงก์ และเตือนเมื่อคัดลอกก่อนบันทึก */
(function (d) {
    'use strict';
    var add = d.querySelector('[data-pitch-add]'), box = d.querySelector('.dl-pitch');
    if (add && box) {
        add.addEventListener('change', function () {
            var id = add.value, name = add.options[add.selectedIndex].text, have = box.querySelector('[name="products[' + id + ']"]'), first = box.querySelector('select'), row, s;
            if (!id) return;
            add.value = '';
            if (have) { have.focus(); return; }
            row = d.createElement('div'); row.className = 'dl-pr';
            s = d.createElement('span'); s.textContent = name; row.appendChild(s);
            if (first) { s = first.cloneNode(true); } else { s = d.createElement('select'); s.className = 'form-select'; [['', 'ไม่ได้คุย'], ['high', 'สนใจมาก'], ['some', 'สนใจ'], ['low', 'สนใจน้อย'], ['none', 'ไม่สนใจ'], ['unasked', 'ไม่ได้สอบถาม']].forEach(function (o) { s.add(new Option(o[1], o[0])); }); }
            s.name = 'products[' + id + ']'; s.setAttribute('aria-label', 'ความสนใจต่อ ' + name); s.value = 'unasked';
            row.appendChild(s); box.appendChild(row); s.focus();
        });
    }
    var links = d.querySelector('[data-links]'), more = d.querySelector('[data-link-add]');
    if (links && more) more.addEventListener('click', function () {
        var all = links.querySelectorAll('.dl-link2'), row = all[all.length - 1].cloneNode(true);
        Array.prototype.forEach.call(row.querySelectorAll('input'), function (x) { x.value = ''; x.name = x.name.replace(/\[\d+\]/, '[' + all.length + ']'); });
        links.insertBefore(row, more); row.querySelector('input').focus();
    });
    // ปุ่มคัดลอกใช้ข้อความที่บันทึกล่าสุด แก้แล้วยังไม่บันทึกต้องไม่ได้ฉบับเก่าไปโดยไม่รู้
    var mail = d.getElementById('mailForm'), dirty = false;
    if (mail) {
        mail.addEventListener('input', function () { dirty = true; });
        d.addEventListener('click', function (ev) {
            if (dirty && ev.target.closest && ev.target.closest('[data-dl-copy]')) { ev.preventDefault(); ev.stopImmediatePropagation(); window.UX.toast('มีข้อความที่ยังไม่ได้บันทึก กดบันทึกร่างก่อนคัดลอก', { tone: 'danger' }); }
        }, true);
    }
})(document);

/* แผนชนกัน: หยิบค่าของอีกฉบับมาใส่ช่องเดียวกัน */
(function (d) {
    'use strict';
    d.addEventListener('click', function (ev) {
        var b = ev.target.closest && ev.target.closest('[data-take]'), f = d.getElementById('planForm');
        if (!b || !f) return;
        window.UX.fill(f, JSON.parse(b.getAttribute('data-take'))); b.disabled = true; b.textContent = 'ใช้แล้ว';
    });
})(document);

/* แถบขั้นของดีลบนมือถือ เลื่อนให้เห็นขั้นปัจจุบัน */
(function (d) {
    'use strict';
    var box = d.querySelector('.dl-steps'), now = box && box.querySelector('[aria-current]');
    if (now) box.scrollLeft = now.offsetLeft - box.offsetLeft - (box.clientWidth - now.offsetWidth) / 2;
})(document);

/* แผนของดีล: แนวทางจากคู่มือตามจุดติด เติมเฉพาะช่องที่ยังว่าง */
(function (d) {
    'use strict';
    var box = d.getElementById('tip'), f = d.getElementById('planForm');
    if (!box || !f) return;
    var g = JSON.parse(box.getAttribute('data-guides')), sel = f.querySelector('[name="blocker"]'), filled = {};
    function val(n) { var x = f.querySelector('[name="' + n + '"]'); return x ? x.value.trim() : ''; }
    function paint() {
        box.hidden = !g[sel.value];
        Array.prototype.forEach.call(box.querySelectorAll('[data-tip]'), function (x) { x.hidden = x.getAttribute('data-tip') !== sel.value; });
    }
    sel.addEventListener('change', paint); paint();
    box.querySelector('[data-tip-use]').addEventListener('click', function () {
        var v = g[sel.value], put = {}, kept = 0;
        if (!v) return;
        ['approach', 'next_step', 'review_on'].forEach(function (k) {
            // ช่องที่ระบบเติมให้และยังไม่ถูกแก้ เปลี่ยนตามจุดติดใหม่ได้
            if (val(k) === '' || val(k) === filled[k]) { put[k] = v[k]; if (k === 'next_step') put.next_type = v.next_type; } else { kept++; }
        });
        window.UX.fill(f, put);
        Object.keys(put).forEach(function (k) { filled[k] = val(k); });
        window.UX.toast(kept ? 'เติมช่องที่ว่างแล้ว ข้อความที่คุณเขียนไว้ไม่ถูกทับ' : 'ใส่แนวทางแล้ว ปรับให้ตรงกับลูกค้ารายนี้ก่อนบันทึก');
    });
})(document);

/* แก้คู่มือ: ปุ่มจัดรูปแบบและตัวอย่าง */
(function (d) {
    'use strict';
    var f = d.getElementById('mdForm'), t = f && f.querySelector('[name="body"]'), out = d.getElementById('mdView'), timer, seq = 0;
    if (!t || !out) return;
    function draw() {
        var n = ++seq;
        fetch(f.getAttribute('data-preview'), { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': d.querySelector('meta[name="csrf-token"]').content }, body: JSON.stringify({ body: t.value }) })
            .then(function (r) { return r.ok ? r.json() : null; }).then(function (r) { if (r && n === seq) out.innerHTML = r.html; }).catch(function () {});
    }
    t.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(draw, 600); });
    f.addEventListener('click', function (ev) {
        var b = ev.target.closest && ev.target.closest('[data-md]'); if (!b) return;
        var k = b.getAttribute('data-md'), a = t.selectionStart, z = t.selectionEnd, s = t.value.slice(a, z), r;
        if (k === 'b') { r = '**' + (s || 'ข้อความ') + '**'; } else {
            a = t.value.lastIndexOf('\n', a - 1) + 1; s = t.value.slice(a, z);
            r = (s || 'ข้อความ').split('\n').map(function (l, i) { return ({ h: '## ', ul: '- ', ol: (i + 1) + '. ', q: '> ' })[k] + l; }).join('\n');
        }
        t.setRangeText(r, a, z, 'select'); t.focus(); t.dispatchEvent(new Event('input', { bubbles: true }));
    });
})(document);

/* ปุ่ม AI: ขอ รอ แสดงผล และใส่ลงฟอร์มเมื่อคนกดเท่านั้น */
(function (d) {
    'use strict';
    function all(s, r) { return Array.prototype.slice.call(r.querySelectorAll(s)); }
    function call(url, body) {
        return fetch(url, { method: body ? 'POST' : 'GET', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': d.querySelector('meta[name="csrf-token"]').content }, body: body ? JSON.stringify(body) : undefined })
            .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) { j.ok = false; j.http = r.status; j.message = r.status === 419 ? 'หน้านี้เปิดค้างไว้นาน รีเฟรชแล้วลองใหม่' : r.status === 429 ? 'กดถี่เกินไป รอ 1 นาทีแล้วลองใหม่' : j.message || 'ทำงานไม่สำเร็จ ลองใหม่อีกครั้ง'; } return j; }); });
    }
    function bad(m) { window.UX.toast(m, { tone: 'danger' }); }
    function text(title, t) {
        var m = d.getElementById('aiText'), b;
        if (!m) {
            m = d.createElement('div'); m.id = 'aiText'; m.className = 'modal fade'; m.tabIndex = -1; m.setAttribute('aria-hidden', 'true');
            m.innerHTML = '<div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h2 class="modal-title h5"></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button></div><div class="modal-body"><p class="text-muted">ชื่อคนถูกแทนด้วยป้าย เช่น [P1] เบอร์และอีเมลถูกตัดออก ถ้ายังเห็นชื่อใคร ให้แก้ในข้อมูลก่อนกดส่ง</p><pre class="dl-ai-pre" tabindex="0"></pre></div></div></div>';
            d.body.appendChild(m);
        }
        b = m.querySelector('pre'); b.textContent = t; m.querySelector('h2').textContent = title; window.bootstrap.Modal.getOrCreateInstance(m).show();
    }
    function wire(box) {
        var go = box.querySelector('[data-ai-go]'), wait = box.querySelector('.dl-ai-w'), say = box.querySelector('[data-ai-say]'), out = box.querySelector('[data-ai-out]'), busy = false, timer, seq = 0;
        function form() { return box.closest('form'); }
        function body() { var b = { job: box.getAttribute('data-ai'), id: +box.getAttribute('data-id') }, f = box.getAttribute('data-from'); if (f) b.text = form().querySelector('[name="' + f + '"]').value; return b; }
        function set(on) { busy = on; go.disabled = on; wait.hidden = !on; clearInterval(timer); if (on) { var t = 0; say.textContent = 'กำลังอ่านหลักฐาน'; timer = setInterval(function () { t++; say.textContent = t < 15 ? 'AI กำลังเขียน ' + t + ' วินาที' : t < 60 ? 'ใช้เวลานานกว่าปกติ ' + t + ' วินาที ทำอย่างอื่นรอได้' : 'ยังรออยู่ ปิดหน้านี้ได้ ระบบทำต่อให้'; }, 1000); } }
        function done(r) { set(false); if (r.html) { out.innerHTML = r.html; out.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); } else { bad(r.message || 'AI ทำงานไม่สำเร็จ ทำต่อด้วยมือได้'); } }
        function poll(id, my, n) { if (my !== seq) return; if (n > 60) { set(false); bad('AI ยังไม่ตอบ กลับมาดูอีกครั้งภายหลัง'); return; } setTimeout(function () { call(box.getAttribute('data-runs') + '/' + id).then(function (r) { if (my !== seq) return; if (r.status === 'done' || r.status === 'failed' || r.http) done(r); else poll(id, my, n + 1); }).catch(function () { poll(id, my, n + 1); }); }, 3000); }
        function run(again) {
            if (busy) return;
            var b = body(), my = ++seq; if (again) b.again = 1;
            if ('text' in b && b.text.trim().length < 5) { bad('จดสิ่งที่คุยก่อน แล้วให้ AI แยกให้'); return; }
            set(true);
            call(box.getAttribute('data-start'), b).then(function (r) {
                if (!r.ok || r.html) { done(r); return; }
                // เซิร์ฟเวอร์บางที่ตัดคำขอที่นาน ถ้าหลุดให้ถามสถานะแทน
                call(box.getAttribute('data-runs') + '/' + r.id + '/work', {}).then(function (x) { if (my !== seq) return; if (x.status === 'done' || x.status === 'failed') done(x); else poll(r.id, my, 0); }).catch(function () { poll(r.id, my, 0); });
            }).catch(function () { done({ message: 'ต่ออินเทอร์เน็ตไม่ได้ ลองใหม่อีกครั้ง' }); });
        }
        function used(b) { var u = b.getAttribute('data-used'); if (u) call(u, { verdict: 'used' }); }
        box.addEventListener('click', function (ev) {
            var t = ev.target.closest && ev.target.closest('button'), f = form(), n = 0; if (!t || !box.contains(t)) return;
            if (t === go) run(false);
            else if (t.hasAttribute('data-ai-again')) run(true);
            else if (t.hasAttribute('data-ai-look')) { t.disabled = true; call(box.getAttribute('data-preview'), body()).then(function (r) { t.disabled = false; if (r.ok) text('ข้อความที่จะส่งให้ AI', r.text); else bad(r.message); }); }
            else if (t.hasAttribute('data-ai-sent')) call(t.getAttribute('data-ai-sent')).then(function (r) { text('ข้อความที่ส่งให้ AI', r.text || r.message); });
            else if (t.hasAttribute('data-ai-close')) out.innerHTML = '';
            else if (t.hasAttribute('data-ai-put')) {
                var v = JSON.parse(t.getAttribute('data-ai-put')), old = Object.keys(v).some(function (k) { var x = f.querySelector('[name="' + k + '"]'); return x && x.value.trim() !== '' && x.value !== x.defaultValue; });
                (old ? window.UX.confirm('แทนข้อความที่คุณแก้ไว้ ?', { text: 'หัวเรื่องและเนื้อหาในฟอร์มจะถูกแทนด้วยร่างนี้', yes: 'แทนเลย', tone: 'info' }) : Promise.resolve(true)).then(function (y) { if (!y) return; window.UX.fill(f, v); f.dispatchEvent(new Event('input', { bubbles: true })); used(t); out.innerHTML = ''; window.UX.toast('ใส่ร่างแล้ว ตรวจตัวเลขและคำยืนยันก่อนส่ง'); });
            } else if (t.hasAttribute('data-ai-fill')) {
                all('[data-ai-item]:checked', box).forEach(function (c) {
                    var p = JSON.parse(c.getAttribute('data-ai-item')), x = f.querySelector('[name="' + p[0] + '"]'), o = {}; n++;
                    if (p[0] === 'needs' || p[0] === 'promise') { var have = x.value.split('\n').map(function (l) { return l.replace(/^[-•\s]+/, '').trim(); }); if (have.indexOf(p[1]) < 0) o[p[0]] = (x.value.trim() ? x.value.trim() + '\n' : '') + p[1]; }
                    else { o[p[0]] = p[1]; if (p[2]) o.follow_kind = p[2]; }
                    window.UX.fill(f, o);
                });
                if (!n) { bad('ติ๊กข้อที่ถูกต้องก่อน'); return; }
                f.dispatchEvent(new Event('change', { bubbles: true })); used(t); out.innerHTML = ''; window.UX.toast('ใส่ ' + n + ' ข้อแล้ว ตรวจอีกครั้งก่อนบันทึก');
            }
        });
    }
    all('[data-ai]', d).forEach(wire);
})(document);
