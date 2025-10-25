<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario']) || !isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portal Principal - RANSA</title>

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
            background: linear-gradient(rgba(255, 255, 255, 0.8), rgba(255, 255, 255, 0.8)), 
                        url('img/imglogin.jpg') center/cover no-repeat fixed;
            min-height: 100vh;
        }

        .client-cards-container {
            padding: 40px 20px;
        }

        .client-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: none;
            overflow: hidden;
            margin-bottom: 30px;
        }

        .client-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        .client-card-header {
            background: linear-gradient(135deg,rgba(0, 154, 64, 0.6),rgba(0, 154, 63, 1));
            color: white;
            padding: 20px;
            text-align: center;
            border-bottom: none;
        }

        .client-card-header h4 {
            margin: 0;
            font-weight: 600;
            font-size: 1.4rem;
        }

        .client-card-body {
            padding: 30px;
            text-align: center;
        }

        .client-logo {
            max-width: 150px;
            height: 80px;
            object-fit: contain;
            margin-bottom: 20px;
        }

        .client-description {
            color: #666;
            font-size: 14px;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .btn-client {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-client:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
            color: white;
            text-decoration: none;
        }

        .welcome-section {
            text-align: center;
            margin-bottom: 50px;
            padding: 30px;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .welcome-title {
            color: rgba(0, 154, 63, 1);
            font-weight: 700;
            margin-bottom: 10px;
            font-size: 2.5rem;
        }

        .welcome-subtitle {
            color: #666;
            font-size: 1.2rem;
            margin-bottom: 20px;
        }

        .user-info {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 15px 25px;
            border-radius: 10px;
            display: inline-block;
            font-weight: 600;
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
        .client-indicator {
            background: rgba(0, 154, 63, 1);
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: inline-block;
        }

        .sidebar-footer {
            background: rgba(0, 154, 63, 1);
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
                font-size: 2rem;
            }

            .client-card {
                margin-bottom: 20px;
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
                        <a href="ransa_main.php" class="site_title">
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

            <!-- CONTENIDO PRINCIPAL CON TARJETAS DE CLIENTES -->
            <div class="right_col" role="main">
                <div class="client-cards-container">
                    <!-- Sección de Bienvenida -->
                    <div class="welcome-section">
                        <h1 class="welcome-title">¡Bienvenido al Portal de Kardex de Pallets - RANSA!</h1>
                        
                        <div class="user-info">
                            <i class="fa fa-user"></i> 
                            <span id="currentClient">Usuario - Almacén</span>
                        </div>
                    </div>

                    <!-- Tarjetas de Clientes -->
                    <div class="row">
                        <!-- Tarjeta Colombina -->
                        <div class="col-md-6">
                            <div class="client-card">
                                <div class="client-card-header">
                                    <h4>Tiendas 3B</h4>
                                </div>
                                <div class="client-card-body">
                                    <img src="img/3b-logo.png" alt="Colombina" class="client-logo">
                                    <p class="client-description">
                                        Sistema de gestión para operaciones de Colombina. 
                                        Accede a reportes, seguimiento de órdenes y control de tiempos.
                                    </p>
                                    <a href="cliente_select.php" class="btn-client">
                                        <i class="fa fa-arrow-right"></i> Acceder a Tiendas 3B
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Tarjeta Hipermaxi -->
                        <div class="col-md-6">
                            <div class="client-card">
                                <div class="client-card-header">
                                    <h4>HIPERMAXI</h4>
                                </div>
                                <div class="client-card-body">
                                    <img src="img/hiper.png" alt="Hipermaxi" class="client-logo">
                                    <p class="client-description">
                                        Plataforma especializada para la gestión de operaciones de Hipermaxi. 
                                        Control de inventarios y seguimiento logístico.
                                    </p>
                                    <a href="reporte1.html" class="btn-client">
                                        <i class="fa fa-arrow-right"></i> Acceder a Hipermaxi
                                    </a>
                                </div>
                            </div>
                        </div>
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
                nombre: 'Tiendas 3B',
                logo: 'img/3b-logo.png',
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
            
            // Mostrar información del usuario en el header
            document.getElementById('currentClient').textContent = usuario.nombre + ' - ' + usuario.almacen;

            // Cargar menús
            cargarMenuClientes();
            cargarMenuTiendas();

            // Inicializar tooltips de Bootstrap
            $('[data-toggle="tooltip"]').tooltip();
        });
    </script>
</body>
</html>