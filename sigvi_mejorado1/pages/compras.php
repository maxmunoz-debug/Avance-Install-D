<?php
$base = '../';
require_once '../includes/auth.php';
requireLogin();
require_once '../includes/db.php';
$pageTitle = 'Compras';
$msg = $err = '';

/* ============================================================
   REGISTRAR COMPRA — Prepared Statements completos
   ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'nueva_compra') {
    $proveedor_id = intval($_POST['proveedor_id']        ?? 0);
    $comprobante  = trim($_POST['comprobante_numero']    ?? '');
    $fecha        = $_POST['fecha_compra']               ?? date('Y-m-d');
    $items        = json_decode($_POST['items']          ?? '[]', true);
    $total        = floatval($_POST['total']             ?? 0);

    if (!$proveedor_id || !$comprobante || empty($items)) {
        $err = 'Completa todos los campos y agrega al menos un producto.';
    } else {
        $conn->begin_transaction();
        try {
            $stComp = $conn->prepare(
                "INSERT INTO compras (proveedor_id, comprobante_numero, total, fecha_compra)
                 VALUES (?, ?, ?, ?)"
            );
            $stComp->bind_param('isds', $proveedor_id, $comprobante, $total, $fecha);
            $stComp->execute();
            $compra_id = $conn->insert_id;

            $stDet   = $conn->prepare(
                "INSERT INTO detalle_compras (compra_id, producto_id, cantidad, precio_compra)
                 VALUES (?, ?, ?, ?)"
            );
            $stStock = $conn->prepare(
                "UPDATE productos SET stock = stock + ? WHERE id = ?"
            );

            foreach ($items as $item) {
                $pid    = intval($item['producto_id']);
                $cant   = intval($item['cantidad']);
                $precio = floatval($item['precio_compra']);

                $stDet->bind_param('iiid', $compra_id, $pid, $cant, $precio);
                $stDet->execute();

                $stStock->bind_param('ii', $cant, $pid);
                $stStock->execute();
            }

            $conn->commit();
            $msg = '✅ Compra registrada. Stock actualizado correctamente.';

        } catch (Exception $e) {
            $conn->rollback();
            $err = $e->getMessage();
        }
    }
}

$compras     = $conn->query("SELECT c.*, p.nombre_comercial AS proveedor
                              FROM compras c
                              JOIN proveedores p ON c.proveedor_id = p.id
                              ORDER BY c.id DESC");
$proveedores = $conn->query("SELECT * FROM proveedores ORDER BY nombre_comercial");
$productos   = $conn->query("SELECT id, nombre FROM productos ORDER BY nombre");
$totalReg    = $compras->num_rows;
?>
<?php include '../includes/head.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="btn-menu-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
            <div class="topbar-title">
                <h2><i class="bi bi-cart-plus-fill text-primary me-2"></i>Compras</h2>
                <span class="breadcrumb-sub d-none d-sm-block"><?= $totalReg ?> registros</span>
            </div>
        </div>
        <div class="topbar-actions">
            <div class="search-bar d-none d-md-flex">
                <i class="bi bi-search search-icon"></i>
                <input type="text" id="searchInput" placeholder="Buscar compra...">
            </div>
            <button class="btn btn-primary" onclick="openModal('modalCompra')">
                <i class="bi bi-plus-circle-fill"></i><span>Nueva Compra</span>
            </button>
        </div>
    </div>

    <div class="page-content">
        <?php if ($msg): ?><div class="alert alert-success"><i class="bi bi-check-circle-fill"></i><?= $msg ?></div><?php endif; ?>
        <?php if ($err): ?><div class="alert alert-danger"><i class="bi bi-x-circle-fill"></i><?= htmlspecialchars($err) ?></div><?php endif; ?>

        <div class="d-md-none mb-3">
            <div class="search-bar w-100"><i class="bi bi-search search-icon"></i>
            <input type="text" id="searchInputMobile" placeholder="Buscar..." style="width:100%"></div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3><i class="bi bi-cart-plus-fill text-primary"></i> Compras a Proveedores</h3>
                <span class="badge badge-secondary"><?= $totalReg ?> registros</span>
            </div>
            <div class="table-wrapper">
                <table id="tablaCompras">
                    <thead>
                        <tr><th>#</th><th>Comprobante</th><th>Proveedor</th><th>Total</th><th>Fecha Compra</th><th>Registrado</th></tr>
                    </thead>
                    <tbody>
                    <?php if ($totalReg === 0): ?>
                        <tr><td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox" style="font-size:36px;display:block;margin-bottom:10px;opacity:.3"></i>
                            Sin compras — <button class="btn btn-primary btn-sm mt-2" onclick="openModal('modalCompra')">
                            <i class="bi bi-plus-circle"></i> Primera compra</button>
                        </td></tr>
                    <?php else: $n = 1; while ($c = $compras->fetch_assoc()): ?>
                        <tr>
                            <td class="text-muted fw-semibold"><?= $n++ ?></td>
                            <td>
                                <code style="background:#f1f5f9;padding:3px 8px;border-radius:5px;
                                             font-size:12px;color:var(--primary-mid);font-weight:600">
                                    <?= htmlspecialchars($c['comprobante_numero']) ?>
                                </code>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div style="width:30px;height:30px;background:linear-gradient(135deg,var(--primary-mid),#2563eb);
                                         border-radius:8px;display:flex;align-items:center;justify-content:center;
                                         color:#fff;font-size:13px;flex-shrink:0;">
                                        <i class="bi bi-truck-front-fill"></i>
                                    </div>
                                    <span class="fw-semibold"><?= htmlspecialchars($c['proveedor']) ?></span>
                                </div>
                            </td>
                            <td><strong class="text-primary">S/ <?= number_format($c['total'], 2) ?></strong></td>
                            <td style="font-size:13px"><?= date('d/m/Y', strtotime($c['fecha_compra'])) ?></td>
                            <td style="font-size:12px;color:var(--text-muted)"><?= date('d/m/Y', strtotime($c['created_at'])) ?></td>
                        </tr>
                    <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div><!-- layout-wrapper -->

<!-- ===== MODAL NUEVA COMPRA ===== -->
<div class="sigvi-modal-overlay" id="modalCompra">
    <div class="sigvi-modal modal-lg">
        <div class="sigvi-modal-header">
            <h3><i class="bi bi-cart-plus-fill text-primary"></i> Registrar Compra — Install D</h3>
            <button class="sigvi-btn-close" onclick="closeModal('modalCompra')"><i class="bi bi-x-lg"></i></button>
        </div>
        <form method="POST" onsubmit="return prepararCompra()">
            <input type="hidden" name="action" value="nueva_compra">
            <input type="hidden" name="items"  id="compraItemsInput">
            <input type="hidden" name="total"  id="compraTotalInput">
            <div class="sigvi-modal-body">
                <div class="form-grid form-grid-3 mb-4">
                    <div class="form-group">
                        <label>Proveedor <span class="required">*</span></label>
                        <select name="proveedor_id" class="form-control" required>
                            <option value="">Seleccionar proveedor...</option>
                            <?php $proveedores->data_seek(0); while ($p = $proveedores->fetch_assoc()): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nombre_comercial']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>N° Comprobante <span class="required">*</span></label>
                        <input type="text" name="comprobante_numero" class="form-control" required
                               placeholder="F001-00001">
                    </div>
                    <div class="form-group">
                        <label>Fecha de Compra</label>
                        <input type="date" name="fecha_compra" class="form-control"
                               value="<?= date('Y-m-d') ?>">
                    </div>
                </div>

                <div class="divider"></div>
                <h4 style="font-size:14px;font-weight:700;margin-bottom:12px;display:flex;align-items:center;gap:6px">
                    <i class="bi bi-boxes text-primary"></i> Partes y Accesorios Comprados
                </h4>

                <div class="d-flex gap-2 mb-3 flex-wrap">
                    <select id="selectProductoCompra" class="form-control" style="flex:1;min-width:220px">
                        <option value="">Selecciona un producto del catálogo...</option>
                        <?php $productos->data_seek(0); while ($p = $productos->fetch_assoc()): ?>
                        <option value="<?= $p['id'] ?>"
                                data-nombre="<?= htmlspecialchars($p['nombre']) ?>">
                            <?= htmlspecialchars($p['nombre']) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                    <button type="button" class="btn btn-success" onclick="compraAgregar()">
                        <i class="bi bi-plus-circle-fill"></i> Agregar
                    </button>
                </div>

                <div class="table-wrapper mb-3">
                    <table>
                        <thead>
                            <tr><th>Producto</th><th style="text-align:center">Cantidad</th><th>Precio Compra (S/)</th><th>Subtotal</th><th></th></tr>
                        </thead>
                        <tbody id="compra-tbody">
                            <tr id="compraVacio">
                                <td colspan="5" class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox" style="font-size:26px;display:block;margin-bottom:6px;opacity:.35"></i>
                                    Agrega productos a esta compra
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-end">
                    <div style="background:var(--bg);border-radius:12px;padding:16px 22px;
                                min-width:260px;border:1px solid var(--border)">
                        <div class="d-flex justify-content-between" style="font-size:19px">
                            <span class="fw-bold">TOTAL COMPRA:</span>
                            <span class="fw-bold text-primary" id="compra-total-display">S/ 0.00</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="sigvi-modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalCompra')">
                    <i class="bi bi-x"></i> Cancelar
                </button>
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-check-circle-fill"></i> Registrar Compra
                </button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
<script>
tableSearch('searchInput',       'tablaCompras');
tableSearch('searchInputMobile', 'tablaCompras');

let compraItems = [];

function compraAgregar() {
    const sel = document.getElementById('selectProductoCompra');
    const opt = sel.options[sel.selectedIndex];
    if (!opt.value) { showToast('Selecciona un producto', 'warning'); return; }
    const ex = compraItems.find(i => i.producto_id == opt.value);
    if (ex) { ex.cantidad++; }
    else {
        compraItems.push({
            producto_id:  parseInt(opt.value),
            nombre:       opt.dataset.nombre,
            cantidad:     1,
            precio_compra: 0
        });
    }
    showToast(opt.dataset.nombre + ' agregado ✓');
    renderCompra();
}

function renderCompra() {
    const tbody = document.getElementById('compra-tbody');
    if (!compraItems.length) {
        tbody.innerHTML = `<tr id="compraVacio"><td colspan="5" class="text-center py-4 text-muted">
            <i class="bi bi-inbox" style="font-size:26px;display:block;margin-bottom:6px;opacity:.35"></i>
            Agrega productos</td></tr>`;
        document.getElementById('compra-total-display').textContent = 'S/ 0.00';
        return;
    }
    tbody.innerHTML = compraItems.map((item, i) => `
        <tr>
            <td>
                <div class="d-flex align-items-center gap-2">
                    <div class="product-thumb" style="width:30px;height:30px;font-size:14px">
                        <i class="bi bi-tools"></i>
                    </div>
                    <span class="fw-semibold" style="font-size:13px">${item.nombre}</span>
                </div>
            </td>
            <td style="text-align:center">
                <input type="number" min="1" value="${item.cantidad}"
                    style="width:64px;padding:5px 7px;border:1.5px solid var(--border);
                           border-radius:7px;font-size:13px;text-align:center"
                    onchange="compraItems[${i}].cantidad = Math.max(1, +this.value || 1); renderCompra()">
            </td>
            <td>
                <div style="position:relative;display:inline-flex;align-items:center">
                    <span style="position:absolute;left:9px;color:var(--text-muted);font-size:12px;font-weight:600">S/</span>
                    <input type="number" min="0" step="0.01" value="${item.precio_compra}"
                        placeholder="0.00"
                        style="width:110px;padding:5px 8px 5px 26px;border:1.5px solid var(--border);
                               border-radius:7px;font-size:13px"
                        onchange="compraItems[${i}].precio_compra = +this.value || 0; renderCompra()">
                </div>
            </td>
            <td><strong class="text-primary">S/ ${(item.cantidad * item.precio_compra).toFixed(2)}</strong></td>
            <td>
                <button type="button" class="btn btn-danger btn-sm btn-icon"
                    onclick="compraItems.splice(${i}, 1); renderCompra()">
                    <i class="bi bi-trash3-fill"></i>
                </button>
            </td>
        </tr>`).join('');

    const total = compraItems.reduce((s, i) => s + i.cantidad * i.precio_compra, 0);
    document.getElementById('compra-total-display').textContent = 'S/ ' + total.toFixed(2);
}

function prepararCompra() {
    if (!compraItems.length) { showToast('Agrega al menos un producto', 'warning'); return false; }
    const total = compraItems.reduce((s, i) => s + i.cantidad * i.precio_compra, 0);
    document.getElementById('compraItemsInput').value = JSON.stringify(compraItems);
    document.getElementById('compraTotalInput').value = total.toFixed(2);
    return true;
}
</script>
</body>
</html>
