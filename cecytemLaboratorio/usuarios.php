<?php
include 'includes/header.php';
include 'includes/auth_check.php';
require_once 'config/database.php';

// Solo administradores pueden acceder
if($_SESSION['user_type'] != 'admin') {
    header("Location: dashboard.php");
    exit();
}

$message = '';

// Procesar cambio de tipo de usuario
if(isset($_GET['cambiar_tipo'])) {
    $usuario_id = $_GET['cambiar_tipo'];
    $nuevo_tipo = $_GET['tipo'];
    
    // No permitir cambiar el tipo del usuario actual
    if($usuario_id == $_SESSION['user_id']) {
        $message = "<div class='alert alert-warning bounce-in'>
                    <i class='fas fa-exclamation-triangle me-2'></i>No puedes cambiar tu propio tipo de usuario.
                </div>";
    } else {
        $sql = "UPDATE usuarios SET tipo = :tipo WHERE id_usuario = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':tipo', $nuevo_tipo);
        $stmt->bindParam(':id', $usuario_id);
        
        if($stmt->execute()) {
            $message = "<div class='alert alert-success bounce-in'>
                        <i class='fas fa-check-circle me-2'></i>Tipo de usuario actualizado exitosamente.
                    </div>";
        } else {
            $message = "<div class='alert alert-danger bounce-in'>
                        <i class='fas fa-exclamation-triangle me-2'></i>Error al actualizar el tipo de usuario.
                    </div>";
        }
    }
}

// Procesar activar/desactivar usuario
if(isset($_GET['toggle_activo'])) {
    $usuario_id = $_GET['toggle_activo'];
    
    // No permitir desactivar el usuario actual
    if($usuario_id == $_SESSION['user_id']) {
        $message = "<div class='alert alert-warning bounce-in'>
                    <i class='fas fa-exclamation-triangle me-2'></i>No puedes desactivar tu propia cuenta.
                </div>";
    } else {
        // Obtener estado actual
        $sql = "SELECT activo FROM usuarios WHERE id_usuario = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':id', $usuario_id);
        $stmt->execute();
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($usuario) {
            $nuevo_estado = $usuario['activo'] ? 0 : 1;
            $sql = "UPDATE usuarios SET activo = :activo WHERE id_usuario = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':activo', $nuevo_estado, PDO::PARAM_INT);
            $stmt->bindParam(':id', $usuario_id);
            
            if($stmt->execute()) {
                $accion = $nuevo_estado ? 'activada' : 'desactivada';
                $message = "<div class='alert alert-success bounce-in'>
                            <i class='fas fa-check-circle me-2'></i>Cuenta $accion exitosamente.
                        </div>";
            }
        }
    }
}
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h3 mb-0 text-gradient">Gestión de Usuarios</h1>
            <p class="text-muted">Administrar usuarios del sistema</p>
        </div>
    </div>
    
    <?php echo $message; ?>
    
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-users me-2"></i>Lista de Usuarios
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Email</th>
                                    <th>Tipo</th>
                                    <th>Estado</th>
                                    <th>Fecha Registro</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $sql = "SELECT * FROM usuarios ORDER BY tipo, nombre";
                                $stmt = $pdo->query($sql);
                                $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                
                                foreach($usuarios as $usuario):
                                    $tipo_badge = '';
                                    switch($usuario['tipo']) {
                                        case 'admin':
                                            $tipo_badge = 'bg-danger';
                                            break;
                                        case 'docente':
                                            $tipo_badge = 'bg-warning';
                                            break;
                                        case 'alumno':
                                            $tipo_badge = 'bg-info';
                                            break;
                                    }
                                    
                                    $es_usuario_actual = $usuario['id_usuario'] == $_SESSION['user_id'];
                                ?>
                                <tr class="<?php echo $es_usuario_actual ? 'table-active' : ''; ?>">
                                    <td><strong>#<?php echo $usuario['id_usuario']; ?></strong></td>
                                    <td>
                                        <?php echo $usuario['nombre']; ?>
                                        <?php if($es_usuario_actual): ?>
                                            <span class="badge bg-primary">Tú</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $usuario['email']; ?></td>
                                    <td>
                                        <span class="badge <?php echo $tipo_badge; ?>">
                                            <?php echo ucfirst($usuario['tipo']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $usuario['activo'] ? 'bg-success' : 'bg-secondary'; ?>">
                                            <?php echo $usuario['activo'] ? 'Activo' : 'Inactivo'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($usuario['fecha_registro'])); ?></td>
                                    <td>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-primary dropdown-toggle" type="button" 
                                                    data-bs-toggle="dropdown" <?php echo $es_usuario_actual ? 'disabled' : ''; ?>>
                                                <i class="fas fa-cog"></i> Acciones
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li>
                                                    <h6 class="dropdown-header">Cambiar Tipo</h6>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="usuarios.php?cambiar_tipo=<?php echo $usuario['id_usuario']; ?>&tipo=admin">
                                                        <span class="badge bg-danger me-2">Admin</span> Administrador
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="usuarios.php?cambiar_tipo=<?php echo $usuario['id_usuario']; ?>&tipo=docente">
                                                        <span class="badge bg-warning me-2">Docente</span> Docente
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="usuarios.php?cambiar_tipo=<?php echo $usuario['id_usuario']; ?>&tipo=alumno">
                                                        <span class="badge bg-info me-2">Alumno</span> Alumno
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <?php if($usuario['activo']): ?>
                                                        <a class="dropdown-item text-warning" href="usuarios.php?toggle_activo=<?php echo $usuario['id_usuario']; ?>">
                                                            <i class="fas fa-pause me-2"></i>Desactivar Cuenta
                                                        </a>
                                                    <?php else: ?>
                                                        <a class="dropdown-item text-success" href="usuarios.php?toggle_activo=<?php echo $usuario['id_usuario']; ?>">
                                                            <i class="fas fa-play me-2"></i>Activar Cuenta
                                                        </a>
                                                    <?php endif; ?>
                                                </li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Estadísticas de usuarios -->
                    <div class="row mt-4">
                        <div class="col-md-2 col-4">
                            <div class="card bg-primary text-white text-center">
                                <div class="card-body py-2">
                                    <h6 class="card-title mb-1">Total</h6>
                                    <h5 class="mb-0"><?php echo count($usuarios); ?></h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2 col-4">
                            <div class="card bg-danger text-white text-center">
                                <div class="card-body py-2">
                                    <h6 class="card-title mb-1">Admins</h6>
                                    <h5 class="mb-0">
                                        <?php 
                                        $admins = array_filter($usuarios, function($u) { 
                                            return $u['tipo'] == 'admin'; 
                                        });
                                        echo count($admins);
                                        ?>
                                    </h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2 col-4">
                            <div class="card bg-warning text-white text-center">
                                <div class="card-body py-2">
                                    <h6 class="card-title mb-1">Docentes</h6>
                                    <h5 class="mb-0">
                                        <?php 
                                        $docentes = array_filter($usuarios, function($u) { 
                                            return $u['tipo'] == 'docente'; 
                                        });
                                        echo count($docentes);
                                        ?>
                                    </h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2 col-4">
                            <div class="card bg-info text-white text-center">
                                <div class="card-body py-2">
                                    <h6 class="card-title mb-1">Alumnos</h6>
                                    <h5 class="mb-0">
                                        <?php 
                                        $alumnos = array_filter($usuarios, function($u) { 
                                            return $u['tipo'] == 'alumno'; 
                                        });
                                        echo count($alumnos);
                                        ?>
                                    </h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2 col-4">
                            <div class="card bg-success text-white text-center">
                                <div class="card-body py-2">
                                    <h6 class="card-title mb-1">Activos</h6>
                                    <h5 class="mb-0">
                                        <?php 
                                        $activos = array_filter($usuarios, function($u) { 
                                            return $u['activo']; 
                                        });
                                        echo count($activos);
                                        ?>
                                    </h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2 col-4">
                            <div class="card bg-secondary text-white text-center">
                                <div class="card-body py-2">
                                    <h6 class="card-title mb-1">Inactivos</h6>
                                    <h5 class="mb-0">
                                        <?php 
                                        $inactivos = array_filter($usuarios, function($u) { 
                                            return !$u['activo']; 
                                        });
                                        echo count($inactivos);
                                        ?>
                                    </h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>