<?php
// backend/models/BoletoModel.php
class BoletoModel {
    private $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function obtenerAsientos() {
        $st = $this->pdo->query("SELECT fila, numero FROM asiento ORDER BY fila, numero");
        return $st->fetchAll();
    }//obtenerAsientos

    public function obtenerAsientosVendidos($idRepresentacion) {
        $st = $this->pdo->prepare("SELECT fila, numero FROM boleto WHERE id_representacion = ?");
        $st->execute([$idRepresentacion]);
        return $st->fetchAll(PDO::FETCH_GROUP);
    }//obtenerAsientosVendidos

    // Calcula precio según fila 
    private function calcularPrecio($fila) {
        $precios = ['A' => 300, 'B' => 250, 'C' => 200, 'D' => 150];
        return $precios[$fila] ?? 150;
    }//CalcularPrecio

    public function venderBoleto($idRepresentacion, $fila, $numero, $idPatrono) {
        try {
            $this->pdo->beginTransaction();

            // RACE CONDITION
            $st = $this->pdo->prepare("
                SELECT id_boleto FROM boleto 
                WHERE id_representacion = ? AND fila = ? AND numero = ?
                FOR UPDATE
            ");
            $st->execute([$idRepresentacion, $fila, $numero]);

            if ($st->fetch()) {
                $this->pdo->rollBack();
                return ['ok' => false, 'msg' => '⛔ El asiento ya fue vendido.'];
            }//if

            // Verificar que el asiento existe
            $st = $this->pdo->prepare("SELECT fila FROM asiento WHERE fila = ? AND numero = ?");
            $st->execute([$fila, $numero]);
            if (!$st->fetch()) {
                $this->pdo->rollBack();
                return ['ok' => false, 'msg' => 'Asiento no válido.'];
            }//if

            $precio = $this->calcularPrecio($fila);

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
        }//catch    
    }//venderBoleto

    public function obtenerRepresentaciones() {
        $st = $this->pdo->query("
            SELECT r.id_representacion, o.titulo AS obra, r.fecha, r.hora
            FROM representacion r
            JOIN produccion p ON r.id_produccion = p.id_produccion
            JOIN obra o ON p.id_obra = o.id_obra
            ORDER BY r.fecha, r.hora
        ");
        return $st->fetchAll();
    }//obtenerRepresentaciones
}