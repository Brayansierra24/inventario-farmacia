<h1><?= e($titulo) ?></h1>
<?php if ($error): ?><p class="aviso error" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" class="campos dos">
    <?= csrf() ?>
    <label class="ancho">Nombre <input name="nombre" maxlength="120" required value="<?= e($m['nombre'] ?? '') ?>"></label>
    <label>Categoría
        <select name="categoria_id" required>
            <option value="">Elige una</option>
            <?php foreach ($categorias as $c): ?>
                <option value="<?= $c['id'] ?>"<?= $c['id'] == ($m['categoria_id'] ?? 0) ? ' selected' : '' ?>><?= e($c['nombre']) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <label>Lote <input name="lote" maxlength="40" required value="<?= e($m['lote'] ?? '') ?>"></label>
    <label>Fecha de vencimiento <input type="date" name="fecha_vencimiento" required value="<?= e($m['fecha_vencimiento'] ?? '') ?>"></label>
    <label>Precio <input type="number" name="precio" min="0" step="0.01" required value="<?= e($m['precio'] ?? '') ?>"></label>
    <label>Stock mínimo <input type="number" name="stock_minimo" min="0" required value="<?= e($m['stock_minimo'] ?? '') ?>"></label>
    <?php if (!$id): ?>
        <label>Stock inicial <input type="number" name="stock" min="0" required value="<?= e($m['stock'] ?? '0') ?>"></label>
    <?php else: ?>
        <p class="nota">Stock actual: <strong><?= e($m['stock']) ?></strong>.
            Se cambia con <a href="/movimientos?medicamento_id=<?= $id ?>">entradas y salidas</a>.</p>
    <?php endif ?>
    <div class="botones ancho">
        <button class="boton">Guardar</button>
        <a href="/medicamentos">Cancelar</a>
    </div>
</form>
