<?php
// Mostrar errores para depurar
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Conexión a la base de datos
$host = "localhost";
$usuario_db = "root";
$password_db = "";
$nombre_db = "hr_sl";

$conexion = new mysqli($host, $usuario_db, $password_db, $nombre_db);
if ($conexion->connect_error) {
    die("❌ ERROR DE CONEXIÓN: " . $conexion->connect_error);
}
$conexion->set_charset("utf8mb4");

// Verificar método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("❌ Método no permitido. Usa el formulario de login.");
}

// Capturar datos del formulario
$correo = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// Validar datos
if (empty($correo) || empty($password)) {
    die("<h3 style='color:red;'>❌ Todos los campos son obligatorios.</h3>");
}

// ===============================================
// 🔎 BUSCAR USUARIO EN LA TABLA USUARIO
// ===============================================
$query = "SELECT * FROM usuario WHERE correo_usuario = ?";
$stmt = $conexion->prepare($query);
$stmt->bind_param("s", $correo);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows === 0) {
    echo "<h3 style='color:red;'>❌ No existe una cuenta registrada con ese correo.</h3>";
    echo "<a href='../login.html'>← Volver al inicio de sesión</a>";
    exit();
}

$usuario = $resultado->fetch_assoc();
$stmt->close();

// ===============================================
// 🔐 VERIFICAR CONTRASEÑA
// ===============================================
if (!password_verify($password, $usuario['contraseña'])) {
    echo "<h3 style='color:red;'>❌ Contraseña incorrecta.</h3>";
    echo "<a href='../login.html'>← Intentar de nuevo</a>";
    exit();
}

// ===============================================
// 🔎 DETERMINAR SI ES ESTUDIANTE O PROFESOR
// ===============================================
$tipo_usuario = '';

if (!empty($usuario['Id_estudiante'])) {
    $tipo_usuario = 'ESTUDIANTE';
} elseif (!empty($usuario['Id_profesor'])) {
    $tipo_usuario = 'PROFESOR';
} else {
    $tipo_usuario = 'DESCONOCIDO';
}

// ===============================================
// 🔒 INICIAR SESIÓN
// ===============================================
session_start();
$_SESSION['id_usuario'] = $usuario['Id_usuario'];
$_SESSION['nombre'] = $usuario['nombre_usuario'];
$_SESSION['tipo'] = $tipo_usuario;

// ===============================================
// 🚀 REDIRECCIÓN SEGÚN TIPO DE USUARIO
// ===============================================
if ($tipo_usuario === 'ESTUDIANTE') {
    header("Location: ../pagina.estudiantes.html");
    exit();
} elseif ($tipo_usuario === 'PROFESOR') {
    header("Location: ../portal_profesor.html");
    exit();
} else {
    echo "<h3 style='color:red;'>❌ No se pudo determinar el tipo de usuario.</h3>";
}
?>
