<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario']) || !isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

// Verificar que el usuario sea un cliente (no RANSA)
if ($_SESSION['cliente'] == 'RANSA') {
    header("Location: ransa_main.php");
    exit;
}

// Obtener la tienda del usuario desde la sesión
$tiendaUsuario = $_SESSION['tienda'] ?? '';

// Si el usuario no tiene tienda asignada, redirigir
if (empty($tiendaUsuario)) {
    die("Error: Usuario no tiene tienda asignada. Contacte al administrador.");
}

// Extraer el número de tienda (ej: "Tienda 13" -> "13")
preg_match('/\d+/', $tiendaUsuario, $matches);
$tiendaSeleccionada = $matches[0] ?? '';

if (empty($tiendaSeleccionada)) {
    die("Error: No se pudo determinar el número de tienda.");
}

// Cargar credenciales de BigQuery
$credenciales_path = 'credenciales.json';
if (!file_exists($credenciales_path)) {
    die("Error: Archivo de credenciales no encontrado");
}

// SOLUCIÓN: Mover el require_once al ámbito global
if (file_exists('vendor/autoload.php')) {
    require_once 'vendor/autoload.php';
}

// Conexión a la base de datos SQL Server para obtener pallets registrados
$host = 'Jorgeserver.database.windows.net';
$dbname = 'DPL';
$username = 'Jmmc';
$password = 'ChaosSoldier01';
$puerto = 1433;
$schema = 'externos';

try {
    $conn = new PDO("sqlsrv:Server=$host,$puerto;Database=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Función para obtener datos de la tienda seleccionada
function obtenerDatosTienda($tienda) {
    global $credenciales_path;
    
    try {
        // SOLUCIÓN: Verificar si la clase existe antes de usarla
        if (!class_exists('Google\Cloud\BigQuery\BigQueryClient')) {
            return [];
        }
        
        $bigQuery = new Google\Cloud\BigQuery\BigQueryClient([
            'keyFilePath' => $credenciales_path
        ]);

        // Construir el patrón de búsqueda para la tienda (ej: "3013%" para tienda "13")
        $patronTienda = '30' . $tienda . '%';
        
        $query = "
            SELECT 
                editdate,
                externorderkey,
                orderkey,
                dropid,
                status
            FROM `pe-gromero-ransa-datalake.INFOR.VW_DESPACHO_DETALLE_BOLIVIA`
            WHERE storerkey = '3B'
            AND editdate > '2025-10-20' 
            AND status = '95'
            AND dropid IS NOT NULL
            AND TRIM(dropid) != ''
            AND externorderkey LIKE @tienda
            ORDER BY editdate DESC, orderkey
        ";

        $jobConfig = $bigQuery->query($query);
        $jobConfig->parameters([
            'tienda' => $patronTienda
        ]);

        $queryResults = $bigQuery->runQuery($jobConfig);

        $datos = [];
        foreach ($queryResults as $row) {
            $datos[] = [
                'editdate' => $row['editdate'],
                'externorderkey' => $row['externorderkey'],
                'orderkey' => $row['orderkey'],
                'dropid' => $row['dropid']
            ];
        }

        return $datos;

    } catch (Exception $e) {
        error_log("Error en consulta BigQuery: " . $e->getMessage());
        return [];
    }
}

// Función para procesar los datos y agrupar por orderkey
function procesarDatosOrdenes($datos) {
    $ordenes = [];
    
    foreach ($datos as $dato) {
        $orderkey = $dato['orderkey'];
        $dropid = $dato['dropid'];
        
        if (!isset($ordenes[$orderkey])) {
            $ordenes[$orderkey] = [
                'editdate' => $dato['editdate'],
                'externorderkey' => $dato['externorderkey'],
                'orderkey' => $orderkey,
                'pallets' => [],
                'nro_pallets' => 0
            ];
        }
        
        // Agregar dropid único a la lista de pallets
        if (!in_array($dropid, $ordenes[$orderkey]['pallets'])) {
            $ordenes[$orderkey]['pallets'][] = $dropid;
            $ordenes[$orderkey]['nro_pallets'] = count($ordenes[$orderkey]['pallets']);
        }
    }
    
    return array_values($ordenes);
}

// Función para obtener pallets declarados por orden (NUEVA FUNCIÓN)
function obtenerPalletsDeclarados($orderkeys, $conn) {
    $palletsDeclarados = [];
    
    if (empty($orderkeys)) {
        return $palletsDeclarados;
    }
    
    try {
        // Crear placeholders para la consulta IN
        $placeholders = str_repeat('?,', count($orderkeys) - 1) . '?';
        
        $sql = "SELECT orderkey, PalletsDeclarados FROM externos.PalletsDeclaradosCliente WHERE orderkey IN ($placeholders)";
        $stmt = $conn->prepare($sql);
        $stmt->execute($orderkeys);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $palletsDeclarados[$row['orderkey']] = $row['PalletsDeclarados'];
        }
        
    } catch (PDOException $e) {
        error_log("Error obteniendo pallets declarados: " . $e->getMessage());
    }
    
    return $palletsDeclarados;
}

// Obtener y procesar datos
$datosTienda = obtenerDatosTienda($tiendaSeleccionada);
$ordenesProcesadas = procesarDatosOrdenes($datosTienda);

// Obtener pallets declarados para cada orden (CONSULTA A LA NUEVA TABLA)
$orderkeys = array_column($ordenesProcesadas, 'orderkey');
$palletsDeclarados = obtenerPalletsDeclarados($orderkeys, $conn);

// Calcular pallets faltantes para cada orden (BASADO EN DECLARACIONES)
foreach ($ordenesProcesadas as &$orden) {
    $orderkey = $orden['orderkey'];
    $totalPallets = $orden['nro_pallets'];
    $declarados = $palletsDeclarados[$orderkey] ?? 0;
    $faltantes = max(0, $totalPallets - $declarados);
    
    $orden['pallets_declarados'] = $declarados;
    $orden['pallets_faltantes'] = $faltantes;
    $orden['completado'] = ($faltantes === 0);
}
unset($orden); // Romper la referencia
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mis Órdenes - <?php echo $tiendaUsuario; ?></title>

    <!-- CSS del template -->
    <link href="vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet">
    <link href="vendors/nprogress/nprogress.css" rel="stylesheet">
    <link href="vendors/iCheck/skins/flat/green.css" rel="stylesheet">
    <link href="vendors/select2/dist/css/select2.min.css" rel="stylesheet">
    <link href="vendors/bootstrap-progressbar/css/bootstrap-progressbar-3.3.4.min.css" rel="stylesheet">
    <link href="vendors/datatables.net-bs/css/dataTables.bootstrap.min.css" rel="stylesheet">
    <link href="build/css/custom.min.css" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(rgba(255, 255, 255, 0.9), rgba(255, 255, 255, 0.9)), 
                        url('img/imglogin.jpg') center/cover no-repeat fixed;
            min-height: 100vh;
        }

        .detalle-container {
            padding: 20px;
        }

        .welcome-section {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        .welcome-title {
            color: #2A3F54;
            font-weight: 700;
            margin-bottom: 10px;
            font-size: 1.8rem;
        }

        .user-info {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            display: inline-block;
            font-weight: 600;
        }

        .tienda-info {
            background: #2A3F54;
            color: white;
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            margin-left: 10px;
        }

        .table-responsive {
            margin-top: 20px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .table thead {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }

        .table th {
            color: white;
            border: none;
            padding: 12px 10px;
            font-weight: 600;
            font-size: 11px;
        }

        .table td {
            padding: 10px;
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background-color: #f8fff9;
        }

        .btn-registrar {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 15px;
            font-weight: 600;
            font-size: 11px;
            transition: all 0.3s ease;
        }

        .btn-registrar:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(40, 167, 69, 0.3);
        }

        .btn-ver {
            background: linear-gradient(135deg, #6c757d, #5a6268);
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 15px;
            font-weight: 600;
            font-size: 11px;
            transition: all 0.3s ease;
        }

        .btn-ver:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(108, 117, 125, 0.3);
        }

        .badge-pallets {
            background: #2A3F54;
            color: white;
            padding: 4px 8px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-faltantes {
            padding: 4px 8px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 5px;
        }

        .badge-faltantes-success {
            background: #28a745;
            color: white;
        }

        .badge-faltantes-warning {
            background: #ffc107;
            color: #212529;
        }

        .badge-faltantes-danger {
            background: #dc3545;
            color: white;
        }

        .back-button {
            background: #6c757d;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            margin-bottom: 15px;
        }

        .back-button:hover {
            background: #5a6268;
            color: white;
            text-decoration: none;
        }

        .progress-container {
            margin-top: 5px;
        }

        .progress {
            height: 6px;
            margin-bottom: 5px;
        }

        .progress-text {
            font-size: 10px;
            color: #6c757d;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .left_col {
                position: fixed;
                z-index: 1000;
                height: 100vh;
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .left_col.menu-open {
                transform: translateX(0);
            }
            
            .detalle-container {
                padding: 15px;
            }
            
            .welcome-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>

<body class="nav-md">
    <div class="container body">
        <div class="main_container">
            <!-- SIDEBAR RESPONSIVO -->
            <div class="col-md-3 left_col">
                <div class="left_col scroll-view">
                    <div class="navbar nav_title" style="border: 0;">
                        <a href="cliente_main.php" class="site_title">
                            <img src="img/logo.png" alt="RANSA Logo" style="height: 40px;">
                        </a>
                    </div>
                    <div class="clearfix"></div>

                    <!-- Información del usuario -->
                    <div class="profile clearfix">
                        <div class="profile_info">
                            <span>Bienvenido,</span>
                            <h2 id="userName"><?php echo $_SESSION['usuario'] ?? 'Usuario'; ?></h2>
                        </div>
                    </div>

                    <br />

                    <!-- MENU SIMPLIFICADO -->
                    <div id="sidebar-menu" class="main_menu_side hidden-print main_menu">
                        <div class="menu_section">
                            <h3>Navegación</h3>
                            <ul class="nav side-menu">
                                <li><a href="cliente_main.php"><i class="fa fa-home"></i> Inicio</a></li>
                                <li><a href="reportes_ransa.php"><i class="fa fa-chart-bar"></i> Reportes</a></li>
                                <li><a href="dashboard_ransa.php"><i class="fa fa-tachometer"></i> Dashboard</a></li>
                                <li><a href="logout.php"><i class="fa fa-sign-out"></i> Cerrar Sesión</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- NAVBAR SUPERIOR -->
            <div class="top_nav">
                <div class="nav_menu">
                    <div class="nav toggle">
                        <a id="menu_toggle"><i class="fa fa-bars"></i></a>
                    </div>
                    <div class="nav navbar-nav navbar-right">
                        <span style="color: white; padding: 15px; font-weight: 600;">
                            <i class="fa fa-store"></i> 
                            <span id="userTienda"><?php echo $tiendaUsuario; ?></span>
                        </span>
                        <span style="color: white; padding: 15px; font-weight: 600;">
                            <i class="fa fa-user-circle"></i> 
                            <span id="userEmail"><?php echo $_SESSION['correo'] ?? 'usuario@correo.com'; ?></span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- CONTENIDO PRINCIPAL -->
            <div class="right_col" role="main">
                <div class="detalle-container">
                    <!-- Sección de Bienvenida -->
                    <div class="welcome-section">
                        <h1 class="welcome-title">Mis Órdenes - <?php echo $tiendaUsuario; ?></h1>
                        <div class="user-info">
                            <i class="fa fa-user"></i> 
                            <span id="currentClient"><?php echo $_SESSION['usuario'] ?? 'Usuario'; ?></span>
                            <span class="tienda-info">
                                <?php echo count($ordenesProcesadas); ?> Órdenes Encontradas
                            </span>
                        </div>
                    </div>

                    <!-- Tabla de Órdenes -->
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Tienda</th>
                                    <th>Orden Externa</th>
                                    <th>Order Key</th>
                                    <th>Pallets (Total/Declarados/Faltantes)</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($ordenesProcesadas)): ?>
                                    <?php foreach ($ordenesProcesadas as $orden): ?>
                                        <?php 
                                            $totalPallets = $orden['nro_pallets'];
                                            $declarados = $orden['pallets_declarados'];
                                            $faltantes = $orden['pallets_faltantes'];
                                            $porcentaje = $totalPallets > 0 ? round(($declarados / $totalPallets) * 100) : 0;
                                            
                                            // Determinar color del badge según los pallets faltantes
                                            if ($faltantes === 0) {
                                                $badge_class = 'badge-faltantes-success';
                                                $badge_icon = 'fa-check';
                                                $btn_class = 'btn-ver';
                                                $btn_text = 'Ver';
                                            } elseif ($faltantes <= $totalPallets * 0.3) {
                                                $badge_class = 'badge-faltantes-warning';
                                                $badge_icon = 'fa-exclamation-triangle';
                                                $btn_class = 'btn-registrar';
                                                $btn_text = 'Declarar';
                                            } else {
                                                $badge_class = 'badge-faltantes-danger';
                                                $badge_icon = 'fa-times';
                                                $btn_class = 'btn-registrar';
                                                $btn_text = 'Declarar';
                                            }
                                        ?>
                                        <tr>
                                            <td>
                                                <?php 
                                                    $fecha = new DateTime($orden['editdate']);
                                                    echo $fecha->format('d/m/Y H:i');
                                                ?>
                                            </td>
                                            <td>
                                                <strong><?php echo $tiendaUsuario; ?></strong>
                                            </td>
                                            <td>
                                                <code><?php echo htmlspecialchars($orden['externorderkey']); ?></code>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($orden['orderkey']); ?></strong>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <span class="badge-pallets">
                                                        <?php echo $totalPallets; ?> Total
                                                    </span>
                                                    <span class="badge-faltantes <?php echo $badge_class; ?>">
                                                        <i class="fa <?php echo $badge_icon; ?>"></i>
                                                        <?php echo $faltantes; ?> Faltan
                                                    </span>
                                                </div>
                                                <div class="progress-container">
                                                    <div class="progress">
                                                        <div class="progress-bar 
                                                            <?php echo $faltantes === 0 ? 'bg-success' : ($faltantes <= $totalPallets * 0.3 ? 'bg-warning' : 'bg-danger'); ?>" 
                                                            role="progressbar" 
                                                            style="width: <?php echo $porcentaje; ?>%"
                                                            aria-valuenow="<?php echo $porcentaje; ?>" 
                                                            aria-valuemin="0" 
                                                            aria-valuemax="100">
                                                        </div>
                                                    </div>
                                                    <div class="progress-text">
                                                        <?php echo $declarados; ?> de <?php echo $totalPallets; ?> declarados (<?php echo $porcentaje; ?>%)
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <button class="btn <?php echo $btn_class; ?>" 
                                                    onclick="window.location.href='declarar_pallet.php?orderkey=<?php echo $orden['orderkey']; ?>&externorderkey=<?php echo $orden['externorderkey']; ?>&tienda=<?php echo $tiendaSeleccionada; ?>&total_pallets=<?php echo $orden['nro_pallets']; ?>'">
                                                    <i class="fa fa-clipboard-check"></i> 
                                                    <?php echo $btn_text; ?>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4">
                                            <div class="alert alert-info">
                                                <i class="fa fa-info-circle"></i>
                                                No se encontraron órdenes para <?php echo $tiendaUsuario; ?>.
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SCRIPTS -->
    <script src="vendors/jquery/dist/jquery.min.js"></script>
    <script src="vendors/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="vendors/fastclick/lib/fastclick.js"></script>
    <script src="vendors/nprogress/nprogress.js"></script>
    <script src="build/js/custom.min.js"></script>

    <script>
        // INICIALIZACIÓN DE LA PÁGINA
        document.addEventListener('DOMContentLoaded', function() {
            // Toggle del menú en móviles
            document.getElementById('menu_toggle').addEventListener('click', function() {
                const leftCol = document.querySelector('.left_col');
                leftCol.classList.toggle('menu-open');
            });
        });
    </script>
</body>
</html>