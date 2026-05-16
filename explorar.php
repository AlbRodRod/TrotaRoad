<?php
/**
 * TrotaRoad — Explorar puntos de interés
 * Filtro por ruta o localidad · Visor de cards con fotos
 */

define('DB_HOST', 'PMYSQL126.dns-servicio.com');
define('DB_NAME', '8542231_trotaroad');
define('DB_USER', 'trotaroad-adm');
define('DB_PASS', 'ViajarEsVivir*1971Vs');

header("Cache-Control: no-store, no-cache, must-revalidate");

// ── Parámetros de filtro ────────────────────────────────────────────────────
$filtroRuta      = trim($_GET['ruta']      ?? '');
$filtroLocalidad = trim($_GET['localidad'] ?? '');
$filtroTipoRaw   = trim($_GET['tipo']      ?? '');
// Múltiples tipos separados por coma
$filtroTipos     = array_values(array_filter(array_map('trim', explode(',', $filtroTipoRaw))));

// ── Conexión BD ─────────────────────────────────────────────────────────────
$pdo = null;
try {
    $pdo = new PDO(
        'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]
    );
} catch(Exception $e) {}

// ── Rutas disponibles (para el select) ──────────────────────────────────────
$rutas = [];
if ($pdo) {
    try {
        $sr = $pdo->query(
            "SELECT DISTINCT r.slug, r.nombre FROM rutas r
             INNER JOIN pois p ON (p.ruta_slug = r.slug OR EXISTS (
                SELECT 1 FROM poi_rutas pr WHERE pr.poi_id=p.id AND pr.ruta_slug=r.slug
             ))
             WHERE r.activa=1 AND p.activo=1
             ORDER BY r.nombre"
        );
        $rutas = $sr->fetchAll();
    } catch(Exception $e) {}
}

// ── Tipos disponibles en BD (para chips de filtro) ──────────────────────────
$tiposDisponibles = [];
$TIPOS_META = [
    'restaurante'  => ['label'=>'Restaurante',      'bg'=>'#fff7ed','c'=>'#c2410c','svg'=>'<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3zm0 0v7"/>'],
    'hotel'        => ['label'=>'Alojamiento',       'bg'=>'#eff6ff','c'=>'#1d4ed8','svg'=>'<path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/>'],
    'mirador'      => ['label'=>'Mirador',           'bg'=>'#dcfce7','c'=>'#15803d','svg'=>'<circle cx="12" cy="12" r="2"/><path d="M12 19c-4 0-7.333-1.333-9-4 1.667-2.667 5-4 9-4s7.333 1.333 9 4c-1.667 2.667-5 4-9 4z"/><path d="M3 8c1.667-2.667 5-4 9-4"/>'],
    'naturaleza'   => ['label'=>'Naturaleza',        'bg'=>'#dcfce7','c'=>'#166534','svg'=>'<path d="M17 8c0 5-5 9-5 9s-5-4-5-9a5 5 0 0 1 10 0z"/><path d="M12 17v5"/><path d="M8 22h8"/>'],
    'monumento'    => ['label'=>'Monumento',         'bg'=>'#faf5ff','c'=>'#7c3aed','svg'=>'<line x1="3" y1="22" x2="21" y2="22"/><line x1="6" y1="18" x2="6" y2="11"/><line x1="10" y1="18" x2="10" y2="11"/><line x1="14" y1="18" x2="14" y2="11"/><line x1="18" y1="18" x2="18" y2="11"/><polygon points="12 2 20 7 4 7"/>'],
    'patrimonio'   => ['label'=>'Patrimonio',        'bg'=>'#fffbeb','c'=>'#b45309','svg'=>'<path d="M3 22V8l9-6 9 6v14"/><path d="M9 22V12h6v10"/><path d="M3 8h18"/>'],
    'fotografia'   => ['label'=>'Fotografía',        'bg'=>'#fdf4ff','c'=>'#9333ea','svg'=>'<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/>'],
    'pueblo'       => ['label'=>'Pueblo',            'bg'=>'#fff1f2','c'=>'#be123c','svg'=>'<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>'],
    'aventura'     => ['label'=>'Aventura',          'bg'=>'#f0f9ff','c'=>'#0369a1','svg'=>'<path d="M3 17l4-8 4 4 3-5 4 9"/><path d="M3 21h18"/>'],
    'cultura'      => ['label'=>'Cultura',           'bg'=>'#fef3c7','c'=>'#92400e','svg'=>'<circle cx="13.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="10.5" r="2.5"/><circle cx="8.5" cy="7.5" r="2.5"/><circle cx="6.5" cy="12.5" r="2.5"/><path d="M12 20v-8.5"/><path d="M9.5 14.5c1.5-2 4.5-2 5 .5"/>'],
    'actividad'    => ['label'=>'Actividad',         'bg'=>'#e0f2fe','c'=>'#0369a1','svg'=>'<path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/>'],
    'punto_interes'=> ['label'=>'Punto de interés',  'bg'=>'#f1f5f9','c'=>'#475569','svg'=>'<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>'],
];
if ($pdo) {
    try {
        $st = $pdo->query("SELECT DISTINCT tipo FROM pois WHERE activo=1 AND verificacion IN ('online','fisica') AND tipo IS NOT NULL AND tipo != '' ORDER BY tipo");
        foreach ($st->fetchAll() as $row) {
            // tipo puede ser coma-separado; expandir
            foreach (array_map('trim', explode(',', $row['tipo'])) as $t) {
                if ($t && !in_array($t, $tiposDisponibles)) $tiposDisponibles[] = $t;
            }
        }
    } catch(Exception $e) {}
}
// Ordenar según el mapa canónico
usort($tiposDisponibles, fn($a,$b) => (array_search($a, array_keys($TIPOS_META)) ?: 99) <=> (array_search($b, array_keys($TIPOS_META)) ?: 99));

// ── Query de POIs ────────────────────────────────────────────────────────────
$pois = [];
if ($pdo) {
    try {
        $where  = ["p.activo = 1", "p.verificacion IN ('online','fisica')"];
        $params = [];

        if ($filtroRuta) {
            $where[]  = "p.ruta_slug = ?";
            $params[] = $filtroRuta;
        }
        if ($filtroLocalidad) {
            $where[]  = "(p.poblacion LIKE ? OR p.provincia LIKE ?)";
            $params[] = '%'.$filtroLocalidad.'%';
            $params[] = '%'.$filtroLocalidad.'%';
        }
        if (!empty($filtroTipos)) {
            $orParts = array_fill(0, count($filtroTipos), "FIND_IN_SET(?, REPLACE(p.tipo, ' ', '')) > 0");
            $where[] = '(' . implode(' OR ', $orParts) . ')';
            foreach ($filtroTipos as $ft) $params[] = $ft;
        }

        $sql = "SELECT p.id, p.nombre, p.tipo, p.subtipo, p.descripcion, p.imagen_url,
                       p.poblacion, p.provincia, p.ruta_slug, p.lat, p.lng,
                       p.patrocinado, p.nivel_patrocinio,
                       COALESCE(p.estrellas,3) AS estrellas
                FROM pois p
                WHERE " . implode(' AND ', $where) . "
                ORDER BY p.favorito_admin DESC, p.estrellas DESC, p.nombre ASC
                LIMIT 150";

        $sp = $pdo->prepare($sql);
        $sp->execute($params);
        $pois = $sp->fetchAll();
    } catch(Exception $e) {}
}

// ── Imágenes adicionales (poi_imagenes) ──────────────────────────────────────
$fotosExtra = [];
if ($pdo && $pois) {
    try {
        $ids   = implode(',', array_map(fn($p) => intval($p['id']), $pois));
        $simg  = $pdo->query(
            "SELECT poi_id, url FROM poi_imagenes WHERE poi_id IN ($ids) ORDER BY poi_id, orden, id"
        );
        foreach ($simg->fetchAll() as $row) {
            $fotosExtra[$row['poi_id']][] = $row['url'];
        }
    } catch(Exception $e) {}
}

// ── Construir estructura final (poi + fotos) ─────────────────────────────────
$poisData = [];
foreach ($pois as $p) {
    $fotos = $fotosExtra[$p['id']] ?? [];
    if (!in_array($p['imagen_url'], $fotos) && $p['imagen_url']) {
        array_unshift($fotos, $p['imagen_url']);
    }
    if (empty($fotos) && $p['imagen_url']) {
        $fotos = [$p['imagen_url']];
    }
    $p['fotos'] = $fotos;
    $poisData[] = $p;
}

$totalPois   = count($poisData);
$jsonPois    = json_encode($poisData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$jsonRutas   = json_encode($rutas,    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
<title>Explorar puntos de interés — TrotaRoad</title>
<meta name="description" content="Descubre los puntos de interés de las rutas TrotaRoad. Filtra por ruta o localidad.">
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
  --border:    #c8ddd2;
  --card-br:   #d4e6da;
  --teal:      #5bbcd6;
}

body {
  background: var(--parchment);
  color: var(--ink);
  font-family: 'Libre Baskerville', Georgia, serif;
  height: 100dvh;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  padding-top: 80px;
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
  body { padding-top:58px; }
}

/* ── LAYOUT ──────────────────────────────────────────────────────────── */
.explorar-layout {
  display: flex; flex: 1; min-height: 0; overflow: hidden;
}

/* ── SIDEBAR ─────────────────────────────────────────────────────────── */
.explorar-sidebar {
  width: 280px; flex-shrink: 0;
  background: var(--cream);
  border-right: 1px solid var(--border);
  display: flex; flex-direction: column;
  overflow: hidden;
  transition: width 0.28s cubic-bezier(.4,0,.2,1);
  position: relative;
}
.explorar-sidebar.collapsed {
  width: 0; border-right: none; overflow: hidden;
}
/* Pestaña toggle pegada al borde derecho del sidebar */
.sidebar-toggle-tab {
  position: absolute; top: 50%; right: -18px; transform: translateY(-50%);
  z-index: 30; width: 18px; height: 48px;
  background: var(--forest); border-radius: 0 6px 6px 0;
  display: flex; align-items: center; justify-content: center;
  cursor: pointer; color: #d8ede1; font-size: 0.7rem;
  box-shadow: 2px 0 8px rgba(0,0,0,0.18);
  transition: background 0.15s;
  border: none;
}
.sidebar-toggle-tab:hover { background: var(--forest2); }
/* Cuando está colapsado, la pestaña queda visible en el borde izquierdo del main */
.explorar-sidebar.collapsed .sidebar-toggle-tab {
  right: -18px;
}

.filtros-panel {
  padding: 1rem;
  border-bottom: 1px solid var(--border);
  flex-shrink: 0;
}
.filtros-titulo {
  font-family: 'Oswald', sans-serif; font-size: 0.6rem;
  letter-spacing: 2.5px; text-transform: uppercase;
  color: var(--muted); margin-bottom: 0.75rem;
}
.filtro-group { margin-bottom: 0.65rem; }
.filtro-label {
  font-size: 0.65rem; color: var(--muted); margin-bottom: 0.3rem; display: block;
  font-family: 'Oswald', sans-serif; letter-spacing: 1px; text-transform: uppercase;
}
.filtro-select, .filtro-input {
  width: 100%; padding: 0.45rem 0.6rem;
  border: 1px solid var(--border); border-radius: 4px;
  background: #fff; color: var(--ink); font-size: 0.78rem;
  font-family: 'Libre Baskerville', serif;
}
.filtro-select:focus, .filtro-input:focus {
  outline: none; border-color: var(--forest);
}
.tipo-chips {
  display: flex; flex-wrap: wrap; gap: 0.3rem; margin-top: 0.4rem;
}
.tipo-chip {
  font-size: 0.63rem; padding: 0.2rem 0.5rem;
  border: 1px solid var(--border); border-radius: 12px;
  background: #fff; color: var(--muted); cursor: pointer;
  font-family: 'Oswald', sans-serif; letter-spacing: 0.5px;
  transition: all 0.15s;
}
.tipo-chip.active { background: var(--forest); color: #d8ede1; border-color: var(--forest); }
.filtro-btn {
  width: 100%; margin-top: 0.65rem; padding: 0.5rem;
  background: var(--forest); color: #d8ede1;
  border: none; border-radius: 4px; cursor: pointer;
  font-family: 'Oswald', sans-serif; font-size: 0.72rem;
  letter-spacing: 2px; text-transform: uppercase;
  transition: background 0.15s;
}
.filtro-btn:hover { background: var(--forest2); }

/* ── MINI-LISTA lateral ───────────────────────────────────────────────── */
.poi-minilist {
  flex: 1; overflow-y: auto; padding: 0.5rem;
}
.poi-mini-item {
  display: flex; align-items: center; gap: 0.6rem;
  padding: 0.5rem; border-radius: 6px; cursor: pointer;
  transition: background 0.12s; margin-bottom: 2px;
}
.poi-mini-item:hover { background: var(--aged); }
.poi-mini-item.active { background: var(--aged); border-left: 3px solid var(--forest); }
.poi-mini-thumb {
  width: 42px; height: 42px; border-radius: 4px;
  object-fit: cover; flex-shrink: 0; background: var(--aged);
  display: flex; align-items: center; justify-content: center;
  font-size: 1.2rem;
}
.poi-mini-info { flex: 1; min-width: 0; }
.poi-mini-nombre {
  font-size: 0.74rem; font-weight: 700; color: var(--ink);
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.poi-mini-sub {
  font-size: 0.63rem; color: var(--muted); margin-top: 1px;
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.poi-mini-empty {
  text-align: center; padding: 2rem 1rem;
  font-size: 0.78rem; color: var(--muted);
}

/* ── MAIN VIEWER ─────────────────────────────────────────────────────── */
.explorar-main {
  flex: 1; min-width: 0;
  display: flex; flex-direction: column;
  overflow: hidden; position: relative;
}

/* Estado vacío / bienvenida */
.explorar-welcome {
  flex: 1; display: flex; flex-direction: column;
  align-items: center; justify-content: center;
  gap: 0.75rem; color: var(--muted); text-align: center; padding: 2rem;
}
.explorar-welcome .welcome-ico { font-size: 3rem; }
.explorar-welcome h2 {
  font-family: 'Oswald', sans-serif; font-size: 1.1rem;
  letter-spacing: 2px; text-transform: uppercase; color: var(--forest);
}
.explorar-welcome p { font-size: 0.82rem; max-width: 320px; line-height: 1.6; }

/* VIEWER de cards */
.poi-viewer {
  flex: 1; position: relative; overflow: hidden;
  user-select: none;
}

/* Cada card = pantalla completa dentro del viewer */
.poi-card-wrap {
  position: absolute; inset: 0;
  transition: transform 0.35s cubic-bezier(.4,0,.2,1), opacity 0.25s;
  pointer-events: none;
}
.poi-card-wrap.current  { transform: translateY(0);    opacity: 1; pointer-events: auto; }
.poi-card-wrap.prev     { transform: translateY(-100%); opacity: 0; }
.poi-card-wrap.next     { transform: translateY(100%);  opacity: 0; }
.poi-card-wrap.hidden   { display: none; }

/* La card en sí */
.poi-card {
  width: 100%; height: 100%;
  position: relative; overflow: hidden;
  background: #111;
}

/* Fotos deslizantes dentro de la card (eje X) */
.poi-photos-track {
  display: flex; height: 100%;
  transition: transform 0.3s cubic-bezier(.4,0,.2,1);
  will-change: transform;
}
.poi-photo-slide {
  min-width: 100%; height: 100%; position: relative; flex-shrink: 0;
}
.poi-photo-slide img {
  width: 100%; height: 100%; object-fit: cover; display: block;
}
.poi-photo-placeholder {
  width: 100%; height: 100%; display: flex; align-items: center;
  justify-content: center; font-size: 5rem;
  background: linear-gradient(135deg, var(--forest), var(--forest2));
}

/* Overlay glassmorfismo */
.poi-card-overlay {
  position: absolute; bottom: 0; left: 0; right: 0;
  background: rgba(8,22,15,0.15);
  backdrop-filter: blur(10px) saturate(1.2);
  -webkit-backdrop-filter: blur(10px) saturate(1.2);
  border-top: 1px solid rgba(255,255,255,0.08);
  border-radius: 0;
  padding: 1rem 1.2rem 1.1rem;
  pointer-events: none;
}
.poi-card-tipo {
  display: inline-flex; align-items: center; gap: 4px;
  font-family: 'Oswald', sans-serif;
  font-size: 0.6rem; letter-spacing: 1.8px; text-transform: uppercase;
  padding: 0.22rem 0.55rem; border-radius: 10px;
  margin-bottom: 0.55rem; pointer-events: none;
}
.poi-card-tipo svg { flex-shrink: 0; }
.poi-card-nombre {
  font-family: 'Playfair Display', serif; font-size: 1.35rem;
  font-weight: 700; color: #fff; line-height: 1.2;
  margin-bottom: 0.45rem;
}
.poi-card-desc {
  font-size: 0.8rem; color: rgba(255,255,255,0.88);
  line-height: 1.5; max-height: 4.2em; overflow: hidden;
}
.poi-card-ubi {
  margin-top: 0.45rem; font-family: 'Oswald', sans-serif;
  font-size: 0.65rem; color: rgba(255,255,255,0.82);
  letter-spacing: 0.8px; text-transform: uppercase;
  display: flex; align-items: center; gap: 4px;
}

/* Botón estrella (favorito) */
.poi-star-btn {
  position: absolute; top: 0.85rem; right: 0.75rem;
  z-index: 10; width: 36px; height: 36px; border-radius: 50%;
  background: rgba(0,0,0,0.35); border: none; cursor: pointer;
  display: flex; align-items: center; justify-content: center;
  backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px);
  transition: background 0.2s, transform 0.15s;
  pointer-events: auto;
}
.poi-star-btn:hover { background: rgba(0,0,0,0.55); transform: scale(1.1); }
.poi-star-btn svg { transition: fill 0.2s, stroke 0.2s; }
.poi-star-btn.starred svg { fill: #f59e0b; stroke: #f59e0b; }

/* Dots de fotos (arriba) */
.photo-dots {
  position: absolute; top: 0.8rem; left: 50%; transform: translateX(-50%);
  display: flex; gap: 5px; pointer-events: none;
}
.photo-dot {
  width: 28px; height: 3px; border-radius: 2px;
  background: rgba(255,255,255,0.35);
  transition: background 0.2s;
}
.photo-dot.active { background: #fff; }

/* Nav arrows (desktop) */
.card-nav {
  position: absolute; top: 50%; transform: translateY(-50%);
  display: flex; flex-direction: column; gap: 0.5rem;
  right: 1rem; z-index: 10;
}
.card-nav-btn {
  width: 38px; height: 38px; border-radius: 50%;
  background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.3);
  color: #fff; font-size: 1.1rem; cursor: pointer;
  display: flex; align-items: center; justify-content: center;
  backdrop-filter: blur(4px);
  transition: background 0.15s;
}
.card-nav-btn:hover { background: rgba(255,255,255,0.3); }
.card-nav-btn:disabled { opacity: 0.2; cursor: default; }

/* Contador posición */
.poi-position-badge {
  position: absolute; top: 0.75rem; left: 0.75rem;
  font-family: 'Oswald', sans-serif; font-size: 0.65rem;
  letter-spacing: 1.5px; color: rgba(255,255,255,0.7);
  background: rgba(0,0,0,0.35); border-radius: 10px;
  padding: 0.2rem 0.55rem; backdrop-filter: blur(4px);
  z-index: 5;
}

/* Indicador deslizar (móvil) */
.swipe-hint {
  position: absolute; bottom: 5rem; left: 50%; transform: translateX(-50%);
  font-family: 'Oswald', sans-serif; font-size: 0.6rem;
  letter-spacing: 1.5px; color: rgba(255,255,255,0.45);
  text-align: center; pointer-events: none;
  animation: hintFade 3s ease forwards;
}
@keyframes hintFade { 0%{opacity:1} 70%{opacity:1} 100%{opacity:0} }

/* ── MÓVIL ───────────────────────────────────────────────────────────── */
@media (max-width: 767px) {
  body { overflow: hidden; }

  .explorar-sidebar { display: none; }

  .explorar-main { width: 100%; }

  /* Filtros en top (colapsables) */
  .mobile-filtros {
    display: flex; align-items: center; gap: 0.5rem;
    padding: 0.5rem 0.75rem;
    background: rgba(15,30,24,0.85);
    backdrop-filter: blur(8px);
    position: absolute; top: 0; left: 0; right: 0; z-index: 20;
    border-bottom: 1px solid rgba(255,255,255,0.1);
  }
  .mobile-filtros select, .mobile-filtros input {
    flex: 1; padding: 0.35rem 0.5rem;
    background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.2);
    color: #fff; border-radius: 4px; font-size: 0.72rem;
    font-family: 'Libre Baskerville', serif;
  }
  .mobile-filtros select option { background: var(--forest); }
  .mobile-filtros input::placeholder { color: rgba(255,255,255,0.45); }
  .mobile-filtros .mf-btn {
    padding: 0.35rem 0.65rem; border-radius: 4px;
    background: var(--rust); border: none; color: #fff;
    font-family: 'Oswald', sans-serif; font-size: 0.7rem;
    letter-spacing: 1px; cursor: pointer; flex-shrink: 0;
  }
  .card-nav { display: none; }
  .poi-card-nombre { font-size: 1.3rem; }

  .topbar-title { display: none; }
}

@media (min-width: 768px) {
  .mobile-filtros { display: none; }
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
    <a href="/explorar.php" class="nav-link active">POIs</a>
    <a href="/trending.php" class="nav-link">Trending</a>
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

<div class="explorar-layout">

  <!-- SIDEBAR desktop -->
  <aside class="explorar-sidebar" id="explorar-sidebar">
    <button class="sidebar-toggle-tab" id="sidebar-tab" onclick="toggleSidebar()" title="Colapsar panel">‹</button>
    <div class="filtros-panel">
      <div class="filtros-titulo">Filtros</div>
      <form id="filtro-form" method="get" action="/explorar.php">

        <div class="filtro-group">
          <label class="filtro-label">Ruta</label>
          <select name="ruta" class="filtro-select" id="fs-ruta" onchange="submitFiltro()">
            <option value="">Todas las rutas</option>
            <?php foreach ($rutas as $r): ?>
            <option value="<?= htmlspecialchars($r['slug']) ?>"
              <?= $filtroRuta === $r['slug'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($r['nombre'] ?: strtoupper($r['slug'])) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filtro-group">
          <label class="filtro-label">Localidad</label>
          <input type="text" name="localidad" class="filtro-input" id="fs-localidad"
                 placeholder="Escribe una localidad…"
                 value="<?= htmlspecialchars($filtroLocalidad) ?>">
        </div>

        <?php if (!empty($tiposDisponibles)): ?>
        <div class="filtro-group">
          <label class="filtro-label">Tipo</label>
          <div class="tipo-chips" id="tipo-chips">
            <?php foreach ($tiposDisponibles as $val):
              $tm = $TIPOS_META[$val] ?? ['label'=>ucfirst($val),'bg'=>'#f1f5f9','c'=>'#475569','svg'=>''];
              $ico = $tm['svg']
                ? '<svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">'.$tm['svg'].'</svg>'
                : '';
            ?>
            <?php $isActive = in_array($val, $filtroTipos, true); ?>
            <button type="button"
                    class="tipo-chip <?= $isActive ? 'active' : '' ?>"
                    data-tipo="<?= htmlspecialchars($val) ?>"
                    style="<?= $isActive ? 'background:'.htmlspecialchars($tm['c']).';color:#fff;border-color:'.htmlspecialchars($tm['c']) : '' ?>"
                    onclick="toggleTipo(this,'<?= htmlspecialchars($tm['bg']) ?>','<?= htmlspecialchars($tm['c']) ?>')">
              <?= $ico ?><?= htmlspecialchars($tm['label']) ?>
            </button>
            <?php endforeach; ?>
          </div>
          <input type="hidden" name="tipo" id="fs-tipo" value="<?= htmlspecialchars($filtroTipoRaw) ?>">
        </div>
        <?php endif; ?>

        <button type="submit" class="filtro-btn">Aplicar</button>
      </form>
    </div>

    <!-- Mini-lista de POIs -->
    <div class="poi-minilist" id="poi-minilist">
      <?php if (empty($poisData)): ?>
      <div class="poi-mini-empty">
        <?php if ($filtroRuta || $filtroLocalidad || !empty($filtroTipos)): ?>
        Sin resultados para estos filtros.<br>Prueba a cambiar los criterios.
        <?php else: ?>
        Selecciona un filtro para explorar puntos de interés.
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </aside>

  <!-- MAIN VIEWER -->
  <main class="explorar-main">

    <!-- Filtros en móvil (overlay encima del viewer) -->
    <div class="mobile-filtros" id="mobile-filtros">
      <select id="mf-ruta" onchange="applyMobileFiltro()">
        <option value="">Todas las rutas</option>
        <?php foreach ($rutas as $r): ?>
        <option value="<?= htmlspecialchars($r['slug']) ?>"
          <?= $filtroRuta === $r['slug'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($r['nombre'] ?: strtoupper($r['slug'])) ?>
        </option>
        <?php endforeach; ?>
      </select>
      <input type="text" id="mf-localidad" placeholder="Localidad…"
             value="<?= htmlspecialchars($filtroLocalidad) ?>">
      <button class="mf-btn" onclick="applyMobileFiltro()">↗</button>
    </div>

    <?php if (empty($poisData)): ?>
    <!-- Estado bienvenida -->
    <div class="explorar-welcome">
      <div class="welcome-ico">🗺️</div>
      <h2>Explorar puntos de interés</h2>
      <p>Elige una ruta o escribe una localidad para descubrir los puntos de interés disponibles.</p>
    </div>
    <?php else: ?>
    <!-- VIEWER -->
    <div class="poi-viewer" id="poi-viewer">

      <!-- Card nav (desktop) -->
      <div class="card-nav">
        <button class="card-nav-btn" id="btn-prev" onclick="goToPoi(-1)" title="Anterior">▲</button>
        <button class="card-nav-btn" id="btn-next" onclick="goToPoi(1)"  title="Siguiente">▼</button>
      </div>

      <!-- Cards (máximo 5 renderizadas, resto son placeholders) -->
      <div id="cards-container"></div>
    </div>
    <?php endif; ?>

  </main>
</div>

<script>
// ── Datos ──────────────────────────────────────────────────────────────────
const POIS  = <?= $jsonPois ?>;
const RUTAS = <?= $jsonRutas ?>;

const TIPOS_FRONT = {
  restaurante:   { bg:'#fff7ed', c:'#c2410c', label:'Restaurante',      svg:'<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3zm0 0v7"/>' },
  hotel:         { bg:'#eff6ff', c:'#1d4ed8', label:'Alojamiento',      svg:'<path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/>' },
  actividad:     { bg:'#e0f2fe', c:'#0369a1', label:'Actividad',        svg:'<path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/>' },
  punto_interes: { bg:'#f9fafb', c:'#4b5563', label:'Punto de interés', svg:'<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>' },
  mirador:       { bg:'#dcfce7', c:'#15803d', label:'Mirador',          svg:'<circle cx="12" cy="12" r="2"/><path d="M12 19c-4 0-7.333-1.333-9-4 1.667-2.667 5-4 9-4s7.333 1.333 9 4c-1.667 2.667-5 4-9 4z"/><path d="M3 8c1.667-2.667 5-4 9-4"/>' },
  naturaleza:    { bg:'#dcfce7', c:'#166534', label:'Naturaleza',       svg:'<path d="M17 8c0 5-5 9-5 9s-5-4-5-9a5 5 0 0 1 10 0z"/><path d="M12 17v5"/><path d="M8 22h8"/>' },
  monumento:     { bg:'#faf5ff', c:'#7c3aed', label:'Monumento',        svg:'<line x1="3" y1="22" x2="21" y2="22"/><line x1="6" y1="18" x2="6" y2="11"/><line x1="10" y1="18" x2="10" y2="11"/><line x1="14" y1="18" x2="14" y2="11"/><line x1="18" y1="18" x2="18" y2="11"/><polygon points="12 2 20 7 4 7"/>' },
  patrimonio:    { bg:'#fffbeb', c:'#b45309', label:'Patrimonio',       svg:'<path d="M3 22V8l9-6 9 6v14"/><path d="M9 22V12h6v10"/><path d="M3 8h18"/>' },
  fotografia:    { bg:'#fdf4ff', c:'#9333ea', label:'Fotografía',       svg:'<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/>' },
  pueblo:        { bg:'#fff1f2', c:'#be123c', label:'Pueblo',           svg:'<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>' },
  aventura:      { bg:'#f0f9ff', c:'#0369a1', label:'Aventura',         svg:'<path d="M3 17l4-8 4 4 3-5 4 9"/><path d="M3 21h18"/>' },
  cultura:       { bg:'#fef3c7', c:'#92400e', label:'Cultura',          svg:'<circle cx="13.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="10.5" r="2.5"/><circle cx="8.5" cy="7.5" r="2.5"/><circle cx="6.5" cy="12.5" r="2.5"/><path d="M12 20v-8.5"/><path d="M9.5 14.5c1.5-2 4.5-2 5 .5"/>' },
  camping:       { bg:'#f0fdf4', c:'#166534', label:'Camping',          svg:'<path d="M3.5 21 12 3l8.5 18"/><path d="M3.5 21h17"/><path d="M8.5 13.5 12 7l3.5 6.5"/>' },
};

const PLACEHOLDERS = ['🏔','🌿','⛪','🏘','🎭','📷','🗺️','🌊','⛺','🏛'];

let currentIdx  = 0;
let currentPhotoIdx = {};  // poi index → foto index
let swipeHintShown = false;

// ── Render mini-lista ────────────────────────────────────────────────────────
function renderMiniList() {
  const el = document.getElementById('poi-minilist');
  if (!el) return;
  if (!POIS.length) { el.innerHTML = '<div class="poi-mini-empty">Sin resultados.</div>'; return; }
  el.innerHTML = POIS.map((p, i) => {
    const tipo = TIPOS_FRONT[p.tipo] || { bg:'#f9fafb', c:'#666', label: p.tipo||'' };
    const thumb = p.fotos && p.fotos.length
      ? `<img class="poi-mini-thumb" src="${esc(p.fotos[0])}" alt="" loading="lazy" decoding="async" width="42" height="42">`
      : `<div class="poi-mini-thumb">${PLACEHOLDERS[p.id % 10]}</div>`;
    const ubi = [p.poblacion, p.provincia].filter(Boolean).join(', ');
    return `<div class="poi-mini-item${i===currentIdx?' active':''}" onclick="goToPoiAbsolute(${i})">
      ${thumb}
      <div class="poi-mini-info">
        <div class="poi-mini-nombre">${esc(p.nombre)}</div>
        <div class="poi-mini-sub">${ubi || tipo.label}</div>
      </div>
    </div>`;
  }).join('');
}

function esc(s) {
  return (s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── Render cards ─────────────────────────────────────────────────────────────
function _tipoSvgHtml(tipo, size) {
  size = size || 12;
  const t = TIPOS_FRONT[(p.tipo||'').split(',')[0].trim()] || TIPOS_FRONT.punto_interes;
  if (!t.svg) return '';
  return `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">${t.svg}</svg>`;
}

function buildCard(poiIdx) {
  const p = POIS[poiIdx];
  if (!p) return '';
  const tipoKey = (p.tipo || 'punto_interes').split(',')[0].trim();
  const tipo  = TIPOS_FRONT[tipoKey] || { bg:'#f9fafb', c:'#4b5563', label: tipoKey||'POI', svg: TIPOS_FRONT.punto_interes.svg };
  const svgIco = tipo.svg
    ? `<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="${tipo.c}" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">${tipo.svg}</svg>`
    : '';
  const fotos = p.fotos || (p.imagen_url ? [p.imagen_url] : []);
  const ph    = PLACEHOLDERS[p.id % 10];
  const ubi   = [p.poblacion, p.provincia].filter(Boolean).join(' · ');
  const photoNum  = currentPhotoIdx[poiIdx] || 0;

  // Solo la primera foto carga al instante; las demás usan data-src para lazy real
  const slidesHtml = fotos.length
    ? fotos.map((u, si) => {
        const imgAttr = si === 0
          ? `src="${esc(u)}" decoding="async"`
          : `data-src="${esc(u)}" src="" class="lazy-slide" decoding="async"`;
        return `<div class="poi-photo-slide"><img ${imgAttr} alt="${esc(p.nombre)}" style="width:100%;height:100%;object-fit:cover;display:block"></div>`;
      }).join('')
    : `<div class="poi-photo-slide"><div class="poi-photo-placeholder">${ph}</div></div>`;

  const dotsHtml = fotos.length > 1
    ? `<div class="photo-dots">${fotos.map((_,i)=>`<div class="photo-dot${i===photoNum?' active':''}"></div>`).join('')}</div>`
    : '';

  const trackStyle = `transform:translateX(-${photoNum * 100}%)`;

  const isStarred = _favSet.has(p.id);
  return `
  <div class="poi-card" data-poi="${poiIdx}" data-poi-id="${p.id}">
    <div class="poi-photos-track" id="track-${poiIdx}" style="${trackStyle}">${slidesHtml}</div>
    ${dotsHtml}
    <div class="poi-position-badge">${poiIdx+1} / ${POIS.length}</div>
    <button class="poi-star-btn${isStarred?' starred':''}" id="star-${poiIdx}"
            onclick="toggleFav(${poiIdx})" title="Marcar favorito" aria-label="Favorito">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="${isStarred?'#f59e0b':'none'}"
           stroke="${isStarred?'#f59e0b':'rgba(255,255,255,0.9)'}" stroke-width="2"
           stroke-linecap="round" stroke-linejoin="round">
        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
      </svg>
    </button>
    <div class="poi-card-overlay">
      <span class="poi-card-tipo" style="background:${tipo.bg};color:${tipo.c}">${svgIco}${tipo.label}</span>
      <div class="poi-card-nombre">${esc(p.nombre)}</div>
      ${p.descripcion ? `<div class="poi-card-desc">${esc(p.descripcion)}</div>` : ''}
      ${ubi ? `<div class="poi-card-ubi"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg> ${esc(ubi)}</div>` : ''}
    </div>
  </div>`;
}

function renderCards() {
  const container = document.getElementById('cards-container');
  if (!container || !POIS.length) return;

  // Renderizamos prev, current, next (los demás ocultos)
  const indices = [...new Set([
    Math.max(0, currentIdx-1),
    currentIdx,
    Math.min(POIS.length-1, currentIdx+1)
  ])];

  container.innerHTML = '';
  POIS.forEach((_, i) => {
    const wrap = document.createElement('div');
    wrap.className = 'poi-card-wrap ' + (
      i === currentIdx       ? 'current' :
      i === currentIdx - 1   ? 'prev'    :
      i === currentIdx + 1   ? 'next'    : 'hidden'
    );
    wrap.id = `wrap-${i}`;
    if (indices.includes(i)) {
      wrap.innerHTML = buildCard(i);
    }
    container.appendChild(wrap);
  });

  updateNavBtns();
  updateMiniListActive();
}

function updateNavBtns() {
  const prev = document.getElementById('btn-prev');
  const next = document.getElementById('btn-next');
  if (prev) prev.disabled = currentIdx <= 0;
  if (next) next.disabled = currentIdx >= POIS.length - 1;
}

function updateMiniListActive() {
  document.querySelectorAll('.poi-mini-item').forEach((el, i) => {
    el.classList.toggle('active', i === currentIdx);
    if (i === currentIdx) el.scrollIntoView({ block:'nearest', behavior:'smooth' });
  });
}

// ── Navegación entre POIs ────────────────────────────────────────────────────
function goToPoi(delta) {
  const newIdx = currentIdx + delta;
  if (newIdx < 0 || newIdx >= POIS.length) return;

  const oldWrap = document.getElementById(`wrap-${currentIdx}`);
  const newWrap = document.getElementById(`wrap-${newIdx}`);

  // Asegurar que el nuevo wrap tiene su card renderizada
  if (newWrap && !newWrap.querySelector('.poi-card')) {
    newWrap.innerHTML = buildCard(newIdx);
  }

  if (oldWrap) oldWrap.className = 'poi-card-wrap ' + (delta > 0 ? 'prev' : 'next');
  if (newWrap) {
    newWrap.classList.remove('hidden','prev','next');
    newWrap.classList.add('current');
  }

  currentIdx = newIdx;
  _fireVisto(currentIdx);

  // Pre-render siguiente
  const preIdx = currentIdx + delta;
  if (preIdx >= 0 && preIdx < POIS.length) {
    let pre = document.getElementById(`wrap-${preIdx}`);
    if (!pre) {
      pre = document.createElement('div');
      pre.id = `wrap-${preIdx}`;
      pre.className = 'poi-card-wrap ' + (delta > 0 ? 'next' : 'prev');
      pre.innerHTML = buildCard(preIdx);
      document.getElementById('cards-container').appendChild(pre);
    } else if (!pre.querySelector('.poi-card')) {
      pre.innerHTML = buildCard(preIdx);
    }
  }

  updateNavBtns();
  updateMiniListActive();
}

function goToPoiAbsolute(idx) {
  if (idx === currentIdx) return;
  const delta = idx > currentIdx ? 1 : -1;
  // Ajuste directo sin animación encadenada
  const oldWrap = document.getElementById(`wrap-${currentIdx}`);
  if (oldWrap) oldWrap.className = 'poi-card-wrap ' + (delta > 0 ? 'prev' : 'next');

  let newWrap = document.getElementById(`wrap-${idx}`);
  if (!newWrap) {
    newWrap = document.createElement('div');
    newWrap.id = `wrap-${idx}`;
    document.getElementById('cards-container').appendChild(newWrap);
  }
  if (!newWrap.querySelector('.poi-card')) newWrap.innerHTML = buildCard(idx);
  newWrap.className = 'poi-card-wrap current';

  currentIdx = idx;
  _fireVisto(currentIdx);
  updateNavBtns();
  updateMiniListActive();
}

// ── Navegación fotos (horizontal) ────────────────────────────────────────────
function goToPhoto(poiIdx, delta) {
  const p = POIS[poiIdx];
  if (!p) return;
  const fotos = p.fotos || [];
  if (fotos.length <= 1) return;

  let cur = currentPhotoIdx[poiIdx] || 0;
  cur = Math.min(Math.max(cur + delta, 0), fotos.length - 1);
  currentPhotoIdx[poiIdx] = cur;

  const track = document.getElementById(`track-${poiIdx}`);
  if (track) {
    // Cargar imagen lazy si aún no se ha cargado (data-src → src)
    const slide = track.children[cur];
    if (slide) {
      const lazyImg = slide.querySelector('img.lazy-slide');
      if (lazyImg && lazyImg.dataset.src) {
        lazyImg.src = lazyImg.dataset.src;
        lazyImg.classList.remove('lazy-slide');
        delete lazyImg.dataset.src;
      }
    }
    track.style.transform = `translateX(-${cur * 100}%)`;
  }

  // Actualizar dots
  const wrap = document.getElementById(`wrap-${poiIdx}`);
  if (wrap) {
    wrap.querySelectorAll('.photo-dot').forEach((d, i) => d.classList.toggle('active', i === cur));
  }
}

// ── Touch / Swipe ─────────────────────────────────────────────────────────────
let touchStartX = 0;
let touchStartY = 0;
let touchDeltaX = 0;
let touchDeltaY = 0;
let isSwiping   = false;
let swipeAxis   = null; // 'x' | 'y'

document.addEventListener('touchstart', function(e) {
  if (!document.getElementById('poi-viewer')) return;
  touchStartX = e.touches[0].clientX;
  touchStartY = e.touches[0].clientY;
  touchDeltaX = 0;
  touchDeltaY = 0;
  swipeAxis   = null;
  isSwiping   = true;
}, { passive: true });

document.addEventListener('touchmove', function(e) {
  if (!isSwiping) return;
  touchDeltaX = e.touches[0].clientX - touchStartX;
  touchDeltaY = e.touches[0].clientY - touchStartY;

  if (!swipeAxis) {
    if (Math.abs(touchDeltaX) > 8 || Math.abs(touchDeltaY) > 8) {
      swipeAxis = Math.abs(touchDeltaX) > Math.abs(touchDeltaY) ? 'x' : 'y';
    }
  }
  // Prevenir scroll de página en eje Y cuando estamos navegando POIs
  if (swipeAxis === 'y') e.preventDefault();
}, { passive: false });

document.addEventListener('touchend', function(e) {
  if (!isSwiping || !swipeAxis) { isSwiping = false; return; }
  const threshold = 50;
  if (swipeAxis === 'y') {
    if (touchDeltaY < -threshold) goToPoi(1);   // swipe up → siguiente
    else if (touchDeltaY > threshold) goToPoi(-1); // swipe down → anterior
  } else if (swipeAxis === 'x') {
    if (touchDeltaX < -threshold) goToPhoto(currentIdx, 1);  // swipe left → foto siguiente
    else if (touchDeltaX > threshold) goToPhoto(currentIdx, -1); // swipe right → foto anterior
  }
  isSwiping = false; swipeAxis = null;
}, { passive: true });

// ── Teclado (desktop) ─────────────────────────────────────────────────────────
document.addEventListener('keydown', function(e) {
  if (e.key === 'ArrowDown' || e.key === 'ArrowRight') goToPoi(1);
  else if (e.key === 'ArrowUp' || e.key === 'ArrowLeft') goToPoi(-1);
});

// ── Filtros ───────────────────────────────────────────────────────────────────
function submitFiltro() {
  document.getElementById('filtro-form').submit();
}

function toggleTipo(btn, bg, c) {
  const val = btn.getAttribute('data-tipo');
  const inp = document.getElementById('fs-tipo');
  let seleccionados = inp.value ? inp.value.split(',') : [];

  if (seleccionados.includes(val)) {
    // Desmarcar
    seleccionados = seleccionados.filter(v => v !== val);
    btn.classList.remove('active');
    btn.style.background = '';
    btn.style.color = '';
    btn.style.borderColor = '';
  } else {
    // Marcar
    seleccionados.push(val);
    btn.classList.add('active');
    if (c) { btn.style.background = c; btn.style.color = '#fff'; btn.style.borderColor = c; }
  }
  inp.value = seleccionados.join(',');
}

function toggleSidebar() {
  const sb  = document.getElementById('explorar-sidebar');
  const tab = document.getElementById('sidebar-tab');
  if (!sb) return;
  sb.classList.toggle('collapsed');
  const collapsed = sb.classList.contains('collapsed');
  if (tab) tab.textContent = collapsed ? '›' : '‹';
  if (tab) tab.title = collapsed ? 'Expandir panel' : 'Colapsar panel';
}

function applyMobileFiltro() {
  const ruta  = document.getElementById('mf-ruta')?.value || '';
  const loc   = document.getElementById('mf-localidad')?.value || '';
  const url   = new URL(location.href);
  url.searchParams.set('ruta', ruta);
  url.searchParams.set('localidad', loc);
  url.searchParams.delete('tipo');
  location.href = url.toString();
}

// ── Favoritos (localStorage) ──────────────────────────────────────────────────
const _FAV_KEY = 'tr_poi_favs';
let _favSet = new Set(JSON.parse(localStorage.getItem(_FAV_KEY) || '[]').map(Number));

function _saveFavs() {
  localStorage.setItem(_FAV_KEY, JSON.stringify([..._favSet]));
}

function toggleFav(poiIdx) {
  const p   = POIS[poiIdx];
  if (!p) return;
  const id  = p.id;
  const btn = document.getElementById(`star-${poiIdx}`);
  const svg = btn?.querySelector('svg');

  const wasStarred = _favSet.has(id);
  const nowStarred = !wasStarred;

  if (nowStarred) { _favSet.add(id); } else { _favSet.delete(id); }
  _saveFavs();

  // Actualizar visual
  if (btn) btn.classList.toggle('starred', nowStarred);
  if (svg) {
    svg.setAttribute('fill',   nowStarred ? '#f59e0b' : 'none');
    svg.setAttribute('stroke', nowStarred ? '#f59e0b' : 'rgba(255,255,255,0.9)');
  }

  // Animación rápida
  if (btn) { btn.style.transform='scale(1.3)'; setTimeout(()=>btn.style.transform='',200); }

  // Notificar al servidor (fire & forget)
  _fireStat('favorito', id, { valor: nowStarred ? 1 : -1 });
}

// ── Estadísticas (vistos) ─────────────────────────────────────────────────────
const _vistedIds = new Set();  // evitar doble conteo por sesión

function _fireVisto(poiIdx) {
  const p = POIS[poiIdx];
  if (!p || _vistedIds.has(p.id)) return;
  _vistedIds.add(p.id);
  _fireStat('visto', p.id, {});
}

function _fireStat(action, poiId, extra) {
  fetch('/api/poi_stat.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action, poi_id: poiId, ...extra }),
    keepalive: true
  }).catch(() => {});
}

// ── Init ──────────────────────────────────────────────────────────────────────
(function init() {
  if (!POIS.length) return;
  renderMiniList();
  renderCards();
  _fireVisto(0);  // registrar visto del primer POI

  // Hint de swipe en móvil (primera vez)
  if (window.innerWidth < 768 && POIS.length > 1) {
    const viewer = document.getElementById('poi-viewer');
    const hint   = document.createElement('div');
    hint.className = 'swipe-hint';
    hint.innerHTML = '↑ desliza para navegar &nbsp;·&nbsp; → fotos';
    viewer.appendChild(hint);
    setTimeout(() => hint.remove(), 3500);
  }
})();

// ── AUTH NAV ────────────────────────────────────────────────────────────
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
