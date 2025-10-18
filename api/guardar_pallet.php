<?php
header('Content-Type: application/json');

require_once "../backend/db.php";

// Obtener datos del POST
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['error' => 'Datos no válidos']);
    exit;
}

$orderkey = $data['orderkey'] ?? '';
$storerkey = $data['storerkey'] ?? '';
$nroTienda = $data['nroTienda'] ?? '';
$externorderkey = $data['externorderkey'] ?? '';
$totalPallet = $data['totalPallet'] ?? 0;
$palletGOD = $data['palletGOD'] ?? 0;
$palletBAD = $data['palletBAD'] ?? 0;
$fechaPedido = $data['fechaPedido'] ?? '';

// Validar datos requeridos
if (empty($orderkey) || empty($externorderkey)) {
    echo json_encode(['error' => 'Datos incompletos']);
    exit;
}

try {
    // Verificar si ya existe un registro para esta orden
    $sqlCheck = "SELECT * FROM " . SCHEMA . ".PalletRecibidos WHERE externorderkey = ?";
    $stmtCheck = $conn->prepare($sqlCheck);
    $stmtCheck->execute([$externorderkey]);
    $existe = $stmtCheck->fetch(PDO::FETCH_ASSOC);

    if ($existe) {
        // Actualizar registro existente
        $sql = "UPDATE " . SCHEMA . ".PalletRecibidos 
                SET palletGOD = ?, palletBAD = ? 
                WHERE externorderkey = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$palletGOD, $palletBAD, $externorderkey]);
        $mensaje = "Registro actualizado correctamente";
    } else {
        // Insertar nuevo registro
        $sql = "INSERT INTO " . SCHEMA . ".PalletRecibidos 
                (orderkey, storerkey, NroTienda, externorderkey, totalPallet, palletGOD, palletBAD, FechaPedido) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$orderkey, $storerkey, $nroTienda, $externorderkey, $totalPallet, $palletGOD, $palletBAD, $fechaPedido]);
        $mensaje = "Registro guardado correctamente";
    }

    echo json_encode(['success' => true, 'message' => $mensaje]);
    
} catch (PDOException $e) {
    echo json_encode(['error' => 'Error en la base de datos: ' . $e->getMessage()]);
}
?>