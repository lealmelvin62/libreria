<?php
session_start();
include 'conexion.php';

// Procesar agregados al carrito
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'agregar_carrito') {
    if (!isset($_SESSION['usuario_id'])) {
        $mensaje_carrito = "⚠️ Debes iniciar sesión para agregar al carrito.";
    } else {
        $usuario_id = $_SESSION['usuario_id'];
        $libro_id = $_POST['libro_id'];
        $cantidad = intval($_POST['cantidad']);

        $stmt = $conn->prepare("SELECT precio FROM libros WHERE id = ?");
        $stmt->execute([$libro_id]);
        $libro = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($libro) {
            $precio = $libro['precio'];
            $total = $precio * $cantidad;

            $stmt = $conn->prepare("INSERT INTO carrito (usuario_id, libro_id, cantidad, monto_total) VALUES (?, ?, ?, ?)");
            $stmt->execute([$usuario_id, $libro_id, $cantidad, $total]);

            $mensaje_carrito = "✅ Libro agregado al carrito.";
        } else {
            $mensaje_carrito = "❌ Libro no encontrado.";
        }
    }
}


// Consultar libros
$stmt = $conn->query("SELECT * FROM libros");
$libros = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'eliminar_item') {
    if (isset($_SESSION['usuario_id'])) {
        $item_id = intval($_POST['item_id']);
        $usuario_id = $_SESSION['usuario_id'];

        $stmt = $conn->prepare("DELETE FROM carrito WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$item_id, $usuario_id]);

        $mensaje_carrito = "✅ Libro eliminado del carrito.";
    }
}

// Consultar carrito
$carrito = [];
if (isset($_SESSION['usuario_id'])) {
    $usuario_id = $_SESSION['usuario_id'];
    $stmt = $conn->prepare("
        SELECT c.id, l.titulo, c.cantidad, c.monto_total 
        FROM carrito c 
        JOIN libros l ON c.libro_id = l.id 
        WHERE c.usuario_id = ?
    ");
    $stmt->execute([$usuario_id]);
    $carrito = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Librería en Línea - Proyecto Final</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
 <style>
  body {
    padding-top: 60px;
    background-image: url('img/fondo.jpg');
    background-size: cover;
    background-position: center;
    background-attachment: fixed;
    position: relative;
  }

  body::before {
    content: "";
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background-color: rgba(255, 255, 255, 0.7); /* Capa blanca semitransparente */
    z-index: -1; /* Detrás del contenido */
  }
</style>

</head>
<body>
  <header class="bg-primary text-white text-center py-4">
    <h1>Librería en Línea</h1>
    <p>Encuentra tus libros favoritos de forma rápida y segura</p>
  </header>

  <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
    <div class="container-fluid">
      <a class="navbar-brand" href="#">Librería</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <li class="nav-item"><a class="nav-link active" href="#">Inicio</a></li>
          <li class="nav-item"><a class="nav-link" href="#novedades">Novedades</a></li>
          <li class="nav-item"><a class="nav-link" href="#carrito">Carrito</a></li>
        </ul>
        <?php if (isset($_SESSION['usuario_nombre'])): ?>
          <span class="text-white me-2">Hola, <?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?></span>
          <a href="logout.php" class="btn btn-outline-light">Cerrar Sesión</a>
        <?php else: ?>
          <a href="registrousuario.html" class="btn btn-outline-light">Registrar Usuario</a>
        <?php endif; ?>
      </div>
    </div>
  </nav>

  <main class="container mt-4">
    <?php if (isset($mensaje_carrito)): ?>
      <div class="alert alert-info">
        <?php echo $mensaje_carrito; ?>
      </div>
    <?php endif; ?>

    <section class="mb-5">
      <h2>Bienvenido a nuestra librería</h2>
      <p>Compra libros en línea con toda seguridad y rapidez. Consulta nuestras novedades y arma tu carrito de compra.</p>
    </section>
    <?php if (isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'admin'): ?>
  <div class="mb-4">
    <a href="registro_libro.php" class="btn btn-warning">Registrar nuevo libro</a>
  </div>
<?php endif; ?>

    <section id="novedades" class="row">
      <h3 class="mb-4">Novedades</h3>
      <?php if (count($libros) === 0): ?>
        <p>No hay libros registrados aún.</p>
      <?php else: ?>
        <?php foreach ($libros as $libro): ?>
          <div class="col-md-4 mb-4">
            <div class="card h-100">
              <img src="img/<?php echo htmlspecialchars($libro['imagen']); ?>" class="card-img-top" alt="Portada de <?php echo htmlspecialchars($libro['titulo']); ?>" style="height: 300px; object-fit: cover;">
              <div class="card-body">
                <h5 class="card-title"><?php echo htmlspecialchars($libro['titulo']); ?></h5>
                <p class="card-text">Autor: <?php echo htmlspecialchars($libro['autor']); ?></p>
                <p class="card-text">Precio: $<?php echo number_format($libro['precio'], 0, ',', '.'); ?></p>
                <form method="post">
                  <input type="hidden" name="accion" value="agregar_carrito">
                  <input type="hidden" name="libro_id" value="<?php echo $libro['id']; ?>">
                  <input type="number" name="cantidad" class="form-control mb-2" value="1" min="1">
                  <button type="submit" class="btn btn-success w-100">Agregar al carrito</button>
                </form>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>

    <section id="carrito" class="mt-5">
      <h3>Tu Carrito</h3>
      <?php if (!isset($_SESSION['usuario_id'])): ?>
        <p>Inicia sesión para ver tu carrito.</p>
      <?php elseif (empty($carrito)): ?>
        <p>Tu carrito está vacío.</p>
      <?php else: ?>
       <table class="table">
  <thead>
    <tr>
      <th>Título</th>
      <th>Cantidad</th>
      <th>Subtotal</th>
      <th>Acción</th> <!-- Nueva columna -->
    </tr>
  </thead>
  <tbody>
    <?php 
    $totalGeneral = 0;
    foreach ($carrito as $item): 
      $totalGeneral += $item['monto_total'];
    ?>
      <tr>
        <td><?php echo htmlspecialchars($item['titulo']); ?></td>
        <td><?php echo $item['cantidad']; ?></td>
        <td>$<?php echo number_format($item['monto_total'], 0, ',', '.'); ?></td>
        <td>
          <form method="post" style="display:inline;">
            <input type="hidden" name="accion" value="eliminar_item">
            <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <tr class="table-success">
      <td colspan="3" class="text-end"><strong>Total a pagar:</strong></td>
      <td><strong>$<?php echo number_format($totalGeneral, 0, ',', '.'); ?></strong></td>
    </tr>
  </tbody>
</table>

    <?php 
    $totalGeneral = 0;
    foreach ($carrito as $item): 
      $totalGeneral += $item['monto_total'];
    ?>
   
    <?php endforeach; ?>
    <tr class="table-success">
      <td colspan="2" class="text-end"><strong>Total a pagar:</strong></td>
      <td><strong>$<?php echo number_format($totalGeneral, 0, ',', '.'); ?></strong></td>
    </tr>
  </tbody>
</table>

      <?php endif; ?>
    </section>

    <?php if (!isset($_SESSION['usuario_id'])): ?>
    <section class="mt-5">
      <h3>Iniciar Sesión</h3>
      <form id="loginForm" action="login.php" method="POST" class="w-50">
        <div class="mb-3">
          <label for="email" class="form-label">Correo electrónico</label>
          <input type="email" class="form-control" id="email" name="email" required>
        </div>
        <div class="mb-3">
          <label for="password" class="form-label">Contraseña</label>
          <input type="password" class="form-control" id="password" name="password" required>
          <div id="passwordHelp" class="form-text text-danger"></div>
        </div>
        <button type="submit" class="btn btn-primary">Iniciar Sesión</button>
      </form>
    </section>
    <?php endif; ?>
  </main>

  <footer>
    <p>&copy; 2025 Librería en Línea. Todos los derechos reservados.</p>
  </footer>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Validación de contraseña segura
    document.getElementById('password')?.addEventListener('input', function () {
      const password = this.value;
      const help = document.getElementById('passwordHelp');
      const regex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{6,}$/;
      help.textContent = !regex.test(password)
        ? 'La contraseña debe tener al menos 6 caracteres, incluir una mayúscula, una minúscula y un número.'
        : '';
    });
  </script>
  <script src="js/validaciones.js"></script>
  <script src="js/carrito.js"></script>
</body>
</html>