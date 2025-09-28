<?php
session_start();
require 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $rol = $_POST['rol'];

    // Consulta para buscar al usuario por email
    $sql = "SELECT * FROM usuarios WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // Verificar contraseña
        if (password_verify($password, $user['password'])) {
            // Verificar que el rol seleccionado coincide con el del usuario
            if ($user['rol'] === $rol) {
                // Guardar datos en la sesión
                $_SESSION['usuario_id'] = $user['id'];
                $_SESSION['usuario'] = $user['nombre'];
                $_SESSION['rol'] = $user['rol'];

                // Redirigir según el rol
                if ($rol === "Administrador") {
                    header("Location: admin.php");
                } elseif ($rol === "Cliente") {
                    header("Location: cliente.php");
                } elseif ($rol === "Tecnico") {
                    header("Location: tecnico.php");
                }
                exit();
            } else {
                $error = "El rol seleccionado no coincide con el usuario.";
            }
        } else {
            $error = "Contraseña incorrecta.";
        }
    } else {
        $error = "Usuario no encontrado.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Mesa de Ayuda</title>
    <link rel="stylesheet" href="css/estilos_index.css">
</head>
<body>
    <div class="container">
        <h2>Iniciar Sesión</h2>
        <?php if(isset($error)) echo "<p class='error-message'>$error</p>"; ?>

        <form method="POST" action="">
            <label for="email">Email:</label>
            <input type="email" name="email" id="email" required>

            <label for="password">Contraseña:</label>
            <input type="password" name="password" id="password" required>

            <label for="rol">Rol:</label>
            <select name="rol" id="rol" required>
                <option value="Administrador">Administrador</option>
                <option value="Cliente">Cliente</option>
                <option value="Tecnico">Tecnico</option>
            </select>

            <button type="submit">Entrar</button>
        </form>

        <p><a href="register.php">Registrarse</a></p>
    </div>
</body>
</html>
