<?php
// backend/models/BoletoModel.php
class BoletoModel {
    private $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    // Lista asientos de una representación con su estado
    public function obtenerAsientos($idRepresentacion) {
        $st = $this->pdo->prepare("
            SELECT a.id_asiento, a.fila, a.numero, a.precio,
                   b.id_boleto, b.id_miembro
            FROM asiento a
            LEFT JOIN boleto b ON a.id_asiento = b.id_asiento AND b.id_representacion = ?
            WHERE a.id_representacion = ?
            ORDER BY a.fila, a.numero
        ");
        $st->execute([$idRepresentacion, $idRepresentacion]);
        return $st->fetchAll();
    }//obtenerAsientos

    //  VENTA DE BOLETO CON TRANSACCIÓN + RACE CONDITION
    public function venderBoleto($idRepresentacion, $idAsiento, $idMiembro) {
        try {
            $this->pdo->beginTransaction();

            // RACE CONDITION - bloqueamos la fila para que nadie más la tome al mismo tiempo
            $st = $this->pdo->prepare("
                SELECT b.id_boleto FROM boleto b
                WHERE b.id_asiento = ? AND b.id_representacion = ?
                FOR UPDATE
            ");
            $st->execute([$idAsiento, $idRepresentacion]);

            if ($st->fetch()) {
                $this->pdo->rollBack();
                return ['ok' => false, 'msg' => '⛔ El asiento ya fue vendido por otro usuario.'];
            }//if

            // Insertar el boleto
            $st = $this->pdo->prepare("
                INSERT INTO boleto (id_representacion, id_asiento, id_miembro, fecha_compra, precio)
                VALUES (?, ?, ?, NOW(), (SELECT precio FROM asiento WHERE id_asiento = ?))
            ");
            $st->execute([$idRepresentacion, $idAsiento, $idMiembro, $idAsiento]);

            // COMMIT: Confirmamos la transacción
            $this->pdo->commit();
            return ['ok' => true, 'msg' => '🎟️ Boleto comprado exitosamente.'];

        } catch (Exception $e) {
            // ROLLBACK: Si algo falla, deshacemos todo
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            return ['ok' => false, 'msg' => 'Error en la transacción: ' . $e->getMessage()];
        }//catch
    }//venderBoleto

    // Lista las representaciones disponibles
    public function obtenerRepresentaciones() {
        $st = $this->pdo->query("
            SELECT r.id_representacion, o.titulo AS obra, r.fecha, r.hora, r.teatro
            FROM representacion r
            JOIN produccion p ON r.id_produccion = p.id_produccion
            JOIN obra o ON p.id_obra = o.id_obra
            ORDER BY r.fecha, r.hora
        ");
        return $st->fetchAll();
    }//obtenerRepresentaciones
}