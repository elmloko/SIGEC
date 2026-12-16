/*
 * Formulario de documento (generar y editar): libreta de destinatarios.
 * Un clic en una persona de la libreta completa el nombre y cargo de la fila activa (A o VIA).
 * Usa las variables globales $this / $cargo que ya usaban las vistas.
 */
var $this;
var $cargo;

/*
 * Limite de caracteres de cada campo (el servidor manda {nombre_del_campo: maximo} segun la base).
 * Pone maxlength y, como el navegador corta en silencio lo que se pega de mas, avisa debajo del campo.
 */
var GdLimites = {
    aplicar: function (form, largos) {
        var $form = $(form);
        this.largos = largos || {};
        var porClase = {via: '.gd-via', cargovia: '.gd-cargovia', destinatario2: '.gd-para', cargo_des2: '.gd-cargopara'};
        $.each(this.largos, function (nombre, max) {
            $form.find(porClase[nombre] || '[name="' + nombre + '"]').not('[type=hidden]').attr('maxlength', max);
        });
        function revisar(campo) {
            var $c = $(campo), max = parseInt($c.attr('maxlength'), 10);
            var $aviso = $c.next('.gd-limite');
            if (!max || ($c.val() || '').length < max) {
                $aviso.remove();
                return;
            }
            if (!$aviso.length) {
                $aviso = $('<div class="gd-limite"></div>').insertAfter($c);
            }
            $aviso.text('Llegó al máximo de ' + max + ' caracteres: si pegó un texto, revise que no se haya cortado.');
        }
        $form.on('input', '[maxlength]', function () {
            revisar(this);
        });
        $form.find('[maxlength]').each(function () {
            revisar(this);
        });
    }
};

/*
 * La llama el modal "Agregar destinatario" (iframe) al terminar: agrega las personas a la libreta
 * sin recargar la pagina, para no perder lo que ya se escribio en el formulario.
 */
window.destinatariosAgregados = function (lista) {
    var $ul = $('#vias ul');
    if (!$ul.length) {
        window.location.reload();
        return;
    }
    var esc = function (t) {
        return $('<div>').text(t == null ? '' : String(t)).html();
    };
    var iniciales = function (nombre) {
        var p = $.trim(nombre || '').split(/\s+/).slice(0, 2);
        return $.map(p, function (x) {
            return x.charAt(0).toUpperCase();
        }).join('') || '?';
    };
    var $nuevos = $();
    $.each(lista || [], function (i, d) {
        // si ya estaba en la libreta no se repite
        if ($ul.find('a.destino1').filter(function () {
            return $(this).attr('nombre') === d.nombre;
        }).length) {
            return;
        }
        var $li = $('<li class="' + esc(d.genero) + ' gd-nuevo">' +
            '<a href="#" class="destino1 destinatario" nombre="' + esc(d.nombre) + '" cargo="' + esc(d.cargo) + '" title="' + esc(d.cargo) + '" via="" cargo_via="">' +
            '<span class="gd-avatar">' + esc(iniciales(d.nombre)) + '</span>' +
            '<span class="gd-persona"><b>' + esc(d.nombre) + '</b><small>' + esc(d.cargo) + '</small></span></a></li>');
        $ul.prepend($li);
        $nuevos = $nuevos.add($li);
    });
    $('#gd-buscar').val('').trigger('keyup');
    $('#vias').scrollTop(0);
    setTimeout(function () {
        $nuevos.removeClass('gd-nuevo');
    }, 2500);
    if (window.eModal && eModal.close) {
        eModal.close();
    }
};
$(function () {
    if (!$('#destinatario').length) {
        return;
    }
    // campos de nombre de las filas A y VIA, y el cargo que acompaña a cada uno
    var CAMPOS_NOMBRE = '#destinatario, .gd-para, .gd-via';
    var CAMPOS = CAMPOS_NOMBRE + ', #cargo_des, .gd-cargopara, .gd-cargovia';

    function parDe($elemento) {
        var $fila = $elemento.closest('.gd-fila');
        return {nombre: $fila.find(CAMPOS_NOMBRE).first(), cargo: $fila.find('#cargo_des, .gd-cargopara, .gd-cargovia').first()};
    }

    function marcarDestino($campo, $campoCargo) {
        $this = $campo;
        $cargo = $campoCargo;
        $('.gd-fila').removeClass('gd-objetivo');
        var $fila = $campo.closest('.gd-fila').addClass('gd-objetivo');
        var texto = 'A (destinatario)';
        if ($fila.hasClass('gd-fila-via')) {
            var n = $('.gd-fila-via').index($fila);
            texto = n ? 'VÍA ' + (n + 1) : 'VÍA';
        } else if ($fila.hasClass('gd-fila-para')) {
            texto = 'A (destinatario ' + ($('.gd-fila-para').index($fila) + 2) + ')';
        }
        $('#gd-objetivo-texto').text(texto);
    }

    $(document).on('focus', CAMPOS, function () {
        var par = parDe($(this));
        marcarDestino(par.nombre, par.cargo);
    });
    marcarDestino($('#destinatario'), $('#cargo_des'));

    // el boton "Agregar otro" solo queda en la ultima fila de cada grupo (A y VIA)
    function enlacesAgregar() {
        $('.gd-otro-para, .gd-otro-via').hide();
        var $ultimaA = $('.gd-fila-para').length ? $('.gd-fila-para').last() : $('#destinatario').closest('.gd-fila');
        $ultimaA.find('.gd-otro-para').show();
        $('.gd-fila-via').last().find('.gd-otro-via').show();
    }

    // nombres e ids correlativos (destinatario2, destinatario3... / via, via2...), como los lee el servidor
    function numerar() {
        var poner = function ($campo, nombre) {
            $campo.attr({name: nombre, id: nombre});
        };
        $('.gd-fila-para').each(function (i) {
            poner($(this).find('.gd-para'), 'destinatario' + (i + 2));
            poner($(this).find('.gd-cargopara'), 'cargo_des' + (i + 2));
        });
        $('.gd-fila-via').each(function (i) {
            var sufijo = i ? i + 1 : '';
            poner($(this).find('.gd-via'), 'via' + sufijo);
            poner($(this).find('.gd-cargovia'), 'cargovia' + sufijo);
        });
    }

    // fila nueva a partir del molde, despues de la ultima de su grupo
    function agregarFila($molde, $despuesDe) {
        var $fila = $($.trim($molde.html())).insertAfter($despuesDe);
        var largos = GdLimites.largos || {};
        $.each({'.gd-via': 'via', '.gd-cargovia': 'cargovia', '.gd-para': 'destinatario2', '.gd-cargopara': 'cargo_des2'}, function (clase, nombre) {
            if (largos[nombre]) {
                $fila.find(clase).attr('maxlength', largos[nombre]);
            }
        });
        numerar();
        enlacesAgregar();
        $fila.find(CAMPOS_NOMBRE).focus();
    }

    function quitarFila($fila) {
        $fila.remove();
        numerar();
        enlacesAgregar();
        marcarDestino($('#destinatario'), $('#cargo_des'));
        $('#destinatario').trigger('change'); // para el aviso de "cambios sin guardar"
    }

    $(document).on('click', '.gd-otro-para', function () {
        var $ultima = $('.gd-fila-para').length ? $('.gd-fila-para').last() : $('#destinatario').closest('.gd-fila');
        agregarFila($('#gd-molde-para'), $ultima);
        return false;
    });
    $(document).on('click', '.gd-otro-via', function () {
        agregarFila($('#gd-molde-via'), $('.gd-fila-via').last());
        return false;
    });
    enlacesAgregar();

    $(document).on('click', 'a.destino1', function () {
        $this.val($(this).attr('nombre')).trigger('change');
        $cargo.val($(this).attr('cargo')).trigger('change');
        var $fila = $this.closest('.gd-fila').addClass('gd-completado');
        setTimeout(function () {
            $fila.removeClass('gd-completado');
        }, 900);
        // despues de elegir el destinatario, si hay via vacia, el siguiente clic completa la via
        if ($this.attr('id') === 'destinatario' && $('#via').length && $('#via').val() === '') {
            marcarDestino($('#via'), $('#cargovia'));
        }
        return false;
    });

    /*
     * Autocompletado al escribir en A o VIA: sugiere personas de la libreta (por nombre o cargo)
     * y al elegir una completa el nombre y el cargo de esa fila.
     */
    var sinTildes = function (t) {
        return String(t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    };
    var escHtml = function (t) {
        return $('<div>').text(t == null ? '' : String(t)).html();
    };
    var $sug = $('<ul class="gd-sugerencias"></ul>').hide().appendTo('body');
    var $sugCampo = null, $sugCargo = null, sugActivo = -1;

    function cerrarSugerencias() {
        $sug.hide().empty();
        sugActivo = -1;
    }

    function elegirSugerencia($li) {
        $sugCampo.val($li.data('nombre')).trigger('change');
        $sugCargo.val($li.data('cargo')).trigger('change');
        var $fila = $sugCampo.closest('.gd-fila').addClass('gd-completado');
        setTimeout(function () {
            $fila.removeClass('gd-completado');
        }, 900);
        cerrarSugerencias();
    }

    function mostrarSugerencias($campo, $campoCargo) {
        var t = sinTildes($.trim($campo.val()));
        $sugCampo = $campo;
        $sugCargo = $campoCargo;
        $sug.empty();
        sugActivo = -1;
        if (t === '') {
            cerrarSugerencias();
            return;
        }
        var vistos = {};
        $('#vias a.destino1').each(function () {
            var nombre = $(this).attr('nombre') || '', cargo = $(this).attr('cargo') || '';
            if (vistos[nombre + '|' + cargo] || $sug.children().length >= 8) {
                return;
            }
            if ((sinTildes(nombre) + ' ' + sinTildes(cargo)).indexOf(t) > -1) {
                vistos[nombre + '|' + cargo] = 1;
                $('<li><b>' + escHtml(nombre) + '</b><small>' + escHtml(cargo) + '</small></li>')
                    .data({nombre: nombre, cargo: cargo}).appendTo($sug);
            }
        });
        if (!$sug.children().length) {
            cerrarSugerencias();
            return;
        }
        var o = $campo.offset();
        $sug.css({top: o.top + $campo.outerHeight() + 2, left: o.left, width: Math.max($campo.outerWidth() * 2, 280)}).show();
    }

    $(document).on('input', CAMPOS_NOMBRE, function () {
            var par = parDe($(this));
            mostrarSugerencias(par.nombre, par.cargo);
        }).on('keydown', CAMPOS_NOMBRE, function (e) {
            if (!$sug.is(':visible')) {
                return;
            }
            var $items = $sug.children();
            if (e.which === 40 || e.which === 38) { // flechas abajo / arriba
                sugActivo = (sugActivo + (e.which === 40 ? 1 : -1) + $items.length) % $items.length;
                $items.removeClass('activo').eq(sugActivo).addClass('activo');
                return false;
            }
            if ((e.which === 13 || e.which === 9) && sugActivo > -1) { // enter / tab
                elegirSugerencia($items.eq(sugActivo));
                return e.which === 9;
            }
            if (e.which === 13) {
                return false; // no enviar el formulario con la lista abierta
            }
            if (e.which === 27) {
                cerrarSugerencias();
            }
        }).on('blur', CAMPOS_NOMBRE, function () {
            setTimeout(cerrarSugerencias, 150);
        });
    // mousedown para elegir antes de que el blur cierre la lista
    $sug.on('mousedown', 'li', function () {
        elegirSugerencia($(this));
        return false;
    });
    $(window).on('resize scroll', cerrarSugerencias);

    // "Limpiar" vacia la primera fila; "Quitar" elimina una fila adicional
    $(document).on('click', '.gd-limpiar', function () {
        var $fila = $(this).closest('.gd-fila');
        if ($(this).hasClass('gd-quitar')) {
            quitarFila($fila);
        } else {
            $fila.find('input[type=text]').val('').trigger('change');
        }
        return false;
    });

    // buscador de la libreta
    $('#gd-buscar').on('keyup search', function () {
        var t = $.trim($(this).val().toLowerCase());
        var visibles = 0;
        $('#vias li').each(function () {
            var ok = $(this).text().toLowerCase().indexOf(t) > -1;
            $(this).toggle(ok);
            visibles += ok ? 1 : 0;
        });
        $('#gd-sin-resultados').toggle(visibles === 0);
    });

    $('#addDest').click(function () {
        var id_user = $(this).attr('rel');
        eModal.setEModalOptions({
            loadingHtml: '<span class="fa fa-circle-o-notch fa-spin fa-3x text-primary"></span><h4>Cargando usuarios...</h4>'
        });
        eModal.iframe('/content/destinos/' + id_user, 'Agregar destinatario');
    });

    // contador de la referencia
    $('#referencia').on('input', function () {
        $('#gd-ref-contador').text($(this).val().length);
    }).trigger('input');
});
