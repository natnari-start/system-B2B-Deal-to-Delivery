/* Super App UI: แผงเมนูย่อยข้าง rail + ค้นหาเมนู Ctrl K (ใช้ jQuery และ Bootstrap ที่ base layout โหลดไว้) */
(function ($) {
    'use strict';

    /* ------------------------------------------------------------------
       แผงเมนูย่อย: กดไอคอนหมวดแล้วเลื่อนออกมา กดซ้ำ / กดข้างนอก / Esc ปิด
       ------------------------------------------------------------------ */
    function closeFly() {
        $('.sb-fly').attr('hidden', true);
        $('[data-sb-fly]').removeClass('is-open').attr('aria-expanded', 'false');
    }

    $(document).on('click', '[data-sb-fly]', function (e) {
        e.stopPropagation();
        var $panel = $('#sbFly-' + $(this).data('sb-fly'));
        var opening = $panel.is('[hidden]');
        closeFly();
        if (!opening) return;

        // หัวแผงอยู่ระดับเดียวกับปุ่ม แต่ไม่ล้นจอล่าง
        var top = Math.max(10, this.getBoundingClientRect().top - 18);
        $panel.removeAttr('hidden');
        top = Math.min(top, window.innerHeight - $panel.outerHeight() - 10);
        $panel.css('top', Math.max(10, top) + 'px');
        $(this).addClass('is-open').attr('aria-expanded', 'true');
        $panel.find('a').first().trigger('focus');
    });
    $(document).on('click', function (e) {
        if (!$(e.target).closest('.sb-fly').length) closeFly();
    });
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape') closeFly();
    });

    /* ------------------------------------------------------------------
       ค้นหาเมนู Ctrl K
       ------------------------------------------------------------------ */
    var links = null;
    var cursor = 0;

    function data() {
        if (links) return links;
        try { links = (JSON.parse($('#sbMenuData').text() || '{}').links) || []; } catch (e) { links = []; }
        return links;
    }
    function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
    function norm(s) { return String(s || '').toLowerCase().replace(/\s+/g, ''); }

    function render(q) {
        var $box = $('[data-sb-search-results]');
        var key = norm(q);
        var rows = data().filter(function (l) {
            if (!key) return !l.guide;
            return norm(l.label).indexOf(key) !== -1 || norm(l.group).indexOf(key) !== -1
                || (l.keywords && norm(l.keywords).indexOf(key) !== -1);
        });
        cursor = 0;
        if (!rows.length) {
            $box.html('<div class="empty-state py-4"><div class="empty-ico"><i class="bi bi-search"></i></div>'
                + '<strong>ไม่พบเมนูที่ค้นหา</strong>ลองพิมพ์คำอื่น เช่น กิจกรรม ผลแข่งขัน สำรองข้อมูล</div>');
            return;
        }
        var html = '', group = null;
        rows.slice(0, 40).forEach(function (l, i) {
            if (l.group !== group) {
                group = l.group;
                html += '<div class="sb-search-section">' + esc(group) + '</div>';
            }
            html += '<a class="sb-search-row' + (i === 0 ? ' is-cursor' : '') + '" href="' + esc(l.url) + '"'
                + (l.external ? ' target="_blank" rel="noopener"' : '') + '>'
                + '<span class="ico tile-primary"><i class="bi bi-' + esc(l.icon) + '"></i></span>'
                + '<span>' + esc(l.label) + '<small>' + esc(l.group) + '</small></span></a>';
        });
        $box.html(html);
    }

    function move(step) {
        var $rows = $('[data-sb-search-results] .sb-search-row');
        if (!$rows.length) return;
        cursor = (cursor + step + $rows.length) % $rows.length;
        $rows.removeClass('is-cursor').eq(cursor).addClass('is-cursor')[0].scrollIntoView({ block: 'nearest' });
    }

    function openSearch() {
        var el = document.getElementById('sbSearch');
        if (!el || !window.bootstrap) return;
        bootstrap.Modal.getOrCreateInstance(el).show();
    }

    $(document).on('click', '[data-sb-search]', function (e) { e.preventDefault(); openSearch(); });
    $(document).on('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) { e.preventDefault(); openSearch(); }
    });
    var searchEl = document.getElementById('sbSearch');
    if (searchEl) {
        searchEl.addEventListener('show.bs.modal', function () {
            searchEl.querySelector('[data-sb-search-input]').value = '';
            render('');
        });
        searchEl.addEventListener('shown.bs.modal', function () {
            searchEl.querySelector('[data-sb-search-input]').focus();
        });
    }
    $(document).on('input', '[data-sb-search-input]', function () { render(this.value); });
    $(document).on('keydown', '[data-sb-search-input]', function (e) {
        if (e.key === 'ArrowDown') { e.preventDefault(); move(1); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); move(-1); }
        else if (e.key === 'Enter') {
            var row = $('[data-sb-search-results] .sb-search-row.is-cursor')[0];
            if (row) { e.preventDefault(); row.click(); }
        }
    });

    /* ------------------------------------------------------------------
       ยืนยันก่อนทำรายการ: SB.confirm(ข้อความ, ตัวเลือก) คืน Promise<boolean>
       ใช้แทน confirm() ของเบราว์เซอร์ ปุ่มยกเลิกเป็นค่าเริ่มต้น
       ------------------------------------------------------------------ */
    var SB = window.SB = window.SB || {};
    function esc(t) { return $('<div>').text(t == null ? '' : String(t)).html(); }

    SB.confirm = function (message, opt) {
        opt = opt || {};
        var danger = opt.danger !== false;
        var lines = String(message || '').split('\n');
        var head = opt.title || lines.shift();
        var body = opt.title ? lines.join('\n') : lines.join('\n');
        // v5: ใช้กล่องยืนยันของ UX ตัวเดียวทั้งระบบ (หน้าที่ไม่ได้โหลด ui-v5.js ยังใช้กล่องเดิมด้านล่าง)
        if (window.UX && UX.confirm && !opt.alert) {
            return UX.confirm(head, { text: body, yes: opt.ok || (danger ? 'ยืนยัน' : 'ตกลง'), tone: danger ? 'danger' : 'primary', icon: opt.icon });
        }
        var $m = $('#sbConfirm');
        if (!$m.length) {
            $m = $('<div class="modal fade sb-confirm" id="sbConfirm" tabindex="-1" aria-hidden="true">' +
                '<div class="modal-dialog modal-dialog-centered"><div class="modal-content">' +
                '<div class="modal-body text-center p-4">' +
                '<div class="sb-confirm-ico"><i class="bi"></i></div>' +
                '<h5 class="sb-confirm-title mb-2"></h5><div class="sb-confirm-body text-muted"></div></div>' +
                '<div class="modal-footer justify-content-center border-0 pt-0 pb-4">' +
                '<button type="button" class="btn btn-light px-4" data-bs-dismiss="modal" data-sb-no>ยกเลิก</button>' +
                '<button type="button" class="btn px-4" data-sb-yes></button></div></div></div></div>').appendTo('body');
        }
        $m.toggleClass('is-danger', danger);
        $m.find('.sb-confirm-ico i').attr('class', 'bi bi-' + (opt.icon || (danger ? 'trash3' : 'question-circle')));
        $m.find('.sb-confirm-title').text(head);
        $m.find('.sb-confirm-body').html(esc(body).replace(/\n/g, '<br>')).toggle(!!body);
        $m.find('[data-sb-yes]').attr('class', 'btn px-4 ' + (danger ? 'btn-danger' : 'btn-primary'))
            .text(opt.ok || (danger ? 'ยืนยัน' : 'ตกลง'));
        $m.find('[data-sb-no]').toggle(!opt.alert);
        if (opt.alert) $m.find('.sb-confirm-ico i').attr('class', 'bi bi-' + (opt.icon || 'info-circle'));
        return new Promise(function (resolve) {
            var ok = false;
            var modal = bootstrap.Modal.getOrCreateInstance($m[0]);
            $m.find('[data-sb-yes]').off('click').on('click', function () { ok = true; modal.hide(); });
            $m.off('hidden.bs.modal.sb').on('hidden.bs.modal.sb', function () {
                // ถ้ายังมีหน้าต่างฟอร์มเปิดอยู่ข้างใต้ ให้หน้าเว็บยังล็อกการเลื่อนไว้เหมือนเดิม
                if ($('.modal.show').length) $('body').addClass('modal-open');
                resolve(ok);
            });
            $m.off('shown.bs.modal.sb').on('shown.bs.modal.sb', function () { $m.find(opt.alert ? '[data-sb-yes]' : '[data-sb-no]').trigger('focus'); });
            modal.show();
        });
    };

    /* แจ้งข้อความแทน alert() ของเบราว์เซอร์ */
    SB.alert = function (message, opt) {
        return SB.confirm(message, $.extend({ alert: true, danger: false, ok: 'ตกลง' }, opt || {}));
    };

    /* ฟอร์มหรือปุ่มที่มี data-confirm ถามก่อนส่ง (ตัวเลือก data-confirm-ok, data-confirm-tone="primary") */
    function askThen(el, go) {
        var $el = $(el);
        SB.confirm($el.data('confirm'), {
            ok: $el.data('confirm-ok'),
            danger: $el.data('confirm-tone') !== 'primary',
        }).then(function (ok) { if (ok) go(); });
    }
    $(document).on('submit', 'form[data-confirm]', function (e) {
        if (this.dataset.sbConfirmed) { delete this.dataset.sbConfirmed; return; }
        e.preventDefault(); e.stopImmediatePropagation();
        var form = this, submitter = e.originalEvent && e.originalEvent.submitter;
        askThen(form, function () {
            form.dataset.sbConfirmed = '1';
            if (form.requestSubmit) form.requestSubmit(submitter || undefined); else form.submit();
        });
    });
    $(document).on('click', 'button[data-confirm][type=submit], a[data-confirm]', function (e) {
        if (this.dataset.sbConfirmed) { delete this.dataset.sbConfirmed; return; }
        e.preventDefault(); e.stopImmediatePropagation();
        var el = this;
        askThen(el, function () { el.dataset.sbConfirmed = '1'; el.click(); });
    });

    /* ------------------------------------------------------------------
       ปุ่มบันทึก: กดแล้วล็อก + spinner กันกดซ้ำ (ฟอร์มที่ส่งไฟล์ดาวน์โหลดปลดเองใน 8 วินาที)
       ข้ามฟอร์ม GET, ฟอร์มที่มี data-no-busy และฟอร์มที่หน้าเว็บส่งเองด้วย AJAX
       ------------------------------------------------------------------ */
    SB.busy = function (btn, on, label) {
        var $b = $(btn);
        if (on) {
            if ($b.data('sbBusy')) return;
            $b.data('sbBusy', $b.html()).prop('disabled', true).addClass('is-busy')
                .html('<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>' + esc(label || 'กำลังบันทึก'));
        } else if ($b.data('sbBusy') !== undefined) {
            $b.html($b.data('sbBusy')).prop('disabled', false).removeClass('is-busy').removeData('sbBusy');
        }
    };
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || form.method.toLowerCase() === 'get' || form.hasAttribute('data-no-busy') || form.hasAttribute('data-once')) return;
        var btn = e.submitter || form.querySelector('[type=submit]');
        if (!btn || btn.hasAttribute('formtarget') || form.target) return;
        setTimeout(function () {
            if (e.defaultPrevented) return;
            var label = btn.getAttribute('data-busy') || (/ลบ|ล้าง/.test(btn.textContent) ? 'กำลังดำเนินการ' : 'กำลังบันทึก');
            SB.busy(btn, true, label);
            setTimeout(function () { SB.busy(btn, false); }, 8000);
        }, 0);
    });
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) $('.is-busy').each(function () { SB.busy(this, false); });
    });

    /* ------------------------------------------------------------------
       ฟอร์มในหน้าต่าง modal: ส่งแบบไม่เปลี่ยนหน้า
       สำเร็จ ไปหน้าที่ระบบส่งกลับ (ข้อความแจ้งผลขึ้นเป็น toast)
       ไม่ผ่าน หน้าต่างเปิดค้าง ข้อมูลที่กรอกอยู่ครบ ข้อความผิดพลาดอยู่ใต้ช่องนั้น และโฟกัสช่องแรกที่ผิด
       ข้ามฟอร์ม GET และฟอร์มที่มี data-no-ajax
       ------------------------------------------------------------------ */
    function fieldName(key) {
        var parts = key.split('.');
        return parts.shift() + parts.map(function (p) { return '[' + p + ']'; }).join('');
    }
    function clearErrors(form) {
        $(form).find('.is-invalid').removeClass('is-invalid');
        $(form).find('.sb-field-error, .sb-form-error').remove();
    }
    function showErrors(form, data) {
        clearErrors(form);
        var $form = $(form), first = null, loose = [];
        // v5: ช่องแบบ .ux-field มีที่แสดงข้อความของตัวเอง ใช้ UX.check ให้หน้าตาเหมือนกันทั้งระบบ
        if (window.UX && UX.check && form.querySelector('.ux-field') && data.errors) {
            var map = {}, rest = {};
            $.each(data.errors, function (key, msgs) {
                var name = fieldName(key), msg = (msgs && msgs[0]) || '';
                var el = form.querySelector('[name="' + name + '"], [name="' + name + '[]"]');
                if (el && el.closest('.ux-field')) map[el.name] = msg; else rest[key] = msgs;
            });
            if (Object.keys(map).length) UX.check(form, map);
            if (Object.keys(map).length && !Object.keys(rest).length) return;
            data = { message: data.message, errors: rest };
        }
        $.each(data.errors || {}, function (key, msgs) {
            var name = fieldName(key);
            var $f = $form.find('[name="' + name + '"], [name="' + name + '[]"]').not('[type=hidden]').first();
            if (!$f.length) $f = $form.find('[name="' + name + '"], [name="' + name + '[]"]').first();
            var msg = (msgs && msgs[0]) || '';
            if ($f.attr('type') === 'hidden') {
                // ช่องซ่อนที่รับค่าจาก dropdown ข้าง ๆ: แสดงข้อความใต้ dropdown นั้นแทน
                var $vis = $f.parent().find('select, input, textarea').not('[type=hidden]').first();
                $f = $vis.length ? $vis : $();
            }
            if (!$f.length) { loose.push(msg); return; }
            $f.addClass('is-invalid');
            var $after = $f.next('.select2').length ? $f.next('.select2')
                : ($f.closest('.input-group').length ? $f.closest('.input-group')
                : ($f.closest('.form-check').length ? $f.closest('.form-check') : $f));
            $('<div class="sb-field-error"><i class="bi bi-exclamation-circle"></i></div>').append(document.createTextNode(' ' + msg)).insertAfter($after);
            if (!first) first = $f;
        });
        if (loose.length || !first) {
            var text = loose.length ? loose.join(' ') : (data.message || 'บันทึกไม่สำเร็จ ลองใหม่อีกครั้ง');
            var $box = $('<div class="alert alert-danger sb-form-error d-flex gap-2"><i class="bi bi-exclamation-triangle"></i><div></div></div>');
            $box.find('div').text(text);
            var $body = $form.find('.modal-body').first();
            ($body.length ? $body : $form).prepend($box);
            $box[0].scrollIntoView({ block: 'nearest' });
        }
        first = $form.find('.is-invalid').first();
        if (first.length) {
            var $target = first.hasClass('select2-hidden-accessible') ? first.next('.select2').find('.select2-selection') : first;
            $target[0].scrollIntoView({ block: 'center' });
            $target.trigger('focus');
        }
    }
    $(document).on('input change', '.modal form .is-invalid', function () {
        $(this).removeClass('is-invalid');
        var $n = $(this).next('.select2').length ? $(this).next('.select2') : $(this).closest('.input-group').length ? $(this).closest('.input-group') : $(this);
        $n.next('.sb-field-error').remove();
    });
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (e.defaultPrevented || !form || !form.closest('.modal') || form.method.toLowerCase() === 'get'
            || form.hasAttribute('data-no-ajax') || form.target || !window.fetch || !window.FormData) return;
        e.preventDefault();
        var btn = e.submitter || form.querySelector('[type=submit]');
        var fd = new FormData(form);
        if (btn && btn.name) fd.append(btn.name, btn.value);
        if (btn && !btn.disabled) SB.busy(btn, true, btn.getAttribute('data-busy') || 'กำลังบันทึก');
        var done = function () { if (btn) SB.busy(btn, false); $(form).find('[type=submit][disabled]').prop('disabled', false).find('.spinner-border').remove(); };
        fetch(form.action || location.href, {
            method: 'POST', body: fd, credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-SB-Modal': '1' },
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (data) { return { res: res, data: data }; });
        }).then(function (r) {
            if (r.res.ok && r.data.ok !== false) {
                if (r.data.redirect) { location.href = r.data.redirect; } else { location.reload(); }
                return;
            }
            done();
            if (r.res.ok) { /* ตรวจข้อมูลไม่ผ่าน ใช้ข้อความจากเซิร์ฟเวอร์ */ }
            else if (r.res.status === 419) r.data = { message: 'หน้านี้เปิดไว้นานเกินไป กรุณารีเฟรชหน้าแล้วกรอกใหม่' };
            else if (r.res.status === 413) r.data = { message: 'ไฟล์ใหญ่เกินกว่าที่เซิร์ฟเวอร์รับได้ ลองลดขนาดไฟล์' };
            else if (r.res.status === 403) r.data = { message: r.data.message && r.data.message !== 'This action is unauthorized.' ? r.data.message : 'คุณไม่มีสิทธิ์ทำรายการนี้' };
            else if (r.res.status >= 500 || !r.data.message) r.data = { message: 'บันทึกไม่สำเร็จ เกิดข้อผิดพลาดที่เซิร์ฟเวอร์ ลองใหม่อีกครั้ง' };
            showErrors(form, r.data);
        }).catch(function () {
            done();
            showErrors(form, { message: 'เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ ตรวจสอบอินเทอร์เน็ตแล้วลองใหม่' });
        });
    });
    $(document).on('hidden.bs.modal', '.modal', function () { $(this).find('form').each(function () { clearErrors(this); }); });

    /* ------------------------------------------------------------------
       กราฟหน้าหลัก: tooltip ของแท่ง/ส่วน ([data-tip]) และเส้นชี้ค่าบนกราฟเส้น
       ------------------------------------------------------------------ */
    var $tip = null;
    function tip(html, x, y) {
        if (!$tip) $tip = $('<div class="chart-tip" role="tooltip"></div>').appendTo('body');
        $tip.html(html).addClass('is-on');
        var w = $tip.outerWidth(), h = $tip.outerHeight();
        var left = Math.min(Math.max(8, x - w / 2), window.innerWidth - w - 8);
        var top = y - h - 12 < 8 ? y + 16 : y - h - 12;
        $tip.css({ left: left + 'px', top: top + 'px' });
    }
    function untip() { if ($tip) $tip.removeClass('is-on'); }
    $(document).on('mousemove focus', '[data-tip]', function (e) {
        var r = this.getBoundingClientRect();
        var x = e.type === 'focusin' || !e.clientX ? r.left + r.width / 2 : e.clientX;
        var y = e.type === 'focusin' || !e.clientY ? r.top : e.clientY;
        tip(esc($(this).attr('data-tip')), x, y);
    }).on('mouseleave blur', '[data-tip]', untip);

    $('[data-line-chart]').each(function () {
        var box = this, data = JSON.parse(box.getAttribute('data-line-chart'));
        var g = JSON.parse(box.getAttribute('data-geo'));
        var plot = box.querySelector('.lc-plot'), cross = box.querySelector('.cross'), dot = box.querySelector('.lc-dot.is-cross');
        var n = data.length;
        function show(clientX) {
            var r = plot.getBoundingClientRect();
            var i = Math.round((clientX - r.left) / r.width * (n - 1));
            i = Math.max(0, Math.min(n - 1, i));
            var fx = n > 1 ? i / (n - 1) : 0;
            var fy = (g.pt + (g.H - g.pt) * (1 - data[i].value / g.max)) / g.H;
            var vx = fx * 600;
            cross.setAttribute('x1', vx); cross.setAttribute('x2', vx); cross.setAttribute('visibility', 'visible');
            dot.hidden = false; dot.style.left = (fx * 100) + '%'; dot.style.top = (fy * 100) + '%';
            tip('<small>' + esc(data[i].label) + '</small><b>' + data[i].value + '</b> ทีม', r.left + fx * r.width, r.top + fy * r.height);
        }
        function hide() { cross.setAttribute('visibility', 'hidden'); dot.hidden = true; untip(); }
        plot.addEventListener('mousemove', function (e) { show(e.clientX); });
        plot.addEventListener('touchstart', function (e) { show(e.touches[0].clientX); }, { passive: true });
        plot.addEventListener('mouseleave', hide);
    });
})(jQuery);
