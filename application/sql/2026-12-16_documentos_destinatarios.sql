-- Destinatarios "A" adicionales de un documento (el primero sigue en documentos.nombre_destinatario / cargo_destinatario)
CREATE TABLE IF NOT EXISTS documentos_destinatarios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_documento INT NOT NULL,
    orden SMALLINT UNSIGNED NOT NULL,
    nombre VARCHAR(255) NOT NULL,
    cargo VARCHAR(255) NOT NULL DEFAULT '',
    PRIMARY KEY (id),
    KEY idx_documento (id_documento, orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
