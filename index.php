<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión | Ingeniería Grupo 4</title>
    <link rel="stylesheet" href="css/main.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body class="login-page">
    <main class="login-shell">
        <section class="login-panel" aria-labelledby="login-title">
            <div class="login-brand">
                <img src="images/grupo4.png" alt="Ingeniería Grupo 4" class="login-logo">
                <p class="login-system-name">Gestión de obras y proyectos</p>
            </div>

            <div class="login-content">
                <h1 id="login-title">Iniciar sesión</h1>
                <p class="login-intro">Ingresa tus datos para continuar.</p>

                <?php if (isset($_GET['msg3']) && $_GET['msg3'] === 'danger'): ?>
                    <p class="login-error" role="alert">La cédula o la clave son incorrectas. Inténtalo de nuevo.</p>
                <?php endif; ?>

                <form name="formulario" action="controller/inicio.php" method="post" class="login-form">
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
            </div>
        </section>

        <aside class="login-visual" aria-label="Obra de ingeniería">
            <div class="login-visual-copy">
                <p>Ingeniería Grupo 4</p>
                <h2>Planifica, administra y construye con confianza.</h2>
            </div>
        </aside>
    </main>

    <script src="js/MyFunction.js"></script>
</body>
</html>
