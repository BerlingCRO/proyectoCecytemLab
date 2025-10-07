<?php
include 'includes/header.php';
include 'includes/auth_check.php';
require_once 'config/database.php';

$message = '';

// Verificar si se está editando un recurso
if(!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: recursos.php");
    exit();
}

$recurso_id = $_GET['id'];

// Obtener información del recurso
$sql = "SELECT * FROM recursos WHERE id_recurso = :id";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':id', $recurso_id);
$stmt->execute();
$recurso = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$recurso) {
    header("Location: recursos.php");
    exit();
}

// Procesar actualización del recurso
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST['nombre']);
    $tipo = $_POST['tipo'];
    $descripcion = trim($_POST['descripcion']);
    $estado = $_POST['estado'];
    $fecha_adquisicion = $_POST['fecha_adquisicion'];
    
    $sql = "UPDATE recursos SET 
            nombre = :nombre, 
            tipo = :tipo, 
            descripcion = :descripcion,
            estado = :estado,
            fecha_adquisicion = :fecha_adquisicion
            WHERE id_recurso = :id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':nombre', $nombre);
    $stmt->bindParam(':tipo', $tipo);
    $stmt->bindParam(':descripcion', $descripcion);
    $stmt->bindParam(':estado', $estado);
    $stmt->bindParam(':fecha_adquisicion', $fecha_adquisicion);
    $stmt->bindParam(':id', $recurso_id);
    
    if($stmt->execute()) {
        $message = "<div class='alert alert-success bounce-in'>
                    <i class='fas fa-check-circle me-2'></i>Recurso actualizado exitosamente.
                </div>";
        // Actualizar la información del recurso
        $recurso = array_merge($recurso, [
            'nombre' => $nombre,
            'tipo' => $tipo,
            'descripcion' => $descripcion,
            'estado' => $estado,
            'fecha_adquisicion' => $fecha_adquisicion
        ]);
    } else {
        $message = "<div class='alert alert-danger bounce-in'>
                    <i class='fas fa-exclamation-triangle me-2'></i>Error al actualizar el recurso.
                </div>";
    }
}
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="recursos.php" class="text-decoration-none">Recursos</a></li>
                    <li class="breadcrumb-item active">Editar Recurso</li>
                </ol>
            </nav>
            <h1 class="h3 mb-0 text-gradient">Editar Recurso</h1>
            <p class="text-muted">Modificar información del recurso</p>
        </div>
    </div>
    
    <?php echo $message; ?>
    
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card">
                <div class="card-header bg-warning text-dark">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-edit me-2"></i>Editando: <?php echo $recurso['nombre']; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="modificar.php?id=<?php echo $recurso_id; ?>">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="nombre" class="form-label">Nombre del Recurso *</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                       value="<?php echo htmlspecialchars($recurso['nombre']); ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="tipo" class="form-label">Tipo *</label>
                                <select class="form-select" id="tipo" name="tipo" required>
                                    <option value="laptop" <?php echo $recurso['tipo'] == 'laptop' ? 'selected' : ''; ?>>Laptop</option>
                                    <option value="libro" <?php echo $recurso['tipo'] == 'libro' ? 'selected' : ''; ?>>Libro</option>
                                    <option value="juego" <?php echo $recurso['tipo'] == 'juego' ? 'selected' : ''; ?>>Juego/Kit</option>
                                </select>
                            </div>
                            
                            <div class="col-12 mb-3">
                                <label for="descripcion" class="form-label">Descripción</label>
                                <textarea class="form-control" id="descripcion" name="descripcion" rows="3" 
                                          placeholder="Descripción detallada del recurso..."><?php echo htmlspecialchars($recurso['descripcion']); ?></textarea>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="estado" class="form-label">Estado del Recurso</label>
                                <select class="form-select" id="estado" name="estado">
                                    <option value="excelente" <?php echo $recurso['estado'] == 'excelente' ? 'selected' : ''; ?>>Excelente</option>
                                    <option value="bueno" <?php echo $recurso['estado'] == 'bueno' ? 'selected' : ''; ?>>Bueno</option>
                                    <option value="regular" <?php echo $recurso['estado'] == 'regular' ? 'selected' : ''; ?>>Regular</option>
                                    <option value="mantenimiento" <?php echo $recurso['estado'] == 'mantenimiento' ? 'selected' : ''; ?>>En Mantenimiento</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="fecha_adquisicion" class="form-label">Fecha de Adquisición</label>
                                <input type="date" class="form-control" id="fecha_adquisicion" name="fecha_adquisicion" 
                                       value="<?php echo $recurso['fecha_adquisicion']; ?>">
                            </div>
                            
                            <div class="col-12 mb-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6 class="card-title text-gradient">
                                            <i class="fas fa-info-circle me-2"></i>Información del Sistema
                                        </h6>
                                        <div class="row">
                                            <div class="col-md-4">
                                                <small class="text-muted">ID del Recurso:</small><br>
                                                <strong class="text-primary">#<?php echo $recurso['id_recurso']; ?></strong>
                                            </div>
                                            <div class="col-md-4">
                                                <small class="text-muted">Disponibilidad:</small><br>
                                                <span class="badge <?php echo $recurso['disponible'] ? 'bg-success' : 'bg-danger'; ?>">
                                                    <?php echo $recurso['disponible'] ? 'Disponible' : 'Prestado'; ?>
                                                </span>
                                            </div>
                                            <div class="col-md-4">
                                                <small class="text-muted">Fecha de Registro:</small><br>
                                                <strong><?php echo date('d/m/Y', strtotime($recurso['fecha_registro'])); ?></strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <button type="submit" class="btn btn-warning me-2">
                                <i class="fas fa-save me-1"></i>Actualizar Recurso
                            </button>
                            <a href="recursos.php" class="btn btn-secondary">
                                <i class="fas fa-times me-1"></i>Cancelar
                            </a>
                            
                            <?php if($recurso['disponible']): ?>
                                <a href="recursos.php?eliminar=<?php echo $recurso_id; ?>" 
                                   class="btn btn-danger float-end"
                                   onclick="return confirm('¿Está seguro de ELIMINAR este recurso? Esta acción no se puede deshacer.')">
                                    <i class="fas fa-trash me-1"></i>Eliminar Recurso
                                </a>
                            <?php else: ?>
                                <button class="btn btn-danger float-end" disabled 
                                        title="No se puede eliminar mientras esté prestado">
                                    <i class="fas fa-trash me-1"></i>Eliminar Recurso
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>