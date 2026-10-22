BEGIN;

INSERT INTO marca_maquinaria (marca_maquinaria)
SELECT marcas.marca_maquinaria
FROM (
  VALUES
    ('CATERPILLAR'),
    ('INTERNACIONAL'),
    ('CHEVROLET'),
    ('SERLECA'),
    ('BATEAS GERPI AP'),
    ('SULLAIR'),
    ('JHON DEERE'),
    ('MACK'),
    ('INDUSTRIAL'),
    ('BOBCAT'),
    ('GALION'),
    ('BLAW KNOX'),
    ('DYNAPAC'),
    ('CMI'),
    ('BARBER GREENE'),
    ('HYSTER'),
    ('CHALLENGER 03'),
    ('INGERSOLL-RAND'),
    ('BROCE BROOM')
) AS marcas(marca_maquinaria)
WHERE NOT EXISTS (
  SELECT 1
  FROM marca_maquinaria existente
  WHERE existente.marca_maquinaria = marcas.marca_maquinaria
);

UPDATE maquinaria
SET id_marca = (
  SELECT id
  FROM marca_maquinaria
  WHERE marca_maquinaria = 'CATERPILLAR'
  ORDER BY id
  LIMIT 1
)
WHERE id_marca IN (
  SELECT id
  FROM marca_maquinaria
  WHERE marca_maquinaria = 'alguito'
);

DELETE FROM marca_maquinaria
WHERE marca_maquinaria NOT IN (
  'CATERPILLAR',
  'INTERNACIONAL',
  'CHEVROLET',
  'SERLECA',
  'BATEAS GERPI AP',
  'SULLAIR',
  'JHON DEERE',
  'MACK',
  'INDUSTRIAL',
  'BOBCAT',
  'GALION',
  'BLAW KNOX',
  'DYNAPAC',
  'CMI',
  'BARBER GREENE',
  'HYSTER',
  'CHALLENGER 03',
  'INGERSOLL-RAND',
  'BROCE BROOM'
)
AND NOT EXISTS (
  SELECT 1
  FROM maquinaria
  WHERE maquinaria.id_marca = marca_maquinaria.id
);

COMMIT;
