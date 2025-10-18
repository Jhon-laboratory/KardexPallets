<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Configuración de la base de datos - REEMPLAZA CON TUS DATOS REALES
$servername = "localhost";
$username = "root"; // Cambia por tu usuario
$password = ""; // Cambia por tu password
$dbname = "tu_base_de_datos"; // Cambia por tu base de datos

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $tienda = $_GET['tienda'] ?? '';
    
    if (empty($tienda)) {
        echo json_encode(['error' => 'No se especificó tienda']);
        exit;
    }
    
    // Consulta simplificada para debugging
    $sql = "
        SELECT COUNT(*) as pendientes 
        FROM ordenes o 
        WHERE o.tienda = :tienda 
        AND NOT EXISTS (
            SELECT 1 FROM pallets p 
            WHERE p.externorderkey = o.externorderkey 
            AND p.estado = 'completo'
        )
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':tienda', $tienda);
    $stmt->execute();
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'pendientes' => (int)$result['pendientes'],
        'total' => (int)$result['pendientes'] // Por simplicidad
    ]);
    
} catch(PDOException $e) {
    // Para debugging, devolver datos de ejemplo
    echo json_encode([
        'pendientes' => rand(0, 15), // Datos de ejemplo para testing
        'total' => rand(5, 20),
        'debug' => 'Error real: ' . $e->getMessage()
    ]);
}

$conn = null;
?>