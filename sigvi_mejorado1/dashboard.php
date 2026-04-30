<?php
$base = '';
require_once 'includes/auth.php';
requireLogin();
require_once 'includes/db.php';

$pageTitle = 'Dashboard';

// Stats
$totalVentas    = $conn->query("SELECT COUNT(*) as c, COALESCE(SUM(total),0) as s FROM ventas WHERE estado='Completada'")->fetch_assoc();
$totalProductos = $conn->query("SELECT COUNT(*) as c FROM productos")->fetch_assoc()['c'];
$totalClientes  = $conn->query("SELECT COUNT(*) as c FROM clientes")->fetch_assoc()['c'];
$stockBajo      = $conn->query("SELECT COUNT(*) as c FROM productos WHERE stock <= 5")->fetch_assoc()['c'];
$garantiasVig   = $conn->query("SELECT COUNT(*) as c FROM garantias WHERE estado='Vigente'")->fetch_assoc()['c'];
$totalCompras   = $conn->query("SELECT COALESCE(SUM(total),0) as s FROM compras")->fetch_assoc()['s'];

// Últimas ventas
$ultimasVentas = $conn->query("
    SELECT v.id, v.tipo_comprobante, v.serie, v.correlativo, v.total, v.estado, v.created_at,
           c.nombre_razon_social as cliente
    FROM ventas v
    JOIN clientes c ON v.cliente_id = c.id
    ORDER BY v.id DESC LIMIT 8
");

// Stock bajo
$stockAlerta = $conn->query("
    SELECT p.nombre, p.stock, p.codigo, cat.nombre as categoria
    FROM productos p
    JOIN categorias cat ON p.categoria_id = cat.id
    WHERE p.stock <= 10
    ORDER BY p.stock ASC LIMIT 6
");
?>
<?php include 'includes/head.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<div class="main-content">
    <!-- Topbar -->
    <div class="topbar">
        <div class="topbar-left">
            <button class="btn-menu-toggle" onclick="openSidebar()">
                <i class="bi bi-list"></i>
            </button>
            <div class="topbar-title">
                <h2><i class="bi bi-speedometer2 me-2 text-primary"></i>Dashboard</h2>
                <span class="breadcrumb-sub d-none d-sm-block"><?= date('l, d \d\e F \d\e Y') ?></span>
            </div>
        </div>
        <div class="topbar-actions">
            <a href="pages/ventas.php" class="btn btn-primary">
                <i class="bi bi-plus-circle-fill"></i>
                <span>Nueva Venta</span>
            </a>
        </div>
    </div>

    <div class="page-content">

        <!-- Stats -->
        <div class="stats-grid mb-4">
            <div class="stat-card orange">
                <div class="stat-icon orange"><i class="bi bi-cash-stack"></i></div>
                <div class="stat-info">
                    <div class="stat-value">S/ <?= number_format($totalVentas['s'], 0, '.', ',') ?></div>
                    <div class="stat-label">Total en Ventas</div>
                    <div class="stat-change up"><i class="bi bi-arrow-up-short"></i><?= $totalVentas['c'] ?> ventas completadas</div>
                </div>
            </div>
            <div class="stat-card blue">
                <div class="stat-icon blue"><i class="bi bi-boxes"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= $totalProductos ?></div>
                    <div class="stat-label">Productos en Catálogo</div>
                    <?php if ($stockBajo > 0): ?>
                    <div class="stat-change down"><i class="bi bi-exclamation-triangle"></i><?= $stockBajo ?> con stock bajo</div>
                    <?php else: ?>
                    <div class="stat-change up"><i class="bi bi-check-circle"></i>Stock en orden</div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="stat-card green">
                <div class="stat-icon green"><i class="bi bi-people-fill"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= $totalClientes ?></div>
                    <div class="stat-label">Clientes Registrados</div>
                    <div class="stat-change up"><i class="bi bi-person-plus"></i>Base activa</div>
                </div>
            </div>
            <div class="stat-card cyan">
                <div class="stat-icon cyan"><i class="bi bi-shield-check"></i></div>
                <div class="stat-info">
                    <div class="stat-value"><?= $garantiasVig ?></div>
                    <div class="stat-label">Garantías Vigentes</div>
                    <div class="stat-change <?= $garantiasVig > 0 ? 'down' : 'up' ?>">
                        <i class="bi bi-shield-<?= $garantiasVig > 0 ? 'exclamation' : 'check' ?>"></i>
                        <?= $garantiasVig > 0 ? 'Requieren atención' : 'Sin pendientes' ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick actions -->
        <div class="row g-3 mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body py-3">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-semibold text-muted me-2" style="font-size:13px">Acciones rápidas:</span>
                            <a href="pages/ventas.php" class="btn btn-primary btn-sm">
                                <i class="bi bi-receipt-cutoff"></i> Nueva Venta
                            </a>
                            <a href="pages/productos.php" class="btn btn-outline btn-sm">
                                <i class="bi bi-plus-circle"></i> Agregar Producto
                            </a>
                            <a href="pages/clientes.php" class="btn btn-outline btn-sm">
                                <i class="bi bi-person-plus"></i> Nuevo Cliente
                            </a>
                            <a href="pages/compras.php" class="btn btn-outline btn-sm">
                                <i class="bi bi-cart-plus"></i> Registrar Compra
                            </a>
                            <a href="pages/garantias.php" class="btn btn-outline btn-sm">
                                <i class="bi bi-shield-plus"></i> Garantía
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Últimas ventas -->
            <div class="col-lg-7 col-12">
                <div class="card h-100">
                    <div class="card-header">
                        <h3><i class="bi bi-receipt-cutoff text-primary"></i> Últimas Ventas</h3>
                        <a href="pages/ventas.php" class="btn btn-outline btn-sm">
                            Ver todas <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Comprobante</th>
                                    <th>Cliente</th>
                                    <th>Total</th>
                                    <th>Estado</th>
                                    <th>Fecha</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if ($ultimasVentas->num_rows === 0): ?>
                                <tr><td colspan="6" class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox" style="font-size:28px;display:block;margin-bottom:8px;opacity:.4"></i>
                                    Sin ventas registradas
                                </td></tr>
                            <?php else: ?>
                            <?php while ($v = $ultimasVentas->fetch_assoc()): ?>
                                <tr>
                                    <td><span class="fw-bold text-muted">#<?= $v['id'] ?></span></td>
                                    <td>
                                        <span class="badge <?= $v['tipo_comprobante']==='Boleta' ? 'badge-info' : 'badge-primary' ?>">
                                            <i class="bi bi-file-earmark-text"></i>
                                            <?= $v['tipo_comprobante'] ?>
                                        </span>
                                        <div style="font-size:11px;color:var(--text-muted);margin-top:2px">
                                            <?= $v['serie'] ?>-<?= str_pad($v['correlativo'],8,'0',STR_PAD_LEFT) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div style="width:28px;height:28px;background:linear-gradient(135deg,var(--accent),var(--accent-light));
                                                border-radius:50%;display:flex;align-items:center;justify-content:center;
                                                color:#fff;font-size:11px;font-weight:700;flex-shrink:0;">
                                                <?= strtoupper(substr($v['cliente'],0,1)) ?>
                                            </div>
                                            <span style="font-size:13px"><?= htmlspecialchars(substr($v['cliente'],0,20)) ?></span>
                                        </div>
                                    </td>
                                    <td><strong>S/ <?= number_format($v['total'],2) ?></strong></td>
                                    <td>
                                        <span class="badge <?= $v['estado']==='Completada' ? 'badge-success' : 'badge-danger' ?>">
                                            <i class="bi bi-<?= $v['estado']==='Completada' ? 'check-circle' : 'x-circle' ?>"></i>
                                            <?= $v['estado'] ?>
                                        </span>
                                    </td>
                                    <td style="font-size:12px;color:var(--text-muted)">
                                        <?= date('d/m/Y', strtotime($v['created_at'])) ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Stock bajo + info -->
            <div class="col-lg-5 col-12">
                <!-- Stock bajo -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h3><i class="bi bi-exclamation-triangle-fill text-warning"></i> Stock Bajo</h3>
                        <a href="pages/productos.php" class="btn btn-outline btn-sm">Ver productos</a>
                    </div>
                    <div class="card-body" style="padding-top:8px">
                        <?php
                        $rows = [];
                        while ($p = $stockAlerta->fetch_assoc()) $rows[] = $p;
                        ?>
                        <?php if (empty($rows)): ?>
                        <div class="text-center py-3 text-muted">
                            <i class="bi bi-check-circle-fill text-success" style="font-size:28px;display:block;margin-bottom:6px"></i>
                            Todos los productos tienen stock suficiente
                        </div>
                        <?php else: ?>
                        <?php foreach ($rows as $p): ?>
                        <div class="d-flex align-items-center gap-3 py-2" style="border-bottom:1px solid var(--border)">
                            <div class="product-thumb"><i class="bi bi-tools"></i></div>
                            <div style="flex:1;min-width:0">
                                <div style="font-weight:600;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                                    <?= htmlspecialchars($p['nombre']) ?>
                                </div>
                                <div style="font-size:11px;color:var(--text-muted)"><?= htmlspecialchars($p['categoria']) ?></div>
                            </div>
                            <div class="text-end" style="flex-shrink:0">
                                <span class="badge <?= $p['stock']<=3 ? 'badge-danger' : 'badge-warning' ?>"><?= $p['stock'] ?> uds</span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Info empresa -->
                <div class="card" style="background:linear-gradient(135deg,var(--primary) 0%,var(--primary-mid) 100%);border:none;color:#fff">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div style="width:48px;height:48px;background:var(--accent);border-radius:12px;
                                display:flex;align-items:center;justify-content:center;font-size:22px;">
                                <i class="bi bi-car-front-fill"></i>
                            </div>
                            <div>
                                <div style="font-size:16px;font-weight:800;letter-spacing:1px">Install D</div>
                                <div style="font-size:11px;opacity:.6">Partes &amp; Accesorios Automotrices</div>
                            </div>
                        </div>
                        <div style="font-size:12px;opacity:.7;line-height:1.6">
                            Sistema <strong>SIGVI</strong> — Control integral de ventas, inventario, compras y garantías para tu negocio automotriz.
                        </div>
                        <div class="d-flex gap-2 mt-3 flex-wrap">
                            <a href="pages/empresa.php" class="btn btn-sm" style="background:rgba(255,255,255,0.15);color:#fff;border:1px solid rgba(255,255,255,0.2);">
                                <i class="bi bi-building-fill-gear"></i> Empresa
                            </a>
                            <a href="pages/series.php" class="btn btn-sm" style="background:rgba(255,255,255,0.15);color:#fff;border:1px solid rgba(255,255,255,0.2);">
                                <i class="bi bi-123"></i> Series
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div><!-- /row -->

    </div><!-- /page-content -->
</div><!-- /main-content -->
</div><!-- /layout-wrapper -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $base ?>assets/js/app.js"></script>
</body>
</html>
