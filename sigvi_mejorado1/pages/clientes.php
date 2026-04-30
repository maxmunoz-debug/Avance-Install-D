<?php
$base = '../';
require_once '../includes/auth.php';
requireLogin();
require_once '../includes/db.php';
$pageTitle = 'Clientes';
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = intval($_POST['id'] ?? 0);
    $tipo     = $_POST['tipo_documento'] ?? 'VARIOS';
    $numero   = trim($_POST['numero_documento'] ?? '') ?: null;
    $nombre   = trim($_POST['nombre_razon_social'] ?? '');
    $direccion= trim($_POST['direccion'] ?? '') ?: null;
    if (!$nombre) { $err = 'El nombre/razón social es obligatorio.'; }
    else {
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE clientes SET tipo_documento=?,numero_documento=?,nombre_razon_social=?,direccion=? WHERE id=?");
            $stmt->bind_param('ssssi',$tipo,$numero,$nombre,$direccion,$id);
        } else {
            $stmt = $conn->prepare("INSERT INTO clientes (tipo_documento,numero_documento,nombre_razon_social,direccion) VALUES (?,?,?,?)");
            $stmt->bind_param('ssss',$tipo,$numero,$nombre,$direccion);
        }
        $stmt->execute() ? $msg='Cliente guardado correctamente.' : ($err='Error: El número de documento ya existe.');
    }
}
if (isset($_GET['delete'])) { $conn->query("DELETE FROM clientes WHERE id=".intval($_GET['delete'])); $msg='Cliente eliminado.'; }
$clientes = $conn->query("SELECT * FROM clientes ORDER BY nombre_razon_social");
$editItem = isset($_GET['edit']) ? $conn->query("SELECT * FROM clientes WHERE id=".intval($_GET['edit']))->fetch_assoc() : null;
$total = $clientes->num_rows;
?>
<?php include '../includes/head.php'; ?>
<?php include '../includes/sidebar.php'; ?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="btn-menu-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
            <div class="topbar-title">
                <h2><i class="bi bi-people-fill text-primary me-2"></i>Clientes</h2>
                <span class="breadcrumb-sub d-none d-sm-block"><?= $total ?> registrados</span>
            </div>
        </div>
        <div class="topbar-actions">
            <div class="search-bar d-none d-md-flex">
                <i class="bi bi-search search-icon"></i>
                <input type="text" id="searchInput" placeholder="Buscar cliente...">
            </div>
            <button class="btn btn-primary" onclick="openModal('modalCliente')">
                <i class="bi bi-person-plus-fill"></i><span>Nuevo Cliente</span>
            </button>
        </div>
    </div>
    <div class="page-content">
        <?php if($msg):?><div class="alert alert-success"><i class="bi bi-check-circle-fill"></i><?=htmlspecialchars($msg)?></div><?php endif;?>
        <?php if($err):?><div class="alert alert-danger"><i class="bi bi-x-circle-fill"></i><?=htmlspecialchars($err)?></div><?php endif;?>
        <div class="d-md-none mb-3">
            <div class="search-bar w-100"><i class="bi bi-search search-icon"></i>
            <input type="text" id="searchInputMobile" placeholder="Buscar..." style="width:100%"></div>
        </div>
        <div class="card">
            <div class="card-header">
                <h3><i class="bi bi-people text-primary"></i> Registro de Clientes</h3>
                <span class="badge badge-secondary"><?=$total?> registros</span>
            </div>
            <div class="table-wrapper">
                <table id="tablaClientes">
                    <thead><tr><th>#</th><th>Tipo Doc.</th><th>N° Documento</th><th>Nombre / Razón Social</th><th>Dirección</th><th>Acciones</th></tr></thead>
                    <tbody>
                    <?php if($total===0):?><tr><td colspan="6" class="text-center py-5 text-muted"><i class="bi bi-inbox" style="font-size:36px;display:block;margin-bottom:10px;opacity:.3"></i>No hay clientes registrados</td></tr>
                    <?php else: $n=1; while($c=$clientes->fetch_assoc()): ?>
                    <tr>
                        <td class="text-muted fw-semibold"><?=$n++?></td>
                        <td><span class="badge <?=$c['tipo_documento']==='DNI'?'badge-info':($c['tipo_documento']==='RUC'?'badge-primary':'badge-secondary')?>"><?=$c['tipo_documento']?></span></td>
                        <td><code style="background:#f1f5f9;padding:2px 8px;border-radius:5px;font-size:12px"><?=$c['numero_documento']??'—'?></code></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div style="width:30px;height:30px;background:linear-gradient(135deg,var(--accent),var(--accent-light));border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:12px;font-weight:700;flex-shrink:0;"><?=strtoupper(substr($c['nombre_razon_social'],0,1))?></div>
                                <span class="fw-semibold"><?=htmlspecialchars($c['nombre_razon_social'])?></span>
                            </div>
                        </td>
                        <td style="color:var(--text-muted);font-size:13px"><?=htmlspecialchars($c['direccion']??'—')?></td>
                        <td><div class="d-flex gap-1">
                            <a href="?edit=<?=$c['id']?>" class="btn btn-warning btn-sm btn-icon" title="Editar"><i class="bi bi-pencil-fill"></i></a>
                            <a href="?delete=<?=$c['id']?>" class="btn btn-danger btn-sm btn-icon" title="Eliminar" onclick="return confirm('¿Eliminar cliente?')"><i class="bi bi-trash3-fill"></i></a>
                        </div></td>
                    </tr>
                    <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div></div>

<div class="sigvi-modal-overlay <?=$editItem?'open':''?>" id="modalCliente">
    <div class="sigvi-modal">
        <div class="sigvi-modal-header">
            <h3><i class="bi bi-person-fill text-primary"></i><?=$editItem?'Editar Cliente':'Nuevo Cliente'?></h3>
            <button class="sigvi-btn-close" onclick="closeModal('modalCliente')"><i class="bi bi-x-lg"></i></button>
        </div>
        <form method="POST">
            <div class="sigvi-modal-body">
                <input type="hidden" name="id" value="<?=$editItem['id']??0?>">
                <div class="form-grid form-grid-2">
                    <div class="form-group">
                        <label>Tipo de Documento</label>
                        <select name="tipo_documento" class="form-control">
                            <?php foreach(['DNI','RUC','VARIOS'] as $t): ?>
                            <option value="<?=$t?>" <?=($editItem['tipo_documento']??'VARIOS')===$t?'selected':''?>><?=$t?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>N° de Documento</label>
                        <input type="text" name="numero_documento" class="form-control" maxlength="15"
                               value="<?=htmlspecialchars($editItem['numero_documento']??'')?>" placeholder="Opcional">
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label>Nombre / Razón Social <span class="required">*</span></label>
                        <input type="text" name="nombre_razon_social" class="form-control" required
                               value="<?=htmlspecialchars($editItem['nombre_razon_social']??'')?>" placeholder="Nombre completo o razón social">
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label>Dirección</label>
                        <input type="text" name="direccion" class="form-control"
                               value="<?=htmlspecialchars($editItem['direccion']??'')?>" placeholder="Dirección (opcional)">
                    </div>
                </div>
            </div>
            <div class="sigvi-modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalCliente')"><i class="bi bi-x"></i> Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-floppy-fill"></i> Guardar</button>
            </div>
        </form>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
<script>tableSearch('searchInput','tablaClientes');tableSearch('searchInputMobile','tablaClientes');<?php if($editItem):?>openModal('modalCliente');<?php endif;?></script>
</body></html>
