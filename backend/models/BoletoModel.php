<?php
class BoletoModel {
    private $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    // Lista todos los asientos (genéricos, no por representación)
    public function obtenerAsientos() {
        $st = $this->pdo->query("
            SELECT fila, numero FROM asiento ORDER BY fila, numero
        ");
        return $st->fetchAll();
    }

    // Lista asientos ya vendidos para una representación específica
    public function obtenerAsientosVendidos($idRepresentacion) {
        $st = $this->pdo->prepare("
            SELECT fila, numero FROM boleto WHERE id_representacion = ?
        ");
        $st->execute([$idRepresentacion]);
        return $st->fetchAll(PDO::FETCH_COLUMN | PDO::FETCH_GROUP);
    }

    // VENTA DE BOLETO CON TRANSACCIÓN + RACE CONDITION
    public function venderBoleto($idRepresentacion, $fila, $numero, $idPatrono) {
        try {
            $this->pdo->beginTransaction();

            // RACE CONDITION: Bloqueamos la fila para evitar doble venta
            $st = $this->pdo->prepare("
                SELECT id_boleto FROM boleto 
                WHERE id_representacion = ? AND fila = ? AND numero = ?
                FOR UPDATE
            ");
            $st->execute([$idRepresentacion, $fila, $numero]);

            if ($st->fetch()) {
                $this->pdo->rollBack();
                return ['ok' => false, 'msg' => '⛔ El asiento ya fue vendido.'];
            }

            // Obtener precio del asiento
            $st = $this->pdo->prepare("SELECT precio FROM asiento WHERE fila = ? AND numero = ?");
            $st->execute([$fila, $numero]);
            $precio = $st->fetchColumn();

            if (!$precio) {
                $this->pdo->rollBack();
                return ['ok' => false, 'msg' => 'Asiento no encontrado.'];
            }

            // Insertar boleto
            $st = $this->pdo->prepare("
                INSERT INTO boleto (id_representacion, id_patrono, fila, numero, precio)
                VALUES (?, ?, ?, ?, ?)
            ");
            $st->execute([$idRepresentacion, $idPatrono, $fila, $numero, $precio]);

            $this->pdo->commit();
            return ['ok' => true, 'msg' => '🎟️ Boleto comprado exitosamente.'];

        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            return ['ok' => false, 'msg' => 'Error: ' . $e->getMessage()];
        }
    }

    public function obtenerRepresentaciones() {
        $st = $this->pdo->query("
            SELECT r.id_representacion, o.titulo AS obra, r.fecha, r.hora
            FROM representacion r
            JOIN produccion p ON r.id_produccion = p.id_produccion
            JOIN obra o ON p.id_obra = o.id_obra
            ORDER BY r.fecha, r.hora
        ");
        return $st->fetchAll();
    }
}