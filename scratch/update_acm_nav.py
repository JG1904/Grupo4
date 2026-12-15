import re

# --- concreto_informes.php ---
path = r'c:\laragon\www\ingenieria_grupo_4\views\concreto_informes.php'
with open(path, 'rb') as f:
    content = f.read().decode('utf-8', errors='replace')

# Replace inicioUrl variable so "Volver al sistema" goes to acm_portal.php
old = "$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';"
new = "$acmPortalUrl = $esAdministrador ? 'acm_portal.php' : 'acm_portal.php';\n$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';"
content = content.replace(old, new)

# Replace the "Volver al sistema" links to point to acm_portal.php
# In the nav: href="<?php echo concreto_ui_escape($inicioUrl); ?>">Volver al sistema
content = content.replace(
    'href="<?php echo concreto_ui_escape($inicioUrl); ?>">Volver al sistema',
    'href="<?php echo concreto_ui_escape($acmPortalUrl); ?>"><i class="fas fa-th-large"></i> Portal ACM'
)
# Also update the brand link (logo link at top) to stay on acm_portal
content = content.replace(
    '<a class="concrete-brand" href="<?php echo concreto_ui_escape($inicioUrl); ?>">',
    '<a class="concrete-brand" href="<?php echo concreto_ui_escape($acmPortalUrl); ?>">'
)

# Add nav link back to Grupo 4
content = content.replace(
    '<a href="<?php echo concreto_ui_escape($logoutUrl); ?>">Cerrar sesi\xf3n</a>',
    '<a href="<?php echo concreto_ui_escape($inicioUrl); ?>"><i class="fas fa-arrow-left"></i> Grupo 4</a>\n      <a href="<?php echo concreto_ui_escape($logoutUrl); ?>">Cerrar sesi\xf3n</a>'
)

with open(path, 'wb') as f:
    f.write(content.encode('utf-8'))
print("concreto_informes.php updated")

# --- agregados_informes.php ---
path2 = r'c:\laragon\www\ingenieria_grupo_4\views\agregados_informes.php'
with open(path2, 'rb') as f:
    content2 = f.read().decode('utf-8', errors='replace')

old2 = "$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';"
new2 = "$acmPortalUrl = $esAdministrador ? 'acm_portal.php' : 'acm_portal.php';\n$inicioUrl = $esAdministrador ? 'index_admin.php' : 'index_usuario.php';"
content2 = content2.replace(old2, new2)

# Update brand link
content2 = content2.replace(
    '<a class="concrete-brand" href="<?php echo agregados_escape($inicioUrl); ?>">',
    '<a class="concrete-brand" href="<?php echo agregados_escape($acmPortalUrl); ?>">'
)

# "Volver al sistema" link -> Portal ACM
content2 = content2.replace(
    'href="<?php echo agregados_escape($inicioUrl); ?>"><i class="fas fa-home" aria-hidden="true"></i> Volver al sistema',
    'href="<?php echo agregados_escape($acmPortalUrl); ?>"><i class="fas fa-th-large" aria-hidden="true"></i> Portal ACM'
)

# Add a Grupo 4 return before logout
content2 = content2.replace(
    '<a href="<?php echo agregados_escape($logoutUrl); ?>"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Cerrar sesi\xf3n</a>',
    '<a href="<?php echo agregados_escape($inicioUrl); ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Grupo 4</a>\n      <a href="<?php echo agregados_escape($logoutUrl); ?>"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Cerrar sesi\xf3n</a>'
)

with open(path2, 'wb') as f:
    f.write(content2.encode('utf-8'))
print("agregados_informes.php updated")
