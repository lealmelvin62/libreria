<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.html");
    exit();
}

include 'conexion.php';

$usuario_id = $_SESSION['usuario_id'];
$mensaje = "";

// Procesar agregar/modificar/eliminar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['agregar'])) {
        $libro_id = $_POST['libro_id'];
        $cantidad = (int)$_POST['cantidad'];

        // Obtener precio del libro
        $stmt = $conn->prepare("SELECT precio, cantidad FROM libros WHERE id = ?");
        $stmt->execute([$libro_id]);
        $libro = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$libro) {
            $mensaje = "Libro no encontrado.";
        } elseif ($cantidad < 1 || $cantidad > $libro['cantidad']) {
            $mensaje = "Cantidad inválida o supera inventario.";
        } else {
            $monto_total = $libro['precio'] * $cantidad;

            // Verificar si ya está en el carrito
            $stmt = $conn->prepare("SELECT id, cantidad FROM carrito WHERE usuario_id = ? AND libro_id = ?");
            $stmt->execute([$usuario_id, $libro_id]);
            $existe = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existe) {
                // Actualizar cantidad y monto
                $nueva_cantidad = $existe['cantidad'] + $cantidad;
                if ($nueva_cantidad > $libro['cantidad']) {
                    $mensaje = "Cantidad total supera inventario.";
                } else {
                    $nuevo_monto = $libro['precio'] * $nueva_cantidad;
                    $stmt = $conn->prepare("UPDATE carrito SET cantidad = ?, monto_total = ? WHERE id = ?");
                    $stmt->execute([$nueva_cantidad, $nuevo_monto, $existe['id']]);
                    $mensaje = "Carrito actualizado correctamente.";
                }
            } else {
                // Insertar nuevo
                $stmt = $conn->prepare("INSERT INTO carrito (usuario_id, libro_id, cantidad, monto_total) VALUES (?, ?, ?, ?)");
                $stmt->execute([$usuario_id, $libro_id, $cantidad, $monto_total]);
                $mensaje = "Libro agregado al carrito.";
            }
        }
    }

    if (isset($_POST['eliminar'])) {
        $carrito_id = $_POST['carrito_id'];
        $stmt = $conn->prepare("DELETE FROM carrito WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$carrito_id, $usuario_id]);
        $mensaje = "Item eliminado del carrito.";
    }
}

// Obtener libros para el select
$stmt = $conn->query("SELECT * FROM libros");
$libros = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener carrito del usuario
$stmt = $conn->prepare("SELECT c.id as carrito_id, l.titulo, c.cantidad, c.monto_total FROM carrito c JOIN libros l ON c.libro_id = l.id WHERE c.usuario_id = ?");
$stmt->execute([$usuario_id]);
$carrito = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Carrito de Compras</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body>
<div class="container mt-4">
    <h2>Carrito de Compras</h2>

    <?php if ($mensaje): ?>
        <div class="alert alert-info"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>

    <form action="carrito.php" method="POST" class="mb-4">
        <div class="mb-3">
            <label for="libro_id" class="form-label">Selecciona un libro</label>
            <select name="libro_id" id="libro_id" class="form-select" required>
                <option value="">-- Elige un libro --</option>
                <?php foreach ($libros as $libro): ?>
                    <option value="<?php echo $libro['id']; ?>" data-precio="<?php echo $libro['precio']; ?>">
                        <?php echo htmlspecialchars($libro['titulo']); ?> - $<?php echo number_format($libro['precio'], 2, ',', '.'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label for="cantidad" class="form-label">Cantidad</label>
            <input type="number" min="1" value="1" class="form-control" id="cantidad" name="cantidad" required />
        </div>
        <div class="mb-3">
            <label for="monto_total" class="form-label">Monto Total</label>
            <input type="text" id="monto_total" name="monto_total" readonly class="form-control" />
        </div>
        <button type="submit" name="agregar" class="btn btn-primary">Agregar al Carrito</button>
    </form>

    <h3>Tu carrito</h3>
    <?php if (count($carrito) == 0): ?>
        <p>No tienes productos en el carrito.</p>
    <?php else: ?>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Libro</th>
                    <th>Cantidad</th>
                    <th>Monto Total</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($carrito as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['titulo']); ?></td>
                        <td><?php echo $item['cantidad']; ?></td>
                        <td>$<?php echo number_format($item['monto_total'], 2, ',', '.'); ?></td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="carrito_id" value="<?php echo $item['carrito_id']; ?>" />
                                <button type="submit" name="eliminar" class="btn btn-danger btn-sm" onclick="return confirm('¿Eliminar este ítem?');">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <p><a href="dashboard.php" class="btn btn-secondary">Volver</a></p>
</div>

<script src="js/carrito.js"></script>
<script>
    // Actualizar monto cuando cambia libro o cantidad
    document.addEventListener('DOMContentLoaded', function () {
        const libroSelect = document.getElementById('libro_id');
        const cantidadInput = document.getElementById('cantidad');
        const montoInput = document.getElementById('monto_total');

        function actualizarMonto() {
            const precio = libroSelect.options[libroSelect.selectedIndex]?.getAttribute('data-precio');
            const cantidad = parseInt(cantidadInput.value) || 0;
            if (precio) {
                const total = parseFloat(precio) * cantidad;
                montoInput.value = total.toFixed(2);
            } else {
                montoInput.value = '';
            }
        }

        libroSelect.addEventListener('change', actualizarMonto);
        cantidadInput.addEventListener('input', actualizarMonto);

        actualizarMonto();
    });
</script>
<script src="js/carrito.js"></script>
</body>
</html>
