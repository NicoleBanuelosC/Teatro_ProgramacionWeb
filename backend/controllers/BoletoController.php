<?php
require_once __DIR__ . '/../config/database/conexion_mysql_teatro.php';
require_once __DIR__ . '/../models/BoletoModel.php';

class BoletoController {
    private $model;

    public function __construct() {
        $this->model = new BoletoModel(Database::getInstance());
    }

    private function json($data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function getRepresentaciones() {
        $this->json(['ok' => true, 'data' => $this->model->obtenerRepresentaciones()]);
    }//representacion   

    public function getAsientos() {
        $idRep = $_GET['id_rep'] ?? null;
        if (!$idRep) $this->json(['ok' => false, 'msg' => 'Falta ID de representación'], 400);
        
        $asientos = $this->model->obtenerAsientos();
        $vendidos = $this->model->obtenerAsientosVendidos($idRep);
        
        // Marcar cuáles están vendidos
        foreach ($asientos as &$a) {
            $a['vendido'] = isset($vendidos[$a['fila']]) && in_array($a['numero'], $vendidos[$a['fila']]);
        }//foreach
        
        $this->json(['ok' => true, 'data' => $asientos]);
    }//Asientos

    public function vender() {
        $d = json_decode(file_get_contents('php://input'), true);
        if (empty($d['id_representacion']) || empty($d['fila']) || empty($d['numero']) || empty($d['id_patrono'])) {
            $this->json(['ok' => false, 'msg' => 'Datos incompletos'], 400);
        }//if
        $r = $this->model->venderBoleto($d['id_representacion'], $d['fila'], $d['numero'], $d['id_patrono']);
        $this->json($r, $r['ok'] ? 200 : 409);
    }//vender
}