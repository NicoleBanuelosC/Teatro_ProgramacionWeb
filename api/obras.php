<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../backend/controllers/ObraController.php';

$c = new ObraController();

// Detectar método HTTP real
$method = $_SERVER['REQUEST_METHOD'];

// Solo si es POST y trae "action" en el body JSON, lo tratamos como PUT/DELETE
// (Esto es para la app Android. La web manda POST normal sin "action")
if ($method === 'POST') {
    $rawBody = file_get_contents('php://input');
    
    // Solo intentar parsear si hay contenido
    if (!empty($rawBody)) {
        $data = json_decode($rawBody, true);
        
        // Si es JSON válido y trae "action", redirigir el método
        if (is_array($data) && isset($data['action'])) {
            $method = strtoupper($data['action']);
        }
    }
}

// El ID puede venir por GET (web) o por body JSON (Android)
$id = $_GET['id'] ?? null;

if ($id === null) {
    $rawBody = file_get_contents('php://input');
    if (!empty($rawBody)) {
        $data = json_decode($rawBody, true);
        if (is_array($data) && isset($data['id_obra'])) {
            $id = $data['id_obra'];
        }
    }
}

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