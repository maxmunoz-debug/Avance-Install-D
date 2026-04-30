<?php
$base='../'; require_once '../includes/auth.php'; requireLogin(); require_once '../includes/db.php';
$pageTitle='Series'; $msg=$err='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $id=intval($_POST['id']??0); $tipo=$_POST['tipo_comprobante']??''; $serie=strtoupper(trim($_POST['serie']??'')); $corr=intval($_POST['ultimo_correlativo']??0);
    if (!$tipo||!$serie) { $err='Todos los campos son obligatorios.'; }
    else {
        if ($id>0) { $stmt=$conn->prepare("UPDATE series SET tipo_comprobante=?,serie=?,ultimo_correlativo=? WHERE id=?"); $stmt->bind_param('ssii',$tipo,$serie,$corr,$id); }
        else { $stmt=$conn->prepare("INSERT INTO series(tipo_comprobante,serie,ultimo_correlativo) VALUES(?,?,?)"); $stmt->bind_param('ssi',$tipo,$serie,$corr); }
        $stmt->execute() ? $msg='Serie guardada.' : ($err='Error al guardar.');
    }
}
if (isset($_GET['delete'])) { $conn->query("DELETE FROM series WHERE id=".intval($_GET['delete'])); $msg='Serie eliminada.'; }
$items=$conn->query("SELECT * FROM series ORDER BY tipo_comprobante,serie");
$editItem=isset($_GET['edit'])?$conn->query("SELECT * FROM series WHERE id=".intval($_GET['edit']))->fetch_assoc():null;
?>
<?php include '../includes/head.php'; ?><?php include '../includes/sidebar.php'; ?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="btn-menu-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
            <div class="topbar-title"><h2><i class="bi bi-123 text-primary me-2"></i>Series de Comprobantes</h2><span class="breadcrumb-sub d-none d-sm-block">Boletas y Facturas</span></div>
        </div>
        <div class="topbar-actions"><button class="btn btn-primary" onclick="openModal('modalSerie')"><i class="bi bi-plus-circle-fill"></i><span>Nueva Serie</span></button></div>
    </div>
    <div class="page-content">
        <?php if($msg):?><div class="alert alert-success"><i class="bi bi-check-circle-fill"></i><?=htmlspecialchars($msg)?></div><?php endif;?>
        <?php if($err):?><div class="alert alert-danger"><i class="bi bi-x-circle-fill"></i><?=htmlspecialchars($err)?></div><?php endif;?>
        <div class="alert alert-info mb-4"><i class="bi bi-info-circle-fill"></i> Las series controlan la numeración automática de <strong>Boletas</strong> (B001) y <strong>Facturas</strong> (F001) según normativa SUNAT.</div>
        <div class="row g-3">
        <?php while($s=$items->fetch_assoc()): ?>
        <div class="col-lg-4 col-md-6 col-12">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div style="width:52px;height:52px;background:<?=$s['tipo_comprobante']==='Boleta'?'linear-gradient(135deg,#0284c7,#0ea5e9)':'linear-gradient(135deg,var(--accent),var(--accent-light))'?>;border-radius:14px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:22px;flex-shrink:0;">
                            <i class="bi bi-file-earmark-text-fill"></i>
                        </div>
                        <div>
                            <span class="badge <?=$s['tipo_comprobante']==='Boleta'?'badge-info':'badge-primary'?> mb-1"><?=$s['tipo_comprobante']?></span>
                            <div style="font-size:22px;font-weight:900;color:var(--text)"><?=htmlspecialchars($s['serie'])?></div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3 p-3" style="background:var(--bg);border-radius:10px">
                        <span style="font-size:12px;color:var(--text-muted)">Último correlativo</span>
                        <span style="font-size:18px;font-weight:800;color:var(--accent)"><?=str_pad($s['ultimo_correlativo'],8,'0',STR_PAD_LEFT)?></span>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="?edit=<?=$s['id']?>" class="btn btn-warning btn-sm flex-fill justify-content-center"><i class="bi bi-pencil-fill"></i> Editar</a>
                        <a href="?delete=<?=$s['id']?>" class="btn btn-danger btn-sm btn-icon" onclick="return confirm('¿Eliminar serie?')"><i class="bi bi-trash3-fill"></i></a>
                    </div>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
        </div>
    </div>
</div></div>
<div class="sigvi-modal-overlay <?=$editItem?'open':''?>" id="modalSerie">
    <div class="sigvi-modal" style="max-width:460px">
        <div class="sigvi-modal-header"><h3><i class="bi bi-123 text-primary"></i><?=$editItem?'Editar':'Nueva'?> Serie</h3><button class="sigvi-btn-close" onclick="closeModal('modalSerie')"><i class="bi bi-x-lg"></i></button></div>
        <form method="POST"><div class="sigvi-modal-body"><input type="hidden" name="id" value="<?=$editItem['id']??0?>">
            <div class="form-grid">
                <div class="form-group"><label>Tipo de Comprobante <span class="required">*</span></label>
                    <select name="tipo_comprobante" class="form-control" required>
                        <option value="">Seleccionar...</option>
                        <?php foreach(['Boleta','Factura'] as $t): ?>
                        <option value="<?=$t?>" <?=($editItem['tipo_comprobante']??'')===$t?'selected':''?>><?=$t?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Serie <span class="required">*</span></label><input type="text" name="serie" class="form-control" required maxlength="4" placeholder="B001 ó F001" value="<?=htmlspecialchars($editItem['serie']??'')?>" style="text-transform:uppercase"></div>
                <div class="form-group"><label>Último Correlativo</label><input type="number" name="ultimo_correlativo" class="form-control" min="0" value="<?=$editItem['ultimo_correlativo']??0?>"></div>
            </div>
        </div>
        <div class="sigvi-modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalSerie')"><i class="bi bi-x"></i> Cancelar</button><button type="submit" class="btn btn-primary"><i class="bi bi-floppy-fill"></i> Guardar</button></div>
        </form>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
<script><?php if($editItem):?>openModal('modalSerie');<?php endif;?></script>
</body></html>
