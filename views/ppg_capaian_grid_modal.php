<!-- Shared Modal: Grid Ceklis Halaman Materi / Kitab (Support Halaman Bolong & Rentang Cepat) -->
<style>
    .cg-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(46px, 1fr));
        gap: 6px;
    }
    .cg-cell {
        height: 42px;
        border-radius: 10px;
        border: 1.5px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        font-weight: 700;
        font-size: 13px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        user-select: none;
        transition: all 0.12s ease;
    }
    .cg-cell:active { transform: scale(0.93); }
    .cg-cell.done {
        background: linear-gradient(135deg, #0f4c3a 0%, #166534 100%);
        border-color: #0a3628;
        color: #fef9c3;
        box-shadow: 0 2px 6px rgba(15, 76, 58, 0.22);
    }
    .cg-cell.bolong {
        background: #fef2f2;
        border-color: #ef4444;
        color: #b91c1c;
    }
    .cg-chunk-btn {
        font-size: 11px;
        padding: 4px 10px;
        border-radius: 999px;
    }
</style>

<div class="modal fade" id="capaianGridModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0"><i class="fas fa-table-cells me-2"></i>Ceklis Per Halaman</h5>
                    <small id="cg_subtitle" class="opacity-75">Santri · Materi</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Ringkasan Live -->
                <div class="p-2 px-3 rounded-3 border bg-light mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <span class="badge bg-success me-1" id="cg_done_badge">0 / 0 hal (0%)</span>
                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle d-none" id="cg_bolong_badge"></span>
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        <button type="button" class="btn btn-sm btn-success py-1 px-2" style="font-size: 11px;" onclick="cgSelectAll(true)">
                            <i class="fas fa-check-double me-1"></i>Ceklis Semua
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" style="font-size: 11px;" onclick="cgSelectAll(false)">
                            <i class="fas fa-eraser me-1"></i>Kosongkan
                        </button>
                    </div>
                </div>

                <!-- Tandai Rentang Cepat -->
                <div class="p-2 px-3 rounded-3 border mb-3" style="background: #f8faf9;">
                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-sm-auto small fw-semibold text-muted">Rentang Cepat:</div>
                        <div class="col-6 col-sm-3">
                            <input type="number" id="cg_range_from" class="form-control form-control-sm" min="1" placeholder="Dari hal">
                        </div>
                        <div class="col-6 col-sm-3">
                            <input type="number" id="cg_range_to" class="form-control form-control-sm" min="1" placeholder="Sampai hal">
                        </div>
                        <div class="col-12 col-sm-auto d-flex gap-1">
                            <button type="button" class="btn btn-sm btn-outline-success" onclick="cgApplyRange(true)">
                                <i class="fas fa-check me-1"></i>Centang
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="cgApplyRange(false)">
                                <i class="fas fa-times me-1"></i>Lepas
                            </button>
                        </div>
                    </div>
                    <div class="text-muted mt-1" style="font-size: 11px;">
                        Tip: Jika semua sudah terisi kecuali hal. 67 &amp; 89 → klik <strong>Ceklis Semua</strong>, lalu ketuk angka <strong>67</strong> dan <strong>89</strong> untuk melepasnya.
                    </div>
                </div>

                <!-- Tab Chunk 50 Halaman (jika kitab > 50 halaman) -->
                <div id="cg_chunks" class="d-flex flex-wrap gap-1 mb-3 d-none"></div>

                <!-- Grid Nomor Halaman -->
                <div id="cg_grid" class="cg-grid"></div>
            </div>
            <div class="modal-footer d-flex justify-content-between">
                <div class="small text-muted">
                    <span class="d-inline-block rounded me-1" style="width:12px;height:12px;background:#0f4c3a;vertical-align:middle;"></span>Selesai
                    <span class="d-inline-block rounded ms-2 me-1 border border-danger" style="width:12px;height:12px;background:#fef2f2;vertical-align:middle;"></span>Bolong
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-ppg btn-sm px-3" onclick="cgSaveToRow()">
                        <i class="fas fa-check me-1"></i>Terapkan ke Santri
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let _cgState = { pid: 0, maxHal: 1, doneSet: new Set(), chunkIdx: 0, chunkSize: 50 };

function cgParseRanges(raw, maxHal) {
    const s = new Set();
    if (!raw) return s;
    String(raw).split(',').forEach(part => {
        part = part.trim();
        if (!part) return;
        if (part.includes('-')) {
            const [aStr, bStr] = part.split('-', 2);
            let a = Math.max(1, Math.min(maxHal, parseInt(aStr, 10) || 1));
            let b = Math.max(1, Math.min(maxHal, parseInt(bStr, 10) || 1));
            if (a > b) { const t = a; a = b; b = t; }
            for (let p = a; p <= b; p++) s.add(p);
        } else {
            const p = parseInt(part, 10);
            if (p >= 1 && p <= maxHal) s.add(p);
        }
    });
    return s;
}

function cgCompressRanges(numArr) {
    if (!numArr || numArr.length === 0) return '';
    const sorted = Array.from(new Set(numArr.map(Number))).sort((a, b) => a - b);
    const out = [];
    let start = sorted[0], prev = sorted[0];
    for (let i = 1; i < sorted.length; i++) {
        if (sorted[i] === prev + 1) {
            prev = sorted[i];
        } else {
            out.push(start === prev ? String(start) : (start + '-' + prev));
            start = sorted[i];
            prev = sorted[i];
        }
    }
    out.push(start === prev ? String(start) : (start + '-' + prev));
    return out.join(',');
}

function cgComputeBolong(doneSet, maxHal) {
    if (doneSet.size === 0 || doneSet.size >= maxHal) return [];
    let maxDone = 0;
    doneSet.forEach(p => { if (p > maxDone) maxDone = p; });
    const bolong = [];
    for (let p = 1; p <= maxDone; p++) {
        if (!doneSet.has(p)) bolong.push(p);
    }
    return bolong;
}

function openCapaianGrid(pid, namaSantri, namaMateri, maxHal) {
    const selInp = document.getElementById('hal_selesai_' + pid);
    const halInp = document.getElementById('hal_input_' + pid);
    const raw = selInp ? selInp.value.trim() : '';
    let doneSet = new Set();
    if (raw !== '') {
        doneSet = cgParseRanges(raw, maxHal);
    } else {
        const cnt = halInp ? Math.min(maxHal, Math.max(0, parseInt(halInp.value, 10) || 0)) : 0;
        for (let p = 1; p <= cnt; p++) doneSet.add(p);
    }
    _cgState = { pid: pid, maxHal: maxHal, doneSet: doneSet, chunkIdx: 0, chunkSize: 50 };
    const sub = document.getElementById('cg_subtitle');
    if (sub) sub.textContent = namaSantri + ' · ' + namaMateri + ' (Target ' + maxHal + ' hal)';
    const rf = document.getElementById('cg_range_from'); if (rf) { rf.value = ''; rf.max = maxHal; }
    const rt = document.getElementById('cg_range_to'); if (rt) { rt.value = ''; rt.max = maxHal; }
    cgRender();
    new bootstrap.Modal(document.getElementById('capaianGridModal')).show();
}

function cgRender() {
    const { maxHal, doneSet, chunkIdx, chunkSize } = _cgState;
    const doneCount = doneSet.size;
    const pct = maxHal > 0 ? Math.round((doneCount / maxHal) * 1000) / 10 : 0;
    const doneBadge = document.getElementById('cg_done_badge');
    if (doneBadge) doneBadge.textContent = `${doneCount} / ${maxHal} hal (${pct}%)`;

    const bolong = cgComputeBolong(doneSet, maxHal);
    const bolongBadge = document.getElementById('cg_bolong_badge');
    if (bolongBadge) {
        if (bolong.length > 0) {
            bolongBadge.textContent = 'Bolong: Hal. ' + cgCompressRanges(bolong);
            bolongBadge.classList.remove('d-none');
        } else {
            bolongBadge.classList.add('d-none');
        }
    }

    // Chunk tabs
    const chunksWrap = document.getElementById('cg_chunks');
    const totalChunks = Math.ceil(maxHal / chunkSize);
    if (chunksWrap) {
        if (totalChunks > 1) {
            chunksWrap.classList.remove('d-none');
            let html = '';
            for (let c = 0; c < totalChunks; c++) {
                const s = c * chunkSize + 1;
                const e = Math.min(maxHal, (c + 1) * chunkSize);
                const active = c === chunkIdx ? 'btn-success' : 'btn-outline-secondary';
                html += `<button type="button" class="btn ${active} cg-chunk-btn" onclick="cgSetChunk(${c})">${s}–${e}</button>`;
            }
            chunksWrap.innerHTML = html;
        } else {
            chunksWrap.classList.add('d-none');
            chunksWrap.innerHTML = '';
        }
    }

    // Grid cells
    const grid = document.getElementById('cg_grid');
    if (!grid) return;
    const start = chunkIdx * chunkSize + 1;
    const end = Math.min(maxHal, (chunkIdx + 1) * chunkSize);
    let maxDone = 0;
    doneSet.forEach(p => { if (p > maxDone) maxDone = p; });

    let cells = '';
    for (let p = start; p <= end; p++) {
        const isDone = doneSet.has(p);
        const isBolong = !isDone && p < maxDone;
        const cls = isDone ? 'done' : (isBolong ? 'bolong' : '');
        cells += `<button type="button" class="cg-cell ${cls}" onclick="cgTogglePage(${p})">${p}</button>`;
    }
    grid.innerHTML = cells;
}

function cgSetChunk(idx) {
    _cgState.chunkIdx = idx;
    cgRender();
}

function cgTogglePage(p) {
    if (_cgState.doneSet.has(p)) _cgState.doneSet.delete(p);
    else _cgState.doneSet.add(p);
    cgRender();
}

function cgSelectAll(checked) {
    _cgState.doneSet.clear();
    if (checked) {
        for (let p = 1; p <= _cgState.maxHal; p++) _cgState.doneSet.add(p);
    }
    cgRender();
}

function cgApplyRange(checked) {
    const a = parseInt(document.getElementById('cg_range_from').value, 10);
    const b = parseInt(document.getElementById('cg_range_to').value, 10);
    if (!a || !b) return;
    const lo = Math.max(1, Math.min(_cgState.maxHal, Math.min(a, b)));
    const hi = Math.max(1, Math.min(_cgState.maxHal, Math.max(a, b)));
    for (let p = lo; p <= hi; p++) {
        if (checked) _cgState.doneSet.add(p);
        else _cgState.doneSet.delete(p);
    }
    cgRender();
}

function cgSyncRowUI(pid, doneSet, maxHal) {
    const doneArr = Array.from(doneSet);
    const count = doneArr.length;
    const compressed = cgCompressRanges(doneArr);
    const bolong = cgComputeBolong(doneSet, maxHal);

    const halInp = document.getElementById('hal_input_' + pid);
    const selInp = document.getElementById('hal_selesai_' + pid);
    const modeInp = document.getElementById('hal_mode_grid_' + pid);
    if (halInp) halInp.value = count;
    if (selInp) selInp.value = compressed;
    if (modeInp) modeInp.value = '1';

    if (typeof updateProgressRow === 'function') {
        updateProgressRow(pid, maxHal);
    }
    const bolongWrap = document.getElementById('bolong_wrap_' + pid);
    if (bolongWrap) {
        if (bolong.length > 0) {
            bolongWrap.innerHTML = `<span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle fw-normal" style="font-size: 11px;"><i class="fas fa-circle-exclamation me-1"></i>Bolong: Hal. ${cgCompressRanges(bolong)}</span>`;
            bolongWrap.classList.remove('d-none');
        } else {
            bolongWrap.innerHTML = '';
            bolongWrap.classList.add('d-none');
        }
    }
}

function cgSaveToRow() {
    cgSyncRowUI(_cgState.pid, _cgState.doneSet, _cgState.maxHal);
    const modalEl = document.getElementById('capaianGridModal');
    const inst = bootstrap.Modal.getInstance(modalEl);
    if (inst) inst.hide();
}

// Tandai rentang halaman ke SEMUA santri di kelas (mis. pertemuan hari ini: hal. 65-68)
function applyBatchRangeAll(maxHal, checked) {
    const fromEl = document.getElementById('batch_range_from');
    const toEl = document.getElementById('batch_range_to');
    if (!fromEl || !toEl) return;
    const a = parseInt(fromEl.value, 10);
    const b = parseInt(toEl.value, 10);
    if (!a || !b) {
        alert('Isi halaman "Dari" dan "Sampai" terlebih dahulu.');
        return;
    }
    const lo = Math.max(1, Math.min(maxHal, Math.min(a, b)));
    const hi = Math.max(1, Math.min(maxHal, Math.max(a, b)));
    document.querySelectorAll('input[id^="hal_selesai_"]').forEach(selInp => {
        const pid = parseInt(selInp.id.replace('hal_selesai_', ''), 10);
        const halInp = document.getElementById('hal_input_' + pid);
        let doneSet = selInp.value.trim() !== ''
            ? cgParseRanges(selInp.value, maxHal)
            : (() => {
                const s = new Set();
                const c = halInp ? Math.min(maxHal, Math.max(0, parseInt(halInp.value, 10) || 0)) : 0;
                for (let p = 1; p <= c; p++) s.add(p);
                return s;
            })();
        for (let p = lo; p <= hi; p++) {
            if (checked) doneSet.add(p);
            else doneSet.delete(p);
        }
        cgSyncRowUI(pid, doneSet, maxHal);
    });
}
</script>
