<?php
session_start();
if (($_SESSION['rol'] ?? '') != 'admin') { header('Location: ../index.php'); exit; }
include '../conexion.php';
include '../funciones.php';

$tablas = ['alumno' => 'id_alumno', 'docente' => 'id_docente', 'coordinador' => 'id_coordinador', 'administrador' => 'id_admin'];

$rol    = $_GET['rol'] ?? '';
$buscar = limpiar($_GET['buscar'] ?? '');
if (!isset($tablas[$rol])) $rol = '';

if (isset($_POST['guardar'])) {
  $t      = $_POST['tabla'];
  $idu    = (int) $_POST['id'];
  $col    = $tablas[$t];
  $nombre = limpiar($_POST['nombre']);
  $correo = limpiar($_POST['correo']);
  if ($t == 'administrador') {
    mysqli_query($con, "UPDATE administrador SET nombre = '$nombre', correo = '$correo' WHERE id_admin = $idu");
  } else {
    $ap = limpiar($_POST['apellido_paterno']);
    $am = limpiar($_POST['apellido_materno']);
    mysqli_query($con, "UPDATE $t SET nombre = '$nombre', apellido_paterno = '$ap', apellido_materno = '$am', correo = '$correo' WHERE $col = $idu");
  }
  if ($_POST['pass'] != '') {
    $hash = password_hash($_POST['pass'], PASSWORD_DEFAULT);
    mysqli_query($con, "UPDATE $t SET contrasena = '$hash' WHERE $col = $idu");
  }
  header("Location: usuarios.php?rol=$rol&buscar=$buscar&ok=1");
  exit;
}

if (isset($_GET['borrar'])) {
  $t   = $_GET['t'];
  $idu = (int) $_GET['borrar'];
  if ($t == 'alumno') {
    mysqli_query($con, "DELETE FROM notificacion WHERE id_alumno = $idu");
    mysqli_query($con, "DELETE FROM archivo WHERE id_alumno = $idu");
    mysqli_query($con, "DELETE FROM alumno_subtarea WHERE id_alumno = $idu");
    mysqli_query($con, "DELETE FROM alumno_proyecto WHERE id_alumno = $idu");
  }
  if ($t == 'docente') {
    mysqli_query($con, "DELETE FROM reporte WHERE id_docente = $idu");
    mysqli_query($con, "DELETE FROM proyecto WHERE id_docente = $idu");
  }
  if ($t == 'administrador' && $idu == $_SESSION['id']) {
    header("Location: usuarios.php?rol=$rol&error=1");
    exit;
  }
  if (isset($tablas[$t])) {
    mysqli_query($con, "DELETE FROM $t WHERE $tablas[$t] = $idu");
  }
  header("Location: usuarios.php?rol=$rol&buscar=$buscar&borrado=1");
  exit;
}

$todos = "SELECT 'alumno' AS tabla, id_alumno AS id, nombre, apellido_paterno, apellido_materno, correo FROM alumno
  UNION ALL SELECT 'docente', id_docente, nombre, apellido_paterno, apellido_materno, correo FROM docente
  UNION ALL SELECT 'coordinador', id_coordinador, nombre, apellido_paterno, apellido_materno, correo FROM coordinador
  UNION ALL SELECT 'administrador', id_admin, nombre, '', '', correo FROM administrador";

$where = "WHERE (nombre LIKE '%$buscar%' OR apellido_paterno LIKE '%$buscar%' OR correo LIKE '%$buscar%')";
if ($rol != '') $where .= " AND tabla = '$rol'";

$pag = (int) ($_GET['pag'] ?? 1);
if ($pag < 1) $pag = 1;
$inicio = ($pag - 1) * 5;

$total    = contar("SELECT COUNT(*) FROM ($todos) u $where");
$usuarios = mysqli_query($con, "SELECT * FROM ($todos) u $where ORDER BY nombre LIMIT $inicio, 5");

$editar = null;
if (isset($_GET['editar'])) {
  $t   = $_GET['t'];
  $idu = (int) $_GET['editar'];
  $editar = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM ($todos) u WHERE tabla = '" . limpiar($t) . "' AND id = $idu"));
}

$filtros = ['' => 'Todos', 'alumno' => 'Alumnos', 'docente' => 'Docentes', 'coordinador' => 'Coordinadores', 'administrador' => 'Admins'];

$pagina = 'usuarios';
include 'menu.php';
?>
<?php if (isset($_GET['ok'])) { ?><div class="alert alert-success">Usuario actualizado</div><?php } ?>
<?php if (isset($_GET['borrado'])) { ?><div class="alert alert-success">Usuario eliminado</div><?php } ?>
<?php if (isset($_GET['error'])) { ?><div class="alert alert-danger">No puedes eliminar tu propia cuenta</div><?php } ?>

<?php if ($editar) { ?>
  <form method="post" class="tarjeta mb-4">
    <div class="titulo-seccion">Editar usuario <span class="etiqueta"><?= ucfirst($editar['tabla']) ?></span></div>
    <input type="hidden" name="tabla" value="<?= $editar['tabla'] ?>">
    <input type="hidden" name="id" value="<?= $editar['id'] ?>">
    <div class="row g-3">
      <div class="col-md-4">
        <label>Nombre</label>
        <input name="nombre" class="form-control" value="<?= $editar['nombre'] ?>" required>
      </div>
      <?php if ($editar['tabla'] != 'administrador') { ?>
        <div class="col-md-4">
          <label>Apellido paterno</label>
          <input name="apellido_paterno" class="form-control" value="<?= $editar['apellido_paterno'] ?>" required>
        </div>
        <div class="col-md-4">
          <label>Apellido materno</label>
          <input name="apellido_materno" class="form-control" value="<?= $editar['apellido_materno'] ?>">
        </div>
      <?php } ?>
      <div class="col-md-6">
        <label>Correo</label>
        <input type="email" name="correo" class="form-control" value="<?= $editar['correo'] ?>" required>
      </div>
      <div class="col-md-6">
        <label>Nueva contraseña</label>
        <input type="password" name="pass" class="form-control" placeholder="Déjalo vacío para no cambiarla">
      </div>
    </div>
    <div class="d-flex justify-content-end gap-2 mt-3">
      <a href="usuarios.php?rol=<?= $rol ?>&buscar=<?= $buscar ?>" class="btn btn-blanco">Cancelar</a>
      <button name="guardar" class="btn btn-primary">Guardar cambios</button>
    </div>
  </form>
<?php } ?>

<form method="get" class="d-flex flex-wrap gap-2 mb-3">
  <input type="hidden" name="rol" value="<?= $rol ?>">
  <input name="buscar" class="form-control" style="max-width: 320px" placeholder="Buscar por nombre o correo" value="<?= $buscar ?>">
  <button class="btn btn-primary"><i class="bi bi-search"></i> Buscar</button>
</form>

<div class="tarjeta lista">
  <div class="titulo-seccion">
    <span class="segmento">
      <?php foreach ($filtros as $valor => $nombre) { ?>
        <a href="usuarios.php?rol=<?= $valor ?>&buscar=<?= $buscar ?>" class="<?= $valor == $rol ? 'activo' : '' ?>"><?= $nombre ?></a>
      <?php } ?>
    </span>
    <span class="chip"><?= $total ?> usuarios</span>
  </div>
  <?php if ($total == 0) { ?>
    <div class="fila text-muted small">No se encontraron usuarios.</div>
  <?php } ?>
  <?php while ($u = mysqli_fetch_assoc($usuarios)) { ?>
    <div class="fila">
      <div class="d-flex align-items-center gap-3">
        <span class="avatar"><?= iniciales($u['nombre']) ?></span>
        <div>
          <strong class="small"><?= $u['nombre'] . ' ' . $u['apellido_paterno'] . ' ' . $u['apellido_materno'] ?></strong><br>
          <small class="text-muted"><?= $u['correo'] ?> · <?= ucfirst($u['tabla']) ?></small>
        </div>
      </div>
      <div class="d-flex gap-2">
        <a href="usuarios.php?rol=<?= $rol ?>&buscar=<?= $buscar ?>&pag=<?= $pag ?>&t=<?= $u['tabla'] ?>&editar=<?= $u['id'] ?>" class="btn btn-sm btn-blanco"><i class="bi bi-pencil"></i></a>
        <a href="usuarios.php?rol=<?= $rol ?>&buscar=<?= $buscar ?>&t=<?= $u['tabla'] ?>&borrar=<?= $u['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Eliminar este usuario? Se borran también sus datos')"><i class="bi bi-trash"></i></a>
      </div>
    </div>
  <?php } ?>
</div>
<?php paginacion($total, $pag, "usuarios.php?rol=$rol&buscar=$buscar&"); ?>
  </main>
</div>
</body>
</html>
