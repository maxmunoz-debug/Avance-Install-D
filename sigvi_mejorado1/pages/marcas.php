<?php
$base = '../';
require_once '../includes/auth.php'; requireLogin(); require_once '../includes/db.php';
$pageTitle='Marcas'; $msg=$err='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $id=intval($_POST['id']??0); $nombre=trim($_POST['nombre']??'');
    if (!$nombre) { $err='El nombre es obligatorio.'; }
    else {
        if ($id>0) { $stmt=$conn->prepare("UPDATE marcas SET nombre=? WHERE id=?"); $stmt->bind_param('si',$nombre,$id); }
        else { $stmt=$conn->prepare("INSERT INTO marcas(nombre) VALUES(?)"); $stmt->bind_param('s',$nombre); }
        $stmt->execute() ? $msg='Marca guardada.' : ($err='Error: El nombre ya existe.');
    }
}
if (isset($_GET['delete'])) { $stD=$conn->prepare("DELETE FROM marcas WHERE id=?");$_did=intval($_GET["delete"]);$stD->bind_param("i",$_did);$stD->execute(); $msg='Marca eliminada.'; }
$items=$conn->query("SELECT m.*,COUNT(p.id) as total FROM marcas m LEFT JOIN productos p ON p.marca_id=m.id GROUP BY m.id ORDER BY m.nombre");
$editItem=isset($_GET['edit'])?$conn->query("SELECT * FROM marcas WHERE id=".intval($_GET['edit']))->fetch_assoc():null;
?>
<?php include '../includes/head.php'; ?><?php include '../includes/sidebar.php'; ?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="btn-menu-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
            <div class="topbar-title"><h2><i class="bi bi-bookmark-star-fill text-primary me-2"></i>Marcas</h2><span class="breadcrumb-sub d-none d-sm-block">Marcas automotrices</span></div>
        </div>
        <div class="topbar-actions"><button class="btn btn-primary" onclick="openModal('modalMarca')"><i class="bi bi-plus-circle-fill"></i><span>Nueva Marca</span></button></div>
    </div>
    <div class="page-content">
        <?php if($msg):?><div class="alert alert-success"><i class="bi bi-check-circle-fill"></i><?=htmlspecialchars($msg)?></div><?php endif;?>
        <?php if($err):?><div class="alert alert-danger"><i class="bi bi-x-circle-fill"></i><?=htmlspecialchars($err)?></div><?php endif;?>
        <div class="row g-3">
        <?php while($m=$items->fetch_assoc()): ?>
        <div class="col-xl-3 col-lg-4 col-md-6 col-12">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div style="width:46px;height:46px;background:linear-gradient(135deg,#1b3a5c,#2563a8);border-radius:12px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:20px;flex-shrink:0;"><i class="bi bi-bookmark-star-fill"></i></div>
                        <div>
                            <div class="fw-bold" style="font-size:15px"><?=htmlspecialchars($m['nombre'])?></div>
                            <div class="text-muted" style="font-size:12px"><i class="bi bi-boxes me-1"></i><?=$m['total']?> productos</div>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="?edit=<?=$m['id']?>" class="btn btn-warning btn-sm flex-fill justify-content-center"><i class="bi bi-pencil-fill"></i> Editar</a>
                        <a href="?delete=<?=$m['id']?>" class="btn btn-danger btn-sm btn-icon" onclick="return confirm('¿Eliminar marca?')"><i class="bi bi-trash3-fill"></i></a>
                    </div>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
        </div>
    </div>
</div></div>
<div class="sigvi-modal-overlay <?=$editItem?'open':''?>" id="modalMarca">
    <div class="sigvi-modal" style="max-width:440px">
        <div class="sigvi-modal-header"><h3><i class="bi bi-bookmark-star-fill text-primary"></i><?=$editItem?'Editar':'Nueva'?> Marca</h3><button class="sigvi-btn-close" onclick="closeModal('modalMarca')"><i class="bi bi-x-lg"></i></button></div>
        <form method="POST"><div class="sigvi-modal-body"><input type="hidden" name="id" value="<?=$editItem['id']??0?>">
            <div class="form-group"><label>Nombre de Marca <span class="required">*</span></label>
            <input type="text" name="nombre" class="form-control" required placeholder="Ej: Bosch, Toyota, Goodyear..." value="<?=htmlspecialchars($editItem['nombre']??'')?>"></div>
        </div>
        <div class="sigvi-modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalMarca')"><i class="bi bi-x"></i> Cancelar</button><button type="submit" class="btn btn-primary"><i class="bi bi-floppy-fill"></i> Guardar</button></div>
        </form>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
<script><?php if($editItem):?>openModal('modalMarca');<?php endif;?></script>
</body></html>
