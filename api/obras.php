<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../backend/controllers/ObraController.php';

$c = new ObraController();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    // Primero intentar leer del body JSON
    $rawBody = file_get_contents('php://input');
    $data = json_decode($rawBody, true);
    
    if (isset($data['_method'])) {
        $method = strtoupper($data['_method']);
    } elseif (isset($_POST['_method'])) {
        $method = strtoupper($_POST['_method']);
    }
}

$id = $_GET['id'] ?? null;

switch ($method) {
    case 'GET':
        $c->listar();
        break;

    case 'POST':
        $c->crear();
        break;

    case 'PUT':
        $c->actualizar($id);
        break;

    case 'DELETE':
        $c->eliminar($id);
        break;

    default:
        http_response_code(405);
        echo json_encode(['ok'=>false, 'msg'=>'Método no permitido']);
}