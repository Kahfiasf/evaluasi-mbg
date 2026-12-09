// Tombol "Lihat" di password
(function () {
    var btn = document.getElementById('togglePw');
    var input = document.getElementById('password');
    if (!btn || !input) return;
    btn.addEventListener('click', function () {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.textContent = show ? 'Sembunyi' : 'Lihat';
    });
})();

// Progres + validasi form evaluasi
(function () {
    var form = document.getElementById('evalForm');
    if (!form) return;

    var total = parseInt(form.dataset.total, 10) || 0;
    var bar = document.getElementById('progressBar');
    var text = document.getElementById('progressText');
    var warn = document.getElementById('warning');
    var meter = bar ? bar.parentElement : null;

    function count() {
        var done = 0;
        form.querySelectorAll('fieldset.card').forEach(function (fs) {
            var radios = fs.querySelectorAll('input[type=radio]');
            var txt = fs.querySelector('input[type=text]');
            if (radios.length) {
                if (fs.querySelector('input[type=radio]:checked')) done++;
            } else if (txt && txt.value.trim() !== '') {
                done++;
            }
        });
        return done;
    }

    function update() {
        var done = count();
        if (bar) bar.style.width = (total ? Math.round(done / total * 100) : 0) + '%';
        if (text) text.textContent = done + ' dari ' + total + ' pertanyaan terjawab';
        if (meter) meter.setAttribute('aria-valuenow', done);
        if (warn) warn.hidden = (done === total);
        return done;
    }

    form.addEventListener('input', update);
    form.addEventListener('change', update);
    form.addEventListener('submit', function (e) {
        if (update() < total) {
            e.preventDefault();
            if (warn) { warn.hidden = false; warn.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
        }
    });
    update();
})();

// ---------- Dialog: konfirmasi + form (tambah / ubah) ----------
// Tanpa dukungan <dialog> (browser lama) semuanya kembali ke window.confirm / halaman penuh.
var Dialogs = (function () {
    var supported = typeof HTMLDialogElement === 'function';

    function el(tag, cls, text) {
        var n = document.createElement(tag);
        if (cls) n.className = cls;
        if (text != null) n.textContent = text;
        return n;
    }

    // Tutup saat klik area gelap di luar kotak dialog
    function closeOnBackdrop(d) {
        d.addEventListener('click', function (e) { if (e.target === d) d.close(); });
    }

    // ----- konfirmasi -----
    var ICON = { danger: '!', ok: '✓', primary: '✓' };

    function confirmDialog(o) {
        o = o || {};
        var tone = ICON[o.tone] ? o.tone : 'danger';
        if (!supported) return Promise.resolve(window.confirm((o.title ? o.title + '\n\n' : '') + (o.message || '')));

        return new Promise(function (resolve) {
            var d = el('dialog', 'dlg dlg-confirm');
            var icon = el('div', 'dlg-icon is-' + tone, ICON[tone]);
            icon.setAttribute('aria-hidden', 'true');
            var title = el('h2', 'dlg-title', o.title || 'Yakin?');
            title.id = 'dlgConfirmTitle';
            d.setAttribute('aria-labelledby', title.id);
            var msg = el('p', 'dlg-msg', o.message || '');
            var row = el('div', 'dlg-actions');
            var no = el('button', 'dlg-btn', o.cancel || 'Batal');
            no.type = 'button';
            var yes = el('button', 'dlg-btn is-' + tone, o.ok || 'Ya');
            yes.type = 'button';
            row.appendChild(no); row.appendChild(yes);
            [icon, title, msg, row].forEach(function (n) { d.appendChild(n); });

            var result = false;
            no.addEventListener('click', function () { d.close(); });
            yes.addEventListener('click', function () { result = true; d.close(); });
            d.addEventListener('close', function () { d.remove(); resolve(result); });
            closeOnBackdrop(d);
            document.body.appendChild(d);
            d.showModal();
            no.focus();   // aksi berbahaya tidak boleh jadi pilihan bawaan
        });
    }

    // ----- dialog form -----
    var formDlg = null;

    function plainUrl(u) { return u.replace(/([?&])modal=1&?/, '$1').replace(/[?&]$/, ''); }

    function withModal(u) { return u + (u.indexOf('?') < 0 ? '?' : '&') + 'modal=1'; }

    function ensureFormDialog() {
        if (formDlg) return formDlg;
        formDlg = el('dialog', 'dlg dlg-form');
        formDlg.setAttribute('aria-labelledby', 'dlgTitle');
        formDlg.addEventListener('click', function (e) {
            if (e.target === formDlg || e.target.closest('[data-dialog-close]')) {
                e.preventDefault();
                formDlg.close();
            }
        });
        formDlg.addEventListener('submit', onSubmit);
        formDlg.addEventListener('change', onChange);
        document.body.appendChild(formDlg);
        return formDlg;
    }

    function setBusy(on) {
        formDlg.classList.toggle('is-busy', on);
        formDlg.querySelectorAll('button[type=submit]').forEach(function (b) { b.disabled = on; });
    }

    function showHtml(html) {
        var top = formDlg.scrollTop;
        formDlg.innerHTML = html;
        formDlg.scrollTop = top;
        var f = formDlg.querySelector('.input:not([disabled]):not(select)');
        if (f && !f.value) f.focus();
    }

    // Respons tanpa tanda X-Modal berarti bukan dari dialog (mis. sesi habis -> halaman login)
    function fromModal(res) { return res.headers.get('X-Modal') === '1'; }

    function load(url, init, fallbackUrl) {
        setBusy(true);
        return fetch(url, Object.assign({ credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } }, init || {}))
            .then(function (res) {
                if (!fromModal(res)) { window.location.href = fallbackUrl || plainUrl(url); return null; }
                var json = (res.headers.get('Content-Type') || '').indexOf('json') >= 0;
                return (json ? res.json() : res.text()).then(function (body) { return { res: res, json: json, body: body }; });
            })
            .then(function (r) {
                setBusy(false);
                if (!r) return;
                if (r.json) {
                    if (r.body.ok) { window.location.reload(); return; }
                    formDlg.close();
                    window.location.reload();   // mis. data sudah terhapus: muat ulang daftar
                    return;
                }
                showHtml(r.body);
            })
            .catch(function () {
                setBusy(false);
                var err = formDlg.querySelector('.form-error');
                if (err) err.textContent = 'Koneksi bermasalah. Coba lagi.';
            });
    }

    function open(url) {
        if (!supported) { window.location.href = url; return; }
        ensureFormDialog();
        formDlg.innerHTML = '<p class="dlg-loading" role="status">Memuat…</p>';
        if (!formDlg.open) formDlg.showModal();
        load(withModal(url), null, url);
    }

    function peranLabel(form) {
        var r = form.querySelector('input[name=role]:checked');
        return (r ? r.value : form.dataset.role) === 'guru' ? 'Guru' : 'Siswa';
    }

    // Isi {nama} {peran} {kelas} pada teks konfirmasi simpan
    function saveMessage(form) {
        var v = function (n) { var i = form.elements[n]; return i ? i.value.trim() : ''; };
        return (form.dataset.saveMessage || '')
            .replace('{nama}', v('nama')).replace('{peran}', peranLabel(form)).replace('{kelas}', v('kelas'));
    }

    function onSubmit(e) {
        var form = e.target, sub = e.submitter;
        if (!form.matches('form')) return;
        e.preventDefault();
        var post = (form.method || 'get').toLowerCase() === 'post';

        var go = function () {
            var action = (sub && sub.getAttribute('formaction')) || form.getAttribute('action') || window.location.pathname;
            if (post) {
                load(action, { method: 'POST', body: new FormData(form, sub) });
            } else {
                var qs = new URLSearchParams(new FormData(form)).toString();
                load(action + (action.indexOf('?') < 0 ? '?' : '&') + qs);
            }
        };

        var ask = null;
        if (post && sub && sub.dataset.confirm) {            // mis. Hapus Akun
            ask = { title: sub.dataset.confirmTitle, message: sub.dataset.confirm, ok: sub.dataset.confirmOk, tone: sub.dataset.confirmTone };
        } else if (post && form.dataset.saveTitle) {         // Simpan Akun? / Simpan Perubahan?
            ask = { title: form.dataset.saveTitle, message: saveMessage(form), ok: form.dataset.saveOk || 'Simpan', tone: 'primary' };
        }
        if (ask) confirmDialog(ask).then(function (yes) { if (yes) go(); });
        else go();
    }

    // Pilih pengguna / tanggal di dialog Tambah Evaluasi -> muat ulang pertanyaan
    function onChange(e) {
        var t = e.target;
        if (t.matches('[data-autosubmit], [data-autosubmit-select]') && t.value && t.form) t.form.requestSubmit();
    }

    // ----- pemilih pilihan (mis. kelas) -----
    function pick(o) {
        if (!supported) return Promise.resolve(null);
        return new Promise(function (resolve) {
            var d = el('dialog', 'dlg dlg-pick');
            var title = el('h2', 'dlg-title', o.title);
            title.id = 'dlgPickTitle';
            d.setAttribute('aria-labelledby', title.id);
            var grid = el('div', 'pick-grid');
            var chosen = null;
            o.options.forEach(function (opt) {
                var b = el('button', 'pick-btn' + (opt === o.value ? ' is-on' : ''), opt);
                b.type = 'button';
                b.setAttribute('aria-pressed', opt === o.value ? 'true' : 'false');
                b.addEventListener('click', function () { chosen = opt; d.close(); });
                grid.appendChild(b);
            });
            d.appendChild(title);
            if (o.sub) d.appendChild(el('p', 'dlg-msg', o.sub));
            d.appendChild(grid);
            d.addEventListener('close', function () { d.remove(); resolve(chosen); });
            closeOnBackdrop(d);
            document.body.appendChild(d);
            d.showModal();
        });
    }

    return { confirm: confirmDialog, open: open, pick: pick };
})();

// Tombol Tambah / Ubah yang membuka dialog (tanpa JS tetap menuju halaman form)
document.addEventListener('click', function (e) {
    var a = e.target.closest('a[data-dialog]');
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    Dialogs.open(a.href);
});

// Konfirmasi sebelum aksi penting (hapus, nonaktifkan, dst.)
document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.matches || !f.matches('form[data-confirm]') || f.dataset.confirmed === '1' || f.closest('dialog')) return;
    e.preventDefault();
    var submitter = e.submitter;
    Dialogs.confirm({
        title: f.dataset.confirmTitle, message: f.dataset.confirm,
        ok: f.dataset.confirmOk, tone: f.dataset.confirmTone
    }).then(function (yes) {
        if (!yes) return;
        f.dataset.confirmed = '1';
        try { f.requestSubmit(submitter); } finally { delete f.dataset.confirmed; }
    });
});

// Tombol "Lihat" pada kolom password
document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-toggle-pw]') : null;
    if (!b) return;
    var input = b.closest('.fld-wrap').querySelector('input');
    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    b.textContent = show ? 'Sembunyi' : 'Lihat';
});

// Pemilih kelas: pilih dari daftar, tetap bisa diketik manual
document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-kelas-pick]') : null;
    if (!b) return;
    var input = b.closest('.fld-wrap').querySelector('input');
    Dialogs.pick({
        title: 'Pilih Kelas', sub: 'Pilih kelas atau ketik sendiri di kolom kelas',
        options: b.dataset.kelas.split(','), value: input.value.trim()
    }).then(function (v) { if (v) { input.value = v; input.dispatchEvent(new Event('input', { bubbles: true })); } input.focus(); });
});

// Pilih tanggal / pengguna langsung memuat ulang halaman (di dalam dialog ditangani Dialogs)
document.addEventListener('change', function (e) {
    var t = e.target;
    if (!t.matches || !t.matches('[data-autosubmit], [data-autosubmit-select]') || t.closest('dialog') || !t.value || !t.form) return;
    t.form.requestSubmit();
});
document.addEventListener('click', function (e) {
    var t = e.target;
    if (t.matches && t.matches('input[type=date][data-autosubmit]')) { try { t.showPicker(); } catch (err) {} }
});

// Kelola pertanyaan: tambah / edit / hapus (tersimpan setelah klik Simpan)
(function () {
    var form = document.getElementById('soalForm');
    if (!form) return;
    var list = document.getElementById('soalList');
    var tpl = document.getElementById('soalBaru');
    var next = 1000;

    document.getElementById('tambahSoal').addEventListener('click', function () {
        var box = document.createElement('div');
        box.innerHTML = tpl.innerHTML.replace(/__i__/g, next++);
        var item = box.querySelector('.soal');
        item.classList.add('is-edit');
        list.appendChild(item);
        item.querySelector('textarea').focus();
    });

    list.addEventListener('click', function (e) {
        var item = e.target.closest('.soal');
        if (!item) return;
        if (e.target.hasAttribute('data-edit')) {
            item.classList.toggle('is-edit');
            item.querySelector('.soal-isi').textContent = item.querySelector('textarea').value;
            if (item.classList.contains('is-edit')) item.querySelector('textarea').focus();
        }
        if (e.target.hasAttribute('data-hapus')) {
            Dialogs.confirm({
                title: 'Hapus Pertanyaan?',
                message: 'Pertanyaan ini akan dihapus dari daftar setelah Anda menekan Simpan Pertanyaan.',
                ok: 'Hapus', tone: 'danger'
            }).then(function (yes) { if (yes) item.remove(); });
        }
    });
})();
