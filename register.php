<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registro - Portal de Tickets</title>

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
            margin: 0;
            padding: 0;
            background: 
                linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)),
                url('img/imglogin.jpg') center/cover no-repeat fixed;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .register-container {
            max-width: 700px;
            width: 90%;
            padding: 40px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
            margin: 30px auto;
        }

        .register-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #2A3F54, #1E2E3F);
        }

        .register-title {
            text-align: center;
            margin-bottom: 30px;
            color: #2A3F54;
            font-weight: 700;
            font-size: 1.8rem;
            text-shadow: 0 1px 2px rgba(0,0,0,0.1);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2A3F54;
            font-weight: 600;
            font-size: 0.95rem;
        }

        .form-control {
            height: 45px;
            border-radius: 8px;
            border: 2px solid #e1e5e9;
            padding: 0 15px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #fff;
        }

        .form-control:focus {
            border-color: #2A3F54;
            box-shadow: 0 0 0 3px rgba(42, 63, 84, 0.1);
            outline: none;
        }

        .btn-register {
            background: linear-gradient(135deg, #2A3F54, #1E2E3F);
            color: white;
            padding: 14px 30px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1.1rem;
            width: 100%;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 20px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-register:hover {
            background: linear-gradient(135deg, #1E2E3F, #2A3F54);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(42, 63, 84, 0.3);
        }

        .btn-register:active {
            transform: translateY(0);
        }

        .login-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e1e5e9;
        }

        .login-link a {
            color: #2A3F54;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .login-link a:hover {
            color: #1E2E3F;
            text-decoration: underline;
        }

        .conditional-field {
            display: none;
        }

        .required-field::after {
            content: " *";
            color: red;
        }

        .alert {
            border-radius: 8px;
            border: none;
            padding: 15px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-success {
            background: rgba(40, 167, 69, 0.1);
            color: #28a745;
            border-left: 4px solid #28a745;
        }

        .alert-danger {
            background: rgba(220, 53, 69, 0.1);
            color: #dc3545;
            border-left: 4px solid #dc3545;
        }

        .form-text {
            margin-top: 5px;
            font-size: 0.875rem;
        }

        .password-toggle {
            position: absolute;
            right: 15px;
            top: 38px;
            background: none;
            border: none;
            color: #6c757d;
            cursor: pointer;
        }

        .password-toggle:hover {
            color: #2A3F54;
        }

        .password-field {
            position: relative;
        }

        /* Efectos de animación */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .register-container {
            animation: fadeIn 0.6s ease-out;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .register-container {
                margin: 20px;
                padding: 30px 20px;
            }
            
            .register-title {
                font-size: 1.5rem;
            }
        }

        .row {
            margin: 0 -10px;
        }

        .col-md-6 {
            padding: 0 10px;
        }
    </style>
</head>

<body>
    <div class="register-container">
        <h2 class="register-title">REGISTRO DE USUARIO</h2>
        
        <?php
// Procesar el formulario cuando se envía
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $host = 'Jorgeserver.database.windows.net';
    $dbname = 'DPL';
    $username = 'Jmmc';
    $password = 'ChaosSoldier01';
    $puerto = 1433;
    $schema = 'externos';
    $table = 'UsuariosKardexPallets';
    
    try {
        // Conexión a la base de datos
        $conn = new PDO("sqlsrv:Server=$host,$puerto;Database=$dbname", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Obtener datos del formulario
        $nombre = $_POST['fullName'];
        $correo = $_POST['email'];
        $contrasena = $_POST['password'];
        $tipoUsuario = $_POST['userType'];
        
        // Determinar cliente, tienda y almacén según el tipo de usuario
        if ($tipoUsuario == 'ransa') {
            $cliente = 'RANSA';
            $tienda = 'N/A';
            $almacen = $_POST['warehouse'];
        } else {
            $cliente = $_POST['client'];
            $tienda = $_POST['store'];
            $almacen = 'N/A';
        }
        
        // 🔐 Encriptar contraseña correctamente
        $contrasenaHash = password_hash($contrasena, PASSWORD_DEFAULT);
        
        // ✅ Insertar en la base de datos SIN CONVERT()
        $sql = "INSERT INTO $schema.$table (Nombre, Correo, Cliente, Tienda, Almacen, Contrasena, FechaRegistro) 
                VALUES (?, ?, ?, ?, ?, ?, GETDATE())";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([$nombre, $correo, $cliente, $tienda, $almacen, $contrasenaHash]);
        
        echo '<div class="alert alert-success">Registro exitoso. Se ha enviado un correo de confirmación.</div>';
        
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            echo '<div class="alert alert-danger">El correo electrónico ya está registrado.</div>';
        } else {
            echo '<div class="alert alert-danger">Error en el registro: ' . $e->getMessage() . '</div>';
        }
    }
}
?>

        
        <form id="registerForm" method="POST" action="">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="required-field">Tipo de Usuario</label>
                        <select class="form-control" id="userType" name="userType" required>
                            <option value="">Seleccione un tipo</option>
                            <option value="cliente">Cliente</option>
                            <option value="ransa">Personal Ransa</option>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="required-field">Nombre Completo</label>
                        <input type="text" class="form-control" id="fullName" name="fullName" required placeholder="Ingresa tu nombre completo">
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="required-field">Correo Electrónico</label>
                <input type="email" class="form-control" id="email" name="email" required placeholder="usuario@ejemplo.com">
                <small id="emailHelp" class="form-text text-muted">
                    Para usuarios Ransa, el correo debe terminar en @ransa.net
                </small>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group password-field">
                        <label class="required-field">Contraseña</label>
                        <input type="password" class="form-control" id="password" name="password" required placeholder="Crea una contraseña">
                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                            <i class="fa fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group password-field">
                        <label class="required-field">Confirmar Contraseña</label>
                        <input type="password" class="form-control" id="confirmPassword" name="confirmPassword" required placeholder="Confirma tu contraseña">
                        <button type="button" class="password-toggle" onclick="togglePassword('confirmPassword')">
                            <i class="fa fa-eye"></i>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Campos condicionales para Personal Ransa -->
            <div id="ransaFields" class="conditional-field">
                <div class="form-group">
                    <label class="required-field">Almacén</label>
                    <select class="form-control" id="warehouse" name="warehouse">
                        <option value="">Seleccione un almacén</option>
                        <option value="Almacén Illimani">Almacén Illimani</option>
                        <option value="Almacén Toborochi">Almacén Toborochi</option>
                        <option value="Almacén Tunari">Almacén Tunari</option>
                    </select>
                </div>
            </div>
            
            <!-- Campos condicionales para Cliente -->
            <div id="clientFields" class="conditional-field">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="required-field">Cliente</label>
                            <select class="form-control" id="client" name="client">
                                <option value="">Seleccione un cliente</option>
                                <option value="Tiendas 3B">Tiendas 3B</option>
                                <option value="Colombina">Colombina</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="form-group" id="tiendaField">
                            <label class="required-field">Tienda</label>
                            <select class="form-control" id="store" name="store">
                                <option value="">Seleccione una tienda</option>
                                <!-- Las opciones de tienda se cargarán dinámicamente -->
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            
            <button type="submit" class="btn btn-register">
                <i class="fa fa-user-plus"></i> Registrarse
            </button>
        </form>
        
        <div class="login-link">
            ¿Ya tienes una cuenta? <a href="login.php">Inicia sesión aquí</a>
        </div>
    </div>

    <!-- SCRIPTS -->
    <script src="vendors/jquery/dist/jquery.min.js"></script>
    <script src="vendors/bootstrap/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Generar opciones de tienda (1-50)
        function cargarOpcionesTienda() {
            const storeSelect = document.getElementById('store');
            storeSelect.innerHTML = '<option value="">Seleccione una tienda</option>';
            
            for (let i = 1; i <= 50; i++) {
                const option = document.createElement('option');
                option.value = `Tienda ${i}`;
                option.textContent = `Tienda ${i}`;
                storeSelect.appendChild(option);
            }
        }
        
        // Mostrar/ocultar campos según el tipo de usuario
        function toggleUserTypeFields() {
            const userType = document.getElementById('userType').value;
            const ransaFields = document.getElementById('ransaFields');
            const clientFields = document.getElementById('clientFields');
            const tiendaField = document.getElementById('tiendaField');
            
            // Ocultar todos los campos condicionales primero
            ransaFields.style.display = 'none';
            clientFields.style.display = 'none';
            
            // Mostrar campos según el tipo de usuario
            if (userType === 'ransa') {
                ransaFields.style.display = 'block';
                tiendaField.style.display = 'none';
            } else if (userType === 'cliente') {
                clientFields.style.display = 'block';
                tiendaField.style.display = 'block';
            }
        }
        
        // Validar correo según el tipo de usuario
        function validarCorreo() {
            const userType = document.getElementById('userType').value;
            const email = document.getElementById('email').value;
            const emailHelp = document.getElementById('emailHelp');
            
            if (userType === 'ransa' && email) {
                if (!email.endsWith('@ransa.net')) {
                    emailHelp.textContent = 'Para usuarios Ransa, el correo debe terminar en @ransa.net';
                    emailHelp.style.color = 'red';
                    return false;
                } else {
                    emailHelp.textContent = 'Correo válido para usuario Ransa';
                    emailHelp.style.color = 'green';
                    return true;
                }
            } else if (userType === 'cliente' && email) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(email)) {
                    emailHelp.textContent = 'Por favor ingrese un correo electrónico válido';
                    emailHelp.style.color = 'red';
                    return false;
                } else {
                    emailHelp.textContent = 'Correo válido';
                    emailHelp.style.color = 'green';
                    return true;
                }
            }
            
            emailHelp.textContent = 'Para usuarios Ransa, el correo debe terminar en @ransa.net';
            emailHelp.style.color = 'gray';
            return false;
        }
        
        // Función para mostrar/ocultar contraseña
        function togglePassword(fieldId) {
            const passwordInput = document.getElementById(fieldId);
            const toggleButton = passwordInput.parentElement.querySelector('.password-toggle');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleButton.innerHTML = '<i class="fa fa-eye-slash"></i>';
            } else {
                passwordInput.type = 'password';
                toggleButton.innerHTML = '<i class="fa fa-eye"></i>';
            }
        }
        
        // Event listeners
        document.addEventListener('DOMContentLoaded', function() {
            // Cargar opciones de tienda
            cargarOpcionesTienda();
            
            // Eventos para mostrar/ocultar campos según el tipo de usuario
            document.getElementById('userType').addEventListener('change', function() {
                toggleUserTypeFields();
                validarCorreo();
            });
            
            // Evento para validar correo mientras se escribe
            document.getElementById('email').addEventListener('input', validarCorreo);
            
            // Validar contraseñas coincidentes
            document.getElementById('confirmPassword').addEventListener('input', function() {
                const password = document.getElementById('password').value;
                const confirmPassword = this.value;
                
                if (password !== confirmPassword && confirmPassword !== '') {
                    this.style.borderColor = 'red';
                } else {
                    this.style.borderColor = '#e1e5e9';
                }
            });
        });
    </script>
</body>
</html>