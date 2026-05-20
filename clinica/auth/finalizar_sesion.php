<?php
session_start();
session_destroy();
header('Location: ../publico/pagina_principal.php');
exit();
?>