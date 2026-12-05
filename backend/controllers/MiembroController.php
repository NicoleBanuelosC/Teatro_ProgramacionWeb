<?php
// backend/controllers/MiembroController.php
require_once __DIR__ . '/../config/database/conexion_mysql_teatro.php';
require_once __DIR__ . '/../models/MiembroModel.php';

class MiembroController {
    private $model;

    public function __construct() {
        $this->model = new MiembroModel(Database::getInstance());
    }

    private function json($data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }//json

    private function validar($d) {
        $errores = [];
        $soloLetras = '/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ\s.]+$/u';
        $estados_mx = ['Aguascalientes','Baja California','Baja California Sur','Campeche','Chiapas','Chihuahua','Ciudad de México','Coahuila','Colima','Durango','Estado de México','Guanajuato','Guerrero','Hidalgo','Jalisco','Michoacán','Morelos','Nayarit','Nuevo León','Oaxaca','Puebla','Querétaro','Quintana Roo','San Luis Potosí','Sinaloa','Sonora','Tabasco','Tamaulipas','Tlaxcala','Veracruz','Yucatán','Zacatecas'];

        if (empty(trim($d['nombre']))) $errores[] = 'El nombre es obligatorio.';
        elseif (!preg_match($soloLetras, $d['nombre'])) $errores[] = 'El nombre solo permite letras, espacios y puntos.';

        if (empty(trim($d['apellido']))) $errores[] = 'El apellido es obligatorio.';
        elseif (!preg_match($soloLetras, $d['apellido'])) $errores[] = 'El apellido solo permite letras, espacios y puntos.';

        if (empty(trim($d['email'])) || !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errores[] = 'Email inválido.';

        if (!preg_match('/^\d{10}$/', $d['telefono'])) $errores[] = 'El teléfono debe tener 10 dígitos.';

        if (empty(trim($d['calle']))) $errores[] = 'La calle es obligatoria.';
        if (empty(trim($d['numero']))) $errores[] = 'El número es obligatorio.';
        if (empty(trim($d['colonia']))) $errores[] = 'La colonia es obligatoria.';
        if (empty(trim($d['ciudad']))) $errores[] = 'La ciudad es obligatoria.';
        if (!in_array($d['estado'], $estados_mx)) $errores[] = 'Estado inválido.';
        if (!preg_match('/^\d{5}$/', $d['cp'])) $errores[] = 'CP inválido (5 dígitos).';

        return $errores;
    }//validar

    public function listar() {
        $buscar = trim($_GET['q'] ?? '');
        $criterio = $_GET['criterio'] ?? 'nombre';
        $this->json(['ok' => true, 'data' => $this->model->listar($buscar)]);
    }//listar

    public function crear() {
        $d = json_decode(file_get_contents('php://input'), true);
        $errs = $this->validar($d);
        if ($errs) $this->json(['ok'=>false,'errores'=>$errs], 422);
        $id = $this->model->crear($d);
        $this->json(['ok'=>true,'id'=>$id,'msg'=>'Miembro registrado.']);
    }//crear

    public function actualizar($id) {
        $d = json_decode(file_get_contents('php://input'), true);
        $errs = $this->validar($d);
        if ($errs) $this->json(['ok'=>false,'errores'=>$errs], 422);
        $this->model->actualizar($id, $d);
        $this->json(['ok'=>true,'msg'=>'Miembro actualizado.']);
    }//actualizar

    public function eliminar($id) {
        $r = $this->model->eliminar($id);
        $this->json($r, $r['ok'] ? 200 : 409);
    }//Eliminar
}