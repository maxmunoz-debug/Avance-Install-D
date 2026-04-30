<?php
$base = '../';
require_once '../includes/auth.php';
requireLogin();
require_once '../includes/db.php';
$pageTitle = 'Ventas';
$msg = $err = '';

/* ============================================================
   REGISTRAR VENTA — con Prepared Statements + IGV correcto
   Precio de venta incluye IGV → Total = precio con IGV
   Subtotal (base imponible) = Total / 1.18
   IGV = Total - Subtotal
   ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'nueva_venta') {
    $cliente_id  = intval($_POST['cliente_id']  ?? 0);
    $tipo        = $_POST['tipo_comprobante']    ?? '';
    $forma_pago  = $_POST['forma_pago']         ?? 'Efectivo';
    $items       = json_decode($_POST['items']  ?? '[]', true);
    $total_bruto = floatval($_POST['total_bruto'] ?? 0); // suma precios con IGV
    $total_letras= trim($_POST['total_letras']   ?? '');

    if (!$cliente_id || !in_array($tipo, ['Boleta','Factura']) || empty($items)) {
        $err = 'Datos incompletos: verifica cliente, tipo de comprobante y productos.';
    } else {
        /* Desglose correcto: precio de lista YA incluye IGV 18% */
        $total_final = round($total_bruto, 2);
        $subtotal    = round($total_final / 1.18, 2);
        $igv         = round($total_final - $subtotal, 2);

        $conn->begin_transaction();
        try {
            /* Bloquear serie para evitar duplicados concurrentes */
            $stSerie = $conn->prepare(
                "SELECT id, serie, ultimo_correlativo FROM series WHERE tipo_comprobante = ? LIMIT 1 FOR UPDATE"
            );
            $stSerie->bind_param('s', $tipo);
            $stSerie->execute();
            $serieRow = $stSerie->get_result()->fetch_assoc();
            if (!$serieRow) throw new Exception("No existe serie configurada para '$tipo'. Ve a Configuración > Series.");

            $correlativo = $serieRow['ultimo_correlativo'] + 1;
            $stUpdSerie = $conn->prepare("UPDATE series SET ultimo_correlativo = ? WHERE id = ?");
            $stUpdSerie->bind_param('ii', $correlativo, $serieRow['id']);
            $stUpdSerie->execute();

            $user_id = getUserId();
            $stVenta = $conn->prepare(
                "INSERT INTO ventas (cliente_id, user_id, tipo_comprobante, serie, correlativo,
                 subtotal, igv, total, total_letras, forma_pago, estado)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Completada')"
            );
            $stVenta->bind_param(
                'iissidddss',
                $cliente_id, $user_id, $tipo, $serieRow['serie'], $correlativo,
                $subtotal, $igv, $total_final, $total_letras, $forma_pago
            );
            $stVenta->execute();
            $venta_id = $conn->insert_id;

            /* Detalle + stock */
            $stDetalle = $conn->prepare(
                "INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, precio_unitario, subtotal)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stStock = $conn->prepare(
                "UPDATE productos SET stock = stock - ? WHERE id = ? AND stock >= ?"
            );
            $stCheck = $conn->prepare(
                "SELECT nombre, stock, meses_garantia FROM productos WHERE id = ?"
            );
            $stGar = $conn->prepare(
                "INSERT INTO garantias (venta_id, producto_id, fecha_limite, estado)
                 VALUES (?, ?, ?, 'Vigente')"
            );

            foreach ($items as $item) {
                $prod_id  = intval($item['producto_id']);
                $cantidad = intval($item['cantidad']);
                $precio   = floatval($item['precio_unitario']);
                $sub_det  = round($cantidad * $precio, 2);

                /* Verificar stock con prepared statement */
                $stCheck->bind_param('i', $prod_id);
                $stCheck->execute();
                $prod = $stCheck->get_result()->fetch_assoc();
                if (!$prod) throw new Exception("Producto ID $prod_id no encontrado.");
                if ($prod['stock'] < $cantidad)
                    throw new Exception("Stock insuficiente para: {$prod['nombre']} (disponible: {$prod['stock']})");

                $stDetalle->bind_param('iidd', $venta_id, $prod_id, $cantidad, $precio); // subtotal calc
                // reuse con 5 params
                $stDetalle2 = $conn->prepare(
                    "INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, precio_unitario, subtotal)
                     VALUES (?, ?, ?, ?, ?)"
                );
                $stDetalle2->bind_param('iiddd', $venta_id, $prod_id, $cantidad, $precio, $sub_det);
                $stDetalle2->execute();

                $stStock->bind_param('iii', $cantidad, $prod_id, $cantidad);
                $stStock->execute();

                /* Garantía */
                if ($prod['meses_garantia'] > 0) {
                    $fecha_limite = date('Y-m-d', strtotime("+{$prod['meses_garantia']} months"));
                    $stGar->bind_param('iis', $venta_id, $prod_id, $fecha_limite);
                    $stGar->execute();
                }
            }

            $conn->commit();
            $serie_display = $serieRow['serie'] . '-' . str_pad($correlativo, 6, '0', STR_PAD_LEFT);
            $msg = "✅ Venta registrada: <strong>$serie_display</strong> | Total: <strong>S/ " . number_format($total_final, 2) . "</strong>";

        } catch (Exception $e) {
            $conn->rollback();
            $err = $e->getMessage();
        }
    }
}

/* Anular venta */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'anular') {
    $vid    = intval($_POST['venta_id'] ?? 0);
    $motivo = trim($_POST['motivo']     ?? '');
    if (!$motivo) {
        $err = 'El motivo de anulación es obligatorio.';
    } else {
        $uid = getUserId();
        $stAn = $conn->prepare("UPDATE ventas SET estado='Anulada' WHERE id=? AND estado='Completada'");
        $stAn->bind_param('i', $vid);
        $stAn->execute();
        $stMot = $conn->prepare("INSERT INTO anulaciones (venta_id, user_id, motivo) VALUES (?,?,?)");
        $stMot->bind_param('iis', $vid, $uid, $motivo);
        $stMot->execute();
        $msg = 'Venta anulada correctamente.';
    }
}

$ventas     = $conn->query("SELECT v.*, c.nombre_razon_social AS cliente, u.name AS vendedor
                             FROM ventas v
                             JOIN clientes c ON v.cliente_id = c.id
                             JOIN users u    ON v.user_id    = u.id
                             ORDER BY v.id DESC");
$clientes   = $conn->query("SELECT * FROM clientes ORDER BY nombre_razon_social");
$productos  = $conn->query("SELECT * FROM productos WHERE stock > 0 ORDER BY nombre");
$totalReg   = $ventas->num_rows;
?>
<?php include '../includes/head.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="btn-menu-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
            <div class="topbar-title">
                <h2><i class="bi bi-receipt-cutoff text-primary me-2"></i>Ventas</h2>
                <span class="breadcrumb-sub d-none d-sm-block"><?= $totalReg ?> registros</span>
            </div>
        </div>
        <div class="topbar-actions">
            <div class="search-bar d-none d-md-flex">
                <i class="bi bi-search search-icon"></i>
                <input type="text" id="searchInput" placeholder="Buscar venta...">
            </div>
            <button class="btn btn-primary" onclick="openModal('modalVenta')">
                <i class="bi bi-plus-circle-fill"></i><span>Nueva Venta</span>
            </button>
        </div>
    </div>

    <div class="page-content">
        <?php if ($msg): ?><div class="alert alert-success"><i class="bi bi-check-circle-fill"></i><span><?= $msg ?></span></div><?php endif; ?>
        <?php if ($err): ?><div class="alert alert-danger"><i class="bi bi-x-circle-fill"></i><?= htmlspecialchars($err) ?></div><?php endif; ?>

        <div class="d-md-none mb-3">
            <div class="search-bar w-100"><i class="bi bi-search search-icon"></i>
            <input type="text" id="searchInputMobile" placeholder="Buscar..." style="width:100%"></div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3><i class="bi bi-receipt-cutoff text-primary"></i> Registro de Ventas</h3>
                <span class="badge badge-secondary"><?= $totalReg ?> registros</span>
            </div>
            <div class="table-wrapper">
                <table id="tablaVentas">
                    <thead>
                        <tr>
                            <th>#</th><th>Comprobante</th><th>Cliente</th><th>Vendedor</th>
                            <th>Base Imp.</th><th>IGV 18%</th><th>Total</th>
                            <th>Pago</th><th>Estado</th><th>Fecha</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($totalReg === 0): ?>
                        <tr><td colspan="11" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox" style="font-size:36px;display:block;margin-bottom:10px;opacity:.3"></i>
                            Sin ventas — <button class="btn btn-primary btn-sm mt-2" onclick="openModal('modalVenta')">
                            <i class="bi bi-plus-circle"></i> Registrar primera</button>
                        </td></tr>
                    <?php else: $n = 1; while ($v = $ventas->fetch_assoc()): ?>
                        <tr>
                            <td class="text-muted fw-semibold"><?= $n++ ?></td>
                            <td>
                                <span class="badge <?= $v['tipo_comprobante'] === 'Factura' ? 'badge-primary' : 'badge-info' ?>">
                                    <i class="bi bi-file-earmark-text"></i> <?= $v['tipo_comprobante'] ?>
                                </span>
                                <div style="font-size:11px;color:var(--text-muted)">
                                    <?= $v['serie'] ?>-<?= str_pad($v['correlativo'], 6, '0', STR_PAD_LEFT) ?>
                                </div>
                            </td>
                            <td class="fw-semibold"><?= htmlspecialchars(substr($v['cliente'], 0, 20)) ?></td>
                            <td style="color:var(--text-muted);font-size:13px"><?= htmlspecialchars($v['vendedor']) ?></td>
                            <td style="font-size:13px">S/ <?= number_format($v['subtotal'], 2) ?></td>
                            <td style="font-size:13px;color:var(--text-muted)">S/ <?= number_format($v['igv'], 2) ?></td>
                            <td><strong class="text-primary">S/ <?= number_format($v['total'], 2) ?></strong></td>
                            <td><span class="badge badge-warning"><i class="bi bi-credit-card"></i> <?= htmlspecialchars($v['forma_pago']) ?></span></td>
                            <td>
                                <span class="badge <?= $v['estado'] === 'Completada' ? 'badge-success' : 'badge-danger' ?>">
                                    <i class="bi bi-<?= $v['estado'] === 'Completada' ? 'check-circle' : 'x-circle' ?>"></i>
                                    <?= $v['estado'] ?>
                                </span>
                            </td>
                            <td style="font-size:12px;color:var(--text-muted)"><?= date('d/m/Y', strtotime($v['created_at'])) ?></td>
                            <td>
                                <?php if ($v['estado'] === 'Completada'): ?>
                                <button class="btn btn-danger btn-sm" onclick="abrirAnular(<?= $v['id'] ?>)">
                                    <i class="bi bi-x-circle"></i> Anular
                                </button>
                                <?php else: ?>
                                <span class="text-muted" style="font-size:12px">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div><!-- layout-wrapper -->

<!-- ===== MODAL NUEVA VENTA ===== -->
<div class="sigvi-modal-overlay" id="modalVenta">
    <div class="sigvi-modal modal-lg">
        <div class="sigvi-modal-header">
            <h3><i class="bi bi-receipt-cutoff text-primary"></i> Nueva Venta — Install D</h3>
            <button class="sigvi-btn-close" onclick="closeModal('modalVenta')"><i class="bi bi-x-lg"></i></button>
        </div>
        <form method="POST" id="formVenta" onsubmit="return prepararVenta()">
            <input type="hidden" name="action" value="nueva_venta">
            <input type="hidden" name="items"       id="itemsInput">
            <input type="hidden" name="total_bruto" id="totalBrutoInput">
            <input type="hidden" name="total_letras" id="totalLetrasInput">
            <div class="sigvi-modal-body">
                <!-- Cabecera -->
                <div class="form-grid form-grid-3 mb-4">
                    <div class="form-group">
                        <label>Cliente <span class="required">*</span></label>
                        <select name="cliente_id" class="form-control" required>
                            <option value="">Seleccionar cliente...</option>
                            <?php $clientes->data_seek(0); while ($c = $clientes->fetch_assoc()): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre_razon_social']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tipo Comprobante <span class="required">*</span></label>
                        <select name="tipo_comprobante" class="form-control" required>
                            <option value="Boleta">Boleta</option>
                            <option value="Factura">Factura</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Forma de Pago</label>
                        <select name="forma_pago" class="form-control">
                            <option>Efectivo</option>
                            <option>Tarjeta</option>
                            <option>Transferencia</option>
                            <option>Yape/Plin</option>
                        </select>
                    </div>
                </div>

                <div class="divider"></div>
                <h4 style="font-size:14px;font-weight:700;margin-bottom:12px;display:flex;align-items:center;gap:6px">
                    <i class="bi bi-cart3 text-primary"></i> Carrito de Partes y Accesorios
                </h4>

                <!-- Selector producto -->
                <div class="d-flex gap-2 mb-3 flex-wrap">
                    <select id="selectProducto" class="form-control" style="flex:1;min-width:220px">
                        <option value="">Selecciona un producto del catálogo...</option>
                        <?php $productos->data_seek(0); while ($p = $productos->fetch_assoc()): ?>
                        <option value="<?= $p['id'] ?>"
                                data-precio="<?= $p['precio_venta'] ?>"
                                data-nombre="<?= htmlspecialchars($p['nombre']) ?>"
                                data-stock="<?= $p['stock'] ?>">
                            <?= htmlspecialchars($p['nombre']) ?> — S/ <?= number_format($p['precio_venta'], 2) ?>
                            (Stock: <?= $p['stock'] ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                    <button type="button" class="btn btn-success" onclick="carritoAgregar()">
                        <i class="bi bi-plus-circle-fill"></i> Agregar
                    </button>
                </div>

                <!-- Tabla carrito -->
                <div class="table-wrapper mb-3">
                    <table>
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th style="text-align:center">Cant.</th>
                                <th>P. Unitario (c/IGV)</th>
                                <th>Subtotal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="carrito-tbody">
                            <tr id="carritoVacio">
                                <td colspan="5" class="text-center py-4 text-muted">
                                    <i class="bi bi-cart" style="font-size:26px;display:block;margin-bottom:6px;opacity:.35"></i>
                                    Carrito vacío — agrega productos
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Totales -->
                <div class="d-flex justify-content-end">
                    <div style="background:var(--bg);border-radius:12px;padding:18px 22px;
                                min-width:300px;border:1px solid var(--border)">
                        <div class="d-flex justify-content-between mb-2" style="font-size:13.5px">
                            <span class="text-muted">Base imponible (÷1.18):</span>
                            <span class="fw-bold" id="resSubtotal">S/ 0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2" style="font-size:13.5px">
                            <span class="text-muted">IGV 18% (extraído):</span>
                            <span id="resIGV">S/ 0.00</span>
                        </div>
                        <div class="d-flex justify-content-between pt-2"
                             style="font-size:19px;border-top:2px solid var(--border)">
                            <span class="fw-bold">TOTAL:</span>
                            <span class="fw-bold text-primary" id="resTotal">S/ 0.00</span>
                        </div>
                        <div style="font-size:11px;color:var(--text-muted);margin-top:6px;font-style:italic">
                            * Los precios de lista ya incluyen IGV
                        </div>
                    </div>
                </div>

                <div class="form-group mt-3">
                    <label><i class="bi bi-fonts me-1"></i> Total en Letras</label>
                    <input type="text" id="totalLetrasDisplay" class="form-control"
                           readonly style="background:#f8fafc;font-size:12.5px"
                           placeholder="Se calcula automáticamente...">
                </div>
            </div>
            <div class="sigvi-modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalVenta')">
                    <i class="bi bi-x"></i> Cancelar
                </button>
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-check-circle-fill"></i> Registrar Venta
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ===== MODAL ANULAR ===== -->
<div class="sigvi-modal-overlay" id="modalAnular">
    <div class="sigvi-modal modal-sm">
        <div class="sigvi-modal-header">
            <h3><i class="bi bi-x-octagon-fill text-danger"></i> Anular Venta</h3>
            <button class="sigvi-btn-close" onclick="closeModal('modalAnular')"><i class="bi bi-x-lg"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="action"   value="anular">
            <input type="hidden" name="venta_id" id="anularVentaId">
            <div class="sigvi-modal-body">
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    Esta acción no se puede deshacer. La venta quedará como <strong>Anulada</strong>.
                </div>
                <div class="form-group">
                    <label>Motivo de Anulación <span class="required">*</span></label>
                    <textarea name="motivo" class="form-control" rows="3" required
                        placeholder="Describe el motivo de anulación..."></textarea>
                </div>
            </div>
            <div class="sigvi-modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalAnular')">
                    <i class="bi bi-x"></i> Cancelar
                </button>
                <button type="submit" class="btn btn-danger">
                    <i class="bi bi-x-octagon-fill"></i> Confirmar Anulación
                </button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
<script>
tableSearch('searchInput',       'tablaVentas');
tableSearch('searchInputMobile', 'tablaVentas');

/* ===================================================
   CARRITO — Precios ya incluyen IGV
   Total = suma de (precio × cantidad)
   Base  = Total / 1.18
   IGV   = Total - Base
   =================================================== */
const Carrito = {
    items: [],

    agregar(prod) {
        const ex = this.items.find(i => i.producto_id === prod.id);
        if (ex) { ex.cantidad++; }
        else {
            this.items.push({
                producto_id:   prod.id,
                nombre:        prod.nombre,
                precio_unitario: prod.precio,  /* precio CON IGV */
                cantidad:      1
            });
        }
        this.render();
    },

    quitar(id) {
        this.items = this.items.filter(i => i.producto_id !== id);
        this.render();
    },

    setCantidad(id, qty) {
        const item = this.items.find(i => i.producto_id === id);
        if (item) { item.cantidad = Math.max(1, parseInt(qty) || 1); this.render(); }
    },

    getTotal()    { return this.items.reduce((s,i) => s + i.precio_unitario * i.cantidad, 0); },
    getBase()     { return this.getTotal() / 1.18; },
    getIGV()      { return this.getTotal() - this.getBase(); },

    toJSON() {
        return this.items.map(i => ({
            producto_id:    i.producto_id,
            cantidad:       i.cantidad,
            precio_unitario: i.precio_unitario
        }));
    },

    render() {
        const tbody = document.getElementById('carrito-tbody');
        if (!this.items.length) {
            tbody.innerHTML = `<tr id="carritoVacio"><td colspan="5" class="text-center py-4 text-muted">
                <i class="bi bi-cart" style="font-size:26px;display:block;margin-bottom:6px;opacity:.35"></i>
                Carrito vacío — agrega productos</td></tr>`;
        } else {
            tbody.innerHTML = this.items.map(it => `
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="product-thumb" style="width:30px;height:30px;font-size:14px">
                                <i class="bi bi-tools"></i>
                            </div>
                            <span class="fw-semibold" style="font-size:13px">${it.nombre}</span>
                        </div>
                    </td>
                    <td style="text-align:center">
                        <input type="number" min="1" value="${it.cantidad}"
                            style="width:64px;padding:5px 7px;border:1.5px solid var(--border);
                                   border-radius:7px;font-size:13px;text-align:center"
                            onchange="Carrito.setCantidad(${it.producto_id}, this.value)">
                    </td>
                    <td>S/ ${it.precio_unitario.toFixed(2)}</td>
                    <td><strong class="text-primary">S/ ${(it.precio_unitario * it.cantidad).toFixed(2)}</strong></td>
                    <td>
                        <button type="button" class="btn btn-danger btn-sm btn-icon"
                            onclick="Carrito.quitar(${it.producto_id})">
                            <i class="bi bi-trash3-fill"></i>
                        </button>
                    </td>
                </tr>`).join('');
        }

        const total = this.getTotal();
        const base  = this.getBase();
        const igv   = this.getIGV();
        document.getElementById('resSubtotal').textContent = 'S/ ' + base.toFixed(2);
        document.getElementById('resIGV').textContent      = 'S/ ' + igv.toFixed(2);
        document.getElementById('resTotal').textContent    = 'S/ ' + total.toFixed(2);
        document.getElementById('totalLetrasDisplay').value = numALetras(total);
    }
};

function carritoAgregar() {
    const sel = document.getElementById('selectProducto');
    const opt = sel.options[sel.selectedIndex];
    if (!opt.value) { showToast('Selecciona un producto primero', 'warning'); return; }
    Carrito.agregar({
        id:     parseInt(opt.value),
        nombre: opt.dataset.nombre,
        precio: parseFloat(opt.dataset.precio)
    });
    showToast(opt.dataset.nombre + ' agregado al carrito ✓');
}

function prepararVenta() {
    if (!Carrito.items.length) {
        showToast('Agrega al menos un producto al carrito', 'warning');
        return false;
    }
    document.getElementById('itemsInput').value      = JSON.stringify(Carrito.toJSON());
    document.getElementById('totalBrutoInput').value = Carrito.getTotal().toFixed(2);
    document.getElementById('totalLetrasInput').value= Carrito.getBase() < 1
        ? numALetras(Carrito.getTotal())
        : numALetras(Carrito.getTotal());
    return true;
}

function abrirAnular(id) {
    document.getElementById('anularVentaId').value = id;
    openModal('modalAnular');
}

/* ---- Número a letras (Soles) ---- */
function numALetras(n) {
    n = Math.round(n * 100) / 100;
    const ent = Math.floor(n);
    const dec = Math.round((n - ent) * 100);
    const u  = ['','UNO','DOS','TRES','CUATRO','CINCO','SEIS','SIETE','OCHO','NUEVE','DIEZ',
                 'ONCE','DOCE','TRECE','CATORCE','QUINCE','DIECISÉIS','DIECISIETE',
                 'DIECIOCHO','DIECINUEVE','VEINTE'];
    const d  = ['','','VEINTI','TREINTA','CUARENTA','CINCUENTA','SESENTA','SETENTA','OCHENTA','NOVENTA'];
    const c  = ['','CIEN','DOSCIENTOS','TRESCIENTOS','CUATROCIENTOS','QUINIENTOS',
                 'SEISCIENTOS','SETECIENTOS','OCHOCIENTOS','NOVECIENTOS'];
    let s = '';
    if (ent >= 1000) s += (Math.floor(ent/1000) === 1 ? 'MIL' : u[Math.floor(ent/1000)] + ' MIL') + ' ';
    const r = ent % 1000;
    if (r >= 100) s += (r === 100 ? 'CIEN ' : c[Math.floor(r/100)] + ' ');
    const r2 = r % 100;
    if (r2 <= 20) s += u[r2];
    else if (r2 % 10 === 0) s += d[Math.floor(r2/10)];
    else s += (r2 < 30 ? d[2] : d[Math.floor(r2/10)] + ' Y ') + u[r2 % 10];
    return s.trim() + ' CON ' + String(dec).padStart(2, '0') + '/100 SOLES';
}
</script>
</body>
</html>
