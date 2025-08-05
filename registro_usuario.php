<?php
// registro_usuario.php
include 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = $_POST['nombre'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $direccion = $_POST['direccion'];
    $telefono = $_POST['telefono'];

    try {
        $stmt = $conn->prepare("INSERT INTO usuarios (nombre, email, contraseña, direccion, telefono) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$nombre, $email, $password, $direccion, $telefono]);
        echo "<p>Usuario registrado correctamente.</p>";
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
?>
