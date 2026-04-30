<?php
$base = '../';
require_once '../includes/auth.php';
requireLogin();
require_once '../includes/db.php';

$pageTitle = 'Productos';
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id             = intval($_POST['id'] ?? 0);
    $codigo         = trim($_POST['codigo'] ?? '');
    $nombre         = trim($_POST['nombre'] ?? '');
    $categoria_id   = intval($_POST['categoria_id'] ?? 0);
    $marca_id       = intval($_POST['marca_id'] ?? 0);
    $precio_venta   = floatval($_POST['precio_venta'] ?? 0);
    $stock          = intval($_POST['stock'] ?? 0);
    $meses_garantia = intval($_POST['meses_garantia'] ?? 0);

    if (!$codigo || !$nombre || !$categoria_id || !$marca_id || $precio_venta <= 0) {
        $err = 'Por favor completa todos los campos obligatorios.';
    } else {
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE productos SET codigo=?,nombre=?,categoria_id=?,marca_id=?,precio_venta=?,stock=?,meses_garantia=? WHERE id=?");
            $stmt->bind_param('ssiiddii', $codigo,$nombre,$categoria_id,$marca_id,$precio_venta,$stock,$meses_garantia,$id);
        } else {
            $stmt = $conn->prepare("INSERT INTO productos(codigo,nombre,categoria_id,marca_id,precio_venta,stock,meses_garantia) VALUES(?,?,?,?,?,?,?)");
            $stmt->bind_param('ssiidii', $codigo,$nombre,$categoria_id,$marca_id,$precio_venta,$stock,$meses_garantia);
        }
        if ($stmt->execute()) $msg = $id > 0 ? 'Producto actualizado.' : 'Producto registrado correctamente.';
        else $err = 'Error: El código ya existe o hay un problema en la BD.';
    }
}

if (isset($_GET['delete'])) {
    $conn->query("DELETE FROM productos WHERE id=".intval($_GET['delete']));
    $msg = 'Producto eliminado.';
}

$categorias   = $conn->query("SELECT * FROM categorias ORDER BY nombre");
$marcas       = $conn->query("SELECT * FROM marcas ORDER BY nombre");
$productos    = $conn->query("SELECT p.*,c.nombre as cat_nombre,m.nombre as mar_nombre FROM productos p JOIN categorias c ON p.categoria_id=c.id JOIN marcas m ON p.marca_id=m.id ORDER BY p.nombre");
$editProducto = isset($_GET['edit']) ? $conn->query("SELECT * FROM productos WHERE id=".intval($_GET['edit']))->fetch_assoc() : null;
$totalItems   = $productos->num_rows;
?>
<?php include '../includes/head.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="btn-menu-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
            <div class="topbar-title">
                <h2><i class="bi bi-boxes text-primary me-2"></i>Productos</h2>
                <span class="breadcrumb-sub d-none d-sm-block">Inventario · <?= $totalItems ?> productos</span>
            </div>
        </div>
        <div class="topbar-actions">
            <div class="search-bar d-none d-md-flex">
                <i class="bi bi-search search-icon"></i>
                <input type="text" id="searchInput" placeholder="Buscar producto...">
            </div>
            <button class="btn btn-primary" onclick="openModal('modalProducto')">
                <i class="bi bi-plus-circle-fill"></i>
                <span>Nuevo Producto</span>
            </button>
        </div>
    </div>

    <div class="page-content">
        <?php if ($msg): ?><div class="alert alert-success"><i class="bi bi-check-circle-fill"></i><?= htmlspecialchars($msg) ?></div><?php endif; ?>
        <?php if ($err): ?><div class="alert alert-danger"><i class="bi bi-x-circle-fill"></i><?= htmlspecialchars($err) ?></div><?php endif; ?>

        <!-- Mobile search -->
        <div class="d-md-none mb-3">
            <div class="search-bar w-100">
                <i class="bi bi-search search-icon"></i>
                <input type="text" id="searchInputMobile" placeholder="Buscar producto..." style="width:100%">
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3><i class="bi bi-table text-primary"></i> Catálogo de Productos Automotrices</h3>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge badge-secondary"><?= $totalItems ?> registros</span>
                </div>
            </div>
            <div class="table-wrapper">
                <table id="tablaProductos">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Código</th>
                            <th>Producto</th>
                            <th>Categoría</th>
                            <th>Marca</th>
                            <th>Precio</th>
                            <th>Stock</th>
                            <th>Garantía</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($totalItems === 0): ?>
                        <tr><td colspan="9" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox" style="font-size:36px;display:block;margin-bottom:10px;opacity:.3"></i>
                            No hay productos registrados.<br>
                            <button class="btn btn-primary btn-sm mt-3" onclick="openModal('modalProducto')">
                                <i class="bi bi-plus-circle"></i> Agregar primer producto
                            </button>
                        </td></tr>
                        <?php else: ?>
                        <?php $n=1; while ($p = $productos->fetch_assoc()): ?>
                        <tr>
                            <td class="text-muted fw-semibold"><?= $n++ ?></td>
                            <td>
                                <code style="background:#f1f5f9;padding:3px 8px;border-radius:5px;font-size:12px;color:var(--accent);font-weight:600">
                                    <?= htmlspecialchars($p['codigo']) ?>
                                </code>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="product-thumb"><i class="bi bi-tools"></i></div>
                                    <span class="fw-semibold"><?= htmlspecialchars($p['nombre']) ?></span>
                                </div>
                            </td>
                            <td><span class="badge badge-info"><i class="bi bi-tag"></i> <?= htmlspecialchars($p['cat_nombre']) ?></span></td>
                            <td><span class="fw-semibold"><?= htmlspecialchars($p['mar_nombre']) ?></span></td>
                            <td><strong class="text-primary">S/ <?= number_format($p['precio_venta'],2) ?></strong></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="stock-bar">
                                        <?php
                                        $pct = min(100, ($p['stock']/30)*100);
                                        $cls = $p['stock']<=3?'stock-low':($p['stock']<=10?'stock-med':'stock-high');
                                        ?>
                                        <div class="stock-fill <?= $cls ?>" style="width:<?= $pct ?>%"></div>
                                    </div>
                                    <span class="fw-bold <?= $p['stock']<=3?'text-danger':($p['stock']<=10?'text-warning':'text-success') ?>">
                                        <?= $p['stock'] ?>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <?php if ($p['meses_garantia'] > 0): ?>
                                <span class="badge badge-success"><i class="bi bi-shield-check"></i> <?= $p['meses_garantia'] ?> meses</span>
                                <?php else: ?>
                                <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="?edit=<?= $p['id'] ?>" class="btn btn-warning btn-sm btn-icon" title="Editar">
                                        <i class="bi bi-pencil-fill"></i>
                                    </a>
                                    <a href="?delete=<?= $p['id'] ?>" class="btn btn-danger btn-sm btn-icon" title="Eliminar"
                                       onclick="return confirm('¿Eliminar el producto \'<?= addslashes($p['nombre']) ?>\'?')">
                                        <i class="bi bi-trash3-fill"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div><!-- layout-wrapper -->

<!-- Modal Producto -->
<div class="sigvi-modal-overlay <?= $editProducto ? 'open' : '' ?>" id="modalProducto">
    <div class="sigvi-modal">
        <div class="sigvi-modal-header">
            <h3>
                <i class="bi bi-<?= $editProducto ? 'pencil-square' : 'plus-circle-fill' ?> text-primary"></i>
                <?= $editProducto ? 'Editar Producto' : 'Nuevo Producto' ?>
            </h3>
            <button class="sigvi-btn-close" onclick="closeModal('modalProducto')"><i class="bi bi-x-lg"></i></button>
        </div>
        <form method="POST">
            <div class="sigvi-modal-body">
                <input type="hidden" name="id" value="<?= $editProducto['id'] ?? 0 ?>">
                <div class="form-grid form-grid-2">
                    <div class="form-group">
                        <label>Código <span class="required">*</span></label>
                        <input type="text" name="codigo" class="form-control" required
                               value="<?= htmlspecialchars($editProducto['codigo'] ?? '') ?>"
                               placeholder="Ej: FRE-001">
                    </div>
                    <div class="form-group">
                        <label>Nombre del Producto <span class="required">*</span></label>
                        <input type="text" name="nombre" class="form-control" required
                               value="<?= htmlspecialchars($editProducto['nombre'] ?? '') ?>"
                               placeholder="Ej: Pastillas de freno Bosch">
                    </div>
                    <div class="form-group">
                        <label>Categoría <span class="required">*</span></label>
                        <select name="categoria_id" class="form-control" required>
                            <option value="">Seleccionar categoría...</option>
                            <?php $categorias->data_seek(0); while ($c=$categorias->fetch_assoc()): ?>
                            <option value="<?= $c['id'] ?>" <?= ($editProducto['categoria_id']??'')==$c['id']?'selected':'' ?>>
                                <?= htmlspecialchars($c['nombre']) ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Marca <span class="required">*</span></label>
                        <select name="marca_id" class="form-control" required>
                            <option value="">Seleccionar marca...</option>
                            <?php $marcas->data_seek(0); while ($m=$marcas->fetch_assoc()): ?>
                            <option value="<?= $m['id'] ?>" <?= ($editProducto['marca_id']??'')==$m['id']?'selected':'' ?>>
                                <?= htmlspecialchars($m['nombre']) ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Precio de Venta (S/) <span class="required">*</span></label>
                        <input type="number" name="precio_venta" class="form-control" required step="0.01" min="0.01"
                               value="<?= $editProducto['precio_venta'] ?? '' ?>" placeholder="0.00">
                    </div>
                    <div class="form-group">
                        <label>Stock</label>
                        <input type="number" name="stock" class="form-control" min="0"
                               value="<?= $editProducto['stock'] ?? 0 ?>">
                    </div>
                    <div class="form-group">
                        <label>Meses de Garantía</label>
                        <input type="number" name="meses_garantia" class="form-control" min="0"
                               value="<?= $editProducto['meses_garantia'] ?? 0 ?>" placeholder="0 = sin garantía">
                    </div>
                </div>
            </div>
            <div class="sigvi-modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalProducto')">
                    <i class="bi bi-x"></i> Cancelar
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-<?= $editProducto ? 'floppy-fill' : 'plus-circle-fill' ?>"></i>
                    <?= $editProducto ? 'Actualizar' : 'Guardar Producto' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
<script>
tableSearch('searchInput','tablaProductos');
tableSearch('searchInputMobile','tablaProductos');
<?php if ($editProducto): ?>openModal('modalProducto');<?php endif; ?>
</script>
</body></html>
