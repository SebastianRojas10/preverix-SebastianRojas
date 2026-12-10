-- Versión para hosting compartido (InfinityFree): sin DROP/CREATE DATABASE ni USE.
-- Seleccionar primero la base del hosting en phpMyAdmin y luego importar este archivo.

CREATE TABLE organizacion (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    razon_social VARCHAR(255) NOT NULL,
    nombre_comercial VARCHAR(255) NULL,
    alias_es VARCHAR(255) NULL,
    alias_en VARCHAR(255) NULL,
    dominio_oficial VARCHAR(255) NULL,
    pais VARCHAR(100) NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE expediente (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    unico TINYINT UNSIGNED NOT NULL DEFAULT 1,
    organizacion_id INT UNSIGNED NOT NULL,
    cliente_objetivo VARCHAR(255) NOT NULL,
    pais VARCHAR(100) NOT NULL,
    descripcion_oferta TEXT NOT NULL,
    objetivo TEXT NOT NULL,
    ruta_activa ENUM('R00', 'R01') NOT NULL,
    hito_exito TEXT NOT NULL,
    profundidad ENUM('estandar', 'ampliada') NOT NULL,
    justificacion_profundidad TEXT NOT NULL,
    modo ENUM('desde_cero', 'continuidad') NOT NULL,
    justificacion_modo TEXT NOT NULL,
    formato_reporte VARCHAR(100) NOT NULL,
    justificacion_reporte TEXT NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_expediente_unico (unico),
    UNIQUE KEY uq_expediente_organizacion (organizacion_id),
    CONSTRAINT chk_expediente_unico CHECK (unico = 1),
    CONSTRAINT fk_expediente_organizacion
        FOREIGN KEY (organizacion_id) REFERENCES organizacion (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fuente (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    codigo VARCHAR(100) NOT NULL,
    tipo_fuente ENUM('oficial_cliente', 'declaracion_profesional', 'tercero') NOT NULL,
    url VARCHAR(2048) NOT NULL,
    autor VARCHAR(255) NULL,
    seccion VARCHAR(255) NULL,
    dominio VARCHAR(255) NOT NULL,
    es_oficial_cliente TINYINT UNSIGNED NOT NULL DEFAULT 0,
    es_simulada TINYINT UNSIGNED NOT NULL DEFAULT 0,
    fecha_consulta DATE NOT NULL,
    fecha_dato DATE NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fuente_codigo (codigo),
    CONSTRAINT chk_fuente_oficial_boolean CHECK (es_oficial_cliente IN (0, 1)),
    CONSTRAINT chk_fuente_simulada_boolean CHECK (es_simulada IN (0, 1)),
    CONSTRAINT chk_fuente_fecha_consulta_valida CHECK (fecha_consulta >= '2000-01-01'),
    CONSTRAINT chk_fuente_codigo_demo
        CHECK (es_simulada = 0 OR codigo LIKE 'DEMO-%')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sede (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizacion_id INT UNSIGNED NOT NULL,
    nombre VARCHAR(255) NOT NULL,
    tipo ENUM('corporativo', 'operaciones') NOT NULL,
    fuente_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_sede_organizacion
        FOREIGN KEY (organizacion_id) REFERENCES organizacion (id),
    CONSTRAINT fk_sede_fuente
        FOREIGN KEY (fuente_id) REFERENCES fuente (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cargo (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    codigo VARCHAR(100) NOT NULL,
    organizacion_id INT UNSIGNED NOT NULL,
    sede_id INT UNSIGNED NULL,
    titulo_original VARCHAR(255) NOT NULL,
    idioma ENUM('es', 'en') NOT NULL,
    traduccion VARCHAR(255) NULL,
    familia ENUM('compras_bienes', 'materiales_almacenes', 'usuario_tecnico', 'contratos') NULL,
    nivel ENUM('gerencia', 'jefatura', 'profesional') NULL,
    es_simulado TINYINT UNSIGNED NOT NULL DEFAULT 0,
    fuente_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cargo_codigo (codigo),
    CONSTRAINT chk_cargo_simulado_boolean CHECK (es_simulado IN (0, 1)),
    CONSTRAINT chk_cargo_codigo_demo
        CHECK (es_simulado = 0 OR codigo LIKE 'DEMO-%'),
    CONSTRAINT fk_cargo_organizacion
        FOREIGN KEY (organizacion_id) REFERENCES organizacion (id),
    CONSTRAINT fk_cargo_sede
        FOREIGN KEY (sede_id) REFERENCES sede (id),
    CONSTRAINT fk_cargo_fuente
        FOREIGN KEY (fuente_id) REFERENCES fuente (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE persona (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    codigo VARCHAR(100) NOT NULL,
    nombre_completo VARCHAR(255) NOT NULL,
    es_simulada TINYINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_persona_codigo (codigo),
    CONSTRAINT chk_persona_simulada_boolean CHECK (es_simulada IN (0, 1)),
    CONSTRAINT chk_persona_codigo_demo
        CHECK (es_simulada = 0 OR codigo LIKE 'DEMO-%')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vinculo (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    persona_id INT UNSIGNED NOT NULL,
    organizacion_id INT UNSIGNED NOT NULL,
    cargo_id INT UNSIGNED NULL,
    fecha_inicio DATE NULL,
    fecha_fin DATE NULL,
    fuente_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_vinculo_persona
        FOREIGN KEY (persona_id) REFERENCES persona (id),
    CONSTRAINT fk_vinculo_organizacion
        FOREIGN KEY (organizacion_id) REFERENCES organizacion (id),
    CONSTRAINT fk_vinculo_cargo
        FOREIGN KEY (cargo_id) REFERENCES cargo (id),
    CONSTRAINT fk_vinculo_fuente
        FOREIGN KEY (fuente_id) REFERENCES fuente (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE plan_r01 (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id INT UNSIGNED NOT NULL,
    es_parcial TINYINT UNSIGNED NOT NULL DEFAULT 0,
    causa_parcial VARCHAR(100) NULL,
    PRIMARY KEY (id),
    CONSTRAINT chk_plan_r01_es_parcial CHECK (es_parcial IN (0, 1)),
    CONSTRAINT fk_plan_r01_expediente
        FOREIGN KEY (expediente_id) REFERENCES expediente (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE afirmacion (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    codigo VARCHAR(30) NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expediente_id INT UNSIGNED NOT NULL,
    fuente_id INT UNSIGNED NOT NULL,
    tipo_entidad ENUM('organizacion', 'sede', 'cargo', 'persona', 'vinculo') NOT NULL,
    entidad_id INT UNSIGNED NOT NULL,
    atributo VARCHAR(100) NOT NULL,
    valor TEXT NOT NULL,
    texto_literal TEXT NULL,
    estado_evidencia ENUM(
        'confirmado_cliente',
        'declarado_profesional',
        'corroborado_independiente',
        'reportado_tercero',
        'sugerido_preverix',
        'pendiente_conflicto',
        'validado_usuario'
    ) NOT NULL,
    vigencia ENUM('vigente', 'vigencia_pendiente', 'historico') NOT NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    es_historico TINYINT UNSIGNED NOT NULL DEFAULT 0,
    afirmacion_previa_id INT UNSIGNED NULL,
    creado_por VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_afirmacion_codigo (codigo),
    UNIQUE KEY uq_afirmacion_previa (afirmacion_previa_id),
    CONSTRAINT chk_afirmacion_estado_evidencia CHECK (
        estado_evidencia IN (
            'confirmado_cliente',
            'declarado_profesional',
            'corroborado_independiente',
            'reportado_tercero',
            'sugerido_preverix',
            'pendiente_conflicto',
            'validado_usuario'
        )
    ),
    CONSTRAINT chk_afirmacion_vigencia CHECK (
        vigencia IN ('vigente', 'vigencia_pendiente', 'historico')
    ),
    CONSTRAINT chk_afirmacion_historico CHECK (es_historico IN (0, 1)),
    CONSTRAINT chk_afirmacion_historico_vigencia
        CHECK (es_historico = 0 OR vigencia = 'historico'),
    CONSTRAINT chk_afirmacion_version CHECK (
        (version = 1 AND afirmacion_previa_id IS NULL)
        OR (version > 1 AND afirmacion_previa_id IS NOT NULL)
    ),
    CONSTRAINT fk_afirmacion_expediente
        FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT fk_afirmacion_fuente
        FOREIGN KEY (fuente_id) REFERENCES fuente (id),
    CONSTRAINT fk_afirmacion_previa
        FOREIGN KEY (afirmacion_previa_id) REFERENCES afirmacion (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE descarte (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    fuente_id INT UNSIGNED NOT NULL,
    regla ENUM('VR-1', 'VR-2', 'VR-3', 'VR-4', 'VR-5', 'VR-6', 'VR-7', 'VR-8') NOT NULL,
    sujeto_tipo VARCHAR(100) NULL,
    sujeto TEXT NULL,
    atributo VARCHAR(100) NULL,
    valor TEXT NULL,
    texto_literal TEXT NULL,
    motivo TEXT NOT NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_descarte_fuente
        FOREIGN KEY (fuente_id) REFERENCES fuente (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE celda_matriz (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id INT UNSIGNED NOT NULL,
    familia ENUM('compras_bienes', 'materiales_almacenes', 'usuario_tecnico', 'contratos') NOT NULL,
    nivel ENUM('gerencia', 'jefatura', 'profesional') NOT NULL,
    aplica TINYINT UNSIGNED NOT NULL DEFAULT 1,
    prioridad ENUM('alta', 'media', 'baja') NOT NULL,
    es_critica TINYINT UNSIGNED NOT NULL DEFAULT 0,
    estado_investigacion ENUM('sin_iniciar', 'en_curso', 'con_evidencia', 'vacio') NOT NULL,
    consulta_es VARCHAR(500) NULL,
    consulta_en VARCHAR(500) NULL,
    PRIMARY KEY (id),
    CONSTRAINT chk_celda_aplica CHECK (aplica IN (0, 1)),
    CONSTRAINT chk_celda_critica CHECK (es_critica IN (0, 1)),
    CONSTRAINT fk_celda_matriz_expediente
        FOREIGN KEY (expediente_id) REFERENCES expediente (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE accion (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id INT UNSIGNED NOT NULL,
    plan_id INT UNSIGNED NULL,
    orden INT UNSIGNED NOT NULL,
    hito VARCHAR(100) NOT NULL,
    paso VARCHAR(500) NOT NULL,
    cargo_o_canal VARCHAR(255) NULL,
    pertinencia ENUM('alta', 'media', 'baja') NULL,
    confianza VARCHAR(50) NULL,
    afirmaciones_citadas TEXT NULL,
    es_verificacion TINYINT NOT NULL DEFAULT 0,
    simulado TINYINT NOT NULL DEFAULT 0,
    responsable VARCHAR(255) NULL,
    fecha DATE NULL,
    canal VARCHAR(500) NULL,
    cargo_id INT UNSIGNED NULL,
    afirmacion_id INT UNSIGNED NULL,
    estado ENUM('pendiente', 'en_gestion', 'completado', 'bloqueado', 'no_requerido') NOT NULL,
    rfq_recibida TINYINT UNSIGNED NOT NULL DEFAULT 0,
    fuente_rfq_id INT UNSIGNED NULL,
    PRIMARY KEY (id),
    CONSTRAINT chk_accion_rfq_recibida CHECK (rfq_recibida IN (0, 1)),
    CONSTRAINT chk_accion_fuente_rfq
        CHECK (rfq_recibida = 0 OR fuente_rfq_id IS NOT NULL),
    CONSTRAINT fk_accion_expediente
        FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT fk_accion_plan
        FOREIGN KEY (plan_id) REFERENCES plan_r01 (id),
    CONSTRAINT fk_accion_cargo
        FOREIGN KEY (cargo_id) REFERENCES cargo (id),
    CONSTRAINT fk_accion_afirmacion
        FOREIGN KEY (afirmacion_id) REFERENCES afirmacion (id),
    CONSTRAINT fk_accion_fuente_rfq
        FOREIGN KEY (fuente_rfq_id) REFERENCES fuente (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE informe (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    resumen TEXT NOT NULL,
    total_vacios INT NOT NULL,
    origen VARCHAR(50) NOT NULL DEFAULT 'n8n',
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT chk_informe_resumen CHECK (CHAR_LENGTH(resumen) <= 1000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE log_rechazo (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tipo_rechazo ENUM(
        'fuente_obligatoria',
        'texto_no_encontrado',
        'esquema_invalido',
        'inyeccion_detectada',
        'estado_no_permitido_extractor',
        'sin_respaldo_en_base',
        'descartada_por_usuario'
    ) NOT NULL,
    motivo TEXT NOT NULL,
    contexto TEXT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contador_llamadas (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id INT UNSIGNED NOT NULL,
    fecha DATE NOT NULL,
    total_dia INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    CONSTRAINT fk_contador_llamadas_expediente
        FOREIGN KEY (expediente_id) REFERENCES expediente (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
