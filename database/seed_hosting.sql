-- Versión para hosting compartido: sin USE. Importar después de schema_hosting.sql.

SET NAMES utf8mb4;

INSERT INTO organizacion (
    id, razon_social, nombre_comercial, alias_es, alias_en, dominio_oficial, pais
) VALUES (
    1, 'Minera Las Bambas', 'Las Bambas', 'Minera Las Bambas', 'Las Bambas mine',
    'lasbambas.com', 'Perú'
);

INSERT INTO fuente (
    id, codigo, tipo_fuente, url, autor, seccion, dominio, es_oficial_cliente,
    es_simulada, fecha_consulta, fecha_dato
) VALUES
    (1, 'LB-F01', 'oficial_cliente', 'https://www.lasbambas.com/proveedores', NULL, 'Proveedores',
     'lasbambas.com', 1, 0, '2026-12-06', NULL),
    (2, 'LB-F02', 'oficial_cliente', 'https://www.lasbambas.com/contactenos', NULL, 'Contáctenos',
     'lasbambas.com', 1, 0, '2026-12-06', NULL),
    (3, 'LB-F03', 'oficial_cliente', 'https://www.lasbambas.com/proveedores-registro-de-proveedores',
     NULL, 'Registro de proveedores', 'lasbambas.com', 1, 0, '2026-12-06', NULL),
    (4, 'DEMO-F04', 'tercero', 'https://demo-compras.invalid/registro', 'DEMO-Equipo-A',
     'DEMO: contenido sintético', 'demo-compras.invalid', 0, 1, '2026-12-06', '2026-11-30'),
    (5, 'DEMO-F05', 'tercero', 'https://demo-operaciones.invalid/directorio', 'DEMO-Equipo-B',
     'DEMO: contenido sintético', 'demo-operaciones.invalid', 0, 1, '2026-12-06', '2026-08-15'),
    (6, 'DEMO-F06', 'tercero', 'https://demo-mantenimiento.invalid/archivo', 'DEMO-Equipo-C',
     'DEMO: contenido sintético', 'demo-mantenimiento.invalid', 0, 1, '2026-12-06', '2025-11-30'),
    (7, 'DEMO-F-A', 'oficial_cliente', 'https://demo-f-a.invalid/fuente', 'DEMO-Equipo-A',
     'DEMO: fuente simulada', 'demo-f-a.invalid', 0, 1, '2026-12-06', '2026-08-12'),
    (8, 'DEMO-F-B', 'declaracion_profesional', 'https://demo-f-b.invalid/declaracion', 'DEMO-Equipo-B',
     'DEMO: fuente simulada', 'demo-f-b.invalid', 0, 1, '2026-12-06', NULL),
    (9, 'DEMO-F-C', 'tercero', 'https://demo-f-c.invalid/reporte', 'DEMO-Equipo-C',
     'DEMO: fuente simulada', 'demo-f-c.invalid', 0, 1, '2026-12-06', '2026-11-03');

INSERT INTO expediente (
    id, unico, organizacion_id, cliente_objetivo, pais, descripcion_oferta, objetivo,
    ruta_activa, hito_exito, profundidad, justificacion_profundidad, modo,
    justificacion_modo, formato_reporte, justificacion_reporte
) VALUES (
    1, 1, 1, 'Minera Las Bambas (Perú), corporativo y operaciones', 'Perú',
    'Productos de FRP / PRFV: rejillas, plataformas y tuberías',
    'Encontrar, con una fuente oficial de la minera, al menos un cargo o canal de ingreso pertinente y recibir la primera solicitud de cotización por la vía formal.',
    'R00',
    'R00: cargo o canal pertinente identificado. R01: primera RFQ recibida por vía oficial',
    'estandar',
    'En seis días y solo con fuentes oficiales, una búsqueda ampliada no se podría verificar a tiempo.',
    'desde_cero',
    'El proveedor nunca le ha vendido, así que no existe historial previo que continuar.',
    'PDF',
    'Se abre en cualquier equipo sin instalar nada y conserva las fuentes citadas.'
);

INSERT INTO sede (id, organizacion_id, nombre, tipo, fuente_id) VALUES
    (1, 1, 'Lima — Avenida El Derby 055, Edificio Cronos, Torre 3 Piso 9, Surco',
     'corporativo', 2),
    (2, 1, 'Provincia de Cotabambas, Región Apurímac', 'operaciones', 2);

INSERT INTO cargo (
    id, codigo, organizacion_id, sede_id, titulo_original, idioma, traduccion,
    familia, nivel, es_simulado, fuente_id
) VALUES
    (1, 'LB-C01', 1, NULL, 'representante de contratación', 'es', NULL,
     'compras_bienes', 'profesional', 0, 1),
    (2, 'DEMO-C01', 1, 1, 'Gerente de Compras', 'es', NULL,
     'compras_bienes', 'gerencia', 1, 4),
    (3, 'DEMO-C02', 1, 1, 'Jefe de Compras', 'es', NULL,
     'compras_bienes', 'jefatura', 1, 4),
    (4, 'DEMO-C03', 1, 1, 'Comprador de Bienes', 'es', NULL,
     'compras_bienes', 'profesional', 1, 5),
    (5, 'DEMO-C04', 1, 2, 'Gerente de Almacenes', 'es', NULL,
     'materiales_almacenes', 'gerencia', 1, 6),
    (6, 'DEMO-C05', 1, 2, 'Jefe de Almacenes', 'es', NULL,
     'materiales_almacenes', 'jefatura', 1, 5),
    (7, 'DEMO-C06', 1, 2, 'Encargado de Almacén', 'es', NULL,
     'materiales_almacenes', 'profesional', 1, 4),
    (8, 'DEMO-C07', 1, 2, 'Gerente de Mantenimiento', 'es', NULL,
     'usuario_tecnico', 'gerencia', 1, 6),
    (9, 'DEMO-C08', 1, 2, 'Maintenance Superintendent', 'en',
     'Superintendente de Mantenimiento', 'usuario_tecnico', 'jefatura', 1, 5),
    (10, 'DEMO-C09', 1, 2, 'Maintenance Engineer', 'en',
     'Ingeniero de Mantenimiento', 'usuario_tecnico', 'profesional', 1, 4);

INSERT INTO persona (id, codigo, nombre_completo, es_simulada) VALUES
    (1, 'DEMO-P01', 'Persona Ficticia 01', 1),
    (2, 'DEMO-P02', 'Persona Ficticia 02', 1),
    (3, 'DEMO-P03', 'Persona Ficticia 03', 1),
    (4, 'DEMO-P04', 'Persona Ficticia 04', 1),
    (5, 'DEMO-P05', 'Persona Ficticia 05', 1),
    (6, 'DEMO-P06', 'Persona Ficticia 06', 1),
    (7, 'DEMO-P07', 'Persona Ficticia 07', 1),
    (8, 'DEMO-P08', 'Persona Ficticia 08', 1);

INSERT INTO vinculo (
    id, persona_id, organizacion_id, cargo_id, fecha_inicio, fecha_fin, fuente_id
) VALUES
    (1, 1, 1, 3, NULL, NULL, 4),
    (2, 2, 1, 4, NULL, NULL, 5),
    (3, 3, 1, 5, NULL, NULL, 6),
    (4, 4, 1, 6, NULL, NULL, 4),
    (5, 5, 1, 7, NULL, NULL, 5),
    (6, 6, 1, 8, NULL, NULL, 6),
    (7, 7, 1, NULL, NULL, NULL, 4),
    (8, 8, 1, NULL, NULL, NULL, 5);

INSERT INTO plan_r01 (id, expediente_id, es_parcial, causa_parcial) VALUES
    (1, 1, 0, NULL);

INSERT INTO afirmacion (
    id, expediente_id, fuente_id, tipo_entidad, entidad_id, atributo, valor,
    texto_literal, estado_evidencia, vigencia, version, es_historico,
    afirmacion_previa_id, creado_por
) VALUES
    (1, 1, 1, 'organizacion', 1, 'canal_proveedores',
     'Registro para Proveedores', 'Registro para Proveedores',
     'confirmado_cliente', 'vigencia_pendiente', 1, 0, NULL, 'seed_preverix'),
    (2, 1, 1, 'organizacion', 1, 'codigo_conducta_proveedores',
     'Código de conducta para proveedores de bienes y servicios',
     'Código de conducta para proveedores de bienes y servicios',
     'confirmado_cliente', 'vigencia_pendiente', 1, 0, NULL, 'seed_preverix'),
    (3, 1, 3, 'organizacion', 1, 'campos_registro_proveedores',
     'El registro pide razón social, RUC y un correo genérico de la empresa',
     'razón social, RUC y un correo genérico de la empresa',
     'confirmado_cliente', 'vigencia_pendiente', 1, 0, NULL, 'seed_preverix'),
    (4, 1, 1, 'cargo', 1, 'titulo_original',
     'representante de contratación',
     'comunicarse con su representante de contratación',
     'confirmado_cliente', 'vigencia_pendiente', 1, 0, NULL, 'seed_preverix'),
    (5, 1, 4, 'cargo', 3, 'titulo_original',
     'Jefe de Compras', 'DEMO: título de cargo de compras en fuente sintética',
     'reportado_tercero', 'vigente', 1, 0, NULL, 'seed_preverix'),
    (6, 1, 5, 'cargo', 4, 'titulo_original',
     'Comprador de Bienes', 'DEMO: cargo de compras declarado en fuente sintética',
     'declarado_profesional', 'vigente', 1, 0, NULL, 'seed_preverix'),
    (7, 1, 4, 'vinculo', 1, 'cargo_codigo',
     'DEMO-C02', 'DEMO: vínculo sintético de DEMO-P01 con DEMO-C02',
     'corroborado_independiente', 'vigente', 1, 0, NULL, 'seed_preverix'),
    (8, 1, 5, 'vinculo', 1, 'cargo_codigo',
     'DEMO-C02', 'DEMO: vínculo sintético de DEMO-P01 con DEMO-C02',
     'corroborado_independiente', 'vigente', 1, 0, NULL, 'seed_preverix'),
    (9, 1, 4, 'persona', 1, 'funcion_sugerida',
     'DEMO: posible función de apoyo técnico', NULL,
     'sugerido_preverix', 'vigente', 1, 0, NULL, 'seed_preverix'),
    (10, 1, 5, 'vinculo', 2, 'cargo_codigo',
     'DEMO-C03', 'DEMO: primera asignación sintética para DEMO-P02',
     'pendiente_conflicto', 'vigente', 1, 0, NULL, 'seed_preverix'),
    (11, 1, 6, 'vinculo', 2, 'cargo_codigo',
     'DEMO-C04', 'DEMO: asignación sintética en conflicto para DEMO-P02',
     'pendiente_conflicto', 'vigencia_pendiente', 1, 0, NULL, 'seed_preverix'),
    (12, 1, 4, 'persona', 2, 'validacion_demo',
     'DEMO: registro de validación de prueba', NULL,
     'validado_usuario', 'vigente', 1, 0, NULL, 'DEMO-usuario'),
    (13, 1, 6, 'persona', 3, 'nombre_completo',
     'Persona Ficticia 03', 'DEMO: nombre declarado en fuente sintética antigua',
     'declarado_profesional', 'vigencia_pendiente', 1, 0, NULL, 'seed_preverix'),
    (14, 1, 6, 'cargo', 5, 'titulo_original',
     'Gerente de Almacenes',
     'DEMO: título de cargo archivado en fuente sintética antigua',
     'reportado_tercero', 'vigencia_pendiente', 1, 0, NULL, 'seed_preverix'),
    (15, 1, 5, 'cargo', 6, 'familia_sugerida',
     'materiales_almacenes', NULL,
     'sugerido_preverix', 'vigente', 1, 0, NULL, 'seed_preverix'),
    (16, 1, 6, 'vinculo', 3, 'fecha_inicio',
     'DEMO: fecha simulada no verificada',
     'DEMO: dato de vínculo en fuente sintética antigua',
     'reportado_tercero', 'vigencia_pendiente', 1, 0, NULL, 'seed_preverix'),
    (17, 1, 4, 'persona', 4, 'nombre_completo',
     'Persona Ficticia 04', 'DEMO: nombre de prueba en fuente sintética A',
     'corroborado_independiente', 'vigente', 1, 0, NULL, 'seed_preverix'),
    (18, 1, 5, 'persona', 4, 'nombre_completo',
     'Persona Ficticia 04', 'DEMO: nombre de prueba en fuente sintética B',
     'corroborado_independiente', 'vigente', 1, 0, NULL, 'seed_preverix'),
    (19, 1, 5, 'cargo', 9, 'titulo_original',
     'Maintenance Superintendent', 'DEMO: Maintenance Superintendent',
     'reportado_tercero', 'vigente', 1, 0, NULL, 'seed_preverix'),
    (20, 1, 4, 'cargo', 10, 'traduccion',
     'Ingeniero de Mantenimiento', 'DEMO: Maintenance Engineer',
     'declarado_profesional', 'vigente', 1, 0, NULL, 'seed_preverix'),
    (21, 1, 5, 'cargo', 8, 'familia_sugerida',
     'usuario_tecnico', NULL,
     'sugerido_preverix', 'vigente', 1, 0, NULL, 'seed_preverix'),
    (22, 1, 4, 'vinculo', 4, 'cargo_codigo',
     'DEMO-C05', NULL,
     'validado_usuario', 'vigente', 1, 0, NULL, 'DEMO-usuario'),
    (23, 1, 6, 'persona', 5, 'nombre_completo',
     'Persona Ficticia 05', 'DEMO: nombre en fuente sintética antigua',
     'reportado_tercero', 'vigencia_pendiente', 1, 0, NULL, 'seed_preverix');

INSERT INTO afirmacion (
    id, expediente_id, fuente_id, tipo_entidad, entidad_id, atributo, valor,
    texto_literal, estado_evidencia, vigencia, version, es_historico,
    afirmacion_previa_id, creado_por
) VALUES (
    24, 1, 4, 'cargo', 2, 'titulo_original',
    'Responsable de Compras',
    'DEMO: título anterior de cargo en fuente sintética',
    'reportado_tercero', 'vigente', 1, 0, NULL, 'seed_preverix'
);

INSERT INTO afirmacion (
    id, expediente_id, fuente_id, tipo_entidad, entidad_id, atributo, valor,
    texto_literal, estado_evidencia, vigencia, version, es_historico,
    afirmacion_previa_id, creado_por
) VALUES (
    25, 1, 5, 'cargo', 2, 'titulo_original',
    'Gerente de Compras',
    'DEMO: título vigente de cargo en fuente sintética',
    'reportado_tercero', 'vigente', 2, 0, 24, 'seed_preverix'
);

UPDATE afirmacion
SET es_historico = 1, vigencia = 'historico'
WHERE id = 24;

INSERT INTO afirmacion (
    id, expediente_id, fuente_id, tipo_entidad, entidad_id, atributo, valor,
    texto_literal, estado_evidencia, vigencia, version, es_historico,
    afirmacion_previa_id, creado_por
) VALUES (
    26, 1, 5, 'persona', 6, 'funcion_sugerida',
    'DEMO: posible función de operación', NULL,
    'sugerido_preverix', 'vigente', 1, 0, NULL, 'seed_preverix'
);

UPDATE afirmacion
SET codigo = CONCAT('AF-', id);

INSERT INTO celda_matriz (
    id, expediente_id, familia, nivel, aplica, prioridad, es_critica,
    estado_investigacion, consulta_es, consulta_en
) VALUES
    (1, 1, 'compras_bienes', 'gerencia', 1, 'media', 0,
     'sin_iniciar', NULL, NULL),
    (2, 1, 'compras_bienes', 'jefatura', 1, 'alta', 1,
     'sin_iniciar', '"Las Bambas" jefe de compras abastecimiento',
     '"Las Bambas" head of procurement'),
    (3, 1, 'compras_bienes', 'profesional', 1, 'alta', 1,
     'sin_iniciar', '"Las Bambas" comprador bienes registro de proveedores',
     '"Las Bambas" buyer supplier registration'),
    (4, 1, 'materiales_almacenes', 'gerencia', 1, 'baja', 0,
     'sin_iniciar', NULL, NULL),
    (5, 1, 'materiales_almacenes', 'jefatura', 1, 'media', 0,
     'sin_iniciar', NULL, NULL),
    (6, 1, 'materiales_almacenes', 'profesional', 1, 'media', 0,
     'sin_iniciar', NULL, NULL),
    (7, 1, 'usuario_tecnico', 'gerencia', 0, 'baja', 0,
     'sin_iniciar', NULL, NULL),
    (8, 1, 'usuario_tecnico', 'jefatura', 1, 'alta', 1,
     'sin_iniciar', '"Las Bambas" superintendente mantenimiento planta',
     '"Las Bambas" maintenance superintendent plant'),
    (9, 1, 'usuario_tecnico', 'profesional', 1, 'media', 0,
     'sin_iniciar', NULL, NULL);

INSERT INTO accion (
    id, expediente_id, plan_id, orden, hito, paso, responsable, fecha,
    canal, cargo_id, afirmacion_id, estado, rfq_recibida, fuente_rfq_id
) VALUES
    (1, 1, 1, 1, 'registro', 'registro', 'Encargado comercial', NULL,
     NULL, NULL, NULL, 'pendiente', 0, NULL),
    (2, 1, 1, 2, 'categoría', 'categoría', 'Encargado comercial', NULL,
     NULL, NULL, NULL, 'pendiente', 0, NULL),
    (3, 1, 1, 3, 'interlocutor', 'interlocutor', 'Encargado comercial', NULL,
     NULL, NULL, NULL, 'pendiente', 0, NULL),
    (4, 1, 1, 4, 'presentación', 'presentación', 'Encargado comercial', NULL,
     NULL, NULL, NULL, 'pendiente', 0, NULL),
    (5, 1, 1, 5, 'evaluación', 'evaluación', 'Encargado comercial', NULL,
     NULL, NULL, NULL, 'pendiente', 0, NULL),
    (6, 1, 1, 6, 'solicitud de cotización', 'solicitud de cotización',
     'Encargado comercial', NULL, NULL, NULL, NULL, 'pendiente', 0, NULL);

-- Consultas de comprobación de los mínimos:
-- SELECT COUNT(*) AS organizacion FROM organizacion WHERE id = 1 AND razon_social = 'Minera Las Bambas' AND nombre_comercial = 'Las Bambas' AND alias_es = 'Minera Las Bambas' AND alias_en = 'Las Bambas mine' AND dominio_oficial = 'lasbambas.com' AND pais = 'Perú';
-- SELECT COUNT(*) AS fuentes_total FROM fuente;
-- SELECT COUNT(*) AS fuentes_oficiales_reales FROM fuente WHERE codigo IN ('LB-F01', 'LB-F02', 'LB-F03') AND es_oficial_cliente = 1 AND es_simulada = 0 AND fecha_consulta = '2026-12-06' AND fecha_dato IS NULL;
-- SELECT COUNT(*) AS fuentes_simuladas FROM fuente WHERE codigo LIKE 'DEMO-%' AND es_simulada = 1 AND dominio LIKE '%.invalid';
-- SELECT COUNT(*) AS fuentes_simuladas_recientes FROM fuente WHERE es_simulada = 1 AND fecha_dato >= '2025-12-06';
-- SELECT COUNT(*) AS fuentes_simuladas_antiguas FROM fuente WHERE es_simulada = 1 AND fecha_dato < '2025-12-06';
-- SELECT COUNT(*) AS sedes FROM sede WHERE fuente_id = 2;
-- SELECT COUNT(*) AS cargos_total FROM cargo;
-- SELECT COUNT(*) AS cargo_real_representante FROM cargo WHERE es_simulado = 0 AND codigo = 'LB-C01' AND titulo_original = 'representante de contratación' AND fuente_id = 1;
-- SELECT COUNT(*) AS cargos_simulados FROM cargo WHERE es_simulado = 1 AND codigo LIKE 'DEMO-%';
-- SELECT COUNT(*) AS cargos_ingles_traducidos FROM cargo WHERE idioma = 'en' AND traduccion IS NOT NULL;
-- SELECT COUNT(*) AS cargos_sin_titular FROM cargo c WHERE NOT EXISTS (SELECT 1 FROM vinculo v WHERE v.cargo_id = c.id);
-- SELECT COUNT(*) AS personas_simuladas FROM persona WHERE es_simulada = 1 AND codigo LIKE 'DEMO-%';
-- SELECT COUNT(*) AS personas_sin_cargo_conocido FROM persona p WHERE NOT EXISTS (SELECT 1 FROM vinculo v WHERE v.persona_id = p.id AND v.cargo_id IS NOT NULL);
-- SELECT COUNT(*) AS vinculos_total FROM vinculo;
-- SELECT COUNT(*) AS vinculos_con_cargo FROM vinculo WHERE cargo_id IS NOT NULL;
-- SELECT COUNT(*) AS vinculos_sin_cargo FROM vinculo WHERE cargo_id IS NULL;
-- SELECT COUNT(*) AS vinculos_con_fuentes_simuladas FROM vinculo v JOIN fuente f ON f.id = v.fuente_id WHERE f.es_simulada = 1 AND f.codigo LIKE 'DEMO-%';
-- SELECT COUNT(*) AS afirmaciones_total FROM afirmacion;
-- SELECT COUNT(*) AS afirmaciones_actuales FROM afirmacion WHERE es_historico = 0;
-- SELECT COUNT(*) AS afirmaciones_historicas FROM afirmacion WHERE es_historico = 1;
-- SELECT COUNT(*) AS afirmaciones_organizacion_oficiales FROM afirmacion a JOIN fuente f ON f.id = a.fuente_id WHERE a.tipo_entidad = 'organizacion' AND a.entidad_id = 1 AND f.es_oficial_cliente = 1 AND f.es_simulada = 0;
-- SELECT COUNT(*) AS afirmaciones_confirmadas FROM afirmacion WHERE estado_evidencia = 'confirmado_cliente';
-- SELECT COUNT(*) AS afirmaciones_declaradas FROM afirmacion WHERE estado_evidencia = 'declarado_profesional';
-- SELECT COUNT(*) AS afirmaciones_corroboradas FROM afirmacion WHERE estado_evidencia = 'corroborado_independiente';
-- SELECT COUNT(*) AS afirmaciones_reportadas FROM afirmacion WHERE estado_evidencia = 'reportado_tercero';
-- SELECT COUNT(*) AS afirmaciones_sugeridas FROM afirmacion WHERE estado_evidencia = 'sugerido_preverix';
-- SELECT COUNT(*) AS afirmaciones_en_conflicto FROM afirmacion WHERE estado_evidencia = 'pendiente_conflicto';
-- SELECT COUNT(*) AS afirmaciones_validadas FROM afirmacion WHERE estado_evidencia = 'validado_usuario';
-- SELECT COUNT(*) AS vigencias_vigentes FROM afirmacion WHERE vigencia = 'vigente';
-- SELECT COUNT(*) AS vigencias_pendientes FROM afirmacion WHERE vigencia = 'vigencia_pendiente';
-- SELECT COUNT(*) AS vigencias_historicas FROM afirmacion WHERE vigencia = 'historico';
-- SELECT COUNT(*) AS versiones_de_la_afirmacion FROM afirmacion WHERE id IN (24, 25);
-- SELECT COUNT(*) AS versiones_relacionadas FROM afirmacion WHERE id IN (24, 25) AND afirmacion_previa_id IN (24, 25);
-- SELECT COUNT(*) AS celdas_matriz FROM celda_matriz WHERE expediente_id = 1;
-- SELECT COUNT(*) AS celdas_aplicables FROM celda_matriz WHERE expediente_id = 1 AND aplica = 1;
-- SELECT COUNT(*) AS celdas_criticas FROM celda_matriz WHERE es_critica = 1 AND consulta_es IS NOT NULL AND consulta_en IS NOT NULL;
-- SELECT COUNT(*) AS expediente FROM expediente WHERE id = 1;
-- SELECT COUNT(*) AS acciones_total FROM accion WHERE expediente_id = 1;
-- SELECT COUNT(*) AS acciones_pendientes FROM accion WHERE expediente_id = 1 AND estado = 'pendiente';
