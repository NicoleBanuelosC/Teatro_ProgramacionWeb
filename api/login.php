<?php
// Autenticación de usuarios
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/../backend/config/database/conexion_mysql_teatro.php';

try {
    $pdo = Database::getInstance();
    $d = json_decode(file_get_contents('php://input'), true);

    $email    = trim($d['email']    ?? '');
    $password = $d['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo json_encode(['ok' => false, 'msg' => 'Email y contraseña requeridos']);
        exit;
    }//if

    // Buscar usuario
    $stmt = $pdo->prepare("SELECT id_miembro, nombre, primer_apellido, email, password FROM miembro WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['ok' => false, 'msg' => 'Usuario no encontrado']);
        exit;
    }//if

    // Verificar contraseña con bcrypt
    if (!password_verify($password, $user['password'])) {
        echo json_encode(['ok' => false, 'msg' => 'Contraseña incorrecta']);
        exit;
    }//if

    // Login exitoso - generar token simple
    $payload = [
        'id'    => $user['id_miembro'],
        'email' => $user['email'],
        'nombre'=> $user['nombre'] . ' ' . $user['primer_apellido'],
        'exp'   => time() + (24 * 3600) // expira en 24h
    ];
    $token = base64_encode(json_encode($payload));

    echo json_encode([
        'ok'    => true,
        'token' => $token,
        'user'  => [
            'id'     => $user['id_miembro'],
            'nombre' => $user['nombre'],
            'email'  => $user['email']
        ],
        'msg' => 'Bienvenido/a'
    ]);

} catch (Exception $e) {
    echo json_encode(['ok' => false, 'msg' => 'Error del servidor: ' . $e->getMessage()]);
}//Catch