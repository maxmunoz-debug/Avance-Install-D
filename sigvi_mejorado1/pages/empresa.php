<?php
$base='../'; require_once '../includes/auth.php'; requireLogin(); require_once '../includes/db.php';
$pageTitle='Empresa'; $msg=$err='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $ruc=trim($_POST['ruc']??''); $razon=trim($_POST['razon_social']??'');
    $dir=trim($_POST['direccion']??''); $dist=trim($_POST['distrito']??''); $ciudad=trim($_POST['ciudad']??'Trujillo');
    if (!$ruc||!$razon) { $err='RUC y razón social son obligatorios.'; }
    else {
        $ex=$conn->query("SELECT id FROM empresa LIMIT 1")->fetch_assoc();
        if ($ex) { $stmt=$conn->prepare("UPDATE empresa SET ruc=?,razon_social=?,direccion=?,distrito=?,ciudad=? WHERE id=?"); $stmt->bind_param('sssssi',$ruc,$razon,$dir,$dist,$ciudad,$ex['id']); }
        else { $stmt=$conn->prepare("INSERT INTO empresa(ruc,razon_social,direccion,distrito,ciudad) VALUES(?,?,?,?,?)"); $stmt->bind_param('sssss',$ruc,$razon,$dir,$dist,$ciudad); }
        $stmt->execute() ? $msg='Datos de empresa guardados correctamente.' : ($err='Error al guardar.');
    }
}
$empresa=$conn->query("SELECT * FROM empresa LIMIT 1")->fetch_assoc();
?>
<?php include '../includes/head.php'; ?><?php include '../includes/sidebar.php'; ?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="btn-menu-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
            <div class="topbar-title"><h2><i class="bi bi-building-fill-gear text-primary me-2"></i>Datos de la Empresa</h2><span class="breadcrumb-sub d-none d-sm-block">Install D · Configuración</span></div>
        </div>
    </div>
    <div class="page-content">
        <?php if($msg):?><div class="alert alert-success"><i class="bi bi-check-circle-fill"></i><?=htmlspecialchars($msg)?></div><?php endif;?>
        <?php if($err):?><div class="alert alert-danger"><i class="bi bi-x-circle-fill"></i><?=htmlspecialchars($err)?></div><?php endif;?>
        <div class="row g-4">
            <div class="col-lg-8 col-12">
                <div class="card">
                    <div class="card-header"><h3><i class="bi bi-building text-primary"></i> Información de la Empresa</h3></div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-grid form-grid-2">
                                <div class="form-group"><label>RUC <span class="required">*</span></label><input type="text" name="ruc" class="form-control" required maxlength="11" placeholder="20123456789" value="<?=htmlspecialchars($empresa['ruc']??'')?>"></div>
                                <div class="form-group"><label>Razón Social <span class="required">*</span></label><input type="text" name="razon_social" class="form-control" required value="<?=htmlspecialchars($empresa['razon_social']??'')?>" placeholder="Install D S.A.C."></div>
                                <div class="form-group" style="grid-column:1/-1"><label>Dirección</label><input type="text" name="direccion" class="form-control" value="<?=htmlspecialchars($empresa['direccion']??'')?>" placeholder="Av. Principal 123"></div>
                                <div class="form-group"><label>Distrito</label><input type="text" name="distrito" class="form-control" value="<?=htmlspecialchars($empresa['distrito']??'')?>" placeholder="Trujillo"></div>
                                <div class="form-group"><label>Ciudad</label><input type="text" name="ciudad" class="form-control" value="<?=htmlspecialchars($empresa['ciudad']??'Trujillo')?>"></div>
                            </div>
                            <div class="mt-4"><button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-floppy-fill"></i> Guardar Datos</button></div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-12">
                <div class="card" style="background:linear-gradient(135deg,var(--primary) 0%,var(--primary-mid) 100%);border:none;color:#fff">
                    <div class="card-body text-center" style="padding:32px 24px">
                        <div style="width:72px;height:72px;background:var(--accent);border-radius:18px;display:flex;align-items:center;justify-content:center;font-size:32px;margin:0 auto 18px;box-shadow:0 8px 24px rgba(232,112,10,0.4)"><i class="bi bi-car-front-fill"></i></div>
                        <div style="font-size:22px;font-weight:900;letter-spacing:2px">INSTALL D</div>
                        <div style="font-size:12px;opacity:.6;margin-top:6px">Partes &amp; Accesorios Automotrices</div>
                        <?php if($empresa): ?>
                        <div class="divider" style="border-color:rgba(255,255,255,.15);margin:20px 0"></div>
                        <div style="font-size:13px;opacity:.8;line-height:1.8">
                            <div><i class="bi bi-upc me-2"></i><?=htmlspecialchars($empresa['ruc']??'')?></div>
                            <div><i class="bi bi-geo-alt me-2"></i><?=htmlspecialchars($empresa['distrito']??'')?>, <?=htmlspecialchars($empresa['ciudad']??'')?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card mt-3">
                    <div class="card-body">
                        <h3 style="font-size:14px;font-weight:700;margin-bottom:12px"><i class="bi bi-info-circle text-primary me-2"></i>Sobre SIGVI</h3>
                        <p style="font-size:12.5px;color:var(--text-muted);line-height:1.7;margin:0">Sistema de Gestión de Ventas e Inventario diseñado para <strong>Install D</strong>. Controla ventas, inventario, garantías y compras de partes y accesorios automotrices.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
</body></html>
