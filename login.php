<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $clave  = $_POST['clave'] ?? '';

    if ($correo === '' || $clave === '') {
        $error = 'Debes ingresar tu correo y contraseña.';
    } else {
        $sql = "SELECT id_usuario, nombre_usu, correo, clave, estado_usu
                FROM Usuario
                WHERE correo = :correo
                LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':correo' => $correo]);
        $usuario = $stmt->fetch();

        if (!$usuario) {
            $error = 'Correo o contraseña incorrectos.';
        } elseif ((int)$usuario['estado_usu'] !== 1) {
            $error = 'Este usuario está inactivo.';
        } elseif (!password_verify($clave, $usuario['clave']) && $clave !== $usuario['clave']) {
            // Acepta hash con password_hash() y también clave de prueba inicial si aún no la has hasheado
            $error = 'Correo o contraseña incorrectos.';
        } else {
            session_regenerate_id(true);
            $_SESSION['id_usuario'] = $usuario['id_usuario'];
            $_SESSION['nombre_usu'] = $usuario['nombre_usu'];
            $_SESSION['correo']     = $usuario['correo'];

            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - TecnoStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h4 class="mb-3 text-center">TecnoStock</h4>
                        <p class="text-muted small text-center mb-4">Inicia sesión para gestionar el inventario</p>

                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">Correo electrónico</label>
                                <input type="email" name="correo" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Contraseña</label>
                                <input type="password" name="clave" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Ingresar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>