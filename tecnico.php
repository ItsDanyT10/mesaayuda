<?php
session_start();
require 'db.php';

// Verificar si el usuario ha iniciado sesión y es Técnico
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'Tecnico') {
    header("Location: index.php");
    exit();
}

$tecnico_id = intval($_SESSION['usuario_id']);
$mensaje = "";
if (isset($_SESSION['flash'])) {
    $mensaje = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

/* ==========================
   POST: Cambiar estado ticket
   ========================== */
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['cambiar_estado'])) {
    $ticket_id = intval($_POST['ticket_id']);
    $nuevo_estado = $_POST['estado'];

    // Solo puede cambiar el estado de tickets asignados a él
    $stmt = $conn->prepare("UPDATE tickets SET estado = ? WHERE id = ? AND tecnico_id = ?");
    $stmt->bind_param("sii", $nuevo_estado, $ticket_id, $tecnico_id);
    if ($stmt->execute()) {
        $_SESSION['flash'] = "✅ Estado del ticket actualizado.";
    } else {
        $_SESSION['flash'] = "❌ Error al actualizar estado.";
    }
    header("Location: tecnico.php");
    exit();
}

/* ==========================
   CONSULTAR tickets asignados al técnico
   ========================== */
$stmt = $conn->prepare("SELECT t.id, t.titulo, t.descripcion, t.estado, t.fecha_creacion,
                               u.nombre AS cliente
                        FROM tickets t
                        JOIN usuarios u ON t.usuario_id = u.id
                        WHERE t.tecnico_id = ?
                        ORDER BY t.id ASC");
$stmt->bind_param("i", $tecnico_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Técnico</title>
    <link rel="stylesheet" href="css/estilos_tecnico.css">
</head>
<body>
    <div class="container">
        <h2>Bienvenido, <?php echo htmlspecialchars($_SESSION['usuario']); ?> (Técnico)</h2>
        <a href="logout.php">Cerrar sesión</a>

        <?php if ($mensaje) echo "<p class='mensaje'>".htmlspecialchars($mensaje)."</p>"; ?>

        <h3>Tickets asignados a ti</h3>
        <table>
            <tr>
                <th>ID</th>
                <th>Cliente</th>
                <th>Título</th>
                <th>Descripción</th>
                <th>Estado</th>
                <th>Fecha</th>
                <th>Cambiar estado</th>
            </tr>
            <?php while ($t = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $t['id']; ?></td>
                    <td><?php echo htmlspecialchars($t['cliente']); ?></td>
                    <td><?php echo htmlspecialchars($t['titulo']); ?></td>
                    <td><?php echo htmlspecialchars($t['descripcion']); ?></td>
                    <td><?php echo htmlspecialchars($t['estado']); ?></td>
                    <td><?php echo $t['fecha_creacion']; ?></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="ticket_id" value="<?php echo $t['id']; ?>">
                            <select name="estado" onchange="this.form.submit()">
                                <option value="Pendiente" <?= $t['estado'] === 'Pendiente' ? 'selected' : '' ?>>Pendiente</option>
                                <option value="Abierto" <?= $t['estado'] === 'Abierto' ? 'selected' : '' ?>>Abierto</option>
                                <option value="Resuelto" <?= $t['estado'] === 'Resuelto' ? 'selected' : '' ?>>Resuelto</option>
                            </select>
                            <input type="hidden" name="cambiar_estado" value="1">
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
</body>
</html>
