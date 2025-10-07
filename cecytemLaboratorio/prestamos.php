<?php
include 'includes/header.php';
include 'includes/auth_check.php';
require_once 'config/database.php';

$action = isset($_GET['action']) ? $_GET['action'] : 'listar';
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : 'activos';
$message = '';

// Procesar nuevo préstamo
if($_SERVER['REQUEST_METHOD'] == 'POST' && $action == 'nuevo') {
    $nombre_prestatario = trim($_POST['nombre_prestatario']);
    $grupo = trim($_POST['grupo']);
    $recurso_id = $_POST['recurso_id'];
    $fecha_devolucion = $_POST['fecha_devolucion'];
    $observaciones = trim($_POST['observaciones']);
    
    // Validaciones
    if(empty($nombre_prestatario)) {
        $message = "<div class='alert alert-danger'>Debe ingresar el nombre del prestatario.</div>";
    } else {
        // Verificar si el recurso está disponible
        $sql = "SELECT disponible FROM recursos WHERE id_recurso = :recurso_id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':recurso_id', $recurso_id);
        $stmt->execute();
        $recurso = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($recurso && $recurso['disponible']) {
            // Crear préstamo
            $sql = "INSERT INTO prestamos (usuario_externo, grupo, id_recurso, fecha_devolucion_estimada, observaciones) 
                    VALUES (:usuario_externo, :grupo, :recurso_id, :fecha_devolucion, :observaciones)";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':usuario_externo', $nombre_prestatario);
            $stmt->bindParam(':grupo', $grupo);
            $stmt->bindParam(':recurso_id', $recurso_id);
            $stmt->bindParam(':fecha_devolucion', $fecha_devolucion);
            $stmt->bindParam(':observaciones', $observaciones);
            
            if($stmt->execute()) {
                // Marcar recurso como no disponible
                $sql = "UPDATE recursos SET disponible = FALSE WHERE id_recurso = :recurso_id";
                $stmt = $pdo->prepare($sql);
                $stmt->bindParam(':recurso_id', $recurso_id);
                $stmt->execute();
                
                $message = "<div class='alert alert-success'>Préstamo registrado exitosamente.</div>";
            } else {
                $message = "<div class='alert alert-danger'>Error al registrar el préstamo.</div>";
            }
        } else {
            $message = "<div class='alert alert-danger'>El recurso no está disponible.</div>";
        }
    }
}

// Procesar devolución
if(isset($_GET['devolver'])) {
    $prestamo_id = $_GET['devolver'];
    
    // Obtener información del préstamo
    $sql = "SELECT id_recurso FROM prestamos WHERE id_prestamo = :prestamo_id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':prestamo_id', $prestamo_id);
    $stmt->execute();
    $prestamo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($prestamo) {
        // Actualizar préstamo
        $sql = "UPDATE prestamos SET estado = 'devuelto', fecha_devolucion_real = NOW() WHERE id_prestamo = :prestamo_id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':prestamo_id', $prestamo_id);
        
        if($stmt->execute()) {
            // Marcar recurso como disponible
            $sql = "UPDATE recursos SET disponible = TRUE WHERE id_recurso = :recurso_id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':recurso_id', $prestamo['id_recurso']);
            $stmt->execute();
            
            $message = "<div class='alert alert-success'>Devolución registrada exitosamente.</div>";
        }
    }
}

// Procesar eliminación de préstamo
if(isset($_GET['eliminar'])) {
    $prestamo_id = $_GET['eliminar'];
    
    // Obtener información del préstamo
    $sql = "SELECT id_recurso, estado FROM prestamos WHERE id_prestamo = :prestamo_id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':prestamo_id', $prestamo_id);
    $stmt->execute();
    $prestamo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($prestamo) {
        // Si el préstamo está activo, marcar el recurso como disponible
        if($prestamo['estado'] == 'activo' || $prestamo['estado'] == 'atrasado') {
            $sql = "UPDATE recursos SET disponible = TRUE WHERE id_recurso = :recurso_id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':recurso_id', $prestamo['id_recurso']);
            $stmt->execute();
        }
        
        // Eliminar el préstamo
        $sql = "DELETE FROM prestamos WHERE id_prestamo = :prestamo_id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':prestamo_id', $prestamo_id);
        
        if($stmt->execute()) {
            $message = "<div class='alert alert-success'>Préstamo eliminado exitosamente.</div>";
        } else {
            $message = "<div class='alert alert-danger'>Error al eliminar el préstamo.</div>";
        }
    }
}

// Obtener recursos disponibles
$sql_recursos = "SELECT id_recurso, nombre, tipo FROM recursos WHERE disponible = TRUE ORDER BY tipo, nombre";
$stmt_recursos = $pdo->query($sql_recursos);
$recursos_disponibles = $stmt_recursos->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h3 mb-0 text-gradient">Gestión de Préstamos</h1>
            <p class="text-muted">Administrar préstamos y devoluciones de recursos</p>
        </div>
    </div>
    
    <?php echo $message; ?>
    
    <?php if($action == 'nuevo'): ?>
    <!-- Formulario de nuevo préstamo -->
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-plus-circle me-2"></i>Nuevo Préstamo
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="prestamos.php?action=nuevo">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="nombre_prestatario" class="form-label">Nombre del Prestatario *</label>
                                <input type="text" class="form-control" id="nombre_prestatario" name="nombre_prestatario" 
                                       required placeholder="Ej: Juan Pérez Hernández">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="grupo" class="form-label">Grupo o Materia</label>
                                <input type="text" class="form-control" id="grupo" name="grupo" 
                                       placeholder="Ej: 501, Física, Matemáticas">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="recurso_id" class="form-label">Recurso a Prestar *</label>
                                <select class="form-select" id="recurso_id" name="recurso_id" required>
                                    <option value="">Seleccionar recurso...</option>
                                    <?php foreach($recursos_disponibles as $recurso): ?>
                                        <option value="<?php echo $recurso['id_recurso']; ?>">
                                            <?php echo $recurso['nombre']; ?> (<?php echo ucfirst($recurso['tipo']); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="fecha_devolucion" class="form-label">Fecha de Devolución *</label>
                                <input type="date" class="form-control" id="fecha_devolucion" name="fecha_devolucion" 
                                       required min="<?php echo date('Y-m-d'); ?>">
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label for="observaciones" class="form-label">Observaciones</label>
                                <textarea class="form-control" id="observaciones" name="observaciones" 
                                          rows="3" placeholder="Observaciones adicionales del préstamo..."></textarea>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-save me-1"></i>Registrar Préstamo
                            </button>
                            <a href="prestamos.php" class="btn btn-secondary">
                                <i class="fas fa-times me-1"></i>Cancelar
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <?php else: ?>
    <!-- Lista de préstamos con filtros -->
    <div class="row mb-3">
        <div class="col-md-6">
            <a href="prestamos.php?action=nuevo" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i>Nuevo Préstamo
            </a>
        </div>
        <div class="col-md-6">
            <div class="btn-group float-end">
                <a href="prestamos.php?filtro=activos" class="btn btn-<?php echo $filtro == 'activos' ? 'primary' : 'outline-primary'; ?>">
                    <i class="fas fa-sync-alt me-1"></i>Activos
                </a>
                <a href="prestamos.php?filtro=atrasados" class="btn btn-<?php echo $filtro == 'atrasados' ? 'warning' : 'outline-warning'; ?>">
                    <i class="fas fa-exclamation-triangle me-1"></i>Atrasados
                </a>
                <a href="prestamos.php?filtro=todos" class="btn btn-<?php echo $filtro == 'todos' ? 'secondary' : 'outline-secondary'; ?>">
                    <i class="fas fa-list me-1"></i>Todos
                </a>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-list me-2"></i>
                        <?php 
                        switch($filtro) {
                            case 'activos': echo 'Préstamos Activos'; break;
                            case 'atrasados': echo 'Préstamos Atrasados'; break;
                            case 'todos': echo 'Todos los Préstamos'; break;
                            default: echo 'Préstamos Activos';
                        }
                        ?>
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Prestatario</th>
                                    <th>Grupo</th>
                                    <th>Recurso</th>
                                    <th>Fecha Préstamo</th>
                                    <th>Devolución Estimada</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Construir consulta según filtro
                                $sql = "SELECT p.*, r.nombre as recurso_nombre, r.tipo as recurso_tipo
                                        FROM prestamos p
                                        JOIN recursos r ON p.id_recurso = r.id_recurso";
                                
                                switch($filtro) {
                                    case 'activos':
                                        $sql .= " WHERE p.estado IN ('activo', 'atrasado')";
                                        break;
                                    case 'atrasados':
                                        $sql .= " WHERE p.estado = 'atrasado'";
                                        break;
                                    case 'todos':
                                        // No aplicar filtro
                                        break;
                                    default:
                                        $sql .= " WHERE p.estado IN ('activo', 'atrasado')";
                                        break;
                                }
                                
                                $sql .= " ORDER BY p.fecha_prestamo DESC";
                                
                                $stmt = $pdo->query($sql);
                                $prestamos = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                
                                if(count($prestamos) > 0):
                                    foreach($prestamos as $prestamo):
                                        $estado_class = '';
                                        switch($prestamo['estado']) {
                                            case 'activo':
                                                $estado_class = 'bg-success';
                                                break;
                                            case 'atrasado':
                                                $estado_class = 'bg-danger';
                                                break;
                                            case 'devuelto':
                                                $estado_class = 'bg-secondary';
                                                break;
                                        }
                                ?>
                                <tr>
                                    <td><strong>#<?php echo $prestamo['id_prestamo']; ?></strong></td>
                                    <td>
                                        <strong><?php echo $prestamo['usuario_externo']; ?></strong>
                                        <?php if($prestamo['observaciones']): ?>
                                            <br><small class="text-muted"><?php echo $prestamo['observaciones']; ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($prestamo['grupo']): ?>
                                            <span class="badge bg-info"><?php echo $prestamo['grupo']; ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-light text-muted">Sin grupo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo $prestamo['recurso_nombre']; ?>
                                        <br><span class="badge bg-primary"><?php echo ucfirst($prestamo['recurso_tipo']); ?></span>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($prestamo['fecha_prestamo'])); ?></td>
                                    <td class="<?php echo $prestamo['estado'] == 'atrasado' ? 'text-danger fw-bold' : ''; ?>">
                                        <?php echo date('d/m/Y', strtotime($prestamo['fecha_devolucion_estimada'])); ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $estado_class; ?>">
                                            <?php echo ucfirst($prestamo['estado']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <?php if($prestamo['estado'] == 'activo' || $prestamo['estado'] == 'atrasado'): ?>
                                                <a href="prestamos.php?devolver=<?php echo $prestamo['id_prestamo']; ?>&filtro=<?php echo $filtro; ?>" 
                                                   class="btn btn-success" 
                                                   onclick="return confirm('¿Confirmar devolución de este recurso?')"
                                                   title="Marcar como devuelto">
                                                    <i class="fas fa-undo"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <a href="prestamos.php?eliminar=<?php echo $prestamo['id_prestamo']; ?>&filtro=<?php echo $filtro; ?>" 
                                               class="btn btn-danger" 
                                               onclick="return confirm('¿Está seguro de ELIMINAR este préstamo? Esta acción no se puede deshacer.')"
                                               title="Eliminar préstamo">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="fas fa-inbox fa-3x mb-3"></i><br>
                                        No hay préstamos que mostrar con el filtro actual.
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Contador de resultados -->
                    <div class="mt-3 text-muted">
                        <small>
                            <i class="fas fa-info-circle me-1"></i>
                            Mostrando <?php echo count($prestamos); ?> préstamo(s)
                            <?php if($filtro != 'todos'): ?>
                                (filtrado por <?php echo $filtro; ?>)
                            <?php endif; ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
// Script para mejorar la experiencia del usuario
document.addEventListener('DOMContentLoaded', function() {
    // Establecer fecha mínima para devolución
    const fechaDevolucion = document.getElementById('fecha_devolucion');
    if(fechaDevolucion) {
        const today = new Date().toISOString().split('T')[0];
        fechaDevolucion.min = today;
        
        // Establecer fecha por defecto (3 días después)
        const defaultDate = new Date();
        defaultDate.setDate(defaultDate.getDate() + 3);
        fechaDevolucion.value = defaultDate.toISOString().split('T')[0];
    }
    
    // Efecto de foco en campos del formulario
    const inputs = document.querySelectorAll('input, select, textarea');
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.classList.add('focused');
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.classList.remove('focused');
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>