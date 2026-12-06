<?php
// Es el encargado de recibir la petición de login desde la página web y generar el token.
// Es como el puente entre el formulario de login.html y la base de datos.

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../backend/config/database/conexion_mysql_teatro.php';
require_once __DIR__ . '/../backend/scripts/jwt_helper.php';

$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['email']) || empty($data['password'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Email y contraseña son obligatorios.']);
    exit;
}

try {
    $pdo = Database::getInstance();
    
    // Buscamos al miembro por email (incluyendo la columna password)
    $stmt = $pdo->prepare("SELECT id_miembro, nombre, primer_apellido, email, password FROM miembro WHERE email = ? LIMIT 1");
    $stmt->execute([$data['email']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Verificar que el usuario exista Y que la contraseña cifrada coincida
    if ($user && password_verify($data['password'], $user['password'])) {
        
        // Generamos el token JWT
        $payload = [
            'id' => $user['id_miembro'],
            'nombre' => $user['nombre'] . ' ' . $user['primer_apellido'],
            'email' => $user['email'],
            'rol' => 'admin' // Se puede hacer dinámico según un campo 'rol' en la BD
        ];
        
        $token = JWT_Helper::generate($payload);
        
        echo json_encode([
            'ok' => true,
            'msg' => 'Login exitoso',
            'token' => $token,
            'user' => $payload
        ]);
    } else {
        http_response_code(401);
        echo json_encode(['ok' => false, 'msg' => 'Credenciales inválidas.']);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error del servidor.']);
}