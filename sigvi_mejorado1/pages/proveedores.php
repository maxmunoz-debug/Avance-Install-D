<?php
$base='../'; require_once '../includes/auth.php'; requireLogin(); require_once '../includes/db.php';
$pageTitle='Proveedores'; $msg=$err='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $id=intval($_POST['id']??0); $ruc=trim($_POST['ruc']??''); $nombre=trim($_POST['nombre_comercial']??'');
    $contacto=trim($_POST['contacto_nombre']??'')?:null; $tel=trim($_POST['telefono']??'')?:null;
    if (!$ruc||!$nombre) { $err='RUC y nombre son obligatorios.'; }
    else {
        if ($id>0) { $stmt=$conn->prepare("UPDATE proveedores SET ruc=?,nombre_comercial=?,contacto_nombre=?,telefono=? WHERE id=?"); $stmt->bind_param('ssssi',$ruc,$nombre,$contacto,$tel,$id); }
        else { $stmt=$conn->prepare("INSERT INTO proveedores(ruc,nombre_comercial,contacto_nombre,telefono) VALUES(?,?,?,?)"); $stmt->bind_param('ssss',$ruc,$nombre,$contacto,$tel); }
        $stmt->execute() ? $msg='Proveedor guardado.' : ($err='Error: El RUC ya existe.');
    }
}
if (isset($_GET['delete'])) { $conn->query("DELETE FROM proveedores WHERE id=".intval($_GET['delete'])); $msg='Proveedor eliminado.'; }
$items=$conn->query("SELECT * FROM proveedores ORDER BY nombre_comercial");
$editItem=isset($_GET['edit'])?$conn->query("SELECT * FROM proveedores WHERE id=".intval($_GET['edit']))->fetch_assoc():null;
$total=$items->num_rows;
?>
<?php include '../includes/head.php'; ?><?php include '../includes/sidebar.php'; ?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="btn-menu-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
            <div class="topbar-title"><h2><i class="bi bi-truck-front-fill text-primary me-2"></i>Proveedores</h2><span class="breadcrumb-sub d-none d-sm-block"><?=$total?> proveedores</span></div>
        </div>
        <div class="topbar-actions">
            <div class="search-bar d-none d-md-flex"><i class="bi bi-search search-icon"></i><input type="text" id="searchInput" placeholder="Buscar proveedor..."></div>
            <button class="btn btn-primary" onclick="openModal('modalProv')"><i class="bi bi-plus-circle-fill"></i><span>Nuevo Proveedor</span></button>
        </div>
    </div>
    <div class="page-content">
        <?php if($msg):?><div class="alert alert-success"><i class="bi bi-check-circle-fill"></i><?=htmlspecialchars($msg)?></div><?php endif;?>
        <?php if($err):?><div class="alert alert-danger"><i class="bi bi-x-circle-fill"></i><?=htmlspecialchars($err)?></div><?php endif;?>
        <div class="d-md-none mb-3"><div class="search-bar w-100"><i class="bi bi-search search-icon"></i><input type="text" id="searchInputMobile" placeholder="Buscar..." style="width:100%"></div></div>
        <div class="card">
            <div class="card-header"><h3><i class="bi bi-truck-front-fill text-primary"></i> Proveedores de Partes Automotrices</h3><span class="badge badge-secondary"><?=$total?> registros</span></div>
            <div class="table-wrapper">
                <table id="tablaProveedores">
                    <thead><tr><th>#</th><th>RUC</th><th>Nombre Comercial</th><th>Contacto</th><th>Teléfono</th><th>Acciones</th></tr></thead>
                    <tbody>
                    <?php if($total===0):?><tr><td colspan="6" class="text-center py-5 text-muted"><i class="bi bi-inbox" style="font-size:36px;display:block;margin-bottom:10px;opacity:.3"></i>No hay proveedores</td></tr>
                    <?php else: $n=1; $items->data_seek(0); while($p=$items->fetch_assoc()): ?>
                    <tr>
                        <td class="text-muted"><?=$n++?></td>
                        <td><code style="background:#f1f5f9;padding:2px 8px;border-radius:5px;font-size:12px"><?=htmlspecialchars($p['ruc'])?></code></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div style="width:30px;height:30px;background:linear-gradient(135deg,var(--primary-mid),#2563eb);border-radius:8px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:13px;flex-shrink:0;"><i class="bi bi-truck-front-fill"></i></div>
                                <span class="fw-semibold"><?=htmlspecialchars($p['nombre_comercial'])?></span>
                            </div>
                        </td>
                        <td><?=htmlspecialchars($p['contacto_nombre']??'—')?></td>
                        <td><?=$p['telefono']?'<a href="tel:'.$p['telefono'].'" style="color:var(--accent)">'.$p['telefono'].'</a>':'—'?></td>
                        <td><div class="d-flex gap-1">
                            <a href="?edit=<?=$p['id']?>" class="btn btn-warning btn-sm btn-icon"><i class="bi bi-pencil-fill"></i></a>
                            <a href="?delete=<?=$p['id']?>" class="btn btn-danger btn-sm btn-icon" onclick="return confirm('¿Eliminar proveedor?')"><i class="bi bi-trash3-fill"></i></a>
                        </div></td>
                    </tr>
                    <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div></div>
<div class="sigvi-modal-overlay <?=$editItem?'open':''?>" id="modalProv">
    <div class="sigvi-modal">
        <div class="sigvi-modal-header"><h3><i class="bi bi-truck-front-fill text-primary"></i><?=$editItem?'Editar':'Nuevo'?> Proveedor</h3><button class="sigvi-btn-close" onclick="closeModal('modalProv')"><i class="bi bi-x-lg"></i></button></div>
        <form method="POST"><div class="sigvi-modal-body"><input type="hidden" name="id" value="<?=$editItem['id']??0?>">
            <div class="form-grid form-grid-2">
                <div class="form-group"><label>RUC <span class="required">*</span></label><input type="text" name="ruc" class="form-control" required maxlength="11" placeholder="20123456789" value="<?=htmlspecialchars($editItem['ruc']??'')?>"></div>
                <div class="form-group"><label>Nombre Comercial <span class="required">*</span></label><input type="text" name="nombre_comercial" class="form-control" required value="<?=htmlspecialchars($editItem['nombre_comercial']??'')?>" placeholder="Ej: Bosch Perú S.A.C."></div>
                <div class="form-group"><label>Contacto</label><input type="text" name="contacto_nombre" class="form-control" value="<?=htmlspecialchars($editItem['contacto_nombre']??'')?>" placeholder="Nombre del representante"></div>
                <div class="form-group"><label>Teléfono</label><input type="text" name="telefono" class="form-control" value="<?=htmlspecialchars($editItem['telefono']??'')?>" placeholder="999 999 999"></div>
            </div>
        </div>
        <div class="sigvi-modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalProv')"><i class="bi bi-x"></i> Cancelar</button><button type="submit" class="btn btn-primary"><i class="bi bi-floppy-fill"></i> Guardar</button></div>
        </form>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
<script>tableSearch('searchInput','tablaProveedores');tableSearch('searchInputMobile','tablaProveedores');<?php if($editItem):?>openModal('modalProv');<?php endif;?></script>
</body></html>
