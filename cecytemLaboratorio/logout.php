<?php
session_start();

// ✅ COMENTADO TEMPORALMENTE - Historial de accesos
/*
if(isset($_SESSION['user_id'])) {
    require_once 'config/database.php';
    
    try {
        $sql_historial = "INSERT INTO historial_accesos (id_usuario, accion) VALUES (:id_usuario, 'Cierre de sesión')";
        $stmt_historial = $pdo->prepare($sql_historial);
        $stmt_historial->bindParam(':id_usuario', $_SESSION['user_id']);
        $stmt_historial->execute();
    } catch (PDOException $e) {
        // Ignorar error de historial
    }
}
*/

// Destruir todas las variables de sesión
$_SESSION = array();

// Destruir la sesión
session_destroy();

// Redirigir al login con mensaje de éxito
header("Location: login.php?logout=1");
exit();
?>