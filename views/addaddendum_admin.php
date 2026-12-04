<?php
$editId = trim($_GET['editId'] ?? $_POST['id'] ?? '');
if ($editId !== '') {
    header("Location: editobra_admin.php?editId=" . rawurlencode($editId) . "#seccion-addendums");
    exit();
}
header("Location: obra_admin.php");
exit();
