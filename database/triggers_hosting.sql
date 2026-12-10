-- Triggers de PREVERIX (INV-1, INV-2, INV-6) para importar en el hosting despues de schema_hosting.sql
DELIMITER $$

CREATE TRIGGER trg_afirmacion_fuente_obligatoria
BEFORE INSERT ON afirmacion
FOR EACH ROW
BEGIN
    IF NEW.fuente_id IS NULL OR NEW.fuente_id = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'INV-1: afirmacion requiere una fuente valida';
    END IF;
END$$

CREATE TRIGGER trg_afirmacion_validar_version
BEFORE INSERT ON afirmacion
FOR EACH ROW
BEGIN
    DECLARE v_parent_count INT DEFAULT 0;
    DECLARE v_parent_version INT UNSIGNED;
    DECLARE v_parent_historico TINYINT UNSIGNED;
    DECLARE v_parent_expediente_id INT UNSIGNED;
    DECLARE v_parent_tipo_entidad VARCHAR(20);
    DECLARE v_parent_entidad_id INT UNSIGNED;
    DECLARE v_parent_atributo VARCHAR(100);

    IF NEW.es_historico <> 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Una afirmacion nueva debe ser la version vigente';
    END IF;

    IF NEW.afirmacion_previa_id IS NULL THEN
        IF NEW.version <> 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La primera version debe ser version 1';
        END IF;
    ELSE
        SELECT COUNT(*)
          INTO v_parent_count
          FROM afirmacion
         WHERE id = NEW.afirmacion_previa_id;

        IF v_parent_count = 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La afirmacion previa no existe';
        END IF;

        SELECT version, es_historico, expediente_id, tipo_entidad, entidad_id, atributo
          INTO v_parent_version, v_parent_historico, v_parent_expediente_id,
               v_parent_tipo_entidad, v_parent_entidad_id, v_parent_atributo
          FROM afirmacion
         WHERE id = NEW.afirmacion_previa_id;

        IF v_parent_historico <> 0
           OR NEW.version <> v_parent_version + 1
           OR NEW.expediente_id <> v_parent_expediente_id
           OR NEW.tipo_entidad <> v_parent_tipo_entidad
           OR NEW.entidad_id <> v_parent_entidad_id
           OR NEW.atributo <> v_parent_atributo THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La nueva version debe continuar la misma afirmacion';
        END IF;
    END IF;
END$$

CREATE TRIGGER trg_afirmacion_no_sobrescribe
BEFORE UPDATE ON afirmacion
FOR EACH ROW
BEGIN
    IF NOT (NEW.id <=> OLD.id)
       OR NOT (NEW.expediente_id <=> OLD.expediente_id)
       OR NOT (NEW.fuente_id <=> OLD.fuente_id)
       OR NOT (NEW.tipo_entidad <=> OLD.tipo_entidad)
       OR NOT (NEW.entidad_id <=> OLD.entidad_id)
       OR NOT (BINARY NEW.atributo <=> BINARY OLD.atributo)
       OR NOT (BINARY NEW.valor <=> BINARY OLD.valor)
       OR NOT (BINARY NEW.texto_literal <=> BINARY OLD.texto_literal)
       OR NOT (NEW.estado_evidencia <=> OLD.estado_evidencia)
       OR NOT (NEW.version <=> OLD.version)
       OR NOT (NEW.afirmacion_previa_id <=> OLD.afirmacion_previa_id)
       OR NOT (BINARY NEW.creado_por <=> BINARY OLD.creado_por)
       OR NOT (NEW.creado_en <=> OLD.creado_en)
       OR NOT (
           (
               OLD.es_historico = 0
               AND NEW.es_historico = 1
               AND NEW.vigencia = 'historico'
               AND NEW.codigo <=> OLD.codigo
           )
           OR (
               OLD.codigo IS NULL
               AND (NEW.codigo <=> CONCAT('AF-', OLD.id))
               AND NEW.es_historico <=> OLD.es_historico
               AND NEW.vigencia <=> OLD.vigencia
           )
       ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'INV-6: las afirmaciones son inmutables; solo se permite asignar su codigo o marcar historico';
    END IF;
END$$

CREATE TRIGGER trg_afirmacion_no_borra
BEFORE DELETE ON afirmacion
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'INV-6: no se permite borrar afirmaciones';
END$$

CREATE TRIGGER trg_cargo_titulo_literal
BEFORE UPDATE ON cargo
FOR EACH ROW
BEGIN
    IF NOT (BINARY NEW.titulo_original <=> BINARY OLD.titulo_original) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'INV-2: el titulo original no se puede modificar';
    END IF;
END$$

DELIMITER ;
