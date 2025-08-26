<?php
declare(strict_types=1);
require_once __DIR__ . "/Database.php";
require_once __DIR__ . "/CategoriaEspecifica.php";

class CategoriaEspecificaRepository {
    private PDO $conn;

    public function __construct() {
        $this->conn = Database::connect();
    }

    /* ======================
       Utilidades de negocio
       ====================== */

    // ¿Existe un registro con ese código?
    public function existsCodigo(string $codigo): bool {
        $stmt = $this->conn->prepare(
            "SELECT 1 FROM categorias_especificas_pqr WHERE codigo = ? LIMIT 1"
        );
        $stmt->execute([$codigo]);
        return (bool)$stmt->fetchColumn();
    }

    // ¿Existe ese código en otro ID? (para validación al editar)
    public function existsCodigoExceptId(string $codigo, int $id): bool {
        $stmt = $this->conn->prepare(
            "SELECT 1 FROM categorias_especificas_pqr WHERE codigo = ? AND id <> ? LIMIT 1"
        );
        $stmt->execute([$codigo, $id]);
        return (bool)$stmt->fetchColumn();
    }

    // Sugerir siguiente código disponible con prefijo (p. ej. ESP -> ESP06)
    public function siguienteCodigo(string $prefijo = 'ESP'): string {
        $stmt = $this->conn->prepare("
            SELECT MAX(CAST(SUBSTRING(codigo, LENGTH(?) + 1) AS UNSIGNED)) AS n
            FROM categorias_especificas_pqr
            WHERE codigo LIKE CONCAT(?, '%')
        ");
        $stmt->execute([$prefijo, $prefijo]);
        $n = (int)($stmt->fetchColumn() ?: 0);
        return sprintf('%s%02d', $prefijo, $n + 1);
    }

    /* =============
       CRUD básico
       ============= */

    // Crear
    public function save(CategoriaEspecifica $c): CategoriaEspecifica {
        $sql = "INSERT INTO categorias_especificas_pqr
                (codigo, descripcion, id_categoria, id_tipo_pqr, id_clasificacion, estado)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            $c->codigo,
            $c->descripcion,
            $c->id_categoria,
            $c->id_tipo_pqr,
            $c->id_clasificacion,
            $c->estado
        ]);
        $c->id = (int)$this->conn->lastInsertId();
        return $c;
    }

    // Listado con JOINs (para la vista)
    public function findAllWithJoins(): array {
        $sql = "SELECT 
                    ce.id, ce.codigo, ce.descripcion,
                    ce.id_categoria, ce.id_tipo_pqr, ce.id_clasificacion,
                    ce.estado, ce.fecha_creacion, ce.fecha_modificacion,
                    cp.nombre AS categoria_general, cp.tipo AS tipo_categoria_general,
                    tp.nombre AS tipo_pqr, cl.nombre AS clasificacion_pqr
                FROM categorias_especificas_pqr ce
                LEFT JOIN categorias_pqrs    cp ON ce.id_categoria   = cp.id
                LEFT JOIN tipos_pqrs         tp ON ce.id_tipo_pqr    = tp.id
                LEFT JOIN clasificacion_pqrs cl ON ce.id_clasificacion= cl.id
                ORDER BY ce.id DESC";
        $stmt = $this->conn->query($sql);

        $result = [];
        while ($row = $stmt->fetch()) {
            $c = new CategoriaEspecifica(
                (int)$row['id'],
                (string)$row['codigo'],
                (string)$row['descripcion'],
                $row['id_categoria'] !== null ? (int)$row['id_categoria'] : null,
                $row['id_tipo_pqr']   !== null ? (int)$row['id_tipo_pqr']   : null,
                $row['id_clasificacion'] !== null ? (int)$row['id_clasificacion'] : null,
                (int)$row['estado']
            );
            $c->categoria_general      = $row['categoria_general'] ?? null;
            $c->tipo_categoria_general = $row['tipo_categoria_general'] ?? null;
            $c->tipo_pqr               = $row['tipo_pqr'] ?? null;
            $c->clasificacion_pqr      = $row['clasificacion_pqr'] ?? null;
            $result[] = $c;
        }
        return $result;
    }

    // Buscar por ID
    public function findById(int $id): ?CategoriaEspecifica {
        $stmt = $this->conn->prepare("SELECT * FROM categorias_especificas_pqr WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) return null;

        return new CategoriaEspecifica(
            (int)$row['id'],
            (string)$row['codigo'],
            (string)$row['descripcion'],
            $row['id_categoria'] !== null ? (int)$row['id_categoria'] : null,
            $row['id_tipo_pqr'] !== null ? (int)$row['id_tipo_pqr'] : null,
            $row['id_clasificacion'] !== null ? (int)$row['id_clasificacion'] : null,
            (int)$row['estado']
        );
    }

    // Actualizar
    public function update(CategoriaEspecifica $c): bool {
        if ($c->id === null) return false;
        $sql = "UPDATE categorias_especificas_pqr
                   SET codigo = ?, descripcion = ?, id_categoria = ?, id_tipo_pqr = ?, id_clasificacion = ?, estado = ?
                 WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            $c->codigo,
            $c->descripcion,
            $c->id_categoria,
            $c->id_tipo_pqr,
            $c->id_clasificacion,
            $c->estado,
            $c->id
        ]);
    }

    // Eliminar
    public function delete(int $id): bool {
        $stmt = $this->conn->prepare("DELETE FROM categorias_especificas_pqr WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
