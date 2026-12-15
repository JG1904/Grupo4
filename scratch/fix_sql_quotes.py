path = r'c:\laragon\www\ingenieria_grupo_4\bd\concreto_importador.php'
with open(path, 'rb') as f:
    content = f.read().decode('utf-8', errors='replace')

# The problematic line: single quotes inside a PHP single-quoted string
# Fix: use \' to escape the single quotes within the PHP string
bad = "               AND upper(trim(concepto)) <> 'DESCUENTO'\r\n"
# In PHP single-quoted strings, \' is a literal escape for single-quote
good = "               AND upper(trim(concepto)) != \\'DESCUENTO\\'\r\n"

if bad in content:
    new_content = content.replace(bad, good, 1)
    with open(path, 'wb') as f:
        f.write(new_content.encode('utf-8'))
    print("Fixed: single quotes escaped as \\'")
else:
    print(f"ERROR: could not find bad line")
    # Show context
    for i, line in enumerate(content.split('\n')):
        if 'DESCUENTO' in line and 'concepto' in line:
            print(f"  Line {i}: {repr(line)}")
