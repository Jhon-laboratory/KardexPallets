<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario']) || !isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

// Cargar credenciales de BigQuery
$credenciales_path = 'credenciales.json';
if (!file_exists($credenciales_path)) {
    die("Error: Archivo de credenciales no encontrado");
}

require_once 'vendor/autoload.php';

use Google\Cloud\BigQuery\BigQueryClient;

// Conexión a la base de datos SQL Server para obtener pallets pendientes
$host = 'Jorgeserver.database.windows.net';
$dbname = 'DPL';
$username = 'Jmmc';
$password = 'ChaosSoldier01';
$puerto = 1433;
$schema = 'externos';
$table = 'PalletRecibidos';

try {
    $conn = new PDO("sqlsrv:Server=$host,$puerto;Database=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Función para extraer el número de tienda del externorderkey
function extraerNumeroTienda($externorderkey) {
    $partes = explode(' - ', $externorderkey);
    if (count($partes) >= 1) {
        $numeroCompleto = trim($partes[0]);
        return ltrim($numeroCompleto, '0');
    }
    return $externorderkey;
}

// Función para obtener tiendas únicas desde BigQuery
function obtenerTiendasUnicas() {
    global $credenciales_path;
    
    try {
        $bigQuery = new BigQueryClient([
            'keyFilePath' => $credenciales_path
        ]);

        $query = "
            SELECT * FROM `pe-gromero-ransa-datalake.INFOR.VW_DESPACHO_DETALLE_BOLIVIA`
            WHERE storerkey = '3B'
            AND editdate > '2025-10-20'
            AND status = '95'
            AND dropid IS NOT NULL
            AND TRIM(dropid) != ''
            ORDER BY externorderkey
        ";

        $queryJobConfig = $bigQuery->query($query);
        $queryResults = $bigQuery->runQuery($queryJobConfig);

        $tiendas = [];
        foreach ($queryResults as $row) {
            $externorderkey = $row['externorderkey'];
            $numeroTienda = extraerNumeroTienda($externorderkey);
            
            if (!in_array($numeroTienda, $tiendas)) {
                $tiendas[] = $numeroTienda;
            }
        }

        return $tiendas;

    } catch (Exception $e) {
        error_log("Error en consulta BigQuery: " . $e->getMessage());
        return [];
    }
}

// Función para obtener órdenes pendientes por tienda
function obtenerOrdenesPendientesPorTienda($tiendas, $conn) {
    global $credenciales_path; // AÑADIDO: Hacer la variable global disponible
    
    $pendientesPorTienda = [];
    
    if (empty($tiendas)) {
        return $pendientesPorTienda;
    }
    
    try {
        // Obtener todas las órdenes de BigQuery para calcular totales
        $bigQuery = new BigQueryClient([
            'keyFilePath' => $credenciales_path
        ]);

        $query = "
            SELECT 
                externorderkey,
                orderkey,
                dropid
            FROM `pe-gromero-ransa-datalake.INFOR.VW_DESPACHO_DETALLE_BOLIVIA`
            WHERE storerkey = '3B'
            AND editdate > '2025-10-20'
            AND status = '95'
            AND dropid IS NOT NULL
            AND TRIM(dropid) != ''
        ";

        $queryJobConfig = $bigQuery->query($query);
        $queryResults = $bigQuery->runQuery($queryJobConfig);

        // Procesar datos de BigQuery para obtener totales por orden
        $totalesPorOrden = [];
        foreach ($queryResults as $row) {
            $orderkey = $row['orderkey'];
            if (!isset($totalesPorOrden[$orderkey])) {
                $totalesPorOrden[$orderkey] = [
                    'externorderkey' => $row['externorderkey'],
                    'pallets' => []
                ];
            }
            if (!in_array($row['dropid'], $totalesPorOrden[$orderkey]['pallets'])) {
                $totalesPorOrden[$orderkey]['pallets'][] = $row['dropid'];
            }
        }

        // Obtener pallets registrados de SQL Server
        $orderkeys = array_keys($totalesPorOrden);
        if (!empty($orderkeys)) {
            $placeholders = str_repeat('?,', count($orderkeys) - 1) . '?';
            $sql = "SELECT orderkey, totalPallet FROM externos.PalletRecibidos WHERE orderkey IN ($placeholders)";
            $stmt = $conn->prepare($sql);
            $stmt->execute($orderkeys);
            
            $registradosPorOrden = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $registradosPorOrden[$row['orderkey']] = $row['totalPallet'];
            }
        }

        // Calcular pendientes por tienda
        foreach ($totalesPorOrden as $orderkey => $orden) {
            $numeroTienda = extraerNumeroTienda($orden['externorderkey']);
            $totalPallets = count($orden['pallets']);
            $registrados = $registradosPorOrden[$orderkey] ?? 0;
            $pendientes = max(0, $totalPallets - $registrados);
            
            if (!isset($pendientesPorTienda[$numeroTienda])) {
                $pendientesPorTienda[$numeroTienda] = 0;
            }
            $pendientesPorTienda[$numeroTienda] += $pendientes;
        }

    } catch (Exception $e) {
        error_log("Error calculando pendientes: " . $e->getMessage());
    }
    
    return $pendientesPorTienda;
}

// Obtener datos
$tiendas = obtenerTiendasUnicas();
$pendientesPorTienda = obtenerOrdenesPendientesPorTienda($tiendas, $conn);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Selección de Tienda - Portal Clientes</title>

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

        .tiendas-container {
            padding: 30px 20px;
        }

        .tienda-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: none;
            overflow: hidden;
            margin-bottom: 20px;
            height: 160px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            cursor: pointer;
            border-left: 4px solid #28a745;
            position: relative;
        }

        .tienda-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            background: linear-gradient(135deg, #f8fff9 0%, #e8f5e8 100%);
        }

        .tienda-card.pendientes-alto {
            border-left-color: #dc3545;
            background: linear-gradient(135deg, #fff5f5 0%, #ffe6e6 100%);
        }

        .tienda-card.pendientes-medio {
            border-left-color: #ffc107;
            background: linear-gradient(135deg, #fffbf0 0%, #fff2d9 100%);
        }

        .tienda-card.pendientes-bajo {
            border-left-color: #28a745;
            background: linear-gradient(135deg, #f8fff9 0%, #e8f5e8 100%);
        }

        .tienda-logo {
            width: 40px;
            height: 40px;
            object-fit: contain;
            margin-bottom: 10px;
        }

        .tienda-numero {
            font-size: 1.4rem;
            font-weight: 700;
            color: #2A3F54;
            margin-bottom: 5px;
        }

        .tienda-texto {
            color: #666;
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 5px;
        }

        .badge-pendientes {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 4px 8px;
            border-radius: 10px;
            animation: pulse 2s infinite;
        }

        .badge-pendientes-alto {
            background: #dc3545;
            color: white;
            box-shadow: 0 0 10px rgba(220, 53, 69, 0.5);
        }

        .badge-pendientes-medio {
            background: #ffc107;
            color: #212529;
            box-shadow: 0 0 10px rgba(255, 193, 7, 0.5);
        }

        .badge-pendientes-bajo {
            background: #28a745;
            color: white;
            box-shadow: 0 0 10px rgba(40, 167, 69, 0.5);
        }

        .indicador-luz {
            position: absolute;
            top: 10px;
            left: 10px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            animation: blink 2s infinite;
        }

        .luz-roja {
            background: #dc3545;
            box-shadow: 0 0 10px #dc3545;
        }

        .luz-amarilla {
            background: #ffc107;
            box-shadow: 0 0 10px #ffc107;
        }

        .luz-verde {
            background: #28a745;
            box-shadow: 0 0 10px #28a745;
        }

        .luz-apagada {
            background: #6c757d;
            box-shadow: none;
            animation: none;
        }

        .info-pendientes {
            font-size: 0.8rem;
            color: #666;
            margin-top: 5px;
        }

        .welcome-section {
            text-align: center;
            margin-bottom: 40px;
            padding: 25px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .welcome-title {
            color: #28a745;
            font-weight: 700;
            margin-bottom: 10px;
            font-size: 2.2rem;
        }

        .user-info {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            display: inline-block;
            font-weight: 600;
        }

        .tiendas-count {
            background: #2A3F54;
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            margin-left: 10px;
        }

        .search-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 10px;
            padding: 10px;
            margin-bottom: 10px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            max-height: 50px;
        }

        .search-box {
            max-width: 300px;
            margin: 0 auto;
        }

        .no-results {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .leyenda-pendientes {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        .leyenda-item {
            display: flex;
            align-items: center;
            margin-bottom: 5px;
            font-size: 0.9rem;
        }

        .leyenda-color {
            width: 15px;
            height: 15px;
            border-radius: 50%;
            margin-right: 10px;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        @keyframes blink {
            0%, 50% { opacity: 1; }
            51%, 100% { opacity: 0.3; }
        }

        /* ESTILOS DEL MENÚ LATERAL RESPONSIVO */
        .menu-client-item, .menu-tienda-item {
            display: flex;
            align-items: center;
            padding: 8px 0;
            width: 100%;
        }
        .menu-client-item img, .menu-tienda-item img {
            width: 40px;
            height: 20px;
            margin-right: 10px;
            object-fit: contain;
        }
        .menu-client-item span, .menu-tienda-item span {
            flex: 1;
        }
        .menu-tienda-item {
            padding-left: 20px;
        }

        .sidebar-footer {
            background: #2A3F54;
            padding: 10px 0;
            text-align: center;
            position: absolute;
            bottom: 0;
            width: 100%;
        }

        .sidebar-footer a {
            color: #fff;
            padding: 10px 15px;
            display: inline-block;
            transition: all 0.3s ease;
            border-radius: 3px;
        }

        .sidebar-footer a:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            text-decoration: none;
        }

        .sidebar-footer .glyphicon {
            font-size: 16px;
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
            
            .nav_menu {
                position: relative;
                z-index: 999;
            }

            .welcome-title {
                font-size: 1.8rem;
            }

            .tienda-card {
                height: 140px;
            }

            .tienda-numero {
                font-size: 1.2rem;
            }

            .tienda-logo {
                width: 35px;
                height: 35px;
            }
        }

        @media (min-width: 769px) {
            .left_col {
                transform: translateX(0) !important;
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
                        <a href="cliente_select.php" class="site_title">
                            <img src="img/logo.png" alt="RANSA Logo" style="height: 40px;">
                        </a>
                    </div>
                    <div class="clearfix"></div>

                    <!-- Información del usuario -->
                    <div class="profile clearfix">
                        <div class="profile_info">
                            <span>Bienvenido,</span>
                            <h2 id="userName">User</h2>
                        </div>
                    </div>

                    <br />

                    <!-- MENU DINÁMICO RESPONSIVO -->
                    <div id="sidebar-menu" class="main_menu_side hidden-print main_menu">
                        <div class="menu_section">
                            <h3>Navegación</h3>
                            <ul class="nav side-menu">
                                <!-- MENU DE CLIENTES -->
                                <li>
                                    <a><i class="fa fa-users"></i> Clientes <span class="fa fa-chevron-down"></span></a>
                                    <ul class="nav child_menu" id="menuClientes">
                                        <!-- Los clientes se cargarán dinámicamente aquí -->
                                    </ul>
                                </li>
                                
                                <!-- MENU DE TIENDAS -->
                                <li>
                                    <a><i class="fa fa-shopping-cart"></i> Tiendas <span class="fa fa-chevron-down"></span></a>
                                    <ul class="nav child_menu" id="menuTiendas">
                                        <!-- Las tiendas se cargarán dinámicamente aquí -->
                                    </ul>
                                </li>

                                <!-- REPORTES -->
                                <li>
                                    <a href="reportes_ransa.php"><i class="fa fa-chart-bar"></i> Reportes Internos</a>
                                </li>

                                <!-- DASHBOARD -->
                                <li>
                                    <a href="dashboard_ransa.php"><i class="fa fa-tachometer"></i> Dashboard RANSA</a>
                                </li>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- FOOTER CON HERRAMIENTAS -->
                    <div class="sidebar-footer hidden-small">
                        <a title="Configuración" data-toggle="tooltip" data-placement="top">
                            <span class="glyphicon glyphicon-cog"></span>
                        </a>
                        <a title="Pantalla Completa" data-toggle="tooltip" data-placement="top" onclick="toggleFullscreen()">
                            <span class="glyphicon glyphicon-fullscreen"></span>
                        </a>
                        <a title="Recargar" data-toggle="tooltip" data-placement="top" onclick="recargarPagina()">
                            <span class="glyphicon glyphicon-refresh"></span>
                        </a>
                        <a title="Salir" data-toggle="tooltip" data-placement="top" onclick="cerrarSesion()">
                            <span class="glyphicon glyphicon-off"></span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- NAVBAR SUPERIOR RESPONSIVO -->
            <div class="top_nav">
                <div class="nav_menu">
                    <div class="nav toggle">
                        <a id="menu_toggle"><i class="fa fa-bars"></i></a>
                    </div>
                    <div class="nav navbar-nav navbar-right">
                        <span style="color: white; padding: 15px; font-weight: 600;">
                            <i class="fa fa-user-circle"></i> 
                            <span id="userEmail">usuario@correo.com</span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- CONTENIDO PRINCIPAL CON TARJETAS DE TIENDAS -->
            <div class="right_col" role="main">
                <div class="tiendas-container">
                    <!-- Sección de Bienvenida -->
                    <div class="welcome-section">
                        <h1 class="welcome-title">Selecciona una Tienda</h1>
   
                        <div class="user-info">
                            <i class="fa fa-store"></i> 
                            <span id="currentClient"><?php echo $_SESSION['usuario'] ?? 'Usuario'; ?></span>
                            <span class="tiendas-count">
                                <?php echo count($tiendas); ?> Tiendas disponibles
                            </span>
                        </div>
                        <div class="search-box">
                            <div class="input-group">
                                <input type="text" id="buscadorTiendas" class="form-control" placeholder="Buscar tienda por número...">
                                <div class="input-group-append">
                                    <button class="btn btn-outline-secondary" type="button" onclick="limpiarBusqueda()">
                                        <i class="fa fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Leyenda de colores -->
                    <div class="leyenda-pendientes">
                        <h6 class="mb-3"><i class="fa fa-info-circle"></i> Indicadores de Pallets Pendientes</h6>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="leyenda-item">
                                    <div class="leyenda-color" style="background: #dc3545;"></div>
                                    <span>Alto: +10 pallets pendientes</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="leyenda-item">
                                    <div class="leyenda-color" style="background: #ffc107;"></div>
                                    <span>Medio: 1-9 pallets pendientes</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="leyenda-item">
                                    <div class="leyenda-color" style="background: #28a745;"></div>
                                    <span>Bajo: Sin pallets pendientes</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tarjetas de Tiendas -->
                    <div class="row" id="contenedorTiendas">
                        <?php if (!empty($tiendas)): ?>
                            <?php foreach ($tiendas as $tienda): ?>
                                <?php 
                                    $pendientes = $pendientesPorTienda[$tienda] ?? 0;
                                    
                                    // Determinar clase según cantidad de pendientes
                                    if ($pendientes >= 10) {
                                        $clase_card = 'pendientes-alto';
                                        $clase_badge = 'badge-pendientes-alto';
                                        $clase_luz = 'luz-roja';
                                        $texto_estado = 'Alta prioridad';
                                    } elseif ($pendientes > 0) {
                                        $clase_card = 'pendientes-medio';
                                        $clase_badge = 'badge-pendientes-medio';
                                        $clase_luz = 'luz-amarilla';
                                        $texto_estado = 'Pendientes';
                                    } else {
                                        $clase_card = 'pendientes-bajo';
                                        $clase_badge = 'badge-pendientes-bajo';
                                        $clase_luz = 'luz-verde';
                                        $texto_estado = 'Completado';
                                    }
                                ?>
                                <div class="col-xl-2 col-lg-3 col-md-4 col-sm-4 col-6 mb-3 tienda-item" data-tienda="<?php echo $tienda; ?>">
                                    <div class="tienda-card <?php echo $clase_card; ?>" onclick="seleccionarTienda('<?php echo $tienda; ?>')">
                                        <!-- Indicador de luz -->
                                        <div class="indicador-luz <?php echo $clase_luz; ?>"></div>
                                        
                                        <!-- Badge de pendientes -->
                                        <?php if ($pendientes > 0): ?>
                                            <div class="badge-pendientes <?php echo $clase_badge; ?>">
                                                <i class="fa fa-exclamation-triangle"></i> <?php echo $pendientes; ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="badge-pendientes <?php echo $clase_badge; ?>">
                                                <i class="fa fa-check"></i> 0
                                            </div>
                                        <?php endif; ?>
                                        
                                        <img src="img/logo.png" alt="Logo Tienda" class="tienda-logo">
                                        <div class="tienda-numero">
                                            <?php echo $tienda; ?>
                                        </div>
                                        <div class="tienda-texto">
                                            Tienda <?php echo $tienda; ?>
                                        </div>
                                        <div class="info-pendientes">
                                            <?php if ($pendientes > 0): ?>
                                                <?php echo $pendientes; ?> pallets pendientes
                                            <?php else: ?>
                                                Sin pendientes
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="alert alert-warning text-center">
                                    <i class="fa fa-exclamation-triangle"></i>
                                    No se encontraron tiendas disponibles para este cliente.
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Mensaje cuando no hay resultados -->
                    <div id="noResults" class="no-results" style="display: none;">
                        <i class="fa fa-search fa-3x mb-3" style="color: #ccc;"></i>
                        <h4>No se encontraron tiendas</h4>
                        <p>No hay tiendas que coincidan con tu búsqueda.</p>
                    </div>
                </div>
            </div>

            <!-- FOOTER -->
            <footer>
                <div class="pull-right">
                    Copyright © 2025 RANSA Control Tiempos. All rights reserved.
                </div>
                <div class="clearfix"></div>
            </footer>
        </div>
    </div>

    <!-- SCRIPTS -->
    <script src="vendors/jquery/dist/jquery.min.js"></script>
    <script src="vendors/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="vendors/fastclick/lib/fastclick.js"></script>
    <script src="vendors/nprogress/nprogress.js"></script>
    <script src="build/js/custom.min.js"></script>

    <script>
        // =============================================
        // CONFIGURACIÓN DEL SISTEMA Y VARIABLES
        // =============================================
        
        // Array de clientes
        const clientes = [
            {
                codigo: '3B',
                nombre: 'Colombina',
                logo: 'img/Colombina2005.webp',
                ubicacion: 'Santa Cruz',
                pagina: 'reporte1.html'
            },
            {
                codigo: 'HIPER',
                nombre: 'Hipermaxi',
                logo: 'img/hiper.png',
                ubicacion: 'Centro',
                pagina: 'reporte1.html'
            }
        ];

        // =============================================
        // FUNCIONALIDAD DEL BUSCADOR
        // =============================================

        function filtrarTiendas() {
            const searchTerm = document.getElementById('buscadorTiendas').value.toLowerCase().trim();
            const tiendaItems = document.querySelectorAll('.tienda-item');
            let resultadosEncontrados = 0;

            tiendaItems.forEach(item => {
                const numeroTienda = item.getAttribute('data-tienda').toLowerCase();
                if (numeroTienda.includes(searchTerm)) {
                    item.style.display = 'block';
                    resultadosEncontrados++;
                } else {
                    item.style.display = 'none';
                }
            });

            // Mostrar/ocultar mensaje de no resultados
            const noResults = document.getElementById('noResults');
            if (resultadosEncontrados === 0 && searchTerm !== '') {
                noResults.style.display = 'block';
            } else {
                noResults.style.display = 'none';
            }
        }

        function limpiarBusqueda() {
            document.getElementById('buscadorTiendas').value = '';
            filtrarTiendas();
        }

        // =============================================
        // FUNCIONES DEL MENÚ LATERAL Y NAVEGACIÓN
        // =============================================

        // Función para cargar el menú de clientes
        function cargarMenuClientes() {
            const menuClientes = document.getElementById('menuClientes');
            menuClientes.innerHTML = '';

            clientes.forEach(cliente => {
                const li = document.createElement('li');
                li.innerHTML = `
                    <a href="#" class="menu-client-item" onclick="seleccionarClienteDesdeMenu('${cliente.codigo}', '${cliente.nombre}', '${cliente.logo}', '${cliente.ubicacion}')">
                        <img src="${cliente.logo}" alt="${cliente.nombre}">
                        <span>${cliente.nombre}</span>
                    </a>
                `;
                menuClientes.appendChild(li);
            });
        }

        // Función para cargar el menú de tiendas
        function cargarMenuTiendas() {
            const menuTiendas = document.getElementById('menuTiendas');
            menuTiendas.innerHTML = '';

            const cliente = obtenerClienteSeleccionado();
            if (!cliente) {
                const li = document.createElement('li');
                li.innerHTML = `<a href="#" class="menu-tienda-item"><span>Selecciona un cliente</span></a>`;
                menuTiendas.appendChild(li);
                return;
            }

            // Cargar tiendas para el cliente actual
            const url = 'api/get_tiendas.php?cliente=' + encodeURIComponent(cliente.codigo);

            fetch(url)
                .then(response => response.json())
                .then(tiendas => {
                    menuTiendas.innerHTML = '';

                    if (tiendas && tiendas.length > 0) {
                        tiendas.forEach(tienda => {
                            const li = document.createElement('li');
                            li.innerHTML = `
                                <a href="#" class="menu-tienda-item" onclick="seleccionarTiendaDesdeMenu(${JSON.stringify(tienda).replace(/"/g, '&quot;')})">
                                    <img src="img/3b-logo.png" alt="Tienda ${tienda.numero}">
                                    <span>Tienda ${tienda.numero}</span>
                                </a>
                            `;
                            menuTiendas.appendChild(li);
                        });
                    } else {
                        const li = document.createElement('li');
                        li.innerHTML = `<a href="#" class="menu-tienda-item"><span>No hay tiendas</span></a>`;
                        menuTiendas.appendChild(li);
                    }
                })
                .catch(err => {
                    console.error('Error cargando tiendas para menú:', err);
                    const li = document.createElement('li');
                    li.innerHTML = `<a href="#" class="menu-tienda-item"><span>Error cargando tiendas</span></a>`;
                    menuTiendas.appendChild(li);
                });
        }

        // Función para seleccionar tienda
        function seleccionarTienda(numeroTienda) {
            // Guardar la tienda seleccionada en localStorage
            const tiendaSeleccionada = {
                numero: numeroTienda,
                timestamp: new Date().toISOString()
            };
            
            localStorage.setItem('tiendaSeleccionada', JSON.stringify(tiendaSeleccionada));
            
            // Redirigir a la página de detalle de tienda
            window.location.href = `tienda_detalle.php?tienda=${encodeURIComponent(numeroTienda)}`;
        }

        // Función para seleccionar cliente desde el menú
        function seleccionarClienteDesdeMenu(codigo, nombre, logo, ubicacion) {
            const clienteActual = obtenerClienteSeleccionado();
            
            if (clienteActual && clienteActual.codigo === codigo) {
                return;
            }
            
            const nuevoCliente = {
                codigo: codigo,
                nombre: nombre,
                logo: logo,
                ubicacion: ubicacion,
                timestamp: new Date().toISOString()
            };
            
            localStorage.setItem('clienteSeleccionado', JSON.stringify(nuevoCliente));
            window.location.href = "reporte1.html";
        }

        // Función para seleccionar tienda desde el menú
        function seleccionarTiendaDesdeMenu(tiendaInfo) {
            const cliente = obtenerClienteSeleccionado();
            
            if (!cliente) {
                alert('Primero selecciona un cliente');
                return;
            }

            const tiendaSeleccionada = {
                numero: tiendaInfo.numero,
                prefix: tiendaInfo.prefix,
                storerkey: tiendaInfo.storerkey,
                cliente: cliente
            };
            
            localStorage.setItem('tiendaSeleccionada', JSON.stringify(tiendaSeleccionada));
            window.location.href = "tienda_detalle.html?tienda=" + encodeURIComponent(tiendaInfo.numero) + 
                                  "&cliente=" + encodeURIComponent(cliente.codigo);
        }

        // Función para obtener el cliente seleccionado
        function obtenerClienteSeleccionado() {
            const clienteGuardado = localStorage.getItem('clienteSeleccionado');
            if (clienteGuardado) {
                return JSON.parse(clienteGuardado);
            }
            return null;
        }

        // =============================================
        // HERRAMIENTAS DEL SIDEBAR FOOTER
        // =============================================

        // Función para pantalla completa
        function toggleFullscreen() {
            if (!document.fullscreenElement) {
                // Entrar en pantalla completa
                if (document.documentElement.requestFullscreen) {
                    document.documentElement.requestFullscreen();
                } else if (document.documentElement.webkitRequestFullscreen) {
                    document.documentElement.webkitRequestFullscreen();
                } else if (document.documentElement.msRequestFullscreen) {
                    document.documentElement.msRequestFullscreen();
                }
            } else {
                // Salir de pantalla completa
                if (document.exitFullscreen) {
                    document.exitFullscreen();
                } else if (document.webkitExitFullscreen) {
                    document.webkitExitFullscreen();
                } else if (document.msExitFullscreen) {
                    document.msExitFullscreen();
                }
            }
        }

        // Función para recargar la página
        function recargarPagina() {
            location.reload();
        }

        // Función para cerrar sesión
        function cerrarSesion() {
            // Limpiar localStorage si es necesario
            localStorage.removeItem('usuario');
            localStorage.removeItem('clienteSeleccionado');
            localStorage.removeItem('tiendaSeleccionada');
            
            // Redirigir al login
            window.location.href = 'login.php';
        }

        // =============================================
        // FUNCIONALIDAD RESPONSIVA DEL MENÚ
        // =============================================

        // Toggle del menú en dispositivos móviles
        document.getElementById('menu_toggle').addEventListener('click', function() {
            const leftCol = document.querySelector('.left_col');
            leftCol.classList.toggle('menu-open');
        });

        // Cerrar menú al hacer clic fuera en móviles
        document.addEventListener('click', function(event) {
            const leftCol = document.querySelector('.left_col');
            const menuToggle = document.getElementById('menu_toggle');
            
            if (window.innerWidth <= 768 && 
                leftCol.classList.contains('menu-open') &&
                !leftCol.contains(event.target) && 
                !menuToggle.contains(event.target)) {
                leftCol.classList.remove('menu-open');
            }
        });

        // =============================================
        // INICIALIZACIÓN DE LA PÁGINA
        // =============================================

        // Cargar datos al iniciar la página
        document.addEventListener('DOMContentLoaded', function() {
            // Verificar si el usuario está logueado usando localStorage
            const usuario = {
                nombre: '<?php echo $_SESSION["usuario"] ?? "Usuario"; ?>',
                correo: '<?php echo $_SESSION["correo"] ?? "usuario@correo.com"; ?>',
                almacen: '<?php echo $_SESSION["almacen"] ?? "Almacén"; ?>'
            };
            
            // Guardar usuario en localStorage para el frontend
            localStorage.setItem('usuario', JSON.stringify(usuario));

            // Mostrar información del usuario en el sidebar
            document.getElementById('userName').textContent = usuario.nombre;
            document.getElementById('userEmail').textContent = usuario.correo;

            // Configurar buscador
            document.getElementById('buscadorTiendas').addEventListener('input', filtrarTiendas);
            document.getElementById('buscadorTiendas').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    filtrarTiendas();
                }
            });

            // Cargar menús
            cargarMenuClientes();
            cargarMenuTiendas();

            // Inicializar tooltips de Bootstrap
            $('[data-toggle="tooltip"]').tooltip();
        });
    </script>
</body>
</html>