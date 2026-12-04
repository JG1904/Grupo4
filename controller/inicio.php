<?php
require_once __DIR__ . '/../bd/funciones.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !isset($_POST['ingresar'])) {
    header('Location: ../index.php');
    exit;
}

$module = isset($_POST['modulo']) && is_string($_POST['modulo']) &&
    in_array($_POST['modulo'], array('acm', 'grupo4'), true)
    ? $_POST['modulo']
    : 'grupo4';
$username = isset($_POST['cedula']) && is_string($_POST['cedula']) ? trim($_POST['cedula']) : '';
$password = isset($_POST['pass']) && is_string($_POST['pass']) ? $_POST['pass'] : '';

$model = new funciones();
$user = $model->Postuser($username, $password);

if (!is_array($user) || !isset($user['rol_id'])) {
    header('Location: ../index.php?' . http_build_query(array(
        'modulo' => $module,
        'msg3' => 'danger'
    )));
    exit;
}

$roleId = (int) $user['rol_id'];
if ($roleId !== 1 && $roleId !== 0) {
    header('Location: ../index.php');
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
session_regenerate_id(true);
$_SESSION['user'] = $user;

if ($module === 'acm') {
    $destination = $roleId === 1
        ? '../views/concreto_movimientos.php'
        : '../views_usuario/concreto_movimientos.php';
} else {
    $destination = $roleId === 1
        ? '../views/index_admin.php'
        : '../views_usuario/index_usuario.php';
}

header('Location: ' . $destination);
exit;
