<?php
session_start();

// Verificar si el usuario está logueado y NO es de RANSA
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_cliente'] === 'RANSA') {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portal Cliente - <?php echo $_SESSION['usuario_cliente']; ?></title>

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
        .welcome-container {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 50px 30px;
            border-radius: 20px;
            margin: 20px 0;
            color: white;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .client-info-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin: 20px 0;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-left: 5px solid #2A3F54;
        }

        .quick-actions {
            margin-top: 30px;
        }

        .action-card {
            background: linear-gradient(135deg, #2A3F54, #1E2E3F);
            color: white;
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            height: 150px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(42, 63, 84, 0.3);
        }

        .action-card i {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }
    </style>
</head>

<body class="nav-md">
    <div class="container body">
        <div class="main_container">
            <!-- SIDEBAR -->
            <div class="col-md-3 left_col">
                <div class="left_col scroll-view">
                    <div class="navbar nav_title" style="border: 0; display: flex; align-items: center; padding: 10px;">
                        <img src="img/logo.png" alt="Logo RANSA" style="height: 40px; margin-right: 10px;">
                    </div>
                    <div class="clearfix"></div>

                    <!-- Información del cliente -->
                    <div class="user-info">
                        <span>Bienvenido,</span>
                        <h4><?php echo $_SESSION['usuario_nombre']; ?></h4>
                        <div class="user-almacen">
                            <i class="fa fa-store"></i> <?php echo $_SESSION['usuario_cliente']; ?> - <?php echo $_SESSION['usuario_tienda']; ?>
                        </div>
                    </div>
                    <br />

                    <!-- MENU CLIENTE -->
                    <div id="sidebar-menu" class="main_menu_side hidden-print main_menu">
                        <div class="menu_section">
                            <h3>Mi Portal</h3>
                            <ul class="nav side-menu">
                                <li>
                                    <a href="cliente_dashboard.php"><i class="fa fa-tachometer"></i> Dashboard</a>
                                </li>
                                <li>
                                    <a href="cliente_tickets.php"><i class="fa fa-ticket"></i> Mis Tickets</a>
                                </li>
                                <li>
                                    <a href="cliente_reportes.php"><i class="fa fa-chart-bar"></i> Reportes</a>
                                </li>
                                <li>
                                    <a href="cliente_inventario.php"><i class="fa fa-boxes"></i> Inventario</a>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- FOOTER SIDEBAR -->
                    <div class="sidebar-footer hidden-small">
                        <a title="Salir" href="logout.php"><span class="glyphicon glyphicon-off"></span></a>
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
                            <i class="fa fa-user-circle"></i> <?php echo $_SESSION['usuario_cliente']; ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- CONTENIDO PRINCIPAL -->
            <div class="right_col" role="main">
                <div class="clearfix"></div>

                <!-- Bienvenida -->
                <div class="welcome-container">
                    <h1>Bienvenido a tu Portal</h1>
                    <p class="lead"><?php echo $_SESSION['usuario_cliente']; ?> - <?php echo $_SESSION['usuario_tienda']; ?></p>
                </div>

                <!-- Información del cliente -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="client-info-card">
                            <h3><i class="fa fa-info-circle"></i> Información de tu Cuenta</h3>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Nombre:</strong> <?php echo $_SESSION['usuario_nombre']; ?></p>
                                    <p><strong>Correo:</strong> <?php echo $_SESSION['usuario_correo']; ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Cliente:</strong> <?php echo $_SESSION['usuario_cliente']; ?></p>
                                    <p><strong>Tienda:</strong> <?php echo $_SESSION['usuario_tienda']; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Acciones rápidas -->
                <div class="row quick-actions">
                    <div class="col-md-3 col-sm-6 mb-4">
                        <div class="action-card" onclick="window.location.href='cliente_tickets.php'">
                            <i class="fa fa-ticket"></i>
                            <h4>Mis Tickets</h4>
                            <p>Gestionar solicitudes</p>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-4">
                        <div class="action-card" onclick="window.location.href='cliente_reportes.php'">
                            <i class="fa fa-chart-bar"></i>
                            <h4>Reportes</h4>
                            <p>Ver estadísticas</p>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-4">
                        <div class="action-card" onclick="window.location.href='cliente_inventario.php'">
                            <i class="fa fa-boxes"></i>
                            <h4>Inventario</h4>
                            <p>Consultar stock</p>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-4">
                        <div class="action-card" onclick="window.location.href='cliente_perfil.php'">
                            <i class="fa fa-user-cog"></i>
                            <h4>Mi Perfil</h4>
                            <p>Configuración</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FOOTER -->
            <footer>
                <div class="pull-right">
                    <i class="fa fa-handshake"></i> Portal Cliente - Copyright © 2025 RANSA Kardex-Pallet. All rights reserved.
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
</body>
</html>