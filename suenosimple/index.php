<?php
/**
 * suenosimple/index.php
 * Panel interno: lista todas las landings disponibles en esta carpeta
 * y muestra cuál está activa según admin/data/landings_activas.json.
 */

$configPath  = __DIR__ . '/../admin/data/landings_activas.json';
$clienteKey  = 'suenosimple';
$varianteActiva = '';

if (file_exists($configPath)) {
    $config = json_decode(file_get_contents($configPath), true);
    $varianteActiva = $config[$clienteKey]['variante'] ?? '';
}

// Escanear todos los .html de esta carpeta excepto index
$archivos = glob(__DIR__ . '/*.html');
$landings = [];

foreach ($archivos as $archivo) {
    $nombre = basename($archivo);
    if (strcasecmp($nombre, 'index.html') === 0) continue;

    // Intentar leer el <title> del archivo para mostrar nombre legible
    $contenido = file_get_contents($archivo);
    preg_match('/<title>(.*?)<\/title>/si', $contenido, $m);
    $titulo = trim($m[1] ?? '');
    if (!$titulo) {
        $titulo = ucwords(str_replace(['-', '_'], ' ', pathinfo($nombre, PATHINFO_FILENAME)));
    }

    $esActiva = ($nombre === $varianteActiva);

    $landings[] = [
        'archivo' => $nombre,
        'titulo'  => $titulo,
        'activa'  => $esActiva,
    ];
}

// Ordenar: activa primero, luego alfabético
usort($landings, fn($a, $b) => $b['activa'] <=> $a['activa'] ?: strcmp($a['archivo'], $b['archivo']));
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SueñoSimple — Landings | Genius</title>
  <link rel="stylesheet" href="/css/styles.css">
</head>
<body>

  <header class="site-header">
    <a href="../index.html" class="brand">Genius<span>.</span></a>
    <span class="header-meta">Panel interno — Landings por cliente</span>
    <a href="/admin/index.php">Volver al admin</a>
  </header>

  <main>
    <nav class="breadcrumb">
      <a href="../index.html">Clientes</a>
      <span class="sep">/</span>
      <span>SueñoSimple</span>
    </nav>

    <div class="client-info">
      <div class="client-info-avatar av-blue">SS</div>
      <div class="client-info-text">
        <h2>SueñoSimple</h2>
        <p>Colchones &mdash; Mercado masivo LATAM &mdash; Campañas estacionales</p>
      </div>
    </div>

    <p class="section-label">Landings disponibles</p>

    <?php if (empty($landings)): ?>
      <p style="color:#64748b;">No hay archivos .html en esta carpeta todavía.</p>
    <?php else: ?>
      <div class="landing-grid">
        <?php foreach ($landings as $l): ?>
          <div class="landing-card">
            <div class="landing-card-top">
              <div>
                <h3><?= htmlspecialchars($l['titulo']) ?></h3>
                <span class="landing-type"><?= htmlspecialchars(pathinfo($l['archivo'], PATHINFO_FILENAME)) ?>.html</span>
              </div>
              <?php if ($l['activa']): ?>
                <span class="badge badge-active">Activa</span>
              <?php else: ?>
                <span class="badge badge-draft">Inactiva</span>
              <?php endif; ?>
            </div>
            <div style="display:flex;gap:8px;margin-top:12px;align-items:center;">
              <a href="<?= htmlspecialchars($l['archivo']) ?>" class="btn btn-outline">Ver landing</a>
              <?php if (!$l['activa']): ?>
                <a href="/admin/landings.php?cliente=Sue%C3%B1oSimple&carpeta=suenosimple" class="btn btn-outline" style="font-size:.75rem;opacity:.7;">Activar desde admin</a>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>

  <footer class="site-footer">
    Genius Agency &mdash; Uso interno. No compartir fuera del equipo.
  </footer>

</body>
</html>