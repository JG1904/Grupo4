import sys

# ---- header.php admin: replace ACM dropdown with single link ----
with open(r'c:\laragon\www\ingenieria_grupo_4\views\header.php', 'rb') as f:
    content = f.read().decode('utf-8', errors='replace')

old_acm = (
    '                  <li class="nav-item dropdown">\r\n'
    '                    <a href="#" class="nav-link dropdown-toggle" data-toggle="dropdown">ACM <i class="fa fa-angle-down"></i></a>\r\n'
    '                    <ul class="dropdown-menu" role="menu">\r\n'
    '                      <li><a href="concreto_informes.php">Concreto ACM</a></li>\r\n'
    '                      <li><a href="agregados_informes.php">Agregados ACM</a></li>\r\n'
    '                    </ul>\r\n'
    '                  </li>'
)
new_acm = '                  <li class="nav-item"><a class="nav-link" href="acm_portal.php"><i class="fas fa-industry"></i> Espacio ACM</a></li>'

if old_acm in content:
    content = content.replace(old_acm, new_acm)
    with open(r'c:\laragon\www\ingenieria_grupo_4\views\header.php', 'wb') as f:
        f.write(content.encode('utf-8'))
    print("header.php updated OK")
else:
    print("WARN: header.php pattern not found, checking alternatives")
    # Try without specific whitespace
    import re
    result = re.sub(
        r'<li class="nav-item dropdown">\s*<a href="#" class="nav-link dropdown-toggle" data-toggle="dropdown">ACM.*?</li>\s*</li>',
        new_acm,
        content,
        flags=re.DOTALL
    )
    if result != content:
        with open(r'c:\laragon\www\ingenieria_grupo_4\views\header.php', 'wb') as f:
            f.write(result.encode('utf-8'))
        print("header.php updated via regex")
    else:
        print("ERROR: could not find ACM block in header.php")

# ---- header1.php usuario: replace ACM dropdown with single link ----
with open(r'c:\laragon\www\ingenieria_grupo_4\views_usuario\header1.php', 'rb') as f:
    content = f.read().decode('utf-8', errors='replace')

old_acm1 = (
    '                  <li class="nav-item dropdown">\r\n'
    '                    <a href="#" style="font-size: x-small" class="nav-link dropdown-toggle" data-toggle="dropdown">ACM <i class="fa fa-angle-down"></i></a>\r\n'
    '                    <ul class="dropdown-menu" role="menu">\r\n'
    '                      <li><a href="concreto_informes.php" style="font-size: x-small">Concreto ACM</a></li>\r\n'
    '                      <li><a href="agregados_informes.php" style="font-size: x-small">Agregados ACM</a></li>\r\n'
    '                    </ul>\r\n'
    '                  </li>'
)
new_acm1 = '                  <li class="nav-item"><a class="nav-link" href="acm_portal.php" style="font-size: x-small"><i class="fas fa-industry"></i> Espacio ACM</a></li>'

if old_acm1 in content:
    content = content.replace(old_acm1, new_acm1)
    with open(r'c:\laragon\www\ingenieria_grupo_4\views_usuario\header1.php', 'wb') as f:
        f.write(content.encode('utf-8'))
    print("header1.php updated OK")
else:
    import re
    result = re.sub(
        r'<li class="nav-item dropdown">\s*<a href="#" style="font-size: x-small" class="nav-link dropdown-toggle" data-toggle="dropdown">ACM.*?</li>\s*</li>',
        new_acm1,
        content,
        flags=re.DOTALL
    )
    if result != content:
        with open(r'c:\laragon\www\ingenieria_grupo_4\views_usuario\header1.php', 'wb') as f:
            f.write(result.encode('utf-8'))
        print("header1.php updated via regex")
    else:
        print("ERROR: could not find ACM block in header1.php")
