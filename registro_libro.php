<?php
session_start();
include 'conexion.php';

// Verificar si es admin
if (!isset($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] !== 'admin') {
    echo "<p style='color:red;'>Acceso denegado. Solo el administrador puede registrar libros.</p>";
    exit;
}

$mensaje = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = $_POST['titulo'] ?? '';
    $autor = $_POST['autor'] ?? '';
    $precio = $_POST['precio'] ?? 0;
    $cantidad = $_POST['cantidad'] ?? 0;

    // Procesar imagen
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === 0) {
        $nombreImagen = basename($_FILES['imagen']['name']);
        $rutaDestino = 'img/' . $nombreImagen;

        // Mover la imagen al servidor
        if (move_uploaded_file($_FILES['imagen']['tmp_name'], $rutaDestino)) {
            try {
                $stmt = $conn->prepare("INSERT INTO libros (titulo, autor, precio, cantidad, imagen) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$titulo, $autor, $precio, $cantidad, $nombreImagen]);
                $mensaje = "<p class='text-success'>✅ Libro registrado correctamente.</p>";
            } catch (PDOException $e) {
                $mensaje = "<p class='text-danger'>❌ Error al registrar: " . $e->getMessage() . "</p>";
            }
        } else {
            $mensaje = "<p class='text-danger'>❌ Error al subir la imagen.</p>";
        }
    } else {
        $mensaje = "<p class='text-danger'>❌ Debes seleccionar una imagen válida.</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registrar Libro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light p-4">
    <div class="container">
        <h2 class="mb-4">Registrar Nuevo Libro</h2>

        <?php if ($mensaje) echo $mensaje; ?>

        <form action="registro_libro.php" method="POST" enctype="multipart/form-data" class="bg-white p-4 rounded shadow-sm">
            <div class="mb-3">
                <label for="titulo" class="form-label">Título</label>
                <input type="text" name="titulo" id="titulo" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="autor" class="form-label">Autor</label>
                <input type="text" name="autor" id="autor" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="precio" class="form-label">Precio</label>
                <input type="number" name="precio" id="precio" class="form-control" step="0.01" required>
            </div>
            <div class="mb-3">
                <label for="cantidad" class="form-label">Cantidad</label>
                <input type="number" name="cantidad" id="cantidad" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="imagen" class="form-label">Imagen del libro</label>
                <input type="file" name="imagen" id="imagen" class="form-control" accept="image/*" required>
            </div>
            <button type="submit" class="btn btn-primary">Registrar Libro</button>
            <a href="index.php" class="btn btn-secondary ms-2">Volver al inicio</a>
        </form>
    </div>
</body>
</html>