<?php
header('Content-Type: application/json');

require_once "../backend/db.php";

// Obtener el parámetro de filtro (si existe)
$filtroCliente = isset($_GET['cliente']) ? $_GET['cliente'] : '';

// Consulta base - ahora obtenemos más información
$sql = "SELECT DISTINCT 
            LEFT(externorderkey, 4) as tienda_prefix,
            SUBSTRING(externorderkey, 3, 2) as tienda_num,
            externorderkey,
            storerkey 
        FROM " . SCHEMA . ".Pallet 
        WHERE externorderkey IS NOT NULL";

// Aplicar filtro por storerkey si se proporciona
if (!empty($filtroCliente)) {
    $sql .= " AND storerkey LIKE ?";
}

$stmt = $conn->prepare($sql);

if (!empty($filtroCliente)) {
    $stmt->execute(['%' . $filtroCliente . '%']);
} else {
    $stmt->execute();
}

$tiendas = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $tienda_num = $row['tienda_num'];
    $tienda_prefix = $row['tienda_prefix'];
    
    if ($tienda_num !== '' && !isset($tiendas[$tienda_num])) {
        $tiendas[$tienda_num] = [
            'numero' => $tienda_num,
            'prefix' => $tienda_prefix,
            'storerkey' => $row['storerkey']
        ];
    }
}

// Convertir a array indexado
$tiendas = array_values($tiendas);

// Si hay filtro y no se encontraron resultados, devolver array vacío
if (!empty($filtroCliente) && empty($tiendas)) {
    echo json_encode([]);
} else {
    echo json_encode($tiendas);
}
?>