<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}

$sql = "SELECT h.id_mod, h.accion, h.detalle, h.fecha_mod, p.codigo, p.nombre_prod, u.nombre_usu
        FROM Historial_Modificacion h
        INNER JOIN Producto p ON h.id_prod = p.id_prod
        INNER JOIN Usuario u ON h.id_usuario = u.id_usuario
        ORDER BY h.id_mod DESC";
$modificaciones = $pdo->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Modificaciones - TecnoStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark mb-4">
        <div class="container">
            <a href="index.php" class="navbar-brand">TecnoStock</a>
            <div class="d-flex align-items-center gap-3 text-white">
                <span>Hola, <?= htmlspecialchars($_SESSION['nombre_usu']) ?></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0">Historial de Modificaciones</h4>
            <div class="d-flex gap-2">
                <a href="movimientos.php" class="btn btn-outline-dark btn-sm">Movimientos de stock</a>
                <a href="index.php" class="btn btn-secondary btn-sm">Volver al inventario</a>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Fecha</th>
                            <th>Producto</th>
                            <th>Acción</th>
                            <th>Detalle del cambio</th>
                            <th>Usuario</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($modificaciones as $m): ?>
                            <?php $esEdicion = strtoupper((string)$m['accion']) === 'EDICION'; ?>
                            <tr>
                                <td><?= (int)$m['id_mod'] ?></td>
                                <td><?= htmlspecialchars((string)$m['fecha_mod']) ?></td>
                                <td><?= htmlspecialchars($m['codigo'] . ' - ' . $m['nombre_prod']) ?></td>
                                <td>
                                    <span class="badge <?= $esEdicion ? 'bg-primary' : 'bg-secondary' ?>">
                                        <?= htmlspecialchars($m['accion']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($m['detalle']) ?></td>
                                <td><?= htmlspecialchars($m['nombre_usu']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>