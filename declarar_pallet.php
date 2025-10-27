<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario']) || !isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

// Verificar parámetros requeridos
if (!isset($_GET['orderkey']) || !isset($_GET['externorderkey']) || !isset($_GET['tienda']) || !isset($_GET['total_pallets'])) {
    die("Error: Parámetros incompletos");
}

$orderkey = $_GET['orderkey'];
$externorderkey = $_GET['externorderkey'];
$tienda = $_GET['tienda'];
$total_pallets = intval($_GET['total_pallets']);
$tiendaUsuario = $_SESSION['tienda'] ?? '';

// Conexión a la base de datos
$host = 'Jorgeserver.database.windows.net';
$dbname = 'DPL';
$username = 'Jmmc';
$password = 'ChaosSoldier01';
$puerto = 1433;

try {
    $conn = new PDO("sqlsrv:Server=$host,$puerto;Database=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Verificar si ya existe una declaración para esta orden
function obtenerDeclaracionExistente($orderkey, $conn) {
    try {
        $sql = "SELECT PalletsDeclarados, Placa FROM externos.PalletsDeclaradosCliente WHERE orderkey = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$orderkey]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result;
    } catch (PDOException $e) {
        error_log("Error obteniendo declaración existente: " . $e->getMessage());
        return false;
    }
}

// Procesar el formulario de declaración
$declaracion_existente = obtenerDeclaracionExistente($orderkey, $conn);
$pallets_declarados = $declaracion_existente ? intval($declaracion_existente['PalletsDeclarados']) : 0;
$placa_vehiculo = $declaracion_existente ? $declaracion_existente['Placa'] : '';
$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if ($declaracion_existente) {
        $mensaje = "❌ Ya existe una declaración para esta orden. No puede modificarla.";
        $tipo_mensaje = "danger";
    } else {
        $pallets_declarar = intval($_POST['pallets_declarar']);
        $placa = trim($_POST['placa_vehiculo'] ?? '');
        
        // Validaciones
        if ($pallets_declarar <= 0) {
            $mensaje = "❌ La cantidad de pallets debe ser mayor a 0";
            $tipo_mensaje = "warning";
        } elseif ($pallets_declarar > $total_pallets) {
            $mensaje = "❌ No puede declarar más pallets de los que recibió. Máximo: " . $total_pallets;
            $tipo_mensaje = "warning";
        } elseif (empty($placa)) {
            $mensaje = "❌ Debe ingresar la placa del vehículo";
            $tipo_mensaje = "warning";
        } else {
            try {
                // Insertar la declaración con la placa del vehículo
                $sql = "INSERT INTO externos.PalletsDeclaradosCliente 
                        (Nombre, Correo, Cliente, Tienda, externorderkey, orderkey, PalletsDeclarados, Placa) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    $_SESSION['usuario'],
                    $_SESSION['correo'],
                    $_SESSION['cliente'],
                    $tiendaUsuario,
                    $externorderkey,
                    $orderkey,
                    $pallets_declarar,
                    $placa
                ]);
                
                $pallets_declarados = $pallets_declarar;
                $placa_vehiculo = $placa;
                $declaracion_existente = true;
                $mensaje = "✅ Declaración registrada exitosamente! Ha declarado " . $pallets_declarar . " pallets.";
                $tipo_mensaje = "success";
                
            } catch (PDOException $e) {
                $mensaje = "❌ Error al registrar la declaración: " . $e->getMessage();
                $tipo_mensaje = "danger";
            }
        }
    }
}

// Calcular pallets faltantes
$pallets_faltantes = $total_pallets - $pallets_declarados;
$completado = ($pallets_faltantes === 0);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Declarar Pallets - Tienda <?php echo $tienda; ?></title>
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

        .btn-declarar { 
            background: linear-gradient(135deg, #28a745, #20c997); 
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
            transform: none; 
            box-shadow: none; 
            cursor: not-allowed;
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

        .input-compact {
            font-size: 16px;
            font-weight: 600;
            text-align: center;
            padding: 12px;
        }

        .input-placa {
            font-size: 16px;
            font-weight: 600;
            text-transform: uppercase;
            padding: 12px;
        }

        .estado-badge {
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .badge-completado {
            background: #28a745;
            color: white;
        }

        .badge-pendiente {
            background: #ffc107;
            color: #212529;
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
                        <a href="cliente_main.php" class="site_title">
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

            <!-- CONTENIDO PRINCIPAL COMPACTO -->
            <div class="right_col" role="main">
                <div class="registro-container">
                    <!-- Botón de regreso -->
                    <a href="cliente_main.php" class="btn-back">
                        <i class="fa fa-arrow-left mr-2"></i> Volver a Mis Órdenes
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
                            <i class="fa fa-clipboard-check"></i> Declarar Pallets Devueltos
                        </h4>
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-2"><strong>Orden Externa:</strong> <?php echo htmlspecialchars($externorderkey); ?></p>
                                <p class="mb-2"><strong>Order Key:</strong> <?php echo htmlspecialchars($orderkey); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-2"><strong>Tienda:</strong> <?php echo htmlspecialchars($tiendaUsuario); ?></p>
                                <p class="mb-2"><strong>Pallets Recibidos:</strong> 
                                    <span class="badge badge-primary"><?php echo $total_pallets; ?></span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Estado de la declaración -->
                    <div class="compact-section text-center">
                        <span class="estado-badge <?php echo $completado ? 'badge-completado' : 'badge-pendiente'; ?>">
                            <i class="fa <?php echo $completado ? 'fa-check' : 'fa-clock'; ?>"></i>
                            <?php echo $completado ? 'DECLARACIÓN COMPLETADA' : 'DECLARACIÓN PENDIENTE'; ?>
                        </span>
                        <p class="mt-2 mb-0">
                            <?php if ($completado): ?>
                                Ya ha declarado todos los pallets para esta orden.
                            <?php else: ?>
                                Faltan declarar <?php echo $pallets_faltantes; ?> pallets.
                            <?php endif; ?>
                        </p>
                    </div>

                    <!-- Estadísticas -->
                    <div class="stats-compact">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="stat-number"><?php echo $total_pallets; ?></div>
                                <div class="stat-label">Total</div>
                            </div>
                            <div class="col-4">
                                <div class="stat-number text-success"><?php echo $pallets_declarados; ?></div>
                                <div class="stat-label">Declarados</div>
                            </div>
                            <div class="col-4">
                                <div class="stat-number text-warning"><?php echo $pallets_faltantes; ?></div>
                                <div class="stat-label">Faltantes</div>
                            </div>
                        </div>
                    </div>

                    <!-- Formulario de declaración -->
                    <?php if (!$declaracion_existente): ?>
                        <div class="form-compact">
                            <h6 class="text-primary mb-3">
                                <i class="fa fa-edit"></i> Complete la información de la declaración
                            </h6>
                            <form method="POST" id="formDeclaracion">
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold">Cantidad de Pallets a Declarar:</label>
                                    <input type="number" 
                                           class="form-control input-compact" 
                                           id="pallets_declarar" 
                                           name="pallets_declarar" 
                                           min="1" 
                                           max="<?php echo $total_pallets; ?>" 
                                           value="<?php echo $pallets_faltantes > 0 ? $pallets_faltantes : 1; ?>" 
                                           required>
                                    <small class="form-text text-muted">
                                        Máximo permitido: <?php echo $total_pallets; ?> pallets
                                    </small>
                                </div>
                                
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold">Placa del Vehículo:</label>
                                    <input type="text" 
                                           class="form-control input-placa" 
                                           id="placa_vehiculo" 
                                           name="placa_vehiculo" 
                                           maxlength="20"
                                           placeholder="Ej: ABC123"
                                           required>
                                    <small class="form-text text-muted">
                                        Ingrese la placa/matrícula del vehículo que transporta los pallets
                                    </small>
                                </div>
                                
                                <button type="submit" class="btn btn-declarar btn-compact btn-block">
                                    <i class="fa fa-paper-plane"></i> Confirmar Declaración
                                </button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="compact-section text-center">
                            <div class="alert alert-info">
                                <i class="fa fa-info-circle"></i> 
                                <strong>Declaración ya realizada</strong><br>
                                Usted ya declaró <?php echo $pallets_declarados; ?> pallets para esta orden.
                                <?php if (!empty($placa_vehiculo)): ?>
                                    <br><strong>Placa del vehículo:</strong> <?php echo htmlspecialchars($placa_vehiculo); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Información adicional -->
                    <div class="info-compact">
                        <small class="text-muted">
                            <i class="fa fa-info-circle"></i> 
                            <strong>Total orden:</strong> <?php echo $total_pallets; ?> pallets | 
                            <strong>Declarados:</strong> <?php echo $pallets_declarados; ?> | 
                            <strong>Pendientes:</strong> <?php echo $pallets_faltantes; ?> |
                            <strong>Usuario:</strong> <?php echo $_SESSION['usuario'] ?? 'Usuario'; ?>
                            <?php if (!empty($placa_vehiculo)): ?>
                                | <strong>Placa:</strong> <?php echo htmlspecialchars($placa_vehiculo); ?>
                            <?php endif; ?>
                        </small>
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
        // INICIALIZACIÓN
        document.addEventListener('DOMContentLoaded', function() {
            // Mostrar información del usuario
            document.getElementById('userName').textContent = '<?php echo $_SESSION["usuario"] ?? "Usuario"; ?>';
            document.getElementById('userEmail').textContent = '<?php echo $_SESSION["correo"] ?? "usuario@correo.com"; ?>';
            document.getElementById('userTienda').textContent = '<?php echo $tiendaUsuario; ?>';

            // Toggle del menú en móviles
            document.getElementById('menu_toggle').addEventListener('click', function() {
                const leftCol = document.querySelector('.left_col');
                leftCol.classList.toggle('menu-open');
            });

            // Auto-ocultar alertas
            setTimeout(function() {
                $('.alert').alert('close');
            }, 5000);

            // Validación del formulario
            const inputPallets = document.getElementById('pallets_declarar');
            const inputPlaca = document.getElementById('placa_vehiculo');
            const maxPallets = <?php echo $total_pallets; ?>;
            const form = document.getElementById('formDeclaracion');
            
            // Validación de cantidad de pallets
            if (inputPallets) {
                inputPallets.addEventListener('input', function() {
                    let value = parseInt(this.value) || 0;
                    
                    if (value < 1) {
                        this.value = 1;
                    } else if (value > maxPallets) {
                        this.value = maxPallets;
                    }
                });
            }

            // Convertir placa a mayúsculas automáticamente
            if (inputPlaca) {
                inputPlaca.addEventListener('input', function() {
                    this.value = this.value.toUpperCase();
                });
            }

            // Validación antes de enviar
            if (form) {
                form.addEventListener('submit', function(e) {
                    const pallets = parseInt(document.getElementById('pallets_declarar').value) || 0;
                    const placa = document.getElementById('placa_vehiculo').value.trim();
                    
                    if (pallets > maxPallets) {
                        e.preventDefault();
                        alert(`Error: No puede declarar más de ${maxPallets} pallets.`);
                        return false;
                    }
                    
                    if (!placa) {
                        e.preventDefault();
                        alert(`Error: Debe ingresar la placa del vehículo.`);
                        return false;
                    }
                    
                    if (!confirm(`¿Está seguro que desea declarar ${pallets} pallets devueltos?\nPlaca del vehículo: ${placa}\n\nEsta acción no se puede deshacer.`)) {
                        e.preventDefault();
                        return false;
                    }
                });
            }
        });

        // Funciones adicionales
        function recargarPagina() {
            location.reload();
        }

        function cerrarSesion() {
            window.location.href = 'logout.php';
        }
    </script>
</body>
</html>