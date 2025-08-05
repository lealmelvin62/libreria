<?php if (isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'admin'): ?>
  <li class="nav-item"><a class="nav-link" href="registro_libros.php">Registrar Libros</a></li>
<?php endif; ?>