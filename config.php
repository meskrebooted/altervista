<?php
/* Database credentials per AlterVista */
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'mesko');
define('DB_PASSWORD', 'INSERISCI_PASSWORD_DB');
define('DB_NAME', 'my_mesko');

$link = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

if ($link === false) {
    die("ERROR: Could not connect. " . mysqli_connect_error());
}
?>
