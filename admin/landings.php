<?php
/**
 * GL-F08 — Gestión de landings por cliente.
 */
require_once 'api.php';

$cliente = trim($_GET['cliente'] ?? '');
$carpeta = trim($_GET['carpeta'] ?? '');

$landingsLocales = [];
$erroCarpeta = '';

$configPath = __DIR__ . '/data/landings_activas.json';
$landingActiva = '';

if (file_exists($configPath)) {
    $config = json_decode(file_get_contents($configPath), true);
    if (isset($config[$carpeta]['variante'])) {
        $landingActiva = $config[$carpeta]['variante'];
    }
}

if ($carpeta) {
    $rutaBase = __DIR__ . "/../{$carpeta}";
    $ruta = realpath($rutaBase);

    if (!$ruta || !is_dir($ruta)) {
        $erroCarpeta = "No se encontró la carpeta '{$carpeta}' (se buscó en: {$rutaBase}). "
                     . "Verificá que el nombre coincida exactamente con la carpeta en disco "
                     . "(sin tildes, todo minúscula) y que el servidor PHP esté corriendo "
                     . "desde la raíz del proyecto.";
    } else {
        $archivos = glob($ruta . '/*.{html,HTML,htm,HTM}', GLOB_BRACE);
        sort($archivos);

        foreach ($archivos as $archivo) {
            $nombreArchivo = basename($archivo);
            if (strcasecmp($nombreArchivo, 'index.html') === 0) continue;

            $landingsLocales[] = [
                'archivo' => $nombreArchivo,
                'nombre'  => ucfirst(str_replace(['-', '_'], ' ', pathinfo($nombreArchivo, PATHINFO_FILENAME))),
            ];
        }
    }
}

// Trae landings del CRM — cada una ya incluye leadCount calculado en el servicio
$landings = $cliente ? get_landings($cliente) : [];

$mensaje = '';

// --- POST: activar variante de landing local ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['activarLanding'])) {
    $archivoSeleccionado = basename($_POST['activarLanding']);

    $config = [];
    if (file_exists($configPath)) {
        $config = json_decode(file_get_contents($configPath), true) ?: [];
    }

    $config[$carpeta] = [
        'variante'    => $archivoSeleccionado,
        'actualizado' => date('Y-m-d H:i:s'),
    ];

    if (!is_dir(dirname($configPath))) {
        mkdir(dirname($configPath), 0777, true);
    }

    file_put_contents(
        $configPath,
        json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
    );

    header("Location: landings.php?cliente=" . urlencode($cliente) . "&carpeta=" . urlencode($carpeta));
    exit;
}

// --- POST: registrar nueva landing en el CRM ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['activarLanding'])) {
    $nombre   = trim($_POST['nombre']   ?? '');
    $archivo  = trim($_POST['archivo']  ?? '');
    $template = trim($_POST['template'] ?? '');

    if ($nombre && $archivo && $cliente) {
        $template_ids = [
            'promo-event'    => 1,
            'product-launch' => 2,
            'lead-capture'   => 3,
        ];
        $templateId = $template_ids[$template] ?? 3;

        $fields = match ($templateId) {
            1 => [
                'title'     => $nombre,
                'subtitle'  => 'Promoción especial',
                'ctaText'   => 'Ver más',
                'eventDate' => date('Y-m-d'),
            ],
            2 => [
                'productName'        => $nombre,
                'productDescription' => 'Pendiente de completar',
                'price'              => '0',
                'ctaText'            => 'Comprar',
            ],
            default => [
                'title'       => $nombre,
                'description' => 'Pendiente de completar',
                'ctaText'     => 'Enviar',
                'privacyUrl'  => 'https://suenosimple.com/privacidad',
            ],
        };

        $resultado = post_landing($nombre, $cliente, $templateId, $fields);

        if ($resultado && isset($resultado['id'])) {
            header("Location: landings.php?cliente=" . urlencode($cliente) . "&carpeta=" . urlencode($carpeta) . "&creado=" . $resultado['id']);
            exit;
        } else {
            $mensaje = '❌ Error al crear la landing en el CRM. Verificá que esté corriendo en localhost:3000.';
        }
    } else {
        $mensaje = 'Error: nombre, archivo y cliente son obligatorios.';
    }
}

if (isset($_GET['creado'])) {
    $mensaje = "✅ Landing creada en el CRM con ID " . htmlspecialchars($_GET['creado']) . ". Pegá ese ID en el form.js correspondiente.";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Landings — <?= htmlspecialchars($cliente) ?> — Genius Admin</title>
  <link rel="stylesheet" href="../css/styles.css">
  <style>
    .admin-header { background:#0f172a; color:#fff; padding:0 32px; height:56px; display:flex; align-items:center; gap:16px; }
    .admin-header a { color:#94a3b8; text-decoration:none; font-size:.85rem; }
    .admin-main  { max-width:900px; margin:0 auto; padding:32px 24px; }
    .form-card   { background:#fff; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,.1); padding:24px; margin-bottom:28px; }
    .form-card h2 { font-size:1rem; font-weight:700; margin-bottom:16px; }
    .field { margin-bottom:14px; }
    .field label { display:block; font-size:.82rem; font-weight:600; margin-bottom:4px; }
    .field input, .field select { width:100%; padding:8px 12px; border:1px solid #dee2e6; border-radius:4px; font-size:.88rem; }
    .btn { padding:8px 20px; border-radius:4px; font-size:.82rem; font-weight:600; border:none; cursor:pointer; }
    .btn-primary { background:#198754; color:#fff; }
    .msg { padding:10px 14px; border-radius:4px; margin-bottom:16px; background:#d1e7dd; color:#0a3622; font-size:.85rem; }
    .msg-error { padding:10px 14px; border-radius:4px; margin-bottom:16px; background:#f8d7da; color:#842029; font-size:.85rem; }
    .error-box { padding:10px 14px; border-radius:4px; margin-bottom:16px; background:#f8d7da; color:#842029; font-size:.85rem; }
    table { width:100%; border-collapse:collapse; background:#fff; border-radius:6px; overflow:hidden; box-shadow:0 1px 3px rgba(0,0,0,.08); }
    thead { background:#212529; color:#fff; }
    thead th { padding:10px 14px; text-align:left; font-size:.8rem; }
    tbody td { padding:10px 14px; border-bottom:1px solid #e9ecef; font-size:.88rem; vertical-align:middle; }
    .badge { display:inline-block; padding:2px 10px; border-radius:12px; font-size:.72rem; font-weight:700; }
    .badge-active  { background:#d1e7dd; color:#0a3622; }
    .badge-draft   { background:#e9ecef; color:#495057; }
    .badge-inactive { background:#f8d7da; color:#842029; }
    .no-api-warning { color:#dc3545; background:#f8d7da; padding:12px 16px; border-radius:4px; margin-bottom:20px; font-size:.88rem; }
    .lead-count { font-weight:700; color:#0f172a; }
    .lead-zero  { color:#94a3b8; }
  </style>
</head>
<body>
  <div class="admin-header">
    <strong>Genius Admin</strong>
    <a href="/admin/index.php">← Clientes</a>
  </div>

  <div class="admin-main">
    <h1 style="font-size:1.2rem;font-weight:700;margin-bottom:4px;">
      Landings — <?= htmlspecialchars($cliente ?: 'Sin cliente') ?>
    </h1>
    <p style="color:#64748b;font-size:.85rem;margin-bottom:20px;">Registrá y administrá las landing pages del cliente.</p>

    <?php if (!$cliente): ?>
      <p style="color:#dc3545;">No se indicó ningún cliente. <a href="index.php">Volver al inicio.</a></p>
    <?php else: ?>

      <?php if ($mensaje): ?>
        <div class="<?= str_starts_with($mensaje, '❌') ? 'msg-error' : 'msg' ?>"><?= $mensaje ?></div>
      <?php endif; ?>

      <!-- Landings registradas en el CRM -->
      <h2 style="font-size:1rem;font-weight:700;margin-bottom:12px;">Landings en el CRM</h2>

      <?php if (empty($landings)): ?>
        <div class="no-api-warning">
          ⚠ No se obtuvieron landings desde la API. Verificá que el Landing CRM esté corriendo (puerto 3000).
        </div>
      <?php endif; ?>

      <table style="margin-bottom:28px;">
        <thead>
          <tr><th>ID</th><th>Nombre</th><th>Template</th><th>Estado</th><th>Leads</th><th>Acciones</th></tr>
        </thead>
        <tbody>
          <?php foreach ($landings as $l): ?>
            <?php
              $leadCount = (int)($l['leadCount'] ?? 0);
              $status    = $l['status'] ?? 'draft';
            ?>
            <tr>
              <td><?= (int)$l['id'] ?></td>
              <td><?= htmlspecialchars($l['name'] ?? $l['title'] ?? '—') ?></td>
              <td><?= htmlspecialchars($l['template'] ?? '—') ?></td>
              <td>
                <span class="badge badge-<?= htmlspecialchars($status) ?>">
                  <?= htmlspecialchars($status) ?>
                </span>
              </td>
              <td>
                <?php if ($leadCount > 0): ?>
                  <span class="lead-count"><?= $leadCount ?></span>
                <?php else: ?>
                  <span class="lead-zero">0</span>
                <?php endif; ?>
              </td>
              <td>
                <a href="<?= LANDING_CRM_URL ?>/api/landings/<?= (int)$l['id'] ?>/preview" target="_blank">Preview</a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($landings)): ?>
            <tr><td colspan="6" style="color:#64748b;text-align:center;padding:16px;">Sin landings registradas.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>

      <!-- Formulario de nueva landing -->
      <div class="form-card">
        <h2>Registrar nueva landing</h2>
        <form method="POST">
          <div class="field">
            <label>Nombre de la landing</label>
            <input type="text" name="nombre" placeholder="Ej: Hot Sale 2026" required>
          </div>
          <div class="field">
            <label>Nombre del archivo (sin espacios, sin .html)</label>
            <input type="text" name="archivo" placeholder="Ej: hot-sale-2026" required>
          </div>
          <div class="field">
            <label>Template</label>
            <select name="template">
              <option value="promo-event">promo-event</option>
              <option value="lead-capture">lead-capture</option>
              <option value="product-launch">product-launch</option>
            </select>
          </div>
          <button type="submit" class="btn btn-primary">Registrar landing</button>
        </form>
      </div>

      <hr>

      <!-- Landings locales (archivos HTML manuales) -->
      <h2 style="font-size:1rem;font-weight:700;margin:28px 0 8px;">Landings locales</h2>
      <p style="color:#64748b;font-size:.82rem;margin-bottom:12px;">
        Archivos HTML en <code><?= htmlspecialchars($carpeta) ?>/</code>.
        La marcada como ✅ es la que ven los visitantes al entrar al sitio.
      </p>

      <?php if ($erroCarpeta): ?>
        <div class="error-box">⚠ <?= htmlspecialchars($erroCarpeta) ?></div>
      <?php elseif (!$carpeta): ?>
        <div class="error-box">⚠ No se recibió el parámetro "carpeta". El link debe incluir <code>&carpeta=nombre-de-carpeta</code>.</div>
      <?php endif; ?>

      <table>
        <thead>
          <tr><th>Archivo</th><th>Nombre</th><th>Estado</th><th>Acción</th></tr>
        </thead>
        <tbody>
          <?php foreach ($landingsLocales as $landing): ?>
            <?php $esActiva = ($landing['archivo'] === $landingActiva); ?>
            <tr>
              <td><code><?= htmlspecialchars($landing['archivo']) ?></code></td>
              <td><?= htmlspecialchars($landing['nombre']) ?></td>
              <td>
                <?php if ($esActiva): ?>
                  <span class="badge badge-active">✅ Activa</span>
                <?php else: ?>
                  <span class="badge badge-draft">Inactiva</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if (!$esActiva): ?>
                  <form method="POST" style="margin:0;">
                    <input type="hidden" name="activarLanding" value="<?= htmlspecialchars($landing['archivo']) ?>">
                    <button class="btn btn-primary">Activar</button>
                  </form>
                <?php else: ?>
                  —
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($landingsLocales) && !$erroCarpeta && $carpeta): ?>
            <tr><td colspan="4" style="color:#64748b;text-align:center;padding:16px;">No hay archivos .html en esta carpeta.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>

    <?php endif; ?>
  </div>
</body>
</html>