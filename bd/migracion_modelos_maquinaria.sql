BEGIN;

INSERT INTO modelo_maquinaria (modelo_maquinaria)
SELECT modelos.modelo_maquinaria
FROM (
  VALUES
    ('D6H'),
    ('7660 SBA 6X4'),
    ('KODIAK'),
    ('VT/VT'),
    ('D-4D'),
    ('SL102ER020'),
    ('185DPAPERK'),
    ('310G'),
    ('120-G'),
    ('1964'),
    ('LOBOY'),
    ('S-150'),
    ('12'),
    ('D6-D'),
    ('9WHEEL'),
    ('PF-180H'),
    ('310J'),
    ('CC21A'),
    ('322BL'),
    ('PR650'),
    ('PR800'),
    ('PF150'),
    ('CC422'),
    ('CP142')
) AS modelos(modelo_maquinaria)
WHERE NOT EXISTS (
  SELECT 1
  FROM modelo_maquinaria existente
  WHERE existente.modelo_maquinaria = modelos.modelo_maquinaria
);

UPDATE maquinaria
SET id_modelo = (
  SELECT id
  FROM modelo_maquinaria
  WHERE modelo_maquinaria = 'PF-180H'
  ORDER BY id
  LIMIT 1
)
WHERE id_descripcion IN (
  SELECT id
  FROM descripcion_maquinaria
  WHERE descripcion_maquinaria = 'Piledriver'
)
AND id_modelo IN (
  SELECT id
  FROM modelo_maquinaria
  WHERE modelo_maquinaria = 'Acció'
);

DELETE FROM modelo_maquinaria
WHERE modelo_maquinaria NOT IN (
  'D6H',
  '7660 SBA 6X4',
  'KODIAK',
  'VT/VT',
  'D-4D',
  'SL102ER020',
  '185DPAPERK',
  '310G',
  '120-G',
  '1964',
  'LOBOY',
  'S-150',
  '12',
  'D6-D',
  '9WHEEL',
  'PF-180H',
  '310J',
  'CC21A',
  '322BL',
  'PR650',
  'PR800',
  'PF150',
  'CC422',
  'CP142'
)
AND NOT EXISTS (
  SELECT 1
  FROM maquinaria
  WHERE maquinaria.id_modelo = modelo_maquinaria.id
);

COMMIT;
