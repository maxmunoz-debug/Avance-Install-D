<?php
$base='../'; require_once '../includes/auth.php'; requireLogin(); require_once '../includes/db.php';
$pageTitle='Garantías'; $msg=$err='';

if (isset($_POST['action'])&&$_POST['action']==='cambiar_estado') {
    $id=intval($_POST['id']); $estado=$_POST['estado']??'';
    if (in_array($estado,['Vigente','Reclamada','Vencida'])) { $conn->query("UPDATE garantias SET estado='$estado' WHERE id=$id"); $msg='Estado actualizado.'; }
}
$conn->query("UPDATE garantias SET estado='Vencida' WHERE fecha_limite < CURDATE() AND estado='Vigente'");

$garantias=$conn->query("
    SELECT g.*,v.serie,v.correlativo,v.tipo_comprobante,
           p.nombre as producto,p.codigo as prod_codigo,
           c.nombre_razon_social as cliente
    FROM garantias g
    JOIN ventas v ON g.venta_id=v.id
    JOIN productos p ON g.producto_id=p.id
    JOIN clientes c ON v.cliente_id=c.id
    ORDER BY g.fecha_limite ASC
");
$total=$garantias->num_rows;
?>
<?php include '../includes/head.php'; ?><?php include '../includes/sidebar.php'; ?>
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left">
            <button class="btn-menu-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
            <div class="topbar-title"><h2><i class="bi bi-shield-check text-primary me-2"></i>Garantías</h2><span class="breadcrumb-sub d-none d-sm-block"><?=$total?> garantías registradas</span></div>
        </div>
        <div class="topbar-actions">
            <div class="search-bar d-none d-md-flex"><i class="bi bi-search search-icon"></i><input type="text" id="searchInput" placeholder="Buscar garantía..."></div>
        </div>
    </div>
    <div class="page-content">
        <?php if($msg):?><div class="alert alert-success"><i class="bi bi-check-circle-fill"></i><?=htmlspecialchars($msg)?></div><?php endif;?>
        <div class="d-md-none mb-3"><div class="search-bar w-100"><i class="bi bi-search search-icon"></i><input type="text" id="searchInputMobile" placeholder="Buscar..." style="width:100%"></div></div>
        <div class="card">
            <div class="card-header"><h3><i class="bi bi-shield-check text-primary"></i> Seguimiento de Garantías</h3><span class="badge badge-secondary"><?=$total?> registros</span></div>
            <div class="table-wrapper">
                <table id="tablaGarantias">
                    <thead><tr><th>#</th><th>Comprobante</th><th>Cliente</th><th>Producto</th><th>Vence</th><th>Días restantes</th><th>Estado</th><th>Cambiar estado</th></tr></thead>
                    <tbody>
                    <?php if($total===0):?><tr><td colspan="8" class="text-center py-5 text-muted"><i class="bi bi-shield" style="font-size:36px;display:block;margin-bottom:10px;opacity:.3"></i>No hay garantías registradas</td></tr>
                    <?php else: $n=1; while($g=$garantias->fetch_assoc()):
                        $hoy=new DateTime(); $lim=new DateTime($g['fecha_limite']);
                        $diff=$hoy->diff($lim); $dias=$g['fecha_limite']>=date('Y-m-d')?$diff->days:-$diff->days;
                    ?>
                    <tr>
                        <td class="text-muted"><?=$n++?></td>
                        <td>
                            <span class="badge <?=$g['tipo_comprobante']==='Boleta'?'badge-info':'badge-primary'?>"><?=$g['tipo_comprobante']?></span>
                            <div style="font-size:11px;color:var(--text-muted)"><?=$g['serie']?>-<?=str_pad($g['correlativo'],6,'0',STR_PAD_LEFT)?></div>
                        </td>
                        <td><span class="fw-semibold"><?=htmlspecialchars($g['cliente'])?></span></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="product-thumb" style="width:30px;height:30px;font-size:14px"><i class="bi bi-tools"></i></div>
                                <div>
                                    <div class="fw-semibold" style="font-size:13px"><?=htmlspecialchars(substr($g['producto'],0,25))?></div>
                                    <div style="font-size:11px;color:var(--text-muted)"><?=$g['prod_codigo']?></div>
                                </div>
                            </div>
                        </td>
                        <td style="font-size:13px"><?=date('d/m/Y',strtotime($g['fecha_limite']))?></td>
                        <td>
                            <?php if($dias>=0): ?>
                                <span class="badge <?=$dias<=30?'badge-warning':'badge-success'?>"><i class="bi bi-clock"></i> <?=$dias?> días</span>
                            <?php else: ?>
                                <span class="badge badge-danger"><i class="bi bi-x-circle"></i> Vencida</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge <?=$g['estado']==='Vigente'?'badge-success':($g['estado']==='Reclamada'?'badge-warning':'badge-danger')?>"><?=$g['estado']?></span></td>
                        <td>
                            <form method="POST" class="d-flex gap-2 align-items-center">
                                <input type="hidden" name="action" value="cambiar_estado">
                                <input type="hidden" name="id" value="<?=$g['id']?>">
                                <select name="estado" class="form-control" style="width:110px;padding:5px 8px;font-size:12px">
                                    <?php foreach(['Vigente','Reclamada','Vencida'] as $est): ?>
                                    <option value="<?=$est?>" <?=$g['estado']===$est?'selected':''?>><?=$est?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm btn-icon"><i class="bi bi-check-lg"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
<script>tableSearch('searchInput','tablaGarantias');tableSearch('searchInputMobile','tablaGarantias');</script>
</body></html>
