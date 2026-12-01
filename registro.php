<?php
include 'conexion.php';
include 'funciones.php';
$err = [];
$ok  = false;

if ($_POST) {
  $rol    = $_POST['rol'];
  $nombre = limpiar($_POST['nombre']);
  $ap     = limpiar($_POST['apellido_paterno']);
  $am     = limpiar($_POST['apellido_materno']);
  $correo = limpiar($_POST['correo']);
  $pass   = $_POST['pass'];
  $pass2  = $_POST['pass2'];

  $existe = contar("SELECT
      (SELECT COUNT(*) FROM alumno WHERE correo = '$correo') +
      (SELECT COUNT(*) FROM docente WHERE correo = '$correo') +
      (SELECT COUNT(*) FROM coordinador WHERE correo = '$correo') +
      (SELECT COUNT(*) FROM administrador WHERE correo = '$correo')");

  if ($nombre == '') {
    $err['nombre'] = "Escribe tu nombre";
  }
  if ($ap == '') {
    $err['ap'] = "Escribe tu apellido paterno";
  }
  if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    $err['correo'] = "Escribe un correo válido, ej. tucorreo@uthh.edu.mx";
  } elseif ($existe > 0) {
    $err['correo'] = "Ese correo ya está registrado";
  }
  if (strlen($pass) < 8) {
    $err['pass'] = "La contraseña debe tener al menos 8 caracteres";
  }
  if ($pass != $pass2) {
    $err['pass2'] = "Las contraseñas no coinciden";
  }

  if (count($err) == 0) {
    $hash = password_hash($pass, PASSWORD_DEFAULT);

    if ($rol == 'alumno') {
      mysqli_query($con, "INSERT INTO alumno (nombre, apellido_paterno, apellido_materno, correo, contrasena)
                          VALUES ('$nombre', '$ap', '$am', '$correo', '$hash')");
    }

    if ($rol == 'coordinador') {
      $codigo = 'SAP-' . strtoupper(substr(md5(time()), 0, 5));
      mysqli_query($con, "INSERT INTO coordinador (nombre, apellido_paterno, apellido_materno, correo, contrasena, codigo_vinculo)
                          VALUES ('$nombre', '$ap', '$am', '$correo', '$hash', '$codigo')");
    }

    if ($rol == 'docente') {
      mysqli_query($con, "INSERT INTO docente (nombre, apellido_paterno, apellido_materno, correo, contrasena)
                          VALUES ('$nombre', '$ap', '$am', '$correo', '$hash')");
    }

    $ok = true;
    $_POST = [];
  }
}

$titulo = "Registrarme";
include 'header.php';
?>
  <main class="registro-fondo">
    <form class="login" method="post" novalidate>
      <h2>Crear cuenta</h2>
      <p class="sub">Llena tus datos para registrarte</p>

      <?php if ($ok) { ?>
        <p class="mensaje ok">Cuenta creada, ya puedes <a href="index.php#login">iniciar sesión</a></p>
      <?php } ?>

      <label>Soy</label>
      <select name="rol">
        <option value="alumno">Alumno</option>
        <option value="docente" <?= ($_POST['rol'] ?? '') == 'docente' ? 'selected' : '' ?>>Docente</option>
        <option value="coordinador" <?= ($_POST['rol'] ?? '') == 'coordinador' ? 'selected' : '' ?>>Coordinador</option>
      </select>

      <label>Nombre(s)</label>
      <input type="text" name="nombre" placeholder="Tu nombre" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" class="<?= isset($err['nombre']) ? 'invalido' : '' ?>">
      <?php if (isset($err['nombre'])) { ?><small class="error-campo"><?= $err['nombre'] ?></small><?php } ?>

      <label>Apellido paterno</label>
      <input type="text" name="apellido_paterno" value="<?= htmlspecialchars($_POST['apellido_paterno'] ?? '') ?>" class="<?= isset($err['ap']) ? 'invalido' : '' ?>">
      <?php if (isset($err['ap'])) { ?><small class="error-campo"><?= $err['ap'] ?></small><?php } ?>

      <label>Apellido materno</label>
      <input type="text" name="apellido_materno" value="<?= htmlspecialchars($_POST['apellido_materno'] ?? '') ?>">

      <label>Correo</label>
      <input type="text" name="correo" placeholder="tucorreo@ejemplo.com" value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>" class="<?= isset($err['correo']) ? 'invalido' : '' ?>">
      <?php if (isset($err['correo'])) { ?><small class="error-campo"><?= $err['correo'] ?></small><?php } ?>

      <label>Contraseña</label>
      <input type="password" name="pass" placeholder="Mínimo 8 caracteres" class="<?= isset($err['pass']) ? 'invalido' : '' ?>">
      <?php if (isset($err['pass'])) { ?><small class="error-campo"><?= $err['pass'] ?></small><?php } ?>

      <label>Confirmar contraseña</label>
      <input type="password" name="pass2" placeholder="••••••••••" class="<?= isset($err['pass2']) ? 'invalido' : '' ?>">
      <?php if (isset($err['pass2'])) { ?><small class="error-campo"><?= $err['pass2'] ?></small><?php } ?>

      <button type="submit" class="btn btn-primario">Registrarme</button>

      <p class="registro">¿Ya tienes cuenta? <a href="index.php#login">Inicia sesión</a></p>
    </form>
  </main>
<?php include 'footer.php'; ?>
