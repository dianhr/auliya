<script>
// Shared Peserta Photo Camera + On-Device AI Light Optimizer + Resize + Inline Kelompok + Detail Card
let _pesertaRawImage = null;
let _pesertaCamStream = null;
let _pesertaCamFacing = 'environment';
let _pesertaCamMeterTimer = null;

function setPesertaFotoPreview(src, infoText, showDelete) {
    const img = document.getElementById('p_foto_preview');
    const ph = document.getElementById('p_foto_placeholder');
    const btnDel = document.getElementById('p_btn_hapus_foto');
    const info = document.getElementById('p_foto_info');
    if (src) {
        if (img) { img.src = src; img.classList.remove('d-none'); }
        if (ph) ph.classList.add('d-none');
        if (btnDel) btnDel.classList.toggle('d-none', !showDelete);
    } else {
        if (img) { img.src = ''; img.classList.add('d-none'); }
        if (ph) ph.classList.remove('d-none');
        if (btnDel) btnDel.classList.add('d-none');
    }
    if (info && infoText !== undefined) info.textContent = infoText;
}

function closePesertaCamera() {
    if (_pesertaCamMeterTimer) { clearInterval(_pesertaCamMeterTimer); _pesertaCamMeterTimer = null; }
    if (_pesertaCamStream) { _pesertaCamStream.getTracks().forEach(t => t.stop()); _pesertaCamStream = null; }
    const video = document.getElementById('p_cam_video');
    if (video) video.srcObject = null;
    const panel = document.getElementById('p_camera_panel');
    if (panel) panel.classList.add('d-none');
}

async function openPesertaCamera() {
    closePesertaCamera();
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        const camInp = document.getElementById('p_foto_camera_input');
        if (camInp) camInp.click();
        return;
    }
    try {
        const stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: { ideal: _pesertaCamFacing }, width: { ideal: 1280 }, height: { ideal: 1280 } },
            audio: false
        });
        _pesertaCamStream = stream;
        const panel = document.getElementById('p_camera_panel');
        const video = document.getElementById('p_cam_video');
        if (panel) panel.classList.remove('d-none');
        if (video) { video.srcObject = stream; await video.play(); }
        startCameraLightMeter();
    } catch (err) {
        const camInp = document.getElementById('p_foto_camera_input');
        if (camInp) camInp.click();
    }
}

async function switchPesertaCamera() {
    _pesertaCamFacing = (_pesertaCamFacing === 'environment') ? 'user' : 'environment';
    await openPesertaCamera();
}

function startCameraLightMeter() {
    if (_pesertaCamMeterTimer) clearInterval(_pesertaCamMeterTimer);
    const meterEl = document.getElementById('p_cam_light_meter');
    const video = document.getElementById('p_cam_video');
    const probeCanvas = document.createElement('canvas');
    probeCanvas.width = 48; probeCanvas.height = 48;
    const pCtx = probeCanvas.getContext('2d', { willReadFrequently: true });
    _pesertaCamMeterTimer = setInterval(() => {
        if (!video || video.readyState < 2 || !meterEl) return;
        pCtx.drawImage(video, 0, 0, 48, 48);
        const d = pCtx.getImageData(0, 0, 48, 48).data;
        let sum = 0;
        for (let i = 0; i < d.length; i += 4) sum += 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
        const avg = sum / (48 * 48);
        if (avg < 85) {
            meterEl.className = 'badge bg-warning text-dark';
            meterEl.innerHTML = '<i class="fas fa-moon me-1"></i>Agak Gelap · AI Siap Cerahkan';
        } else if (avg > 195) {
            meterEl.className = 'badge bg-info text-dark';
            meterEl.innerHTML = '<i class="fas fa-sun me-1"></i>Terang · AI Siap Seimbangkan';
        } else {
            meterEl.className = 'badge bg-success';
            meterEl.innerHTML = '<i class="fas fa-check me-1"></i>Cahaya Optimal';
        }
    }, 500);
}

function snapPesertaCamera() {
    const video = document.getElementById('p_cam_video');
    if (!video || video.readyState < 2) return;
    const snapCanvas = document.createElement('canvas');
    snapCanvas.width = video.videoWidth || 720;
    snapCanvas.height = video.videoHeight || 720;
    snapCanvas.getContext('2d').drawImage(video, 0, 0, snapCanvas.width, snapCanvas.height);
    const img = new Image();
    img.onload = function() {
        _pesertaRawImage = img;
        document.getElementById('p_hapus_foto').value = '0';
        const aiCb = document.getElementById('p_ai_enhance'); if (aiCb) aiCb.checked = true;
        const rc = document.getElementById('p_resize_controls'); if (rc) rc.classList.remove('d-none');
        closePesertaCamera();
        applyPesertaFotoResize();
    };
    img.src = snapCanvas.toDataURL('image/jpeg', 0.95);
}

function onPesertaFotoSelected(input, fromCamera) {
    const file = input && input.files && input.files[0];
    if (!file) return;
    if (!file.type || !file.type.startsWith('image/')) {
        alert('Pilih file gambar (JPG, PNG, atau WebP).');
        input.value = '';
        return;
    }
    const reader = new FileReader();
    reader.onload = function(ev) {
        const img = new Image();
        img.onload = function() {
            _pesertaRawImage = img;
            document.getElementById('p_hapus_foto').value = '0';
            const aiCb = document.getElementById('p_ai_enhance'); if (aiCb && fromCamera) aiCb.checked = true;
            const rc = document.getElementById('p_resize_controls'); if (rc) rc.classList.remove('d-none');
            closePesertaCamera();
            applyPesertaFotoResize();
        };
        img.src = ev.target.result;
    };
    reader.readAsDataURL(file);
}

function enhancePhotoWithML(ctx, w, h, level) {
    const imgData = ctx.getImageData(0, 0, w, h);
    const data = imgData.data;
    const totalPixels = w * h;
    if (totalPixels === 0) return '';
    const hist = new Uint32Array(256);
    let sumR = 0, sumG = 0, sumB = 0, sumY = 0;
    for (let i = 0; i < data.length; i += 4) {
        const r = data[i], g = data[i + 1], b = data[i + 2];
        const y = Math.min(255, Math.max(0, Math.round(0.299 * r + 0.587 * g + 0.114 * b)));
        hist[y]++; sumR += r; sumG += g; sumB += b; sumY += y;
    }
    const meanY = sumY / totalPixels;
    const meanR = sumR / totalPixels, meanG = sumG / totalPixels, meanB = sumB / totalPixels;
    const meanGray = (meanR + meanG + meanB) / 3 || 1;
    let acc = 0, pLow = 0, pHigh = 255;
    for (let v = 0; v < 256; v++) {
        acc += hist[v];
        if (acc <= totalPixels * 0.02) pLow = v;
        if (acc <= totalPixels * 0.98) pHigh = v;
    }
    if (pHigh - pLow < 30) { pLow = 0; pHigh = 255; }
    const strength = level === 'strong' ? 1.0 : (level === 'soft' ? 0.5 : 0.78);
    const targetMean = level === 'strong' ? 148 : 134;
    let gamma = 1.0;
    if (meanY < targetMean - 8) {
        const ratio = Math.max(0.45, meanY / targetMean);
        gamma = Math.max(0.55, Math.min(1.0, 1.0 - (1.0 - Math.pow(ratio, 0.55)) * strength));
    } else if (meanY > 180) {
        gamma = 1.0 + Math.min(0.32, ((meanY - 175) / 140) * strength);
    }
    const wbMix = 0.42 * strength;
    const gainR = 1 + (Math.max(0.82, Math.min(1.22, meanGray / (meanR || 1))) - 1) * wbMix;
    const gainG = 1 + (Math.max(0.82, Math.min(1.22, meanGray / (meanG || 1))) - 1) * wbMix;
    const gainB = 1 + (Math.max(0.82, Math.min(1.22, meanGray / (meanB || 1))) - 1) * wbMix;
    const stretchMix = 0.45 * strength;
    const lut = new Uint8ClampedArray(256);
    for (let v = 0; v < 256; v++) {
        const stretched = ((v - pLow) / (pHigh - pLow)) * 255;
        const blended = v * (1 - stretchMix) + Math.max(0, Math.min(255, stretched)) * stretchMix;
        const gammaVal = 255 * Math.pow(blended / 255, gamma);
        const shadowBoost = (meanY < 115 && v < 90) ? ((90 - v) * 0.22 * strength) : 0;
        lut[v] = Math.max(0, Math.min(255, Math.round(gammaVal + shadowBoost)));
    }
    const satBoost = 1 + 0.08 * strength;
    for (let i = 0; i < data.length; i += 4) {
        const r = lut[Math.min(255, Math.max(0, Math.round(data[i] * gainR)))];
        const g = lut[Math.min(255, Math.max(0, Math.round(data[i + 1] * gainG)))];
        const b = lut[Math.min(255, Math.max(0, Math.round(data[i + 2] * gainB)))];
        const luma = 0.299 * r + 0.587 * g + 0.114 * b;
        data[i]     = Math.min(255, Math.max(0, Math.round(luma + (r - luma) * satBoost)));
        data[i + 1] = Math.min(255, Math.max(0, Math.round(luma + (g - luma) * satBoost)));
        data[i + 2] = Math.min(255, Math.max(0, Math.round(luma + (b - luma) * satBoost)));
    }
    ctx.putImageData(imgData, 0, 0);
    return 'AI Aktif: ' + (gamma < 0.96 ? ('Cahaya +' + Math.round((1 - gamma) * 100) + '%') : 'Cahaya seimbang') + ' · White Balance';
}

function applyPesertaFotoResize() {
    if (!_pesertaRawImage) return;
    const maxPx = parseInt(document.getElementById('p_resize_max').value, 10) || 0;
    const mode = document.getElementById('p_resize_mode').value || 'square';
    const qualityPct = parseInt(document.getElementById('p_resize_quality').value, 10) || 82;
    const aiEnabled = !!(document.getElementById('p_ai_enhance') && document.getElementById('p_ai_enhance').checked);
    const aiLevel = (document.getElementById('p_ai_level') && document.getElementById('p_ai_level').value) || 'auto';
    const qLbl = document.getElementById('p_resize_quality_lbl');
    if (qLbl) qLbl.textContent = qualityPct + '%';

    const srcW = _pesertaRawImage.naturalWidth || _pesertaRawImage.width;
    const srcH = _pesertaRawImage.naturalHeight || _pesertaRawImage.height;
    let sx = 0, sy = 0, sw = srcW, sh = srcH, dw = srcW, dh = srcH;
    if (mode === 'square') {
        const side = Math.min(srcW, srcH);
        sx = Math.floor((srcW - side) / 2);
        sy = Math.floor((srcH - side) * 0.35);
        sw = side; sh = side;
        const target = (maxPx > 0 && side > maxPx) ? maxPx : side;
        dw = target; dh = target;
    } else if (maxPx > 0 && (srcW > maxPx || srcH > maxPx)) {
        const ratio = Math.min(maxPx / srcW, maxPx / srcH);
        dw = Math.max(1, Math.round(srcW * ratio));
        dh = Math.max(1, Math.round(srcH * ratio));
    }

    const canvas = document.createElement('canvas');
    canvas.width = dw; canvas.height = dh;
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, dw, dh);
    ctx.imageSmoothingEnabled = true; ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(_pesertaRawImage, sx, sy, sw, sh, 0, 0, dw, dh);

    const aiStatusEl = document.getElementById('p_ai_status');
    const aiBadgeEl = document.getElementById('p_ai_badge');
    if (aiEnabled) {
        const summary = enhancePhotoWithML(ctx, dw, dh, aiLevel);
        if (aiStatusEl) { aiStatusEl.textContent = summary; aiStatusEl.classList.remove('d-none'); }
        if (aiBadgeEl) aiBadgeEl.classList.remove('d-none');
    } else {
        if (aiStatusEl) aiStatusEl.classList.add('d-none');
        if (aiBadgeEl) aiBadgeEl.classList.add('d-none');
    }

    // Prioritaskan format WebP (lebih hemat ~25-35% ukuran file), fallback otomatis ke JPEG
    const qFloat = qualityPct / 100;
    let dataUrl = '';
    let fmtLabel = 'JPEG';
    try {
        const webpUrl = canvas.toDataURL('image/webp', qFloat);
        if (webpUrl && webpUrl.startsWith('data:image/webp')) {
            dataUrl = webpUrl;
            fmtLabel = 'WebP';
        }
    } catch (e) {}
    if (!dataUrl) {
        dataUrl = canvas.toDataURL('image/jpeg', qFloat);
        fmtLabel = 'JPEG';
    }
    document.getElementById('p_foto_resized').value = dataUrl;
    const estKb = Math.max(1, Math.round((dataUrl.length * 3) / 4 / 1024));
    setPesertaFotoPreview(dataUrl, `Hasil optimalisasi (${fmtLabel}): ${dw}×${dh} px (~${estKb} KB) — siap disimpan.`, true);
}

function clearPesertaFoto() {
    closePesertaCamera();
    _pesertaRawImage = null;
    ['p_foto_file','p_foto_camera_input','p_foto_resized'].forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
    const h = document.getElementById('p_hapus_foto'); if (h) h.value = '1';
    ['p_resize_controls','p_ai_status','p_ai_badge'].forEach(id => { const el = document.getElementById(id); if (el) el.classList.add('d-none'); });
    setPesertaFotoPreview('', 'Foto akan dihapus saat disimpan.', false);
}

document.addEventListener('hidden.bs.modal', (ev) => {
    if (ev.target && ev.target.id === 'pesertaModal') closePesertaCamera();
});

function toggleInlineKelompok(forceState) {
    const wrap = document.getElementById('inlineKelompokWrap');
    const inp = document.getElementById('inlineKelompokInput');
    const msg = document.getElementById('inlineKelompokMsg');
    if (!wrap) return;
    const show = typeof forceState === 'boolean' ? forceState : wrap.classList.contains('d-none');
    wrap.classList.toggle('d-none', !show);
    if (show && inp) {
        inp.value = '';
        if (msg) { msg.className = 'd-block mt-1 text-muted'; msg.textContent = 'Tekan Enter atau klik Tambah untuk menyimpan ke daftar.'; }
        setTimeout(() => inp.focus(), 50);
    }
}

async function saveInlineKelompok() {
    const inp = document.getElementById('inlineKelompokInput');
    const btn = document.getElementById('inlineKelompokSaveBtn');
    const msg = document.getElementById('inlineKelompokMsg');
    const sel = document.getElementById('p_kelompok');
    const csrf = document.getElementById('p_csrf_token');
    const portal = document.getElementById('ppgSpaView')?.getAttribute('data-portal') || 'pengajar';
    if (!inp || !sel) return;
    const nama = inp.value.trim();
    if (!nama) {
        if (msg) { msg.className = 'd-block mt-1 text-danger'; msg.textContent = 'Nama kelompok wajib diisi.'; }
        inp.focus(); return;
    }
    if (btn) btn.disabled = true;
    try {
        const fd = new FormData();
        fd.append('add_kelompok', '1');
        fd.append('csrf_token', csrf ? csrf.value : '');
        fd.append('nama_kelompok', nama);
        const res = await fetch('ppg/api/fragment.php?portal=' + encodeURIComponent(portal), {
            method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin'
        });
        const json = await res.json();
        if (json.success && Array.isArray(json.list)) {
            sel.innerHTML = '<option value="">-- Pilih Kelompok --</option>';
            json.list.forEach(item => {
                const opt = document.createElement('option'); opt.value = item; opt.textContent = item; sel.appendChild(opt);
            });
            sel.value = json.nama_kelompok || nama;
            toggleInlineKelompok(false);
        } else if (msg) {
            msg.className = 'd-block mt-1 text-danger'; msg.textContent = json.message || 'Gagal menambahkan kelompok.';
        }
    } catch (err) {
        if (msg) { msg.className = 'd-block mt-1 text-danger'; msg.textContent = 'Gagal terhubung ke server.'; }
    } finally {
        if (btn) btn.disabled = false;
    }
}

async function deleteSelectedKelompok() {
    const sel = document.getElementById('p_kelompok');
    const btn = document.getElementById('btnDeleteKelompok');
    const csrf = document.getElementById('p_csrf_token');
    const portal = document.getElementById('ppgSpaView')?.getAttribute('data-portal') || 'admin';
    if (!sel) return;
    const nama = (sel.value || '').trim();
    if (!nama) {
        alert('Pilih terlebih dahulu kelompok pada dropdown yang ingin dihapus.');
        sel.focus();
        return;
    }
    if (!confirm('Hapus kelompok "' + nama + '" dari daftar dropdown?\n(Kolom kelompok pada murid yang memakai nama ini juga akan dikosongkan.)')) {
        return;
    }
    if (btn) btn.disabled = true;
    try {
        const fd = new FormData();
        fd.append('delete_kelompok', '1');
        fd.append('csrf_token', csrf ? csrf.value : '');
        fd.append('nama_kelompok', nama);
        const res = await fetch('ppg/api/fragment.php?portal=' + encodeURIComponent(portal), {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        });
        const json = await res.json();
        if (json.success && Array.isArray(json.list)) {
            sel.innerHTML = '<option value="">-- Pilih Kelompok --</option>';
            json.list.forEach(item => {
                const opt = document.createElement('option');
                opt.value = item;
                opt.textContent = item;
                sel.appendChild(opt);
            });
            sel.value = '';
        } else {
            alert(json.message || 'Gagal menghapus kelompok.');
        }
    } catch (err) {
        alert('Gagal terhubung ke server.');
    } finally {
        if (btn) btn.disabled = false;
    }
}

function setKelompokSelectValue(val) {
    const sel = document.getElementById('p_kelompok');
    if (!sel) return;
    const v = (val || '').trim();
    if (v !== '' && !Array.from(sel.options).some(o => o.value === v)) {
        const opt = document.createElement('option'); opt.value = v; opt.textContent = v; sel.appendChild(opt);
    }
    sel.value = v;
}

function previewPesertaFoto(src, nama) {
    if (!src) return;
    const img = document.getElementById('fp_img');
    const title = document.getElementById('fp_title');
    if (img) img.src = src;
    if (title) title.textContent = 'Foto: ' + (nama || 'Murid PPG');
    new bootstrap.Modal(document.getElementById('fotoPreviewModal')).show();
}

function resetPesertaForm() {
    closePesertaCamera();
    _pesertaRawImage = null;
    document.getElementById('pesertaModalTitle').textContent = 'Tambah Murid PPG';
    document.getElementById('peserta_id').value = 0;
    ['p_nama_lengkap','p_nama_panggilan','p_tanggal_lahir','p_nama_orangtua','p_no_hp_orangtua','p_alamat','p_catatan','p_foto_resized','p_foto_file','p_foto_camera_input'].forEach(id => {
        const el = document.getElementById(id); if (el) el.value = '';
    });
    const h = document.getElementById('p_hapus_foto'); if (h) h.value = '0';
    ['p_resize_controls','p_ai_status','p_ai_badge'].forEach(id => { const el = document.getElementById(id); if (el) el.classList.add('d-none'); });
    setPesertaFotoPreview('', 'Ambil langsung dari kamera HP atau galeri. Otomatis dioptimalkan cahaya & di-resize.', false);
    setKelompokSelectValue('');
    toggleInlineKelompok(false);
    document.getElementById('p_jenis_kelamin').value = 'L';
    document.getElementById('p_status').value = 'aktif';
}

function editPeserta(p) {
    closePesertaCamera();
    _pesertaRawImage = null;
    document.getElementById('pesertaModalTitle').textContent = 'Edit & Foto Murid PPG';
    document.getElementById('peserta_id').value = p.id || 0;
    document.getElementById('p_nama_lengkap').value = p.nama_lengkap || '';
    document.getElementById('p_nama_panggilan').value = p.nama_panggilan || '';
    document.getElementById('p_jenis_kelamin').value = p.jenis_kelamin || 'L';
    document.getElementById('p_tanggal_lahir').value = p.tanggal_lahir || '';
    setKelompokSelectValue(p.kelompok || '');
    toggleInlineKelompok(false);
    document.getElementById('p_nama_orangtua').value = p.nama_orangtua || '';
    document.getElementById('p_no_hp_orangtua').value = p.no_hp_orangtua || '';
    document.getElementById('p_alamat').value = p.alamat || '';
    document.getElementById('p_status').value = p.status || 'aktif';
    document.getElementById('p_catatan').value = p.catatan || '';
    ['p_foto_file','p_foto_camera_input','p_foto_resized'].forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
    const h = document.getElementById('p_hapus_foto'); if (h) h.value = '0';
    ['p_resize_controls','p_ai_status','p_ai_badge'].forEach(id => { const el = document.getElementById(id); if (el) el.classList.add('d-none'); });
    if (p.foto) {
        setPesertaFotoPreview(p.foto, 'Foto tersimpan. Ambil foto baru dari kamera HP atau galeri untuk mengganti.', true);
    } else {
        setPesertaFotoPreview('', 'Belum ada foto. Klik Ambil Foto (Kamera) atau Galeri.', false);
    }
    new bootstrap.Modal(document.getElementById('pesertaModal')).show();
}
</script>
