<?php
/**
 * TrotaRoad — Trending del mes
 * 3 secciones: más vistos · más guardados · mejor puntuados
 *
 * Cada sección:
 *  1. Top 10 por métrica mensual (poi_estadisticas_mensual)
 *  2. Rellena con patrocinados de mayor puntuación (nivel_patrocinio DESC, estrellas DESC)
 *  3. Rellena con POIs aleatorios hasta completar 10
 */

define('DB_HOST', 'PMYSQL126.dns-servicio.com');
define('DB_NAME', '8542231_trotaroad');
define('DB_USER', 'trotaroad-adm');
define('DB_PASS', 'ViajarEsVivir*1971Vs');

$mesActual = date('Y-m');
$mesLabel  = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto',
              'Septiembre','Octubre','Noviembre','Diciembre'][(int)date('n') - 1]
           . ' ' . date('Y');

try {
    $pdo = new PDO(
        'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]
    );
} catch(Exception $e) { $pdo = null; }

/* ─────────────────────────────────────────────────────────────────────────────
 * Helper principal: devuelve hasta $limit POIs para una sección.
 *
 * Prioridad:
 *  1. Top por métrica mensual (poi_estadisticas_mensual.$metrica)
 *  2. Relleno con patrocinados (nivel_patrocinio DESC, estrellas DESC)
 *  3. Relleno aleatorio
 * ───────────────────────────────────────────────────────────────────────────── */
function buildSection(mixed $pdo, string $metrica, int $limit = 10): array {
    global $mesActual;
    if (!$pdo) return [];

    $BASE_SELECT = "SELECT p.id, p.nombre, p.imagen_url, p.tipo, p.subtipo,
                           p.provincia, p.poblacion, p.descripcion,
                           p.ruta_slug, p.patrocinado, p.nivel_patrocinio,
                           p.estrellas, p.favorito_admin";

    $result  = [];
    $usedIds = [];

    /* ── 1. Top por métrica mensual ─────────────────────────────────────── */
    try {
        $metricaCol = match($metrica) {
            'visto'         => 'e.visto',
            'favoritos'     => 'e.favoritos',
            'puntuacion'    => 'COALESCE(e.puntuacion_avg, 0)',
            default         => 'e.visto',
        };
        $st = $pdo->prepare(
            "$BASE_SELECT,
                    COALESCE(e.visto,0)           AS m_visto,
                    COALESCE(e.favoritos,0)        AS m_favoritos,
                    COALESCE(e.puntuacion_avg,0)   AS m_puntuacion,
                    $metricaCol                    AS valor
             FROM poi_estadisticas_mensual e
             JOIN pois p ON p.id = e.poi_id
             WHERE e.mes = ? AND p.activo = 1
               AND (p.verificacion IS NULL OR p.verificacion IN ('online','fisica'))
             ORDER BY $metricaCol DESC
             LIMIT ?"
        );
        $st->execute([$mesActual, $limit]);
        foreach ($st->fetchAll() as $row) {
            $result[]  = $row;
            $usedIds[] = $row['id'];
        }
    } catch(Exception $e) {}

    /* ── 2. Relleno con patrocinados de mayor puntuación ──────────────── */
    if (count($result) < $limit) {
        $needed  = $limit - count($result);
        $exclude = $usedIds ? ('AND p.id NOT IN ('.implode(',', array_map('intval', $usedIds)).')') : '';
        try {
            $st = $pdo->prepare(
                "$BASE_SELECT,
                        0 AS m_visto, 0 AS m_favoritos, 0 AS m_puntuacion,
                        p.nivel_patrocinio AS valor
                 FROM pois p
                 WHERE p.activo = 1 AND p.patrocinado = 1
                   AND (p.verificacion IS NULL OR p.verificacion IN ('online','fisica'))
                   $exclude
                 ORDER BY p.nivel_patrocinio DESC, p.estrellas DESC
                 LIMIT ?"
            );
            $st->execute([$needed]);
            foreach ($st->fetchAll() as $row) {
                $row['_relleno'] = 'sponsor';
                $result[]  = $row;
                $usedIds[] = $row['id'];
            }
        } catch(Exception $e) {}
    }

    /* ── 3. Relleno aleatorio ───────────────────────────────────────────── */
    if (count($result) < $limit) {
        $needed  = $limit - count($result);
        $exclude = $usedIds ? ('AND p.id NOT IN ('.implode(',', array_map('intval', $usedIds)).')') : '';
        try {
            $st = $pdo->prepare(
                "$BASE_SELECT,
                        0 AS m_visto, 0 AS m_favoritos, 0 AS m_puntuacion,
                        0 AS valor
                 FROM pois p
                 WHERE p.activo = 1
                   AND (p.verificacion IS NULL OR p.verificacion IN ('online','fisica'))
                   $exclude
                 ORDER BY RAND()
                 LIMIT ?"
            );
            $st->execute([$needed]);
            foreach ($st->fetchAll() as $row) {
                $row['_relleno'] = 'random';
                $result[]  = $row;
            }
        } catch(Exception $e) {}
    }

    return $result;
}

/* ── Construir las 3 secciones ──────────────────────────────────────────────── */
$secVistos     = buildSection($pdo, 'visto',      10);
$secGuardados  = buildSection($pdo, 'favoritos',  10);
$secPuntuados  = buildSection($pdo, 'puntuacion', 10);

// Para "Mejor puntuados": si no hay datos mensuales, ordenar por estrellas admin
if (empty($secPuntuados) && $pdo) {
    try {
        $st = $pdo->query(
            "SELECT p.id, p.nombre, p.imagen_url, p.tipo, p.subtipo,
                    p.provincia, p.poblacion, p.descripcion,
                    p.ruta_slug, p.patrocinado, p.nivel_patrocinio,
                    p.estrellas, p.favorito_admin,
                    0 AS m_visto, 0 AS m_favoritos, p.estrellas AS m_puntuacion, p.estrellas AS valor
             FROM pois p
             WHERE p.activo = 1
               AND (p.verificacion IS NULL OR p.verificacion IN ('online','fisica'))
             ORDER BY p.estrellas DESC, p.favorito_admin DESC
             LIMIT 10"
        );
        $secPuntuados = $st->fetchAll();
    } catch(Exception $e) {}
}

/* ── Helpers de presentación ────────────────────────────────────────────────── */
function tipoColor(string $tipo): array {
    $map = [
        'restaurante'  => ['bg'=>'#fff7ed','c'=>'#c2410c', 'svg'=>'<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3zm0 0v7"/>'],
        'hotel'        => ['bg'=>'#eff6ff','c'=>'#1d4ed8', 'svg'=>'<path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/>'],
        'mirador'      => ['bg'=>'#dcfce7','c'=>'#15803d', 'svg'=>'<circle cx="12" cy="12" r="2"/><path d="M12 19c-4 0-7.333-1.333-9-4 1.667-2.667 5-4 9-4s7.333 1.333 9 4c-1.667 2.667-5 4-9 4z"/><path d="M3 8c1.667-2.667 5-4 9-4"/>'],
        'naturaleza'   => ['bg'=>'#dcfce7','c'=>'#166534', 'svg'=>'<path d="M17 8c0 5-5 9-5 9s-5-4-5-9a5 5 0 0 1 10 0z"/><path d="M12 17v5"/><path d="M8 22h8"/>'],
        'monumento'    => ['bg'=>'#faf5ff','c'=>'#7c3aed', 'svg'=>'<line x1="3" y1="22" x2="21" y2="22"/><line x1="6" y1="18" x2="6" y2="11"/><line x1="10" y1="18" x2="10" y2="11"/><line x1="14" y1="18" x2="14" y2="11"/><line x1="18" y1="18" x2="18" y2="11"/><polygon points="12 2 20 7 4 7"/>'],
        'patrimonio'   => ['bg'=>'#fffbeb','c'=>'#b45309', 'svg'=>'<path d="M3 22V8l9-6 9 6v14"/><path d="M9 22V12h6v10"/><path d="M3 8h18"/>'],
        'fotografia'   => ['bg'=>'#fdf4ff','c'=>'#9333ea', 'svg'=>'<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/>'],
        'pueblo'       => ['bg'=>'#fff1f2','c'=>'#be123c', 'svg'=>'<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>'],
        'aventura'     => ['bg'=>'#f0f9ff','c'=>'#0369a1', 'svg'=>'<path d="M3 17l4-8 4 4 3-5 4 9"/><path d="M3 21h18"/>'],
        'cultura'      => ['bg'=>'#fef3c7','c'=>'#92400e', 'svg'=>'<circle cx="13.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="10.5" r="2.5"/><circle cx="8.5" cy="7.5" r="2.5"/><circle cx="6.5" cy="12.5" r="2.5"/><path d="M12 20v-8.5"/><path d="M9.5 14.5c1.5-2 4.5-2 5 .5"/>'],
        'actividad'    => ['bg'=>'#e0f2fe','c'=>'#0369a1', 'svg'=>'<path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/>'],
        'punto_interes'=> ['bg'=>'#f1f5f9','c'=>'#475569', 'svg'=>'<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>'],
    ];
    foreach (array_map('trim', explode(',', $tipo)) as $t) {
        if (isset($map[$t])) return $map[$t];
    }
    return ['bg'=>'#f1f5f9','c'=>'#475569','svg'=>'<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>'];
}

function tipoSvgBadge(array $tc, string $label): string {
    $c   = htmlspecialchars($tc['c']);
    $bg  = htmlspecialchars($tc['bg']);
    $svg = $tc['svg'] ?? '';
    $ico = $svg
        ? '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="' . $c
          . '" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">' . $svg . '</svg>'
        : '';
    return '<span class="poi-tipo" style="background:' . $bg . ';color:' . $c . ';display:inline-flex;align-items:center;gap:4px">'
         . $ico . htmlspecialchars($label) . '</span>';
}

function tipoLabel(string $tipo): string {
    $labels = [
        'restaurante'=>'Restaurante','hotel'=>'Alojamiento','mirador'=>'Mirador',
        'monumento'=>'Monumento','naturaleza'=>'Naturaleza','patrimonio'=>'Patrimonio',
        'fotografia'=>'Fotografía','pueblo'=>'Pueblo','aventura'=>'Aventura',
        'cultura'=>'Cultura','actividad'=>'Actividad','punto_interes'=>'Punto de interés',
    ];
    foreach (array_map('trim', explode(',', $tipo)) as $t) {
        if (isset($labels[$t])) return $labels[$t];
    }
    return ucfirst(explode(',', $tipo)[0]);
}

/* ── Renderizador de tarjeta ─────────────────────────────────────────────────
 * $rank        → posición (0-based)
 * $poi         → fila de BD
 * $statMain    → campo clave de la sección ('m_visto'|'m_favoritos'|'m_puntuacion')
 * $labelMain   → etiqueta de la stat principal
 * $iconMain    → emoji del stat principal
 * ──────────────────────────────────────────────────────────────────────────── */
function poiCard(int $rank, array $poi, string $statMain, string $labelMain, string $iconMain): void {
    $tc        = tipoColor($poi['tipo'] ?? '');
    $tl        = tipoLabel($poi['tipo'] ?? '');
    $isRelleno = !empty($poi['_relleno']);
    $isSponsor = intval($poi['patrocinado'] ?? 0) > 0;
    $rankClass = match($rank) { 0=>'rank-1', 1=>'rank-2', 2=>'rank-3', default=>'rank-n' };
    $valMain   = $poi[$statMain] ?? 0;
    $placeholder = ['🏔','🌿','⛪','🏘','🎭','📷','🗺️','🌊','⛺','🏛'][($poi['id'] ?? 0) % 10];
    ?>
    <article class="poi-card<?= $isSponsor ? ' poi-card--sponsor' : '' ?>">
      <div class="poi-badge-rank <?= $rankClass ?>"><?= $rank + 1 ?></div>
      <?php if ($isSponsor): ?><div class="poi-patrocinado">★ Destacado</div><?php endif; ?>
      <?php if ($isRelleno && !$isSponsor): ?><div class="poi-relleno-badge">Descubre</div><?php endif; ?>
      <?php if ($poi['imagen_url']): ?>
        <img class="poi-thumb" src="<?= htmlspecialchars($poi['imagen_url']) ?>"
             alt="<?= htmlspecialchars($poi['nombre']) ?>" loading="lazy">
      <?php else: ?>
        <div class="poi-thumb-placeholder"><?= $placeholder ?></div>
      <?php endif; ?>
      <div class="poi-body">
        <?= tipoSvgBadge($tc, $tl) ?>
        <div class="poi-nombre"><?= htmlspecialchars($poi['nombre']) ?></div>
        <?php $ubi = trim(($poi['poblacion'] ?? '') . (($poi['provincia'] ?? '') ? ', '.$poi['provincia'] : ''), ', ');
              if ($ubi): ?>
        <div class="poi-ubicacion">📍 <?= htmlspecialchars($ubi) ?></div>
        <?php endif; ?>
        <?php if ($poi['descripcion'] ?? ''): ?>
        <p class="poi-desc"><?= htmlspecialchars($poi['descripcion']) ?></p>
        <?php endif; ?>
        <div class="poi-stats">
          <?php if (!$isRelleno && $valMain > 0): ?>
          <span class="poi-stat poi-stat--main"><?= $iconMain ?> <strong><?= $statMain === 'm_puntuacion' ? number_format((float)$valMain,1).' / 5' : number_format((int)$valMain) ?></strong> <?= htmlspecialchars($labelMain) ?></span>
          <?php endif; ?>
          <?php if (($poi['m_visto'] ?? 0) > 0 && $statMain !== 'm_visto'): ?>
          <span class="poi-stat">👁 <?= number_format((int)$poi['m_visto']) ?></span>
          <?php endif; ?>
          <?php if (($poi['m_favoritos'] ?? 0) > 0 && $statMain !== 'm_favoritos'): ?>
          <span class="poi-stat">❤️ <?= number_format((int)$poi['m_favoritos']) ?></span>
          <?php endif; ?>
          <?php $est = intval($poi['estrellas'] ?? 0);
                if ($est > 0): ?>
          <span class="poi-stat"><?= str_repeat('★',$est).str_repeat('☆',5-$est) ?></span>
          <?php endif; ?>
        </div>
        <?php if ($poi['ruta_slug'] ?? ''): ?>
        <span class="poi-ruta"><?= htmlspecialchars(strtoupper($poi['ruta_slug'])) ?></span>
        <?php endif; ?>
      </div>
    </article>
    <?php
}
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Trending del mes — TrotaRoad</title>
<meta name="description" content="Los POIs más vistos, más guardados y mejor puntuados este mes en TrotaRoad.">
<link rel="icon" type="image/x-icon" href="/favicon.ico">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,400;1,700&family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&family=Oswald:wght@400;600;700&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

:root {
  --ink:       #0f1e18;
  --rust:      #d94f22;
  --amber:     #e8a030;
  --forest:    #1a4a32;
  --forest2:   #2a6644;
  --parchment: #f0f7f2;
  --aged:      #ddeee5;
  --cream:     #f5faf7;
  --muted:     #5a7a68;
  --card-br:   #d4e6da;
}

body {
  background: var(--parchment);
  color: var(--ink);
  padding-top: 80px;
  font-family: 'Libre Baskerville', Georgia, serif;
  min-height: 100vh;
}

/* ── NAV (siempre sólido) ──────────────────────────────────────────────── */
nav {
  background: rgba(10,24,16,0.92);
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  border-bottom: 1px solid rgba(255,255,255,0.07);
  padding: 0 2.5rem;
  display: flex; align-items: center;
  height: 80px;
  position: fixed; top:0; left:0; right:0; z-index:1000;
}
.nav-logo { display:flex; align-items:center; }
.nav-logo img { height:68px; width:auto; display:block; filter:drop-shadow(0 2px 18px rgba(0,0,0,0.75)); }
.nav-links { display:flex; gap:0.25rem; align-items:center; margin-left:1.5rem; }
.nav-link { font-family:'Oswald',sans-serif; font-size:0.63rem; letter-spacing:1.5px; text-transform:uppercase;
  color:rgba(255,255,255,0.5); text-decoration:none; padding:0.3rem 0.6rem; border-radius:2px; transition:color 0.15s; }
.nav-link:hover,.nav-link.active { color:rgba(255,255,255,0.92); }
.nav-right { display:flex; align-items:center; gap:0.75rem; margin-left:auto; }
.nav-btn { background:var(--rust); color:white; border:none; padding:0.5rem 1.3rem;
  font-family:'Oswald',sans-serif; font-size:0.72rem; letter-spacing:2px; text-transform:uppercase;
  cursor:pointer; clip-path:polygon(6px 0%,100% 0%,calc(100% - 6px) 100%,0% 100%); transition:background 0.15s; }
.nav-btn:hover { background:#b83c18; }
.nav-user { display:flex; align-items:center; gap:0.5rem; cursor:pointer; padding:0.25rem 0.6rem 0.25rem 0.25rem;
  border-radius:40px; border:1px solid rgba(255,255,255,0.12); transition:background 0.2s; }
.nav-user:hover { background:rgba(255,255,255,0.08); border-color:var(--amber); }
.nav-avatar { width:32px; height:32px; border-radius:50%; background:var(--forest2); border:2px solid var(--amber);
  display:flex; align-items:center; justify-content:center;
  font-family:'Oswald',sans-serif; font-size:0.78rem; color:white; overflow:hidden; flex-shrink:0; }
.nav-avatar img { width:100%; height:100%; object-fit:cover; }
.nav-uname { font-family:'Oswald',sans-serif; font-size:0.68rem; letter-spacing:1.5px; text-transform:uppercase;
  color:rgba(255,255,255,0.85); white-space:nowrap; }
@media (max-width: 768px) {
  nav { height:58px; padding:0 1rem; }
  .nav-logo img { height:46px; }
  .nav-links { display:none; }
}

/* ── Hero ─────────────────────────────────────────────────────────────────── */
.hero {
  background: linear-gradient(135deg, var(--forest) 0%, var(--forest2) 100%);
  color: #fff;
  text-align: center;
  padding: 3.5rem 1.5rem 3rem;
  position: relative;
  overflow: hidden;
}
.hero::before {
  content: '';
  position: absolute;
  inset: 0;
  background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E") repeat;
  pointer-events: none;
}
.hero-eyebrow {
  font-family: 'Oswald', sans-serif;
  font-size: .75rem;
  letter-spacing: 3px;
  text-transform: uppercase;
  color: var(--amber);
  margin-bottom: .7rem;
  position: relative;
}
.hero-title {
  font-family: 'Playfair Display', serif;
  font-size: clamp(2rem, 5vw, 3.2rem);
  font-weight: 900;
  line-height: 1.1;
  margin-bottom: .6rem;
  position: relative;
}
.hero-sub {
  font-size: .95rem;
  color: rgba(255,255,255,.72);
  max-width: 520px;
  margin: 0 auto .3rem;
  font-style: italic;
  position: relative;
}
.hero-mes {
  display: inline-block;
  background: var(--amber);
  color: var(--ink);
  font-family: 'Oswald', sans-serif;
  font-weight: 700;
  font-size: .78rem;
  letter-spacing: 2px;
  text-transform: uppercase;
  padding: .25rem .75rem;
  border-radius: 20px;
  margin-top: .9rem;
  position: relative;
}

/* ── Contenido ────────────────────────────────────────────────────────────── */
.page-wrap {
  max-width: 1260px;
  margin: 0 auto;
  padding: 2.5rem 1.25rem 4rem;
}

/* ── Sección ──────────────────────────────────────────────────────────────── */
.section { margin-bottom: 3.5rem; }
.section-head {
  display: flex;
  align-items: center;
  gap: .75rem;
  margin-bottom: 1.4rem;
  padding-bottom: .7rem;
  border-bottom: 2px solid var(--card-br);
}
.section-icon {
  width: 40px; height: 40px;
  border-radius: 11px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.25rem;
  flex-shrink: 0;
}
.section-title {
  font-family: 'Oswald', sans-serif;
  font-size: 1.2rem;
  font-weight: 700;
  letter-spacing: 1px;
  text-transform: uppercase;
  color: var(--forest);
}
.section-desc {
  font-size: .8rem;
  color: var(--muted);
  font-style: italic;
  margin-left: auto;
}

/* ── Grid POIs ────────────────────────────────────────────────────────────── */
.poi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
  gap: 1.15rem;
}

/* ── Tarjeta ──────────────────────────────────────────────────────────────── */
.poi-card {
  background: #fff;
  border: 1px solid var(--card-br);
  border-radius: 14px;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  transition: box-shadow .18s, transform .18s;
  position: relative;
}
.poi-card:hover {
  box-shadow: 0 8px 28px rgba(26,74,50,.14);
  transform: translateY(-3px);
}
.poi-card--sponsor {
  border-color: var(--amber);
  box-shadow: 0 0 0 1px var(--amber);
}
.poi-card--sponsor:hover {
  box-shadow: 0 8px 28px rgba(232,160,48,.25), 0 0 0 1px var(--amber);
}

/* ── Imagen / placeholder ─────────────────────────────────────────────────── */
.poi-thumb {
  width: 100%; height: 175px;
  object-fit: cover; display: block;
  background: var(--aged);
}
.poi-thumb-placeholder {
  width: 100%; height: 175px;
  background: linear-gradient(135deg, var(--aged) 0%, #c8dfd0 100%);
  display: flex; align-items: center; justify-content: center;
  font-size: 2.8rem; color: var(--muted);
}

/* ── Badges ───────────────────────────────────────────────────────────────── */
.poi-badge-rank {
  position: absolute; top: .6rem; left: .6rem;
  width: 30px; height: 30px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-family: 'Oswald', sans-serif;
  font-weight: 700; font-size: .82rem;
  color: #fff; z-index: 2;
}
.rank-1 { background: #d97706; }
.rank-2 { background: #9ca3af; }
.rank-3 { background: #b45309; }
.rank-n { background: rgba(15,30,24,.52); backdrop-filter: blur(4px); }

.poi-patrocinado {
  position: absolute; top: .6rem; right: .6rem;
  background: var(--amber); color: var(--ink);
  font-family: 'Oswald', sans-serif; font-weight: 700;
  font-size: .65rem; letter-spacing: 1.5px; text-transform: uppercase;
  padding: .22rem .55rem; border-radius: 4px; z-index: 2;
}
.poi-relleno-badge {
  position: absolute; top: .6rem; right: .6rem;
  background: rgba(26,74,50,.6); color: #fff;
  font-family: 'Oswald', sans-serif; font-weight: 600;
  font-size: .63rem; letter-spacing: 1px; text-transform: uppercase;
  padding: .2rem .5rem; border-radius: 4px; z-index: 2;
  backdrop-filter: blur(4px);
}

/* ── Cuerpo tarjeta ───────────────────────────────────────────────────────── */
.poi-body {
  padding: .9rem 1rem 1rem;
  flex: 1; display: flex; flex-direction: column; gap: .4rem;
}
.poi-tipo {
  display: inline-block;
  font-family: 'Oswald', sans-serif;
  font-size: .68rem; font-weight: 700;
  letter-spacing: 1.5px; text-transform: uppercase;
  padding: .18rem .55rem; border-radius: 4px; width: fit-content;
}
.poi-nombre {
  font-family: 'Playfair Display', serif;
  font-size: 1.06rem; font-weight: 700;
  color: var(--ink); line-height: 1.25;
}
.poi-ubicacion { font-size: .78rem; color: var(--muted); font-style: italic; }
.poi-desc {
  font-size: .8rem; color: #4a6457; line-height: 1.55; flex: 1;
  display: -webkit-box; -webkit-line-clamp: 3;
  -webkit-box-orient: vertical; overflow: hidden;
}
.poi-stats {
  display: flex; gap: .6rem; margin-top: .4rem; flex-wrap: wrap; align-items: center;
}
.poi-stat {
  display: flex; align-items: center; gap: .22rem;
  font-family: 'Oswald', sans-serif;
  font-size: .74rem; font-weight: 600; color: var(--muted);
}
.poi-stat strong { color: var(--ink); }
.poi-stat--main strong { color: var(--forest); font-size: .82rem; }
.poi-ruta {
  display: inline-block;
  font-family: 'Oswald', sans-serif;
  font-size: .67rem; letter-spacing: 1px; text-transform: uppercase;
  color: var(--forest2); background: var(--aged);
  padding: .18rem .5rem; border-radius: 4px;
  margin-top: .2rem; width: fit-content;
}

/* ── Sin datos ────────────────────────────────────────────────────────────── */
.empty-state {
  text-align: center; padding: 3rem 1rem;
  color: var(--muted); font-style: italic;
}
.empty-state .e-ico { font-size: 2.5rem; margin-bottom: .5rem; }

/* ── Nota de relleno ──────────────────────────────────────────────────────── */
.fill-note {
  font-size: .76rem; color: var(--muted); font-style: italic;
  margin-bottom: .8rem; padding-left: .2rem;
}

/* ── Footer ───────────────────────────────────────────────────────────────── */
.page-footer {
  text-align: center; padding: 2rem 1rem 3rem;
  font-size: .8rem; color: var(--muted); font-style: italic;
  border-top: 1px solid var(--card-br);
}
.page-footer a { color: var(--forest2); text-decoration: none; }
.page-footer a:hover { text-decoration: underline; }

/* ── Responsive ───────────────────────────────────────────────────────────── */
@media (max-width: 768px) {
  body { padding-top: 58px; }
  .hero { padding: 2.5rem 1rem 2rem; }
  .poi-grid { grid-template-columns: 1fr 1fr; gap: .85rem; }
  .section-desc { display: none; }
}
@media (max-width: 480px) {
  .topbar-logo { height: 60px; }
  .poi-grid { grid-template-columns: 1fr; }
}
</style>
</head>
<body>

<!-- NAV -->
<nav>
  <div class="nav-logo"><a href="/"><img src="/logo.png" alt="TrotaRoad"></a></div>
  <div class="nav-links">
    <a href="/" class="nav-link">Inicio</a>
    <a href="/rutas.php" class="nav-link">Rutas</a>
    <a href="/explorar.php" class="nav-link">POIs</a>
    <a href="/trending.php" class="nav-link active">Trending</a>
  </div>
  <div class="nav-right">
    <button class="nav-btn" id="nav-entrar-btn" onclick="requireLogin()">Entrar</button>
    <div class="nav-user" id="nav-user" style="display:none">
      <div class="nav-avatar" id="nav-avatar" onclick="location.href='/perfil'" style="cursor:pointer">A</div>
      <span class="nav-uname" id="nav-uname" onclick="location.href='/perfil'" style="cursor:pointer">Yo</span>
      <button onclick="doLogout()" title="Cerrar sesión" style="background:none;border:none;color:rgba(255,255,255,0.4);cursor:pointer;font-size:.75rem;padding:.2rem .3rem;transition:color .2s" onmouseover="this.style.color='rgba(255,255,255,.8)'" onmouseout="this.style.color='rgba(255,255,255,.4)'">✕</button>
    </div>
  </div>
</nav>

<!-- ── Hero ─────────────────────────────────────────────────────────────── -->
<section class="hero">
  <div class="hero-eyebrow">TrotaRoad · Puntos de interés</div>
  <h1 class="hero-title">🔥 Trending del mes</h1>
  <p class="hero-sub">Los lugares más visitados, más queridos y mejor valorados por los viajeros de las carreteras nacionales</p>
  <div class="hero-mes"><?= htmlspecialchars($mesLabel) ?></div>
</section>

<!-- ── Contenido ────────────────────────────────────────────────────────── -->
<div class="page-wrap">

<?php if (!$pdo): ?>
<div class="empty-state">
  <div class="e-ico">⚡</div>
  <p>No se pudo conectar con la base de datos. Inténtalo en unos momentos.</p>
</div>
<?php else: ?>

<!-- ══════════════════════════════════════════════════════════════════════
     SECCIÓN 1 · MÁS VISTOS
     ══════════════════════════════════════════════════════════════════════ -->
<section class="section">
  <div class="section-head">
    <div class="section-icon" style="background:#e0f2fe">👁️</div>
    <h2 class="section-title">Más vistos</h2>
    <span class="section-desc">Vistas únicas del mes</span>
  </div>
  <?php if (empty($secVistos)): ?>
  <div class="empty-state"><div class="e-ico">📭</div><p>Sin datos de este mes aún.</p></div>
  <?php else: ?>
  <?php
    $hayRelleno = !empty(array_filter($secVistos, fn($p) => !empty($p['_relleno'])));
    if ($hayRelleno): ?>
  <p class="fill-note">Los últimos puestos se completan con patrocinados destacados y descubrimientos aleatorios.</p>
  <?php endif; ?>
  <div class="poi-grid">
    <?php foreach ($secVistos as $rank => $poi): ?>
      <?php poiCard($rank, $poi, 'm_visto', 'vistas', '👁️'); ?>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<!-- ══════════════════════════════════════════════════════════════════════
     SECCIÓN 2 · MÁS GUARDADOS
     ══════════════════════════════════════════════════════════════════════ -->
<section class="section">
  <div class="section-head">
    <div class="section-icon" style="background:#fce7f3">❤️</div>
    <h2 class="section-title">Más guardados</h2>
    <span class="section-desc">Añadidos a favoritos este mes</span>
  </div>
  <?php if (empty($secGuardados)): ?>
  <div class="empty-state"><div class="e-ico">📭</div><p>Sin datos de este mes aún.</p></div>
  <?php else: ?>
  <?php
    $hayRelleno = !empty(array_filter($secGuardados, fn($p) => !empty($p['_relleno'])));
    if ($hayRelleno): ?>
  <p class="fill-note">Los últimos puestos se completan con patrocinados destacados y descubrimientos aleatorios.</p>
  <?php endif; ?>
  <div class="poi-grid">
    <?php foreach ($secGuardados as $rank => $poi): ?>
      <?php poiCard($rank, $poi, 'm_favoritos', 'guardados', '❤️'); ?>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<!-- ══════════════════════════════════════════════════════════════════════
     SECCIÓN 3 · MEJOR PUNTUADOS
     ══════════════════════════════════════════════════════════════════════ -->
<section class="section">
  <div class="section-head">
    <div class="section-icon" style="background:#fef3c7">⭐</div>
    <h2 class="section-title">Mejor puntuados</h2>
    <span class="section-desc">Valoración media · estrellas del editor</span>
  </div>
  <?php if (empty($secPuntuados)): ?>
  <div class="empty-state"><div class="e-ico">📭</div><p>Sin datos disponibles aún.</p></div>
  <?php else: ?>
  <?php
    $hayRelleno = !empty(array_filter($secPuntuados, fn($p) => !empty($p['_relleno'])));
    if ($hayRelleno): ?>
  <p class="fill-note">Los últimos puestos se completan con patrocinados destacados y descubrimientos aleatorios.</p>
  <?php endif; ?>
  <div class="poi-grid">
    <?php foreach ($secPuntuados as $rank => $poi): ?>
      <?php poiCard($rank, $poi, 'm_puntuacion', 'puntos', '⭐'); ?>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<?php endif; /* /if pdo */ ?>

</div><!-- /page-wrap -->

<footer class="page-footer">
  <p>Actualizado mensualmente &middot; <a href="/">TrotaRoad</a> — Guías gratuitas por las carreteras nacionales de España</p>
</footer>

<script>
let _loggedIn = false;
(function(){
  const t = localStorage.getItem('tr_session');
  if (!t || t === 'demo') return;
  _loggedIn = true;
  fetch('/api/auth/session.php?token='+encodeURIComponent(t),{headers:{'Authorization':'Bearer '+t}})
    .then(r=>r.json()).then(d=>{
      if (!d.ok){_loggedIn=false;return;}
      const u=d.user||d.usuario;if(!u)return;
      document.getElementById('nav-entrar-btn').style.display='none';
      const nu=document.getElementById('nav-user');if(nu)nu.style.display='flex';
      const na=document.getElementById('nav-avatar');
      if(na){const f=u.nombre||u.name||'U';na.textContent=f.charAt(0).toUpperCase();if(u.foto)na.innerHTML=`<img src="${u.foto}" alt="">`;}
      const nn=document.getElementById('nav-uname');
      if(nn)nn.textContent=(u.nombre||u.name||'').split(' ')[0];
    }).catch(()=>{});
})();
function requireLogin(){location.href='/';}
function doLogout(){const t=localStorage.getItem('tr_session');if(t)fetch('/api/auth/logout.php',{method:'POST',headers:{'Authorization':'Bearer '+t}}).catch(()=>{});localStorage.removeItem('tr_session');location.reload();}
</script>

</body>
</html>
