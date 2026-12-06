# Producto: PREVERIX

## Qué es
PREVERIX es un motor de inteligencia comercial B2B. Convierte dos datos de entrada, lo que vende el proveedor y el cliente al que quiere venderle, en un expediente vivo: un mapa de cargos y funciones respaldado por evidencia, una ruta de ingreso y acciones concretas. Lema: "Mejor prever que corregir".

## Caso del PMV
- Sector: minería.
- Cliente objetivo: Minera Las Bambas (Perú), corporativo (Lima) y operaciones (Apurímac).
- Oferta: rejillas, plataformas y tuberías de FRP / PRFV.
- Relación actual: nunca le ha vendido.
- Rutas: R00 "Conocer la organización" y R01 "Conseguir mi primera cotización".
- Éxito R00: un cargo o canal pertinente respaldado por fuente oficial del cliente.
- Éxito R01: primera solicitud de cotización (RFQ) recibida por vía oficial.
- La venta no es una métrica del producto: depende del cliente.

## Usuario
El encargado comercial del proveedor que prepara la entrada a la cuenta. Trabaja con un solo expediente.

## Seis componentes del PMV
1. Ficha de expediente: un solo expediente con los campos del caso y tres decisiones (profundidad estándar, modo desde cero, reporte en PDF).
2. Base de evidencias: organización, sede, cargo, persona, vínculo, fuente y afirmación como entidades separadas, con historial por versiones.
3. Directorio y mapa: tabla de cargos filtrable por familia, nivel y sede, con estado de evidencia y vigencia visibles.
4. Extractor con IA: recibe un texto fuente pegado a mano y devuelve afirmaciones en JSON; el usuario aprueba cada una.
5. Auditor: contrasta las nueve celdas de la matriz con lo registrado y lista los vacíos.
6. Agente estratega: propone el plan R01 con datos de la base, leídos por MCP, y exporta el reporte.

## Fuera de alcance
| Exclusión | Razón |
|---|---|
| Varios clientes y cuentas de usuario | Excluido por el reto |
| Carga masiva por CSV | Tiempo; el registro manual basta para demostrar el modelo |
| Organigrama gráfico interactivo | Tiempo; la tabla muestra la misma información |
| Lectura automática de páginas web o PDF, búsqueda masiva | Excluido por el reto y aumenta el riesgo de inyección |
| Puntaje de calidad ponderado | No hay datos para calibrarlo |
| Redacción y envío de correos o mensajes | Prohibido por el reto |
| Redes sociales y pagos | Prohibido por el reto |
