<?php
session_start();
include 'conexion.php';
include 'funciones.php';

$tablas = ['administrador', 'coordinador', 'docente', 'alumno'];
$msg = "";
$ok  = false;

if (isset($_GET['otra'])) {
  unset($_SESSION['rec_codigo'], $_SESSION['rec_correo'], $_SESSION['rec_tabla'], $_SESSION['rec_hora']);
}

if (isset($_POST['enviar'])) {
  $correo = limpiar($_POST['correo']);
  $existe = "";
  foreach ($tablas as $t) {
    if (contar("SELECT COUNT(*) FROM $t WHERE correo = '$correo'") > 0) {
      $existe = $t;
    }
  }
  if ($existe == "") {
    $msg = "Ese correo no está registrado";
  } else {
    $codigo = rand(100000, 999999);
    $_SESSION['rec_codigo'] = $codigo;
    $_SESSION['rec_correo'] = $correo;
    $_SESSION['rec_tabla']  = $existe;
    $_SESSION['rec_hora']   = time();
    mail($correo, "Código para recuperar tu contraseña - SAPIENS", "Tu código es: $codigo\n\nVence en 15 minutos. Si no lo pediste, ignora este correo.");
    $msg = "Te enviamos un código a $correo";
    $ok  = true;
  }
}

if (isset($_POST['cambiar'])) {
  if (!isset($_SESSION['rec_codigo']) || time() - $_SESSION['rec_hora'] > 900) {
    $msg = "El código venció, pide uno nuevo";
    unset($_SESSION['rec_codigo']);
  } elseif ($_POST['codigo'] != $_SESSION['rec_codigo']) {
    $msg = "El código no es correcto";
  } elseif (strlen($_POST['nueva']) < 8) {
    $msg = "La contraseña debe tener al menos 8 caracteres";
  } elseif ($_POST['nueva'] != $_POST['confirmar']) {
    $msg = "Las contraseñas no coinciden";
  } else {
    $hash   = password_hash($_POST['nueva'], PASSWORD_DEFAULT);
    $tabla  = $_SESSION['rec_tabla'];
    $correo = $_SESSION['rec_correo'];
    mysqli_query($con, "UPDATE $tabla SET contrasena = '$hash' WHERE correo = '$correo'");
    unset($_SESSION['rec_codigo'], $_SESSION['rec_correo'], $_SESSION['rec_tabla'], $_SESSION['rec_hora']);
    header('Location: index.php?cambiada=1#login');
    exit;
  }
}

$titulo = "Recuperar contraseña";
include 'header.php';
?>
  <main class="registro-fondo">
    <?php if (!isset($_SESSION['rec_codigo'])) { ?>
      <form class="login" method="post">
        <h2>Recuperar contraseña</h2>
        <p class="sub">Escribe tu correo y te mandamos un código</p>

        <label>Correo</label>
        <input type="email" name="correo" placeholder="tucorreo@uthh.edu.mx" required>

        <?php if ($msg) { ?><p class="mensaje error"><?= $msg ?></p><?php } ?>
        <button type="submit" name="enviar" class="btn btn-primario">Enviar código</button>

        <p class="registro"><a href="index.php#login">Volver a iniciar sesión</a></p>
      </form>
    <?php } else { ?>
      <form class="login" method="post">
        <h2>Nueva contraseña</h2>
        <p class="sub">Revisa tu correo <?= $_SESSION['rec_correo'] ?></p>

        <label>Código</label>
        <input type="text" name="codigo" placeholder="123456" maxlength="6" required>

        <label>Nueva contraseña</label>
        <input type="password" name="nueva" placeholder="Mínimo 8 caracteres" required>

        <label>Confirmar contraseña</label>
        <input type="password" name="confirmar" placeholder="Repite la contraseña" required>

        <?php if ($msg) { ?><p class="mensaje <?= $ok ? 'ok' : 'error' ?>"><?= $msg ?></p><?php } ?>
        <button type="submit" name="cambiar" class="btn btn-primario">Cambiar contraseña</button>

        <p class="registro"><a href="recuperar.php?otra=1">Usar otro correo</a></p>
      </form>
    <?php } ?>
  </main>
<?php include 'footer.php'; ?>
