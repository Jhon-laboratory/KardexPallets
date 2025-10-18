<?php
header('Content-Type: application/json');

require_once "../backend/db.php";

// Obtener parámetros
$tienda_num = isset($_GET['tienda']) ? $_GET['tienda'] : '';
$cliente = isset($_GET['cliente']) ? $_GET['cliente'] : '';

if (empty($tienda_num)) {
    echo json_encode(['error' => 'Número de tienda requerido']);
    exit;
}

// Construir el patrón de búsqueda para externorderkey (ej: "30" + "06" = "3006")
$tienda_prefix = "30" . $tienda_num;

// Consulta para obtener las órdenes externas únicas de esta tienda con información agrupada
$sql = "SELECT 
            externorderkey,
            MIN(orderkey) as orderkey,  -- Tomamos el primer orderkey (o podrías usar MAX)
            storerkey,
            MIN(adddate) as adddate,    -- Tomamos la fecha más antigua
            MIN(descr) as descr         -- Tomamos la primera descripción
        FROM " . SCHEMA . ".Pallet 
        WHERE externorderkey LIKE ?";

// Aplicar filtro adicional por cliente si se proporciona
if (!empty($cliente)) {
    $sql .= " AND storerkey LIKE ?";
    $params = [$tienda_prefix . '%', '%' . $cliente . '%'];
} else {
    $params = [$tienda_prefix . '%'];
}

$sql .= " GROUP BY externorderkey, storerkey";  // Agrupar por externorderkey

$stmt = $conn->prepare($sql);
$stmt->execute($params);

$ordenes = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $externorderkey = $row['externorderkey'];
    
    // Contar pallets únicos (dropid) para esta orden externa
    $sql_pallets = "SELECT COUNT(DISTINCT dropid) as num_pallets 
                    FROM " . SCHEMA . ".Pallet 
                    WHERE externorderkey = ?";
    $stmt_pallets = $conn->prepare($sql_pallets);
    $stmt_pallets->execute([$externorderkey]);
    $pallets_data = $stmt_pallets->fetch(PDO::FETCH_ASSOC);
    
    // Formatear fecha correctamente
    $fecha_pedido = $row['adddate'];
    if ($fecha_pedido) {
        // Convertir a formato legible
        $fecha_obj = DateTime::createFromFormat('Y-m-d H:i:s.u', $fecha_pedido);
        if ($fecha_obj) {
            $fecha_formateada = $fecha_obj->format('d/m/Y H:i');
        } else {
            $fecha_formateada = $fecha_pedido; // Fallback
        }
    } else {
        $fecha_formateada = 'N/A';
    }
    
    $ordenes[] = [
        'tienda' => $tienda_num,
        'externorder' => $externorderkey,
        'orderkey' => $row['orderkey'],
        'descripcion' => $row['descr'] ?? 'n/a',
        'cliente' => $row['storerkey'],
        'fecha_pedido' => $fecha_formateada,
        'fecha_original' => $fecha_pedido, // Mantener original por si acaso
        'nro_pallets' => $pallets_data['num_pallets'] ?? 0
    ];
}

echo json_encode($ordenes);
?>