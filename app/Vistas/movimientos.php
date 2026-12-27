<h1>Entradas y salidas</h1>
<?php if ($error): ?><p class="aviso error" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" action="/movimientos" class="campos fila">
    <?= csrf() ?>
    <label class="crece">Medicamento
        <select name="medicamento_id" required>
            <option value="">Elige uno</option>
            <?php foreach ($medicamentos as $m): ?>
                <option value="<?= $m['id'] ?>"<?= $m['id'] == ($datos['medicamento_id'] ?? 0) ? ' selected' : '' ?>>
                    <?= e("{$m['nombre']} · lote {$m['lote']} · hay {$m['stock']}") ?>
                </option>
            <?php endforeach ?>
        </select>
    </label>
    <label>Tipo
        <select name="tipo">
            <option value="entrada">Entrada</option>
            <option value="salida"<?= ($datos['tipo'] ?? '') === 'salida' ? ' selected' : '' ?>>Salida</option>
        </select>
    </label>
    <label class="corto">Cantidad <input type="number" name="cantidad" min="1" required value="<?= e($datos['cantidad'] ?? '') ?>"></label>
    <label class="crece">Motivo (opcional) <input name="motivo" maxlength="150" value="<?= e($datos['motivo'] ?? '') ?>"></label>
    <button class="boton">Registrar</button>
</form>

<h2>Historial</h2>
<?php if (!$movimientos): ?>
    <p class="vacio">Aún no hay movimientos.</p>
<?php else: ?>
    <div class="tabla"><table>
        <thead><tr>
            <th>Fecha</th><th>Medicamento</th><th>Tipo</th><th class="num">Cantidad</th>
            <th class="num">Stock resultante</th><th>Motivo</th><th>Usuario</th>
        </tr></thead>
        <tbody>
        <?php foreach ($movimientos as $v): ?>
            <tr>
                <td><?= fecha($v['fecha'], 'd/m/Y H:i') ?></td>
                <td><?= e($v['medicamento']) ?><small>Lote <?= e($v['lote']) ?></small></td>
                <td><?= $v['tipo'] === 'entrada' ? 'Entrada' : 'Salida' ?></td>
                <td class="num"><?= ($v['tipo'] === 'entrada' ? '+' : '−') . $v['cantidad'] ?></td>
                <td class="num"><?= $v['stock_resultante'] ?></td>
                <td><?= e($v['motivo']) ?></td>
                <td><?= e($v['usuario']) ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
<?php endif ?>
