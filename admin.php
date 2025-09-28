<?php
session_start();
require 'db.php';

// Verificar si es admin
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'Administrador') {
    header("Location: index.php");
    exit();
}

// Mensaje flash
$mensaje = "";
if (isset($_SESSION['flash'])) {
    $mensaje = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

/* ==========================
   ACCIONES (POST)
   ========================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1) Cambiar rol
    if (isset($_POST['cambiar_rol'])) {
        $usuario_id = intval($_POST['usuario_id']);
        $nuevo_rol = $_POST['rol'];

        $stmt = $conn->prepare("SELECT rol FROM usuarios WHERE id = ?");
        $stmt->bind_param("i", $usuario_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $u = $res->fetch_assoc();

        if ($u && $u['rol'] !== 'Administrador') {
            $stmt2 = $conn->prepare("UPDATE usuarios SET rol = ? WHERE id = ?");
            $stmt2->bind_param("si", $nuevo_rol, $usuario_id);
            if ($stmt2->execute()) {
                $_SESSION['flash'] = "✅ Rol actualizado correctamente.";
            } else {
                $_SESSION['flash'] = "❌ Error al actualizar el rol.";
            }
        } else {
            $_SESSION['flash'] = "⚠️ No puedes cambiar el rol de un Administrador.";
        }

        header("Location: admin.php");
        exit();
    }

    // 2) Eliminar usuario
    if (isset($_POST['eliminar_usuario'])) {
        $usuario_id = intval($_POST['usuario_id']);

        $stmt = $conn->prepare("SELECT rol FROM usuarios WHERE id = ?");
        $stmt->bind_param("i", $usuario_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $u = $res->fetch_assoc();

        if ($u && $u['rol'] !== 'Administrador' && $usuario_id !== intval($_SESSION['usuario_id'])) {
            $stmt2 = $conn->prepare("DELETE FROM usuarios WHERE id = ?");
            $stmt2->bind_param("i", $usuario_id);
            if ($stmt2->execute()) {
                $_SESSION['flash'] = "🗑️ Usuario eliminado correctamente.";
            } else {
                $_SESSION['flash'] = "❌ Error al eliminar el usuario.";
            }
        } else {
            $_SESSION['flash'] = "⚠️ No puedes eliminar este usuario (Administrador o tu propio usuario).";
        }

        header("Location: admin.php");
        exit();
    }

    // 3) Asignar técnico
    if (isset($_POST['asignar_tecnico'])) {
        $ticket_id = intval($_POST['ticket_id']);
        $tecnico_id = intval($_POST['tecnico_id']);

        $stmt = $conn->prepare("SELECT rol FROM usuarios WHERE id = ?");
        $stmt->bind_param("i", $tecnico_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $t = $res->fetch_assoc();

        if ($t && $t['rol'] === 'Tecnico') {
            $stmt2 = $conn->prepare("UPDATE tickets SET tecnico_id = ? WHERE id = ?");
            $stmt2->bind_param("ii", $tecnico_id, $ticket_id);
            if ($stmt2->execute()) {
                $_SESSION['flash'] = "✅ Técnico asignado correctamente.";
            } else {
                $_SESSION['flash'] = "❌ Error al asignar técnico.";
            }
        } else {
            $_SESSION['flash'] = "⚠️ Técnico inválido.";
        }

        header("Location: admin.php");
        exit();
    }

    // 4) Registrar nuevo técnico
    if (isset($_POST['registrar_tecnico'])) {
        $nombre = trim($_POST['nombre']);
        $email = trim($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $rol = "Tecnico";

        $stmt = $conn->prepare("INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $nombre, $email, $password, $rol);
        if ($stmt->execute()) {
            $_SESSION['flash'] = "✅ Técnico registrado correctamente.";
        } else {
            $_SESSION['flash'] = "❌ Error al registrar el técnico (email posiblemente duplicado).";
        }

        header("Location: admin.php");
        exit();
    }

    // 5) Cambiar estado ticket
    if (isset($_POST['cambiar_estado'])) {
        $ticket_id = intval($_POST['ticket_id']);
        $nuevo_estado = $_POST['estado'];

        $stmt = $conn->prepare("UPDATE tickets SET estado = ? WHERE id = ?");
        $stmt->bind_param("si", $nuevo_estado, $ticket_id);
        if ($stmt->execute()) {
            $_SESSION['flash'] = "✅ Estado del ticket actualizado.";
        } else {
            $_SESSION['flash'] = "❌ Error al actualizar estado.";
        }
        header("Location: admin.php");
        exit();
    }
}

/* ==========================
   CONSULTAS ORDENADAS POR ID
   ========================== */
$usuarios = $conn->query("SELECT * FROM usuarios ORDER BY id ASC");
$tickets = $conn->query("SELECT t.id, t.titulo, t.descripcion, t.estado, t.fecha_creacion,
                                u.nombre AS cliente, tec.nombre AS tecnico
                         FROM tickets t
                         JOIN usuarios u ON t.usuario_id = u.id
                         LEFT JOIN usuarios tec ON t.tecnico_id = tec.id
                         ORDER BY t.id ASC");
$tecnicos = $conn->query("SELECT id, nombre FROM usuarios WHERE rol = 'Tecnico' ORDER BY nombre ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administrador</title>
    <link rel="stylesheet" href="css/estilos_admin.css">
</head>
<body>
    <div class="container">
        <h2>Panel de Administración</h2>
        <a href="logout.php">Cerrar sesión</a>

        <?php if ($mensaje) echo "<p class='mensaje'>".htmlspecialchars($mensaje)."</p>"; ?>

        <!-- GESTIÓN DE USUARIOS -->
        <h3>Usuarios registrados</h3>
        <table>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Email</th>
                <th>Rol</th>
                <th>Cambiar rol</th>
                <th>Eliminar</th>
            </tr>
            <?php while ($u = $usuarios->fetch_assoc()): ?>
                <tr>
                    <td><?= $u['id'] ?></td>
                    <td><?= htmlspecialchars($u['nombre']) ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><?= $u['rol'] ?></td>
                    <td>
                        <?php if ($u['rol'] !== 'Administrador'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="usuario_id" value="<?= $u['id'] ?>">
                                <select name="rol">
                                    <option value="Cliente" <?= $u['rol'] === 'Cliente' ? 'selected' : '' ?>>Cliente</option>
                                    <option value="Tecnico" <?= $u['rol'] === 'Tecnico' ? 'selected' : '' ?>>Técnico</option>
                                </select>
                                <button type="submit" name="cambiar_rol">Guardar</button>
                            </form>
                        <?php else: ?>
                            <em>No editable</em>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($u['rol'] !== 'Administrador' && intval($u['id']) !== intval($_SESSION['usuario_id'])): ?>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('¿Seguro que quieres eliminar este usuario?')">
                                <input type="hidden" name="usuario_id" value="<?= $u['id'] ?>">
                                <button type="submit" name="eliminar_usuario" style="background:#e74c3c;">Eliminar</button>
                            </form>
                        <?php else: ?>
                            <em>No eliminable</em>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>

        <!-- GESTIÓN DE TICKETS -->
        <h3>Tickets</h3>
        <table>
            <tr>
                <th>ID</th>
                <th>Cliente</th>
                <th>Título</th>
                <th>Descripción</th>
                <th>Estado</th>
                <th>Técnico</th>
                <th>Asignar técnico</th>
            </tr>
            <?php while ($t = $tickets->fetch_assoc()): ?>
                <tr>
                    <td><?= $t['id'] ?></td>
                    <td><?= htmlspecialchars($t['cliente']) ?></td>
                    <td><?= htmlspecialchars($t['titulo']) ?></td>
                    <td><?= htmlspecialchars($t['descripcion']) ?></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="ticket_id" value="<?= $t['id'] ?>">
                            <select name="estado" onchange="this.form.submit()">
                                <option value="Pendiente" <?= $t['estado'] === 'Pendiente' ? 'selected' : '' ?>>Pendiente</option>
                                <option value="Abierto" <?= $t['estado'] === 'Abierto' ? 'selected' : '' ?>>Abierto</option>
                                <option value="Resuelto" <?= $t['estado'] === 'Resuelto' ? 'selected' : '' ?>>Resuelto</option>
                            </select>
                            <input type="hidden" name="cambiar_estado" value="1">
                        </form>
                    </td>
                    <td><?= $t['tecnico'] ? htmlspecialchars($t['tecnico']) : "No asignado" ?></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="ticket_id" value="<?= $t['id'] ?>">
                            <select name="tecnico_id" required>
                                <option value="">Seleccionar técnico</option>
                                <?php
                                $tecnicos->data_seek(0);
                                while ($tec = $tecnicos->fetch_assoc()): ?>
                                    <option value="<?= $tec['id'] ?>"><?= htmlspecialchars($tec['nombre']) ?></option>
                                <?php endwhile; ?>
                            </select>
                            <button type="submit" name="asignar_tecnico">Asignar</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>

        <!-- REGISTRAR NUEVO TÉCNICO -->
        <h3>Registrar nuevo técnico</h3>
        <form method="POST">
            <label>Nombre:</label>
            <input type="text" name="nombre" required>

            <label>Email:</label>
            <input type="email" name="email" required>

            <label>Contraseña:</label>
            <input type="password" name="password" required>

            <button type="submit" name="registrar_tecnico">Registrar Técnico</button>
        </form>
    </div>
</body>
</html>
