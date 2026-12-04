BEGIN;

CREATE TABLE IF NOT EXISTS concreto_adicional_precio (
  codigo VARCHAR(40) PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  precio_usd NUMERIC(18, 4) NOT NULL CHECK (precio_usd >= 0),
  actualizado_por VARCHAR(20) NOT NULL DEFAULT 'sistema',
  actualizado_en TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS concreto_adicional_precio_historial (
  id BIGSERIAL PRIMARY KEY,
  codigo VARCHAR(40) NOT NULL
    REFERENCES concreto_adicional_precio(codigo) ON DELETE CASCADE,
  valor_anterior NUMERIC(18, 4) NOT NULL CHECK (valor_anterior >= 0),
  valor_nuevo NUMERIC(18, 4) NOT NULL CHECK (valor_nuevo >= 0),
  editado_por VARCHAR(20) NOT NULL,
  fecha_cambio TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS concreto_adicional_precio_historial_fecha_idx
  ON concreto_adicional_precio_historial (fecha_cambio DESC);

INSERT INTO concreto_adicional_precio (codigo, nombre, precio_usd)
VALUES
  ('HIDROFUGO', 'Hidrófugo', 18.00),
  ('MICROFIBRA', 'Microfibra', 10.00),
  ('MACROFIBRA', 'Macrofibra', 15.00),
  ('SERVICIO_BOMBEO', 'Servicio de bombeo', 550.00),
  ('RECARGO_PEDIDO', 'Recargo de pedido', 20.00),
  ('RECARGO_DISTANCIA', 'Recargo por distancia', 12.50),
  ('ACELERANTE', 'Acelerante', 30.00)
ON CONFLICT (codigo) DO NOTHING;

COMMIT;
