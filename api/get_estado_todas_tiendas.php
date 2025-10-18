<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once "../backend/db.php";

// Obtener parámetros
$cliente = isset($_GET['cliente']) ? $_GET['cliente'] : '';

if (empty($cliente)) {
    echo json_encode(['error' => 'Cliente requerido']);
    exit;
}

try {
    // Primero obtener todas las tiendas para este cliente
    $sql_tiendas = "SELECT DISTINCT numero, prefix, storerkey 
                    FROM " . SCHEMA . ".Tiendas 
                    WHERE cliente = ?";
    $stmt_tiendas = $conn->prepare($sql_tiendas);
    $stmt_tiendas->execute([$cliente]);
    $tiendas = $stmt_tiendas->fetchAll(PDO::FETCH_ASSOC);
    
    $resultados = [];
    
    foreach ($tiendas as $tienda) {
        $tienda_num = $tienda['numero'];
        
        // Construir el patrón de búsqueda para externorderkey (igual que en get_detalle_tienda.php)
        $tienda_prefix = "30" . $tienda_num;
        
        // Consulta para obtener las órdenes externas únicas de esta tienda
        $sql_ordenes = "SELECT DISTINCT externorderkey 
                        FROM " . SCHEMA . ".Pallet 
                        WHERE externorderkey LIKE ? 
                        AND storerkey LIKE ?";
        
        $stmt_ordenes = $conn->prepare($sql_ordenes);
        $stmt_ordenes->execute([$tienda_prefix . '%', '%' . $cliente . '%']);
        $ordenes = $stmt_ordenes->fetchAll(PDO::FETCH_COLUMN);
        
        $total_ordenes = count($ordenes);
        $ordenes_completas = 0;
        $ordenes_parciales = 0;
        $ordenes_sin_registro = 0;
        
        // Verificar el estado de cada orden externa
        foreach ($ordenes as $externorderkey) {
            // Consultar tabla PalletRecibidos para verificar estado
            $sql_estado = "SELECT palletGOD, palletBAD, totalPallet 
                          FROM " . SCHEMA . ".PalletRecibidos 
                          WHERE externorderkey = ?";
            $stmt_estado = $conn->prepare($sql_estado);
            $stmt_estado->execute([$externorderkey]);
            $registro = $stmt_estado->fetch(PDO::FETCH_ASSOC);
            
            if ($registro) {
                $palletGOD = $registro['palletGOD'] ?? 0;
                $palletBAD = $registro['palletBAD'] ?? 0;
                $totalPallet = $registro['totalPallet'] ?? 0;
                $totalRegistrado = $palletGOD + $palletBAD;
                
                if ($totalRegistrado == 0) {
                    $ordenes_sin_registro++;
                } elseif ($totalRegistrado == $totalPallet) {
                    $ordenes_completas++;
                } else {
                    $ordenes_parciales++;
                }
            } else {
                $ordenes_sin_registro++;
            }
        }
        
        // Determinar el estado general de la tienda
        if ($total_ordenes == 0) {
            $estado = 'sin_ordenes';
        } elseif ($ordenes_sin_registro == $total_ordenes) {
            $estado = 'sin_registro';
        } elseif ($ordenes_completas == $total_ordenes) {
            $estado = 'completo';
        } elseif ($ordenes_completas > 0 || $ordenes_parciales > 0) {
            $estado = 'parcial';
        } else {
            $estado = 'sin_registro';
        }
        
        $resultados[] = [
            'numero' => $tienda_num,
            'prefix' => $tienda['prefix'],
            'storerkey' => $tienda['storerkey'],
            'estado' => $estado,
            'total_ordenes' => $total_ordenes,
            'ordenes_completas' => $ordenes_completas,
            'ordenes_parciales' => $ordenes_parciales,
            'ordenes_sin_registro' => $ordenes_sin_registro
        ];
    }
    
    echo json_encode([
        'success' => true,
        'tiendas' => $resultados,
        'total_tiendas' => count($resultados)
    ]);
    
} catch(PDOException $e) {
    echo json_encode([
        'error' => 'Error en la base de datos: ' . $e->getMessage(),
        'success' => false
    ]);
}
?>