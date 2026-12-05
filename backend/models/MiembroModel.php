<?php
// backend/models/MiembroModel.php
class MiembroModel {
    private $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }//function

    public function listar($buscar = '') {
        $sql = "SELECT m.id_miembro, m.nombre, m.primer_apellido, m.email, m.telefono, d.calle, d.numero_ext, d.colonia, d.ciudad, d.estado, d.cp
                FROM miembro m
                LEFT JOIN direccion d ON m.id_direccion = d.id_direccion
                WHERE 1=1";
        $params = [];
        if ($buscar !== '') { 
            $sql .= " AND (m.nombre LIKE ? OR m.primer_apellido LIKE ? OR m.email LIKE ?)"; 
            $params[] = "%$buscar%"; 
            $params[] = "%$buscar%"; 
            $params[] = "%$buscar%"; 
        }
        $sql .= " ORDER BY m.nombre";
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }//listar

    public function crear($d) {
        // 1. Insertar dirección
        $st = $this->pdo->prepare("INSERT INTO direccion (calle, numero_ext, colonia, ciudad, estado, cp) VALUES (?,?,?,?,?,?)");
        $st->execute([$d['calle'], $d['numero'], $d['colonia'], $d['ciudad'], $d['estado'], $d['cp']]);
        $idDireccion = $this->pdo->lastInsertId();

        // 2. Insertar miembro
        $st = $this->pdo->prepare("INSERT INTO miembro (nombre, primer_apellido, email, telefono, fecha_ingreso, anio_cuota, id_direccion) VALUES (?,?,?,?,?,?,?)");
        $st->execute([$d['nombre'], $d['apellido'], $d['email'], $d['telefono'], date('Y-m-d'), date('Y'), $idDireccion]);
        return $this->pdo->lastInsertId();
    }//crear

    public function actualizar($id, $d) {
        // Actualizar dirección (suponiendo que ya tenemos el id_direccion del miembro)
        $st = $this->pdo->prepare("UPDATE direccion SET calle=?, numero_ext=?, colonia=?, ciudad=?, estado=?, cp=? WHERE id_direccion = (SELECT id_direccion FROM miembro WHERE id_miembro = ?)");
        $st->execute([$d['calle'], $d['numero'], $d['colonia'], $d['ciudad'], $d['estado'], $d['cp'], $id]);

        // Actualizar miembro
        $st = $this->pdo->prepare("UPDATE miembro SET nombre=?, primer_apellido=?, email=?, telefono=? WHERE id_miembro=?");
        $st->execute([$d['nombre'], $d['apellido'], $d['email'], $d['telefono'], $id]);
        return $st->rowCount();
    }//actualizar

    public function eliminar($id) {
        try {
            $this->pdo->beginTransaction();
            // Borrar dirección asociada
            $st = $this->pdo->prepare("DELETE FROM direccion WHERE id_direccion = (SELECT id_direccion FROM miembro WHERE id_miembro = ?)");
            $st->execute([$id]);
            // Borrar miembro
            $st = $this->pdo->prepare("DELETE FROM miembro WHERE id_miembro = ?");
            $st->execute([$id]);
            if ($st->rowCount() === 0) { $this->pdo->rollBack(); return ['ok'=>false,'msg'=>'No existe.']; }
            $this->pdo->commit();
            return ['ok' => true, 'msg' => 'Miembro eliminado.'];

        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            return ['ok' => false, 'msg' => 'Error: ' . $e->getMessage()];
        }//catch
    }//elimianr
}