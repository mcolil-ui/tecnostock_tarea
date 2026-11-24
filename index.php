<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}

$buscar       = trim($_GET['buscar'] ?? '');
$id_categoria = (int)($_GET['id_categoria'] ?? 0);

$categorias = $pdo->query("SELECT id_categoria, nombre_cat FROM Categoria ORDER BY nombre_cat ASC")->fetchAll();

$sql = "SELECT p.id_prod, p.codigo, p.nombre_prod, p.precio, p.stock_actual, p.stock_minimo, p.estado_prod, c.nombre_cat
        FROM Producto p
        INNER JOIN Categoria c ON p.id_categoria = c.id_categoria
        WHERE p.estado_prod = 1";
$params = [];

if ($buscar !== '') {
    $sql .= " AND (p.codigo LIKE :buscar_cod OR p.nombre_prod LIKE :buscar_nom)";
    $params[':buscar_cod'] = '%' . $buscar . '%';
    $params[':buscar_nom'] = '%' . $buscar . '%';
}

if ($id_categoria > 0) {
    $sql .= " AND p.id_categoria = :id_categoria";
    $params[':id_categoria'] = $id_categoria;
}

$sql .= " ORDER BY p.id_prod ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$productos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario - TecnoStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark mb-4">
        <div class="container">
            <span class="navbar-brand">TecnoStock</span>
            <div class="d-flex align-items-center gap-3 text-white">
                <span>Hola, <?= htmlspecialchars($_SESSION['nombre_usu']) ?></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0">Listado de Productos</h4>
            <div class="d-flex gap-2">
                <a href="movimientos.php" class="btn btn-outline-dark btn-sm">Movimientos</a>
                <a href="historial_modificaciones.php" class="btn btn-outline-secondary btn-sm">Modificaciones</a>
                <a href="registrar_movimiento.php" class="btn btn-success btn-sm">Registrar movimiento</a>
                <a href="crear_producto.php" class="btn btn-primary btn-sm">+ Nuevo producto</a>
            </div>
        </div>
        <form method="GET" action="index.php" class="row g-2 mb-3">
            <div class="col-md-5">
                <input type="text" name="buscar" class="form-control form-control-sm"
                    placeholder="Buscar por código o nombre..." value="<?= htmlspecialchars($buscar) ?>">
            </div>
            <div class="col-md-4">
                <select name="id_categoria" class="form-select form-select-sm">
                    <option value="0">Todas las categorías</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= (int)$cat['id_categoria'] ?>" <?= $id_categoria === (int)$cat['id_categoria'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['nombre_cat']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-dark btn-sm w-100">Buscar</button>
                <a href="index.php" class="btn btn-outline-secondary btn-sm">Limpiar</a>
            </div>
        </form>
        <div class="card shadow-sm">
            <div class="card-body table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Código</th>
                            <th>Producto</th>
                            <th>Categoría</th>
                            <th>Precio</th>
                            <th>Stock Actual</th>
                            <th>Stock Mínimo</th>
                            <th>Estado Stock</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($productos as $prod): ?>
                            <?php $stockBajo = (int)$prod['stock_actual'] < (int)$prod['stock_minimo']; ?>
                            <tr class="<?= $stockBajo ? 'table-warning' : '' ?>">
                                <td><?= htmlspecialchars($prod['codigo']) ?></td>
                                <td><?= htmlspecialchars($prod['nombre_prod']) ?></td>
                                <td><?= htmlspecialchars($prod['nombre_cat']) ?></td>
                                <td>$<?= number_format((float)$prod['precio'], 0, ',', '.') ?></td>
                                <td><strong><?= (int)$prod['stock_actual'] ?></strong></td>
                                <td><?= (int)$prod['stock_minimo'] ?></td>
                                <td>
                                    <?php if ($stockBajo): ?>
                                        <span class="badge bg-danger">Stock bajo</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Normal</span>
                                    <?php endif; ?>
                                <td>
                                    <?php if ($stockBajo): ?>
                                        <span class="badge bg-danger">Stock bajo</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Normal</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="editar_producto.php?id=<?= (int)$prod['id_prod'] ?>" class="btn btn-outline-primary btn-sm">Editar</a>
                                    <form method="POST" action="desactivar_producto.php" onsubmit="return confirm('¿Desactivar este producto?');" class="d-inline">
                                        <input type="hidden" name="id_prod" value="<?= (int)$prod['id_prod'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Quitar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>