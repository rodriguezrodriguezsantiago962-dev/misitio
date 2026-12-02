<?php
/**
 * Carga variables desde un archivo .env (si existe) SIN sobrescribir las que
 * ya vengan del entorno (Docker, Render, etc.). Así el mismo código funciona
 * en Docker, en un hosting o con XAMPP.
 */
(function () {
    $archivo = __DIR__ . '/.env';
    if (!is_readable($archivo)) {
        return;
    }
    foreach (file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
        $linea = trim($linea);
        if ($linea === '' || $linea[0] === '#' || strpos($linea, '=') === false) {
            continue;
        }
        [$clave, $valor] = explode('=', $linea, 2);
        $clave = trim($clave);
        $valor = trim($valor, " \t\"'");
        if (getenv($clave) === false) {
            putenv("$clave=$valor");
        }
    }
})();

/** Lee una variable de entorno con valor por defecto. */
function env(string $clave, $defecto = null)
{
    $valor = getenv($clave);
    return ($valor === false || $valor === '') ? $defecto : $valor;
}
