<?php
$base = '../';
require_once '../includes/auth.php'; requireLogin(); require_once '../includes/db.php';
$pageTitle = 'Categorías'; $msg = $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id=$idval=intval($_POST['id']??0); $nombre=trim($_POST['nombre']??'');
    if (!$nombre) { $err='El nombre es obligatorio.'; }
    else {
        if ($id>0) { $stmt=$conn->prepare("UPDATE categorias SET nombre=? WHERE id=?"); $stmt->bind_param('si',$nombre,$id); }
        else { $stmt=$conn->prepare("INSERT INTO categorias(nombre) VALUES(?)"); $stmt->bind_param('s',$nombre); }
        $stmt->execute() ? $msg='Categoría guardada.' : ($err='Error: El nombre ya existe.');
    }
}
if (isset($_GET['delete'])) { $stD=$conn->prepare("DELETE FROM categorias WHERE id=?");$_did=intval($_GET["delete"]);$stD->bind_param("i",$_did);$stD->execute(); $msg='Categoría eliminada.'; }
$items=$conn->query("SELECT c.*,COUNT(p.id) as total_productos FROM categorias c LEFT JOIN productos p ON p.categoria_id=c.id GROUP BY c.id ORDER BY c.nombre");
$editItem=isset($_GET['edit'])?$conn->query("SELECT * FROM categorias WHERE id=".intval($_GET['edit']))->fetch_assoc():null;
?>
<?php include '../includes/head.php'; ?><?php include '../includes/sidebar.php'; ?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="btn-menu-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
            <div class="topbar-title"><h2><i class="bi bi-tag-fill text-primary me-2"></i>Categorías</h2><span class="breadcrumb-sub d-none d-sm-block">Catálogo de productos</span></div>
        </div>
        <div class="topbar-actions"><button class="btn btn-primary" onclick="openModal('modalCat')"><i class="bi bi-plus-circle-fill"></i><span>Nueva Categoría</span></button></div>
    </div>
    <div class="page-content">
        <?php if($msg):?><div class="alert alert-success"><i class="bi bi-check-circle-fill"></i><?=htmlspecialchars($msg)?></div><?php endif;?>
        <?php if($err):?><div class="alert alert-danger"><i class="bi bi-x-circle-fill"></i><?=htmlspecialchars($err)?></div><?php endif;?>
        <div class="row g-3">
        <?php while($cat=$items->fetch_assoc()): ?>
        <div class="col-xl-3 col-lg-4 col-md-6 col-12">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div style="width:46px;height:46px;background:linear-gradient(135deg,var(--accent),var(--accent-light));border-radius:12px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:20px;flex-shrink:0;"><i class="bi bi-tag-fill"></i></div>
                        <div>
                            <div class="fw-bold" style="font-size:15px"><?=htmlspecialchars($cat['nombre'])?></div>
                            <div class="text-muted" style="font-size:12px"><i class="bi bi-boxes me-1"></i><?=$cat['total_productos']?> productos</div>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="?edit=<?=$cat['id']?>" class="btn btn-warning btn-sm flex-fill justify-content-center"><i class="bi bi-pencil-fill"></i> Editar</a>
                        <a href="?delete=<?=$cat['id']?>" class="btn btn-danger btn-sm btn-icon" onclick="return confirm('¿Eliminar categoría?')"><i class="bi bi-trash3-fill"></i></a>
                    </div>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
        </div>
    </div>
</div></div>
<div class="sigvi-modal-overlay <?=$editItem?'open':''?>" id="modalCat">
    <div class="sigvi-modal" style="max-width:440px">
        <div class="sigvi-modal-header"><h3><i class="bi bi-tag-fill text-primary"></i><?=$editItem?'Editar':'Nueva'?> Categoría</h3><button class="sigvi-btn-close" onclick="closeModal('modalCat')"><i class="bi bi-x-lg"></i></button></div>
        <form method="POST"><div class="sigvi-modal-body"><input type="hidden" name="id" value="<?=$editItem['id']??0?>">
            <div class="form-group"><label>Nombre de Categoría <span class="required">*</span></label>
            <input type="text" name="nombre" class="form-control" required placeholder="Ej: Frenos, Filtros, GPS..." value="<?=htmlspecialchars($editItem['nombre']??'')?>"></div>
        </div>
        <div class="sigvi-modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalCat')"><i class="bi bi-x"></i> Cancelar</button><button type="submit" class="btn btn-primary"><i class="bi bi-floppy-fill"></i> Guardar</button></div>
        </form>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
<script><?php if($editItem):?>openModal('modalCat');<?php endif;?></script>
</body></html>
