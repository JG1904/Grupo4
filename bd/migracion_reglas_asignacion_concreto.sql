BEGIN;

CREATE TABLE IF NOT EXISTS concreto_estructura_asignacion_especial (
  id BIGSERIAL PRIMARY KEY,
  cliente VARCHAR(160) NOT NULL,
  tipo_concreto VARCHAR(80) NOT NULL,
  precio_facturado NUMERIC(18, 4) NOT NULL CHECK (precio_facturado >= 0),
  estructura_codigo VARCHAR(120) NOT NULL,
  vigente_desde DATE NOT NULL,
  creado_por VARCHAR(20) NOT NULL DEFAULT 'sistema',
  creado_en TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (cliente, tipo_concreto, precio_facturado, estructura_codigo, vigente_desde)
);

CREATE INDEX IF NOT EXISTS concreto_estructura_asignacion_especial_lookup_idx
  ON concreto_estructura_asignacion_especial (vigente_desde, tipo_concreto, precio_facturado);

INSERT INTO concreto_estructura_asignacion_especial
  (cliente, tipo_concreto, precio_facturado, estructura_codigo, vigente_desde)
VALUES
  ('ING. RODRIGO YAÑES', '210N', 145.00, 'RCC210N($180)', DATE '2026-11-11'),
  ('ING. RODRIGO YAÑES', '210TB', 153.00, 'RCC210TB($190)', DATE '2026-11-11')
ON CONFLICT (cliente, tipo_concreto, precio_facturado, estructura_codigo, vigente_desde) DO NOTHING;

COMMIT;
