<?php

// En PHP puro no hay hilos reales, pero simulamos con procesos asíncronos

ignore_user_abort(true); // Sigue ejecutándose aunque el usuario cierre la página
set_time_limit(0); // Sin límite de tiempo

// Recibir datos del boleto
$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['id_boleto'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Datos inválidos']);
    exit;
}

// Esto representa un "hilo" que trabaja en segundo plano
sleep(2); // Simula 2 segundos de procesamiento

// Registrar en log que el boleto fue procesado
$log = date('Y-m-d H:i:s') . " - Boleto #{$data['id_boleto']} procesado en hilo separado\n";
file_put_contents(__DIR__ . '/../../logs/boletos_procesados.log', $log, FILE_APPEND);

http_response_code(200);
echo json_encode(['ok' => true, 'msg' => 'Boleto procesado en segundo plano']);