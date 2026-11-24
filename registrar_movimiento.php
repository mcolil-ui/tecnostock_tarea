<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}

$productos = $pdo->query("SELECT id_prod, codigo, nombre_prod, stock_actual FROM Producto ORDER BY nombre_prod ASC")->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_prod  = (int)($_POST['id_prod'] ?? 0);
    $tipo = $_POST['tipo'] ?? '';
    $cantidad = $_POST['cantidad'] ?? '';
    $observacion   = trim($_POST['observacion'] ?? '');

    if ($id_prod <= 0 || !in_array($tipo, ['ENTRADA', 'SALIDA'], true)) {
        $error = 'Selecciona un producto y un tipo de movimiento válido.';
    } elseif (filter_var($cantidad, FILTER_VALIDATE_INT) === false || (int)$cantidad <= 0) {
        $error = 'La cantidad debe ser un número entero mayor a 0.';
    } else {
        $cantidad = (int)$cantidad;

        try {
            $pdo->beginTransaction();

            $stmtProd = $pdo->prepare("SELECT stock_actual FROM Producto WHERE id_prod = :id_prod FOR UPDATE");
            $stmtProd->execute([':id_prod' => $id_prod]);
            $prod = $stmtProd->fetch();

            if (!$prod) {
                throw new Exception('El producto seleccionado no existe.');
            }

            $stockActual = (int)$prod['stock_actual'];
            $nuevoStock  = ($tipo === 'ENTRADA')
                ? $stockActual + $cantidad
                : $stockActual - $cantidad;

            if ($nuevoStock < 0) {
                throw new Exception("Stock insuficiente. Stock actual: {$stockActual}.");
            }

            $stmtMov = $pdo->prepare(
                "INSERT INTO Movimiento (id_prod, id_usuario, tipo, cantidad, observacion)
                 VALUES (:id_prod, :id_usuario, :tipo, :cantidad, :observacion)"
            );
            $stmtMov->execute([
                ':id_prod'    => $id_prod,
                ':id_usuario' => (int)$_SESSION['id_usuario'],
                ':tipo'   => $tipo,
                ':cantidad'   => $cantidad,
                ':observacion'     => $observacion !== '' ? $observacion : null,
            ]);

            $stmtUpd = $pdo->prepare("UPDATE Producto SET stock_actual = :stock WHERE id_prod = :id_prod");
            $stmtUpd->execute([
                ':stock'   => $nuevoStock,
                ':id_prod' => $id_prod,
            ]);

            $pdo->commit();
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Movimiento - TecnoStock</title>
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
                        <h4 class="mb-3">Registrar Entrada o Salida</h4>

                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">Producto</label>
                                <select name="id_prod" class="form-select" required>
                                    <option value="">Selecciona un producto...</option>
                                    <?php foreach ($productos as $p): ?>
                                        <option value="<?= (int)$p['id_prod'] ?>">
                                            <?= htmlspecialchars($p['codigo'] . ' - ' . $p['nombre_prod']) ?> (Stock: <?= (int)$p['stock_actual'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Tipo de movimiento</label>
                                    <select name="tipo" class="form-select" required>
                                        <option value="ENTRADA">ENTRADA (+ stock)</option>
                                        <option value="SALIDA">SALIDA (- stock)</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Cantidad</label>
                                    <input type="number" min="1" name="cantidad" class="form-control" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">observacion (opcional)</label>
                                <input type="text" name="observacion" class="form-control" placeholder="Ej. Reposición proveedor, venta o merma">
                            </div>

                            <div class="d-flex justify-content-end gap-2 mt-3">
                                <a href="index.php" class="btn btn-secondary">Volver</a>
                                <button type="submit" class="btn btn-success">Registrar movimiento</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>