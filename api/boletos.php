<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../backend/controllers/BoletoController.php';

$c = new BoletoController();

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        if (isset($_GET['id_rep'])) $c->getAsientos();
        else $c->getRepresentaciones();
        break;
    case 'POST':
        $c->vender();
        break;
    default:
        http_response_code(405);
        echo json_encode(['ok'=>false, 'msg'=>'Este método no esta permitido']);
}