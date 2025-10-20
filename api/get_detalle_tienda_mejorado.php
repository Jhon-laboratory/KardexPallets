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

// CONSULTA MEJORADA CON FECHA DE EXPEDICIÓN (editdate)
$sql = "SELECT 
            externorderkey,
            MIN(orderkey) as orderkey,
            storerkey,
            MIN(adddate) as adddate,
            MIN(editdate) as editdate,  -- NUEVO: Fecha de expedición
            MIN(descr) as descr
        FROM " . SCHEMA . ".Pallet 
        WHERE externorderkey LIKE ?";

// Aplicar filtro adicional por cliente si se proporciona
if (!empty($cliente)) {
    $sql .= " AND storerkey LIKE ?";
    $params = [$tienda_prefix . '%', '%' . $cliente . '%'];
} else {
    $params = [$tienda_prefix . '%'];
}

$sql .= " GROUP BY externorderkey, storerkey";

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
    
    // Formatear fecha de pedido
    $fecha_pedido = $row['adddate'];
    if ($fecha_pedido) {
        $fecha_obj = DateTime::createFromFormat('Y-m-d H:i:s.u', $fecha_pedido);
        if ($fecha_obj) {
            $fecha_formateada = $fecha_obj->format('d/m/Y H:i');
        } else {
            $fecha_formateada = $fecha_pedido;
        }
    } else {
        $fecha_formateada = 'N/A';
    }
    
    // Formatear fecha de expedición (editdate)
    $fecha_expedicion = $row['editdate'];
    if ($fecha_expedicion) {
        $fecha_exp_obj = DateTime::createFromFormat('Y-m-d H:i:s.u', $fecha_expedicion);
        if ($fecha_exp_obj) {
            $fecha_exp_formateada = $fecha_exp_obj->format('d/m/Y H:i');
        } else {
            $fecha_exp_formateada = $fecha_expedicion;
        }
    } else {
        $fecha_exp_formateada = 'N/A';
    }
    
    $ordenes[] = [
        'tienda' => $tienda_num,
        'externorder' => $externorderkey,
        'orderkey' => $row['orderkey'],
        'descripcion' => $row['descr'] ?? 'n/a',
        'cliente' => $row['storerkey'],
        'fecha_pedido' => $fecha_formateada,
        'fecha_original' => $fecha_pedido,
        'fecha_expedicion' => $fecha_expedicion, // Fecha de expedición original
        'fecha_expedicion_formateada' => $fecha_exp_formateada, // Fecha formateada
        'nro_pallets' => $pallets_data['num_pallets'] ?? 0
    ];
}

echo json_encode($ordenes);
?>