<?php
require_once 'back/config/database.php';

echo "<h3>Estructura de tabla usuarios:</h3>";
$result = $GLOBALS['db']->query("DESCRIBE usuarios");
while ($row = $result->fetch_assoc()) {
    echo $row['Field'] . " - " . $row['Type'] . "<br>";
}

echo "<h3>Estructura de tabla tareas:</h3>";
$result = $GLOBALS['db']->query("DESCRIBE tareas");
while ($row = $result->fetch_assoc()) {
    echo $row['Field'] . " - " . $row['Type'] . "<br>";
}

echo "<h3>Estructura de tabla sedes:</h3>";
$result = $GLOBALS['db']->query("DESCRIBE sedes");
while ($row = $result->fetch_assoc()) {
    echo $row['Field'] . " - " . $row['Type'] . "<br>";
}

echo "<h3>Usuarios existentes:</h3>";
$result = $GLOBALS['db']->query("SELECT id, nombre, correo, perfil FROM usuarios LIMIT 5");
while ($row = $result->fetch_assoc()) {
    echo "ID: " . $row['id'] . " - " . $row['nombre'] . " (" . $row['perfil'] . ")<br>";
}

echo "<h3>Sedes existentes:</h3>";
$result = $GLOBALS['db']->query("SELECT * FROM sedes WHERE estado = 1 LIMIT 10");
while ($row = $result->fetch_assoc()) {
    echo "ID: " . $row['id'] . " - " . $row['nombre'] . "<br>";
}
?>
