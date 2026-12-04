BEGIN;

CREATE TABLE IF NOT EXISTS concreto_estructura_version (
  id BIGSERIAL PRIMARY KEY,
  archivo_origen VARCHAR(255) NOT NULL,
  cargado_por VARCHAR(20) NOT NULL,
  activa BOOLEAN NOT NULL DEFAULT FALSE,
  fecha_carga TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE UNIQUE INDEX IF NOT EXISTS concreto_estructura_version_activa_idx
  ON concreto_estructura_version (activa)
  WHERE activa = TRUE;

CREATE TABLE IF NOT EXISTS concreto_estructura_costo (
  id BIGSERIAL PRIMARY KEY,
  version_id BIGINT NOT NULL REFERENCES concreto_estructura_version(id) ON DELETE CASCADE,
  anio INTEGER NOT NULL,
  mes SMALLINT NOT NULL CHECK (mes BETWEEN 1 AND 12),
  tipo_concreto VARCHAR(80) NOT NULL,
  codigo VARCHAR(80) NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  tipo_registro VARCHAR(20) NOT NULL
    CHECK (tipo_registro IN ('componente', 'precio_unitario')),
  valor_unitario NUMERIC(18, 4) NOT NULL CHECK (valor_unitario >= 0),
  UNIQUE (version_id, anio, mes, tipo_concreto, codigo)
);

ALTER TABLE concreto_estructura_costo
  ADD COLUMN IF NOT EXISTS periodo_etiqueta VARCHAR(80);

CREATE INDEX IF NOT EXISTS concreto_estructura_costo_periodo_tipo_idx
  ON concreto_estructura_costo (version_id, anio, mes, tipo_concreto);

CREATE TABLE IF NOT EXISTS concreto_estructura_costo_historial (
  id BIGSERIAL PRIMARY KEY,
  registro_id BIGINT NOT NULL REFERENCES concreto_estructura_costo(id) ON DELETE CASCADE,
  valor_anterior NUMERIC(18, 4) NOT NULL,
  valor_nuevo NUMERIC(18, 4) NOT NULL,
  editado_por VARCHAR(20) NOT NULL,
  fecha_cambio TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS concreto_estructura_historial_fecha_idx
  ON concreto_estructura_costo_historial (fecha_cambio DESC);

COMMIT;
