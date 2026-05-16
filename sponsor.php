<?php
/**
 * TrotaRoad — Portal del Patrocinador
 * Acceso: /sponsor/?token=XXXX
 * Permite al patrocinador ver y editar el contenido de su POI.
 */

define('DB_HOST', 'PMYSQL126.dns-servicio.com');
define('DB_NAME', '8542231_trotaroad');
define('DB_USER', 'trotaroad-adm');
define('DB_PASS', 'ViajarEsVivir*1971Vs');

function db() {
    static $pdo;
    if ($pdo) return $pdo;
    $pdo = new PDO(
        'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]
    );
    return $pdo;
}

$token = trim($_GET['token'] ?? '');
$poi   = null;
$imgs  = [];
$error = '';
$saved = false;

$NIVELES = [
    0 => ['label'=>'GRATIS',       'color'=>'#6a8a78', 'bg'=>'#f0f4f2', 'desc'=>'Presencia básica — recomendado por algoritmo'],
    1 => ['label'=>'PRO',          'color'=>'#1a4a32', 'bg'=>'#dcfce7', 'desc'=>'Posición destacada y recomendación activa a usuarios'],
    2 => ['label'=>'VIP',          'color'=>'#92400e', 'bg'=>'#fef3c7', 'desc'=>'Primeras posiciones — máxima visibilidad'],
    3 => ['label'=>'INSTITUCIONAL','color'=>'#1e40af', 'bg'=>'#dbeafe', 'desc'=>'Visibilidad óptima en todas las rutas seleccionadas'],
];

if (!$token) {
    $error = 'Token no proporcionado. Usa el enlace que te enviamos.';
} else {
    try {
        // Verificar token y cargar POI
        $stmt = db()->prepare("SELECT p.*, r.nombre as ruta_nombre, r.carretera
            FROM pois p
            LEFT JOIN rutas r ON r.slug = p.ruta_slug
            WHERE p.token_patrocinador = ? AND p.activo = 1 LIMIT 1");
        $stmt->execute([$token]);
        $poi = $stmt->fetch();

        if (!$poi) {
            $error = 'Enlace no válido o expirado. Contacta con hola@trotaroad.com';
        } else {
            // Cargar imágenes
            try {
                $si = db()->prepare("SELECT url FROM poi_imagenes WHERE poi_id=? ORDER BY orden, id");
                $si->execute([$poi['id']]);
                $imgs = array_column($si->fetchAll(), 'url');
            } catch(Exception $e) {}

            // Cargar estadísticas
            $stats = ['visitas'=>0, 'favoritos'=>0];
            try {
                $sv = db()->prepare("SELECT COUNT(*) FROM paradas_reales WHERE slug_ruta=? AND nombre_lugar=?");
                $sv->execute([$poi['ruta_slug'], $poi['nombre']]);
                $stats['visitas'] = (int)$sv->fetchColumn();
            } catch(Exception $e) {}
            try {
                $sf = db()->prepare("SELECT COUNT(*) FROM poi_favoritos WHERE poi_id=?");
                $sf->execute([$poi['id']]);
                $stats['favoritos'] = (int)$sf->fetchColumn();
            } catch(Exception $e) {}
        }
    } catch(Exception $e) {
        $error = 'Error de conexión. Inténtalo más tarde.';
    }
}

// Guardar cambios del patrocinador
if ($poi && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save') {
    $nombre_new     = trim($_POST['nombre']            ?? $poi['nombre']);
    $desc_new       = trim($_POST['descripcion']       ?? $poi['descripcion']);
    $desc_larga_new = trim($_POST['descripcion_larga'] ?? $poi['descripcion_larga']);
    $imagen_new     = trim($_POST['imagen_url']        ?? $poi['imagen_url']);
    $url_ext_new    = trim($_POST['url_externa']       ?? $poi['url_externa']);
    $rawImgs        = trim($_POST['imagenes']          ?? '');
    $listaImgs      = array_values(array_filter(array_map('trim', explode("\n", $rawImgs))));

    try {
        db()->prepare("UPDATE pois SET nombre=?, descripcion=?, descripcion_larga=?, imagen_url=?, url_externa=? WHERE id=? AND token_patrocinador=?")
           ->execute([$nombre_new, $desc_new, $desc_larga_new, $imagen_new, $url_ext_new, $poi['id'], $token]);

        // Imágenes
        try {
            db()->prepare("DELETE FROM poi_imagenes WHERE poi_id=?")->execute([$poi['id']]);
            $ins = db()->prepare("INSERT INTO poi_imagenes (poi_id, url, orden) VALUES (?,?,?)");
            foreach ($listaImgs as $i => $url) { if ($url) $ins->execute([$poi['id'], $url, $i]); }
        } catch(Exception $e) {}

        // Recargar poi
        $stmt2 = db()->prepare("SELECT * FROM pois WHERE id=?");
        $stmt2->execute([$poi['id']]);
        $poi = $stmt2->fetch();
        $imgs = $listaImgs;
        $saved = true;
    } catch(Exception $e) {
        $error = 'Error al guardar: ' . $e->getMessage();
    }
}

$imgsStr = implode("\n", $imgs);
$nivel   = isset($poi) ? intval($poi['nivel_patrocinio'] ?? $poi['patrocinado'] ?? 0) : 0;
$nivelInfo = $NIVELES[$nivel] ?? $NIVELES[0];
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Portal Patrocinador — TrotaRoad</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Dosis:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box}
:root{
  --green:#1a4a32;--green2:#3a8a56;--amber:#e8a030;
  --border:#e5ede9;--muted:#5a7a68;--text:#1a2e25;
  --bg:#f8faf9;--card:#ffffff;
}
html,body{font-family:'Dosis',system-ui,sans-serif;font-size:15px;background:var(--bg);color:var(--text);min-height:100vh}
.topbar{background:var(--green);padding:1rem 2rem;display:flex;align-items:center;gap:1rem}
.topbar img{height:48px}
.topbar-info{color:rgba(255,255,255,0.7);font-size:0.82rem;margin-left:auto}
.topbar-info strong{color:#fff;display:block;font-size:0.92rem}
.container{max-width:800px;margin:2rem auto;padding:0 1.5rem}
.card{background:var(--card);border:1px solid var(--border);border-radius:10px;overflow:hidden;margin-bottom:1.5rem}
.card-head{padding:0.95rem 1.4rem;border-bottom:1px solid var(--border);background:#f8faf9;display:flex;align-items:center;justify-content:space-between}
.card-head h3{font-size:1rem;font-weight:700;display:flex;align-items:center;gap:0.5rem}
.card-body{padding:1.4rem}
.form-group{margin-bottom:1rem}
label.lbl{font-size:0.75rem;color:var(--muted);font-weight:700;text-transform:uppercase;letter-spacing:0.7px;display:block;margin-bottom:0.4rem}
input[type=text],input[type=url],textarea{background:#fff;border:1px solid #c8d8d0;color:var(--text);padding:0.6rem 0.8rem;border-radius:7px;font-size:0.92rem;font-family:'Dosis',sans-serif;outline:none;width:100%;transition:border-color 0.15s}
input:focus,textarea:focus{border-color:var(--green2);box-shadow:0 0 0 3px rgba(58,138,86,0.1)}
textarea{resize:vertical}
.btn{display:inline-flex;align-items:center;gap:0.4rem;padding:0.6rem 1.2rem;border-radius:7px;border:none;font-size:0.9rem;font-family:'Dosis',sans-serif;cursor:pointer;font-weight:700;transition:all 0.15s;text-decoration:none}
.btn-primary{background:var(--green);color:#fff}
.btn-primary:hover{background:#0f3322}
.btn-ghost{background:transparent;color:var(--muted);border:1px solid var(--border)}
.btn-ghost:hover{color:var(--text);border-color:#b0c8bc}
.nivel-badge{display:inline-flex;align-items:center;gap:0.5rem;padding:0.5rem 1rem;border-radius:8px;font-weight:700;font-size:0.9rem}
.stat-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem;margin-bottom:1.5rem}
.stat-chip{background:#fff;border:1px solid var(--border);border-radius:8px;padding:1rem;text-align:center}
.stat-chip .val{font-size:1.8rem;font-weight:800;color:var(--text)}
.stat-chip .lbl{font-size:0.72rem;color:var(--muted);text-transform:uppercase;letter-spacing:1px;margin-top:0.3rem}
.alert{padding:0.75rem 1rem;border-radius:7px;font-size:0.88rem;margin-bottom:1rem}
.alert-success{background:#dcfce7;color:#15803d;border:1px solid #bbf7d0}
.alert-error{background:#fee2e2;color:#b91c1c;border:1px solid #fecaca}
.img-list{display:flex;flex-direction:column;gap:0.5rem}
.img-item{display:flex;align-items:center;gap:0.5rem}
.img-item input{flex:1}
.img-thumb{width:48px;height:34px;object-fit:cover;border-radius:4px;border:1px solid var(--border);flex-shrink:0}
.img-thumb.hidden{display:none}
.error-page{text-align:center;padding:4rem 2rem}
.error-page h1{font-size:2rem;color:var(--green);margin-bottom:1rem}
.error-page p{color:var(--muted);font-size:1rem}
.upgrade-section{background:linear-gradient(135deg,#0d2518,#1a4a32);padding:1.5rem;border-radius:10px;margin-bottom:1.5rem;color:#fff}
.upgrade-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:0.8rem;margin-top:1rem}
.upgrade-card{background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.12);border-radius:8px;padding:0.9rem;text-align:center}
.upgrade-card.current{border-color:#e8a030;background:rgba(232,160,48,0.12)}
.upgrade-card .price{font-size:1.5rem;font-weight:800;color:#e8a030}
.upgrade-card .plan{font-size:0.75rem;letter-spacing:2px;text-transform:uppercase;color:rgba(255,255,255,0.5);margin-bottom:0.3rem}
.upgrade-card .desc{font-size:0.8rem;color:rgba(255,255,255,0.65);margin-top:0.4rem;line-height:1.4}
</style>
</head>
<body>

<div class="topbar">
  <img src="/logo.png" alt="TrotaRoad" onerror="this.style.display='none'">
  <?php if ($poi): ?>
  <div class="topbar-info">
    <strong><?= htmlspecialchars($poi['nombre']) ?></strong>
    Portal exclusivo del patrocinador
  </div>
  <?php endif; ?>
</div>

<div class="container">

<?php if ($error): ?>
  <div class="error-page">
    <h1>⚠️ Acceso no válido</h1>
    <p><?= htmlspecialchars($error) ?></p>
    <p style="margin-top:1rem;font-size:0.88rem">¿Necesitas ayuda? Escríbenos a <a href="mailto:hola@trotaroad.com" style="color:var(--green)">hola@trotaroad.com</a></p>
  </div>

<?php elseif ($poi): ?>

  <?php if ($saved): ?>
    <div class="alert alert-success">✓ Cambios guardados correctamente. Se mostrarán a los viajeros en su próxima búsqueda.</div>
  <?php endif; ?>

  <!-- Nivel de patrocinio actual -->
  <div style="margin-bottom:1.5rem;display:flex;align-items:center;gap:1rem;flex-wrap:wrap">
    <div>
      <div style="font-size:0.72rem;color:var(--muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:0.3rem">Tu nivel actual</div>
      <span class="nivel-badge" style="background:<?= $nivelInfo['bg'] ?>;color:<?= $nivelInfo['color'] ?>">
        <?= $nivelInfo['label'] ?> — <?= $nivelInfo['desc'] ?>
      </span>
    </div>
    <?php if ($nivel < 2): ?>
    <a href="mailto:hola@trotaroad.com?subject=Mejorar patrocinio <?= urlencode($poi['nombre']) ?>" class="btn btn-primary" style="margin-left:auto">
      ⬆️ Mejorar visibilidad
    </a>
    <?php endif; ?>
  </div>

  <!-- Estadísticas -->
  <div class="stat-grid">
    <div class="stat-chip">
      <div class="val">👁 <?= $stats['visitas'] ?></div>
      <div class="lbl">Visitas registradas</div>
    </div>
    <div class="stat-chip">
      <div class="val">❤️ <?= $stats['favoritos'] ?></div>
      <div class="lbl">Usuarios que te guardan</div>
    </div>
    <div class="stat-chip">
      <div class="val">🛣 <?= htmlspecialchars($poi['carretera'] ?? $poi['ruta_slug']) ?></div>
      <div class="lbl">Ruta asociada</div>
    </div>
  </div>

  <!-- Planes de patrocinio -->
  <div class="upgrade-section">
    <h3 style="font-size:1rem;letter-spacing:1px;text-transform:uppercase;margin-bottom:0.3rem">Planes de visibilidad TrotaRoad</h3>
    <p style="font-size:0.82rem;color:rgba(255,255,255,0.6)">Todos los precios son anuales. Sin permanencia, cancela cuando quieras.</p>
    <div class="upgrade-grid">
      <div class="upgrade-card <?= $nivel===0?'current':'' ?>">
        <div class="plan">Gratis</div>
        <div class="price">0€</div>
        <div class="desc">Apareces en la ruta. Visibilidad por algoritmo.</div>
      </div>
      <div class="upgrade-card <?= $nivel===1?'current':'' ?>">
        <div class="plan">PRO</div>
        <div class="price">20€</div>
        <div class="desc">Posición destacada. Recomendación activa a usuarios.</div>
      </div>
      <div class="upgrade-card <?= $nivel===2?'current':'' ?>">
        <div class="plan">VIP</div>
        <div class="price">100€</div>
        <div class="desc">Primeras posiciones. Máxima visibilidad garantizada.</div>
      </div>
      <div class="upgrade-card <?= $nivel===3?'current':'' ?>">
        <div class="plan">Institucional</div>
        <div class="price">500€</div>
        <div class="desc">Hasta 5 POIs. Visibilidad óptima en todas las rutas.</div>
      </div>
    </div>
    <p style="font-size:0.8rem;color:rgba(255,255,255,0.4);margin-top:0.8rem">
      ¿Quieres mejorar tu plan? Escríbenos a <a href="mailto:hola@trotaroad.com" style="color:#e8a030">hola@trotaroad.com</a>
    </p>
  </div>

  <!-- Formulario de edición -->
  <form method="POST" action="/sponsor/?token=<?= urlencode($token) ?>">
    <input type="hidden" name="action" value="save">

    <div class="card">
      <div class="card-head"><h3>📝 Información de tu establecimiento</h3></div>
      <div class="card-body">
        <div class="form-group">
          <label class="lbl">Nombre del establecimiento</label>
          <input type="text" name="nombre" value="<?= htmlspecialchars($poi['nombre']) ?>" required>
        </div>
        <div class="form-group">
          <label class="lbl">Descripción corta (aparece en listados)</label>
          <textarea name="descripcion" rows="2"><?= htmlspecialchars($poi['descripcion'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
          <label class="lbl">Descripción completa (ficha detalle)</label>
          <textarea name="descripcion_larga" rows="6"><?= htmlspecialchars($poi['descripcion_larga'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
          <label class="lbl">Web / Reservas (URL)</label>
          <input type="url" name="url_externa" value="<?= htmlspecialchars($poi['url_externa'] ?? '') ?>" placeholder="https://…">
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h3>🖼️ Imágenes</h3></div>
      <div class="card-body">
        <div class="form-group">
          <label class="lbl">Imagen de portada</label>
          <input type="url" name="imagen_url" id="portada-url" value="<?= htmlspecialchars($poi['imagen_url'] ?? '') ?>" placeholder="https://…">
        </div>
        <?php if ($poi['imagen_url']): ?>
        <div style="margin-bottom:1rem">
          <img src="<?= htmlspecialchars($poi['imagen_url']) ?>" style="max-height:120px;border-radius:7px;border:1px solid var(--border);object-fit:cover" onerror="this.style.display='none'">
        </div>
        <?php endif; ?>
        <label class="lbl">Galería (una URL por línea)</label>
        <div id="img-list" class="img-list"></div>
        <button type="button" class="btn btn-ghost" style="margin-top:0.7rem;font-size:0.82rem" onclick="addImgRow()">+ Añadir imagen</button>
        <textarea name="imagenes" id="imgs-hidden" style="display:none"><?= htmlspecialchars($imgsStr) ?></textarea>
      </div>
    </div>

    <div style="display:flex;justify-content:flex-end;gap:0.8rem;margin-top:0.5rem">
      <button type="submit" class="btn btn-primary">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
        Guardar cambios
      </button>
    </div>
  </form>

  <div style="text-align:center;padding:2rem 0 1rem;font-size:0.78rem;color:var(--muted)">
    Cualquier duda escríbenos a <a href="mailto:hola@trotaroad.com" style="color:var(--green)">hola@trotaroad.com</a><br>
    Este enlace es personal y exclusivo para la gestión de <strong><?= htmlspecialchars($poi['nombre']) ?></strong>.
  </div>

<?php endif; ?>
</div>

<script>
const imgListEl = document.getElementById('img-list');
const hiddenTA  = document.getElementById('imgs-hidden');

function initImgList() {
  if (!hiddenTA) return;
  const lines = hiddenTA.value.split('\n').map(s=>s.trim()).filter(Boolean);
  imgListEl.innerHTML = '';
  if (!lines.length) { addImgRow(''); return; }
  lines.forEach(url => addImgRow(url));
}

function addImgRow(url='') {
  const row = document.createElement('div');
  row.className = 'img-item';
  row.innerHTML = `
    <img src="${esc(url)}" class="img-thumb${url?'':' hidden'}" onerror="this.classList.add('hidden')" onload="this.classList.remove('hidden')">
    <input type="url" placeholder="https://…" value="${esc(url)}">
    <button type="button" class="btn btn-ghost" style="padding:0.35rem 0.7rem;font-size:0.8rem" onclick="removeImgRow(this)">✕</button>`;
  const input = row.querySelector('input');
  const thumb = row.querySelector('.img-thumb');
  input.addEventListener('input', () => {
    if (input.value) { thumb.src=input.value; thumb.classList.remove('hidden'); thumb.onerror=()=>thumb.classList.add('hidden'); }
    else thumb.classList.add('hidden');
  });
  imgListEl?.appendChild(row);
}

function removeImgRow(btn) {
  const rows = imgListEl?.querySelectorAll('.img-item') || [];
  if (rows.length <= 1) { btn.closest('.img-item').querySelector('input').value=''; btn.closest('.img-item').querySelector('.img-thumb').classList.add('hidden'); }
  else btn.closest('.img-item').remove();
}

function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

const form = document.querySelector('form');
if (form) form.addEventListener('submit', () => {
  const urls = Array.from(imgListEl?.querySelectorAll('input[type=url]')||[]).map(i=>i.value.trim()).filter(Boolean);
  if (hiddenTA) hiddenTA.value = urls.join('\n');
});

initImgList();
</script>
</body>
</html>
