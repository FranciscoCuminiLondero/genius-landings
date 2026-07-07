<?php
/**
 * suenosimple/index.php
 *
 * Punto de entrada FIJO para SueñoSimple. La URL siempre es la misma
 * (suenosimple/index.php), sin importar qué variante de landing esté
 * activa — el contenido cambia por dentro, pero el link que le pasás
 * al cliente o compartís en redes nunca cambia.
 *
 * Lee cuál variante está activa (elegida desde admin/landings.php) y
 * la incluye directamente en vez de redirigir, para que la barra de
 * direcciones del navegador no muestre economica-pro.html, diamadre.html, etc.
 *
 * IMPORTANTE: el link "Ver panel" en admin/index.php debe apuntar acá:
 *   <a href="../<?= $c['carpeta'] ?>/index.php" class="btn btn-secondary">Ver panel</a>
 */

// Fallback si todavía no se activó ninguna variante desde el admin.
$variantePorDefecto = 'index-default.html';

$configPath = __DIR__ . '/../admin/data/landings_activas.json';
$variante = $variantePorDefecto;

if (file_exists($configPath)) {
    $config = json_decode(file_get_contents($configPath), true);

    if (isset($config['suenosimple']['variante'])) {
        $candidata = basename($config['suenosimple']['variante']); // por seguridad, sin paths
        $rutaCandidata = __DIR__ . '/' . $candidata;

        // Solo usamos la variante si el archivo realmente existe en esta carpeta.
        if (is_file($rutaCandidata)) {
            $variante = $candidata;
        }
    }
}

$rutaFinal = __DIR__ . '/' . $variante;

if (!is_file($rutaFinal)) {
    http_response_code(500);
    echo "⚠ No se encontró la landing activa ('{$variante}') ni el fallback en la carpeta suenosimple/. "
       . "Verificá admin/data/landings_activas.json o creá el archivo correspondiente.";
    exit;
}

// Servimos el HTML de la variante activa tal cual, sin cambiar la URL.
readfile($rutaFinal);
exit;