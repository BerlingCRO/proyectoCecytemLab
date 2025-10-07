<?php
include 'includes/header.php';
include 'includes/auth_check.php';
require_once 'config/database.php';

// Obtener estadísticas
$sql_recursos = "SELECT tipo, COUNT(*) as total FROM recursos GROUP BY tipo";
$stmt_recursos = $pdo->query($sql_recursos);
$recursos_stats = $stmt_recursos->fetchAll(PDO::FETCH_ASSOC);

$sql_prestamos = "SELECT 
                    COUNT(*) as total_prestamos,
                    SUM(CASE WHEN estado = 'activo' THEN 1 ELSE 0 END) as activos,
                    SUM(CASE WHEN estado = 'atrasado' THEN 1 ELSE 0 END) as atrasados
                  FROM prestamos";
$stmt_prestamos = $pdo->query($sql_prestamos);
$prestamos_stats = $stmt_prestamos->fetch(PDO::FETCH_ASSOC);

// Obtener préstamos atrasados
$sql_atrasados = "SELECT p.id_prestamo, 
                         COALESCE(u.nombre, p.usuario_externo) as usuario, 
                         r.nombre as recurso, 
                         p.fecha_devolucion_estimada,
                         p.grupo
                  FROM prestamos p 
                  LEFT JOIN usuarios u ON p.id_usuario = u.id_usuario
                  JOIN recursos r ON p.id_recurso = r.id_recurso 
                  WHERE p.estado = 'atrasado' 
                  ORDER BY p.fecha_devolucion_estimada ASC 
                  LIMIT 5";
$stmt_atrasados = $pdo->query($sql_atrasados);
$atrasados = $stmt_atrasados->fetchAll(PDO::FETCH_ASSOC);

// Recursos más prestados
$sql_populares = "SELECT r.nombre, r.tipo, COUNT(p.id_prestamo) as total_prestamos
                  FROM recursos r 
                  LEFT JOIN prestamos p ON r.id_recurso = p.id_recurso 
                  GROUP BY r.id_recurso 
                  ORDER BY total_prestamos DESC 
                  LIMIT 5";
$stmt_populares = $pdo->query($sql_populares);
$recursos_populares = $stmt_populares->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container-fluid py-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-1 text-gradient">Dashboard</h1>
                    <p class="text-muted mb-0">Resumen general del sistema</p>
                </div>
                <div class="text-end">
                    <p class="text-muted mb-0">Bienvenido, <strong><?php echo $_SESSION['user_name']; ?></strong></p>
                    <small class="text-muted"><?php echo ucfirst($_SESSION['user_type']); ?></small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Estadísticas -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stats-card laptops h-100">
                <div class="card-body">
                    <i class="fas fa-laptop"></i>
                    <h5 class="card-title">Laptops</h5>
                    <?php 
                    $laptops = 0;
                    foreach($recursos_stats as $stat) {
                        if($stat['tipo'] == 'laptop') {
                            $laptops = $stat['total'];
                            break;
                        }
                    }
                    ?>
                    <h2 class="display-4"><?php echo $laptops; ?></h2>
                    <p class="text-muted mb-0">Disponibles</p>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stats-card libros h-100">
                <div class="card-body">
                    <i class="fas fa-book"></i>
                    <h5 class="card-title">Libros</h5>
                    <?php 
                    $libros = 0;
                    foreach($recursos_stats as $stat) {
                        if($stat['tipo'] == 'libro') {
                            $libros = $stat['total'];
                            break;
                        }
                    }
                    ?>
                    <h2 class="display-4"><?php echo $libros; ?></h2>
                    <p class="text-muted mb-0">En inventario</p>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stats-card juegos h-100">
                <div class="card-body">
                    <i class="fas fa-gamepad"></i>
                    <h5 class="card-title">Juegos</h5>
                    <?php 
                    $juegos = 0;
                    foreach($recursos_stats as $stat) {
                        if($stat['tipo'] == 'juego') {
                            $juegos = $stat['total'];
                            break;
                        }
                    }
                    ?>
                    <h2 class="display-4"><?php echo $juegos; ?></h2>
                    <p class="text-muted mb-0">Material didáctico</p>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stats-card prestamos h-100">
                <div class="card-body">
                    <i class="fas fa-exchange-alt"></i>
                    <h5 class="card-title">Préstamos Activos</h5>
                    <h2 class="display-4"><?php echo $prestamos_stats['activos']; ?></h2>
                    <p class="text-muted mb-0"><?php echo $prestamos_stats['atrasados']; ?> atrasados</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- Préstamos atrasados -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-danger text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-exclamation-triangle me-2"></i>Préstamos Atrasados
                        <span class="badge bg-light text-danger ms-2"><?php echo count($atrasados); ?></span>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if(count($atrasados) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm">
                                <thead>
                                    <tr>
                                        <th>Usuario</th>
                                        <th>Grupo</th>
                                        <th>Recurso</th>
                                        <th>Vencimiento</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($atrasados as $atrasado): ?>
                                        <tr>
                                            <td class="fw-bold"><?php echo $atrasado['usuario']; ?></td>
                                            <td><span class="badge bg-info"><?php echo $atrasado['grupo'] ?: 'Sin grupo'; ?></span></td>
                                            <td><?php echo $atrasado['recurso']; ?></td>
                                            <td class="text-danger fw-bold">
                                                <?php echo date('d/m/Y', strtotime($atrasado['fecha_devolucion_estimada'])); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                            <p class="text-muted">No hay préstamos atrasados</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Recursos más populares -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-line me-2"></i>Recursos Más Solicitados
                    </h5>
                </div>
                <div class="card-body">
                    <?php if(count($recursos_populares) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm">
                                <thead>
                                    <tr>
                                        <th>Recurso</th>
                                        <th>Tipo</th>
                                        <th>Préstamos</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($recursos_populares as $recurso): ?>
                                        <tr>
                                            <td class="fw-bold"><?php echo $recurso['nombre']; ?></td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo ucfirst($recurso['tipo']); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-success"><?php echo $recurso['total_prestamos']; ?> veces</span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No hay datos de préstamos</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Acciones rápidas -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-bolt me-2"></i>Acciones Rápidas
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3 col-6">
                            <a href="prestamos.php?action=nuevo" class="btn btn-outline-primary w-100 py-3 h-100">
                                <i class="fas fa-plus-circle fa-2x mb-2"></i><br>
                                Nuevo Préstamo
                            </a>
                        </div>
                        <div class="col-md-3 col-6">
                            <a href="recursos.php" class="btn btn-outline-success w-100 py-3 h-100">
                                <i class="fas fa-laptop fa-2x mb-2"></i><br>
                                Ver Recursos
                            </a>
                        </div>
                        <div class="col-md-3 col-6">
                            <a href="prestamos.php" class="btn btn-outline-info w-100 py-3 h-100">
                                <i class="fas fa-list fa-2x mb-2"></i><br>
                                Todos los Préstamos
                            </a>
                        </div>
                        <div class="col-md-3 col-6">
                            <a href="prestamos.php?filtro=atrasados" class="btn btn-outline-warning w-100 py-3 h-100">
                                <i class="fas fa-exclamation-triangle fa-2x mb-2"></i><br>
                                Ver Atrasados
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>