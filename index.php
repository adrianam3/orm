<?php
declare(strict_types=1);
require_once __DIR__ . "/CategoriaEspecificaRepository.php";
require_once __DIR__ . "/Database.php";

$repo   = new CategoriaEspecificaRepository();
$pdo    = Database::connect(); // Para cargar combos
$action = $_GET['action'] ?? 'home';

/* ------------- Helpers UI ------------- */
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function loadOptions(PDO $pdo): array {
    $cat  = $pdo->query("SELECT id, CONCAT(codigo,' - ',nombre) AS label FROM categorias_pqrs WHERE estado=1 ORDER BY nombre")->fetchAll();
    $tipo = $pdo->query("SELECT id, nombre AS label FROM tipos_pqrs WHERE estado=1 ORDER BY nombre")->fetchAll();
    $clas = $pdo->query("SELECT id, nombre AS label FROM clasificacion_pqrs WHERE estado=1 ORDER BY nombre")->fetchAll();
    return ['categorias'=>$cat, 'tipos'=>$tipo, 'clasifs'=>$clas];
}

function renderOptions(array $rows, ?int $selectedId=null): string {
    $html = "<option value=''>-- Seleccione --</option>";
    foreach ($rows as $r) {
        $sel = ($selectedId !== null && (int)$r['id'] === (int)$selectedId) ? " selected" : "";
        $html .= "<option value='".h($r['id'])."'$sel>".h($r['label'])."</option>";
    }
    return $html;
}

/* ------------- Estilos ------------- */
echo "<meta charset='utf-8'>";
echo "<style>
body{font-family:system-ui,Segoe UI,Arial,sans-serif;margin:24px}
a{color:#0b5fff;text-decoration:none} a:hover{text-decoration:underline}
table{border-collapse:collapse;width:100%;max-width:1100px}
th,td{border:1px solid #ddd;padding:8px} th{background:#f5f7fb;text-align:left}
form{max-width:720px;background:#fff;border:1px solid #e6e8ef;border-radius:12px;padding:16px;margin:16px 0;box-shadow:0 1px 2px rgba(0,0,0,.04)}
label{display:block;margin:.5rem 0 .25rem}
input[type=text],select,textarea{width:100%;padding:8px;border:1px solid #cfd3df;border-radius:8px}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.actions{margin-top:12px;display:flex;gap:8px}
button,.btn{background:#0b5fff;border:none;color:#fff;padding:8px 12px;border-radius:8px;cursor:pointer}
.btn.secondary{background:#6b7280}
.badge{display:inline-block;padding:.45rem .7rem;border-radius:8px;font-size:.85rem;margin:8px 0}
.badge.ok{background:#e8f5e9;color:#1e7e34}
.badge.off{background:#fdecea;color:#a61b1b}
.header{display:flex;justify-content:space-between;align-items:center}
</style>";

/* ------------- Controlador ------------- */
switch ($action) {

    /* ===== Listado ===== */
    case 'listar':
        echo "<div class='header'><h2>Categorías Específicas (JOINs)</h2>
              <a class='btn' href='?action=nuevo'>+ Nuevo</a></div>";

        $rows = $repo->findAllWithJoins();
        echo "<table>
                <tr>
                  <th>ID</th><th>Código</th><th>Descripción</th>
                  <th>Categoría</th><th>Tipo Cat.</th><th>Tipo PQR</th><th>Clasificación</th><th>Estado</th><th>Acciones</th>
                </tr>";
        foreach ($rows as $r) {
            echo "<tr>
                    <td>".h($r->id)."</td>
                    <td>".h($r->codigo)."</td>
                    <td>".h($r->descripcion)."</td>
                    <td>".h($r->categoria_general ?? '')."</td>
                    <td>".h($r->tipo_categoria_general ?? '')."</td>
                    <td>".h($r->tipo_pqr ?? '')."</td>
                    <td>".h($r->clasificacion_pqr ?? '')."</td>
                    <td>".($r->estado ? "<span class='badge ok'>Activo</span>" : "<span class='badge off'>Inactivo</span>")."</td>
                    <td>
                      <a class='btn secondary' href='?action=editar&id=".h((string)$r->id)."'>Editar</a>
                      <a class='btn' style='background:#d11' onclick=\"return confirm('¿Eliminar ID ".h((string)$r->id)."?');\"
                         href='?action=eliminar&id=".h((string)$r->id)."'>Eliminar</a>
                    </td>
                  </tr>";
        }
        echo "</table>
              <p style='margin-top:12px'><a href='?action=home'>Inicio</a></p>";
        break;

    /* ===== Formulario: Nuevo ===== */
    case 'nuevo':
        $opts = loadOptions($pdo);
        $codigoSugerido = $repo->siguienteCodigo('ESP'); // cambia prefijo si deseas
        echo "<h2>Nuevo registro</h2>
        <form method='post' action='?action=guardar'>
          <div class='grid'>
            <div>
              <label>Código *</label>
              <input type='text' name='codigo' maxlength='10' required value='".h($codigoSugerido)."'>
            </div>
            <div>
              <label>Estado</label>
              <select name='estado'>
                <option value='1' selected>Activo</option>
                <option value='0'>Inactivo</option>
              </select>
            </div>
          </div>

          <label>Descripción *</label>
          <textarea name='descripcion' required rows='3'></textarea>

          <div class='grid'>
            <div>
              <label>Categoría general *</label>
              <select name='id_categoria' required>".renderOptions($opts['categorias'])."</select>
            </div>
            <div>
              <label>Tipo PQR *</label>
              <select name='id_tipo_pqr' required>".renderOptions($opts['tipos'])."</select>
            </div>
          </div>
          <div class='grid'>
            <div>
              <label>Clasificación *</label>
              <select name='id_clasificacion' required>".renderOptions($opts['clasifs'])."</select>
            </div>
            <div></div>
          </div>

          <div class='actions'>
            <button type='submit'>Guardar</button>
            <a class='btn secondary' href='?action=listar' role='button'>Cancelar</a>
          </div>
        </form>";
        break;

    /* ===== POST: Guardar nuevo ===== */
    case 'guardar':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ?action=listar'); exit; }

        $codigo          = strtoupper(trim((string)($_POST['codigo'] ?? '')));
        $descripcion     = trim((string)($_POST['descripcion'] ?? ''));
        $id_categoria    = (int)($_POST['id_categoria'] ?? 0);
        $id_tipo_pqr     = (int)($_POST['id_tipo_pqr'] ?? 0);
        $id_clasificacion= (int)($_POST['id_clasificacion'] ?? 0);
        $estado          = isset($_POST['estado']) ? (int)$_POST['estado'] : 1;

        // Validación simple de requeridos
        if ($codigo === '' || $descripcion === '' || !$id_categoria || !$id_tipo_pqr || !$id_clasificacion) {
            echo "<div class='badge off'>Faltan campos obligatorios.</div>";
            echo "<p><a href='?action=nuevo'>Volver</a></p>";
            break;
        }

        // Validar duplicado por UNIQUE(codigo)
        if ($repo->existsCodigo($codigo)) {
            $sugerido = $repo->siguienteCodigo(substr($codigo, 0, 3) ?: 'ESP');
            echo "<div class='badge off'>
                    El código <b>".h($codigo)."</b> ya existe.
                    Sugerencia disponible: <b>".h($sugerido)."</b>
                  </div>
                  <p><a href='?action=nuevo'>Volver a crear</a></p>";
            break;
        }

        $obj = new CategoriaEspecifica(
            null, $codigo, $descripcion, $id_categoria, $id_tipo_pqr, $id_clasificacion, $estado
        );
        $repo->save($obj);
        header("Location: ?action=listar"); exit;

    /* ===== Formulario: Editar ===== */
    case 'editar':
        $id  = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $obj = $repo->findById($id);
        if (!$obj) { echo "❌ No existe ID $id"; break; }
        $opts = loadOptions($pdo);

        echo "<h2>Editar registro #".h($obj->id)."</h2>
        <form method='post' action='?action=actualizar'>
          <input type='hidden' name='id' value='".h((string)$obj->id)."'>

          <div class='grid'>
            <div>
              <label>Código *</label>
              <input type='text' name='codigo' maxlength='10' required value='".h($obj->codigo)."'>
            </div>
            <div>
              <label>Estado</label>
              <select name='estado'>
                <option value='1' ".($obj->estado ? "selected":"").">Activo</option>
                <option value='0' ".(!$obj->estado ? "selected":"").">Inactivo</option>
              </select>
            </div>
          </div>

          <label>Descripción *</label>
          <textarea name='descripcion' required rows='3'>".h($obj->descripcion)."</textarea>

          <div class='grid'>
            <div>
              <label>Categoría general *</label>
              <select name='id_categoria' required>".renderOptions($opts['categorias'], $obj->id_categoria)."</select>
            </div>
            <div>
              <label>Tipo PQR *</label>
              <select name='id_tipo_pqr' required>".renderOptions($opts['tipos'], $obj->id_tipo_pqr)."</select>
            </div>
          </div>
          <div class='grid'>
            <div>
              <label>Clasificación *</label>
              <select name='id_clasificacion' required>".renderOptions($opts['clasifs'], $obj->id_clasificacion)."</select>
            </div>
            <div></div>
          </div>

          <div class='actions'>
            <button type='submit'>Actualizar</button>
            <a class='btn secondary' href='?action=listar' role='button'>Cancelar</a>
          </div>
        </form>";
        break;

    /* ===== POST: Actualizar ===== */
    case 'actualizar':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ?action=listar'); exit; }
        $id = (int)($_POST['id'] ?? 0);
        $obj = $repo->findById($id);
        if (!$obj) { echo "❌ No existe ID $id"; break; }

        $codigo          = strtoupper(trim((string)$_POST['codigo']));
        $descripcion     = trim((string)$_POST['descripcion']);
        $id_categoria    = (int)$_POST['id_categoria'];
        $id_tipo_pqr     = (int)$_POST['id_tipo_pqr'];
        $id_clasificacion= (int)$_POST['id_clasificacion'];
        $estado          = isset($_POST['estado']) ? (int)$_POST['estado'] : 1;

        // Validar duplicado contra otros registros
        if ($repo->existsCodigoExceptId($codigo, $id)) {
            echo "<div class='badge off'>
                    El código <b>".h($codigo)."</b> ya está en uso por otro registro.
                  </div>
                  <p><a href='?action=editar&id=".h((string)$id)."'>Volver a editar</a></p>";
            break;
        }

        $obj->codigo = $codigo;
        $obj->descripcion = $descripcion;
        $obj->id_categoria = $id_categoria;
        $obj->id_tipo_pqr = $id_tipo_pqr;
        $obj->id_clasificacion = $id_clasificacion;
        $obj->estado = $estado;

        $repo->update($obj);
        header("Location: ?action=listar"); exit;

    /* ===== Eliminar ===== */
    case 'eliminar':
        $id = (int)($_GET['id'] ?? 0);
        $repo->delete($id);
        header("Location: ?action=listar"); exit;

    /* ===== Inicio ===== */
    default:
        echo "<h3>Demo PQR – ORM (Repository + PDO) con formularios</h3>
              <p>Usa la BD <b>pqrs</b> y las tablas:
                 <code>clasificacion_pqrs</code>, <code>categorias_pqrs</code>, <code>tipos_pqrs</code>, <code>categorias_especificas_pqr</code>.</p>
              <div class='actions'>
                <a class='btn' href='?action=listar'>Ver listado</a>
                <a class='btn secondary' href='?action=nuevo'>Crear nuevo</a>
              </div>";
        break;
}
