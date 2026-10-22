BEGIN;

ALTER TABLE gastos
  ADD COLUMN IF NOT EXISTS tipo_etapa_id INTEGER,
  ADD COLUMN IF NOT EXISTS proveedor_rif VARCHAR(20),
  ADD COLUMN IF NOT EXISTS proveedor_nombre VARCHAR(255),
  ADD COLUMN IF NOT EXISTS descripcion_documento TEXT,
  ADD COLUMN IF NOT EXISTS numero_documento_pdf VARCHAR(60),
  ADD COLUMN IF NOT EXISTS numero_factura_libro VARCHAR(100),
  ADD COLUMN IF NOT EXISTS numero_control_libro VARCHAR(100),
  ADD COLUMN IF NOT EXISTS monto_neto_pdf_bs NUMERIC(15, 2),
  ADD COLUMN IF NOT EXISTS retencion_iva_bs NUMERIC(15, 2),
  ADD COLUMN IF NOT EXISTS estado_libro VARCHAR(20);

DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'gastos_estado_libro_check') THEN
    ALTER TABLE gastos
      ADD CONSTRAINT gastos_estado_libro_check
      CHECK (estado_libro IS NULL OR estado_libro IN ('con_credito', 'sin_credito', 'mixto', 'ambiguo', 'sin_coincidencia'));
  END IF;
END
$$;

ALTER TABLE gastos DROP COLUMN IF EXISTS rubro_obra;

CREATE TABLE IF NOT EXISTS obra_gasto_clasificacion (
  clave_normalizada VARCHAR(180) PRIMARY KEY,
  clave_visible VARCHAR(255) NOT NULL,
  tipo_gasto_id INTEGER NOT NULL REFERENCES tipo_gasto(id),
  actualizado_en TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE obra_gasto_clasificacion DROP COLUMN IF EXISTS rubro_obra;

UPDATE tipo_gasto SET tipo_gasto = 'Administrativos' WHERE LOWER(tipo_gasto) = 'administrativo';
UPDATE tipo_gasto SET tipo_gasto = 'Equipos' WHERE LOWER(tipo_gasto) IN ('maquinaria', 'equipo');
DELETE FROM tipo_gasto t
WHERE LOWER(t.tipo_gasto) IN ('algo', 'prueba')
  AND NOT EXISTS (SELECT 1 FROM gastos g WHERE g.tipo_gasto_id = t.id);

INSERT INTO tipo_gasto (tipo_gasto)
SELECT categorias.tipo_gasto
FROM (VALUES ('Administrativos'), ('Materiales'), ('Equipos'), ('Utilidades'), ('Mano de Obra')) AS categorias(tipo_gasto)
WHERE NOT EXISTS (
  SELECT 1 FROM tipo_gasto existente WHERE existente.tipo_gasto = categorias.tipo_gasto
);

COMMIT;
