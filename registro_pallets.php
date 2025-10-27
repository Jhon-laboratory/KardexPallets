<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario']) || !isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

// Obtener parámetros de la URL
$orderkey = isset($_GET['orderkey']) ? $_GET['orderkey'] : '';
$externorderkey = isset($_GET['externorderkey']) ? $_GET['externorderkey'] : '';
$tienda = isset($_GET['tienda']) ? $_GET['tienda'] : '';
$totalPalletsOrden = isset($_GET['total_pallets']) ? intval($_GET['total_pallets']) : 0;

if (empty($orderkey) || empty($tienda)) {
    header("Location: cliente_select.php");
    exit;
}

// Conexión a la base de datos SQL Server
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

// Procesar registro de pallets
$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tipo_pallet = $_POST['tipo_pallet'];
    $cantidad = intval($_POST['cantidad']);
    
    if ($cantidad > 0) {
        try {
            // Verificar si ya existe un registro para esta orden
            $sql_verificar = "SELECT * FROM $schema.$table WHERE orderkey = ?";
            $stmt_verificar = $conn->prepare($sql_verificar);
            $stmt_verificar->execute([$orderkey]);
            $registro_existente = $stmt_verificar->fetch(PDO::FETCH_ASSOC);
            
            // Calcular total actual + cantidad a registrar
            $total_actual = $registro_existente ? $registro_existente['totalPallet'] : 0;
            $total_nuevo = $total_actual + $cantidad;
            
            // Validar que no exceda el total de la orden
            if ($total_nuevo > $totalPalletsOrden) {
                $mensaje = "❌ No puede registrar más pallets de los que tiene la orden. Máximo permitido: " . $totalPalletsOrden . " pallets. Actualmente tiene: " . $total_actual . " registrados.";
                $tipo_mensaje = "warning";
            } else {
                if ($registro_existente) {
                    // Actualizar registro existente
                    if ($tipo_pallet == 'good') {
                        $sql = "UPDATE $schema.$table SET palletGOD = palletGOD + ?, totalPallet = totalPallet + ? WHERE orderkey = ?";
                    } else {
                        $sql = "UPDATE $schema.$table SET palletBAD = palletBAD + ?, totalPallet = totalPallet + ? WHERE orderkey = ?";
                    }
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([$cantidad, $cantidad, $orderkey]);
                } else {
                    // Insertar nuevo registro
                    $palletGOD = ($tipo_pallet == 'good') ? $cantidad : 0;
                    $palletBAD = ($tipo_pallet == 'bad') ? $cantidad : 0;
                    $totalPallet = $cantidad;
                    
                    $sql = "INSERT INTO $schema.$table (orderkey, externorderkey, storerkey, NroTienda, totalPallet, palletGOD, palletBAD, FechaPedido) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, GETDATE())";
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([
                        $orderkey,
                        $externorderkey,
                        '3B',
                        $tienda,
                        $totalPallet,
                        $palletGOD,
                        $palletBAD
                    ]);
                }
                
                $mensaje = "✅ Pallets registrados exitosamente!";
                $tipo_mensaje = "success";
            }
            
        } catch (PDOException $e) {
            $mensaje = "❌ Error al registrar pallets: " . $e->getMessage();
            $tipo_mensaje = "danger";
        }
    } else {
        $mensaje = "⚠️ La cantidad debe ser mayor a 0";
        $tipo_mensaje = "warning";
    }
}

// Obtener estadísticas actuales
$estadisticas = ['totalPallet' => 0, 'palletGOD' => 0, 'palletBAD' => 0];
try {
    $sql_estadisticas = "SELECT totalPallet, palletGOD, palletBAD FROM $schema.$table WHERE orderkey = ?";
    $stmt_estadisticas = $conn->prepare($sql_estadisticas);
    $stmt_estadisticas->execute([$orderkey]);
    $estadisticas_data = $stmt_estadisticas->fetch(PDO::FETCH_ASSOC);
    if ($estadisticas_data) {
        $estadisticas = $estadisticas_data;
    }
} catch (PDOException $e) {
    error_log("Error obteniendo estadísticas: " . $e->getMessage());
}

// Calcular pallets pendientes
$pallets_pendientes = max(0, $totalPalletsOrden - $estadisticas['totalPallet']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registro Pallets - Tienda <?php echo $tienda; ?></title>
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

        .registro-container {
            padding: 20px;
        }

        .compact-section {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        .stats-compact {
            background: linear-gradient(135deg, #2A3F54, #1E2E3F);
            color: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }

        .form-compact {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .btn-compact {
            padding: 10px 20px;
            border-radius: 20px;
            font-weight: 600;
            border: none;
            transition: all 0.3s ease;
        }

        .btn-good { 
            background: linear-gradient(135deg, #28a745, #20c997); 
            color: white; 
        }

        .btn-bad { 
            background: linear-gradient(135deg, #dc3545, #c82333); 
            color: white; 
        }

        .btn-back { 
            background: #6c757d; 
            color: white; 
            padding: 8px 15px; 
            border-radius: 15px; 
            text-decoration: none;
            margin-bottom: 15px;
            display: inline-block;
        }

        .btn-compact:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 5px 15px rgba(0,0,0,0.2); 
        }

        .btn-compact:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .stat-number { 
            font-size: 1.8rem; 
            font-weight: 700; 
            margin-bottom: 5px; 
        }

        .stat-label { 
            font-size: 0.8rem; 
            opacity: 0.8; 
        }

        .info-compact {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
            font-size: 0.9rem;
        }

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
            
            .registro-container {
                padding: 15px;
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

                    <!-- MENU DINÁMICO -->
                    <div id="sidebar-menu" class="main_menu_side hidden-print main_menu">
                        <div class="menu_section">
                            <h3>Navegación</h3>
                            <ul class="nav side-menu">
                                <li><a href="cliente_select.php"><i class="fa fa-store"></i> Tiendas</a></li>
                                <li><a href="reportes_ransa.php"><i class="fa fa-chart-bar"></i> Reportes Internos</a></li>
                                <li><a href="dashboard_ransa.php"><i class="fa fa-tachometer"></i> Dashboard RANSA</a></li>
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

            <!-- NAVBAR SUPERIOR -->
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

            <!-- CONTENIDO PRINCIPAL COMPACTO -->
            <div class="right_col" role="main">
                <div class="registro-container">
                    <!-- Botón de regreso -->
                    <a href="tienda_detalle.php?tienda=<?php echo $tienda; ?>" class="btn-back">
                        <i class="fa fa-arrow-left mr-2"></i> Volver a Órdenes
                    </a>

                    <!-- Mensajes -->
                    <?php if (!empty($mensaje)): ?>
                        <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
                            <?php echo $mensaje; ?>
                            <button type="button" class="close" data-dismiss="alert">
                                <span>&times;</span>
                            </button>
                        </div>
                    <?php endif; ?>

                    <!-- Información de la orden -->
                    <div class="compact-section">
                        <h4 class="text-success mb-3">
                            <i class="fa fa-clipboard-list"></i> Registro de Pallets
                        </h4>
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-2"><strong>Orden Interna:</strong> <?php echo $orderkey; ?></p>
                                <p class="mb-2"><strong>Orden Externa:</strong> <?php echo !empty($externorderkey) ? $externorderkey : 'N/A'; ?></p>
                                <p class="mb-2"><strong>Tienda:</strong> <?php echo $tienda; ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-2"><strong>Total Pallets Orden:</strong> 
                                    <span class="badge badge-primary"><?php echo $totalPalletsOrden; ?></span>
                                </p>
                                <p class="mb-2"><strong>Usuario:</strong> <?php echo $_SESSION['usuario'] ?? 'Usuario'; ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Estadísticas -->
                    <div class="stats-compact">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="stat-number"><?php echo $estadisticas['totalPallet']; ?></div>
                                <div class="stat-label">Registrados</div>
                            </div>
                            <div class="col-4">
                                <div class="stat-number text-success"><?php echo $estadisticas['palletGOD']; ?></div>
                                <div class="stat-label">Buenos</div>
                            </div>
                            <div class="col-4">
                                <div class="stat-number text-danger"><?php echo $estadisticas['palletBAD']; ?></div>
                                <div class="stat-label">Malos</div>
                            </div>
                        </div>
                    </div>

                    <!-- Formularios de registro -->
                    <div class="row">
                        <!-- Pallets Buenos -->
                        <div class="col-md-6">
                            <div class="form-compact">
                                <h6 class="text-success mb-3">
                                    <i class="fa fa-check-circle"></i> Pallets Buenos
                                </h6>
                                <form method="POST" id="formGood">
                                    <input type="hidden" name="tipo_pallet" value="good">
                                    <div class="form-group mb-3">
                                        <label class="font-weight-bold">Cantidad:</label>
                                        <input type="number" class="form-control" name="cantidad" 
                                               min="1" max="<?php echo $pallets_pendientes; ?>" 
                                               value="1" required
                                               id="cantidadGood">
                                        <small class="form-text text-muted">
                                            Máximo permitido: <?php echo $pallets_pendientes; ?> pallets
                                        </small>
                                    </div>
                                    <button type="submit" class="btn btn-good btn-compact btn-block" 
                                            id="btnGood" <?php echo $pallets_pendientes == 0 ? 'disabled' : ''; ?>>
                                        <i class="fa fa-save"></i> 
                                        <?php echo $pallets_pendientes == 0 ? 'Límite Alcanzado' : 'Registrar Pallets Buenos'; ?>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Pallets Malos -->
                        <div class="col-md-6">
                            <div class="form-compact">
                                <h6 class="text-danger mb-3">
                                    <i class="fa fa-times-circle"></i> Pallets Malos
                                </h6>
                                <form method="POST" id="formBad">
                                    <input type="hidden" name="tipo_pallet" value="bad">
                                    <div class="form-group mb-3">
                                        <label class="font-weight-bold">Cantidad:</label>
                                        <input type="number" class="form-control" name="cantidad" 
                                               min="1" max="<?php echo $pallets_pendientes; ?>" 
                                               value="1" required
                                               id="cantidadBad">
                                        <small class="form-text text-muted">
                                            Máximo permitido: <?php echo $pallets_pendientes; ?> pallets
                                        </small>
                                    </div>
                                    <button type="submit" class="btn btn-bad btn-compact btn-block" 
                                            id="btnBad" <?php echo $pallets_pendientes == 0 ? 'disabled' : ''; ?>>
                                        <i class="fa fa-save"></i> 
                                        <?php echo $pallets_pendientes == 0 ? 'Límite Alcanzado' : 'Registrar Pallets Malos'; ?>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Información adicional -->
                    <div class="info-compact">
                        <small class="text-muted">
                            <i class="fa fa-info-circle"></i> 
                            <strong>Total de la orden:</strong> <?php echo $totalPalletsOrden; ?> pallets | 
                            <strong>Registrados:</strong> <?php echo $estadisticas['totalPallet']; ?> | 
                            <strong>Pendientes:</strong> <?php echo $pallets_pendientes; ?>
                        </small>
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
        // INICIALIZACIÓN
        document.addEventListener('DOMContentLoaded', function() {
            // Mostrar información del usuario
            document.getElementById('userName').textContent = '<?php echo $_SESSION["usuario"] ?? "Usuario"; ?>';
            document.getElementById('userEmail').textContent = '<?php echo $_SESSION["correo"] ?? "usuario@correo.com"; ?>';

            // Toggle del menú en móviles
            document.getElementById('menu_toggle').addEventListener('click', function() {
                const leftCol = document.querySelector('.left_col');
                leftCol.classList.toggle('menu-open');
            });

            // Auto-ocultar alertas
            setTimeout(function() {
                $('.alert').alert('close');
            }, 5000);

            // Validación de cantidad máxima
            const maxPallets = <?php echo $pallets_pendientes; ?>;
            const cantidadGood = document.getElementById('cantidadGood');
            const cantidadBad = document.getElementById('cantidadBad');
            const btnGood = document.getElementById('btnGood');
            const btnBad = document.getElementById('btnBad');

            function validarCantidad(input, boton) {
                if (input && boton) {
                    input.addEventListener('input', function() {
                        let value = parseInt(this.value) || 0;
                        
                        if (value < 1) {
                            this.value = 1;
                        } else if (value > maxPallets) {
                            this.value = maxPallets;
                            boton.disabled = true;
                            setTimeout(() => {
                                boton.disabled = false;
                            }, 2000);
                        }
                    });

                    // Validar antes de enviar
                    boton.closest('form').addEventListener('submit', function(e) {
                        const cantidad = parseInt(input.value) || 0;
                        if (cantidad > maxPallets) {
                            e.preventDefault();
                            alert(`No puede registrar más de ${maxPallets} pallets.`);
                            return false;
                        }
                    });
                }
            }

            validarCantidad(cantidadGood, btnGood);
            validarCantidad(cantidadBad, btnBad);
        });

        // Funciones del footer
        function toggleFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen?.();
            } else {
                document.exitFullscreen?.();
            }
        }

        function recargarPagina() {
            location.reload();
        }

        function cerrarSesion() {
            window.location.href = 'login.php';
        }
    </script>
</body>
</html>