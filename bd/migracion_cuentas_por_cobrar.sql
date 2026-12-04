BEGIN;

CREATE TABLE IF NOT EXISTS acm_cxc_importacion (
  id BIGSERIAL PRIMARY KEY,
  semestre VARCHAR(20) NOT NULL,
  area VARCHAR(20) NOT NULL CHECK (area IN ('agregados', 'concreto', 'asfalto')),
  moneda CHAR(3) NOT NULL CHECK (moneda ~ '^[A-Z]{3}$'),
  archivo_origen VARCHAR(255) NOT NULL,
  hash_archivo CHAR(64) NOT NULL,
  total_documento NUMERIC(18, 2) NOT NULL CHECK (total_documento >= 0),
  cantidad_registros INTEGER NOT NULL DEFAULT 0 CHECK (cantidad_registros >= 0),
  cargado_por VARCHAR(100),
  fecha_carga TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (semestre, area, hash_archivo)
);

ALTER TABLE acm_cxc_importacion
  DROP CONSTRAINT IF EXISTS acm_cxc_importacion_area_check;
ALTER TABLE acm_cxc_importacion
  ADD CONSTRAINT acm_cxc_importacion_area_check CHECK (area IN ('agregados', 'concreto', 'asfalto'));

CREATE TABLE IF NOT EXISTS acm_cuenta_por_cobrar (
  id BIGSERIAL PRIMARY KEY,
  importacion_id BIGINT NOT NULL REFERENCES acm_cxc_importacion(id) ON DELETE CASCADE,
  fila_origen INTEGER NOT NULL CHECK (fila_origen > 0),
  cliente VARCHAR(255) NOT NULL,
  saldo NUMERIC(18, 2) NOT NULL CHECK (saldo >= 0),
  observaciones TEXT,
  UNIQUE (importacion_id, fila_origen)
);

CREATE INDEX IF NOT EXISTS acm_cxc_importacion_semestre_area_fecha_idx
  ON acm_cxc_importacion (semestre, area, fecha_carga DESC);
CREATE INDEX IF NOT EXISTS acm_cxc_saldo_importacion_cliente_idx
  ON acm_cuenta_por_cobrar (importacion_id, cliente);

COMMIT;
