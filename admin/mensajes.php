<?php
session_start();
if (($_SESSION['rol'] ?? '') != 'admin') { header('Location: ../index.php'); exit; }
include '../conexion.php';
include '../funciones.php';

if (isset($_GET['borrar'])) {
  $idm = (int) $_GET['borrar'];
  mysqli_query($con, "DELETE FROM mensaje WHERE id_mensaje = $idm");
  header('Location: mensajes.php?ok=1');
  exit;
}
if (isset($_GET['leido'])) {
  $idm = (int) $_GET['leido'];
  mysqli_query($con, "UPDATE mensaje SET leido = 1 WHERE id_mensaje = $idm");
  header('Location: mensajes.php');
  exit;
}

$pag = (int) ($_GET['pag'] ?? 1);
if ($pag < 1) $pag = 1;
$inicio = ($pag - 1) * 5;

$total    = contar("SELECT COUNT(*) FROM mensaje");
$mensajes = mysqli_query($con, "SELECT * FROM mensaje ORDER BY fecha DESC LIMIT $inicio, 5");

$pagina = 'mensajes';
include 'menu.php';
?>
<?php if (isset($_GET['ok'])) { ?><div class="alert alert-success">Mensaje eliminado</div><?php } ?>

<div class="tarjeta lista">
  <div class="titulo-seccion">Mensajes de contacto <span class="chip"><?= $total ?> mensajes</span></div>
  <?php if ($total == 0) { ?>
    <div class="fila text-muted small">Todavía no llegan mensajes del formulario de contacto.</div>
  <?php } ?>
  <?php while ($m = mysqli_fetch_assoc($mensajes)) { ?>
    <div class="fila align-items-start <?= $m['leido'] ? '' : 'no-leida' ?>">
      <div>
        <strong class="small"><?= $m['nombre'] ?></strong>
        <span class="etiqueta"><?= $m['asunto'] ?></span>
        <?php if (!$m['leido']) { ?><span class="etiqueta nueva">Nuevo</span><?php } ?><br>
        <a href="mailto:<?= $m['correo'] ?>?subject=Re: <?= $m['asunto'] ?>" class="small"><?= $m['correo'] ?></a>
        <p class="small my-1"><?= nl2br($m['mensaje']) ?></p>
        <small class="text-muted"><?= date('d/m/Y H:i', strtotime($m['fecha'])) ?></small>
      </div>
      <div class="d-flex gap-2">
        <?php if (!$m['leido']) { ?>
          <a href="mensajes.php?leido=<?= $m['id_mensaje'] ?>" class="btn btn-sm btn-blanco" title="Marcar como leído"><i class="bi bi-check-lg"></i></a>
        <?php } ?>
        <a href="mensajes.php?borrar=<?= $m['id_mensaje'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Eliminar el mensaje?')"><i class="bi bi-trash"></i></a>
      </div>
    </div>
  <?php } ?>
</div>
<?php paginacion($total, $pag, "mensajes.php?"); ?>
  </main>
</div>
</body>
</html>
