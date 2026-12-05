<?php
// api/miembros.php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../backend/controllers/MiembroController.php';

$c = new MiembroController();
$id = $_GET['id'] ?? null;

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':    $c->listar(); break;
    case 'POST':   $c->crear(); break;
    case 'PUT':    $c->actualizar($id); break;
    case 'DELETE': $c->eliminar($id); break;
    default:
        http_response_code(405);
        echo json_encode(['ok'=>false, 'msg'=>'Este método no esta permitido']);
}