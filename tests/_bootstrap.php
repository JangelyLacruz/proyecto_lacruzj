<?php

// Activamos el modo pruebas en PHP CLI antes de cualquier carga o consulta de modelos
$_ENV['MODO_TESTEO'] = true;
$_COOKIE['TEMP'] = true;

include_once dirname(__DIR__) . '/src/config/const.php';
