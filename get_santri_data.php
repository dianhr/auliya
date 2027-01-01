<?php
require_once __DIR__ . '/controllers/AdminController.php';
require_once __DIR__ . '/models/PendaftaranSantri.php';

$controller = new AdminController();
if (!$controller->isLoggedIn()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$conn = $controller->getConnection();

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $santriId = (int)$_GET['id'];
    
    $stmt = $conn->prepare("SELECT created_at FROM pendaftaran_santri WHERE id = ?");
    $stmt->bind_param("i", $santriId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $santri = $result->fetch_assoc();
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'created_at' => $santri['created_at']
        ]);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Santri tidak ditemukan']);
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ID santri tidak valid']);
}
?>