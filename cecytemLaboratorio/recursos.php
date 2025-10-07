<?php
include 'includes/header.php';
include 'includes/auth_check.php';
require_once 'config/database.php';

$action = isset($_GET['action']) ? $_GET['action'] : 'listar';
$message = '';

// Procesar nuevo recurso
if($_SERVER['REQUEST_METHOD'] == 'POST' && $action == 'nuevo') {
    $nombre = trim($_POST['nombre']);
    $tipo = $_POST['tipo'];
    $descripcion = trim($_POST['descripcion']);
    $estado = $_POST['estado'];
    $fecha_adquisicion = $_POST['fecha_adquisicion'];
    
    if(!empty($nombre) && !empty($tipo)) {
        $sql = "INSERT INTO recursos (nombre, tipo, descripcion, estado, fecha_adquisicion) 
                VALUES (:nombre, :tipo, :descripcion, :estado, :fecha_adquisicion)";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':tipo', $tipo);
        $stmt->bindParam(':descripcion', $descripcion);
        $stmt->bindParam(':estado', $estado);
        $stmt->bindParam(':fecha_adquisicion', $fecha_adquisicion);
        
        if($stmt->execute()) {
            $message = "<div class='alert alert-success bounce-in'>
                        <i class='fas fa-check-circle me-2'></i>Recurso agregado exitosamente.
                    </div>";
        } else {
            $message = "<div class='alert alert-danger bounce-in'>
                        <i class='fas fa-exclamation-triangle me-2'></i>Error al agregar el recurso.
                    </div>";
        }
    } else {
        $message = "<div class='alert alert-danger bounce-in'>
                    <i class='fas fa-exclamation-triangle me-2'></i>Por favor, complete todos los campos obligatorios.
                </div>";
    }
}

// Procesar eliminación de recurso
if(isset($_GET['eliminar'])) {
    $recurso_id = $_GET['eliminar'];
    
    // Verificar que el recurso esté disponible
    $sql = "SELECT disponible FROM recursos WHERE id_recurso = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':id', $recurso_id);
    $stmt->execute();
    $recurso = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($recurso && $recurso['disponible']) {
        $sql = "DELETE FROM recursos WHERE id_recurso = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':id', $recurso_id);
        
        if($stmt->execute()) {
            $message = "<div class='alert alert-success bounce-in'>
                        <i class='fas fa-check-circle me-2'></i>Recurso eliminado exitosamente.
                    </div>";
        } else {
            $message = "<div class='alert alert-danger bounce-in'>
                        <i class='fas fa-exclamation-triangle me-2'></i>Error al eliminar el recurso.
                    </div>";
        }
    } else {
        $message = "<div class='alert alert-danger bounce-in'>
                    <i class='fas fa-exclamation-triangle me-2'></i>No se puede eliminar un recurso que está prestado.
                </div>";
    }
}
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h3 mb-0 text-gradient">Gestión de Recursos</h1>
            <p class="text-muted">Administrar laptops, libros y juegos del laboratorio</p>
        </div>
    </div>
    
    <?php echo $message; ?>
    
    <?php if($action == 'nuevo'): ?>
    <!-- Formulario de nuevo recurso -->
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-plus-circle me-2"></i>Nuevo Recurso
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="recursos.php?action=nuevo">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="nombre" class="form-label">Nombre del Recurso *</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" required
                                       placeholder="Ej: Laptop Dell i5, Libro de Física...">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="tipo" class="form-label">Tipo *</label>
                                <select class="form-select" id="tipo" name="tipo" required>
                                    <option value="">Seleccionar tipo...</option>
                                    <option value="laptop">Laptop</option>
                                    <option value="libro">Libro</option>
                                    <option value="juego">Juego/Kit</option>
                                </select>
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label for="descripcion" class="form-label">Descripción</label>
                                <textarea class="form-control" id="descripcion" name="descripcion" rows="3"
                                          placeholder="Descripción detallada del recurso..."></textarea>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="estado" class="form-label">Estado del Recurso</label>
                                <select class="form-select" id="estado" name="estado">
                                    <option value="excelente">Excelente</option>
                                    <option value="bueno" selected>Bueno</option>
                                    <option value="regular">Regular</option>
                                    <option value="mantenimiento">En Mantenimiento</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="fecha_adquisicion" class="form-label">Fecha de Adquisición</label>
                                <input type="date" class="form-control" id="fecha_adquisicion" name="fecha_adquisicion"
                                       value="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-save me-1"></i>Agregar Recurso
                            </button>
                            <a href="recursos.php" class="btn btn-secondary">
                                <i class="fas fa-times me-1"></i>Cancelar
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <?php else: ?>
    <!-- Lista de recursos -->
    <div class="row mb-3">
        <div class="col-12">
            <a href="recursos.php?action=nuevo" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i>Nuevo Recurso
            </a>
        </div>
    </div>
    
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-laptop me-2"></i>Inventario de Recursos
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Tipo</th>
                                    <th>Descripción</th>
                                    <th>Estado</th>
                                    <th>Disponible</th>
                                    <th>Fecha Registro</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $sql = "SELECT * FROM recursos ORDER BY tipo, nombre";
                                $stmt = $pdo->query($sql);
                                $recursos = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                
                                if(count($recursos) > 0):
                                    foreach($recursos as $recurso):
                                        $tipo_icon = '';
                                        $tipo_badge = '';
                                        $estado_class = '';
                                        
                                        switch($recurso['tipo']) {
                                            case 'laptop':
                                                $tipo_icon = 'fa-laptop';
                                                $tipo_badge = 'bg-primary';
                                                break;
                                            case 'libro':
                                                $tipo_icon = 'fa-book';
                                                $tipo_badge = 'bg-success';
                                                break;
                                            case 'juego':
                                                $tipo_icon = 'fa-gamepad';
                                                $tipo_badge = 'bg-warning';
                                                break;
                                        }
                                        
                                        switch($recurso['estado']) {
                                            case 'excelente':
                                                $estado_class = 'bg-success';
                                                break;
                                            case 'bueno':
                                                $estado_class = 'bg-info';
                                                break;
                                            case 'regular':
                                                $estado_class = 'bg-warning';
                                                break;
                                            case 'mantenimiento':
                                                $estado_class = 'bg-danger';
                                                break;
                                        }
                                ?>
                                <tr>
                                    <td><strong>#<?php echo $recurso['id_recurso']; ?></strong></td>
                                    <td>
                                        <i class="fas <?php echo $tipo_icon; ?> me-2 text-primary"></i>
                                        <?php echo $recurso['nombre']; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $tipo_badge; ?>">
                                            <?php echo ucfirst($recurso['tipo']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo $recurso['descripcion'] ?: 
                                            '<span class="text-muted">Sin descripción</span>'; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $estado_class; ?>">
                                            <?php echo ucfirst($recurso['estado']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $recurso['disponible'] ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo $recurso['disponible'] ? 'Disponible' : 'Prestado'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($recurso['fecha_registro'])); ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="modificar.php?id=<?php echo $recurso['id_recurso']; ?>" 
                                               class="btn btn-outline-primary"
                                               title="Editar recurso">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            
                                            <?php if($recurso['disponible']): ?>
                                                <a href="recursos.php?eliminar=<?php echo $recurso['id_recurso']; ?>" 
                                                   class="btn btn-outline-danger"
                                                   onclick="return confirm('¿Está seguro de eliminar este recurso?')"
                                                   title="Eliminar recurso">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php else: ?>
                                                <button class="btn btn-outline-danger" disabled 
                                                        title="No se puede eliminar mientras esté prestado">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="fas fa-inbox fa-3x mb-3"></i><br>
                                        No hay recursos registrados en el sistema.
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Resumen de recursos -->
                    <div class="row mt-4">
                        <div class="col-md-3 col-6">
                            <div class="card bg-primary text-white text-center">
                                <div class="card-body py-3">
                                    <h6 class="card-title mb-1">Total Recursos</h6>
                                    <h4 class="mb-0"><?php echo count($recursos); ?></h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="card bg-success text-white text-center">
                                <div class="card-body py-3">
                                    <h6 class="card-title mb-1">Disponibles</h6>
                                    <h4 class="mb-0">
                                        <?php 
                                        $disponibles = array_filter($recursos, function($r) { 
                                            return $r['disponible']; 
                                        });
                                        echo count($disponibles);
                                        ?>
                                    </h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="card bg-warning text-white text-center">
                                <div class="card-body py-3">
                                    <h6 class="card-title mb-1">Prestados</h6>
                                    <h4 class="mb-0">
                                        <?php 
                                        $prestados = array_filter($recursos, function($r) { 
                                            return !$r['disponible']; 
                                        });
                                        echo count($prestados);
                                        ?>
                                    </h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="card bg-info text-white text-center">
                                <div class="card-body py-3">
                                    <h6 class="card-title mb-1">Laptops</h6>
                                    <h4 class="mb-0">
                                        <?php 
                                        $laptops = array_filter($recursos, function($r) { 
                                            return $r['tipo'] == 'laptop'; 
                                        });
                                        echo count($laptops);
                                        ?>
                                    </h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>