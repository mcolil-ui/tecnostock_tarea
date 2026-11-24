<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}

$categorias = $pdo->query("SELECT id_categoria, nombre_cat FROM Categoria ORDER BY nombre_cat ASC")->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo       = trim($_POST['codigo'] ?? '');
    $nombre_prod  = trim($_POST['nombre_prod'] ?? '');
    $id_categoria = (int)($_POST['id_categoria'] ?? 0);
    $precio       = $_POST['precio'] ?? '';
    $stock_actual = $_POST['stock_actual'] ?? '';
    $stock_minimo = $_POST['stock_minimo'] ?? '';

    if ($codigo === '' || $nombre_prod === '' || $id_categoria <= 0) {
        $error = 'Completa el código, nombre del producto y categoría.';
    } elseif (!is_numeric($precio) || (float)$precio < 0) {
        $error = 'El precio debe ser un número válido igual o mayor a 0.';
    } elseif (filter_var($stock_actual, FILTER_VALIDATE_INT) === false || (int)$stock_actual < 0) {
        $error = 'El stock actual debe ser un número entero igual o mayor a 0.';
    } elseif (filter_var($stock_minimo, FILTER_VALIDATE_INT) === false || (int)$stock_minimo < 0) {
        $error = 'El stock mínimo debe ser un número entero igual o mayor a 0.';
    } else {
        try {
            $sql = "INSERT INTO Producto (codigo, nombre_prod, id_categoria, precio, stock_actual, stock_minimo, estado_prod)
                    VALUES (:codigo, :nombre_prod, :id_categoria, :precio, :stock_actual, :stock_minimo, 1)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':codigo'       => $codigo,
                ':nombre_prod'  => $nombre_prod,
                ':id_categoria' => $id_categoria,
                ':precio'       => (float)$precio,
                ':stock_actual' => (int)$stock_actual,
                ':stock_minimo' => (int)$stock_minimo,
            ]);

            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = 'Ese código de producto ya existe en el inventario.';
            } else {
                $error = 'Error al guardar el producto: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo Producto - TecnoStock</title>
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
                        <h4 class="mb-3">Registrar Nuevo Producto</h4>

                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Código</label>
                                    <input type="text" name="codigo" class="form-control" required>
                                </div>
                                <div class="col-md-8 mb-3">
                                    <label class="form-label">Nombre del producto</label>
                                    <input type="text" name="nombre_prod" class="form-control" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Categoría</label>
                                <select name="id_categoria" class="form-select" required>
                                    <option value="">Selecciona una categoría...</option>
                                    <?php foreach ($categorias as $cat): ?>
                                        <option value="<?= (int)$cat['id_categoria'] ?>">
                                            <?= htmlspecialchars($cat['nombre_cat']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Precio</label>
                                    <input type="number" step="0.01" min="0" name="precio" class="form-control" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Stock actual</label>
                                    <input type="number" min="0" name="stock_actual" class="form-control" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Stock mínimo</label>
                                    <input type="number" min="0" name="stock_minimo" class="form-control" required>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2 mt-3">
                                <a href="index.php" class="btn btn-secondary">Cancelar</a>
                                <button type="submit" class="btn btn-primary">Guardar producto</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>