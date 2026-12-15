import sys

path = r'c:\laragon\www\ingenieria_grupo_4\bd\concreto_importador.php'
with open(path, 'rb') as f:
    content = f.read().decode('utf-8', errors='replace')

old = """             FROM concreto_movimiento
             WHERE importacion_id = $1
             ORDER BY fecha NULLS LAST, fila_origen',"""

new = """             FROM concreto_movimiento
             WHERE importacion_id = $1
               AND upper(trim(concepto)) <> 'DESCUENTO'
             ORDER BY fecha NULLS LAST, fila_origen',"""

if old in content:
    new_content = content.replace(old, new, 1)
    with open(path, 'wb') as f:
        f.write(new_content.encode('utf-8'))
    print("SUCCESS: SQL filter for DESCUENTO added")
else:
    print("Block not found, trying CRLF...")
    old_crlf = old.replace('\n', '\r\n')
    new_crlf = new.replace('\n', '\r\n')
    if old_crlf in content:
        new_content = content.replace(old_crlf, new_crlf, 1)
        with open(path, 'wb') as f:
            f.write(new_content.encode('utf-8'))
        print("SUCCESS (CRLF): SQL filter added")
    else:
        # Find the block manually
        for i, line in enumerate(content.split('\n')):
            if 'FROM concreto_movimiento' in line or 'WHERE importacion_id = $1' in line:
                print(f"  Line {i}: {repr(line[:100])}")
        print("ERROR: Could not find block")
