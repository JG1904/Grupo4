BEGIN;

CREATE TABLE IF NOT EXISTS concreto_importacion (
  id BIGSERIAL PRIMARY KEY,
  cargado_por VARCHAR(20) NOT NULL,
  archivo_movimientos VARCHAR(255) NOT NULL,
  archivo_precios VARCHAR(255),
  cantidad_registros INTEGER NOT NULL DEFAULT 0,
  movimientos_anteriores INTEGER NOT NULL DEFAULT 0,
  fechas_invalidas INTEGER NOT NULL DEFAULT 0,
  fecha_carga TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS concreto_movimiento (
  id BIGSERIAL PRIMARY KEY,
  importacion_id BIGINT NOT NULL REFERENCES concreto_importacion(id) ON DELETE CASCADE,
  fila_origen INTEGER NOT NULL,
  anio INTEGER,
  fecha DATE,
  mes SMALLINT,
  mes_nombre VARCHAR(20),
  boleta VARCHAR(80),
  cliente VARCHAR(255),
  concepto VARCHAR(120),
  tipo_concreto VARCHAR(80),
  tipo_abono VARCHAR(120),
  cantidad NUMERIC(18, 4),
  precio_unitario NUMERIC(18, 4),
  monto_despacho NUMERIC(20, 4),
  monto_abono NUMERIC(20, 4),
  por_cancelar NUMERIC(20, 4),
  tasa NUMERIC(18, 6),
  banco VARCHAR(120),
  referencia VARCHAR(120),
  divisa VARCHAR(40),
  obra VARCHAR(255),
  observacion TEXT,
  clasificacion VARCHAR(24) NOT NULL DEFAULT 'normal'
    CHECK (clasificacion IN ('normal', 'cruce', 'incobrable')),
  UNIQUE (importacion_id, fila_origen)
);

CREATE TABLE IF NOT EXISTS concreto_precio_referencia (
  importacion_id BIGINT NOT NULL REFERENCES concreto_importacion(id) ON DELETE CASCADE,
  tipo VARCHAR(16) NOT NULL CHECK (tipo IN ('concreto', 'adicional')),
  anio INTEGER NOT NULL,
  mes SMALLINT NOT NULL,
  codigo VARCHAR(80) NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  precio_unitario NUMERIC(18, 4) NOT NULL,
  PRIMARY KEY (importacion_id, tipo, anio, mes, codigo)
);

ALTER TABLE concreto_importacion
  ALTER COLUMN archivo_precios DROP NOT NULL;

ALTER TABLE concreto_importacion
  ADD COLUMN IF NOT EXISTS movimientos_anteriores INTEGER NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS fechas_invalidas INTEGER NOT NULL DEFAULT 0;

ALTER TABLE concreto_movimiento
  ADD COLUMN IF NOT EXISTS monto_abono_bs NUMERIC(20, 4);

CREATE INDEX IF NOT EXISTS concreto_movimiento_importacion_fecha_idx
  ON concreto_movimiento (importacion_id, fecha);
CREATE INDEX IF NOT EXISTS concreto_movimiento_importacion_tipo_idx
  ON concreto_movimiento (importacion_id, concepto, tipo_concreto);
CREATE INDEX IF NOT EXISTS concreto_movimiento_importacion_clasificacion_idx
  ON concreto_movimiento (importacion_id, clasificacion);

COMMIT;
