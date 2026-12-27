<h1>Inicio</h1>
<dl class="resumen">
    <div><dt>Medicamentos</dt><dd><?= $total ?></dd></div>
    <div><dt>Con stock bajo</dt><dd><?= count($alertas['stock_bajo']) ?></dd></div>
    <div><dt>Vencidos o por vencer</dt><dd><?= count($alertas['por_vencer']) ?></dd></div>
</dl>

<div class="columnas">
    <section>
        <h2>Stock bajo</h2>
        <?php if (!$alertas['stock_bajo']): ?>
            <p class="vacio">Todo está por encima del mínimo.</p>
        <?php else: ?>
            <div class="tabla"><table>
                <thead><tr><th>Medicamento</th><th class="num">Stock</th><th class="num">Mínimo</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($alertas['stock_bajo'] as $m): ?>
                    <tr>
                        <td><?= e($m['nombre']) ?><small>Lote <?= e($m['lote']) ?></small></td>
                        <td class="num"><strong><?= $m['stock'] ?></strong></td>
                        <td class="num"><?= $m['stock_minimo'] ?></td>
                        <td><a href="/movimientos?tipo=entrada&amp;medicamento_id=<?= $m['id'] ?>">Reponer</a></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table></div>
        <?php endif ?>
    </section>
    <section>
        <h2>Vencidos o por vencer en <?= $alertas['dias_alerta'] ?> días</h2>
        <?php if (!$alertas['por_vencer']): ?>
            <p class="vacio">No hay productos próximos a vencer.</p>
        <?php else: ?>
            <div class="tabla"><table>
                <thead><tr><th>Medicamento</th><th>Vence</th><th class="num">Stock</th></tr></thead>
                <tbody>
                <?php foreach ($alertas['por_vencer'] as $m): ?>
                    <tr>
                        <td><?= e($m['nombre']) ?><small>Lote <?= e($m['lote']) ?></small></td>
                        <td><?= fecha($m['fecha_vencimiento']) ?> <?= etiquetaVencimiento($m['dias_para_vencer']) ?></td>
                        <td class="num"><?= $m['stock'] ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table></div>
        <?php endif ?>
    </section>
</div>
