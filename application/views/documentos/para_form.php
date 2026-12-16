<?php
/*
 * Filas "A" adicionales del formulario de documento (generar y editar), sin limite.
 * Campos: destinatario2 / cargo_des2, destinatario3 / cargo_des3, ... Las filas nuevas las crea
 * documento-form.js a partir del molde #gd-molde-para.
 * Recibe $paras: lista de array('nombre' => .., 'cargo' => ..) ya guardados (sin el primero).
 */
$paras = isset($paras) ? array_values($paras) : array();
$fila = function ($i, $nombre, $cargo) {
    ?>
    <div class="gd-fila gd-fila-para">
        <div class="gd-etiqueta"></div>
        <div>
            <div class="gd-par">
                <?php echo Form::input('destinatario' . $i, $nombre, array('id' => 'destinatario' . $i, 'class' => 'gd-para', 'autocomplete' => 'off', 'placeholder' => 'Nombre del destinatario')); ?>
                <?php echo Form::input('cargo_des' . $i, $cargo, array('id' => 'cargo_des' . $i, 'class' => 'gd-cargopara', 'autocomplete' => 'off', 'placeholder' => 'Cargo')); ?>
            </div>
            <div class="gd-ayuda">
                <span><a href="#" class="gd-otro-para"><i class="fa fa-user-plus"></i> Agregar otro destinatario</a></span>
                <a href="#" class="gd-limpiar gd-quitar" title="Quitar"><i class="fa fa-trash-o"></i> Quitar</a>
            </div>
        </div>
    </div>
    <?php
};
foreach ($paras as $k => $p) {
    $fila($k + 2, $p['nombre'], $p['cargo']);
}
?>
<script type="text/html" id="gd-molde-para"><?php $fila(2, '', ''); ?></script>
