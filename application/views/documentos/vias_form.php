<?php
/*
 * Filas VIA del formulario de documento (generar y editar), sin limite.
 * Campos: via / cargovia, via2 / cargovia2, via3 / cargovia3, ... La primera fila siempre esta; las
 * nuevas las crea documento-form.js a partir del molde #gd-molde-via.
 * Recibe $vias: lista de array('nombre' => .., 'cargo' => ..) ya guardados (puede estar vacia).
 */
$vias = isset($vias) ? array_values($vias) : array();
if (!$vias) {
    $vias[] = array('nombre' => '', 'cargo' => '');
}
$fila = function ($i, $nombre, $cargo) {
    $sufijo = $i == 1 ? '' : $i;
    ?>
    <div class="gd-fila gd-fila-via">
        <div class="gd-etiqueta"><?php if ($i == 1): ?>VÍA:<small>opcional</small><?php endif; ?></div>
        <div>
            <div class="gd-par">
                <?php echo Form::input('via' . $sufijo, $nombre, array('id' => 'via' . $sufijo, 'class' => 'gd-via', 'autocomplete' => 'off', 'placeholder' => 'Nombre')); ?>
                <?php echo Form::input('cargovia' . $sufijo, $cargo, array('id' => 'cargovia' . $sufijo, 'class' => 'gd-cargovia', 'autocomplete' => 'off', 'placeholder' => 'Cargo')); ?>
            </div>
            <div class="gd-ayuda">
                <span>
                    <a href="#" class="gd-otro-via"><i class="fa fa-user-plus"></i> Agregar otro VÍA</a>
                    <?php if ($i == 1): ?><em class="gd-consejo"><i class="fa fa-lightbulb-o"></i> <span>Autoridades intermedias de cargo superior, que dan instrucción. Vacío si va directo.</span></em><?php endif; ?>
                </span>
                <?php if ($i == 1): ?>
                    <a href="#" class="gd-limpiar" title="Limpiar"><i class="fa fa-eraser"></i> Limpiar</a>
                <?php else: ?>
                    <a href="#" class="gd-limpiar gd-quitar" title="Quitar"><i class="fa fa-trash-o"></i> Quitar</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
};
foreach ($vias as $k => $v) {
    $fila($k + 1, $v['nombre'], $v['cargo']);
}
?>
<script type="text/html" id="gd-molde-via"><?php $fila(2, '', ''); ?></script>
