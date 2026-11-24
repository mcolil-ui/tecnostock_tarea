<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}

$id_prod = (int)($_GET['id'] ?? $_POST['id_prod'] ?? 0);
if ($id_prod <= 0) {
    header('Location: index.php');
    exit;
}

$categorias = $pdo->query("SELECT id_categoria, nombre_cat FROM Categoria ORDER BY nombre_cat ASC")->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre_prod  = trim($_POST['nombre_prod'] ?? '');
    $descripcion  = trim($_POST['descripcion'] ?? '');
    $id_categoria = (int)($_POST['id_categoria'] ?? 0);
    $precio       = $_POST['precio'] ?? '';
    $stock_actual = $_POST['stock_actual'] ?? '';
    $stock_minimo = $_POST['stock_minimo'] ?? '';

    if ($nombre_prod === '' || $id_categoria <= 0) {
        $error = 'El nombre y la categoría son obligatorios.';
    } elseif (!is_numeric($precio) || (float)$precio < 0) {
        $error = 'El precio debe ser un número mayor o igual a 0.';
    } elseif (filter_var($stock_actual, FILTER_VALIDATE_INT) === false || (int)$stock_actual < 0) {
        $error = 'El stock actual debe ser un entero mayor o igual a 0.';
    } elseif (filter_var($stock_minimo, FILTER_VALIDATE_INT) === false || (int)$stock_minimo < 0) {
        $error = 'El stock mínimo debe ser un entero mayor o igual a 0.';
    } else {
        $stmtActual = $pdo->prepare(
            "SELECT p.*, c.nombre_cat
             FROM Producto p
             INNER JOIN Categoria c ON p.id_categoria = c.id_categoria
             WHERE p.id_prod = :id_prod"
        );
        $stmtActual->execute([':id_prod' => $id_prod]);
        $actual = $stmtActual->fetch();

        $nuevoPrecio      = (float)$precio;
        $nuevoStockActual = (int)$stock_actual;
        $nuevoStockMinimo = (int)$stock_minimo;
        $nuevaDesc        = $descripcion !== '' ? $descripcion : null;

        $cambios = [];
        if ((string)$actual['nombre_prod'] !== $nombre_prod) {
            $cambios[] = "Nombre: '{$actual['nombre_prod']}' -> '{$nombre_prod}'";
        }
        if ((string)($actual['descripcion'] ?? '') !== (string)($nuevaDesc ?? '')) {
            $cambios[] = "Descripción actualizada";
        }
        if ((int)$actual['id_categoria'] !== $id_categoria) {
            $cambios[] = "Categoría ID: {$actual['id_categoria']} -> {$id_categoria}";
        }
        if ((float)$actual['precio'] !== $nuevoPrecio) {
            $cambios[] = "Precio: {$actual['precio']} -> {$nuevoPrecio}";
        }
        if ((int)$actual['stock_actual'] !== $nuevoStockActual) {
            $cambios[] = "Stock actual: {$actual['stock_actual']} -> {$nuevoStockActual}";
        }
        if ((int)$actual['stock_minimo'] !== $nuevoStockMinimo) {
            $cambios[] = "Stock mínimo: {$actual['stock_minimo']} -> {$nuevoStockMinimo}";
        }

        $pdo->beginTransaction();

        $sqlUpd = "UPDATE Producto
                   SET nombre_prod = :nombre_prod,
                       descripcion = :descripcion,
                       id_categoria = :id_categoria,
                       precio = :precio,
                       stock_actual = :stock_actual,
                       stock_minimo = :stock_minimo
                   WHERE id_prod = :id_prod";
        $stmtUpd = $pdo->prepare($sqlUpd);
        $stmtUpd->execute([
            ':nombre_prod'  => $nombre_prod,
            ':descripcion'  => $nuevaDesc,
            ':id_categoria' => $id_categoria,
            ':precio'       => $nuevoPrecio,
            ':stock_actual' => $nuevoStockActual,
            ':stock_minimo' => $nuevoStockMinimo,
            ':id_prod'      => $id_prod,
        ]);

        if (!empty($cambios)) {
            $stmtHist = $pdo->prepare(
                "INSERT INTO Historial_Modificacion (id_prod, id_usuario, accion, detalle)
                 VALUES (:id_prod, :id_usuario, :accion, :detalle)"
            );
            $stmtHist->execute([
                ':id_prod'    => $id_prod,
                ':id_usuario' => (int)$_SESSION['id_usuario'],
                ':accion'     => 'EDICION',
                ':detalle'    => implode(' | ', $cambios),
            ]);
        }

        $pdo->commit();

        header('Location: index.php');
        exit;
    }
        $sqlUpd = "UPDATE Producto
                   SET nombre_prod = :nombre_prod,
                       descripcion = :descripcion,
                       id_categoria = :id_categoria,
                       precio = :precio,
                       stock_actual = :stock_actual,
                       stock_minimo = :stock_minimo
                   WHERE id_prod = :id_prod";
        $stmtUpd = $pdo->prepare($sqlUpd);
        $stmtUpd->execute([
            ':nombre_prod'  => $nombre_prod,
            ':descripcion'  => $descripcion !== '' ? $descripcion : null,
            ':id_categoria' => $id_categoria,
            ':precio'       => (float)$precio,
            ':stock_actual' => (int)$stock_actual,
            ':stock_minimo' => (int)$stock_minimo,
            ':id_prod'      => $id_prod,
        ]);

        header('Location: index.php');
        exit;
    }

$stmtProd = $pdo->prepare("SELECT * FROM Producto WHERE id_prod = :id_prod");
$stmtProd->execute([':id_prod' => $id_prod]);
$producto = $stmtProd->fetch();

if (!$producto) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Producto - TecnoStock</title>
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
        <div class="row justify-content-center">
            <div class="col-md-7">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h4 class="mb-3">Modificar Producto (<?= htmlspecialchars($producto['codigo']) ?>)</h4>

                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <input type="hidden" name="id_prod" value="<?= (int)$producto['id_prod'] ?>">

                            <div class="mb-3">
                                <label class="form-label">Nombre del producto</label>
                                <input type="text" name="nombre_prod" class="form-control"
                                       value="<?= htmlspecialchars($producto['nombre_prod']) ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Descripción</label>
                                <textarea name="descripcion" rows="2" class="form-control"><?= htmlspecialchars($producto['descripcion'] ?? '') ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Categoría</label>
                                <select name="id_categoria" class="form-select" required>
                                    <?php foreach ($categorias as $cat): ?>
                                        <option value="<?= (int)$cat['id_categoria'] ?>"
                                            <?= (int)$producto['id_categoria'] === (int)$cat['id_categoria'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat['nombre_cat']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Precio</label>
                                    <input type="number" step="0.01" min="0" name="precio" class="form-control"
                                           value="<?= htmlspecialchars((string)$producto['precio']) ?>" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Stock actual</label>
                                    <input type="number" min="0" name="stock_actual" class="form-control"
                                           value="<?= (int)$producto['stock_actual'] ?>" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Stock mínimo</label>
                                    <input type="number" min="0" name="stock_minimo" class="form-control"
                                           value="<?= (int)$producto['stock_minimo'] ?>" required>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2 mt-3">
                                <a href="index.php" class="btn btn-secondary">Cancelar</a>
                                <button type="submit" class="btn btn-primary">Guardar cambios</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>