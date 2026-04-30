<?php
session_start();
require_once 'includes/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $stmt = $conn->prepare("SELECT id, name, password FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Correo o contraseña incorrectos.';
        }
    } else {
        $error = 'Por favor completa todos los campos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIGVI — Iniciar Sesión</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-page">

    <!-- Floating decorative elements -->
    <div style="position:absolute;top:12%;left:8%;opacity:.06;font-size:120px;color:#fff;pointer-events:none;">
        <i class="bi bi-gear-wide-connected"></i>
    </div>
    <div style="position:absolute;bottom:15%;right:7%;opacity:.05;font-size:100px;color:#fff;pointer-events:none;">
        <i class="bi bi-car-front-fill"></i>
    </div>
    <div style="position:absolute;top:55%;left:5%;opacity:.04;font-size:80px;color:#fff;pointer-events:none;">
        <i class="bi bi-wrench-adjustable"></i>
    </div>

    <div class="login-box">
        <!-- Logo -->
        <div class="login-logo">
            <!-- Imagen sola sin cuadro, con sombra gris/negra -->
            <div class="mb-4 text-center">
                <img src="assets/img/Logo/Logo_Install D.jpeg" alt="Logo" class="rounded-circle" 
                     style="width: 120px; height: 120px; object-fit: cover; box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);">
            </div>
            <h1>SIGVI</h1>
            <p class="tagline">Sistema de Gestión de Ventas e Inventario</p>
            <span class="company-label">INSTALL D · AUTOMOTRIZ</span>
        </div>

        <!-- Error -->
        <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <!-- Form -->
        <form method="POST" novalidate>
            <div class="form-group mb-3">
                <label for="email">
                    <i class="bi bi-envelope-fill me-1" style="color:var(--accent)"></i>
                    Correo electrónico
                </label>
                <input type="email" id="email" name="email" class="form-control"
                       placeholder="admin@installd.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       required autofocus>
            </div>

            <div class="form-group mb-4">
                <label for="password">
                    <i class="bi bi-lock-fill me-1" style="color:var(--accent)"></i>
                    Contraseña
                </label>
                <div style="position:relative">
                    <input type="password" id="password" name="password" class="form-control"
                           placeholder="••••••••" required style="padding-right:44px">
                    <button type="button" onclick="togglePass()"
                        style="position:absolute;right:12px;top:50%;transform:translateY(-50%);
                               background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:16px;"
                        id="togglePassBtn">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-100 justify-content-center">
                <i class="bi bi-box-arrow-in-right"></i>
                Iniciar Sesión
            </button>
        </form>

        <!-- Demo credentials -->
        <div style="margin-top:22px;padding:14px;background:#f8fafc;border-radius:10px;
                    font-size:12.5px;color:var(--text-muted);text-align:center;border:1px solid var(--border);">
            <i class="bi bi-info-circle text-primary me-1"></i>
            <strong>Credenciales de prueba</strong><br>
            <code>admin@sigvi.com</code> · <code>password</code>
        </div>
    </div>
</div>

<script>
function togglePass() {
    const inp = document.getElementById('password');
    const ico = document.getElementById('eyeIcon');
    if (inp.type === 'password') {
        inp.type = 'text';
        ico.className = 'bi bi-eye-slash';
    } else {
        inp.type = 'password';
        ico.className = 'bi bi-eye';
    }
}
</script>
</body>
</html>