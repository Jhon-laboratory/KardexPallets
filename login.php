<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// SOLO redirigir si ya está logueado Y tiene una sesión válida
if (isset($_SESSION['usuario']) && isset($_SESSION['usuario_id'])) {
    // Redirigir según el tipo de cliente
    if ($_SESSION['cliente'] == 'RANSA') {
        header("Location: ransa_main.php");
    } else {
        header("Location: cliente_main.php");
    }
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $host = 'Jorgeserver.database.windows.net';
    $dbname = 'DPL';
    $username = 'Jmmc';
    $password = 'ChaosSoldier01';
    $puerto = 1433;
    $schema = 'externos';
    $table = 'UsuariosKardexPallets';

    try {
        $conn = new PDO("sqlsrv:Server=$host,$puerto;Database=$dbname", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $correo = trim($_POST['email']);
        $contrasena = trim($_POST['password']);

        $sql = "SELECT * FROM $schema.$table WHERE Correo = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$correo]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($usuario) {
            // Manejar el campo VARBINARY
            $contrasena_bd = $usuario['Contrasena'];
            
            // Si es un resource, convertirlo a string
            if (is_resource($contrasena_bd)) {
                $contrasena_bd = stream_get_contents($contrasena_bd);
            }
            
            // Verificar contraseña
            $login_exitoso = false;
            
            if (password_verify($contrasena, $contrasena_bd)) {
                $login_exitoso = true;
            } elseif ($contrasena === $contrasena_bd) {
                $login_exitoso = true;
            }
            
            if ($login_exitoso) {
                $_SESSION['usuario_id'] = $usuario['ID'];
                $_SESSION['usuario'] = $usuario['Nombre'];
                $_SESSION['correo'] = $usuario['Correo'];
                $_SESSION['cliente'] = $usuario['Cliente'];
                $_SESSION['tienda'] = $usuario['Tienda'];
                $_SESSION['almacen'] = $usuario['Almacen'];

                // DEBUG: Verificar que la sesión se creó correctamente
                error_log("Sesión creada para: " . $_SESSION['usuario'] . " - Cliente: " . $_SESSION['cliente']);
                
                // Redirigir según el tipo de cliente
                if ($_SESSION['cliente'] == 'RANSA') {
                    header("Location: ransa_main.php");
                } else {
                    header("Location: cliente_main.php");
                }
                exit;
            } else {
                $error = "❌ Contraseña incorrecta.";
            }
        } else {
            $error = "⚠️ Usuario no encontrado.";
        }
    } catch (PDOException $e) {
        $error = "Error de conexión: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Inicio de Sesión - Portal Kardex Pallets</title>
    <link href="vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet">
    <link href="build/css/custom.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), 
                        url('img/imglogin.jpg') center/cover no-repeat fixed;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
        }
        .login-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 40px;
            width: 400px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
            animation: fadeIn 0.6s ease-out;
        }
        .login-title {
            text-align: center;
            margin-bottom: 30px;
            color: #2A3F54;
            font-weight: 700;
            font-size: 1.8rem;
        }
        .btn-login {
            background: linear-gradient(135deg, #2A3F54, #1E2E3F);
            color: white;
            border: none;
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            font-weight: 600;
            transition: 0.3s;
        }
        .btn-login:hover {
            background: linear-gradient(135deg, #1E2E3F, #2A3F54);
            box-shadow: 0 5px 15px rgba(42, 63, 84, 0.3);
            transform: translateY(-2px);
        }
        .alert {
            border-radius: 8px;
            border: none;
            padding: 15px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .alert-danger {
            background: rgba(220, 53, 69, 0.1);
            color: #dc3545;
            border-left: 4px solid #dc3545;
        }
        @keyframes fadeIn {
            from {opacity: 0; transform: translateY(20px);}
            to {opacity: 1; transform: translateY(0);}
        }
        a {
            color: #2A3F54;
            text-decoration: none;
            font-weight: 600;
        }
        a:hover {
            text-decoration: underline;
        }
        .form-control {
            border-radius: 8px;
            border: 2px solid #e1e5e9;
            padding: 12px 15px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #2A3F54;
            box-shadow: 0 0 0 3px rgba(42, 63, 84, 0.1);
        }
        .logo-container {
            text-align: center;
            margin-bottom: 20px;
        }
        .logo-container img {
            max-width: 150px;
            height: auto;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo-container">
            <img src="img/logo.png" alt="Logo RANSA">
        </div>
        
        <h2 class="login-title">INICIO DE SESIÓN</h2>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Correo Electrónico</label>
                <input type="email" class="form-control" name="email" required placeholder="usuario@ejemplo.com" 
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>
            <div class="form-group">
                <label>Contraseña</label>
                <input type="password" class="form-control" name="password" required placeholder="Tu contraseña">
            </div>
            <button type="submit" class="btn btn-login">
                <i class="fa fa-sign-in"></i> Iniciar Sesión
            </button>
        </form>

        <div class="text-center mt-3">
            ¿No tienes cuenta? <a href="register.php">Regístrate aquí</a>
        </div>
    </div>

    <script>
        // Efecto de enfoque en los inputs
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('.form-control');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.style.borderColor = '#2A3F54';
                    this.style.boxShadow = '0 0 0 3px rgba(42, 63, 84, 0.1)';
                });
                
                input.addEventListener('blur', function() {
                    this.style.borderColor = '#e1e5e9';
                    this.style.boxShadow = 'none';
                });
            });
        });
    </script>
</body>
</html>