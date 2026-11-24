<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}

$sql = "SELECT m.*, p.codigo, p.nombre_prod, u.nombre_usu
        FROM Movimiento m
        INNER JOIN Producto p ON m.id_prod = p.id_prod
        INNER JOIN Usuario u ON m.id_usuario = u.id_usuario
        ORDER BY m.id_movimiento DESC";
$movimientos = $pdo->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Movimientos - TecnoStock</title>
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
            <h4 class="mb-0">Historial de Movimientos de Stock</h4>
            <div class="d-flex gap-2">
                <a href="registrar_movimiento.php" class="btn btn-success btn-sm">Registrar movimiento</a>
                <a href="index.php" class="btn btn-secondary btn-sm">Volver al inventario</a>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Producto</th>
                            <th>Tipo</th>
                            <th>Cantidad</th>
                            <th>Observación</th>
                            <th>Usuario</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($movimientos as $mov): ?>
                            <?php $esEntrada = strtoupper((string)($mov['tipo'] ?? $mov['tipo_mov'] ?? '')) === 'ENTRADA'; ?>
                            <tr>
                                <td><?= htmlspecialchars($mov['codigo'] . ' - ' . $mov['nombre_prod']) ?></td>
                                <td>
                                    <span class="badge <?= $esEntrada ? 'bg-success' : 'bg-warning text-dark' ?>">
                                        <?= htmlspecialchars((string)($mov['tipo'] ?? $mov['tipo_mov'] ?? '')) ?>
                                    </span>
                                </td>
                                <td><?= (int)($mov['cantidad'] ?? 0) ?></td>
                                <td><?= htmlspecialchars((string)($mov['observacion'] ?? '')) ?></td>
                                <td><?= htmlspecialchars((string)($mov['nombre_usu'] ?? '')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>