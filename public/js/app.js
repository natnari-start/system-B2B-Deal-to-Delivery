/* ============================================================
   สคริปต์กลางของระบบ
   มาตรฐาน UX ที่บังคับใช้ทุกหน้า:
     1. ปุ่ม Add/Edit เปิดเป็น modal ไม่ใช่หน้าใหม่
     2. dropdown ทุกตัวค้นหาได้ และแสดงข้อมูลทันทีตอนคลิก (ไม่ใช่ลิสต์ว่าง)
     3. dual list box ต้อง sync hidden input ทุกครั้งที่ย้าย ไม่ทำตอน submit
   ============================================================ */

$.ajaxSetup({
    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
});

/* ---------- Toast ---------- */

function showToast(message, type) {
    if (!message) {
        return;
    }

    // v5: ใช้แถบแจ้งผลของ UX ตัวเดียวทั้งระบบ (หน้าที่ไม่ได้โหลด ui-v5.js ยังใช้แบบเดิมด้านล่าง)
    if (window.UX && UX.toast) {
        UX.toast(message, { tone: type === 'error' || type === 'danger' ? 'danger' : type === 'info' ? 'info' : 'success' });
        return;
    }

    let $wrap = $('#toast-wrap');

    if (!$wrap.length) {
        $wrap = $('<div id="toast-wrap"></div>').appendTo('body');
    }

    const $toast = $('<div class="app-toast"></div>')
        .addClass(type || '')
        .text(message)
        .appendTo($wrap);

    setTimeout(function () {
        $toast.fadeOut(250, function () { $(this).remove(); });
    }, 5000);
}

/* ---------- Searchable select ---------- */

/**
 * เปิด Select2 ให้ทุก <select class="select-search">
 *
 * minimumInputLength = 0 เสมอ เพื่อให้เห็นรายการทันทีที่คลิก
 * ห้ามตั้งเป็นค่าอื่น มิฉะนั้น dropdown จะโผล่มาว่างเปล่า
 * แล้วผู้ใช้จะไม่รู้ว่าพิมพ์ค้นหาได้
 */
function initSearchableSelects(scope) {
    const $scope = scope ? $(scope) : $(document);

    $scope.find('select.select-search').each(function () {
        const $el = $(this);

        if ($el.data('select2')) {
            return;
        }

        const options = {
            width: '100%',
            minimumInputLength: 0,
            language: {
                inputTooShort: () => 'พิมพ์เพื่อค้นหา…',
                noResults: () => 'ไม่พบรายการที่ค้นหา',
                searching: () => 'กำลังค้นหา…',
            },
            placeholder: $el.data('placeholder') || 'เลือกรายการ (พิมพ์เพื่อค้นหาได้) ',
            allowClear: !$el.prop('required'),
        };

        // ถ้าอยู่ใน modal ต้องผูก dropdown กับ modal ไม่งั้นพิมพ์ไม่ได้
        const $modal = $el.closest('.modal');
        if ($modal.length) {
            options.dropdownParent = $modal;
        }

        // dropdown ที่ตัวเลือกเยอะ (เช่นรายการกิจกรรมหลายร้อยรายการ) ใช้ AJAX
        // แต่ยัง preload ชุดแรกมาแสดงตอนเปิด
        const ajaxUrl = $el.data('ajax-url');
        if (ajaxUrl) {
            options.ajax = {
                url: ajaxUrl,
                dataType: 'json',
                delay: 250,
                data: (params) => ({ q: params.term || '', page: params.page || 1 }),
                processResults: (data) => ({
                    results: data.results || [],
                    pagination: { more: Boolean(data.more) },
                }),
                cache: true,
            };
        }

        $el.select2(options);
    });
}

/* ---------- Sidebar (มือถือ) ---------- */

function initSidebar() {
    const $sidebar = $('#appSidebar');
    const $backdrop = $('#sbBackdrop');

    $('#btnSidebar').on('click', function () {
        $sidebar.toggleClass('show');
        $backdrop.toggleClass('show');
    });

    $backdrop.on('click', function () {
        $sidebar.removeClass('show');
        $backdrop.removeClass('show');
    });

    // Keep the long admin menu at the same position when a menu link loads a new page.
    // sessionStorage keeps the position for this tab without sharing it with other users.
    if (!$sidebar.length || !window.sessionStorage) {
        return;
    }

    // Prevent the layout fallback from registering a second set of handlers.
    if ($sidebar.attr('data-scroll-persistence') === '1') {
        return;
    }

    $sidebar.attr('data-scroll-persistence', '1');

    const scrollKey = 'tp.admin.sidebar.scrollTop';
    const restoreScroll = function () {
        const saved = Number.parseInt(sessionStorage.getItem(scrollKey) || '0', 10);

        if (Number.isNaN(saved)) {
            return;
        }

        $sidebar.scrollTop(Math.min(saved, $sidebar[0].scrollHeight));
    };

    const saveScroll = function () {
        sessionStorage.setItem(scrollKey, String($sidebar[0].scrollTop));
    };

    $sidebar.on('scroll.sidebarScroll', saveScroll);
    $(document).off('click.sidebarScroll', '#appSidebar a.sb-link')
        .on('click.sidebarScroll', '#appSidebar a.sb-link', saveScroll);

    restoreScroll();
    window.requestAnimationFrame(restoreScroll);
}

/* ---------- Bootstrap ---------- */

$(function () {
    initSearchableSelects();
    initSidebar();

    // flash message จาก server → toast
    // เว้นไว้ถ้าหน้านั้นแสดงข้อความเดียวกันเป็น alert อยู่แล้ว (เช่นหน้า login)
    // ไม่งั้นผู้ใช้จะเห็นข้อความซ้ำสองที่
    const $flash = $('#flash-data');

    // session('undo') = ['url' => ..., 'data' => [...]] แสดงปุ่มเลิกทำพร้อมข้อความ
    const undo = $flash.data('undo');

    if (undo && window.UX && UX.undoPost) {
        UX.undoPost($flash.data('success'), undo);
    } else if (!$('.alert-success').length) {
        showToast($flash.data('success'), '');
    }

    showToast($flash.data('info'), 'info');

    // Select2 ใน modal ที่เพิ่งเปิด
    $(document).on('shown.bs.modal', '.modal', function () {
        initSearchableSelects(this);
        $(this).find('input:visible, select:visible, textarea:visible').not('[readonly]').first().trigger('focus');
    });

    // กันกดปุ่ม submit ซ้ำซ้อน
    $(document).on('submit', 'form[data-once]', function () {
        // ฟอร์มที่ต้องยืนยันก่อน: รอให้กดยืนยันในหน้าต่างก่อนจึงล็อกปุ่ม
        if (this.hasAttribute('data-confirm') && !this.dataset.sbConfirmed) return;
        const $btn = $(this).find('[type="submit"]');
        $btn.prop('disabled', true).prepend('<span class="spinner-border spinner-border-sm me-1"></span>');
    });
});
