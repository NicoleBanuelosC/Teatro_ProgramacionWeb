<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../backend/controllers/ObraController.php';

$c = new ObraController();

// Detectar método HTTP real
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;

// Si es POST, revisar si trae "action" (Android) o es POST normal (web)
if ($method === 'POST') {
    $rawBody = file_get_contents('php://input');
    
    if (!empty($rawBody)) {
        $data = json_decode($rawBody, true);
        
        if (is_array($data)) {
            // GUARDAR EL BODY EN VARIABLE GLOBAL para que el controller lo use después
            $GLOBALS['_api_body'] = $data;
            
            // Si trae "action", redirigir el método (Android)
            if (isset($data['action'])) {
                $method = strtoupper($data['action']);
            }//if
            
            // El ID puede venir en el body (Android) o en GET (web)
            if ($id === null && isset($data['id_obra'])) {
                $id = $data['id_obra'];
            }//if
        }//of
    }//if
}//if

// Llamar al método correspondiente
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
}//switch