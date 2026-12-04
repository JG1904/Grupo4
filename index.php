<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$module = isset($_GET['modulo']) && is_string($_GET['modulo']) ? $_GET['modulo'] : '';
$showLogin = in_array($module, array('acm', 'grupo4'), true);

if ($showLogin && isset($_SESSION['user']) && is_array($_SESSION['user'])) {
    $roleId = isset($_SESSION['user']['rol_id']) ? (int) $_SESSION['user']['rol_id'] : -1;
    if ($roleId === 1 || $roleId === 0) {
        if ($module === 'acm') {
            $destination = $roleId === 1
                ? 'views/concreto_movimientos.php'
                : 'views_usuario/concreto_movimientos.php';
        } else {
            $destination = $roleId === 1
                ? 'views/index_admin.php'
                : 'views_usuario/index_usuario.php';
        }
        header('Location: ' . $destination);
        exit;
    }
}

$isAcmLogin = $module === 'acm';
$loginError = isset($_GET['msg3']) && $_GET['msg3'] === 'danger';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $showLogin ? ($isAcmLogin ? 'Iniciar sesión | ACM' : 'Iniciar sesión | Ingeniería Grupo 4') : 'Seleccione un sistema | Ingeniería Grupo 4'; ?></title>
    <?php if ($showLogin): ?>
        <link rel="stylesheet" href="css/main.css">
        <link rel="stylesheet" href="css/login.css">
        <link rel="stylesheet" href="css/portal.css">
    <?php else: ?>
        <link rel="stylesheet" href="css/portal.css">
    <?php endif; ?>
</head>
<?php if ($showLogin): ?>
<body class="login-page">
    <main class="login-shell<?php echo $isAcmLogin ? ' login-shell--acm' : ''; ?>">
        <section class="login-panel" aria-labelledby="login-title">
            <div class="login-brand">
                <img
                    src="<?php echo $isAcmLogin ? 'images/acm-logo.jpeg' : 'images/grupo4.png'; ?>"
                    alt="<?php echo $isAcmLogin ? 'Asfaltos-Concretos Manto 2016, C.A.' : 'Ingeniería Grupo 4'; ?>"
                    class="login-logo"
                >
                <p class="login-system-name">
                    <?php echo $isAcmLogin ? 'Informes de concreto' : 'Gestión de obras y proyectos'; ?>
                </p>
            </div>

            <div class="login-content">
                <h1 id="login-title">Iniciar sesión</h1>
                <p class="login-intro">
                    <?php echo $isAcmLogin ? 'Ingresa para continuar al módulo de ACM.' : 'Ingresa tus datos para continuar.'; ?>
                </p>

                <?php if ($loginError): ?>
                    <p class="login-error" role="alert">La cédula o la clave son incorrectas. Inténtalo de nuevo.</p>
                <?php endif; ?>

                <form name="formulario" action="controller/inicio.php" method="post" class="login-form">
                    <input type="hidden" name="modulo" value="<?php echo htmlspecialchars($module, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="login-field">
                        <label for="cedula">Cédula</label>
                        <input
                            id="cedula"
                            name="cedula"
                            type="text"
                            inputmode="numeric"
                            autocomplete="username"
                            pattern="[0-9]{7,8}"
                            minlength="7"
                            maxlength="8"
                            required
                        >
                    </div>

                    <div class="login-field">
                        <label for="myInput">Clave</label>
                        <input
                            id="myInput"
                            name="pass"
                            type="password"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <div class="password-toggle">
                        <input id="show-password" type="checkbox" onclick="myFunction()" aria-controls="myInput">
                        <label for="show-password">Ver clave</label>
                    </div>

                    <button type="submit" name="ingresar" class="login-submit">Ingresar</button>
                </form>
                <a class="login-change-module" href="index.php">Cambiar de sistema</a>
            </div>
        </section>

        <aside class="login-visual<?php echo $isAcmLogin ? ' login-visual--acm' : ''; ?>" aria-label="<?php echo $isAcmLogin ? 'Módulo ACM' : 'Obra de ingeniería'; ?>">
            <div class="login-visual-copy">
                <p><?php echo $isAcmLogin ? 'Asfaltos-Concretos Manto 2016, C.A.' : 'Ingeniería Grupo 4'; ?></p>
                <h2><?php echo $isAcmLogin ? 'Informes y control de concreto.' : 'Planifica, administra y construye con confianza.'; ?></h2>
            </div>
        </aside>
    </main>

    <script src="js/MyFunction.js"></script>
</body>
<?php else: ?>
<body class="portal-page">
    <main class="portal-shell">
        <header class="portal-header">
            <img src="images/grupo4.png" alt="Ingeniería Grupo 4">
            <p>Portal de acceso</p>
        </header>

        <section class="portal-content" aria-labelledby="portal-title">
            <p class="portal-eyebrow">Seleccione una organización</p>
            <h1 id="portal-title">¿A dónde desea ingresar?</h1>
            <p class="portal-intro">Elija el sistema al que desea acceder. Se le solicitarán sus credenciales para continuar.</p>

            <div class="portal-options">
                <a class="portal-card portal-card--acm" href="index.php?modulo=acm">
                    <img src="images/acm-logo.jpeg" alt="Asfaltos-Concretos Manto 2016, C.A.">
                    <span class="portal-card-label">Módulo independiente</span>
                    <strong>ACM · Informes de concreto</strong>
                    <span class="portal-card-action">Entrar a ACM <span aria-hidden="true">→</span></span>
                </a>

                <a class="portal-card portal-card--grupo4" href="index.php?modulo=grupo4">
                    <img src="images/grupo4.png" alt="Ingeniería Grupo 4">
                    <span class="portal-card-label">Sistema principal</span>
                    <strong>Ingeniería Grupo 4</strong>
                    <span class="portal-card-action">Entrar a Grupo 4 <span aria-hidden="true">→</span></span>
                </a>
            </div>
        </section>

        <footer class="portal-footer">Seleccione una opción para continuar de forma segura.</footer>
    </main>
</body>
<?php endif; ?>
</html>
