<?php
include 'conexion.php';
include 'funciones.php';

$pag   = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM pagina WHERE clave = 'contacto'"));
$datos = mysqli_query($con, "SELECT * FROM seccion WHERE id_pagina = $pag[id_pagina] ORDER BY orden");
$fila    = mysqli_fetch_assoc(mysqli_query($con, "SELECT valor FROM ajuste WHERE clave = 'correo'"));
$destino = $fila['valor'];

$msg = "";
$ok  = false;

if ($_POST) {
  $nombre  = trim($_POST['nombre']);
  $correo  = trim($_POST['correo']);
  $asunto  = str_replace(["\r", "\n"], ' ', trim($_POST['asunto']));
  $mensaje = trim($_POST['mensaje']);

  if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    $msg = "Escribe un correo válido";
  } else {
    $n = limpiar($nombre);
    $c = limpiar($correo);
    $a = limpiar($asunto);
    $m = limpiar($mensaje);
    mysqli_query($con, "INSERT INTO mensaje (nombre, correo, asunto, mensaje) VALUES ('$n', '$c', '$a', '$m')");
    mail($destino, "Contacto SAPIENS: $asunto", "Nombre: $nombre\nCorreo: $correo\nAsunto: $asunto\n\n$mensaje", "Reply-To: $correo");
    $msg = "¡Gracias! Tu mensaje se envió, te responderemos pronto a $correo";
    $ok  = true;
  }
}

$titulo = "Contacto";
include 'header.php';
?>
  <main>
    <section class="acerca-portada">
      <small><?= $pag['etiqueta'] ?></small>
      <h1><?= $pag['titulo'] ?></h1>
      <p><?= $pag['subtitulo'] ?></p>
    </section>

    <section class="seccion">
      <div class="contacto-grid">
        <form class="login" method="post">
          <h2>Envíanos un mensaje</h2>
          <p class="sub">Te respondemos al correo que escribas.</p>

          <label>Nombre</label>
          <input type="text" name="nombre" placeholder="Tu nombre" required>

          <label>Correo</label>
          <input type="email" name="correo" placeholder="tucorreo@ejemplo.com" required>

          <label>Asunto</label>
          <select name="asunto">
            <option>Duda general</option>
            <option>Problemas con mi cuenta</option>
            <option>Recuperar contraseña</option>
            <option>Reportar un error</option>
            <option>Mis datos personales</option>
          </select>

          <label>Mensaje</label>
          <textarea name="mensaje" rows="5" placeholder="Escribe tu mensaje..." required></textarea>

          <?php if ($msg) { ?>
            <p class="mensaje <?= $ok ? 'ok' : 'error' ?>"><?= $msg ?></p>
          <?php } ?>
          <button type="submit" class="btn btn-primario">Enviar mensaje</button>
        </form>

        <div>
          <?php while ($d = mysqli_fetch_assoc($datos)) { ?>
            <div class="tarjeta mb-tarjeta">
              <h3><?= $d['titulo'] ?></h3>
              <p><?= $d['texto'] ?></p>
            </div>
          <?php } ?>
          <div class="tarjeta mb-tarjeta">
            <h3>Horario de atención</h3>
            <p>Lunes a viernes de 9:00 a 17:00 h. Respondemos en un máximo de 2 días hábiles.</p>
          </div>
        </div>
      </div>
    </section>
  </main>
<?php include 'footer.php'; ?>
