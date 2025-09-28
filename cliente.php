<?php
session_start();
require 'db.php';

// Verificar si el usuario ha iniciado sesión y es cliente
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'Cliente') {
    header("Location: index.php");
    exit();
}

$usuario_id = intval($_SESSION['usuario_id']);
$mensaje = "";
if (isset($_SESSION['flash'])) {
    $mensaje = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

$edit_ticket = null;

/* ==========================
   POST: crear / actualizar / eliminar
   ========================== */
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Crear nuevo ticket
    if (isset($_POST['crear_ticket'])) {
        $titulo = trim($_POST['titulo']);
        $descripcion = trim($_POST['descripcion']);

        $stmt = $conn->prepare("INSERT INTO tickets (usuario_id, titulo, descripcion, estado, tecnico_id) VALUES (?, ?, ?, 'Pendiente', NULL)");
        $stmt->bind_param("iss", $usuario_id, $titulo, $descripcion);
        if ($stmt->execute()) {
            $_SESSION['flash'] = "✅ Ticket creado correctamente.";
        } else {
            $_SESSION['flash'] = "❌ Error al crear el ticket.";
        }
        header("Location: cliente.php");
        exit();
    }

    // Actualizar ticket
    if (isset($_POST['actualizar_ticket'])) {
        $ticket_id = intval($_POST['ticket_id']);
        $titulo = trim($_POST['titulo']);
        $descripcion = trim($_POST['descripcion']);

        $stmt = $conn->prepare("UPDATE tickets SET titulo = ?, descripcion = ? WHERE id = ? AND usuario_id = ?");
        $stmt->bind_param("ssii", $titulo, $descripcion, $ticket_id, $usuario_id);
        if ($stmt->execute()) {
            $_SESSION['flash'] = "✅ Ticket actualizado correctamente.";
        } else {
            $_SESSION['flash'] = "❌ Error al actualizar el ticket.";
        }
        header("Location: cliente.php");
        exit();
    }

    // Eliminar ticket
    if (isset($_POST['eliminar_ticket'])) {
        $ticket_id = intval($_POST['ticket_id']);

        $stmt = $conn->prepare("DELETE FROM tickets WHERE id = ? AND usuario_id = ?");
        $stmt->bind_param("ii", $ticket_id, $usuario_id);
        if ($stmt->execute()) {
            $_SESSION['flash'] = "🗑️ Ticket eliminado correctamente.";
        } else {
            $_SESSION['flash'] = "❌ Error al eliminar el ticket.";
        }
        header("Location: cliente.php");
        exit();
    }
}

/* ==========================
   GET: editar
   ========================== */
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT id, titulo, descripcion FROM tickets WHERE id = ? AND usuario_id = ?");
    $stmt->bind_param("ii", $edit_id, $usuario_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 1) {
        $edit_ticket = $res->fetch_assoc();
    } else {
        $_SESSION['flash'] = "⚠️ No se encontró el ticket o no tienes permiso para editarlo.";
        header("Location: cliente.php");
        exit();
    }
}

/* ==========================
   Consultar tickets del cliente
   ========================== */
$stmt = $conn->prepare("SELECT t.id, t.titulo, t.descripcion, t.estado, t.fecha_creacion, t.tecnico_id, tec.nombre AS tecnico_nombre
                       FROM tickets t
                       LEFT JOIN usuarios tec ON t.tecnico_id = tec.id
                       WHERE t.usuario_id = ?
                       ORDER BY t.id ASC");
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Cliente</title>
    <link rel="stylesheet" href="css/estilos_cliente.css">
</head>
<body>
    <div class="container">
        <h2>Bienvenido, <?php echo htmlspecialchars($_SESSION['usuario']); ?> (Cliente)</h2>
        <a href="logout.php">Cerrar sesión</a>

        <?php if ($mensaje) echo "<p class='mensaje'>".htmlspecialchars($mensaje)."</p>"; ?>

        <!-- Formulario crear/editar ticket -->
        <h3><?php echo $edit_ticket ? "Editar ticket" : "Crear nuevo ticket"; ?></h3>
        <form method="POST">
            <label for="titulo">Título:</label>
            <input type="text" name="titulo" id="titulo" value="<?php echo $edit_ticket ? htmlspecialchars($edit_ticket['titulo']) : ''; ?>" required>

            <label for="descripcion">Descripción:</label>
            <textarea name="descripcion" id="descripcion" required><?php echo $edit_ticket ? htmlspecialchars($edit_ticket['descripcion']) : ''; ?></textarea>

            <?php if ($edit_ticket): ?>
                <input type="hidden" name="ticket_id" value="<?php echo $edit_ticket['id']; ?>">
                <button type="submit" name="actualizar_ticket">Actualizar Ticket</button>
                <a href="cliente.php" style="background:#e74c3c; margin-left:8px; padding:10px 14px; color:#fff; border-radius:6px; text-decoration:none;">Cancelar</a>
            <?php else: ?>
                <button type="submit" name="crear_ticket">Crear Ticket</button>
            <?php endif; ?>
        </form>

        <!-- Listado de tickets -->
        <h3>Mis Tickets</h3>
        <table>
            <tr>
                <th>ID</th>
                <th>Título</th>
                <th>Descripción</th>
                <th>Estado</th>
                <th>Técnico asignado</th>
                <th>Fecha</th>
                <th>Acciones</th>
            </tr>
            <?php while ($ticket = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $ticket['id']; ?></td>
                    <td><?php echo htmlspecialchars($ticket['titulo']); ?></td>
                    <td><?php echo htmlspecialchars($ticket['descripcion']); ?></td>
                    <td><?php echo htmlspecialchars($ticket['estado']); ?></td>
                    <td><?php echo $ticket['tecnico_id'] ? htmlspecialchars($ticket['tecnico_nombre']) : "No asignado"; ?></td>
                    <td><?php echo $ticket['fecha_creacion']; ?></td>
                    <td>
                        <a href="cliente.php?edit=<?php echo $ticket['id']; ?>">Editar</a> |
                        <form method="POST" style="display:inline;" onsubmit="return confirm('¿Seguro que quieres eliminar este ticket?')">
                            <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                            <button type="submit" name="eliminar_ticket" style="background:#e74c3c;">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
</body>
</html>
