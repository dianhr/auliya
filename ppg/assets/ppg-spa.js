/**
 * PPG Modular SPA Engine (Vanilla JS + Fetch API + Bootstrap 5)
 * Menangani navigasi antar modul, filter GET, submit POST, dan aksi hapus tanpa reload halaman penuh.
 */
(function () {
    const viewEl = document.getElementById('ppgSpaView');
    if (!viewEl) return;

    const portal = viewEl.getAttribute('data-portal') || 'admin';
    const basePage = viewEl.getAttribute('data-base-page') || 'ppg_admin.php';
    const loaderEl = document.getElementById('ppgSpaLoader');

    function setLoading(active) {
        if (loaderEl) {
            loaderEl.style.opacity = active ? '1' : '0';
            loaderEl.style.width = active ? '75%' : '100%';
            if (!active) {
                setTimeout(() => { loaderEl.style.width = '0%'; }, 220);
            }
        }
        viewEl.style.opacity = active ? '0.6' : '1';
    }

    function showBigSuccessNotice(title, subtitle) {
        const old = document.getElementById('ppgBigSuccessOverlay');
        if (old) old.remove();

        const overlay = document.createElement('div');
        overlay.id = 'ppgBigSuccessOverlay';
        overlay.style.cssText = 'position:fixed;inset:0;z-index:2200;background:rgba(7,41,30,0.48);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;padding:20px;animation:fadeIn .2s ease;';
        overlay.innerHTML = `
            <div style="width:100%;max-width:380px;background:#fdfcf8;border-radius:22px;border:2px solid #d4a017;box-shadow:0 20px 50px rgba(7,41,30,0.35);padding:26px 22px;text-align:center;">
                <div style="width:64px;height:64px;margin:0 auto 14px;border-radius:50%;background:linear-gradient(135deg,#0f4c3a,#166534);border:3px solid #facc15;display:flex;align-items:center;justify-content:center;color:#fef08a;font-size:28px;box-shadow:0 8px 20px rgba(15,76,58,0.28);">
                    <i class="fas fa-check"></i>
                </div>
                <div style="font-size:21px;font-weight:800;color:#0f4c3a;line-height:1.25;margin-bottom:8px;"></div>
                <div class="small text-muted mb-3" style="font-size:13.5px;line-height:1.45;"></div>
                <button type="button" class="btn btn-sm px-4 py-2 fw-bold rounded-pill" style="background:linear-gradient(135deg,#0f4c3a,#166534);color:#fef9c3;border:1px solid #d4a017;">
                    Aamiin · Tutup
                </button>
            </div>
        `;
        const box = overlay.firstElementChild;
        box.children[1].textContent = title || 'Alhamdulillah, Mugi Lancar Barokah';
        box.children[2].textContent = subtitle || 'Data berhasil disimpan.';

        const closeOverlay = () => {
            if (overlay.parentNode) overlay.remove();
        };
        overlay.addEventListener('click', (ev) => {
            if (ev.target === overlay || ev.target.closest('button')) closeOverlay();
        });
        document.body.appendChild(overlay);
        setTimeout(closeOverlay, 3500);
    }

    function showToast(message, isSuccess = true) {
        let wrap = document.getElementById('ppgToastContainer');
        if (!wrap) {
            wrap = document.createElement('div');
            wrap.id = 'ppgToastContainer';
            wrap.style.cssText = 'position:fixed;top:72px;right:16px;z-index:2000;max-width:360px;';
            document.body.appendChild(wrap);
        }
        const el = document.createElement('div');
        el.className = 'alert shadow-sm py-2 px-3 mb-2 d-flex align-items-center gap-2 ' + (isSuccess ? 'alert-success' : 'alert-danger');
        el.innerHTML = '<i class="fas ' + (isSuccess ? 'fa-check-circle' : 'fa-exclamation-triangle') + '"></i><div class="small fw-semibold flex-grow-1"></div>';
        el.querySelector('.flex-grow-1').textContent = message;
        wrap.appendChild(el);
        setTimeout(() => {
            el.style.transition = 'opacity 0.25s';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 260);
        }, 3200);
    }

    function closeOpenModals() {
        document.querySelectorAll('.modal.show').forEach(m => {
            const inst = bootstrap.Modal.getInstance(m);
            if (inst) inst.hide();
        });
        document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
        document.body.classList.remove('modal-open');
        document.body.style.removeProperty('overflow');
        document.body.style.removeProperty('padding-right');
    }

    function updateActiveNav(urlObj) {
        const page = urlObj.searchParams.get('page') || '';
        document.querySelectorAll('[data-spa-nav]').forEach(el => {
            const targetPage = el.getAttribute('data-spa-nav');
            el.classList.toggle('active', targetPage === page);
        });
    }

    async function loadFragment(queryString, pushState = true) {
        const cleanQuery = queryString.startsWith('?') ? queryString.slice(1) : queryString;
        const apiUrl = 'ppg/api/fragment.php?portal=' + encodeURIComponent(portal) + (cleanQuery ? '&' + cleanQuery : '');
        const browserUrl = basePage + (cleanQuery ? '?' + cleanQuery : '');

        setLoading(true);
        try {
            const res = await fetch(apiUrl, {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });

            const contentType = res.headers.get('content-type') || '';
            if (contentType.includes('application/json')) {
                const json = await res.json();
                if (json.redirect) {
                    window.location.href = json.redirect;
                    return;
                }
                if (json.message) showToast(json.message, !!json.success);
                return;
            }

            const html = await res.text();
            closeOpenModals();
            viewEl.innerHTML = html;

            if (pushState) {
                history.pushState({ query: cleanQuery }, '', browserUrl);
            }
            updateActiveNav(new URL(browserUrl, window.location.origin));
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } catch (err) {
            showToast('Gagal memuat halaman. Periksa koneksi internet Anda.', false);
        } finally {
            setLoading(false);
        }
    }

    // Intercept klik link SPA (navigasi, tab, delete)
    document.addEventListener('click', async (e) => {
        const link = e.target.closest('a[data-spa-link], a[data-spa-delete]');
        if (!link) return;

        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        e.preventDefault();

        if (link.hasAttribute('data-spa-delete')) {
            const confirmMsg = link.getAttribute('data-spa-confirm') || 'Yakin ingin menghapus data ini?';
            if (!window.confirm(confirmMsg)) return;

            const hrefUrl = new URL(link.getAttribute('href'), window.location.href);
            const delApiUrl = 'ppg/api/fragment.php?portal=' + encodeURIComponent(portal) + '&' + hrefUrl.search.slice(1);
            setLoading(true);
            try {
                const res = await fetch(delApiUrl, {
                    method: 'GET',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                });
                const json = await res.json();
                if (json.redirect) {
                    window.location.href = json.redirect;
                    return;
                }
                showToast(json.message || 'Data berhasil dihapus.', !!json.success);
                await loadFragment(json.reload_query !== undefined ? json.reload_query : window.location.search, false);
            } catch (err) {
                showToast('Gagal menghapus data.', false);
                setLoading(false);
            }
            return;
        }

        const targetUrl = new URL(link.getAttribute('href'), window.location.href);
        await loadFragment(targetUrl.search, true);
    });

    // Intercept form GET (filter) & POST (simpan data)
    document.addEventListener('submit', async (e) => {
        const form = e.target.closest('form[data-spa-filter], form[data-spa-form]');
        if (!form) return;
        e.preventDefault();

        if (form.hasAttribute('data-spa-filter')) {
            const params = new URLSearchParams(new FormData(form));
            await loadFragment(params.toString(), true);
            return;
        }

        // POST form via Fetch
        const formData = new FormData(form);
        // Pastikan nama tombol submit ikut terkirim jika ada
        const submitter = e.submitter || form.querySelector('button[type="submit"][name]');
        if (submitter && submitter.name) {
            formData.append(submitter.name, submitter.value || '1');
        }

        const origBtnHtml = submitter ? submitter.innerHTML : '';
        if (submitter) {
            submitter.disabled = true;
            submitter.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Menyimpan...';
        }

        try {
            const res = await fetch('ppg/api/fragment.php?portal=' + encodeURIComponent(portal), {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData,
                credentials: 'same-origin'
            });
            const json = await res.json();
            if (json.redirect) {
                window.location.href = json.redirect;
                return;
            }
            if (json.success && json.celebrate_title) {
                showBigSuccessNotice(json.celebrate_title, json.celebrate_subtitle || json.message);
            } else {
                showToast(json.message || (json.success ? 'Berhasil disimpan.' : 'Gagal menyimpan.'), !!json.success);
            }
            if (json.success) {
                closeOpenModals();
                const nextQuery = json.reload_query !== undefined ? json.reload_query : window.location.search;
                await loadFragment(nextQuery, json.reload_query !== undefined);
            }
        } catch (err) {
            showToast('Terjadi kesalahan saat menyimpan data.', false);
        } finally {
            if (submitter) {
                submitter.disabled = false;
                submitter.innerHTML = origBtnHtml;
            }
        }
    });

    // Browser Back / Forward
    window.addEventListener('popstate', () => {
        loadFragment(window.location.search, false);
    });

    window.ppgSpaLoad = loadFragment;
    window.ppgShowToast = showToast;
})();
