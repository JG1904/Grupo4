BEGIN;

INSERT INTO tipo_ingresos (tipo_ingresos)
SELECT tipos.tipo_ingresos
FROM (
  VALUES
    ('ANTICIPO-50%'),
    ('ANTICIPO-20%'),
    ('ABONO'),
    ('FACTURACION'),
    ('RETENCIONES')
) AS tipos(tipo_ingresos)
WHERE NOT EXISTS (
  SELECT 1
  FROM tipo_ingresos existentes
  WHERE existentes.tipo_ingresos = tipos.tipo_ingresos
);

UPDATE ingresos
SET tipo_ingresos_id = (
  SELECT id FROM tipo_ingresos WHERE tipo_ingresos = 'ABONO' ORDER BY id LIMIT 1
)
WHERE tipo_ingresos_id IN (
  SELECT id FROM tipo_ingresos WHERE tipo_ingresos = 'algo'
);

DELETE FROM tipo_ingresos
WHERE tipo_ingresos IN ('eso', 'asasas', 'asasasasas', 'asasasasasasas', 'algo', 'esita')
  AND NOT EXISTS (
    SELECT 1
    FROM ingresos
    WHERE ingresos.tipo_ingresos_id = tipo_ingresos.id
  );

COMMIT;
