<?php
/**
 * SPA Modular API & Fragment Router untuk semua portal PPG (admin, pengajar, bk)
 * - GET (normal)   : mengembalikan HTML partial dari ppg/modules/{portal}/{page}.php
 * - GET (delete_*) : mengeksekusi hapus data dan mengembalikan JSON {success, message, reload_query}
 * - POST           : mengeksekusi simpan data dan mengembalikan JSON {success, message, reload_query}
 */
require_once __DIR__ . '/../../controllers/PpgController.php';

$ppg = new PpgController();

function spaJson($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!$ppg->isLoggedIn()) {
    spaJson(['success' => false, 'redirect' => 'ppg.php', 'message' => 'Sesi login berakhir.'], 401);
}

$portal = $_GET['portal'] ?? 'admin';
if (!in_array($portal, ['admin', 'pengajar', 'bk'], true)) {
    $portal = 'admin';
}

$csrfToken = $ppg->generateCSRFToken();
$currentUser = $ppg->currentUser();
$isAdminPpg = $ppg->isAdminPpg();
$isScopedRole = $ppg->isScopedToOwnClasses();

// ==================== HANDLE POST ACTIONS ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['set_active_jadwal'])) {
        $res = $ppg->switchActiveJadwal($_POST);
        $curPage = preg_replace('/[^a-z_]/', '', (string)($_POST['current_page'] ?? 'absensi'));
        if ($curPage === '') $curPage = 'absensi';
        $jid = (int)($res['jadwal_id'] ?? 0);
        if ($curPage === 'naik_kelas') {
            $res['reload_query'] = "page=naik_kelas" . ($jid > 0 ? "&dari_jadwal_id={$jid}" : '');
        } else {
            $res['reload_query'] = "page={$curPage}" . ($jid > 0 ? "&jadwal_id={$jid}" : '');
        }
        spaJson($res);
    }
    if (isset($_POST['save_peserta'])) {
        $res = $ppg->savePeserta($_POST, $_FILES);
        if ($portal === 'pengajar') {
            $jid = (int)($_POST['auto_enroll_jadwal_id'] ?? 0);
            if (!empty($res['success'])) {
                $res['celebrate_title'] = 'Alhamdulillah, Mugi Lancar Barokah';
                $res['celebrate_subtitle'] = $res['message'] ?? 'Data murid PPG berhasil disimpan.';
            }
            $res['reload_query'] = 'page=peserta' . ($jid > 0 ? "&jadwal_id={$jid}" : '');
        } else {
            $res['reload_query'] = 'page=peserta';
        }
        spaJson($res);
    }
    if (isset($_POST['import_peserta'])) {
        $res = $ppg->importPesertaBatch($_POST);
        $res['reload_query'] = 'page=peserta';
        spaJson($res);
    }
    if (isset($_POST['add_kelompok'])) {
        $res = $ppg->addKelompok($_POST);
        spaJson($res);
    }
    if (isset($_POST['delete_kelompok'])) {
        $res = $ppg->deleteKelompok($_POST);
        spaJson($res);
    }
    if (isset($_POST['save_pengajar'])) {
        $res = $ppg->savePengajar($_POST);
        $res['reload_query'] = 'page=setting_ppg&step=3';
        spaJson($res);
    }
    if (isset($_POST['save_jadwal'])) {
        $res = $ppg->saveJadwal($_POST);
        $res['reload_query'] = 'page=setting_ppg&step=2';
        spaJson($res);
    }
    if (isset($_POST['save_mapping_pengajar'])) {
        $res = $ppg->saveMappingPengajar($_POST);
        $jid = (int)($_POST['jadwal_id'] ?? 0);
        $res['reload_query'] = "page=setting_ppg&step=4&jadwal_id={$jid}";
        spaJson($res);
    }
    if (isset($_POST['save_mapping_anggota'])) {
        $res = $ppg->saveMappingAnggota($_POST);
        $jid = (int)($_POST['jadwal_id'] ?? 0);
        if ($portal === 'pengajar') {
            if (!empty($res['success'])) {
                $res['celebrate_title'] = 'Alhamdulillah, Mugi Lancar Barokah';
                $res['celebrate_subtitle'] = $res['message'] ?? 'Enroll siswa ke kelas berhasil disimpan.';
            }
            $res['reload_query'] = "page=peserta&jadwal_id={$jid}";
        } else {
            $res['reload_query'] = "page=setting_ppg&step=3&jadwal_id={$jid}";
        }
        spaJson($res);
    }
    if (isset($_POST['proses_naik_kelas'])) {
        $res = $ppg->prosesNaikKelas($_POST);
        $did = (int)($_POST['dari_jadwal_id'] ?? 0);
        if (!empty($res['success'])) {
            $res['celebrate_title'] = 'Alhamdulillah, Mugi Lancar Barokah';
            $res['celebrate_subtitle'] = $res['message'] ?? 'Kenaikan kelas berhasil diproses.';
        }
        $res['reload_query'] = "page=naik_kelas&dari_jadwal_id={$did}";
        spaJson($res);
    }
    if (isset($_POST['save_mapping'])) {
        $res = $ppg->saveKelasMapping($_POST);
        $jid = (int)($_POST['jadwal_id'] ?? 0);
        $res['reload_query'] = "page=setting_ppg&step=3&jadwal_id={$jid}";
        spaJson($res);
    }
    if (isset($_POST['add_materi_kategori'])) {
        $res = $ppg->addMateriKategori($_POST);
        spaJson($res);
    }
    if (isset($_POST['save_materi'])) {
        $res = $ppg->saveKurikulumMateri($_POST);
        $res['reload_query'] = !empty($_POST['from_setting']) ? 'page=setting_ppg&step=1' : 'page=kurikulum&tab=materi';
        spaJson($res);
    }
    if (isset($_POST['save_capaian'])) {
        $res = $ppg->saveCapaianBatch($_POST);
        $mid = (int)($_POST['materi_id'] ?? 0);
        $jFilter = urlencode($_POST['filter_jenjang'] ?? '');
        $kFilter = (int)($_POST['filter_jadwal_id'] ?? 0);
        if ($portal === 'pengajar') {
            $res['reload_query'] = "page=capaian&materi_id={$mid}&jadwal_id={$kFilter}";
        } else {
            $res['reload_query'] = "page=kurikulum&tab=capaian&materi_id={$mid}&jenjang={$jFilter}&jadwal_id={$kFilter}";
        }
        spaJson($res);
    }
    if (isset($_POST['save_absensi'])) {
        $res = $ppg->saveAbsensi($_POST);
        $tglR = urlencode($_POST['tanggal'] ?? date('Y-m-d'));
        $jR = urlencode($_POST['filter_jenjang'] ?? '');
        $kR = (int)($_POST['filter_jadwal_id'] ?? 0);
        if (!empty($res['success'])) {
            $res['celebrate_title'] = 'Alhamdulillah, Mugi Lancar Barokah';
            $res['celebrate_subtitle'] = $res['message'] ?? 'Absensi santri berhasil disimpan.';
        }
        if ($portal === 'pengajar') {
            $res['reload_query'] = "page=absensi&tanggal={$tglR}&jadwal_id={$kR}";
        } else {
            $res['reload_query'] = "page=absensi&tab=input&tanggal={$tglR}&jenjang={$jR}&jadwal_id={$kR}";
        }
        spaJson($res);
    }
    if (isset($_POST['save_absensi_mingguan'])) {
        $res = $ppg->saveAbsensiMingguan($_POST);
        $wkR = urlencode($_POST['minggu_mulai'] ?? date('Y-m-d'));
        $kR = (int)($_POST['jadwal_id'] ?? 0);
        if (!empty($res['success'])) {
            $res['celebrate_title'] = 'Alhamdulillah, Mugi Lancar Barokah';
            $res['celebrate_subtitle'] = $res['message'] ?? 'Rekap absensi mingguan berhasil disimpan.';
        }
        $res['reload_query'] = "page=absensi&mode=mingguan&minggu={$wkR}&jadwal_id={$kR}";
        spaJson($res);
    }
    if (isset($_POST['save_user'])) {
        $res = $ppg->saveUser($_POST);
        $res['reload_query'] = 'page=users&tab=akun';
        spaJson($res);
    }
    if (isset($_POST['save_role'])) {
        $res = $ppg->saveRole($_POST);
        $res['reload_query'] = 'page=users&tab=roles';
        spaJson($res);
    }
    if (isset($_POST['save_bk'])) {
        $res = $ppg->saveBkCatatan($_POST);
        $retPage = urlencode($_POST['return_page'] ?? 'masalah');
        $res['reload_query'] = "page={$retPage}";
        spaJson($res);
    }
    if (isset($_POST['reply_bk_pengajar'])) {
        $res = $ppg->replyBkToPengajar($_POST);
        $retPage = urlencode($_POST['return_page'] ?? 'masalah');
        $res['reload_query'] = "page={$retPage}";
        spaJson($res);
    }
    if (isset($_POST['save_wa_templates'])) {
        $res = $ppg->saveWaTemplates($_POST);
        $retPage = urlencode($_POST['return_page'] ?? 'beranda');
        $res['reload_query'] = "page={$retPage}";
        spaJson($res);
    }
    if (isset($_POST['save_lapor_bk'])) {
        $res = $ppg->saveBkLaporanPengajar($_POST);
        $res['reload_query'] = 'page=lapor_bk';
        spaJson($res);
    }
    if (isset($_POST['add_eskul'])) {
        $res = $ppg->addEskulMaster($_POST);
        spaJson($res);
    }
    if (isset($_POST['save_eskul_laporan'])) {
        $res = $ppg->saveEskulLaporan($_POST);
        if (!empty($res['success'])) {
            $res['celebrate_title'] = 'Alhamdulillah, Mugi Lancar Barokah';
            $res['celebrate_subtitle'] = $res['message'] ?? 'Laporan kegiatan ekstrakurikuler berhasil disimpan.';
        }
        $res['reload_query'] = 'page=eskul';
        spaJson($res);
    }
    if (isset($_POST['save_musyawaroh_usulan'])) {
        $res = $ppg->saveMusyawarohUsulan($_POST);
        if (!empty($res['success'])) {
            $res['celebrate_title'] = 'Alhamdulillah, Mugi Lancar Barokah';
            $res['celebrate_subtitle'] = $res['message'] ?? 'Usulan materi musyawaroh berhasil dikirim.';
        }
        $res['reload_query'] = 'page=usulan';
        spaJson($res);
    }
    if (isset($_POST['update_musyawaroh_keputusan'])) {
        $res = $ppg->updateMusyawarohKeputusan($_POST);
        $res['reload_query'] = 'page=musyawaroh';
        spaJson($res);
    }
    if (isset($_POST['toggle_musyawaroh_ceklis'])) {
        $res = $ppg->toggleMusyawarohDikerjakan($_POST);
        spaJson($res);
    }
    if (isset($_POST['save_musyawaroh_resume'])) {
        $res = $ppg->saveMusyawarohResumeAdmin($_POST);
        $bRet = urlencode($_POST['return_bulan'] ?? '');
        $res['reload_query'] = 'page=laporan&tab=musyawaroh_ceklis' . ($bRet !== '' ? "&bulan={$bRet}" : '');
        spaJson($res);
    }
    if (isset($_POST['escalate_ews_bk'])) {
        $res = $ppg->escalateEwsToBk($_POST);
        $res['reload_query'] = 'page=dashboard';
        spaJson($res);
    }
    if (isset($_POST['retrain_ews_ml'])) {
        $res = $ppg->retrainEwsMlModel($_POST);
        $res['reload_query'] = 'page=dashboard';
        spaJson($res);
    }
    if (isset($_POST['save_update_config'])) {
        $res = $ppg->saveUpdateConfig($_POST);
        $res['reload_query'] = 'page=update';
        spaJson($res);
    }
    if (isset($_POST['check_system_update'])) {
        $res = $ppg->checkSystemUpdate($_POST);
        $res['reload_query'] = 'page=update';
        spaJson($res);
    }
    if (isset($_POST['apply_system_update'])) {
        $res = $ppg->applySystemUpdate($_POST);
        $res['reload_query'] = 'page=update';
        spaJson($res);
    }
    if (isset($_POST['sync_system_db'])) {
        $res = $ppg->syncSystemDatabase($_POST);
        $res['reload_query'] = 'page=update';
        spaJson($res);
    }
    spaJson(['success' => false, 'message' => 'Aksi POST tidak dikenali.'], 400);
}

// ==================== HANDLE DELETE ACTIONS ====================
if (isset($_GET['delete_peserta'])) {
    if (!$ppg->verifyCSRFToken($_GET['token'] ?? '')) spaJson(['success' => false, 'message' => 'Token tidak valid.'], 403);
    $ok = $ppg->deletePeserta((int)$_GET['delete_peserta']);
    spaJson(['success' => (bool)$ok, 'message' => $ok ? 'Data peserta PPG berhasil dihapus.' : 'Gagal menghapus peserta.', 'reload_query' => 'page=peserta']);
}
if (isset($_GET['delete_pengajar'])) {
    if (!$ppg->verifyCSRFToken($_GET['token'] ?? '')) spaJson(['success' => false, 'message' => 'Token tidak valid.'], 403);
    $ok = $ppg->deletePengajar((int)$_GET['delete_pengajar']);
    spaJson(['success' => (bool)$ok, 'message' => $ok ? 'Data pengajar PPG berhasil dihapus.' : 'Gagal menghapus pengajar.', 'reload_query' => 'page=setting_ppg&step=3']);
}
if (isset($_GET['delete_jadwal'])) {
    if (!$ppg->verifyCSRFToken($_GET['token'] ?? '')) spaJson(['success' => false, 'message' => 'Token tidak valid.'], 403);
    $ok = $ppg->deleteJadwal((int)$_GET['delete_jadwal']);
    spaJson(['success' => (bool)$ok, 'message' => $ok ? 'Kelas PPG berhasil dihapus.' : 'Gagal menghapus kelas.', 'reload_query' => 'page=setting_ppg&step=2']);
}
if (isset($_GET['delete_materi'])) {
    if (!$ppg->verifyCSRFToken($_GET['token'] ?? '')) spaJson(['success' => false, 'message' => 'Token tidak valid.'], 403);
    $ok = $ppg->deleteKurikulumMateri((int)$_GET['delete_materi']);
    $rq = !empty($_GET['from_setting']) ? 'page=setting_ppg&step=1' : 'page=kurikulum&tab=materi';
    spaJson(['success' => (bool)$ok, 'message' => $ok ? 'Materi kurikulum berhasil dihapus.' : 'Gagal menghapus materi.', 'reload_query' => $rq]);
}
if (isset($_GET['delete_user'])) {
    if (!$ppg->verifyCSRFToken($_GET['token'] ?? '')) spaJson(['success' => false, 'message' => 'Token tidak valid.'], 403);
    $res = $ppg->deleteUser((int)$_GET['delete_user']);
    $res['reload_query'] = 'page=users&tab=akun';
    spaJson($res);
}
if (isset($_GET['delete_role'])) {
    if (!$ppg->verifyCSRFToken($_GET['token'] ?? '')) spaJson(['success' => false, 'message' => 'Token tidak valid.'], 403);
    $res = $ppg->deleteRole((int)$_GET['delete_role']);
    $res['reload_query'] = 'page=users&tab=roles';
    spaJson($res);
}
if (isset($_GET['delete_bk'])) {
    if (!$ppg->verifyCSRFToken($_GET['token'] ?? '')) spaJson(['success' => false, 'message' => 'Token tidak valid.'], 403);
    $ok = $ppg->deleteBkCatatan((int)$_GET['delete_bk']);
    spaJson(['success' => (bool)$ok, 'message' => $ok ? 'Catatan BK berhasil dihapus.' : 'Gagal menghapus catatan BK.', 'reload_query' => 'page=masalah']);
}
if (isset($_GET['delete_eskul'])) {
    if (!$ppg->verifyCSRFToken($_GET['token'] ?? '')) spaJson(['success' => false, 'message' => 'Token tidak valid.'], 403);
    $ok = $ppg->deleteEskulLaporan((int)$_GET['delete_eskul']);
    spaJson(['success' => (bool)$ok, 'message' => $ok ? 'Laporan ekstrakurikuler berhasil dihapus.' : 'Gagal menghapus laporan.', 'reload_query' => 'page=eskul']);
}
if (isset($_GET['delete_musyawaroh'])) {
    if (!$ppg->verifyCSRFToken($_GET['token'] ?? '')) spaJson(['success' => false, 'message' => 'Token tidak valid.'], 403);
    $ok = $ppg->deleteMusyawarohUsulan((int)$_GET['delete_musyawaroh']);
    $rq = $portal === 'pengajar' ? 'page=usulan' : 'page=musyawaroh';
    spaJson(['success' => (bool)$ok, 'message' => $ok ? 'Usulan musyawaroh berhasil dihapus.' : 'Gagal menghapus usulan.', 'reload_query' => $rq]);
}

// ==================== RENDER MODULE FRAGMENT (GET) ====================
$page = $_GET['page'] ?? '';
$moduleFile = null;

if ($portal === 'admin') {
    $allowed = ['dashboard', 'setting_ppg', 'peserta', 'naik_kelas', 'jadwal', 'mapping', 'kurikulum', 'absensi', 'laporan', 'musyawaroh', 'users', 'update'];
    if (!in_array($page, $allowed, true)) $page = 'dashboard';
    $permOk = false;
    switch ($page) {
        case 'dashboard': $permOk = $ppg->hasPermission('dashboard'); break;
        case 'setting_ppg':
            $permOk = $ppg->hasPermission('jadwal') || $ppg->hasPermission('pengajar') || $ppg->hasPermission('mapping');
            break;
        case 'peserta':   $permOk = $ppg->hasPermission('peserta'); break;
        case 'naik_kelas': $permOk = $ppg->hasPermission('mapping') || $ppg->isAdminPpg(); break;
        case 'jadwal':    $permOk = $ppg->hasPermission('jadwal'); break;
        case 'mapping':   $permOk = $ppg->hasPermission('mapping'); break;
        case 'kurikulum': $permOk = $ppg->hasPermission('kurikulum_materi') || $ppg->hasPermission('kurikulum_capaian') || $ppg->hasPermission('kurikulum_rekap'); break;
        case 'absensi':   $permOk = $ppg->hasPermission('absensi_input') || $ppg->hasPermission('absensi_rekap'); break;
        case 'laporan':   $permOk = $ppg->isAdminPpg() || $ppg->hasPermission('dashboard') || $ppg->hasPermission('absensi_rekap') || $ppg->hasPermission('kurikulum_rekap'); break;
        case 'musyawaroh': $permOk = $ppg->isAdminPpg() || $ppg->hasPermission('dashboard'); break;
        case 'users':     $permOk = $ppg->hasPermission('users'); break;
        case 'update':    $permOk = $ppg->isAdminPpg(); break;
    }
    if (!$permOk) {
        spaJson(['success' => false, 'message' => 'Role Anda tidak memiliki akses ke menu ini.'], 403);
    }
    $moduleFile = __DIR__ . '/../modules/admin/' . $page . '.php';
} elseif ($portal === 'pengajar') {
    $allowed = ['absensi', 'capaian', 'peserta', 'naik_kelas', 'eskul', 'usulan', 'lapor_bk'];
    if (!in_array($page, $allowed, true)) $page = 'absensi';
    $permOk = ($page === 'absensi' && $ppg->hasPermission('absensi_input'))
        || ($page === 'capaian' && $ppg->hasPermission('kurikulum_capaian'))
        || ($page === 'peserta' && ($ppg->hasPermission('peserta') || $ppg->hasPermission('absensi_input') || $ppg->hasPermission('kurikulum_capaian')))
        || ($page === 'naik_kelas' && ($ppg->hasPermission('absensi_input') || $ppg->hasPermission('kurikulum_capaian') || $ppg->hasPermission('mapping')))
        || ($page === 'eskul' && ($ppg->hasPermission('absensi_input') || $ppg->hasPermission('kurikulum_capaian') || $ppg->hasPermission('bk_lapor')))
        || ($page === 'usulan' && ($ppg->hasPermission('absensi_input') || $ppg->hasPermission('kurikulum_capaian') || $ppg->hasPermission('bk_lapor')))
        || ($page === 'lapor_bk' && ($ppg->hasPermission('bk_lapor') || $ppg->hasPermission('bk_dashboard')));
    if (!$permOk) {
        spaJson(['success' => false, 'message' => 'Role Anda tidak memiliki akses ke menu ini.'], 403);
    }
    $moduleFile = __DIR__ . '/../modules/pengajar/' . $page . '.php';
} elseif ($portal === 'bk') {
    if (!$ppg->hasPermission('bk_dashboard')) {
        spaJson(['success' => false, 'message' => 'Role Anda tidak memiliki akses ke Portal BK.'], 403);
    }
    $allowed = ['beranda', 'masalah', 'kehadiran'];
    if (!in_array($page, $allowed, true)) $page = 'beranda';
    $moduleFile = __DIR__ . '/../modules/bk/' . $page . '.php';
}

if (!$moduleFile || !file_exists($moduleFile)) {
    spaJson(['success' => false, 'message' => 'Modul tidak ditemukan.'], 404);
}

header('Content-Type: text/html; charset=utf-8');
include $moduleFile;
