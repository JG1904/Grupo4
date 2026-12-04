-- Migración para el Módulo de Agregados ACM
BEGIN;

CREATE TABLE IF NOT EXISTS agregados_importacion (
  id BIGSERIAL PRIMARY KEY,
  cargado_por VARCHAR(100),
  archivo_movimientos VARCHAR(255),
  archivo_apu VARCHAR(255),
  cantidad_registros INTEGER NOT NULL DEFAULT 0,
  fecha_carga TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE agregados_importacion
  ALTER COLUMN archivo_movimientos DROP NOT NULL,
  ALTER COLUMN archivo_apu DROP NOT NULL;

CREATE TABLE IF NOT EXISTS agregados_movimiento (
  id BIGSERIAL PRIMARY KEY,
  importacion_id BIGINT NOT NULL REFERENCES agregados_importacion(id) ON DELETE CASCADE,
  fila_origen INTEGER NOT NULL,
  anio INTEGER,
  fecha DATE,
  mes SMALLINT,
  mes_nombre VARCHAR(30),
  boleta VARCHAR(100),
  cliente VARCHAR(200),
  concepto VARCHAR(200),
  material VARCHAR(150),
  placas VARCHAR(100),
  tipo VARCHAR(100),
  cantidad NUMERIC(14, 4) DEFAULT 0,
  precio_unitario NUMERIC(14, 4) DEFAULT 0,
  monto_despacho NUMERIC(14, 2) DEFAULT 0,
  monto_abono NUMERIC(14, 2) DEFAULT 0,
  por_cancelar NUMERIC(14, 2) DEFAULT 0,
  monto_bs NUMERIC(18, 2) DEFAULT 0,
  tasa NUMERIC(14, 4) DEFAULT 0,
  banco VARCHAR(100),
  referencia VARCHAR(150),
  divisa VARCHAR(50),
  obra VARCHAR(200),
  observacion TEXT
);

CREATE TABLE IF NOT EXISTS agregados_apu_referencia (
  id BIGSERIAL PRIMARY KEY,
  importacion_id BIGINT NOT NULL REFERENCES agregados_importacion(id) ON DELETE CASCADE,
  material VARCHAR(150) NOT NULL,
  mes VARCHAR(50),
  mes_numero SMALLINT,
  precio_unitario NUMERIC(14, 4) DEFAULT 0,
  costo_insumos NUMERIC(14, 4) DEFAULT 0,
  costo_maquinaria NUMERIC(14, 4) DEFAULT 0,
  costo_mano_obra NUMERIC(14, 4) DEFAULT 0,
  costo_fondos_operaciones NUMERIC(14, 4) DEFAULT 0,
  costo_impuesto_explotacion NUMERIC(14, 4) DEFAULT 0,
  costo_guia_circulacion NUMERIC(14, 4) DEFAULT 0,
  costo_minas_lara NUMERIC(14, 4) DEFAULT 0,
  costo_royalty_adelto NUMERIC(14, 4) DEFAULT 0,
  costo_transporte_granzon NUMERIC(14, 4) DEFAULT 0,
  costo_royalty_lavador NUMERIC(14, 4) DEFAULT 0,
  costo_gasoil NUMERIC(14, 4) DEFAULT 0,
  costo_transporte_piedra_papa NUMERIC(14, 4) DEFAULT 0,
  costo_administracion NUMERIC(14, 4) DEFAULT 0,
  costo_utilidad NUMERIC(14, 4) DEFAULT 0,
  costo_total_m3 NUMERIC(14, 4) DEFAULT 0,
  volumen_m3 NUMERIC(14, 4) DEFAULT 0,
  costo_produccion_total NUMERIC(14, 2) DEFAULT 0
);

CREATE INDEX IF NOT EXISTS idx_agregados_mov_imp ON agregados_movimiento(importacion_id);
CREATE INDEX IF NOT EXISTS idx_agregados_mov_fecha ON agregados_movimiento(fecha);
CREATE INDEX IF NOT EXISTS idx_agregados_mov_material ON agregados_movimiento(material);
CREATE INDEX IF NOT EXISTS idx_agregados_mov_cliente ON agregados_movimiento(cliente);
CREATE INDEX IF NOT EXISTS idx_agregados_apu_imp ON agregados_apu_referencia(importacion_id);

COMMIT;
