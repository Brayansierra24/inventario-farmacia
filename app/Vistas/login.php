<section class="login">
    <h1>Inventario de farmacia</h1>
    <?php if ($error): ?><p class="aviso error" role="alert"><?= e($error) ?></p><?php endif ?>
    <form method="post" action="/login" class="campos">
        <?= csrf() ?>
        <label>Usuario <input name="usuario" autocomplete="username" required autofocus></label>
        <label>Contraseña <input name="clave" type="password" autocomplete="current-password" required></label>
        <button class="boton">Entrar</button>
    </form>
</section>
