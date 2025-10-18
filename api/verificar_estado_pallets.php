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
    $sql = "SELECT palletGOD, palletBAD, totalPallet 
            FROM " . SCHEMA . ".PalletRecibidos 
            WHERE externorderkey = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$externorderkey]);
    $registro = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($registro) {
        $palletGOD = $registro['palletGOD'] ?? 0;
        $palletBAD = $registro['palletBAD'] ?? 0;
        $totalPallet = $registro['totalPallet'] ?? 0;
        $totalRegistrado = $palletGOD + $palletBAD;
        
        // Determinar estado
        if ($totalRegistrado == 0) {
            $estado = 'sin_registro';
        } elseif ($totalRegistrado == $totalPallet) {
            $estado = 'completo';
        } else {
            $estado = 'parcial';
        }
        
        echo json_encode([
            'exists' => true,
            'estado' => $estado,
            'palletGOD' => $palletGOD,
            'palletBAD' => $palletBAD,
            'totalRegistrado' => $totalRegistrado,
            'totalPallet' => $totalPallet
        ]);
    } else {
        echo json_encode(['exists' => false, 'estado' => 'sin_registro']);
    }
    
} catch (PDOException $e) {
    echo json_encode(['error' => 'Error en la base de datos: ' . $e->getMessage()]);
}
?>