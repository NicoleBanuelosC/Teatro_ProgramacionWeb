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
    }//json

    public function getRepresentaciones() {
        $this->json(['ok' => true, 'data' => $this->model->obtenerRepresentaciones()]);
    }//representaciones

    public function getAsientos() {
        $idRep = $_GET['id_rep'] ?? null;
        if (!$idRep) $this->json(['ok' => false, 'msg' => 'Falta ID de representación'], 400);
        $this->json(['ok' => true, 'data' => $this->model->obtenerAsientos($idRep)]);
    }//Asientos

    public function vender() {
        $d = json_decode(file_get_contents('php://input'), true);
        if (empty($d['id_representacion']) || empty($d['id_asiento']) || empty($d['id_miembro'])) {
            $this->json(['ok' => false, 'msg' => 'Datos incompletos'], 400);
        }//if
        $r = $this->model->venderBoleto($d['id_representacion'], $d['id_asiento'], $d['id_miembro']);
        $this->json($r, $r['ok'] ? 200 : 409);
    }//vender
}