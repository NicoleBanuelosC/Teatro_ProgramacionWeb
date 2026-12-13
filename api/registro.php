<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/../backend/config/database/conexion_mysql_teatro.php';

try {
    $pdo = Database::getInstance();
    $d = json_decode(file_get_contents('php://input'), true);

    $nombre   = trim($d['nombre']   ?? '');
    $apellido = trim($d['apellido'] ?? '');
    $email    = trim($d['email']    ?? '');
    $telefono = trim($d['telefono'] ?? '');
    $password = $d['password'] ?? '';

    // Validaciones
    $errores = [];
    if (empty($nombre))   $errores[] = 'Nombre obligatorio';
    if (empty($apellido)) $errores[] = 'Apellido obligatorio';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errores[] = 'Email inválido';
    if (!preg_match('/^\d{10}$/', $telefono)) $errores[] = 'Teléfono: 10 dígitos';
    if (empty($password) || strlen($password) < 6) $errores[] = 'Contraseña mínima 6 caracteres';

    if ($errores) {
        echo json_encode(['ok' => false, 'errores' => $errores]);
        exit;
    }//if

    // Verificar email único
    $stmt = $pdo->prepare("SELECT id_miembro FROM miembro WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['ok' => false, 'msg' => 'Ese email ya está registrado']);
        exit;
    }//if

    // Encriptar contraseña con bcrypt
    $hash = password_hash($password, PASSWORD_BCRYPT);

    // Insertar miembro (sin dirección para simplificar)
    $stmt = $pdo->prepare("
        INSERT INTO miembro (nombre, primer_apellido, telefono, email, fecha_ingreso, anio_cuota, password)
        VALUES (?, ?, ?, ?, CURDATE(), YEAR(CURDATE()), ?)
    ");
    $stmt->execute([$nombre, $apellido, $telefono, $email, $hash]);

    echo json_encode(['ok' => true, 'msg' => 'Usuario registrado. Ya puedes iniciar sesión.']);

} catch (Exception $e) {
    echo json_encode(['ok' => false, 'msg' => 'Error: ' . $e->getMessage()]);
}//Catch