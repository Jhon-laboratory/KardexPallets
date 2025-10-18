<?php
header('Content-Type: application/json');

require_once "../backend/db.php";

// Obtener parámetro
$externorderkey = isset($_GET['externorderkey']) ? $_GET['externorderkey'] : '';

if (empty($externorderkey)) {
    echo json_encode(['error' => 'Orden externa requerida']);
    exit;
}

try {
    $sql = "SELECT * FROM " . SCHEMA . ".PalletRecibidos WHERE externorderkey = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$externorderkey]);
    $registro = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($registro) {
        echo json_encode($registro);
    } else {
        echo json_encode(['exists' => false]);
    }
    
} catch (PDOException $e) {
    echo json_encode(['error' => 'Error en la base de datos: ' . $e->getMessage()]);
}
?>