<?php
// Activar errores para depuración
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configuración de la base de datos
$host = "localhost";
$usuario_db = "root";
$password_db = "";
$nombre_db = "hr_sl";

// Crear conexión
$conexion = new mysqli($host, $usuario_db, $password_db, $nombre_db);

// Verificar conexión
if ($conexion->connect_error) {
    die("❌ ERROR DE CONEXIÓN: " . $conexion->connect_error);
}

// Establecer charset UTF-8
$conexion->set_charset("utf8mb4");

echo "<h2>🔍 DEPURACIÓN DE REGISTRO</h2>";

// Validar que la solicitud sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("❌ Método no permitido. Usa el formulario.");
}

// Mostrar datos recibidos
echo "<h3>📥 Datos recibidos del formulario:</h3>";
echo "<pre>";
print_r($_POST);
echo "</pre>";

// Obtener y limpiar datos del formulario
$nombre_usuario = trim($_POST["nombre_completo"] ?? '');
$apellido_usuario = trim($_POST["apellido"] ?? '');
$telefono_usuario = trim($_POST["Contact_num"] ?? '');
$correo_usuario = trim($_POST["email"] ?? '');
$USER_TYPE = trim($_POST["tipo_usuario"] ?? '');
$password = $_POST["Password"] ?? '';
$confirmPassword = $_POST["confirmar_contraseña"] ?? '';

echo "<h3>✅ Datos procesados:</h3>";
echo "Nombre: $nombre_usuario<br>";
echo "Apellido: $apellido_usuario<br>";
echo "Teléfono: $telefono_usuario<br>";
echo "Correo: $correo_usuario<br>";
echo "Tipo: $USER_TYPE<br>";
echo "Contraseña: " . (empty($password) ? "❌ Vacía" : "✅ Presente") . "<br>";
echo "<hr>";

// ============================================
// VALIDACIONES
// ============================================

$errores = [];

if (empty($nombre_usuario)) $errores[] = "El nombre es obligatorio";
if (empty($apellido_usuario)) $errores[] = "El apellido es obligatorio";
if (empty($telefono_usuario)) $errores[] = "El teléfono es obligatorio";
if (empty($correo_usuario)) $errores[] = "El correo es obligatorio";
if (empty($USER_TYPE)) $errores[] = "Debe seleccionar un tipo de usuario";
if (empty($password)) $errores[] = "La contraseña es obligatoria";
if (empty($confirmPassword)) $errores[] = "Debe confirmar la contraseña";

if (!empty($correo_usuario) && !filter_var($correo_usuario, FILTER_VALIDATE_EMAIL)) {
    $errores[] = "El formato del correo no es válido";
}

if ($password !== $confirmPassword) {
    $errores[] = "Las contraseñas no coinciden";
}

if (!empty($password) && strlen($password) < 6) {
    $errores[] = "La contraseña debe tener al menos 6 caracteres";
}

if (!empty($USER_TYPE) && !in_array($USER_TYPE, ['STUDENT', 'TEACHER', 'ADMIN'])) {
    $errores[] = "Tipo de usuario no válido: '$USER_TYPE'";
}

// Verificar si el correo ya existe
if (empty($errores)) {
    $stmt = $conexion->prepare("SELECT Id_usuario FROM usuario WHERE correo_usuario = ?");
    $stmt->bind_param("s", $correo_usuario);
    $stmt->execute();
    $resultado = $stmt->get_result();
    if ($resultado->num_rows > 0) {
        $errores[] = "El correo electrónico ya está registrado";
    }
    $stmt->close();
}

// Si hay errores, mostrarlos
if (!empty($errores)) {
    echo "<h3>❌ ERRORES DE VALIDACIÓN:</h3>";
    echo "<ul style='color: red;'>";
    foreach ($errores as $error) {
        echo "<li>$error</li>";
    }
    echo "</ul>";
    echo "<br><a href='javascript:history.back()'>← Volver al formulario</a>";
    $conexion->close();
    exit;
}

// ============================================
// REGISTRO DE USUARIO
// ============================================

echo "<h3>🔐 Hasheando contraseña...</h3>";
$password_hash = password_hash($password, PASSWORD_DEFAULT);
echo "✅ Hash generado<br><hr>";

// Iniciar transacción
$conexion->begin_transaction();

try {
    $fk_estudiante = NULL;
    $fk_profesor = NULL;
    
    echo "<h3>📝 Creando registro según tipo de usuario...</h3>";
    
    // ============================================
    // PASO 1: Crear registro en estudiante o profesor
    // ============================================
    
    if ($USER_TYPE == "STUDENT") {
        echo "👨‍🎓 Registrando como ESTUDIANTE<br>";
        
        // Obtener el último ID de estudiante
        $result = $conexion->query("SELECT id_estudiante FROM estudiante ORDER BY id_estudiante DESC LIMIT 1");
        
        if ($result && $row = $result->fetch_assoc()) {
            $lastId = intval(substr($row['id_estudiante'], 4));
            $id_estudiante = "EST-" . str_pad($lastId + 1, 3, '0', STR_PAD_LEFT);
            echo "Último ID encontrado: {$row['id_estudiante']}<br>";
        } else {
            $id_estudiante = "EST-001";
            echo "No hay registros previos, iniciando en EST-001<br>";
        }
        
        echo "Nuevo ID de estudiante: <strong>$id_estudiante</strong><br>";
        
        // Insertar en tabla estudiante
        $stmt = $conexion->prepare("INSERT INTO estudiante (id_estudiante, Id_estado) VALUES (?, 'ESTA-01')");
        $stmt->bind_param("s", $id_estudiante);
        
        if (!$stmt->execute()) {
            throw new Exception("Error al insertar estudiante: " . $stmt->error);
        }
        echo "✅ Estudiante insertado correctamente<br>";
        $stmt->close();
        
        $fk_estudiante = $id_estudiante;
        
    } else if ($USER_TYPE == "TEACHER" || $USER_TYPE == "ADMIN") {
        echo "👨‍🏫 Registrando como PROFESOR/ADMIN<br>";
        
        // Obtener el último ID de profesor
        $result = $conexion->query("SELECT id_profesor FROM profesor ORDER BY id_profesor DESC LIMIT 1");
        
        if ($result && $row = $result->fetch_assoc()) {
            $lastId = intval(substr($row['id_profesor'], 5));
            $id_profesor = "PROF-" . str_pad($lastId + 1, 3, '0', STR_PAD_LEFT);
            echo "Último ID encontrado: {$row['id_profesor']}<br>";
        } else {
            $id_profesor = "PROF-001";
            echo "No hay registros previos, iniciando en PROF-001<br>";
        }
        
        echo "Nuevo ID de profesor: <strong>$id_profesor</strong><br>";
        
        // Insertar en tabla profesor
        $stmt = $conexion->prepare("INSERT INTO profesor (id_profesor) VALUES (?)");
        $stmt->bind_param("s", $id_profesor);
        
        if (!$stmt->execute()) {
            throw new Exception("Error al insertar profesor: " . $stmt->error);
        }
        echo "✅ Profesor insertado correctamente<br>";
        $stmt->close();
        
        $fk_profesor = $id_profesor;
    }
    
    echo "<hr>";
    
    // ============================================
    // PASO 2: Generar ID de usuario y registrar
    // ============================================
    
    echo "<h3>👤 Creando usuario...</h3>";
    
    $result = $conexion->query("SELECT Id_usuario FROM usuario WHERE Id_usuario LIKE 'USU-%' ORDER BY Id_usuario DESC LIMIT 1");
    
    if ($result && $row = $result->fetch_assoc()) {
        $lastId = intval(substr($row['Id_usuario'], 4));
        $id_usuario = "USU-" . str_pad($lastId + 1, 3, '0', STR_PAD_LEFT);
        echo "Último ID de usuario: {$row['Id_usuario']}<br>";
    } else {
        $id_usuario = "USU-001";
        echo "No hay usuarios previos, iniciando en USU-001<br>";
    }
    
    echo "Nuevo ID de usuario: <strong>$id_usuario</strong><br>";
    echo "Vinculando con estudiante: " . ($fk_estudiante ?? 'NULL') . "<br>";
    echo "Vinculando con profesor: " . ($fk_profesor ?? 'NULL') . "<br>";
    
    // Insertar en tabla usuario
    $stmt = $conexion->prepare("INSERT INTO usuario (Id_usuario, nombre_usuario, apellido_usuario, telefono_usuario, correo_usuario, contraseña, Id_estudiante, Id_profesor) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    
    $stmt->bind_param("ssssssss", 
        $id_usuario, 
        $nombre_usuario, 
        $apellido_usuario, 
        $telefono_usuario, 
        $correo_usuario, 
        $password_hash, 
        $fk_estudiante, 
        $fk_profesor
    );
    
    if (!$stmt->execute()) {
        throw new Exception("Error al insertar usuario: " . $stmt->error);
    }
    echo "✅ Usuario insertado correctamente<br>";
    $stmt->close();
    
    echo "<hr>";
    
    // ============================================
    // CONFIRMAR TRANSACCIÓN
    // ============================================
    
    $conexion->commit();
    
    echo "<h2 style='color: green;'>✅ ¡REGISTRO EXITOSO!</h2>";
    echo "<div style='background: #d4edda; padding: 20px; border-radius: 8px; border: 1px solid #c3e6cb;'>";
    echo "<h3>📊 Resumen del registro:</h3>";
    echo "<strong>ID Usuario:</strong> $id_usuario<br>";
    echo "<strong>Nombre:</strong> $nombre_usuario $apellido_usuario<br>";
    echo "<strong>Correo:</strong> $correo_usuario<br>";
    echo "<strong>Tipo:</strong> $USER_TYPE<br>";
    echo "<strong>ID Estudiante:</strong> " . ($fk_estudiante ?? 'N/A') . "<br>";
    echo "<strong>ID Profesor:</strong> " . ($fk_profesor ?? 'N/A') . "<br>";
    echo "</div>";
    
    echo "<br><br>";
    echo "<h3>🔍 Verificar en la base de datos:</h3>";
    echo "<p>Ejecuta esta consulta en phpMyAdmin:</p>";

    // Después de: $conexion->commit();

if ($USER_TYPE == "STUDENT") {
    header("Location: pagina.estudiantes.html"); // Cambia por la URL correcta
    exit();
} elseif ($USER_TYPE == "TEACHER") {
    header("Location: portal_profesor.html"); // Cambia según corresponda
    exit();
} elseif ($USER_TYPE == "ADMIN") {
    header("Location: portal_admin.html"); // Cambia si tienes esta página
    exit();
}

// Si no se redirige, muestra mensaje (opcional)
echo "<h2 style='color: green;'>✅ ¡REGISTRO EXITOSO!</h2>";
// resto de la salida HTML

    
    if ($USER_TYPE == "STUDENT") {
        echo "<pre>SELECT * FROM estudiante WHERE id_estudiante = '$fk_estudiante';
SELECT * FROM usuario WHERE Id_usuario = '$id_usuario';</pre>";
    } else {
        echo "<pre>SELECT * FROM profesor WHERE id_profesor = '$fk_profesor';
SELECT * FROM usuario WHERE Id_usuario = '$id_usuario';</pre>";
    }
    
    echo "<br><a href='login.html' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Ir al Login →</a>";
    echo " ";
    echo "<a href='registro.html' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Registrar otro usuario</a>";
    
} catch (Exception $e) {
    // Revertir cambios si hay error
    $conexion->rollback();
    
    echo "<h2 style='color: red;'>❌ ERROR AL REGISTRAR</h2>";
    echo "<div style='background: #f8d7da; padding: 20px; border-radius: 8px; border: 1px solid #f5c6cb;'>";
    echo "<strong>Mensaje de error:</strong><br>";
    echo $e->getMessage();
    echo "</div>";
    echo "<br><a href='javascript:history.back()'>← Volver al formulario</a>";
}

// Cerrar conexión
$conexion->close();
?>