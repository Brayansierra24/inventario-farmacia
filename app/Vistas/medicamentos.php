<div class="encabezado">
    <h1>Medicamentos</h1>
    <a class="boton" href="/medicamentos/nuevo">Nuevo medicamento</a>
</div>
<form class="buscador" role="search">
    <input type="search" name="buscar" value="<?= e($buscar) ?>" placeholder="Nombre, lote o categoría" aria-label="Buscar medicamentos">
    <button class="boton secundario">Buscar</button>
    <?php if ($buscar !== ''): ?><a href="/medicamentos">Ver todos</a><?php endif ?>
</form>

<?php if (!$medicamentos): ?>
    <p class="vacio"><?= $buscar !== '' ? 'Ningún medicamento coincide con la búsqueda.' : 'Aún no hay medicamentos.' ?></p>
<?php else: ?>
    <div class="tabla"><table>
        <thead><tr>
            <th>Medicamento</th><th>Categoría</th><th>Lote</th><th>Vence</th>
            <th class="num">Precio</th><th class="num">Stock</th><th class="num">Mínimo</th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($medicamentos as $m): ?>
            <tr>
                <td><?= e($m['nombre']) ?></td>
                <td><?= e($m['categoria']) ?></td>
                <td class="junto"><?= e($m['lote']) ?></td>
                <td><?= fecha($m['fecha_vencimiento']) ?> <?= etiquetaVencimiento($m['dias_para_vencer']) ?></td>
                <td class="num"><?= dinero($m['precio']) ?></td>
                <td class="num">
                    <?php if ($m['stock'] <= $m['stock_minimo']): ?><span class="etiqueta ambar">Bajo</span><?php endif ?>
                    <?= $m['stock'] ?>
                </td>
                <td class="num"><?= $m['stock_minimo'] ?></td>
                <td class="acciones">
                    <a href="/medicamentos/<?= $m['id'] ?>/editar">Editar</a>
                    <form method="post" action="/medicamentos/<?= $m['id'] ?>/eliminar"
                          onsubmit="return confirm('¿Eliminar este medicamento del inventario?')">
                        <?= csrf() ?>
                        <button class="enlace peligro">Eliminar</button>
                    </form>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
<?php endif ?>
