<?php
$current = basename($_SERVER['PHP_SELF'], '.php');
$currentDir = basename(dirname($_SERVER['PHP_SELF']));
?>
<!-- Overlay for mobile -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <!-- Brand -->
    <div class="sidebar-brand">
        <div class="brand-icon">
            <!-- Logo de la empresa redondeado y responsivo -->
            <img src="<?= $base ?>assets/img/Logo/Logo_Install D.jpeg" alt="Logo" class="rounded-circle img-fluid" style="width: 40px; height: 40px; object-fit: cover;">
        </div>
        <div class="brand-text">
            <span class="brand-name">Install D</span>
            <span class="brand-sub">SIGVI · Ventas &amp; Inventario</span>
        </div>
        <button class="btn-sidebar-close d-lg-none" onclick="closeSidebar()">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">

        <div class="nav-label">Principal</div>
        <a href="<?= $base ?>dashboard.php"
           class="nav-link-item <?= $current === 'dashboard' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="bi bi-speedometer2"></i></span>
            <span>Dashboard</span>
        </a>

        <div class="nav-label">Ventas</div>
        <a href="<?= $base ?>pages/ventas.php"
           class="nav-link-item <?= $current === 'ventas' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="bi bi-receipt-cutoff"></i></span>
            <span>Ventas</span>
        </a>
        <a href="<?= $base ?>pages/clientes.php"
           class="nav-link-item <?= $current === 'clientes' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="bi bi-people-fill"></i></span>
            <span>Clientes</span>
        </a>
        <a href="<?= $base ?>pages/garantias.php"
           class="nav-link-item <?= $current === 'garantias' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="bi bi-shield-check"></i></span>
            <span>Garantías</span>
        </a>

        <div class="nav-label">Inventario</div>
        <a href="<?= $base ?>pages/productos.php"
           class="nav-link-item <?= $current === 'productos' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="bi bi-boxes"></i></span>
            <span>Productos</span>
        </a>
        <a href="<?= $base ?>pages/compras.php"
           class="nav-link-item <?= $current === 'compras' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="bi bi-cart-plus-fill"></i></span>
            <span>Compras</span>
        </a>
        <a href="<?= $base ?>pages/proveedores.php"
           class="nav-link-item <?= $current === 'proveedores' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="bi bi-truck-front-fill"></i></span>
            <span>Proveedores</span>
        </a>

        <div class="nav-label">Catálogo</div>
        <a href="<?= $base ?>pages/categorias.php"
           class="nav-link-item <?= $current === 'categorias' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="bi bi-tag-fill"></i></span>
            <span>Categorías</span>
        </a>
        <a href="<?= $base ?>pages/marcas.php"
           class="nav-link-item <?= $current === 'marcas' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="bi bi-bookmark-star-fill"></i></span>
            <span>Marcas</span>
        </a>

        <div class="nav-label">Configuración</div>
        <a href="<?= $base ?>pages/empresa.php"
           class="nav-link-item <?= $current === 'empresa' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="bi bi-building-fill-gear"></i></span>
            <span>Empresa</span>
        </a>
        <a href="<?= $base ?>pages/series.php"
           class="nav-link-item <?= $current === 'series' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="bi bi-123"></i></span>
            <span>Series</span>
        </a>
    </nav>

    <!-- User footer -->
    <div class="sidebar-footer">
        <div class="user-avatar-sm"><?= strtoupper(substr(getUserName(), 0, 1)) ?></div>
        <div class="user-details">
            <span class="user-name"><?= htmlspecialchars(getUserName()) ?></span>
            <span class="user-role">Administrador</span>
        </div>
        <a href="<?= $base ?>logout.php" class="btn-logout" title="Cerrar sesión">
            <i class="bi bi-box-arrow-right"></i>
        </a>
    </div>
</aside>