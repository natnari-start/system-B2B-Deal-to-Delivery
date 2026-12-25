/* DealOne: ผูก LINE และ Telegram เพิ่มกลุ่ม คัดลอกลิงก์ */
(function (d, w) {
    'use strict';
    var UX = w.UX; if (!UX) return;
    var $ = function (s, r) { return (r || d).querySelector(s); }, $$ = function (s, r) { return Array.prototype.slice.call((r || d).querySelectorAll(s)); }, E = UX.esc;
    function box(title, html) {
        var m = d.createElement('div'); m.className = 'modal fade'; m.tabIndex = -1; m.setAttribute('aria-label', title);
        m.innerHTML = '<div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5">' + E(title) + '\x3c/h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด">\x3c/button>\x3c/div><div class="modal-body">' + html + '\x3c/div>\x3c/div>\x3c/div>';
        d.body.appendChild(m); var b = new w.bootstrap.Modal(m); m.addEventListener('hidden.bs.modal', function () { b.dispose(); m.remove(); }); b.show(); return m;
    }
    function copy(t) {
        var ok = function () { UX.toast('คัดลอกแล้ว'); }, old = function () { var x = d.createElement('textarea'); x.value = t; x.style.position = 'fixed'; x.style.opacity = 0; d.body.appendChild(x); x.select(); try { d.execCommand('copy'); ok(); } catch (e) { UX.toast('คัดลอกไม่ได้ เลือกข้อความแล้วคัดลอกเอง', { tone: 'danger' }); } x.remove(); };
        if (navigator.clipboard && w.isSecureContext) navigator.clipboard.writeText(t).then(ok, old); else old();
    }
    function bad(e) { UX.toast(e.message, { tone: 'danger' }); }
    function code(c) { return '<div class="dl-code"><b>' + E(c) + '\x3c/b><button type="button" class="btn btn-light" data-dl-copy="' + E(c) + '">คัดลอก\x3c/button>\x3c/div><p class="text-muted small text-center">รหัสใช้ได้ครั้งเดียว ภายใน 15 นาที\x3c/p>'; }
    function check(m, url, data) {
        $('[data-ok]', m).addEventListener('click', function () { var b = this; b.disabled = true; UX.post(url, data).then(function (r) { UX.flash(r.message); w.location.reload(); }, function (e) { b.disabled = false; bad(e); }); });
    }
    d.addEventListener('click', function (ev) {
        var t = ev.target.closest('[data-dl-copy]'); if (t) { copy(t.getAttribute('data-dl-copy')); return; }
        t = ev.target.closest('[data-dl-link]'); if (t) {
            var name = t.getAttribute('data-name'), url = t.getAttribute('data-check'), tg = name === 'Telegram'; t.disabled = true;
            UX.post(t.getAttribute('data-dl-link')).then(function (r) {
                t.disabled = false;
                var m = box('ผูกบัญชี ' + name, '<ol class="dl-ol"><li>' + (tg ? 'กดเปิดแชต แล้วกด Start' : 'กดเปิดแชตเพื่อเพิ่มเพื่อน') + '\x3c/li>' + (tg ? '<li>ถ้าไม่มีปุ่ม Start ให้ส่งรหัสนี้ในแชต\x3c/li>' : '<li>ส่งรหัสนี้ในแชต\x3c/li>') + '<li>กลับมากดตรวจ\x3c/li>\x3c/ol>' + code(r.code) + '<div class="d-grid gap-2">' + (r.url ? '<a class="btn btn-primary" target="_blank" rel="noopener" href="' + E(r.url) + '">เปิดแชต ' + E(name) + '\x3c/a>' : '') + '<button type="button" class="btn btn-soft" data-ok>ส่งรหัสแล้ว ตรวจเลย\x3c/button>\x3c/div>');
                check(m, url, {});
            }, function (e) { t.disabled = false; bad(e); }); return;
        }
        if (ev.target.closest('[data-dl-group]')) {
            var g = $('#dlGroupUrl'), u = g.getAttribute('data-url'), m = box('เพิ่มกลุ่ม', '<div class="ux-field"><label for="cg_b">รับเรื่องของพื้นที่ทำงาน\x3c/label><select class="form-select" id="cg_b">' + $('#dlGroupOpts').innerHTML + '\x3c/select>\x3c/div><div class="d-grid mt-3"><button type="button" class="btn btn-primary" data-get>ขอรหัส\x3c/button>\x3c/div>');
            $('[data-get]', m).addEventListener('click', function () {
                this.disabled = true; var self = this; UX.post(u, { workspace_id: $('#cg_b', m).value }).then(function (r) {
                    $('.modal-body', m).innerHTML = '<ol class="dl-ol"><li>เพิ่ม LINE OA หรือบอต Telegram ขององค์กรเข้ากลุ่ม\x3c/li><li>LINE ส่งรหัสในกลุ่ม ส่วน Telegram ส่ง <b>/link ' + E(r.code) + '\x3c/b>\x3c/li><li>กลับมากดตรวจ\x3c/li>\x3c/ol>' + code(r.code) + '<div class="d-grid"><button type="button" class="btn btn-soft" data-ok>ส่งรหัสแล้ว ตรวจเลย\x3c/button>\x3c/div>'; check(m, u, { check: 1 });
                }, function (e) { self.disabled = false; bad(e); });
            });
        }
    });
})(document, window);
