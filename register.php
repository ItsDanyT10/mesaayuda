<?php
require 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $rol = "Cliente"; // ✅ Rol por defecto

    // Validar contraseñas
    if ($password !== $confirm_password) {
        $mensaje = "<p class='message error'>❌ Las contraseñas no coinciden.</p>";
    } else {
        // Hash de la contraseña
        $password_hash = password_hash($password, PASSWORD_BCRYPT);

        // Validar si el correo ya existe
        $check = $conn->prepare("SELECT id FROM usuarios WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $mensaje = "<p class='message error'>❌ El email ya está registrado.</p>";
        } else {
            $sql = "INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssss", $nombre, $email, $password_hash, $rol);

            if ($stmt->execute()) {
                $mensaje = "<p class='message success'>✅ Usuario registrado con éxito</p>";
            } else {
                $mensaje = "<p class='message error'>❌ Error: " . $stmt->error . "</p>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Mesa de Ayuda</title>
    <link rel="stylesheet" href="css/estilos_register.css">
</head>
<body>
    <div class="container">
        <h2>Registro de Usuario</h2>
        <?php if(isset($mensaje)) echo $mensaje; ?>

        <form method="POST" action="">
            <label for="nombre">Nombre:</label>
            <input type="text" name="nombre" id="nombre" required>

            <label for="email">Email:</label>
            <input type="email" name="email" id="email" required>

            <label for="password">Contraseña:</label>
            <input type="password" name="password" id="password" required minlength="6">

            <label for="confirm_password">Confirmar Contraseña:</label>
            <input type="password" name="confirm_password" id="confirm_password" required minlength="6">

            <button type="submit">Registrar</button>
        </form>

        <p><a href="index.php">Volver al Login</a></p>
    </div>
</body>
</html>
