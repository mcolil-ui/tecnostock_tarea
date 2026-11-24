<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_prod = (int)($_POST['id_prod'] ?? 0);

    if ($id_prod > 0) {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("UPDATE Producto SET estado_prod = 0 WHERE id_prod = :id_prod");
        $stmt->execute([':id_prod' => $id_prod]);

        if ($stmt->rowCount() > 0) {
            $stmtHist = $pdo->prepare(
                "INSERT INTO Historial_Modificacion (id_prod, id_usuario, accion, detalle)
                 VALUES (:id_prod, :id_usuario, :accion, :detalle)"
            );
            $stmtHist->execute([
                ':id_prod'    => $id_prod,
                ':id_usuario' => (int)$_SESSION['id_usuario'],
                ':accion'     => 'DESACTIVACION',
                ':detalle'    => 'Producto marcado como inactivo (estado_prod = 0)',
            ]);
        }

        $pdo->commit();
    }
}

header('Location: index.php');
exit;