<?php
/**
 * TrotaRoad — Página de ruta (slug dinámico desde BD)
 */
define('DB_HOST', 'PMYSQL126.dns-servicio.com');
define('DB_NAME', '8542231_trotaroad');
define('DB_USER', 'trotaroad-adm');
define('DB_PASS', 'ViajarEsVivir*1971Vs');

$slug    = trim($_GET['slug'] ?? '');
$_rutaDB = null;

if ($slug) {
    try {
        $_pdoR = new PDO(
            'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]
        );
        $stmtR = $_pdoR->prepare("SELECT * FROM rutas WHERE slug=? AND activa=1 LIMIT 1");
        $stmtR->execute([$slug]);
        $_rutaDB = $stmtR->fetch() ?: null;
    } catch (Exception $_e) {
        // Si falla la BD, fallback a lista hardcoded
    }
}

// Fallback: slugs válidos hardcoded si BD no responde
if (!$_rutaDB) {
    $validSlugs = ['ni', 'n120', 'n634', 'n525', 'n540'];
    if (!in_array($slug, $validSlugs)) {
        header('Location: /'); exit;
    }
}

// Sin caché — los cambios del admin se reflejan inmediatamente
header("Cache-Control: no-store, no-cache, must-revalidate");
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TrotaRoad — Ruta</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;1,400&family=Libre+Baskerville:ital@0;1&family=Oswald:wght@400;600&display=swap">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
:root {
  --ink:#0f1e18; --rust:#d94f22; --amber:#e8a030;
  --parchment:#f0f7f2; --aged:#ddeee5; --cream:#f5faf7;
  --forest:#1a4a32; --forest2:#2a6644; --muted:#5a7a68;
  --border:#a8c8b8; --dark:#0f2a1e; --teal:#5bbcd6;
}
body { font-family:'Libre Baskerville',Georgia,serif; background:var(--cream); color:var(--ink); overflow:hidden; }
.route-layout {
  display:grid; grid-template-columns:400px 1fr;
  height:100vh; height:100svh;
  transition:grid-template-columns 0.28s ease; position:relative;
}
.route-layout.sidebar-collapsed { grid-template-columns:0px 1fr; }
.sidebar-toggle {
  position:absolute; top:50%; transform:translateY(-50%);
  left:0; z-index:600; width:18px; height:56px;
  background:var(--forest); color:#c8e6d4;
  border:none; border-radius:0 6px 6px 0;
  cursor:pointer; font-size:0.75rem;
  display:flex; align-items:center; justify-content:center;
  box-shadow:2px 0 8px rgba(0,0,0,0.2);
  transition:left 0.28s ease, background 0.15s;
}
.sidebar-toggle:hover { background:var(--forest2); }
.route-layout:not(.sidebar-collapsed) .sidebar-toggle { left:400px; }
.route-layout.sidebar-collapsed .sidebar-toggle { left:0; }
.sidebar {
  grid-column:1; grid-row:1; position:relative;
  background:var(--parchment); border-right:2px solid var(--border);
  display:flex; flex-direction:column; overflow:hidden;
  background-image:repeating-linear-gradient(transparent,transparent 27px,rgba(200,148,58,0.08) 27px,rgba(200,148,58,0.08) 28px);
}
.sidebar-hdr { padding:1.4rem 1.4rem 1rem; border-bottom:2px solid var(--border); background:var(--aged); }
.back-btn {
  font-family:'Oswald',sans-serif; font-size:0.7rem;
  color:var(--rust); text-transform:uppercase; letter-spacing:2px;
  background:none; border:none; cursor:pointer;
  display:flex; align-items:center; gap:0.4rem; padding:0;
}
.sidebar-hdr h2 { font-family:'Playfair Display',serif; font-size:1.25rem; margin-bottom:0.15rem; }
.sidebar-hdr p  { font-style:italic; color:var(--muted); font-size:0.82rem; }
.stats-collapsible { border:1px solid var(--border); border-radius:4px; margin-top:0.75rem; overflow:hidden; }
.stats-toggle-btn {
  width:100%; display:flex; justify-content:space-between; align-items:center;
  padding:0.68rem 0.8rem; gap:0.5rem; background:var(--aged); border:none; cursor:pointer;
  font-family:'Oswald',sans-serif; font-size:0.8rem; letter-spacing:1px; text-transform:uppercase; color:var(--forest); text-align:left;
  font-weight:600;
}
.stats-toggle-btn:hover { background:var(--border); }
.stats-summary-txt { flex:1; }
.stats-caret { font-size:0.55rem; transition:transform 0.22s; flex-shrink:0; }
.stats-collapsible.collapsed .stats-caret { transform:rotate(180deg); }
.stats-body { padding:0.6rem; }
.stats-collapsible.collapsed .stats-body { display:none; }
.camino-dir-banner { font-family:'Oswald',sans-serif; font-size:0.68rem; letter-spacing:1.5px; text-transform:uppercase; color:var(--rust); background:rgba(217,79,34,0.07); border-left:3px solid var(--rust); padding:0.45rem 0.75rem; }
.route-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:0.4rem; }
.stat { text-align:center; background:var(--cream); border:1px solid var(--border); padding:0.35rem 0.2rem; }
.stat .v { font-family:'Oswald',sans-serif; font-size:1rem; font-weight:600; color:var(--ink); }
.stat .l { font-family:'Oswald',sans-serif; font-size:0.55rem; letter-spacing:1px; text-transform:uppercase; color:var(--muted); margin-top:1px; }
.day-picker { display:flex; align-items:center; justify-content:space-between; background:var(--forest); border-radius:4px; padding:0.4rem 0.7rem; margin-top:0.5rem; gap:0.5rem; }
.day-picker-ctrl { display:flex; align-items:center; gap:0.4rem; }
.day-btn { width:22px; height:22px; border-radius:50%; background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.2); color:white; font-size:0.9rem; cursor:pointer; display:flex; align-items:center; justify-content:center; }
.day-btn:hover { background:rgba(255,255,255,0.2); }
.day-num { font-family:'Playfair Display',serif; font-size:1.25rem; font-weight:700; color:white; min-width:1.4rem; text-align:center; }
.day-unit { font-family:'Oswald',sans-serif; font-size:0.55rem; color:rgba(255,255,255,0.5); text-transform:uppercase; letter-spacing:1px; }
.day-picker .reverse-btn { font-family:'Oswald',sans-serif; font-size:0.82rem; padding:0.28rem 0.65rem; border:1px solid rgba(255,255,255,0.22); color:rgba(255,255,255,0.6); background:none; cursor:pointer; border-radius:3px; }
.day-picker .reverse-btn:hover { border-color:var(--teal); color:var(--teal); }
.day-picker .reverse-btn.reversed { border-color:var(--teal); color:var(--teal); background:rgba(91,188,214,0.15); }
/* ── PANEL DE INTERESES (nuevo flujo) ──────────────────── */
.intereses-panel { border-top:1px solid var(--border); padding:0.75rem 0 0; margin-top:0.6rem; flex-shrink:0; }
.intereses-panel.done { padding:0; border:none; }


.intereses-titulo { font-family:'Oswald',sans-serif; font-size:0.6rem; letter-spacing:2px; text-transform:uppercase; color:var(--muted); margin-bottom:0.7rem; display:flex; align-items:center; justify-content:space-between; }
.intereses-barras-body { }
.intereses-barras-body .barras-grid { margin-bottom:0.75rem; }

.generar-camino-btn {
  width:100%; padding:0.7rem 1rem; margin-bottom:0.9rem;
  background:linear-gradient(135deg,var(--forest),var(--forest2));
  color:#d8ede1; border:none; border-radius:4px; cursor:pointer;
  font-family:'Oswald',sans-serif; font-size:0.78rem; letter-spacing:2.5px; text-transform:uppercase;
  display:flex; align-items:center; justify-content:center; gap:0.5rem;
  box-shadow:0 2px 12px rgba(26,74,50,0.25); transition:all 0.2s;
}
.generar-camino-btn:hover { background:linear-gradient(135deg,var(--forest2),#2e7d45); box-shadow:0 4px 16px rgba(26,74,50,0.35); transform:translateY(-1px); }
.generar-camino-btn:active { transform:translateY(0); }
.generar-camino-btn .gcb-ico { font-size:1rem; }
.generar-camino-btn:disabled { opacity:0.6; cursor:wait; transform:none; }

.manual-camino-btn {
  width:100%; padding:0.7rem 1rem; margin-bottom:0.9rem;
  background:linear-gradient(135deg,rgba(26,74,50,0.68),rgba(42,102,68,0.68));
  color:#d8ede1; border:none; border-radius:4px; cursor:pointer;
  font-family:'Oswald',sans-serif; font-size:0.78rem; letter-spacing:2.5px; text-transform:uppercase;
  display:flex; align-items:center; justify-content:center; gap:0.5rem;
  box-shadow:0 2px 8px rgba(26,74,50,0.15); transition:all 0.2s;
}
.manual-camino-btn:hover { background:linear-gradient(135deg,rgba(26,74,50,0.82),rgba(42,102,68,0.82)); box-shadow:0 4px 12px rgba(26,74,50,0.25); transform:translateY(-1px); }
.manual-camino-btn:active { transform:translateY(0); }

.intereses-minibarra {
  display:none; align-items:center; gap:0.6rem; padding:0.5rem 0.8rem;
  background:var(--aged); border-bottom:1px solid var(--border);
  font-family:'Oswald',sans-serif; font-size:0.62rem; letter-spacing:1px;
  text-transform:uppercase; color:var(--muted); cursor:pointer; flex-shrink:0;
  transition:background 0.15s;
}
.intereses-minibarra:hover { background:var(--border); color:var(--forest); }
.intereses-minibarra .imb-tags { flex:1; color:var(--muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.intereses-minibarra .imb-expand { font-size:0.7rem; color:var(--muted); flex-shrink:0; }

/* ── CONTENT AREA (oculto hasta generar) ─────────────── */
.content-area { display:none; flex:1; flex-direction:column; min-height:0; overflow:hidden; }
.content-area.visible { display:flex; animation:fadeIn 0.4s ease; }
@keyframes fadeIn { from{opacity:0;transform:translateY(6px)} to{opacity:1;transform:translateY(0)} }

.tabs { display:flex; border-bottom:2px solid var(--border); background:var(--aged); position:relative; overflow:visible; flex-shrink:0; }
.tab-btn { flex:1; min-width:0; padding:0.55rem 0.25rem; background:none; border:none; border-bottom:3px solid transparent; font-family:'Oswald',sans-serif; font-size:0.56rem; letter-spacing:0.8px; text-transform:uppercase; color:var(--muted); cursor:pointer; margin-bottom:-2px; white-space:nowrap; text-align:center; overflow:hidden; text-overflow:ellipsis; }
.tab-btn.active { color:var(--rust); border-bottom-color:var(--rust); }
/* Botón toggle fotos en barra de tabs */
.tab-foto-toggle { flex:0 0 32px; display:flex; align-items:center; justify-content:center; padding:0; background:none; border:none; border-bottom:3px solid transparent; margin-bottom:-2px; cursor:pointer; opacity:0.4; transition:opacity 0.15s,color 0.15s; color:var(--ink); }
.tab-foto-toggle:hover { opacity:0.8; }
.tab-foto-toggle.on { opacity:1; color:var(--forest); border-bottom-color:var(--forest); }
.tab-fav-count { color:var(--amber); font-size:0.6rem; }
.poi-item.ppc-highlight { background:rgba(200,148,58,0.18) !important; transition:background 0.15s; }
.tab-content { display:none; flex:1; overflow-y:auto; min-height:0; }
.tab-content.active { display:block; }
/* Comer & Dormir — tab con selector interno */
#tab-comerdormir.active { display:flex !important; flex-direction:column; overflow:hidden; }
.cd-selector-bar { display:flex; padding:0.4rem 0.75rem; border-bottom:1px solid var(--border); background:var(--aged); flex-shrink:0; align-items:center; gap:0.5rem; }
.cd-panel { display:none; flex:1; flex-direction:column; overflow-y:auto; min-height:0; }
.cd-panel.active { display:flex; flex-direction:column; }
/* Panel detalle POI (bocadillo) */
#poi-detail-panel { position:fixed; bottom:0; left:0; right:0; max-height:70vh; background:#fff; border-radius:16px 16px 0 0; box-shadow:0 -4px 32px rgba(0,0,0,0.22); z-index:1200; transform:translateY(100%); transition:transform 0.3s cubic-bezier(0.32,0.72,0,1); overflow-y:auto; }
#poi-detail-panel.open { transform:translateY(0); }
.pdp-handle { width:36px; height:4px; background:rgba(0,0,0,0.15); border-radius:2px; margin:0.6rem auto 0; }
.pdp-img { width:100%; height:180px; object-fit:cover; background:var(--aged); }
.pdp-body { padding:1rem 1.1rem 2rem; }
.pdp-tipo-pill { display:inline-block; font-family:'Oswald',sans-serif; font-size:0.55rem; letter-spacing:1.5px; text-transform:uppercase; background:var(--forest); color:#d8ede1; padding:0.18rem 0.55rem; border-radius:20px; margin-bottom:0.5rem; }
.pdp-name { font-family:'Playfair Display',serif; font-size:1.12rem; font-weight:700; margin-bottom:0.25rem; }
.pdp-meta { font-size:0.72rem; color:var(--muted); margin-bottom:0.5rem; font-style:italic; }
.pdp-estrellas { color:#f59e0b; font-size:0.92rem; margin-bottom:0.6rem; }
.pdp-desc { font-size:0.80rem; line-height:1.55; color:var(--ink); margin-bottom:1rem; }
.pdp-actions { display:flex; gap:0.6rem; }
.pdp-fav-btn { flex:1; font-family:'Oswald',sans-serif; font-size:0.69rem; letter-spacing:1px; text-transform:uppercase; padding:0.6rem; border:1.5px solid var(--border); background:none; color:var(--forest); border-radius:6px; cursor:pointer; transition:all 0.15s; display:flex; align-items:center; justify-content:center; gap:0.35rem; }
.pdp-fav-btn.starred { background:var(--forest); color:#d8ede1; border-color:var(--forest); }
.pdp-close-btn { background:var(--aged); border:1.5px solid var(--border); border-radius:6px; padding:0.6rem 0.9rem; font-size:1rem; cursor:pointer; }
/* Popup proximidad GPS */
#prox-popup { position:fixed; bottom:1.2rem; left:50%; transform:translateX(-50%) translateY(calc(100% + 4rem)); background:#fff; border-radius:12px; box-shadow:0 4px 24px rgba(0,0,0,0.25); z-index:1300; width:min(340px,92vw); padding:1.1rem 1.2rem 1rem; transition:transform 0.35s cubic-bezier(0.32,0.72,0,1); }
#prox-popup.open { transform:translateX(-50%) translateY(0); }
.pp-title { font-family:'Playfair Display',serif; font-size:1rem; font-weight:700; margin-bottom:0.25rem; }
.pp-sub { font-size:0.75rem; color:var(--muted); margin-bottom:0.75rem; font-style:italic; }
.pp-stars { display:flex; gap:0.35rem; margin-bottom:0.7rem; }
.pp-star-btn { background:none; border:none; font-size:1.5rem; cursor:pointer; color:rgba(0,0,0,0.18); transition:color 0.12s; }
.pp-star-btn.on { color:#f59e0b; }
.pp-opinion { width:100%; border:1px solid var(--border); border-radius:6px; padding:0.5rem 0.65rem; font-size:0.8rem; font-family:inherit; resize:none; outline:none; margin-bottom:0.75rem; }
.pp-row { display:flex; gap:0.5rem; }
.pp-save-btn { flex:1; font-family:'Oswald',sans-serif; font-size:0.72rem; letter-spacing:1px; text-transform:uppercase; padding:0.55rem; background:var(--forest); color:#d8ede1; border:none; border-radius:6px; cursor:pointer; }
.pp-skip-btn { background:var(--aged); border:1.5px solid var(--border); border-radius:6px; padding:0.55rem 0.9rem; font-size:0.78rem; cursor:pointer; color:var(--muted); }
.poi-list { padding:0.8rem 0; }
.poi-item { display:flex; gap:0.9rem; align-items:flex-start; padding:0.85rem; border:1px solid transparent; border-bottom:1px solid var(--border); cursor:pointer; transition:all 0.15s; position:relative; }
.poi-item::before { content:''; position:absolute; left:0; top:0; bottom:0; width:3px; background:transparent; transition:background 0.15s; }
.poi-item:hover { background:rgba(200,148,58,0.06); }
.poi-item:hover::before { background:var(--amber); }
.poi-icon { width:38px; height:38px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.1rem; flex-shrink:0; border:1px solid var(--border); }
.poi-icon.food { background:#fef3e2; } .poi-icon.sleep { background:#eaf4ed; } .poi-icon.sight { background:#e8eef8; }
.poi-km { font-family:'Oswald',sans-serif; font-size:0.68rem; letter-spacing:1.5px; color:var(--amber); text-transform:uppercase; margin-bottom:0.2rem; }
.poi-item h4 { font-size:0.9rem; margin-bottom:0.2rem; line-height:1.3; }
.poi-item p  { font-size:0.84rem; color:var(--muted); font-style:italic; margin-bottom:0.35rem; }
.act-item h4 { font-size:0.9rem; margin-bottom:0.2rem; line-height:1.3; font-family:'Libre Baskerville',Georgia,serif; }
.act-item p  { font-size:0.84rem; color:var(--muted); font-style:italic; margin-bottom:0.35rem; font-family:'Libre Baskerville',Georgia,serif; }
.etapas-list { padding:0.8rem; }
.etapa { border-left:2px solid var(--border); padding:0.8rem 1rem; margin-bottom:0.5rem; cursor:pointer; position:relative; }
.etapa::before { content:''; width:10px; height:10px; background:var(--amber); border:2px solid var(--parchment); border-radius:50%; position:absolute; left:-6px; top:1rem; }
.etapa:hover { background:rgba(200,148,58,0.06); }
.etapa h4 { font-size:0.9rem; margin-bottom:0.2rem; }
.etapa p  { font-size:0.78rem; color:var(--muted); }
.map-area { display:flex; flex-direction:column; position:relative; height:100%; min-height:0; grid-column:2; grid-row:1; overflow:visible; }
/* ── Panel lateral de fotos (modo manual Visitar, ≥768px) ─── */
.poi-photos-panel { grid-column:2; grid-row:1; display:none; flex-direction:column; overflow-y:auto; overflow-x:hidden; background:var(--parchment); border-right:2px solid var(--border); width:0; }
.poi-photos-panel-hdr { font-family:'Oswald',sans-serif; font-size:0.55rem; letter-spacing:2px; text-transform:uppercase; color:var(--muted); padding:0.6rem 0.7rem 0.4rem; border-bottom:1px solid var(--border); background:var(--aged); flex-shrink:0; position:sticky; top:0; z-index:2; }
.poi-photo-card { border-bottom:1px solid var(--border); cursor:pointer; transition:background 0.15s; flex-shrink:0; }
.poi-photo-card:hover { background:rgba(26,74,50,0.06); }
.poi-photo-card img { width:100%; aspect-ratio:4/3; object-fit:cover; display:block; }
.poi-photo-card .ppc-name { font-size:0.7rem; padding:0.3rem 0.55rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; font-family:'Oswald',sans-serif; letter-spacing:0.3px; color:var(--ink); }
.poi-photo-card.ppc-hidden { display:none; }
.poi-photo-card.ppc-highlight { background:rgba(200,148,58,0.18); }
@media(min-width:768px) {
  .route-layout.visitar-photos-open { grid-template-columns:400px 200px 1fr; }
  .route-layout.visitar-photos-open.sidebar-collapsed { grid-template-columns:0px 200px 1fr; }
  .route-layout.visitar-photos-open .map-area { grid-column:3; }
  .route-layout.visitar-photos-open .sidebar-toggle { left:400px; }
  .route-layout.visitar-photos-open.sidebar-collapsed .sidebar-toggle { left:200px; }
  .route-layout.visitar-photos-open .poi-photos-panel { display:flex; width:auto; }
}
.gps-bar { background:var(--dark); padding:0.45rem 1rem; display:flex; align-items:center; gap:0.7rem; font-family:'Oswald',sans-serif; font-size:0.72rem; letter-spacing:1px; text-transform:uppercase; border-bottom:1px solid #3a2a1a; flex-shrink:0; }
.gps-dot { width:8px; height:8px; border-radius:50%; background:#4ade80; flex-shrink:0; animation:gpspulse 2s infinite; }
@keyframes gpspulse { 0%,100%{box-shadow:0 0 0 0 rgba(74,222,128,0.5)} 50%{box-shadow:0 0 0 6px rgba(74,222,128,0)} }
.gps-bar .gps-txt { color:#7a6a55; }
.gps-bar .gps-txt strong { color:var(--amber); }
.gps-btn { width:26px; height:26px; border-radius:50%; border:2px solid; background:transparent; cursor:pointer; flex-shrink:0; display:flex; align-items:center; justify-content:center; font-size:0.7rem; }
.gps-btn.gps-off { border-color:var(--rust); color:var(--rust); }
.gps-btn.gps-on  { border-color:#4ade80; color:#4ade80; }
#map { flex:1; filter:sepia(0.25) contrast(1.05) saturate(0.9); min-height:0; }
.elevation-strip { height:40px; background:var(--aged); border-top:2px solid var(--border); padding:0.25rem 1rem; display:flex; flex-direction:row; align-items:center; gap:1.2rem; flex-shrink:0; }
.elevation-strip .elev-lbl { font-family:'Oswald',sans-serif; font-size:0.55rem; text-transform:uppercase; letter-spacing:1.5px; color:var(--muted); white-space:nowrap; flex-shrink:0; }
.elev-chart { display:flex; align-items:flex-end; gap:1px; flex:1; height:100%; }
.elev-bar { flex:1; background:var(--rust); opacity:0.35; border-radius:1px 1px 0 0; }
.elev-mode-bar { display:flex; flex-shrink:0; }
.elev-mode-btn { font-family:'Oswald',sans-serif; font-size:0.52rem; letter-spacing:1px; text-transform:uppercase; border:1px solid var(--border); background:var(--cream); color:var(--muted); cursor:pointer; padding:0.18rem 0.5rem; line-height:1.4; }
.elev-mode-btn:first-child { border-radius:2px 0 0 2px; }
.elev-mode-btn:last-child  { border-radius:0 2px 2px 0; border-left:none; }
.elev-mode-btn.active { background:var(--forest); color:#a8e6c0; border-color:var(--forest); }
.elev-progress-wrap { flex:1; display:flex; align-items:center; gap:0.5rem; }
.elev-progress-track { flex:1; height:10px; border-radius:5px; overflow:visible; position:relative; background:var(--border); }
.elev-seg-bg { position:absolute; inset:0; border-radius:5px; background:var(--forest2); }
.elev-future { position:absolute; right:0; top:0; height:100%; background:rgba(195,218,205,0.82); border-radius:0 5px 5px 0; width:100%; }
.elev-pos-dot { position:absolute; left:1%; top:50%; transform:translate(-50%,-50%); width:13px; height:13px; background:var(--amber); border:2px solid white; border-radius:50%; z-index:2; }
.elev-progress-pct { font-family:'Oswald',sans-serif; font-size:0.72rem; font-weight:600; color:var(--ink); min-width:2.4rem; text-align:right; flex-shrink:0; }
.camino-list { padding:0; }
.camino-item { display:flex; border-bottom:1px solid var(--border); cursor:pointer; transition:background 0.15s; position:relative; }
.camino-item:hover { background:rgba(26,74,50,0.04); }
@keyframes marker-flash { 0%{transform:scale(1)} 20%{transform:scale(1.55)} 45%{transform:scale(0.85)} 70%{transform:scale(1.35)} 100%{transform:scale(1)} }
.marker-flash { animation:marker-flash 0.7s ease !important; }
@keyframes sidebar-poi-flash { 0%{background:rgba(245,158,11,0.40)} 60%{background:rgba(245,158,11,0.18)} 100%{background:transparent} }
.sidebar-poi-highlight { animation:sidebar-poi-flash 5s ease forwards !important; outline:2px solid rgba(245,158,11,0.65); outline-offset:-2px; border-radius:6px; }
/* ── Panel detalle completo de POI (cubre el sidebar) ───────── */
.content-area { position:relative; }
.poi-side-panel { position:absolute; inset:0; background:var(--parchment); z-index:300; display:flex; flex-direction:column; overflow:hidden; transform:translateX(102%); transition:transform 0.3s cubic-bezier(0.4,0,0.2,1); pointer-events:none; }
.poi-side-panel.psp-open { transform:translateX(0); pointer-events:auto; }
.psp-topbar { display:flex; align-items:center; gap:0.5rem; padding:0.5rem 0.7rem; border-bottom:1px solid var(--border); background:var(--aged); flex-shrink:0; }
.psp-close { background:none; border:none; cursor:pointer; padding:0.3rem; display:flex; align-items:center; color:var(--ink); opacity:0.7; }
.psp-close:hover { opacity:1; }
.psp-topbar-title { font-family:'Oswald',sans-serif; font-size:0.7rem; letter-spacing:1.5px; text-transform:uppercase; color:var(--muted); flex:1; }
.psp-carousel-wrap { position:relative; flex-shrink:0; background:#111; overflow:hidden; }
.psp-img { width:100%; height:200px; object-fit:cover; display:block; transition:opacity 0.2s; }
.psp-nav { position:absolute; top:50%; transform:translateY(-50%); background:rgba(0,0,0,0.45); color:#fff; border:none; cursor:pointer; font-size:1.6rem; line-height:1; padding:0.2rem 0.6rem; z-index:5; border-radius:4px; }
.psp-nav:hover { background:rgba(0,0,0,0.7); }
.psp-prev { left:6px; }
.psp-next { right:6px; }
.psp-dots { position:absolute; bottom:7px; left:0; right:0; display:flex; justify-content:center; gap:5px; z-index:5; }
.psp-dot { width:7px; height:7px; border-radius:50%; background:rgba(255,255,255,0.5); cursor:pointer; transition:background 0.15s; }
.psp-dot.active { background:#fff; }
.psp-fav-overlay { position:absolute; top:8px; right:8px; background:rgba(255,255,255,0.92); border:none; border-radius:50%; width:34px; height:34px; display:flex; align-items:center; justify-content:center; cursor:pointer; box-shadow:0 2px 8px rgba(0,0,0,0.28); z-index:6; padding:0; }
.psp-body { flex:1; overflow-y:auto; padding:1rem 1.1rem 1.5rem; }
.psp-pills { display:flex; flex-wrap:wrap; gap:4px; margin-bottom:0.7rem; }
.psp-pill { display:inline-flex; align-items:center; gap:3px; border-radius:20px; padding:2px 8px; font-size:0.62rem; font-weight:700; letter-spacing:0.04em; text-transform:uppercase; }
.psp-name { font-family:'Playfair Display',serif; font-size:1.35rem; font-weight:700; color:var(--ink); line-height:1.25; margin:0 0 0.4rem; }
.psp-stars { font-size:1.15rem; margin-bottom:0.25rem; }
.psp-loc { font-size:0.78rem; color:var(--muted); margin-bottom:0.8rem; }
.psp-desc { font-size:0.83rem; line-height:1.65; color:var(--ink); margin-bottom:0.7rem; }
.psp-desc-larga { font-size:0.8rem; line-height:1.7; color:#4b5563; margin-bottom:0.8rem; }
.psp-ext-link { display:inline-flex; align-items:center; gap:0.4rem; background:var(--forest); color:var(--sage); border:none; padding:0.45rem 1rem; font-family:'Oswald',sans-serif; font-size:0.72rem; letter-spacing:1.5px; text-transform:uppercase; cursor:pointer; border-radius:4px; text-decoration:none; margin-top:0.3rem; }
.psp-ext-link:hover { background:#1a4a35; }
.psp-fav-btn-row { margin-top:1rem; display:flex; }
.psp-fav-main { display:flex; align-items:center; gap:0.5rem; background:none; border:1.5px solid var(--border); border-radius:6px; padding:0.5rem 1rem; cursor:pointer; font-size:0.8rem; color:var(--ink); transition:border-color 0.15s,background 0.15s; }
.psp-fav-main.starred { border-color:#f59e0b; background:rgba(245,158,11,0.08); color:#b45309; }
.psp-fav-main:hover { border-color:#f59e0b; }
/* Popup enriquecido para marcadores POI del mapa */
.tr-poi-popup .leaflet-popup-content-wrapper { padding:0; border-radius:12px; overflow:hidden; box-shadow:0 8px 30px rgba(0,0,0,0.22); }
.tr-poi-popup .leaflet-popup-content { margin:0; min-width:240px; max-width:290px; }
.tr-poi-popup .leaflet-popup-tip-container { margin-top:-1px; }
.camino-km-col { width:56px; flex-shrink:0; display:flex; flex-direction:column; align-items:center; padding:0.9rem 0; border-right:1px solid var(--border); background:var(--aged); }
.camino-km-num { font-family:'Oswald',sans-serif; font-size:0.9rem; font-weight:600; color:var(--forest); line-height:1; }
.camino-km-lbl { font-family:'Oswald',sans-serif; font-size:0.55rem; letter-spacing:1px; text-transform:uppercase; color:var(--muted); }
.camino-body { flex:1; padding:0.9rem; }
.camino-type { font-family:'Oswald',sans-serif; font-size:0.62rem; letter-spacing:2px; text-transform:uppercase; margin-bottom:0.3rem; }
.camino-type.drive { color:var(--rust); } .camino-type.view { color:var(--teal); } .camino-type.feel { color:var(--amber); } .camino-type.story { color:#9a7ab8; }
.camino-body h4 { font-size:0.88rem; margin-bottom:0.2rem; line-height:1.3; }
.camino-body p  { font-size:0.76rem; color:var(--muted); font-style:italic; line-height:1.5; }
.camino-icon { font-size:1.4rem; padding:0.9rem 0.7rem 0 0; flex-shrink:0; }
.camino-barras-wrap { border-bottom:1px solid var(--border); background:linear-gradient(135deg,rgba(26,74,50,0.06),rgba(200,148,58,0.04)); flex-shrink:0; }
.camino-barras-header { display:flex; align-items:center; justify-content:space-between; padding:0.55rem 0.9rem; cursor:pointer; user-select:none; }
.camino-barras-titulo { font-family:'Oswald',sans-serif; font-size:0.65rem; letter-spacing:1.8px; text-transform:uppercase; color:var(--muted); }
.camino-barras-chevron { font-size:0.6rem; color:var(--muted); transition:transform 0.2s; }
.camino-barras-wrap.open .camino-barras-chevron { transform:rotate(180deg); }
.camino-barras-body { display:none; padding:0.6rem 0.9rem 0.9rem; }
.camino-barras-wrap.open .camino-barras-body { display:block; }
.barras-grid { display:grid; grid-template-columns:1fr 1fr; gap:0.5rem 1.2rem; margin-bottom:0.75rem; }
.barra-item { display:flex; flex-direction:column; gap:0.15rem; }
.barra-label { display:flex; justify-content:space-between; align-items:center; font-family:'Oswald',sans-serif; font-size:0.62rem; letter-spacing:1px; text-transform:uppercase; color:var(--muted); }
.barra-label .barra-val { color:var(--forest); font-weight:600; min-width:1rem; text-align:right; }
.barra-range { -webkit-appearance:none; width:100%; height:4px; border-radius:2px; outline:none; cursor:pointer; background:linear-gradient(to right,var(--forest) 0%,var(--forest) var(--pct,60%),var(--border) var(--pct,60%),var(--border) 100%); }
.barra-range::-webkit-slider-thumb { -webkit-appearance:none; width:13px; height:13px; border-radius:50%; background:var(--forest); border:2px solid var(--forest2); cursor:pointer; }
.barras-generar-btn { width:100%; background:var(--forest); color:#c8e6d4; border:none; padding:0.5rem; border-radius:4px; font-family:'Oswald',sans-serif; font-size:0.7rem; letter-spacing:2px; text-transform:uppercase; cursor:pointer; }
.barras-generar-btn:hover { background:var(--forest2); }
.camino-ia-intro { padding:0.9rem 1.1rem; border-bottom:1px solid var(--border); font-size:0.82rem; line-height:1.8; background:rgba(26,74,50,0.03); flex-shrink:0; }
.camino-ia-intro p { margin-bottom:0.7rem; }
.camino-ia-header { display:flex; align-items:center; gap:0.5rem; padding:0.55rem 0.9rem; background:linear-gradient(135deg,rgba(26,74,50,0.08),rgba(200,148,58,0.06)); border-bottom:1px solid var(--border); flex-shrink:0; }
.camino-ia-badge { font-family:'Oswald',sans-serif; font-size:0.55rem; letter-spacing:2px; background:var(--forest); color:#a8e6c0; padding:0.15rem 0.4rem; border-radius:2px; }
.camino-ia-info { font-family:'Oswald',sans-serif; font-size:0.62rem; letter-spacing:1px; color:var(--muted); text-transform:uppercase; flex:1; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.camino-ia-loading { display:flex; flex-direction:column; align-items:center; justify-content:center; padding:3rem 1.5rem; gap:1rem; color:var(--muted); font-style:italic; text-align:center; }
.camino-ia-spinner { width:36px; height:36px; border-radius:50%; border:3px solid var(--border); border-top-color:var(--forest); animation:spin 0.9s linear infinite; }
@keyframes spin { to { transform:rotate(360deg); } }
.camino-ia-parrafos { padding:1.2rem 1.2rem 2rem; }
.camino-ia-parrafo { font-size:0.88rem; line-height:1.85; color:var(--ink); margin-bottom:1.2rem; border-left:2px solid transparent; padding-left:0; }
.camino-ia-parrafo:first-child { font-size:0.95rem; border-left:3px solid var(--rust); padding-left:0.8rem; }
.camino-ia-parrafo:last-child { font-style:italic; color:var(--forest); border-top:1px solid var(--border); padding-top:0.9rem; margin-top:1rem; }
.camino-ia-error { padding:2rem 1.5rem; text-align:center; color:var(--rust); font-style:italic; }
.camino-pending-banner { background:rgba(232,160,48,0.1); border-left:3px solid var(--amber); padding:0.6rem 0.9rem; display:flex; align-items:center; justify-content:space-between; gap:0.5rem; font-size:0.8rem; flex-shrink:0; }
.camino-pending-banner button { background:var(--amber); color:white; border:none; padding:0.3rem 0.8rem; font-family:'Oswald',sans-serif; font-size:0.62rem; letter-spacing:1.5px; text-transform:uppercase; cursor:pointer; border-radius:3px; }
.route-bookmark-btn { display:flex; align-items:center; gap:0.3rem; background:rgba(26,74,50,0.07); border:1.5px solid var(--border); border-radius:20px; cursor:pointer; font-family:'Oswald',sans-serif; font-size:0.68rem; letter-spacing:1.2px; text-transform:uppercase; color:var(--muted); padding:0.28rem 0.65rem 0.28rem 0.5rem; white-space:nowrap; flex-shrink:0; transition:all 0.18s; }
.route-bookmark-btn:hover { background:rgba(217,79,34,0.08); border-color:var(--rust); color:var(--rust); }
.route-bookmark-btn.saved { background:rgba(217,79,34,0.12); border-color:var(--rust); color:var(--rust); }
.route-bookmark-btn.saved .save-ico { filter:none; }
.save-ico { font-size:1rem; line-height:1; color:var(--muted); transition:color 0.2s; }
.route-bookmark-btn.saved .save-ico { color:var(--rust); }
.route-delete-btn { background:none; border:1.5px solid rgba(217,79,34,0.3); border-radius:50%; width:1.4rem; height:1.4rem; cursor:pointer; font-size:0.65rem; color:var(--rust); display:flex; align-items:center; justify-content:center; flex-shrink:0; opacity:0.7; transition:all 0.15s; }
.route-delete-btn:hover { background:rgba(217,79,34,0.1); opacity:1; border-color:var(--rust); }
.tab-btn.tab-loading { opacity:0.35; cursor:not-allowed; pointer-events:none; }
.sidebar-checking { display:none; align-items:center; gap:0.5rem; padding:0.9rem 1rem; color:var(--muted); font-size:0.78rem; border-top:1px solid var(--border); }
.sidebar-checking.visible { display:flex; }
.sidebar-checking-spin { width:14px; height:14px; border:2px solid var(--border); border-top-color:var(--forest); border-radius:50%; animation:spin 0.8s linear infinite; flex-shrink:0; }
.camino-paradas-loading { display:flex; align-items:center; gap:0.5rem; padding:0.7rem 0 0.4rem; color:var(--muted); font-size:0.78rem; }
.mi-ruta-restore-banner { display:flex; align-items:center; gap:0.6rem; padding:0.6rem 0.9rem; background:linear-gradient(135deg,rgba(26,74,50,0.1),rgba(200,148,58,0.07)); border-bottom:2px solid var(--border); animation:slideDown 0.3s ease; }
@keyframes slideDown { from{transform:translateY(-8px);opacity:0} to{transform:translateY(0);opacity:1} }
.restore-icon { font-size:1.1rem; flex-shrink:0; }
.restore-txt { flex:1; min-width:0; }
.restore-txt strong { display:block; font-family:'Oswald',sans-serif; font-size:0.68rem; letter-spacing:1px; text-transform:uppercase; color:var(--forest); }
.restore-txt span { font-size:0.69rem; color:var(--muted); }
.restore-btn-yes { background:var(--forest); color:white; border:none; padding:0.28rem 0.65rem; border-radius:4px; font-family:'Oswald',sans-serif; font-size:0.64rem; letter-spacing:1px; text-transform:uppercase; cursor:pointer; white-space:nowrap; flex-shrink:0; }
.restore-btn-no  { background:none; border:none; cursor:pointer; color:var(--muted); font-size:1rem; padding:0 0.15rem; flex-shrink:0; }
.parada-star { position:absolute; top:0.6rem; right:0.5rem; background:none; border:none; cursor:pointer; display:flex; flex-direction:column; align-items:center; gap:1px; padding:0.25rem 0.3rem; border-radius:4px; transition:transform 0.15s; z-index:2; }
.parada-star:hover { transform:scale(1.2); }
.star-ico { font-size:1rem; line-height:1; filter:grayscale(1); opacity:0.35; transition:all 0.2s; }
.star-cnt { font-family:'Oswald',sans-serif; font-size:0.52rem; color:var(--muted); line-height:1; }
.parada-star.starred .star-ico { filter:none; opacity:1; }
.parada-star.starred .star-cnt { color:#f59e0b; }
.camino-item.is-starred { background:rgba(245,158,11,0.04); }
/* ── POI visitar rediseñado (modo manual) ──────────── */
.poi-icon-tipo { width:38px; height:38px; border-radius:50%; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.poi-thumb { width:62px; height:62px; object-fit:cover; border-radius:7px; flex-shrink:0; border:1px solid var(--border); background:var(--aged); }
.poi-thumb-sm { width:46px; height:46px; object-fit:cover; border-radius:5px; flex-shrink:0; border:1px solid var(--border); background:var(--aged); }
.poi-fullimg { width:100%; height:140px; object-fit:cover; display:block; border-bottom:1px solid var(--border); flex-shrink:0; }
/* Imagen a sangre en Visitar y Actividades: el item lleva padding:0, el inner-div tiene su propio padding */
.poi-item .poi-fullimg, .act-item .poi-fullimg { display:block; width:100%; margin:0; }
.camino-km-col { position:relative; } /* ya tiene display:flex;flex-direction:column */
.poi-meta-row { display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap; margin-top:0.3rem; }
.poi-tipo-pill { display:inline-flex; align-items:center; gap:3px; font-family:'Oswald',sans-serif; font-size:0.6rem; letter-spacing:0.5px; text-transform:uppercase; padding:0.12rem 0.45rem 0.12rem 0.35rem; border-radius:20px; }
.poi-estrellas { font-size:1.05rem; color:#f59e0b; letter-spacing:1px; }
.poi-sponsor-badge { display:inline-block; background:#d97706; color:#fff; font-family:'Oswald',sans-serif; font-size:0.68rem; letter-spacing:1px; padding:0.1rem 0.38rem; border-radius:2px; margin-left:0.35rem; vertical-align:middle; font-weight:700; cursor:default; }
.poi-manual-star { position:absolute; top:0.5rem; right:0.4rem; background:rgba(255,255,255,0.88); border:none; cursor:pointer; padding:0.3rem; border-radius:50%; transition:transform 0.15s, background 0.15s; z-index:10; line-height:0; pointer-events:auto; box-shadow:0 1px 4px rgba(0,0,0,0.15); }
.poi-item { cursor:pointer; }
.poi-item:hover { background:rgba(26,74,50,0.04); }
/* Estrella superpuesta en foto-card */
.ppc-star-overlay { position:absolute; top:0.4rem; right:0.4rem; width:28px; height:28px; background:rgba(0,0,0,0.48); border-radius:50%; display:flex; align-items:center; justify-content:center; transition:background 0.15s; pointer-events:none; }
.poi-photo-card.starred .ppc-star-overlay { background:rgba(245,158,11,0.3); }
/* Filtro visitar modo manual */
.visitar-star-filter { display:flex; align-items:center; gap:0.5rem; padding:0.55rem 0.75rem; border-bottom:1px solid var(--border); background:var(--aged); flex-wrap:nowrap; overflow-x:auto; }
.vsf-modo { display:flex; flex-shrink:0; }
.vsf-modo-btn { font-family:'Oswald',sans-serif; font-size:0.57rem; letter-spacing:1px; text-transform:uppercase; background:none; border:1px solid var(--border); color:var(--muted); cursor:pointer; padding:0.22rem 0.6rem; transition:background 0.15s,color 0.15s,border-color 0.15s; }
.vsf-modo-btn:first-child { border-radius:3px 0 0 3px; }
.vsf-modo-btn:last-child  { border-radius:0 3px 3px 0; border-left:none; }
.vsf-modo-btn.active { background:var(--forest); color:#d8ede1; border-color:var(--forest); }
.vsf-sep { flex:1; min-width:0.4rem; }
.vsf-label { font-family:'Oswald',sans-serif; font-size:0.58rem; letter-spacing:1.5px; text-transform:uppercase; color:var(--muted); flex-shrink:0; }
.vsf-stars { display:flex; gap:0; flex-shrink:0; }
.vsf-star-btn { background:none; border:none; cursor:pointer; padding:0.18rem 0.1rem; line-height:0; transition:transform 0.12s; }
.vsf-star-btn:hover { transform:scale(1.25); }
.vsf-count { font-family:'Oswald',sans-serif; font-size:0.58rem; letter-spacing:1px; color:var(--muted); flex-shrink:0; }
/* Badge contador favoritos en el tab Visitar */
.tab-fav-badge { display:inline-flex; align-items:center; justify-content:center; min-width:16px; height:16px; border-radius:8px; background:#f59e0b; color:#fff; font-family:'Oswald',sans-serif; font-size:0.6rem; font-weight:700; letter-spacing:0; padding:0 3px; margin-left:4px; vertical-align:middle; line-height:1; }
/* Aviso sin favoritos en modo manual */
.manual-no-favs-msg { padding:2rem 1.5rem; text-align:center; color:var(--muted); border-bottom:1px solid var(--border); }
/* Aviso exceso de favoritos — flota sobre el scroll del tab */
.favs-exceso-msg { position:sticky; top:0; z-index:20; display:flex; align-items:center; gap:0.55rem; background:rgba(180,83,9,0.93); backdrop-filter:blur(6px); border-bottom:1px solid rgba(217,119,6,0.5); padding:0.55rem 0.85rem; font-size:0.76rem; color:#fef3c7; line-height:1.4; animation:fadeIn 0.2s ease; }
.manual-no-favs-msg .mf-ico { font-size:2rem; margin-bottom:0.75rem; opacity:0.5; }
.manual-no-favs-msg p { font-style:italic; font-size:0.85rem; line-height:1.6; margin-bottom:1rem; }
.manual-no-favs-msg .mf-btn { background:var(--forest); color:#d8ede1; border:none; padding:0.5rem 1.2rem; font-family:'Oswald',sans-serif; font-size:0.72rem; letter-spacing:2px; text-transform:uppercase; cursor:pointer; clip-path:polygon(6px 0%,100% 0%,calc(100% - 6px) 100%,0% 100%); }
.camino-item.hidden-by-filter { display:none; }
.camino-manual-day-hdr { font-family:'Oswald',sans-serif; text-transform:uppercase; padding:0.55rem 0.9rem 0.45rem; background:var(--aged); border-bottom:1px solid var(--border); border-top:2px solid var(--border); }
.camino-manual-day-hdr:hover { background:var(--border); }
.cmd-hdr-line1 { font-size:0.58rem; letter-spacing:2px; color:var(--muted); }
.cmd-hdr-line2 { font-size:0.76rem; letter-spacing:0.5px; color:var(--ink); margin-top:0.2rem; font-weight:600; }
.camino-day-body { display:none; }
.camino-manual-day.open .camino-day-body { display:block; }
.cmd-sleep-town { color:var(--forest); font-weight:700; letter-spacing:1px; }
.cmd-horas-est  { color:var(--rust); opacity:0.8; }
/* ── Actividades tab ────────────────────────────────── */
.act-filter-bar { display:flex; align-items:center; gap:0.4rem; padding:0.5rem 0.75rem; background:var(--aged); border-bottom:1px solid var(--border); position:sticky; top:0; z-index:10; flex-wrap:wrap; }
.act-filter-bar .vsf-modo { display:flex; flex-shrink:0; }
.act-filter-bar .vsf-modo-btn { font-family:'Oswald',sans-serif; font-size:0.6rem; letter-spacing:1.2px; text-transform:uppercase; padding:0.22rem 0.55rem; border:1.5px solid var(--border); background:transparent; color:var(--muted); cursor:pointer; border-radius:3px; }
.act-filter-bar .vsf-modo-btn.active { background:var(--forest); color:#d8ede1; border-color:var(--forest); }
.act-radio-wrap { display:flex; align-items:center; gap:0.3rem; margin-left:auto; }
.act-radio-lbl  { font-family:'Oswald',sans-serif; font-size:0.58rem; letter-spacing:1px; text-transform:uppercase; color:var(--muted); white-space:nowrap; }
.act-radio-val  { font-family:'Oswald',sans-serif; font-size:0.7rem; color:var(--rust); font-weight:600; min-width:2.5ch; text-align:right; }
.act-radio-slider { width:70px; accent-color:var(--rust); cursor:pointer; }
.act-count      { font-family:'Oswald',sans-serif; font-size:0.68rem; color:var(--muted); margin-left:0.4rem; }
.act-item { display:flex; gap:0.6rem; padding:0.7rem 0.85rem; border-bottom:1px solid var(--border); cursor:pointer; position:relative; transition:background 0.12s; }
.act-item:active { background:var(--aged); }
.act-item[data-sponsored="1"] { background:rgba(217,119,6,0.05); }
.act-tipo-pill { display:inline-flex; align-items:center; gap:0.22rem; font-family:'Oswald',sans-serif; font-size:0.6rem; letter-spacing:0.8px; text-transform:uppercase; padding:0.12rem 0.4rem; border-radius:20px; margin-right:0.25rem; }
.act-dist-badge { display:inline-flex; align-items:center; gap:0.2rem; font-family:'Oswald',sans-serif; font-size:0.68rem; letter-spacing:0.5px; color:var(--muted); background:var(--aged); border:1px solid var(--border); padding:0.1rem 0.38rem; border-radius:20px; white-space:nowrap; }
.act-no-geo { padding:1.2rem 1rem; text-align:center; color:var(--muted); font-size:0.75rem; font-style:italic; border-bottom:1px solid var(--border); }
.act-empty  { padding:2rem 1.5rem; text-align:center; color:var(--muted); font-style:italic; font-size:0.82rem; }
.act-separator { display:flex; align-items:center; gap:0.6rem; padding:0.55rem 0.85rem; background:linear-gradient(90deg,rgba(217,119,6,0.08),transparent); border-top:2px solid rgba(217,119,6,0.35); border-bottom:1px solid var(--border); }
.act-separator span { font-family:'Oswald',sans-serif; font-size:0.65rem; letter-spacing:1.5px; text-transform:uppercase; color:#92400e; }
.camino-filter-btn { background:none; border:1px solid var(--border); color:var(--muted); font-family:'Oswald',sans-serif; font-size:0.6rem; letter-spacing:1.5px; text-transform:uppercase; padding:0.2rem 0.55rem; border-radius:3px; cursor:pointer; }
.camino-filter-btn.active { background:rgba(245,158,11,0.12); border-color:#f59e0b; color:#b45309; }
.recom-tab-header { display:flex; align-items:center; gap:0.5rem; padding:0.55rem 0.9rem; background:var(--aged); border-bottom:1px solid var(--border); flex-shrink:0; }
.recom-momento-btns { display:flex; gap:0.3rem; flex:1; }
.momento-btn { font-family:'Oswald',sans-serif; font-size:0.65rem; letter-spacing:1px; text-transform:uppercase; padding:0.25rem 0.7rem; border:1px solid var(--border); background:var(--cream); color:var(--muted); cursor:pointer; border-radius:2px; transition:all 0.15s; }
.momento-btn.active { background:var(--forest); color:#a8e6c0; border-color:var(--forest); }
.recom-fuente-badge { font-family:'Oswald',sans-serif; font-size:0.52rem; letter-spacing:1px; color:#00aa6c; border:1px solid rgba(0,170,108,0.3); padding:0.1rem 0.35rem; border-radius:2px; white-space:nowrap; flex-shrink:0; }
.recom-placeholder { padding:2.5rem 1.5rem; text-align:center; color:var(--muted); }
.recom-placeholder-icon { font-size:2.2rem; margin-bottom:0.6rem; }
.recom-placeholder p { font-style:italic; font-size:0.82rem; line-height:1.6; margin-bottom:1rem; }
.recom-load-btn { background:var(--forest); color:#c8e6d4; border:none; padding:0.5rem 1.2rem; font-family:'Oswald',sans-serif; font-size:0.72rem; letter-spacing:2px; text-transform:uppercase; cursor:pointer; }
.recom-loading { display:flex; align-items:center; gap:0.8rem; padding:1.5rem 1rem; color:var(--muted); font-style:italic; font-size:0.82rem; }
.recom-card { display:flex; flex-direction:column; gap:0.3rem; padding:0.9rem 1rem; border-bottom:1px solid var(--border); cursor:pointer; position:relative; }
.recom-card:hover { background:rgba(200,148,58,0.05); }
.recom-card-top { display:flex; align-items:flex-start; gap:0.7rem; }
.recom-card-foto { width:52px; height:52px; border-radius:4px; flex-shrink:0; background:var(--aged); object-fit:cover; }
.recom-card-info { flex:1; min-width:0; }
.recom-card-nombre { font-size:0.88rem; margin-bottom:0.15rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.recom-card-sub { font-family:'Oswald',sans-serif; font-size:0.62rem; letter-spacing:1px; text-transform:uppercase; color:var(--muted); margin-bottom:0.3rem; }
.recom-card-meta { display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap; }
.recom-stars { color:#00aa6c; font-size:0.8rem; font-weight:700; }
.recom-nresenas { font-size:0.68rem; color:var(--muted); }
.recom-precio { font-family:'Oswald',sans-serif; font-size:0.72rem; color:var(--forest); background:rgba(26,74,50,0.08); padding:0.08rem 0.4rem; border-radius:2px; }
.recom-ta-link { font-family:'Oswald',sans-serif; font-size:0.6rem; letter-spacing:1px; text-transform:uppercase; color:#4285f4; text-decoration:none; border:1px solid rgba(66,133,244,0.3); padding:0.15rem 0.5rem; border-radius:2px; align-self:flex-start; margin-top:0.2rem; }
/* ── Controles Comer/Dormir (Google Maps) ── */
.lugares-header { display:flex; flex-direction:column; gap:0; padding:0.55rem 0.75rem 0.5rem; background:var(--aged); border-bottom:1px solid var(--border); flex-shrink:0; }
.lugares-header-row1 { display:flex; align-items:center; justify-content:space-between; margin-bottom:0.45rem; }
.lugares-titulo { font-family:'Oswald',sans-serif; font-size:0.72rem; letter-spacing:1px; color:var(--muted); text-transform:uppercase; }
.lugares-gmap-badge { font-family:'Oswald',sans-serif; font-size:0.52rem; letter-spacing:1px; color:#4285f4; border:1px solid rgba(66,133,244,0.3); padding:0.1rem 0.35rem; border-radius:2px; white-space:nowrap; flex-shrink:0; }
.lugares-radio-row { display:flex; align-items:center; gap:0.45rem; margin-bottom:0.4rem; }
.lugares-lbl { font-family:'Oswald',sans-serif; font-size:0.62rem; letter-spacing:1px; color:var(--muted); text-transform:uppercase; white-space:nowrap; flex-shrink:0; }
.lugares-radio-slider { flex:1; height:3px; cursor:pointer; accent-color:var(--forest); }
.lugares-radio-val { font-family:'Oswald',sans-serif; font-size:0.75rem; font-weight:600; color:var(--forest); min-width:1.6rem; text-align:right; }
.lugares-radio-unit { font-size:0.62rem; color:var(--muted); }
.lugares-loc-row { display:flex; gap:0.4rem; align-items:center; }
.lugares-loc-input { flex:1; border:1px solid var(--border); background:var(--parchment); padding:0.35rem 0.6rem; font-family:'Libre Baskerville',serif; font-size:0.78rem; color:var(--ink); outline:none; border-radius:2px; }
.lugares-loc-input:focus { border-color:var(--forest); }
.lugares-buscar-btn { background:var(--forest); color:#c8e6d4; border:none; padding:0.35rem 0.85rem; font-family:'Oswald',sans-serif; font-size:0.65rem; letter-spacing:1.5px; text-transform:uppercase; cursor:pointer; border-radius:2px; white-space:nowrap; flex-shrink:0; }
.lugares-buscar-btn:hover { background:var(--forest2); }
.recom-dist { font-family:'Oswald',sans-serif; font-size:0.65rem; color:var(--muted); }
.recom-abierto-si { font-size:0.62rem; color:#16a34a; font-family:'Oswald',sans-serif; }
.recom-abierto-no { font-size:0.62rem; color:#dc2626; font-family:'Oswald',sans-serif; }
.rumbos-live { position:absolute; top:100px; right:10px; z-index:500; background:#d8e8df; border:1.5px solid #a0b8aa; border-radius:6px; padding:0.35rem 0.55rem; width:80px; display:flex; align-items:center; gap:0.4rem; font-family:'Oswald',sans-serif; cursor:pointer; box-shadow:0 2px 12px rgba(0,0,0,0.35); }
.rumbos-live::before { content:'RUMBOS'; position:absolute; top:-9px; left:50%; transform:translateX(-50%); background:#d8e8df; padding:0 5px; font-family:'Oswald',sans-serif; font-size:0.55rem; letter-spacing:2px; color:var(--forest2); white-space:nowrap; }
.rumbos-live .ll-icon { width:22px; height:22px; object-fit:contain; flex-shrink:0; }
.rumbos-live .ll-val  { font-size:0.82rem; font-weight:700; color:var(--forest); }
.rumbos-live .ll-gps.on  { color:#2e7d45; font-size:0.65rem; }
.rumbos-live .ll-gps.off { color:#8aab98; font-size:0.65rem; }
.map-logo-overlay { position:absolute; top:46px; left:10px; z-index:500; display:flex; flex-direction:column; align-items:flex-start; gap:8px; }
.map-logo-overlay img { height:56px; width:auto; filter:drop-shadow(0 2px 14px rgba(0,0,0,0.8)); cursor:pointer; }
.map-user-overlay { position:absolute; top:46px; right:10px; z-index:500; display:none; align-items:center; gap:0.45rem; background:rgba(10,24,16,0.82); backdrop-filter:blur(8px); border:1px solid rgba(255,255,255,0.1); border-radius:40px; padding:0.25rem 0.6rem 0.25rem 0.25rem; cursor:pointer; transition:background 0.2s; }
.map-user-overlay:hover { background:rgba(10,24,16,0.95); border-color:var(--amber); }
.map-user-overlay .nav-avatar-img { width:28px; height:28px; border-radius:50%; background:var(--forest2); display:flex; align-items:center; justify-content:center; font-family:'Oswald',sans-serif; font-size:0.7rem; color:white; border:2px solid var(--amber); overflow:hidden; }
.map-user-overlay .nav-user-name { font-family:'Oswald',sans-serif; font-size:0.65rem; letter-spacing:1.5px; text-transform:uppercase; color:rgba(255,255,255,0.88); }
.map-center-btn { position:absolute; top:114px; left:10px; z-index:500; width:34px; height:34px; background:rgba(10,24,16,0.82); backdrop-filter:blur(6px); color:#c8e6d4; border:1px solid var(--forest2); border-radius:4px; font-size:1.15rem; cursor:pointer; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 8px rgba(0,0,0,0.35); transition:background 0.15s; }
.map-center-btn:hover { background:var(--forest); }
.map-center-btn.gps-active { color:#4ade80; border-color:#4ade80; }
.map-fullscreen-btn { position:absolute; top:156px; left:10px; z-index:500; width:34px; height:34px; background:rgba(10,24,16,0.82); backdrop-filter:blur(6px); color:#c8e6d4; border:1px solid var(--forest2); border-radius:4px; font-size:1.1rem; cursor:pointer; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 8px rgba(0,0,0,0.35); transition:background 0.15s; }
.map-fullscreen-btn:hover { background:var(--forest); }
.route-layout.map-full .sidebar-toggle { display:none; }
.route-layout.map-full { grid-template-columns:0px 1fr !important; }
.screen-selector { position:absolute; top:160px; right:10px; z-index:2000; display:flex; flex-direction:column; gap:4px; pointer-events:auto; }
.sel-btn { background:rgba(10,24,16,0.9); color:var(--parchment); border:1px solid rgba(168,200,184,0.35); padding:0.38rem 0.85rem; font-family:'Oswald',sans-serif; font-size:0.65rem; letter-spacing:1.2px; text-transform:uppercase; cursor:pointer; backdrop-filter:blur(6px); border-radius:3px; white-space:nowrap; box-shadow:0 2px 8px rgba(0,0,0,0.4); transition:opacity 0.2s; }
.sel-btn.active { border-color:var(--amber); color:var(--amber); }
.sel-btn:hover  { background:rgba(42,102,68,0.82); border-color:var(--forest2); }
.sel-btn.locked { opacity:0.35; cursor:not-allowed; pointer-events:none; }
.day-plan { padding:0.8rem; }
.day-block { margin-bottom:1rem; }
.day-block-hdr { display:flex; align-items:center; gap:0.6rem; background:var(--forest); color:white; padding:0.5rem 0.8rem; margin-bottom:0.5rem; }
.day-block-hdr span { font-family:'Oswald',sans-serif; font-size:0.72rem; letter-spacing:2px; text-transform:uppercase; }
.day-block-hdr .day-km { margin-left:auto; font-size:0.65rem; opacity:0.7; }
.day-stop { display:flex; gap:0.7rem; align-items:flex-start; padding:0.55rem 0.6rem; border-left:2px solid var(--border); margin-left:0.5rem; margin-bottom:0.2rem; cursor:pointer; position:relative; }
.day-stop::before { content:''; position:absolute; left:-5px; top:0.8rem; width:8px; height:8px; border-radius:50%; background:var(--border); border:2px solid var(--cream); }
.day-stop.meal::before  { background:var(--rust); }
.day-stop.sleep::before { background:var(--forest2); }
.day-stop.visit::before { background:var(--teal); }
.day-stop:hover { background:rgba(26,74,50,0.04); }
.day-stop-time { font-family:'Oswald',sans-serif; font-size:0.65rem; color:var(--muted); letter-spacing:1px; min-width:38px; padding-top:1px; }
.day-stop-body h5 { font-size:0.82rem; margin-bottom:0.1rem; }
.day-stop-body p  { font-size:0.72rem; color:var(--muted); font-style:italic; }
.day-stop-type { margin-left:auto; font-size:0.75rem; flex-shrink:0; }
.rumbos-board { padding:0.75rem; }
.rumbos-board h3 { font-family:'Playfair Display',serif; font-size:1rem; margin-bottom:0.1rem; }
.rumbos-board .lb-sub { font-style:italic; font-size:0.75rem; color:var(--muted); margin-bottom:0.75rem; }
.lb-row { display:flex; align-items:center; gap:0.6rem; padding:0.5rem 0; border-bottom:1px solid var(--border); font-size:0.82rem; }
.lb-pos { font-family:'Oswald',sans-serif; font-size:0.75rem; color:var(--muted); min-width:1.4rem; text-align:center; }
.lb-pos.gold { color:#f0b429; font-weight:700; } .lb-pos.silver { color:#9e9e9e; font-weight:700; } .lb-pos.bronze { color:#cd7f32; font-weight:700; }
.lb-name { flex:1; } .lb-km { font-size:0.72rem; color:var(--muted); }
.lb-score { font-family:'Oswald',sans-serif; font-weight:600; color:var(--amber); min-width:3.5rem; text-align:right; }
.lb-you { background:rgba(232,160,48,0.08); border-radius:3px; padding:0.5rem 0.3rem; }
.rumbos-rules { margin-top:0.75rem; padding:0.6rem 0.75rem; background:var(--aged); border-radius:3px; font-size:0.75rem; color:var(--muted); }
.day-time-bar { display:flex; align-items:center; margin-bottom:0.75rem; background:var(--cream); border:1px solid var(--border); border-radius:4px; overflow:hidden; font-size:0.72rem; }
.dtb-item { display:flex; flex-direction:column; align-items:center; padding:0.5rem 0.6rem; flex:1; border-right:1px solid var(--border); gap:1px; }
.dtb-item.drive { background:rgba(42,102,68,0.07); } .dtb-item.visit { background:rgba(232,160,48,0.07); } .dtb-item.free  { background:rgba(59,130,246,0.07); }
.dtb-icon { font-size:0.95rem; } .dtb-val { font-family:'Oswald',sans-serif; font-size:0.82rem; font-weight:700; color:var(--ink); } .dtb-lbl { font-size:0.6rem; color:var(--muted); }
.dtb-avg { padding:0 0.75rem; color:var(--muted); font-size:0.65rem; font-family:'Oswald',sans-serif; letter-spacing:1px; white-space:nowrap; border-left:1px solid var(--border); display:flex; align-items:center; }
.day-adapt-badge { display:inline-block; margin-top:0.4rem; font-family:'Oswald',sans-serif; font-size:0.62rem; letter-spacing:1.5px; text-transform:uppercase; color:var(--rust); background:rgba(217,79,34,0.1); border:1px solid rgba(217,79,34,0.3); padding:0.15rem 0.5rem; border-radius:2px; }
.sponsor-badge { display:inline-flex; align-items:center; gap:0.3rem; background:#fffbe8; border:1px solid #e8c840; font-family:'Oswald',sans-serif; font-size:0.6rem; letter-spacing:1.5px; text-transform:uppercase; color:#8a7010; padding:0.1rem 0.4rem; border-radius:2px; margin-left:0.3rem; }
.sponsor-badge::before { content:'★'; color:#e8c840; font-size:0.7rem; }
.rumbos-toast { position:fixed; bottom:5.5rem; left:50%; transform:translateX(-50%); background:var(--dark); color:var(--amber); padding:0.5rem 1.4rem; border-radius:3px; z-index:9998; font-family:'Oswald',sans-serif; font-size:0.82rem; letter-spacing:1.5px; border:1px solid rgba(232,160,48,0.35); animation:slideUp 0.3s ease; white-space:nowrap; }
@keyframes slideUp { from{transform:translateX(-50%) translateY(20px);opacity:0} to{transform:translateX(-50%) translateY(0);opacity:1} }
.login-overlay { position:fixed; inset:0; z-index:4000; background:rgba(5,15,10,0.88); backdrop-filter:blur(12px); display:none; align-items:center; justify-content:center; padding:1rem; }
.login-overlay.visible { display:flex; }
.login-box { background:var(--parchment); max-width:400px; width:100%; padding:2.5rem 2rem; position:relative; }
.login-close { position:absolute; top:1rem; right:1rem; background:none; border:none; cursor:pointer; color:var(--muted); font-size:1rem; padding:0.2rem 0.5rem; }
.login-logo { text-align:center; margin-bottom:1.2rem; }
.login-title { font-family:'Playfair Display',serif; font-size:1.6rem; font-style:italic; text-align:center; margin-bottom:0.3rem; }
.login-sub { text-align:center; color:var(--muted); font-style:italic; font-size:0.85rem; margin-bottom:1.5rem; }
.login-google { width:100%; padding:0.75rem; margin-bottom:1rem; background:white; border:1px solid var(--border); cursor:pointer; font-family:'Oswald',sans-serif; font-size:0.8rem; letter-spacing:1.5px; text-transform:uppercase; display:flex; align-items:center; justify-content:center; gap:0.6rem; }
.login-google:hover { background:var(--aged); }
.login-divider { display:flex; align-items:center; gap:0.8rem; margin-bottom:1rem; color:var(--muted); font-size:0.75rem; }
.login-divider::before,.login-divider::after { content:''; flex:1; height:1px; background:var(--border); }
.login-input { width:100%; border:1px solid var(--border); padding:0.7rem 0.9rem; font-family:'Libre Baskerville',serif; font-size:0.88rem; margin-bottom:0.75rem; background:white; color:var(--ink); }
.login-input:focus { outline:none; border-color:var(--amber); }
.login-submit { width:100%; background:var(--rust); color:white; border:none; padding:0.8rem; font-family:'Oswald',sans-serif; font-size:0.82rem; letter-spacing:2px; text-transform:uppercase; cursor:pointer; margin-bottom:1rem; }
.login-submit:hover { background:#b83c18; }
.login-footer { text-align:center; font-size:0.78rem; color:var(--muted); }
.login-footer a { color:var(--rust); text-decoration:none; cursor:pointer; }
@media (max-width:1024px) {
  .route-layout { grid-template-columns:340px 1fr; }
  .route-layout:not(.sidebar-collapsed) .sidebar-toggle { left:340px; }
}
@media (max-width:768px) {
  body { overflow:auto; }
  .route-layout { grid-template-columns:1fr; grid-template-rows:auto 1fr; height:100svh; }
  .sidebar { grid-column:1; grid-row:1; max-height:58vh; overflow-y:auto; }
  .map-area { grid-column:1; grid-row:2; height:42vh; }
  .sidebar-toggle { display:none !important; }
}
</style>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>
<body>

<!-- LOGIN MODAL -->
<div class="login-overlay" id="login-modal" onclick="if(event.target===this)closeLoginModal()">
  <div class="login-box">
    <button class="login-close" onclick="closeLoginModal()">&#x2715;</button>
    <div class="login-logo"><img src="/logo.png" alt="TrotaRoad" style="height:56px"></div>
    <div id="view-login">
      <h2 class="login-title">Entra en TrotaRoad</h2>
      <p class="login-sub">Tu cuaderno de ruta te espera</p>
      <button class="login-google" onclick="loginWithGoogle()">
        <svg style="width:18px;height:18px;flex-shrink:0" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
        Continuar con Google
      </button>
      <div class="login-divider"><span>o con email</span></div>
      <input class="login-input" id="login-email" type="email" placeholder="correo@ejemplo.com" autocomplete="email">
      <input class="login-input" id="login-pass" type="password" placeholder="Contrasena" autocomplete="current-password">
      <div id="login-error" style="display:none;color:var(--rust);font-size:0.8rem;margin-bottom:0.6rem;text-align:center"></div>
      <button class="login-submit" id="login-submit-btn" onclick="doLogin()">Entrar</button>
      <div class="login-footer">No tienes cuenta? <a onclick="showRegister();return false">Crear cuenta gratis</a></div>
    </div>
    <div id="view-register" style="display:none">
      <h2 class="login-title">Crear cuenta</h2>
      <p class="login-sub">Empieza a trotar -- es gratis</p>
      <button class="login-google" onclick="loginWithGoogle()">
        <svg style="width:18px;height:18px;flex-shrink:0" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
        Registrarse con Google
      </button>
      <div class="login-divider"><span>o con email</span></div>
      <input class="login-input" id="reg-nombre" type="text" placeholder="Tu nombre" autocomplete="name">
      <input class="login-input" id="reg-email" type="email" placeholder="correo@ejemplo.com" autocomplete="email">
      <input class="login-input" id="reg-pass" type="password" placeholder="Contrasena (min. 8 caracteres)" autocomplete="new-password">
      <input class="login-input" id="reg-pass2" type="password" placeholder="Repite la contrasena" autocomplete="new-password">
      <div id="reg-error" style="display:none;color:var(--rust);font-size:0.8rem;margin-bottom:0.6rem;text-align:center"></div>
      <button class="login-submit" id="reg-submit-btn" onclick="doRegister()">Crear cuenta</button>
      <div class="login-footer">Ya tienes cuenta? <a onclick="showLogin();return false">Entrar</a></div>
    </div>
  </div>
</div>

<!-- ROUTE LAYOUT — always visible, map boots with real dimensions -->
<div class="route-layout" id="route-layout">
  <button class="sidebar-toggle" id="sidebar-toggle" onclick="toggleSidebar()" title="Contraer / expandir panel">&lsaquo;</button>

  <div class="sidebar">
    <div class="sidebar-hdr">
      <div style="display:flex;align-items:center;gap:0.4rem;margin-bottom:0.55rem">
        <button class="back-btn" onclick="location.href='/'">&#x2190; Inicio</button>
        <button class="route-bookmark-btn" id="route-bookmark-btn" onclick="toggleGuardarRuta()" title="Guardar mi ruta" style="margin-left:auto">
          <span class="save-ico">&#x2665;</span><span class="save-lbl">Mi ruta</span>
        </button>
        <button class="route-delete-btn" id="route-delete-btn" onclick="eliminarMiRuta()" title="Eliminar ruta guardada" style="display:none">&#x2715;</button>
      </div>
      <h2 id="sidebar-title">Cargando ruta&hellip;</h2>
      <p id="sidebar-sub"></p>
      <div style="font-size:0.6rem;color:rgba(0,0,0,0.55);letter-spacing:0.5px;margin-top:0.2rem;font-family:'Oswald',sans-serif">v2026.05.16-AR</div>
      <div class="stats-collapsible" id="stats-collapsible">
        <button class="stats-toggle-btn" onclick="toggleStatsPanel()">
          <span class="stats-summary-txt" id="stats-summary-line">Calculando&hellip;</span>
          <span class="stats-caret" id="stats-caret">&#x25B2;</span>
        </button>
        <div class="stats-body" id="stats-body">
          <div class="route-stats">
            <div class="stat"><div class="v" id="stat-km">--</div><div class="l">km</div></div>
            <div class="stat"><div class="v" id="stat-paradas">--</div><div class="l">paradas</div></div>
            <div class="stat"><div class="v" id="stat-kmpdia">--</div><div class="l">km/dia</div></div>
            <div class="stat"><div class="v" id="stat-dias-v">--</div><div class="l">dias</div></div>
          </div>
          <div class="day-picker">
            <div class="day-picker-ctrl">
              <button class="day-btn" onclick="changeDays(-1)">&#x2212;</button>
              <div><div class="day-num" id="day-num">2</div><div class="day-unit">dias</div></div>
              <button class="day-btn" onclick="changeDays(1)">+</button>
            </div>
            <button class="reverse-btn" id="reverse-btn" onclick="toggleRouteDirection()">&#x21C4; Invertir</button>
          </div>
          <span class="day-adapt-badge" id="adapt-badge" style="display:none"></span>

          <!-- PANEL DE INTERESES — mismo cuadro que los stats, colapsa y expande junto -->
          <div class="intereses-panel" id="intereses-panel" style="display:none">
            <div class="intereses-titulo">
              <span>Tus preferencias de viaje</span>
            </div>
            <div class="intereses-barras-body">
              <div class="barras-grid" id="barras-grid"></div>
              <button class="generar-camino-btn" id="generar-camino-btn" onclick="generarMiCamino()">
                <span class="gcb-ico">✦</span> Genera mi camino
              </button>
              <button class="manual-camino-btn" onclick="escogerManualmente()">
                ↗ Escojo mi camino
              </button>
            </div>
          </div>
        </div>

      </div>
    </div>

    <!-- Estado de comprobación: visible mientras se consulta si hay ruta guardada -->
    <div class="sidebar-checking" id="sidebar-checking">
      <div class="sidebar-checking-spin"></div>
      <span>Cargando tu ruta&hellip;</span>
    </div>

    <!-- CONTENT AREA — oculto hasta que se genera el camino -->
    <div class="content-area" id="content-area">
      <div class="tabs" id="tabs-bar">
        <button class="tab-btn active" id="tab-btn-camino"       onclick="switchTab('camino',event)">Camino</button>
        <button class="tab-btn tab-loading" id="tab-btn-visitar" onclick="switchTab('visitar',event)">Visitar</button>
        <button class="tab-btn" id="tab-btn-actividades"         onclick="switchTab('actividades',event)">Actividades</button>
        <button class="tab-btn tab-loading" id="tab-btn-comerdormir" onclick="switchTab('comerdormir',event)">Comer &amp; Dormir</button>
        <button class="tab-foto-toggle on" id="tab-btn-fotos" onclick="_toggleFotosGlobal()" title="Mostrar / ocultar fotos en POIs"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg></button>
        <button class="tab-btn" id="tab-btn-etapas"  onclick="switchTab('etapas',event)" style="display:none">Días</button>
      </div>

      <!-- CAMINO tab -->
      <div class="tab-content active" id="tab-camino">
        <div class="camino-ia-header">
          <span class="camino-ia-info" id="camino-ia-info">Tu guía de ruta</span>
          <button class="camino-filter-btn" id="camino-filter-btn" onclick="_caminoFilterBtnClick()">Favoritos</button>
        </div>
        <div class="camino-list" id="content-camino">
          <div style="padding:2rem;text-align:center;color:var(--muted);font-style:italic">Genera tu camino para ver la guía personalizada.</div>
        </div>
      </div>

      <!-- ACTIVIDADES tab -->
      <div class="tab-content" id="tab-actividades">
        <div class="poi-list" id="content-actividades">
          <div style="padding:2rem 1.5rem;text-align:center;color:var(--muted)">
            <div style="font-size:2rem;margin-bottom:0.75rem">🏔</div>
            <p style="font-size:0.82rem;font-style:italic">Actividades y experiencias en ruta — próximamente.</p>
          </div>
        </div>
      </div>

      <!-- COMER & DORMIR tab (unificado) -->
      <div class="tab-content" id="tab-comerdormir">
        <div class="cd-selector-bar">
          <div class="vsf-modo">
            <button class="vsf-modo-btn active" id="cd-btn-comer"  onclick="_setComerDormir('comer')">&#x1F37D; Comer</button>
            <button class="vsf-modo-btn"         id="cd-btn-dormir" onclick="_setComerDormir('dormir')">&#x1F6CF; Dormir</button>
          </div>
        </div>
        <!-- Panel COMER -->
        <div class="cd-panel active" id="cd-panel-comer">
          <div class="lugares-header">
            <div class="lugares-header-row1">
              <span class="lugares-titulo">D&oacute;nde comer</span>
              <span class="lugares-gmap-badge">Google Maps</span>
            </div>
            <div class="lugares-radio-row">
              <span class="lugares-lbl">Radio</span>
              <input type="range" id="comer-radio" class="lugares-radio-slider" min="1" max="50" value="15"
                     oninput="document.getElementById('comer-radio-val').textContent=this.value">
              <span id="comer-radio-val" class="lugares-radio-val">15</span>
              <span class="lugares-radio-unit">km</span>
            </div>
            <div class="lugares-loc-row">
              <input type="text" id="comer-localidad" class="lugares-loc-input"
                     placeholder="Localidad (opcional, p.ej. Oviedo)"
                     onkeydown="if(event.key==='Enter')loadLugares('comida')">
              <button class="lugares-buscar-btn" onclick="loadLugares('comida')">Buscar</button>
            </div>
          </div>
          <div class="poi-list" id="content-comer">
            <div class="recom-placeholder" id="comer-placeholder">
              <div class="recom-placeholder-icon">&#x1F37D;</div>
              <p>Escribe una localidad o activa el GPS<br>para ver restaurantes cerca.</p>
            </div>
          </div>
        </div>
        <!-- Panel DORMIR -->
        <div class="cd-panel" id="cd-panel-dormir">
          <div class="lugares-header">
            <div class="lugares-header-row1">
              <span class="lugares-titulo">D&oacute;nde dormir</span>
              <span class="lugares-gmap-badge">Google Maps</span>
            </div>
            <div class="lugares-radio-row">
              <span class="lugares-lbl">Radio</span>
              <input type="range" id="dormir-radio" class="lugares-radio-slider" min="1" max="50" value="15"
                     oninput="document.getElementById('dormir-radio-val').textContent=this.value">
              <span id="dormir-radio-val" class="lugares-radio-val">15</span>
              <span class="lugares-radio-unit">km</span>
            </div>
            <div class="lugares-loc-row">
              <input type="text" id="dormir-localidad" class="lugares-loc-input"
                     placeholder="Localidad (opcional, p.ej. Santander)"
                     onkeydown="if(event.key==='Enter')loadLugares('dormir')">
              <button class="lugares-buscar-btn" onclick="loadLugares('dormir')">Buscar</button>
            </div>
          </div>
          <div class="poi-list" id="content-dormir">
            <div class="recom-placeholder" id="dormir-placeholder">
              <div class="recom-placeholder-icon">&#x1F6CF;</div>
              <p>Escribe una localidad o activa el GPS<br>para ver alojamientos cerca.</p>
            </div>
          </div>
        </div>
      </div>

      <!-- VISITAR tab -->
      <div class="tab-content" id="tab-visitar">
        <div class="poi-list" id="content-visitar">
          <div style="padding:2rem;text-align:center;color:var(--muted);font-style:italic">Generando sugerencias…</div>
        </div>
      </div>

      <!-- ETAPAS tab -->
      <div class="tab-content" id="tab-etapas">
        <div class="day-plan" id="day-plan-content"></div>
      </div>
      <!-- Panel detalle completo de POI -->
      <div class="poi-side-panel" id="poi-side-panel"></div>
    </div><!-- /content-area -->

  </div><!-- /sidebar -->

  <!-- PANEL FOTOS (modo manual Visitar, escritorio/tablet) -->
  <div class="poi-photos-panel" id="poi-photos-panel"></div>

  <!-- MAP AREA -->
  <div class="map-area">
    <div class="map-logo-overlay">
      <img src="/logo.png" alt="TrotaRoad" onclick="location.href='/'" title="Inicio">
    </div>
    <div class="map-user-overlay" id="map-user-overlay" onclick="openLoginModal()">
      <div class="nav-avatar-img" id="map-avatar">A</div>
      <span class="nav-user-name" id="map-nombre">Entrar</span>
    </div>
    <div class="gps-bar">
      <button class="gps-btn gps-off" id="gps-btn" onclick="toggleGps()" title="Activar GPS">&#x2299;</button>
      <span class="gps-txt">Estas en: <strong id="gps-pos-txt">km 0 - Inicio</strong></span>
      <span class="gps-txt" style="margin-left:auto">Proximo: <strong id="gps-next-txt">--</strong></span>
    </div>
    <div id="map"></div>
    <div class="rumbos-live" id="rumbos-live" title="Mis Rumbos acumulados">
      <img class="ll-icon" src="/rumbitos.png" alt="Rumbos">
      <span class="ll-val" id="ll-val">0 <small style="font-size:0.6em;opacity:0.7">RMBS</small></span>
    </div>
    <!-- Botones flotantes de acción -->
    <div class="screen-selector">
      <button class="sel-btn locked" id="btn-hacer-ruta" onclick="hacerRuta()">&#x1F697; Hacer ruta</button>
      <button class="sel-btn locked" id="btn-roadbook" onclick="_abrirRoadbook()">&#x1F5FA; Roadbook</button>
      <button class="sel-btn locked" id="btn-diario" onclick="_abrirDiario()">&#x1F4D3; Diario</button>
      <button class="sel-btn locked" id="btn-notas" onclick="_abrirNotas()">&#x270F; Notas</button>
    </div>
    <button class="map-center-btn" id="map-center-btn" onclick="centerMapOnGps()" title="Centrar en mi ubicacion">&#x25CE;</button>
    <button class="map-fullscreen-btn" id="map-fullscreen-btn" onclick="toggleMapFullscreen()" title="Ampliar mapa">&#x26F6;</button>
    <div class="elevation-strip">
      <div class="elev-mode-bar">
        <button class="elev-mode-btn" id="elev-btn-elev" onclick="setElevMode('elev',this)">Elevacion</button>
        <button class="elev-mode-btn active" id="elev-btn-prog" onclick="setElevMode('prog',this)">Progreso</button>
      </div>
      <div id="elev-mode-elev" style="display:none;align-items:flex-end;flex:1;overflow:hidden;height:100%">
        <div class="elev-chart" id="elev-chart"></div>
      </div>
      <div id="elev-mode-prog" style="display:flex;align-items:center;flex:1;gap:0.5rem">
        <div class="elev-progress-wrap">
          <div class="elev-progress-track">
            <div class="elev-seg-bg"  id="elev-seg-bg"></div>
            <div class="elev-future"  id="elev-future"></div>
            <div class="elev-pos-dot" id="elev-pos-dot"></div>
          </div>
          <span class="elev-progress-pct" id="elev-prog-pct">0%</span>
        </div>
        <span class="elev-lbl" id="elev-prog-km">0 / 0 km</span>
      </div>
    </div>
  </div><!-- /map-area -->
</div><!-- /route-layout -->


<script>
const SLUG = '<?= $slug ?>';
let currentRoute = SLUG;
let currentDays = 2;
let routeReversed = false;
window._rutaInvertida = false;

const ROUTES = {

  ni: {
    id: 'ni',
    title: 'N-I: Madrid — Burgos',
    sub: 'La ruta del norte, entre mesetas y sierras',
    km: 245, paradas: 9, desnivel: '+1.240',
    maxDays: 3,
    center: [41.2, -3.7], zoom: 8,
    gpsPos: [40.960, -3.595], gpsTxt: 'km 52 · Puerto de Somosierra',
    gpsNext: 'Mesón La Posada — 4 km',
    route: [
      [40.416,-3.704],[40.584,-3.622],[40.890,-3.608],
      [41.152,-3.690],[41.370,-3.700],[41.620,-3.760],[42.340,-3.703]
    ],
    pois: [
      { ll:[40.890,-3.608], icon:'🍽', name:'Mesón La Posada', km:48 },
      { ll:[41.370,-3.700], icon:'🏰', name:'Aranda de Duero', km:67 },
      { ll:[41.620,-3.760], icon:'🏨', name:'Parador de Lerma', km:120 },
      { ll:[42.340,-3.703], icon:'🏛', name:'Catedral de Burgos', km:245 },
    ],
    elev: [720,740,780,860,980,1200,1440,1200,960,840,800,780,760,750,745,755,810,870],
    startLabel: 'Madrid', endLabel: 'Burgos',
    camino: [
      { km:0, icon:'🏙', type:'story', label:'Historia de la ruta',
        title:'La N-I: el camino del norte',
        txt:'Trazada sobre la antigua Calzada romana, unía Madrid con Irún desde el siglo XVIII. Durante décadas fue la arteria del transporte peninsular antes de que la autopista la dejara en silencio.' },
      { km:42, icon:'🌿', type:'feel', label:'Sensación',
        title:'La sierra empieza a asomarse',
        txt:'La vegetación cambia. El asfalto sube. El coche respira diferente. Aquí dejas Madrid atrás de verdad — no antes.' },
      { km:78, icon:'⛰', type:'view', label:'Mirador',
        title:'Puerto de Somosierra — Para aquí',
        txt:'1.444 metros. A tu izquierda, la vertiente madrileña. A tu derecha, Castilla abierta hasta donde alcanza la vista. No hay prisa que justifique no parar.' },
      { km:82, icon:'🛣', type:'drive', label:'Placer de conducir',
        title:'El descenso a Castilla',
        txt:'10 kilómetros de curvas abiertas con la meseta abriéndose ante ti. Baja una marcha. Disfruta. Esta es la razón por la que existe TrotaRoad.' },
      { km:115, icon:'🌾', type:'feel', label:'Sensación',
        title:'La meseta castellana',
        txt:'La recta interminable, el horizonte plano, el silencio. Esto que la gente llama aburrido es en realidad meditación en movimiento. Dale una oportunidad.' },
      { km:158, icon:'🏘', type:'story', label:'Historia viva',
        title:'Los pueblos de la carretera',
        txt:'Covarrubias, Quintanilla, Lerma. Pueblos que crecieron gracias a la N-I y que hoy duermen en ella. Entra por la calle mayor aunque no tengas motivo.' },
      { km:210, icon:'🌅', type:'view', label:'Momento dorado',
        title:'Atardecer sobre el Arlanza',
        txt:'Si calculas bien los tiempos, este tramo al atardecer tiene una luz que no se paga con dinero. Organiza tu etapa para llegar aquí entre las 18:00 y las 20:00.' },
      { km:245, icon:'🏰', type:'story', label:'El destino (que no importa)',
        title:'Burgos — has llegado, pero ya lo tenías todo',
        txt:'La catedral es magnífica. Pero lo mejor del viaje ya ocurrió en el camino. Siempre ocurre en el camino.',
        inv:{ label:'El inicio (que lo es todo)', title:'Burgos — aquí empieza todo', txt:'La catedral a la espalda, la N-I delante. Doscientos cuarenta y cinco kilómetros hasta Madrid entre mesetas, pinares y curvas de sierra. Lo mejor aún no ha ocurrido.' }},
    ],
    comer: [
      { icon:'🍽', km:'km 48', lugar:'Buitrago del Lozoya', name:'Mesón La Posada del Camino', sponsor:true, desc:'Lechazo churro al horno. Cocina castellana de verdad.', tr:9.2, gm:4.6, gmc:312, active:true },
      { icon:'☕', km:'km 130', lugar:'Cerezo de Abajo', name:'Bar El Cruce', desc:'Café y bocata de jamón. Sin pretensiones. Sin decepciones.', tr:7.4, gm:4.1, gmc:88 },
      { icon:'🍷', km:'km 189', lugar:'Burgos ciudad', name:'Casa Ojeda', desc:'Morcilla, queso y Ribera del Duero. Clásico desde 1912.', tr:8.8, gm:4.4, gmc:1204 },
    ],
    dormir: [
      { icon:'🏨', km:'km 127', lugar:'Lerma', name:'Parador de Lerma', desc:'Palacio ducal del s. XVII. Fin de etapa con historia.', tr:9.5, gm:4.7, gmc:2341 },
      { icon:'🏡', km:'km 120', lugar:'Valle del Arlanza', name:'Casa Rural El Molino', desc:'A orillas del río. Desayuno casero. Silencio garantizado.', tr:8.1, gm:4.3, gmc:47 },
      { icon:'🏰', km:'km 245', lugar:'Burgos', name:'Hotel Norte y Londres', desc:'Frente a la catedral. Viajeros ilustres desde 1902.', tr:8.6, gm:4.2, gmc:891 },
    ],
    visitar: [
      { icon:'🏰', km:'km 67', lugar:'Aranda de Duero', name:'Bodegas subterráneas', desc:'Red de galerías del s. XIV bajo el casco histórico.', tr:8.3, gm:4.5, gmc:674 },
      { icon:'⛪', km:'km 120', lugar:'Desvío 18 km', name:'Monasterio de Santo Domingo de Silos', desc:'Canto gregoriano y claustro románico único en Europa.', tr:9.8, gm:4.8, gmc:3102 },
      { icon:'🏛', km:'km 245', lugar:'Burgos', name:'Catedral de Santa María', desc:'Gótico español en estado puro. Patrimonio de la Humanidad.', tr:9.9, gm:4.9, gmc:18430 },
    ],
    plans: {
      1: [
        { day:1, label:'Día 1 — Madrid › Burgos', km:'245 km', stops:[
          { time:'08:00', icon:'🍳', cls:'meal',  name:'Desayuno en Madrid', desc:'Café y tostada antes de salir' },
          { time:'09:30', icon:'⛽', cls:'visit', name:'Puerto de Somosierra', desc:'Primera parada panorámica · km 78' },
          { time:'11:00', icon:'🍽', cls:'meal',  name:'Mesón La Posada', desc:'Almuerzo temprano · km 48' },
          { time:'14:00', icon:'🏰', cls:'visit', name:'Aranda de Duero', desc:'Bodegas subterráneas · km 67' },
          { time:'16:30', icon:'🏛', cls:'visit', name:'Catedral de Burgos', desc:'Visita rápida · km 245' },
          { time:'20:00', icon:'🍷', cls:'meal',  name:'Cena en Casa Ojeda', desc:'Morcilla y Ribera del Duero' },
          { time:'22:00', icon:'🏨', cls:'sleep', name:'Hotel Norte y Londres', desc:'Noche en Burgos' },
        ]}
      ],
      2: [
        { day:1, label:'Día 1 — Madrid › Lerma', km:'127 km', stops:[
          { time:'09:00', icon:'🍳', cls:'meal',  name:'Desayuno en Madrid', desc:'Café antes de salir' },
          { time:'10:30', icon:'⛽', cls:'visit', name:'Puerto de Somosierra', desc:'Parada panorámica · km 78' },
          { time:'13:00', icon:'🍽', cls:'meal',  name:'Mesón La Posada', desc:'Lechazo churro · km 48' },
          { time:'16:00', icon:'🏰', cls:'visit', name:'Aranda de Duero', desc:'Bodegas medievales · km 67' },
          { time:'19:00', icon:'🚶', cls:'visit', name:'Lerma', desc:'Paseo por el centro · km 127' },
          { time:'21:00', icon:'🍷', cls:'meal',  name:'Cena en el Parador', desc:'Cocina castellana' },
          { time:'23:00', icon:'🏨', cls:'sleep', name:'Parador de Lerma', desc:'Palacio ducal del s. XVII' },
        ]},
        { day:2, label:'Día 2 — Lerma › Burgos', km:'118 km', stops:[
          { time:'09:00', icon:'🍳', cls:'meal',  name:'Desayuno en el Parador', desc:'Incluido en la estancia' },
          { time:'10:30', icon:'⛪', cls:'visit', name:'Sto. Domingo de Silos', desc:'Desvío 18 km · claustro románico' },
          { time:'13:00', icon:'🌿', cls:'visit', name:'Valle del Arlanza', desc:'Ruta paisajística · km 170' },
          { time:'14:30', icon:'🍽', cls:'meal',  name:'Casa Rural El Molino', desc:'Menú del día · km 190' },
          { time:'17:00', icon:'🏛', cls:'visit', name:'Catedral de Burgos', desc:'Patrimonio UNESCO · km 245' },
          { time:'20:30', icon:'🍷', cls:'meal',  name:'Cena en Casa Ojeda', desc:'Morcilla de Burgos' },
        ]}
      ],
      3: [
        { day:1, label:'Día 1 — Madrid › Buitrago', km:'55 km', stops:[
          { time:'10:00', icon:'🍳', cls:'meal',  name:'Desayuno tranquilo', desc:'Sin prisas, es un viaje largo' },
          { time:'11:30', icon:'🏰', cls:'visit', name:'Buitrago del Lozoya', desc:'Villa medieval amurallada · km 55' },
          { time:'14:00', icon:'🍽', cls:'meal',  name:'Mesón La Posada', desc:'Lechazo y callos · km 48' },
          { time:'17:00', icon:'⛰', cls:'visit', name:'Puerto de Somosierra', desc:'Mirador y descanso · km 78' },
          { time:'20:00', icon:'🏡', cls:'sleep', name:'Casa Rural en Buitrago', desc:'Noche tranquila en la sierra' },
        ]},
        { day:2, label:'Día 2 — Buitrago › Lerma', km:'100 km', stops:[
          { time:'09:00', icon:'🍳', cls:'meal',  name:'Desayuno casero', desc:'Incluido en la casa rural' },
          { time:'11:00', icon:'🏰', cls:'visit', name:'Aranda de Duero', desc:'Bodegas subterráneas · km 67' },
          { time:'14:00', icon:'🍽', cls:'meal',  name:'Restaurante en Aranda', desc:'Lechazo de la zona' },
          { time:'16:30', icon:'🌳', cls:'visit', name:'Ruta por el Duero', desc:'Paseo ribereño · km 90' },
          { time:'19:30', icon:'🚶', cls:'visit', name:'Lerma histórica', desc:'Plaza Mayor y palacio' },
          { time:'22:00', icon:'🏨', cls:'sleep', name:'Parador de Lerma', desc:'La noche especial de la ruta' },
        ]},
        { day:3, label:'Día 3 — Lerma › Burgos', km:'90 km', stops:[
          { time:'09:30', icon:'🍳', cls:'meal',  name:'Desayuno en el Parador', desc:'Con vistas al valle' },
          { time:'11:00', icon:'⛪', cls:'visit', name:'Monasterio de Silos', desc:'Canto gregoriano en directo' },
          { time:'14:00', icon:'🍽', cls:'meal',  name:'Bar El Cruce', desc:'Bocata de carretera · km 130' },
          { time:'16:00', icon:'🏛', cls:'visit', name:'Catedral de Burgos', desc:'Sin prisas esta vez · km 245' },
          { time:'19:00', icon:'🎯', cls:'visit', name:'Arco de Santa María', desc:'Paseo por el casco histórico' },
          { time:'21:00', icon:'🍷', cls:'meal',  name:'Cena de cierre', desc:'Casa Ojeda — brindad por la ruta' },
        ]}
      ]
    }
  },

  n120: {
    id: 'n120',
    title: 'N-120: Logroño — Vigo',
    sub: 'Rioja, Bierzo, Las Médulas y la Galicia verde',
    km: 628, paradas: 14, desnivel: '+4.850',
    maxDays: 5,
    center: [42.4, -6.2], zoom: 7,
    gpsPos: [42.467, -2.445], gpsTxt: 'km 0 · Logroño',
    gpsNext: 'Bodega Marqués de Riscal — 48 km',
    route: [
      [42.467,-2.445],[42.440,-2.900],[42.340,-3.703],
      [42.598,-5.571],[42.456,-6.054],[42.548,-6.598],
      [42.395,-6.890],[42.220,-7.340],[42.130,-8.720]
    ],
    pois: [
      { ll:[42.440,-2.900], icon:'🍷', name:'Bodega Riscal', km:48 },
      { ll:[42.598,-5.571], icon:'🦁', name:'León', km:240 },
      { ll:[42.456,-6.054], icon:'⛺', name:'Ponferrada', km:310 },
      { ll:[42.395,-6.890], icon:'🌋', name:'Las Médulas', km:340 },
      { ll:[42.220,-7.340], icon:'♨', name:'Ourense', km:490 },
      { ll:[42.130,-8.720], icon:'⚓', name:'Vigo', km:628 },
    ],
    elev: [380,420,480,560,610,580,520,470,430,500,620,780,720,620,540,480,420,380,340,290,240,200,180,160,140,120,100,80],
    startLabel: 'Logroño', endLabel: 'Vigo',
    gpxFiles: [
      '/gpx/n120/N120-E1.gpx',
      '/gpx/n120/N120-E2.gpx',
      '/gpx/n120/N120-E3.gpx',
      '/gpx/n120/N120-E4.gpx'
    ],
    gpxReversed: true,
    camino: [
      { km:0, icon:'🍷', type:'story', label:'Historia de la ruta',
        title:'La N-120: de la vid al mar',
        txt:'Nació para unir el interior vitivinícola con el Atlántico. Cruza cinco regiones, cuatro idiomas y mil años de historia en poco más de seiscientos kilómetros. Es de las pocas nacionales que mejora con el tiempo.',
        inv:{ title:'La N-120: del mar a la vid', txt:'Nació para unir el Atlántico con el interior vitivinícola. Saliendo de Vigo, la N-120 asciende desde el océano hacia la meseta riojana. Cinco regiones, cuatro idiomas, mil años de historia. Y el vino al final.' }},
      { km:48, icon:'🍇', type:'view', label:'Paisaje de viaje',
        title:'La Rioja — el viñedo sin fin',
        txt:'Durante cuarenta kilómetros la carretera atraviesa un mar de cepas. En otoño, la vendimia tiñe la N-120 de ocre y granate. Baja la ventanilla. Huele a mosto.' },
      { km:95, icon:'🛣', type:'drive', label:'Placer de conducir',
        title:'El paso de La Pedraja — curvas de verdad',
        txt:'La sierra de la Demanda se abre en curvas lentas y pronunciadas. Aquí la carretera antigua supera en disfrute a cualquier autovía. Segundo o tercer engranaje y disfruta.' },
      { km:170, icon:'🏘', type:'story', label:'Historia viva',
        title:'Belorado y los pueblos del Camino de Santiago',
        txt:'La N-120 sigue aquí la misma ruta que peregrinos llevan caminando desde el siglo X. Cada pueblo tiene una iglesia, una fuente y un bar donde el café cuesta un euro veinte.' },
      { km:240, icon:'🦁', type:'view', label:'Ciudad imprescindible',
        title:'León — para aquí al menos dos horas',
        txt:'La catedral gótica con sus vidrieras, el barrio húmedo con sus pinchos, la Plaza Mayor al atardecer. León es de esas ciudades que te hacen plantearte si el destino importa o no.' },
      { km:310, icon:'⛺', type:'story', label:'El Bierzo',
        title:'Ponferrada y el Castillo de los Templarios',
        txt:'Llegamos al Bierzo, un microclima entre montañas donde el vino mencia compite con el mencía gallego. El castillo templario domina la confluencia de ríos. Merece una hora.' },
      { km:340, icon:'🌋', type:'view', label:'Joya UNESCO — No te la saltes',
        title:'Las Médulas — el mayor impacto visual de la ruta',
        txt:'Desvío de 12 km. Las antiguas minas de oro romanas forman un paisaje imposible: montañas rojas horadadas, castañares centenarios, silencio. El punto de inflexión de toda la N-120.' },
      { km:430, icon:'🌿', type:'feel', label:'Cambio de mundo',
        title:'La frontera verde — aquí empieza Galicia',
        txt:'El asfalto se moja. El verde se intensifica. El olor cambia. La N-120 cruza O Cebreiro de forma lateral y cuando bajas al Val do Bibei entiendes por qué los gallegos no quieren que los encuentres.',
        inv:{ title:'La frontera verde — aquí se deja Galicia', txt:'El asfalto se seca. El verde va cediendo. El olor cambia. Dejas atrás O Cebreiro y el Val do Bibei y la carretera empieza a abrirse hacia la meseta castellana.' }},
      { km:490, icon:'♨', type:'view', label:'Parada obligada',
        title:'Ourense — las termas más calientes de Europa',
        txt:'Treinta y dos piscinas termales naturales en pleno centro urbano, gratuitas, abiertas todo el año. El agua sale a 65 grados del suelo. Si no paras aquí a remojarte, no has hecho la N-120.' },
      { km:580, icon:'🌊', type:'feel', label:'Sensación',
        title:'Las Rías Baixas — huele a mar',
        txt:'Los pinares gallegos se abren y aparecen las rías. La N-120 desciende hacia el Atlántico entre muros de piedra y hórreos. Ya casi puedes oír las gaviotas.',
        inv:{ label:'El arranque', title:'Las Rías Baixas — el mar como punto de partida', txt:'Sales de Vigo con el olor a salitre. Los hórreos y los muros de piedra te acompañan mientras la N-120 se aleja del Atlántico y empieza a ganar altitud. Un inicio que se graba.' }},
      { km:628, icon:'⚓', type:'story', label:'El final (que no es el fin)',
        title:'Vigo — el mar como destino y el camino como verdad',
        txt:'Has llegado. Pero lo que importó fueron esos kilómetros de Rioja, esas curvas del Bierzo, ese atardecer en Las Médulas, esas aguas termales de Ourense. Lo de siempre: lo importante es el camino.',
        inv:{ label:'El inicio (que lo es todo)', title:'Vigo — aquí empieza el camino', txt:'Logroño espera al otro lado de seiscientos kilómetros de Galicia, Bierzo, León y La Rioja. No pienses en el destino. Piensa en Las Médulas, en Ourense, en las curvas del Bierzo. Empieza a conducir.' }},
    ],
    comer: [
      { icon:'🍷', km:'km 48', lugar:'Elciego, Álava', name:'Bodega Marqués de Riscal — El Portal', sponsor:true, desc:'Vinos de La Rioja alavesa con menú de temporada. El maridaje perfecto al inicio de la ruta.', tr:9.4, gm:4.7, gmc:892 },
      { icon:'🍖', km:'km 170', lugar:'Belorado, Burgos', name:'Mesón El Camino', desc:'Chuleta de buey y patatas bravas. Bar de peregrinos y viajeros desde 1978.', tr:7.8, gm:4.2, gmc:203 },
      { icon:'🦑', km:'km 240', lugar:'León ciudad', name:'Bar La Competencia', sponsor:true, desc:'El bar de pinchos más famoso del barrio húmedo. Croquetas de jamón ibérico que ganan concursos.', tr:9.1, gm:4.5, gmc:1847 },
      { icon:'🍇', km:'km 310', lugar:'Ponferrada', name:'Restaurante La Violeta', desc:'Cocina del Bierzo: botillo, berza y mencía. La región vinícola más desconocida de España.', tr:8.5, gm:4.3, gmc:541 },
      { icon:'🥘', km:'km 490', lugar:'Ourense', name:'A Taberna do Cunca', desc:'Pulpo á feira, lacón con grelos y Ribeiro blanco. Galicia en el plato desde la primera cucharada.', tr:9.0, gm:4.6, gmc:1123 },
      { icon:'🐙', km:'km 628', lugar:'Vigo', name:'Marisquería O Patio', sponsor:true, desc:'Frente a la ría. Mejillones, nécoras y percebes del día. El colofón que se merece la N-120.', tr:9.3, gm:4.5, gmc:2318 },
    ],
    dormir: [
      { icon:'🏰', km:'km 48', lugar:'Laguardia, Álava', name:'Hospedería Mayor de Migueloa', desc:'Casa palacio del s. XVII en el corazón de La Rioja alavesa. Bodega propia en los sótanos.', tr:9.6, gm:4.8, gmc:673 },
      { icon:'🏨', km:'km 240', lugar:'León', name:'Parador Hostal San Marcos', desc:'Convento del s. XVI, uno de los paradores más monumentales de España. Claustro plateresco irrepetible.', tr:9.8, gm:4.9, gmc:3241 },
      { icon:'🏡', km:'km 340', lugar:'Las Médulas', name:'Casa Rural La Tejedora', desc:'Piedra y madera gallego-leonesa. Desayuno con pan de centeno y mermelada casera. Silencio absoluto.', tr:8.7, gm:4.4, gmc:89 },
      { icon:'🛁', km:'km 490', lugar:'Ourense', name:'Hotel Carris Cardenal Quevedo', desc:'A 200 metros de las termas del Chavasqueira. Piscina termal en el hotel. El mejor descanso de la ruta.', tr:8.9, gm:4.3, gmc:1456 },
      { icon:'⚓', km:'km 628', lugar:'Vigo', name:'Hotel Coia Vigo', desc:'Frente a la Ría de Vigo. Terraza con vistas al Atlántico. El fin de ruta que se merece una noche especial.', tr:8.4, gm:4.2, gmc:978 },
    ],
    visitar: [
      { icon:'🍷', km:'km 48', lugar:'Elciego, Álava', name:'Ciudad del Vino — Marqués de Riscal', desc:'Edificio de Frank Gehry sobre las bodegas más fotografiadas de España. Visita con cata incluida.', tr:9.5, gm:4.6, gmc:4312 },
      { icon:'🏰', km:'km 170', lugar:'Belorado', name:'Castillo medieval y ermita de la Peña', desc:'Ruinas sobre la roca con vistas a los campos de trigo. Entrada libre. Trepada de 15 minutos.', tr:7.9, gm:4.1, gmc:287 },
      { icon:'🦁', km:'km 240', lugar:'León', name:'Catedral de León — Las vidrieras', desc:'1.800 m² de vidrieras medievales. La catedral más luminosa de España. Llegad por la mañana con sol.', tr:9.9, gm:4.9, gmc:22140 },
      { icon:'⛺', km:'km 310', lugar:'Ponferrada', name:'Castillo de los Templarios', desc:'Uno de los castillos medievales mejor conservados de la Península. Domina el Camino de Santiago.', tr:9.2, gm:4.7, gmc:8902 },
      { icon:'🌋', km:'km 340', lugar:'Las Médulas · Desvío 12 km', name:'Las Médulas — Patrimonio de la Humanidad', desc:'Explotación aurífera romana del s. I. Paisaje único en el mundo: montañas rojas y castañares centenarios.', tr:9.9, gm:4.9, gmc:14230 },
      { icon:'♨', km:'km 490', lugar:'Ourense', name:'Termas do Chavasqueira', desc:'Piscinas termales naturales a 65°C en plena ciudad. Gratuitas las exteriores. El secreto mejor guardado de Galicia.', tr:9.7, gm:4.8, gmc:5670 },
      { icon:'🎣', km:'km 580', lugar:'Ribadavia', name:'Casco histórico medieval y barrio judío', desc:'Uno de los barrios judíos medievales mejor conservados de España. Vinos de Ribeiro en cada bodega.', tr:8.6, gm:4.5, gmc:1203 },
      { icon:'⚓', km:'km 628', lugar:'Vigo', name:'Islas Cíes — Reserva Natural', desc:'Las islas con la playa más bonita del mundo según The Guardian. Ferry desde Vigo. Un día aparte.', tr:10.0, gm:4.9, gmc:31450 },
    ],
    plans: {
      3: [
        { day:1, label:'Día 1 — Logroño › León', km:'240 km', stops:[
          { time:'09:00', icon:'☕', cls:'meal',  name:'Desayuno en Logroño', desc:'Café con media en el mercado de abastos' },
          { time:'10:00', icon:'🍇', cls:'visit', name:'Ruta por La Rioja', desc:'Viñedos y bodegas · km 0–80' },
          { time:'12:30', icon:'🍷', cls:'visit', name:'Bodega Marqués de Riscal', desc:'Visita y cata en Elciego · km 48' },
          { time:'14:30', icon:'🍖', cls:'meal',  name:'Mesón El Camino, Belorado', desc:'Chuleta y vino de la zona · km 170' },
          { time:'17:00', icon:'🏰', cls:'visit', name:'Catedral de León', desc:'Vidrieras medievales · km 240' },
          { time:'20:00', icon:'🦑', cls:'meal',  name:'Barrio húmedo de León', desc:'Pinchos y cañas — noche de tapas' },
          { time:'23:00', icon:'🏨', cls:'sleep', name:'Parador San Marcos, León', desc:'El lujo medieval de la ruta' },
        ]},
        { day:2, label:'Día 2 — León › Las Médulas', km:'100 km', stops:[
          { time:'09:30', icon:'🍳', cls:'meal',  name:'Desayuno en el Parador', desc:'Incluido · vistas al claustro' },
          { time:'11:00', icon:'⛺', cls:'visit', name:'Castillo Templario, Ponferrada', desc:'1 hora de visita · km 310' },
          { time:'13:30', icon:'🍇', cls:'visit', name:'Vinos del Bierzo', desc:'Bodega con cata en Villafranca' },
          { time:'15:00', icon:'🍽', cls:'meal',  name:'Restaurante La Violeta', desc:'Botillo del Bierzo · km 310' },
          { time:'17:00', icon:'🌋', cls:'visit', name:'Las Médulas', desc:'2 horas. El momento de la ruta · km 340' },
          { time:'20:30', icon:'🌅', cls:'visit', name:'Mirador de Orellán', desc:'Atardecer sobre las montañas rojas' },
          { time:'22:00', icon:'🏡', cls:'sleep', name:'Casa Rural La Tejedora', desc:'Piedra y silencio · Las Médulas' },
        ]},
        { day:3, label:'Día 3 — Las Médulas › Vigo', km:'290 km', stops:[
          { time:'09:00', icon:'🍳', cls:'meal',  name:'Desayuno casero', desc:'Pan de centeno y mermelada artesana' },
          { time:'11:00', icon:'🌿', cls:'visit', name:'Entrada en Galicia', desc:'O Cebreiro y el cambio de paisaje · km 430' },
          { time:'13:30', icon:'♨', cls:'visit', name:'Termas do Chavasqueira', desc:'Baño termal en Ourense · km 490' },
          { time:'15:30', icon:'🥘', cls:'meal',  name:'A Taberna do Cunca', desc:'Pulpo y Ribeiro blanco · Ourense' },
          { time:'18:00', icon:'🎣', cls:'visit', name:'Ribadavia — barrio judío', desc:'Paseo histórico · km 580' },
          { time:'20:30', icon:'🐙', cls:'meal',  name:'Marisquería O Patio', desc:'Percebes y nécoras frente a la ría · Vigo' },
          { time:'23:00', icon:'⚓', cls:'sleep', name:'Hotel Coia Vigo', desc:'Fin de ruta frente al Atlántico' },
        ]}
      ],
      4: [
        { day:1, label:'Día 1 — Logroño › Burgos', km:'150 km', stops:[
          { time:'09:30', icon:'☕', cls:'meal',  name:'Desayuno en Logroño', desc:'Mercado de San Blas' },
          { time:'11:00', icon:'🍇', cls:'visit', name:'Laguardia y bodegas', desc:'La Rioja alavesa a ritmo lento · km 50' },
          { time:'14:00', icon:'🍷', cls:'meal',  name:'El Portal de Echaurren', desc:'Alta cocina riojana · km 70' },
          { time:'16:00', icon:'🛣', cls:'visit', name:'Puerto de La Pedraja', desc:'Curvas y vistas · km 120' },
          { time:'20:00', icon:'🏛', cls:'visit', name:'Catedral de Burgos', desc:'Patrimonio UNESCO · km 150 desvío' },
          { time:'22:30', icon:'🏨', cls:'sleep', name:'Hotel Norte y Londres', desc:'Junto a la catedral' },
        ]},
        { day:2, label:'Día 2 — Burgos › León', km:'190 km', stops:[
          { time:'09:00', icon:'🍳', cls:'meal',  name:'Desayuno en Burgos', desc:'Café y morcilla — sí, de desayuno' },
          { time:'10:30', icon:'🏘', cls:'visit', name:'Belorado y pueblos del Camino', desc:'Recorrido tranquilo · km 170' },
          { time:'13:00', icon:'🍖', cls:'meal',  name:'Mesón El Camino', desc:'Chuleta de buey · Belorado' },
          { time:'17:00', icon:'🦁', cls:'visit', name:'León — catedral y barrio húmedo', desc:'2–3 horas · km 240' },
          { time:'21:00', icon:'🦑', cls:'meal',  name:'Pinchos en el Húmedo', desc:'Cañas y croquetas' },
          { time:'23:00', icon:'🏨', cls:'sleep', name:'Parador San Marcos', desc:'El lujo que os merecéis' },
        ]},
        { day:3, label:'Día 3 — León › Ourense', km:'250 km', stops:[
          { time:'09:30', icon:'🍳', cls:'meal',  name:'Desayuno en el Parador', desc:'Con el claustro para vosotros solos' },
          { time:'11:00', icon:'⛺', cls:'visit', name:'Castillo Templario, Ponferrada', desc:'km 310' },
          { time:'13:00', icon:'🌋', cls:'visit', name:'Las Médulas', desc:'El punto álgido · km 340' },
          { time:'16:30', icon:'🌿', cls:'visit', name:'Frontera con Galicia', desc:'El mundo cambia aquí · km 430' },
          { time:'18:00', icon:'♨', cls:'visit', name:'Termas de Ourense', desc:'Relax merecido · km 490' },
          { time:'21:00', icon:'🥘', cls:'meal',  name:'A Taberna do Cunca', desc:'Pulpo á feira · Ourense' },
          { time:'23:00', icon:'🛁', cls:'sleep', name:'Hotel Carris Quevedo', desc:'Con piscina termal propia' },
        ]},
        { day:4, label:'Día 4 — Ourense › Vigo', km:'138 km', stops:[
          { time:'10:00', icon:'🍳', cls:'meal',  name:'Desayuno tranquilo', desc:'La última mañana de la ruta' },
          { time:'11:30', icon:'🎣', cls:'visit', name:'Ribadavia — barrio judío', desc:'km 580' },
          { time:'14:00', icon:'🐙', cls:'meal',  name:'Marisquería en las Rías', desc:'Mejillones a pie de ría' },
          { time:'17:00', icon:'🌊', cls:'visit', name:'Baiona — Castillo de Monterreal', desc:'Fortaleza sobre el Atlántico' },
          { time:'20:00', icon:'⚓', cls:'visit', name:'Vigo — el puerto', desc:'Paseo por el casco vello · km 628' },
          { time:'22:00', icon:'🐙', cls:'meal',  name:'O Patio — percebeiros', desc:'Fin de ruta con mar en el plato' },
        ]}
      ],
      5: [
        { day:1, label:'Día 1 — Logroño › Laguardia', km:'55 km', stops:[
          { time:'10:00', icon:'☕', cls:'meal',  name:'Desayuno en Logroño', desc:'Sin prisas — empieza el viaje' },
          { time:'11:30', icon:'🍇', cls:'visit', name:'Bodegas de La Rioja', desc:'Ruta de vinos · km 30–55' },
          { time:'14:00', icon:'🍷', cls:'meal',  name:'Restaurante Marqués de Riscal', desc:'Menú de degustación con maridaje' },
          { time:'17:00', icon:'🏘', cls:'visit', name:'Laguardia medieval', desc:'Murallas y bodega subterránea' },
          { time:'21:00', icon:'🍽', cls:'meal',  name:'Cena en la hospedería', desc:'Productos de la tierra' },
          { time:'23:00', icon:'🏰', cls:'sleep', name:'Hospedería Mayor de Migueloa', desc:'Casa palacio s. XVII' },
        ]},
        { day:2, label:'Día 2 — Laguardia › Burgos', km:'145 km', stops:[
          { time:'09:30', icon:'🍳', cls:'meal',  name:'Desayuno en la bodega', desc:'Incluido' },
          { time:'11:00', icon:'🛣', cls:'visit', name:'Sierra de la Demanda', desc:'Puerto de La Pedraja · km 120' },
          { time:'14:00', icon:'🍖', cls:'meal',  name:'Mesón en Belorado', desc:'Chuleta y vino' },
          { time:'17:00', icon:'🏛', cls:'visit', name:'Catedral de Burgos', desc:'Patrimonio UNESCO' },
          { time:'19:30', icon:'🚶', cls:'visit', name:'Casco histórico de Burgos', desc:'Arco de Santa María y el Cid' },
          { time:'22:00', icon:'🏨', cls:'sleep', name:'Hotel Norte y Londres', desc:'Frente a la catedral' },
        ]},
        { day:3, label:'Día 3 — Burgos › Ponferrada', km:'215 km', stops:[
          { time:'09:00', icon:'🍳', cls:'meal',  name:'Desayuno en Burgos', desc:'Morcilla y café' },
          { time:'11:00', icon:'🏘', cls:'visit', name:'Pueblos del Camino', desc:'Belorado, Villafranca Montes Oca' },
          { time:'14:00', icon:'🦑', cls:'meal',  name:'Bar La Competencia, León', desc:'Pinchos en el Barrio Húmedo · km 240' },
          { time:'16:00', icon:'🦁', cls:'visit', name:'Catedral de León', desc:'Las mejores vidrieras de España' },
          { time:'18:30', icon:'⛺', cls:'visit', name:'Castillo Templario', desc:'Ponferrada · km 310' },
          { time:'21:00', icon:'🍇', cls:'meal',  name:'Cena con mencía del Bierzo', desc:'Vino local en bodega' },
          { time:'23:00', icon:'🏨', cls:'sleep', name:'Hotel Temple Ponferrada', desc:'Junto al castillo' },
        ]},
        { day:4, label:'Día 4 — Ponferrada › Ourense', km:'180 km', stops:[
          { time:'09:00', icon:'🍳', cls:'meal',  name:'Desayuno tranquilo', desc:'La etapa más bonita' },
          { time:'10:30', icon:'🌋', cls:'visit', name:'Las Médulas', desc:'UNESCO · el momento de la ruta · km 340' },
          { time:'13:00', icon:'🌅', cls:'visit', name:'Mirador de Orellán', desc:'Vistas sobre las montañas rojas' },
          { time:'15:00', icon:'🍽', cls:'meal',  name:'Casa Rural La Tejedora', desc:'Comida casera gallego-leonesa' },
          { time:'17:00', icon:'🌿', cls:'visit', name:'Frontera en Galicia', desc:'O Barco de Valdeorras · km 430' },
          { time:'19:00', icon:'♨', cls:'visit', name:'Termas do Chavasqueira', desc:'Baño termal · Ourense · km 490' },
          { time:'22:00', icon:'🥘', cls:'meal',  name:'A Taberna do Cunca', desc:'Pulpo y Ribeiro blanco' },
        ]},
        { day:5, label:'Día 5 — Ourense › Vigo', km:'138 km', stops:[
          { time:'10:00', icon:'♨', cls:'visit', name:'Termas matutinas', desc:'Una hora más en el agua caliente' },
          { time:'12:00', icon:'🎣', cls:'visit', name:'Ribadavia y barrio judío', desc:'km 580' },
          { time:'14:00', icon:'🐙', cls:'meal',  name:'Marisquería en Arcade', desc:'Las mejores ostras del camino' },
          { time:'16:00', icon:'🌊', cls:'visit', name:'Rías Baixas', desc:'Pontevedra y la ría al atardecer' },
          { time:'19:00', icon:'⚓', cls:'visit', name:'Vigo — llegada al Atlántico', desc:'El fin de la N-120 · km 628' },
          { time:'21:00', icon:'🐙', cls:'meal',  name:'O Patio — cena de victoria', desc:'Percebes, nécoras y vino albariño' },
          { time:'23:00', icon:'⚓', cls:'sleep', name:'Hotel Coia Vigo', desc:'Última noche frente al mar' },
        ]}
      ]
    }
  },

  n634: {
    id: 'n634',
    title: 'N-634: San Sebastián — Santiago de Compostela',
    sub: 'La ruta del Cantábrico. Costa, montaña y lluvia verde.',
    km: 763, paradas: 18, desnivel: '+5.800',
    maxDays: 7,
    center: [43.35, -5.2], zoom: 7,
    gpsPos: [43.277987, -2.010201], gpsTxt: 'km 0 · San Sebastián',
    gpsNext: 'Playa de Zarautz — 22 km',
    gpxFiles: ['/gpx/n634/N634.gpx'],
    route: [
      [43.277987,-2.010201],[43.318,-2.700],[43.263,-2.935],
      [43.367,-3.430],[43.461,-3.810],[43.462,-4.020],
      [43.366,-4.830],[43.540,-5.665],[43.535,-5.875],
      [43.362,-6.060],[43.545,-6.600],[43.535,-7.012],
      [43.487,-7.550],[43.462,-7.860],[43.320,-8.200],
      [42.886466,-8.516759]
    ],
    pois: [
      { ll:[43.277987,-2.010201], icon:'🏖', name:'La Concha, San Sebastián', km:0 },
      { ll:[43.263,-2.935], icon:'🎨', name:'Guggenheim Bilbao', km:100 },
      { ll:[43.461,-3.810], icon:'🏰', name:'Santander, Magdalena', km:240 },
      { ll:[43.366,-4.830], icon:'⛰', name:'Picos de Europa', km:350 },
      { ll:[43.535,-5.665], icon:'⚓', name:'Gijón, Puerto Deportivo', km:470 },
      { ll:[43.535,-7.012], icon:'🛤', name:'Costa Lucense', km:620 },
      { ll:[42.886466,-8.516759], icon:'⛪', name:'Fin de ruta', km:763 },
    ],
    elev: [20,80,140,200,180,240,180,200,160,220,280,240,200,180,220,200,240,180,200,160,140,120,100,140,180,160,120,80,60,40,20,40],
    startLabel: 'San Sebastián', endLabel: 'Santiago de Compostela',
    camino: [
      { km:0, icon:'🏖', type:'story', label:'Historia de la ruta',
        title:'La N-634: el camino del Cantábrico',
        txt:'Trazada paralela a la costa norte de España, une el País Vasco con Galicia por pueblos pesqueros, rías y puertos de montaña. La carretera que no tiene prisa porque tiene todo lo que necesitas.' },
      { km:22, icon:'🌊', type:'view', label:'Primera parada',
        title:'Zarautz — la playa más larga del País Vasco',
        txt:'Tres kilómetros de arena fina, olas de surf y el primer café con el Cantábrico de frente. Si llegas en julio, hay torneos de surf. Si llegas en noviembre, tienes la playa para ti solo.' },
      { km:100, icon:'🎨', type:'view', label:'Ciudad imprescindible',
        title:'Bilbao — el Guggenheim desde la orilla del Nervión',
        txt:'La regeneración urbana más famosa de Europa. Frank Gehry diseñó un edificio que transformó una ciudad industrial en destino cultural mundial. Aparca cerca del río y camina.' },
      { km:240, icon:'🏰', type:'feel', label:'Sensación',
        title:'Santander — la bahía más elegante del norte',
        txt:'El Palacio de la Magdalena sobre el promontorio, la bahía abierta, los veleros. Santander tiene ese aire de aristocracia veraniega que no ha perdido del todo. Dale un par de horas.' },
      { km:350, icon:'⛰', type:'view', label:'Joya del interior',
        title:'Los Picos de Europa — desvío que cambia el viaje',
        txt:'20 kilómetros al sur y el paisaje cambia completamente: picos de piedra caliza, lagos de altura, aldeas del siglo pasado. Fuente Dé y el teleférico si el tiempo acompaña.' },
      { km:470, icon:'⚓', type:'story', label:'Capital asturiana',
        title:'Gijón — ciudad de playa y sidra',
        txt:'San Lorenzo, el paseo marítimo, el Cerro de Santa Catalina. Y la sidra: aquí se escancia desde una altura imposible y la mitad se cae al suelo, que es exactamente lo que tiene que pasar.' },
      { km:620, icon:'🌿', type:'feel', label:'Cambio de mundo',
        title:'Galicia — el camino se vuelve íntimo',
        txt:'La N-634 en Galicia no es una carretera, es un cuaderno de ruta: muros de piedra, hórreos, vacas cruzando sin prisa. La lluvia fina no molesta. Forma parte del paisaje.' },
      { km:763, icon:'⛪', type:'story', label:'El final',
        title:'Santiago de Compostela — el destino inevitable',
        txt:'La catedral aparece al doblar la esquina de la plaza del Obradoiro y te quita el aliento aunque no seas peregrino. El fin de la N-634 no necesita explicación. Solo merecerlo.' },
    ],
    comer: [
      { icon:'🍢', km:'km 22', lugar:'Zarautz', name:'Bar Txoko Ona', desc:'Pintxos vascos de autor. La barra más bonita del Cantábrico.', tr:9.1, gm:4.6, gmc:543 },
      { icon:'🦞', km:'km 100', lugar:'Bilbao', name:'Restaurante Mina', desc:'Cocina creativa en el mercado de La Ribera. Estrella Michelin.', tr:9.7, gm:4.8, gmc:1892, sponsor:true },
      { icon:'🥩', km:'km 240', lugar:'Santander', name:'La Conveniente', desc:'Raciones de mar y montaña en el mercado de la Esperanza.', tr:8.5, gm:4.4, gmc:678 },
      { icon:'🍺', km:'km 470', lugar:'Gijón', name:'Sidrería El Bollu', desc:'Sidra asturiana y cachopo. El ritual del escanciado en su hábitat natural.', tr:8.9, gm:4.5, gmc:1234 },
    ],
    dormir: [
      { icon:'🏨', km:'km 100', lugar:'Bilbao', name:'Hotel Ercilla', desc:'Clásico de Bilbao, frente al Guggenheim. Historia de la ciudad en cada pared.', tr:9.0, gm:4.4, gmc:2341 },
      { icon:'🏡', km:'km 350', lugar:'Cangas de Onís', name:'Parador de Cangas de Onís', desc:'Monasterio medieval a orillas del Sella, puerta a los Picos de Europa.', tr:9.6, gm:4.8, gmc:891 },
      { icon:'⛪', km:'km 763', lugar:'Santiago de Compostela', name:'Parador de Santiago', desc:'El más antiguo del mundo, frente a la catedral. Hostal dos Reis Católicos — el broche perfecto.', tr:9.8, gm:4.9, gmc:3841 },
    ],
    visitar: [
      { icon:'🎨', km:'km 100', lugar:'Bilbao', name:'Museo Guggenheim', desc:'La araña de Bourgeois, los tulipanes, la Puppy de Jeff Koons. Arte del siglo XX en el edificio más fotogénico de España.', tr:9.8, gm:4.8, gmc:32140 },
      { icon:'🏰', km:'km 240', lugar:'Santander', name:'Palacio de la Magdalena', desc:'Residencia de verano de Alfonso XIII. Vistas a toda la bahía. Visita guiada incluida.', tr:8.9, gm:4.6, gmc:7823 },
      { icon:'⛰', km:'km 350', lugar:'Fuente Dé', name:'Teleférico de Fuente Dé', desc:'Sube 753 metros en 4 minutos. Los Picos de Europa a tus pies.', tr:9.4, gm:4.7, gmc:5210 },
      { icon:'🏛', km:'km 580', lugar:'Lugo', name:'Muralla romana de Lugo', desc:'2 kilómetros de muralla del siglo III perfectamente conservada. Patrimonio de la Humanidad. Camínala entera.', tr:9.7, gm:4.9, gmc:18320 },
    ],
    plans: {
      5: [
        { day:1, label:'Día 1 — San Sebastián › Bilbao', km:'100 km', stops:[
          { time:'09:00', icon:'🏖', cls:'visit', name:'La Concha y el casco viejo', desc:'Primera mañana en Donostia' },
          { time:'12:00', icon:'🍢', cls:'meal',  name:'Pintxos en la Parte Vieja', desc:'Bar a bar, txikito en mano' },
          { time:'15:00', icon:'🌊', cls:'visit', name:'Costa de Getaria y Zumaia', desc:'Flysch y acantilados · km 40' },
          { time:'18:00', icon:'🎨', cls:'visit', name:'Guggenheim Bilbao', desc:'2 horas mínimo · km 100' },
          { time:'21:00', icon:'🦞', cls:'meal',  name:'Cena en Bilbao', desc:'Raciones en el mercado de La Ribera' },
          { time:'23:00', icon:'🏨', cls:'sleep', name:'Hotel Ercilla', desc:'Centro de Bilbao' },
        ]},
        { day:2, label:'Día 2 — Bilbao › Santander', km:'140 km', stops:[
          { time:'09:00', icon:'🍳', cls:'meal',  name:'Desayuno en Bilbao', desc:'Café y croissant vasco' },
          { time:'11:00', icon:'🌊', cls:'visit', name:'Costa de Laredo', desc:'Playa de La Salvé · km 175' },
          { time:'14:00', icon:'🥩', cls:'meal',  name:'La Conveniente, Santander', desc:'Raciones en el mercado · km 240' },
          { time:'17:00', icon:'🏰', cls:'visit', name:'Palacio de la Magdalena', desc:'Vista panorámica a la bahía' },
          { time:'20:00', icon:'⛵', cls:'visit', name:'Puerto de Santander al atardecer', desc:'Los mejores colores de la ruta' },
          { time:'23:00', icon:'🏨', cls:'sleep', name:'Hotel Chiqui Santander', desc:'Frente a la playa de El Sardinero' },
        ]},
        { day:3, label:'Día 3 — Santander › Gijón', km:'170 km', stops:[
          { time:'09:30', icon:'⛰', cls:'visit', name:'Desvío Picos de Europa', desc:'Fuente Dé + teleférico · km 350' },
          { time:'13:00', icon:'🍽', cls:'meal',  name:'Pote asturiano en Cangas', desc:'El cocido del norte · km 380' },
          { time:'16:00', icon:'🏰', cls:'visit', name:'Covadonga y el lago Enol', desc:'Santuario y paisaje lunar' },
          { time:'19:00', icon:'⚓', cls:'visit', name:'Llegada a Gijón', desc:'Paseo por San Lorenzo al atardecer' },
          { time:'22:00', icon:'🍺', cls:'meal',  name:'Sidrería El Bollu', desc:'Cachopo y escanciado · Gijón' },
          { time:'23:30', icon:'🏨', cls:'sleep', name:'Hotel Hernán Cortés', desc:'Frente al puerto deportivo' },
        ]},
        { day:4, label:'Día 4 — Gijón › Lugo', km:'260 km', stops:[
          { time:'09:00', icon:'🏖', cls:'visit', name:'Playa de San Lorenzo', desc:'Mañana tranquila antes del tramo largo' },
          { time:'12:00', icon:'🌿', cls:'visit', name:'Entrada en Galicia', desc:'Ribadeo y la Playa de las Catedrales · km 600' },
          { time:'15:00', icon:'🥘', cls:'meal',  name:'Pulpo en Lugo', desc:'O Polbo na súa Tinta · km 640' },
          { time:'17:00', icon:'🏛', cls:'visit', name:'Muralla Romana de Lugo', desc:'Vuelta completa a pie · 45 min' },
          { time:'20:00', icon:'🍷', cls:'meal',  name:'Viños en la Praza Maior', desc:'Albariño y empanada' },
          { time:'23:00', icon:'🏨', cls:'sleep', name:'Hotel Méndez Núñez', desc:'Frente a la muralla' },
        ]},
        { day:5, label:'Día 5 — Lugo › Santiago de Compostela', km:'120 km', stops:[
          { time:'09:30', icon:'🍳', cls:'meal',  name:'Desayuno en Lugo', desc:'Sin prisa — última etapa' },
          { time:'11:30', icon:'🌊', cls:'visit', name:'Playa de las Catedrales', desc:'Si no la has visto, es obligatorio · km 630' },
          { time:'14:00', icon:'🐙', cls:'meal',  name:'Pulpo en O Grove o Padrón', desc:'El mejor de Galicia en el camino' },
          { time:'17:00', icon:'⛪', cls:'visit', name:'Entrada en Santiago', desc:'La catedral al fondo · km 763' },
          { time:'18:00', icon:'🎉', cls:'visit', name:'Plaza del Obradoiro', desc:'El momento. Merece la espera.' },
          { time:'21:00', icon:'🦞', cls:'meal',  name:'Cena de celebración', desc:'Mariscos y Albariño en el centro histórico' },
          { time:'23:00', icon:'⛪', cls:'sleep', name:'Parador de Santiago', desc:'Hostal dos Reis Católicos — frente a la catedral' },
        ]}
      ]
    }
  },

  // ── N-525: Zamora — Santiago de Compostela ─────────────────────────────
  n525: {
    id: 'n525',
    title: 'N-525: Zamora — Santiago de Compostela',
    sub: 'Romanico castellano, Sanabria y las termas de Galicia',
    km: 346, paradas: 10, desnivel: '+3.200',
    maxDays: 4,
    center: [42.4, -7.1], zoom: 7,
    gpsPos: [41.99648,-5.65838], gpsTxt: 'km 0 · Zamora',
    gpsNext: 'Benavente — 65 km',
    startLabel: 'Zamora', endLabel: 'Santiago de Compostela',
    gpxFiles: ['/gpx/n525/N-525.gpx'],
    route: [
      [41.99648,-5.65838],[42.02372,-6.34153],[42.03619,-6.77338],
      [42.04711,-6.88561],[42.0028,-7.22068],[41.94752,-7.48897],
      [42.12143,-7.75425],[42.36497,-7.85917],[42.52256,-8.0098],
      [42.65315,-8.11289],[42.7147,-8.27996],[42.87024,-8.54681]
    ],
    pois: [
      { ll:[41.99648,-5.65838], icon:'⛪', name:'Catedral de Zamora', km:0 },
      { ll:[42.0028,-7.22068],  icon:'🏔', name:'Lago de Sanabria',  km:115 },
      { ll:[42.12143,-7.75425], icon:'🏰', name:'Castillo de Monterrei', km:185 },
      { ll:[42.36497,-7.85917], icon:'♨',  name:'Termas de Ourense', km:235 },
      { ll:[42.87024,-8.54681], icon:'⛪', name:'Catedral de Santiago', km:346 },
    ],
    elev: [705,905,1072,1120,1065,1063,772,818,390,636,321,176,603,589,338,206,224],
    camino: [
      { km:0, icon:'⛪', type:'story', label:'Historia de la ruta',
        title:'La N-525: la ruta que une dos catedrales',
        txt:'De la capital del románico al fin del Camino de Santiago. La N-525 une Zamora y su catedral única con la Plaza del Obradoiro atravesando paisajes que van del páramo castellano a los valles verdes de Galicia.',
        inv:{ title:'La N-525: de Santiago al románico', txt:'Desde la Plaza del Obradoiro hasta la Zamora románica. La N-525 invertida desciende desde el Atlántico hacia la meseta, cruzando Galicia, el paso por las termas de Ourense y el espectáculo del Lago de Sanabria.' }},
      { km:65, icon:'🏰', type:'story', label:'Historia viva',
        title:'Benavente — donde confluyen los ríos y los reinos',
        txt:'Enclave histórico en la confluencia de Órbigo y Esla. Su castillo medieval, hoy Parador, fue escenario de batallas que decidieron el destino del reino castellano. Merece una parada aunque sea breve.' },
      { km:115, icon:'🌊', type:'view', label:'Joya natural — Para aquí',
        title:'Lago de Sanabria — el glaciar que no se fue',
        txt:'El mayor lago glacial de la Península Ibérica. El agua es tan fría y tan clara que cuesta creer que estás en España. Puebla de Sanabria, sobre el lago, es el pueblo medieval mejor conservado de Castilla y León.' },
      { km:150, icon:'🛣', type:'drive', label:'Placer de conducir',
        title:'El descenso hacia Galicia — curvas y niebla',
        txt:'Desde los mil metros de Sanabria, la carretera baja sinuosa hacia el valle del Támega. La niebla aparece entre los robles. Las curvas se suceden. Es el momento en que la N-525 se convierte en algo especial.' },
      { km:185, icon:'🏰', type:'story', label:'Galicia empieza aquí',
        title:'Monterrei — la frontera con historia',
        txt:'El castillo de Monterrei, sobre Verín, fue durante siglos la llave entre Castilla y Portugal. Desde sus murallas se domina el valle del Támega y los viñedos de Monterrei, una D.O. que el mundo empieza a descubrir.' },
      { km:235, icon:'♨', type:'feel', label:'Parada obligada',
        title:'Ourense — el agua caliente que sale de la tierra',
        txt:'Las termas de Ourense son gratuitas, abiertas todo el año y el agua sale a 65 grados del suelo. La ciudad entera huele a minerales calientes. Si cruzas Ourense sin darte un baño, no has hecho la N-525.',
        inv:{ label:'Parada obligada', title:'Ourense — el agua que lo cambia todo', txt:'Antes de salir hacia Sanabria, un baño en las termas de Ourense. Gratuitas, calentísimas, irrepetibles. Es el punto de inflexión entre la Galicia verde y la dureza de la meseta castellana.' }},
      { km:346, icon:'⛪', type:'story', label:'El destino',
        title:'Santiago — has llegado, pero ya lo tenías todo',
        txt:'La Plaza del Obradoiro es el final. La catedral es magnífica. Pero lo mejor ocurrió en el Lago de Sanabria, en las curvas hacia Galicia, en las aguas termales de Ourense. Lo de siempre: el camino.',
        inv:{ label:'El inicio', title:'Santiago — aquí empieza la aventura', txt:'La catedral a la espalda, la N-525 delante. Trescientos cuarenta y seis kilómetros de Galicia verde, termas, montaña y el páramo castellano al fondo. Empieza a conducir.' }},
    ],
    comer: [
      { icon:'🍽', km:0,   lugar:'Zamora',          name:'El Rincón de Antonio',        desc:'Cocina zamorana de mercado. Bacalao a la tranca, pichón y el mejor lechazo de la ciudad.',   tr:9.1, gm:4.6, gmc:1423 },
      { icon:'🍖', km:120, lugar:'Puebla de Sanabria', name:'Restaurante La Curia',      desc:'En el casco medieval. Trucha del río Tera y carnes de la sierra. Vista al castillo.',          tr:8.6, gm:4.4, gmc:387  },
      { icon:'🥘', km:235, lugar:'Ourense',          name:'A Taberna da Factoría',       desc:'Pulpo á feira, caldo gallego y Ribeiro blanco en el corazón de la ciudad termal.',             tr:9.0, gm:4.5, gmc:1102 },
      { icon:'🐙', km:346, lugar:'Santiago de Compostela', name:'O Gato Negro',         desc:'El restaurante más antiguo de Santiago. Pulpo, percebes y Albariño desde 1884.',               tr:9.2, gm:4.6, gmc:3241 },
    ],
    dormir: [
      { icon:'🏰', km:65,  lugar:'Benavente',        name:'Parador de Benavente',        desc:'Castillo medieval del s. XII sobre el Esla. El primer gran alojamiento de la ruta.',           tr:9.4, gm:4.8, gmc:2134 },
      { icon:'🏡', km:120, lugar:'Puebla de Sanabria', name:'Hotel Posada de las Misas', desc:'Casa señorial en el casco histórico medieval. Desayuno con productos de la sierra.',            tr:8.8, gm:4.5, gmc:678  },
      { icon:'🛁', km:235, lugar:'Ourense',          name:'Hotel Carris Cardenal Quevedo', desc:'A 200m de las termas del Chavasqueira. Piscina termal propia. El descanso que mereces.',    tr:8.6, gm:4.3, gmc:1456 },
      { icon:'⛪', km:346, lugar:'Santiago de Compostela', name:'Parador Hostal dos Reis Católicos', desc:'Frente a la catedral del Obradoiro. El parador más antiguo del mundo, fundado en 1499.', tr:9.9, gm:4.9, gmc:5234 },
    ],
    visitar: [
      { icon:'⛪', km:0,   lugar:'Zamora',            name:'Catedral románica de Zamora', desc:'Cimborrio byzantino único en Europa. Románico puro del s. XII. La joya que da nombre a la "ciudad del románico".', tr:9.7, gm:4.8, gmc:7234 },
      { icon:'🏰', km:65,  lugar:'Benavente',         name:'Torre del Caracol',           desc:'Lo que queda del gran castillo medieval. Vistas sobre la vega y los ríos. Entrada libre.',    tr:8.2, gm:4.3, gmc:1230 },
      { icon:'🌊', km:115, lugar:'Desvío 8 km',       name:'Lago de Sanabria',            desc:'El mayor lago glacial de la Península Ibérica. Agua cristalina, pueblos medievales y naturaleza intacta.', tr:9.5, gm:4.7, gmc:14230 },
      { icon:'🏰', km:125, lugar:'Puebla de Sanabria', name:'Villa medieval de Puebla de Sanabria', desc:'Casco histórico amurallado sobre una colina. Uno de los pueblos mejor conservados de Castilla y León.', tr:9.0, gm:4.6, gmc:8901 },
      { icon:'🏰', km:190, lugar:'Verín',             name:'Castillo de Monterrei',       desc:'La fortaleza más importante de Galicia. Tres recintos amurallados medievales. Vistas sobre el valle del Támega.', tr:8.9, gm:4.5, gmc:5670 },
      { icon:'♨',  km:235, lugar:'Ourense',           name:'Termas do Chavasqueira',      desc:'Piscinas termales gratuitas en plena ciudad. Agua a 65°C. El secreto mejor guardado de Galicia, al aire libre.', tr:9.3, gm:4.7, gmc:4123 },
      { icon:'⛪', km:346, lugar:'Santiago de Compostela', name:'Catedral de Santiago de Compostela', desc:'El Pórtico de la Gloria, el Botafumeiro, el Obradoiro. El destino de todos los caminos.', tr:10.0, gm:4.9, gmc:45230 },
    ],
    plans: {
      2: [
        { day:1, label:'Día 1 — Zamora › Ourense', km:'235 km', stops:[
          { time:'09:00', icon:'⛪', cls:'visit', name:'Catedral de Zamora', desc:'Románico único · 45 min' },
          { time:'10:30', icon:'🏰', cls:'visit', name:'Benavente — Torre del Caracol', desc:'Parada rápida · km 65' },
          { time:'12:30', icon:'🌊', cls:'visit', name:'Lago de Sanabria', desc:'Desvío 8 km — el más bonito de la ruta · km 115' },
          { time:'14:30', icon:'🍖', cls:'meal',  name:'Restaurante La Curia, Sanabria', desc:'Trucha y carnes de sierra' },
          { time:'18:00', icon:'🏰', cls:'visit', name:'Castillo de Monterrei', desc:'Vistas sobre el valle · km 190' },
          { time:'20:00', icon:'♨',  cls:'visit', name:'Termas de Ourense', desc:'Baño termal gratuito · km 235' },
          { time:'22:00', icon:'🥘', cls:'meal',  name:'A Taberna da Factoría', desc:'Pulpo y Ribeiro · Ourense' },
          { time:'23:00', icon:'🛁', cls:'sleep', name:'Hotel Carris Cardenal', desc:'Con piscina termal propia' },
        ]},
        { day:2, label:'Día 2 — Ourense › Santiago', km:'111 km', stops:[
          { time:'09:00', icon:'♨',  cls:'visit', name:'Termas matutinas', desc:'Una última hora en el agua caliente' },
          { time:'11:00', icon:'🛣',  cls:'visit', name:'Carretera por Lalín', desc:'Galicia profunda y verde · km 290' },
          { time:'13:00', icon:'🐙', cls:'meal',  name:'Comida gallega en Lalín', desc:'Cocido de Lalín, el más famoso de Galicia' },
          { time:'16:00', icon:'⛪', cls:'visit', name:'Catedral de Santiago', desc:'El destino · km 346' },
          { time:'18:00', icon:'🚶', cls:'visit', name:'Plaza del Obradoiro', desc:'El momento. Merece la espera.' },
          { time:'21:00', icon:'🐙', cls:'meal',  name:'O Gato Negro', desc:'Percebes y Albariño · el brindis final' },
        ]},
      ],
      3: [
        { day:1, label:'Día 1 — Zamora › Puebla de Sanabria', km:'120 km', stops:[
          { time:'10:00', icon:'⛪', cls:'visit', name:'Catedral de Zamora', desc:'La joya del románico · 1 hora' },
          { time:'12:00', icon:'🏰', cls:'visit', name:'Benavente', desc:'Castillo y casco histórico · km 65' },
          { time:'14:00', icon:'🍽', cls:'meal',  name:'Comida en Benavente', desc:'Cocina castellano-leonesa' },
          { time:'16:30', icon:'🌊', cls:'visit', name:'Lago de Sanabria', desc:'Baño o paseo · desvío 8 km' },
          { time:'18:30', icon:'🏰', cls:'visit', name:'Villa medieval de Sanabria', desc:'Paseo por el casco histórico' },
          { time:'21:00', icon:'🍖', cls:'meal',  name:'Restaurante La Curia', desc:'Trucha del Tera y caza' },
          { time:'23:00', icon:'🏡', cls:'sleep', name:'Hotel Posada de las Misas', desc:'Casa señorial en el casco medieval' },
        ]},
        { day:2, label:'Día 2 — Sanabria › Ourense', km:'115 km', stops:[
          { time:'09:30', icon:'🍳', cls:'meal',  name:'Desayuno en la posada', desc:'Pan artesano y mermelada casera' },
          { time:'11:00', icon:'🛣',  cls:'visit', name:'Descenso hacia Galicia', desc:'Curvas y niebla entre robles · km 150' },
          { time:'13:00', icon:'🏰', cls:'visit', name:'Castillo de Monterrei', desc:'La fortaleza más importante de Galicia · km 190' },
          { time:'15:00', icon:'🥘', cls:'meal',  name:'Verín — vinos de Monterrei', desc:'Comida con D.O. local' },
          { time:'18:00', icon:'♨',  cls:'visit', name:'Termas do Chavasqueira', desc:'Baño termal gratuito en Ourense · km 235' },
          { time:'21:00', icon:'🥘', cls:'meal',  name:'A Taberna da Factoría', desc:'Pulpo á feira y Ribeiro' },
          { time:'23:00', icon:'🛁', cls:'sleep', name:'Hotel Carris Cardenal', desc:'Piscina termal en el hotel' },
        ]},
        { day:3, label:'Día 3 — Ourense › Santiago', km:'111 km', stops:[
          { time:'09:00', icon:'♨',  cls:'visit', name:'Termas matutinas', desc:'El mejor desayuno de la ruta' },
          { time:'11:30', icon:'🛣',  cls:'visit', name:'Ruta por el interior gallego', desc:'Verde y curvas hasta Santiago' },
          { time:'14:00', icon:'🐙', cls:'meal',  name:'Cocido de Lalín', desc:'El más famoso de Galicia · km 290' },
          { time:'16:30', icon:'⛪', cls:'visit', name:'Llegada a Santiago', desc:'La catedral al fondo · km 346' },
          { time:'17:00', icon:'🎉', cls:'visit', name:'Plaza del Obradoiro', desc:'El momento. El final. Todo valió la pena.' },
          { time:'20:30', icon:'🐙', cls:'meal',  name:'O Gato Negro', desc:'Percebes y Albariño desde 1884' },
          { time:'23:00', icon:'⛪', cls:'sleep', name:'Parador Hostal dos Reis Católicos', desc:'El parador más antiguo del mundo' },
        ]},
      ],
      4: [
        { day:1, label:'Día 1 — Zamora › Benavente', km:'65 km', stops:[
          { time:'10:00', icon:'⛪', cls:'visit', name:'Catedral de Zamora', desc:'Sin prisas — el románico merece tiempo' },
          { time:'12:30', icon:'🚶', cls:'visit', name:'Casco histórico de Zamora', desc:'El paseo arqueológico más denso de Europa' },
          { time:'14:30', icon:'🍽', cls:'meal',  name:'El Rincón de Antonio', desc:'Bacalao a la tranca y pichón · Zamora' },
          { time:'17:00', icon:'🏰', cls:'visit', name:'Benavente — Torre del Caracol', desc:'Vistas sobre las vegas · km 65' },
          { time:'21:00', icon:'🍽', cls:'meal',  name:'Cena en el Parador', desc:'Cocina de la tierra' },
          { time:'23:00', icon:'🏰', cls:'sleep', name:'Parador de Benavente', desc:'Castillo medieval del s. XII' },
        ]},
        { day:2, label:'Día 2 — Benavente › Sanabria', km:'55 km', stops:[
          { time:'09:00', icon:'🍳', cls:'meal',  name:'Desayuno en el Parador', desc:'Con vistas al Esla' },
          { time:'10:30', icon:'🌊', cls:'visit', name:'Lago de Sanabria', desc:'El mejor lago de España · 2 horas' },
          { time:'13:30', icon:'🚶', cls:'visit', name:'Puebla de Sanabria', desc:'Villa medieval amurallada' },
          { time:'15:00', icon:'🍖', cls:'meal',  name:'La Curia · Sanabria', desc:'Trucha y carnes de la sierra' },
          { time:'17:30', icon:'🌳', cls:'visit', name:'Parque Natural de Sanabria', desc:'Rutas de senderismo cortas' },
          { time:'22:00', icon:'🏡', cls:'sleep', name:'Posada de las Misas', desc:'Medieval · Puebla de Sanabria' },
        ]},
        { day:3, label:'Día 3 — Sanabria › Ourense', km:'115 km', stops:[
          { time:'09:30', icon:'🍳', cls:'meal',  name:'Desayuno en la posada', desc:'Pan de centeno y miel de la sierra' },
          { time:'11:00', icon:'🛣',  cls:'visit', name:'Descenso hacia Galicia', desc:'El mejor tramo de conducción de la ruta' },
          { time:'13:30', icon:'🏰', cls:'visit', name:'Castillo de Monterrei', desc:'3 recintos amurallados · 1 hora · km 190' },
          { time:'15:30', icon:'🍷', cls:'meal',  name:'Verín — Bodega con cata', desc:'D.O. Monterrei — vinos que sorprenden' },
          { time:'18:00', icon:'♨',  cls:'visit', name:'Termas do Chavasqueira', desc:'Relajación total · Ourense · km 235' },
          { time:'21:00', icon:'🥘', cls:'meal',  name:'A Taberna da Factoría', desc:'Pulpo y Ribeiro' },
          { time:'23:00', icon:'🛁', cls:'sleep', name:'Hotel Carris Cardenal', desc:'Piscina termal privada' },
        ]},
        { day:4, label:'Día 4 — Ourense › Santiago', km:'111 km', stops:[
          { time:'10:00', icon:'♨',  cls:'visit', name:'Mañana termal en Ourense', desc:'Último baño — lo vas a echar de menos' },
          { time:'12:00', icon:'🛣',  cls:'visit', name:'Carretera por Lalín y A Estrada', desc:'Interior gallego km 290–330' },
          { time:'14:00', icon:'🐙', cls:'meal',  name:'Cocido de Lalín', desc:'La receta más contundente de Galicia' },
          { time:'16:30', icon:'⛪', cls:'visit', name:'Catedral de Santiago', desc:'El Pórtico de la Gloria · km 346' },
          { time:'18:00', icon:'🎉', cls:'visit', name:'Plaza del Obradoiro', desc:'El momento.' },
          { time:'21:00', icon:'🐙', cls:'meal',  name:'O Gato Negro', desc:'Percebes · Albariño · celebración' },
          { time:'23:00', icon:'⛪', cls:'sleep', name:'Parador Hostal dos Reis Católicos', desc:'El cierre perfecto de la ruta' },
        ]},
      ]
    }
  },

  // ── N-540: Lugo — Monforte de Lemos ────────────────────────────────────
  n540: {
    id: 'n540',
    title: 'N-540: Lugo — Monforte de Lemos',
    sub: 'Murallas romanas, el Camino y el vino de Mencía',
    km: 79, paradas: 6, desnivel: '+820',
    maxDays: 2,
    center: [42.7, -7.73], zoom: 9,
    gpsPos: [43.00362,-7.58321], gpsTxt: 'km 0 · Lugo',
    gpsNext: 'Portomarín — 22 km',
    startLabel: 'Lugo', endLabel: 'Monforte de Lemos',
    gpxFiles: ['/gpx/n540/N-540.gpx'],
    route: [
      [43.00362,-7.58321],[42.97491,-7.59111],[42.93794,-7.63104],
      [42.8929,-7.6958],[42.84119,-7.73749],[42.76855,-7.75264],
      [42.67763,-7.76729],[42.58888,-7.78068],[42.51585,-7.82699],
      [42.4165,-7.87289]
    ],
    pois: [
      { ll:[43.00362,-7.58321], icon:'🏛',  name:'Muralla Romana de Lugo', km:0  },
      { ll:[42.8929,-7.6958],   icon:'⛪',  name:'Iglesia de Portomarín',  km:22 },
      { ll:[42.4165,-7.87289],  icon:'🏰',  name:'Monasterio de Monforte', km:79 },
    ],
    elev: [412,490,608,492,435,617,668,576,612,549,488,588,652,643,554,589,462],
    camino: [
      { km:0, icon:'🏛', type:'story', label:'Historia de la ruta',
        title:'La N-540: Roma, el Camino y el Mencía',
        txt:'Setenta y nueve kilómetros que condensan tres mil años de historia. Empieza en la única ciudad española completamente rodeada por murallas romanas declaradas Patrimonio de la Humanidad. Termina en uno de los conjuntos monásticos más espectaculares de Galicia.',
        inv:{ title:'La N-540: del Mencía a Roma', txt:'De Monforte de Lemos, tierra del mejor Mencía, a Lugo y sus murallas romanas. Setenta y nueve kilómetros que recorren el corazón del interior gallego, con el río Miño y el Camino de Santiago como compañeros de viaje.' }},
      { km:0, icon:'🏛', type:'view', label:'No te la saltes',
        title:'La Muralla de Lugo — dos mil años en pie',
        txt:'Dos kilómetros de muralla romana intacta. Se puede caminar por encima durante toda su longitud. Es la única muralla romana completa que existe en el mundo. Pasea por ella antes de salir — tardas cuarenta minutos.',
        inv:{ label:'La llegada', title:'La Muralla de Lugo — el final que lo merece', txt:'Antes de dar la ruta por terminada, da la vuelta completa a la muralla romana. Dos kilómetros, cuarenta minutos, dos mil años de historia bajo tus pies. El cierre perfecto de la N-540.' }},
      { km:22, icon:'⛪', type:'story', label:'Historia curiosa',
        title:'Portomarín — el pueblo que se mudó entero',
        txt:'En 1962, el embalse de Belesar iba a inundar el pueblo antiguo. Piedra a piedra, los vecinos desmontaron la iglesia románica y la reconstruyeron en el nuevo emplazamiento. Hoy, cuando baja el nivel del embalse, emergen las ruinas del pueblo viejo.' },
      { km:60, icon:'🛣', type:'drive', label:'Placer de conducir',
        title:'El descenso al Sil — curvas entre castaños',
        txt:'Los últimos veinte kilómetros descienden hacia el cañón del río Sil. Los castaños centenarios forman túneles de color en otoño. El valle de Lemos se abre de repente como si el paisaje quisiera darte la bienvenida.' },
      { km:79, icon:'🏰', type:'view', label:'Destino imprescindible',
        title:'Monforte de Lemos — el monasterio que domina el valle',
        txt:'El Colegio del Cardenal y el Monasterio de San Vicente del Pino coronan la colina sobre Monforte. El Mencía es el vino. Las bodegas son la razón de quedarse un día más. La Torre de la Homenaje lleva mil años viendo pasar los siglos.',
        inv:{ label:'El inicio', title:'Monforte de Lemos — el arranque perfecto', txt:'La N-540 empieza a los pies del monasterio benedictino y asciende hacia Lugo a través del interior gallego más profundo. El Mencía en la copa, el Camino de Santiago en el horizonte, la muralla romana al final.' }},
    ],
    comer: [
      { icon:'🍽', km:0,  lugar:'Lugo',            name:'Mesón de Ulises',       desc:'Pulpo á feira y lacón con grelos en el mercado de abastos de Lugo. El mejor pulpo de la N-540.',     tr:8.8, gm:4.5, gmc:1234 },
      { icon:'☕', km:22, lugar:'Portomarín',       name:'Bar A Barca',            desc:'Café y empanada gallega frente al embalse. La parada perfecta a mitad de ruta.',                   tr:7.6, gm:4.2, gmc:312  },
      { icon:'🍷', km:79, lugar:'Monforte de Lemos', name:'O Grelo',              desc:'Cocina gallega tradicional con los mejores Mencías de la Ribeira Sacra. Reserva con antelación.',  tr:9.1, gm:4.6, gmc:876  },
    ],
    dormir: [
      { icon:'🏡', km:22, lugar:'Portomarín',       name:'Hotel Posada del Camino', desc:'Junto al Camino Francés. Habitaciones con vistas al embalse de Belesar. Desayuno casero.',       tr:8.3, gm:4.3, gmc:456  },
      { icon:'🏰', km:79, lugar:'Monforte de Lemos', name:'Parador de Monforte de Lemos', desc:'En el propio monasterio benedictino del s. XVI. El alojamiento más especial de la ruta.', tr:9.5, gm:4.8, gmc:1870 },
    ],
    visitar: [
      { icon:'🏛',  km:0,  lugar:'Lugo',            name:'Muralla Romana de Lugo', desc:'La única muralla romana completa del mundo. Patrimonio de la Humanidad. Se puede caminar por encima durante 2 km.', tr:9.8, gm:4.9, gmc:18450 },
      { icon:'⛪',  km:0,  lugar:'Lugo',            name:'Catedral de Lugo',       desc:'Gótico y románico mezclados, con el único Santísimo Sacramento expuesto 24 horas al día del mundo.',           tr:9.0, gm:4.7, gmc:6234  },
      { icon:'⛪',  km:22, lugar:'Portomarín',       name:'Iglesia de San Nicolás', desc:'Iglesia románica del s. XII desmontada piedra a piedra y reconstruida en el nuevo emplazamiento tras el embalse.', tr:8.7, gm:4.5, gmc:3201 },
      { icon:'🏰',  km:79, lugar:'Monforte de Lemos', name:'Monasterio de San Vicente del Pino', desc:'Conjunto benedictino del s. XVI con el Colegio del Cardenal. Torre de la Homenaje medieval con vistas al valle.', tr:9.2, gm:4.7, gmc:4560 },
      { icon:'🍷',  km:79, lugar:'Ribeira Sacra · Desvío 15km', name:'Cañón del Sil — Ribeira Sacra', desc:'Los viñedos en vertical más espectaculares de Europa. Catamarán por el cañón o ruta de senderismo.', tr:9.8, gm:4.9, gmc:21340 },
    ],
    plans: {
      1: [
        { day:1, label:'Día 1 — Lugo › Monforte', km:'79 km', stops:[
          { time:'09:00', icon:'🏛',  cls:'visit', name:'Muralla Romana de Lugo', desc:'Vuelta completa · 40 min · única en el mundo' },
          { time:'10:30', icon:'⛪',  cls:'visit', name:'Catedral de Lugo', desc:'Interior con luz especial · 30 min' },
          { time:'12:00', icon:'🍽',  cls:'meal',  name:'Mesón de Ulises', desc:'Pulpo á feira antes de salir' },
          { time:'14:00', icon:'⛪',  cls:'visit', name:'Iglesia de San Nicolás, Portomarín', desc:'La iglesia que viajó · km 22' },
          { time:'15:30', icon:'🛣',  cls:'visit', name:'Descenso al Sil', desc:'Curvas entre castaños · km 60–79' },
          { time:'17:00', icon:'🏰',  cls:'visit', name:'Monasterio de Monforte', desc:'Y la Torre de la Homenaje' },
          { time:'20:00', icon:'🍷',  cls:'meal',  name:'O Grelo con Mencía', desc:'El brindis de cierre' },
          { time:'22:00', icon:'🏰',  cls:'sleep', name:'Parador de Monforte', desc:'En el propio monasterio' },
        ]},
      ],
      2: [
        { day:1, label:'Día 1 — Lugo › Portomarín', km:'22 km', stops:[
          { time:'09:00', icon:'🏛',  cls:'visit', name:'Muralla Romana completa', desc:'Vuelta entera por encima · 2 km · 40 min' },
          { time:'10:30', icon:'⛪',  cls:'visit', name:'Catedral de Lugo', desc:'Con tiempo, sin prisa' },
          { time:'12:30', icon:'🚶',  cls:'visit', name:'Casco histórico de Lugo', desc:'Mercado, plazas y bares de tapas' },
          { time:'14:30', icon:'🍽',  cls:'meal',  name:'Mesón de Ulises', desc:'El mejor pulpo antes de salir' },
          { time:'17:00', icon:'⛪',  cls:'visit', name:'Iglesia de San Nicolás, Portomarín', desc:'La iglesia que se mudó · km 22' },
          { time:'18:30', icon:'🌊',  cls:'visit', name:'Embalse de Belesar', desc:'Paseo junto al agua — ruinas del viejo Portomarín al fondo' },
          { time:'21:00', icon:'☕',  cls:'meal',  name:'Cena en Portomarín', desc:'Empanada y vino local' },
          { time:'23:00', icon:'🏡',  cls:'sleep', name:'Hotel Posada del Camino', desc:'Con vistas al embalse' },
        ]},
        { day:2, label:'Día 2 — Portomarín › Monforte', km:'57 km', stops:[
          { time:'09:00', icon:'🍳',  cls:'meal',  name:'Desayuno en la posada', desc:'Con vistas al embalse' },
          { time:'10:30', icon:'🛣',  cls:'visit', name:'Interior gallego profundo', desc:'Carretera entre montes y aldeas · km 22–60' },
          { time:'13:00', icon:'🏰',  cls:'visit', name:'Monasterio de San Vicente del Pino', desc:'El gran destino de la ruta · km 79' },
          { time:'14:30', icon:'🍷',  cls:'meal',  name:'O Grelo con Mencía', desc:'Cocina gallega con el mejor vino local' },
          { time:'16:30', icon:'🚤',  cls:'visit', name:'Ribeira Sacra — Cañón del Sil', desc:'Catamarán o senderismo · desvío 15 km' },
          { time:'19:00', icon:'🍷',  cls:'visit', name:'Bodega en Ribeira Sacra', desc:'Cata de Mencía con vistas al cañón' },
          { time:'22:00', icon:'🏰',  cls:'sleep', name:'Parador de Monforte', desc:'En el monasterio benedictino del s. XVI' },
        ]},
      ]
    }
  }

};

// ── Preservar POIs estáticos con lugar antes de que la BD los reemplace ──
// Usado por _findLargestTown/_findAllTownsInRange como fuente de municipios
const _STATIC_POIS = {};
(function _capturarPoisEstaticos() {
  Object.entries(ROUTES).forEach(([slug, r]) => {
    if (r.visitar && r.visitar.length) {
      _STATIC_POIS[slug] = r.visitar
        .filter(p => p.lugar && p.lugar.trim())
        .map(p => ({ km: p.km, lugar: p.lugar.trim(), poblacion: p.lugar.trim(),
                     provincia: '', gmc: p.gmc||0, tr: p.tr||0, estrellas: p.estrellas||3 }));
    }
  });
})();

// ═══════════════════════════════════════════════════
// BD: Inyectar datos de ruta y POIs desde base de datos
// ═══════════════════════════════════════════════════
const _TIPO_ICO = {
  restaurante:'🍽', hotel:'🏨', mirador:'🏔', monumento:'🏛',
  naturaleza:'🌿', patrimonio:'⛪', fotografia:'📷', pueblo:'🏘',
  aventura:'🧗', cultura:'🎭', actividad:'⚡', punto_interes:'📍'
};

function _poi2RouteItem(p, kmTotal) {
  return {
    icon:       _TIPO_ICO[p.tipo] || '📍',
    tipo:       p.tipo || 'punto_interes',
    estrellas:  parseInt(p.estrellas || 3),
    patrocinado: parseInt(p.patrocinado || 0),
    km:         Math.max(1, parseFloat(p.km_en_ruta || 0)),
    lugar:      p.lugar || '',                 // campo display original (puede ser "Comillas - El Capricho")
    poblacion:  p.poblacion || '',             // municipio limpio para pernocta
    provincia:  p.provincia || '',
    name:       p.nombre,
    desc:       p.descripcion || '',
    desc_larga: p.descripcion_larga || '',
    sponsor:    p.nivel_patrocinio > 0,
    nivel:      parseInt(p.nivel_patrocinio || 0),
    favorito:   p.favorito_admin == 1,
    tr: null, gm: null, gmc: 0,
    url:        p.url_externa || '',
    imagen: p.imagen_url  || '',
    imagenes: p.imagenes  || [],
    ll:     (p.lat && p.lng) ? [parseFloat(p.lat), parseFloat(p.lng)] : null,
    lat:    p.lat  || null,
    lng:    p.lng  || null,
    tipo:   p.tipo || 'punto_interes',
    _id:    p.id,
    _fromDB: true,
  };
}

let _dbPoisLoaded    = false;
let _dbPoisPromise   = null;   // Promise compartida — evita fetch duplicado
let _restoringManual = false;  // true durante la restauración async de ruta manual

// ── Top-10 POIs para el mapa ──────────────────────────────────────────────────
// Selecciona hasta `max` POIs según prioridad:
//  1. Mejor puntuación interna (estrellas + favorito_admin)
//  2. Patrocinados (si no llega a `max`)
//  3. Más visitados (si aún no llega a `max`)
// Resultado ordenado por km_en_ruta para posición correcta en el mapa.
function _selectMapPois(pois, max) {
  max = max || 10;
  const candidates = pois.filter(function(p) { return p.lat && p.lng; });
  if (!candidates.length) return [];

  var used   = {};
  var result = [];

  function internalScore(p) {
    return (parseInt(p.estrellas) || 3) * 10 + (parseInt(p.favorito_admin) || 0) * 15;
  }

  // 1. Top por puntuación interna
  var byScore = candidates.slice().sort(function(a, b) { return internalScore(b) - internalScore(a); });
  for (var i = 0; i < byScore.length && result.length < max; i++) {
    result.push(byScore[i]);
    used[byScore[i].id] = true;
  }

  // 2. Completar con patrocinados no incluidos aún
  if (result.length < max) {
    var sponsored = candidates
      .filter(function(p) { return !used[p.id] && parseInt(p.patrocinado) > 0; })
      .sort(function(a, b) { return (parseInt(b.nivel_patrocinio) || 0) - (parseInt(a.nivel_patrocinio) || 0); });
    for (var j = 0; j < sponsored.length && result.length < max; j++) {
      result.push(sponsored[j]);
      used[sponsored[j].id] = true;
    }
  }

  // 3. Completar con más visitados no incluidos aún
  if (result.length < max) {
    var byVisits = candidates
      .filter(function(p) { return !used[p.id]; })
      .sort(function(a, b) { return (parseInt(b.visitas) || 0) - (parseInt(a.visitas) || 0); });
    for (var k = 0; k < byVisits.length && result.length < max; k++) {
      result.push(byVisits[k]);
      used[byVisits[k].id] = true;
    }
  }

  // Ordenar por km_en_ruta → posición correcta a lo largo de la ruta
  result.sort(function(a, b) {
    return (parseFloat(a.km_en_ruta) || 0) - (parseFloat(b.km_en_ruta) || 0);
  });
  return result;
}

function _loadDBPois() {
  if (_dbPoisLoaded) return Promise.resolve();
  // Deduplicar: si ya hay un fetch en vuelo devolver la misma Promise
  if (_dbPoisPromise) return _dbPoisPromise;
  _dbPoisPromise = (async () => {
  try {
    const resp = await fetch('/api/pois.php?slug=' + encodeURIComponent(SLUG));
    if (!resp.ok) return;
    const d = await resp.json();
    if (!d.ok) return;
    _dbPoisLoaded = true;

    const route = ROUTES[SLUG];
    if (!route) return;

    // ── Metadatos de la ruta desde BD ─────────────────────────
    if (d.ruta) {
      const rb = d.ruta;
      if (rb.nombre)      route.title   = rb.carretera.toUpperCase().replace('-','·') + ': ' + rb.nombre;
      if (rb.km)          route.km      = parseInt(rb.km);
      if (rb.num_paradas) route.paradas = parseInt(rb.num_paradas);
      if (rb.dias_min)    route.maxDays = parseInt(rb.dias_max || rb.dias_min);
      if (rb.descripcion) { route.sub = rb.descripcion; }

      // Actualizar stat-boxes — sólo si renderRoute ya se ejecutó (currentDays > 2 default)
      if (rb.km) {
        const _kmEl = document.getElementById('stat-km');
        if (_kmEl) _kmEl.textContent = parseInt(rb.km);
        // Recalcular kmpdia solo si currentDays ya fue actualizado por renderRoute
        if (currentDays > 2) {
          const _kpEl = document.getElementById('stat-kmpdia');
          if (_kpEl) _kpEl.textContent = Math.round(parseInt(rb.km) / currentDays);
        }
      }
      if (rb.num_paradas) {
        route.paradas = parseInt(rb.num_paradas);
        const _parEl = document.getElementById('stat-paradas');
        if (_parEl) _parEl.textContent = getParadasForDays(currentDays);
      }
      if (rb.nombre) {
        const _titEl = document.getElementById('sidebar-title');
        if (_titEl) _titEl.textContent = route.title;
      }
      if (rb.descripcion) {
        const _subEl = document.getElementById('sidebar-sub');
        if (_subEl) _subEl.textContent = rb.descripcion;
      }
      // Actualizar resumen de stats
      if (typeof updateStatsSummary === 'function') updateStatsSummary();
    }

    // ── Agrupar POIs por categoría ──────────────────────────
    const km = route.km || 0;
    const poisComer   = d.pois.filter(p => p.tipo === 'restaurante');
    const poisDormir  = d.pois.filter(p => p.tipo === 'hotel');
    const poisVisitar = d.pois.filter(p => !['restaurante','hotel'].includes(p.tipo));

    // Reemplazar arrays si la BD tiene datos (el admin manda)
    if (poisComer.length)   route.comer   = poisComer.map(p => _poi2RouteItem(p, km));
    if (poisDormir.length)  route.dormir  = poisDormir.map(p => _poi2RouteItem(p, km));
    if (poisVisitar.length) {
      route.visitar = poisVisitar.map(p => _poi2RouteItem(p, km));
      // Top-10 marcadores del mapa por calidad → patrocinados → visitados
      const mapPois = _selectMapPois(poisVisitar, 10);
      route.pois = mapPois.map(p => ({
        ll:              [parseFloat(p.lat), parseFloat(p.lng)],
        tipo:            p.tipo || 'punto_interes',
        name:            p.nombre,
        km:              Math.max(1, parseFloat(p.km_en_ruta || 0)),
        patrocinado:     parseInt(p.patrocinado) || 0,
        nivel_patrocinio:parseInt(p.nivel_patrocinio) || 0,
        // Para popup enriquecido:
        imagen:    p.imagen_url || '',
        imagenes:  p.imagenes   || [],
        estrellas: parseInt(p.estrellas || 3),
        poblacion: p.poblacion  || '',
        lugar:     p.lugar      || '',
      }));
    }

    // NOTA: NO llamamos renderRoute() aquí. Los metadatos (título, km, paradas)
    // ya se actualizan inline arriba. Llamar renderRoute destruiría el estado
    // actual (ruta restaurada, tabs abiertas) y volvería a mostrar el spinner.
    // Solo re-dibujamos los marcadores del mapa, que es siempre seguro.
    if (_leafletMap) _redrawPoiMarkers(route);
    // Tras carga de BD, si Camino está activo y hay favoritos, re-renderizar
    // (puede que algunos POIs de BD no estuvieran en los estáticos al primer render)
    try {
      const _activeTabAfterDB = document.querySelector('.tab-btn.active')?.getAttribute('onclick')?.match(/'(\w+)'/)?.[1];
      if (_activeTabAfterDB === 'camino' && _modoManual && _manualFavs.size > 0) {
        _renderCaminoManual();
      } else if (_activeTabAfterDB === 'visitar') {
        _cargarVisitar();   // refresca Visitar con datos de BD
      } else if (_activeTabAfterDB === 'actividades') {
        _cargarActividades();
      }
    } catch(_e) {}

  } catch(e) {
    console.warn('[TrotaRoad] Error cargando datos BD:', e.message);
  } finally {
    _dbPoisPromise = null;   // limpiar para que futuras llamadas sean frescas si falló
  }
  })();
  return _dbPoisPromise;
}

// Cargar en segundo plano nada más iniciar la página
_loadDBPois();

// ═══════════════════════════════════════════════════
// RENDER ROUTE
// ═══════════════════════════════════════════════════
function renderRoute(id) {
  const r = ROUTES[id];
  if (!r) return;
  currentRoute = id;
  window._rutaInvertida = false;
  _caminoCache  = {};
  _lugaresCache = {};
  _miRutaGuardada = false;
  const _bbtn = document.getElementById('route-bookmark-btn');
  if (_bbtn) { _bbtn.classList.remove('saved'); _bbtn.style.opacity = ''; }

  document.getElementById('sidebar-title').textContent = r.title;
  document.getElementById('sidebar-sub').textContent = r.sub;
  document.getElementById('stat-km').textContent = r.km;

  const gpsTxts = document.querySelectorAll('.gps-txt');
  if (gpsTxts[0]) gpsTxts[0].innerHTML = `Estás en: <strong>${r.gpsTxt}</strong>`;
  if (gpsTxts[1]) gpsTxts[1].innerHTML = `Próximo: <strong>${r.gpsNext}</strong>`;

  const planKeys = Object.keys(r.plans).map(Number).sort((a,b)=>a-b);
  currentDays = planKeys.includes(currentDays) ? currentDays : planKeys[Math.floor(planKeys.length/2)];
  document.getElementById('day-num').textContent = currentDays;
  document.getElementById('stat-dias-v').textContent = currentDays;
  const kmpdia = Math.round(r.km / currentDays);
  const kpEl = document.getElementById('stat-kmpdia');
  if (kpEl) kpEl.textContent = kmpdia;
  document.getElementById('stat-paradas').textContent = getParadasForDays(currentDays);

  updateStatsSummary();
  setProgressSegments();
  renderElev(r.elev);

  // Resetear content-area: oculto hasta que se genera el camino
  const ca = document.getElementById('content-area');
  if (ca) ca.classList.remove('visible');
  // Ocultar panel de intereses y mini-barra; expandir el cuadro de stats
  // IMPORTANTE: ocultar ANTES de llamar a _cargarEstadoBookmark para evitar race condition
  const _ip = document.getElementById('intereses-panel');
  if (_ip) _ip.style.display = 'none';
  const _mb = document.getElementById('intereses-minibarra');
  if (_mb) _mb.style.display = 'none';
  const scR = document.getElementById('stats-collapsible');
  if (scR) scR.classList.remove('collapsed');
  // Resetear tabs al estado inicial (Camino activo, resto bloqueado)
  ['tab-btn-comerdormir','tab-btn-visitar'].forEach(id => {
    document.getElementById(id)?.classList.add('tab-loading');
  });

  // Limpiar contenidos de tabs para la nueva ruta
  const caminoEl = document.getElementById('content-camino');
  if (caminoEl) caminoEl.innerHTML = '<div style="padding:2rem;text-align:center;color:var(--muted);font-style:italic">Genera tu camino para ver la guía personalizada.</div>';

  // Inicializar barras con valores guardados / defaults de la ruta
  initBarras();
  _actualizarHistorialNota();

  // Renderizar el plan de etapas (en segundo plano, se verá al hacer clic en Días)
  renderPlan(currentDays);

  // Mostrar spinner y consultar estado bookmark/sesión al final
  // (así el panel de intereses no se vuelve a ocultar después de mostrarse)
  document.getElementById('sidebar-checking').classList.add('visible');
  _cargarEstadoBookmark(id);
}

function renderElev(data) {
  const max = Math.max(...data);
  const chart = document.getElementById('elev-chart');
  chart.innerHTML = '';
  data.forEach(v => {
    const b = document.createElement('div');
    b.className = 'elev-bar';
    b.style.height = (v/max*100)+'%';
    chart.appendChild(b);
  });
}

function calcDayTime(stops, dayKmStr) {
  const dayKm = parseInt((dayKmStr || '0').replace(/[^\d]/g,'')) || 0;
  const driveMin = Math.round((dayKm / 60) * 60);
  const visitStops = stops.filter(s => s.cls === 'visit');
  const visits = visitStops.length;
  // Usa visitMin real por parada si está disponible; si no, 30 min por defecto
  const visitMin = visitStops.reduce((s, st) => s + (st.visitMin || 30), 0);
  const dayMin = 720;
  const fixedMin = stops.filter(s => s.cls === 'meal').length * 60 +
                   stops.filter(s => s.cls === 'sleep').length * 15;
  const freeMin = Math.max(0, dayMin - driveMin - visitMin - fixedMin);
  const freeH = Math.floor(freeMin / 60);
  const freeM = freeMin % 60;
  return { dayKm, driveMin: Math.round(driveMin), visits, visitMin, freeMin, freeH, freeM };
}

function _dayBlockHtml(d) {
  // Días sin paradas: mostrar placeholder en lugar de bloque vacío
  if (!d.stops || d.stops.length === 0) {
    return `<div class="day-block">
      <div class="day-block-hdr"><span>${d.label || 'Etapa'}</span><span class="day-km">${d.km || ''}</span></div>
      <div style="padding:1rem 1.2rem;font-size:0.78rem;color:var(--muted);font-style:italic;border-bottom:1px solid var(--border)">
        &#x1F6E3; Etapa de tránsito — sin paradas definidas en este tramo
      </div>
    </div>`;
  }
  const t = calcDayTime(d.stops, d.km);
  const timeBar = `
    <div class="day-time-bar">
      <div class="dtb-item drive"><span class="dtb-icon">🚗</span><span class="dtb-val">${Math.floor(t.driveMin/60)}h${t.driveMin%60>0?t.driveMin%60+'m':''}</span><span class="dtb-lbl">conducción</span></div>
      <div class="dtb-item visit"><span class="dtb-icon">🏛</span><span class="dtb-val">${t.visits} paradas</span><span class="dtb-lbl">≈${t.visitMin} min</span></div>
      <div class="dtb-item free ${t.freeMin < 60 ? 'tight' : ''}"><span class="dtb-icon">${t.freeMin >= 120 ? '✓' : t.freeMin >= 60 ? '⚠' : '⚡'}</span><span class="dtb-val">${t.freeH > 0 ? t.freeH+'h' : ''}${t.freeM > 0 ? t.freeM+'m' : '0m'}</span><span class="dtb-lbl">tiempo libre</span></div>
      <div class="dtb-avg"><span>@ 60 km/h · ${t.dayKm} km</span></div>
    </div>`;
  const stopsHtml = d.stops.map(s => {
    if (s.cls === 'meal') {
      return `
      <div class="day-stop meal" onclick="switchTab('comerdormir',null);setTimeout(()=>_setComerDormir('comer'),50)" style="cursor:pointer">
        <span class="day-stop-time">${s.time}</span>
        <div class="day-stop-body">
          <h5>${s.name || 'Parada para comer'}</h5>
          ${s.desc ? `<p style="font-size:0.72rem;color:var(--muted);margin-bottom:0.15rem">${s.desc}</p>` : ''}
          <p style="font-size:0.68rem;color:var(--rust)">Ver opciones en Comer &amp; Dormir →</p>
        </div>
        <span class="day-stop-type">🍽</span>
      </div>`;
    }
    if (s.cls === 'sleep') {
      return `
      <div class="day-stop sleep" onclick="switchTab('comerdormir',null);setTimeout(()=>_setComerDormir('dormir'),50)" style="cursor:pointer">
        <span class="day-stop-time">${s.time}</span>
        <div class="day-stop-body">
          <h5>${s.name || 'Alojamiento de etapa'}</h5>
          ${s.desc ? `<p style="font-size:0.72rem;color:var(--muted);margin-bottom:0.15rem">${s.desc}</p>` : ''}
          <p style="font-size:0.68rem;color:var(--forest2)">Ver alojamientos en Comer &amp; Dormir →</p>
        </div>
        <span class="day-stop-type">🏨</span>
      </div>`;
    }
    return `
      <div class="day-stop ${s.cls}">
        <span class="day-stop-time">${s.time}</span>
        <div class="day-stop-body"><h5>${s.name}</h5><p>${s.desc}</p></div>
        <span class="day-stop-type">${s.icon}</span>
      </div>`;
  }).join('');
  return `
  <div class="day-block">
    <div class="day-block-hdr"><span>${d.label}</span><span class="day-km">${d.km}</span></div>
    ${timeBar}${stopsHtml}
  </div>`;
}

function _buildExtendedDays(basePlan, targetDays) {
  // Tomar el plan base y generar días extra distribuyendo etapas proporcionalmente
  const TIMES = ['08:30','10:00','11:30','13:00','14:30','16:00','17:30','19:00','21:00','22:30'];
  const kmTotal  = ROUTES[currentRoute].km;
  const kmPerDay = Math.round(kmTotal / targetDays);
  const extra    = targetDays - basePlan.length;
  const result   = [];
  // Renumerar los días base
  for (let i = 0; i < basePlan.length; i++) {
    result.push({ ...basePlan[i], day: i+1, label: basePlan[i].label.replace(/^Día \d+/, `Día ${i+1}`) });
  }
  // Añadir días extra genéricos
  for (let i = 0; i < extra; i++) {
    const dayNum = basePlan.length + i + 1;
    const kmStart = Math.round((dayNum-1) * kmPerDay);
    const kmEnd   = dayNum === targetDays ? kmTotal : Math.round(dayNum * kmPerDay);
    result.push({
      day: dayNum, label: `Día ${dayNum} — Etapa libre`, km: `${kmEnd - kmStart} km`,
      stops: [
        { time: TIMES[0], icon:'🍳', cls:'meal',  name:'Desayuno tranquilo', desc:'Sin prisas — día extra para explorar' },
        { time: TIMES[2], icon:'🚶', cls:'visit', name:'Parada espontánea', desc:'Sigue los letreros que lleven a algún sitio sin nombre' },
        { time: TIMES[4], icon:'🍽', cls:'meal',  name:'Comida en la ruta', desc:'Bar de carretera con historia' },
        { time: TIMES[6], icon:'🌅', cls:'visit', name:'Desvío panorámico', desc:'El paisaje que normalmente no tienes tiempo de ver' },
        { time: TIMES[8], icon:'🏨', cls:'sleep', name:'Alojamiento de etapa', desc:`Noche ${dayNum} en ruta` },
      ]
    });
  }
  return result;
}

function renderPlan(days) {
  const r = ROUTES[currentRoute];
  const planKeys = Object.keys(r.plans).map(Number).sort((a,b)=>a-b);
  const maxKey = planKeys[planKeys.length-1];
  let plan;
  if (days <= maxKey) {
    const key = planKeys.reduce((prev, curr) =>
      Math.abs(curr - days) < Math.abs(prev - days) ? curr : prev);
    plan = r.plans[key];
  } else {
    plan = _buildExtendedDays(r.plans[maxKey], days);
  }
  const el = document.getElementById('day-plan-content');
  el.innerHTML = plan.map(d => _dayBlockHtml(d)).join('');
}

function updateStatsSummary() {
  const r = ROUTES[currentRoute];
  if (!r) return;
  const kmpdia = Math.round(r.km / currentDays);
  const paradas = getParadasForDays(currentDays);
  const el = document.getElementById('stats-summary-line');
  if (el) el.textContent = `${r.km} km · ${paradas} paradas · ${currentDays} día${currentDays>1?'s':''} · ${kmpdia} km/día`;
}

function toggleStatsPanel() {
  // Solo plegar/desplegar el bloque de stats — nunca resetear el contenido cargado
  const sc = document.getElementById('stats-collapsible');
  if (sc) sc.classList.toggle('collapsed');
}

function toggleSidebar() {
  const layout = document.getElementById('route-layout');
  const btn    = document.getElementById('sidebar-toggle');
  if (layout.classList.contains('map-full')) {
    layout.classList.remove('map-full');
    document.getElementById('map-fullscreen-btn').textContent = '⛶';
    document.getElementById('map-fullscreen-btn').title = 'Ampliar mapa';
    btn.style.display = '';
    setTimeout(() => { if (_leafletMap) _leafletMap.invalidateSize(); }, 300);
    return;
  }
  const collapsed = layout.classList.toggle('sidebar-collapsed');
  const isMobile = window.innerWidth <= 768;
  btn.textContent = isMobile ? (collapsed ? '∨' : '∧') : (collapsed ? '›' : '‹');
  btn.title = collapsed ? 'Expandir panel' : 'Contraer panel';
  setTimeout(() => { if (_leafletMap) _leafletMap.invalidateSize(); }, 300);
}

function toggleMapFullscreen() {
  const layout = document.getElementById('route-layout');
  const sideBtn = document.getElementById('sidebar-toggle');
  const fsBtn   = document.getElementById('map-fullscreen-btn');
  const isFull  = layout.classList.toggle('map-full');
  if (isFull) {
    layout.classList.add('sidebar-collapsed');
    sideBtn.style.display = 'none';
    fsBtn.textContent = '✕';
    fsBtn.title = 'Salir de pantalla completa';
  } else {
    layout.classList.remove('sidebar-collapsed');
    sideBtn.style.display = '';
    sideBtn.textContent = '‹';
    fsBtn.textContent = '⛶';
    fsBtn.title = 'Ampliar mapa';
  }
  setTimeout(() => { if (_leafletMap) _leafletMap.invalidateSize(); }, 300);
}

function getParadasForDays(days) {
  const r = ROUTES[currentRoute];
  const planKeys = Object.keys(r.plans).map(Number).sort((a,b)=>a-b);
  const maxKey = planKeys[planKeys.length-1];
  // Siempre proporcional: más días = más paradas, menos días = menos paradas
  const maxStops = r.plans[maxKey].reduce((acc,d)=>acc+d.stops.length,0);
  return Math.max(1, Math.round(maxStops * days / maxKey));
}

function changeDays(delta) {
  const r = ROUTES[currentRoute];
  const planKeys = Object.keys(r.plans).map(Number).sort((a,b)=>a-b);
  const absoluteMin = Math.max(1, Math.ceil(r.km / 500));
  const maxD = planKeys[planKeys.length-1] * 2;   // hasta el doble del plan máximo
  currentDays = Math.min(maxD, Math.max(absoluteMin, currentDays + delta));
  const kmpdia = Math.round(r.km / currentDays);
  const paradas = getParadasForDays(currentDays);
  document.getElementById('day-num').textContent    = currentDays;
  document.getElementById('stat-dias-v').textContent = currentDays;
  document.getElementById('stat-paradas').textContent = paradas;
  const kpEl = document.getElementById('stat-kmpdia');
  if (kpEl) kpEl.textContent = kmpdia;
  const badge = document.getElementById('adapt-badge');
  const maxKey = planKeys[planKeys.length-1];
  if (currentDays < planKeys[0]) {
    badge.style.display = 'inline-block';
    badge.innerHTML = `⚡ ${kmpdia} km/día · jornadas intensas`;
  } else if (currentDays > maxKey) {
    badge.style.display = 'inline-block';
    badge.innerHTML = `🗓 ${currentDays - maxKey} día${currentDays-maxKey>1?'s':''} extra · ${kmpdia} km/día · ritmo tranquilo`;
  } else {
    badge.style.display = 'none';
    badge.textContent = '';
  }
  updateStatsSummary();
  setProgressSegments();
  routeReversed ? renderPlanInverted(currentDays) : renderPlan(currentDays);
  // Recalcular contador X/MAX con los nuevos días
  _actualizarVisitarTabCount();
  // Si el contenido está abierto → ir a la pestaña Días para mostrar el recálculo
  const _ca = document.getElementById('content-area');
  if (_ca && _ca.classList.contains('visible')) {
    switchTab('etapas', null);
  }
  const caminoTabActivo = document.getElementById('tab-camino')?.classList.contains('active');
  const token = localStorage.getItem('tr_session');
  if (caminoTabActivo && token) _mostrarBannerDiasPendiente();
  // Auto-guardar Mi Ruta si ya hay camino generado
  if (token && _caminoCache[(currentRoute || 'ni') + (routeReversed ? '_inv' : '')]) {
    clearTimeout(window._autoSaveTimer);
    window._autoSaveTimer = setTimeout(() => { try { _autoGuardarMiRuta(); } catch(e) {} }, 2500);
  }
}

// ═══════════════════════════════════════════════════
// AUTH
// ═══════════════════════════════════════════════════
let _pendingRoute = null;
let _currentUser  = null;
let _loggedIn     = false;

// ─── Toggle global de fotos en POIs ──────────────────────────────────────
window._fotosOn = true;
function _toggleFotosGlobal() {
  window._fotosOn = !window._fotosOn;
  const btn = document.getElementById('tab-btn-fotos');
  if (btn) btn.classList.toggle('on', window._fotosOn);
  // Esconder/mostrar todas las imágenes fullwidth ya renderizadas
  document.querySelectorAll('.poi-fullimg').forEach(img => {
    img.style.display = window._fotosOn ? 'block' : 'none';
  });
  // Re-renderizar el tab activo para que los nuevos cards se generen con/sin foto
  const activeTab = document.querySelector('.tab-btn.active')?.getAttribute('onclick')?.match(/'(\w+)'/)?.[1];
  if (activeTab === 'visitar') _cargarVisitar();
  if (activeTab === 'actividades') _renderActividades((ROUTES[currentRoute]?.visitar || []).filter(_esActividad));
  if (activeTab === 'camino' && _modoManual && _manualFavs.size > 0) _renderCaminoManual();
}

// ─── Tracking pasivo de interacciones POI ────────────────────────────────
function _track(evento, ctx) {
  try {
    const token = localStorage.getItem('tr_session');
    const hdrs = { 'Content-Type': 'application/json' };
    if (token && token !== 'demo') hdrs['Authorization'] = 'Bearer ' + token;
    fetch('/api/track.php', {
      method: 'POST', headers: hdrs, keepalive: true,
      body: JSON.stringify({ evento, slug_ruta: currentRoute || SLUG || 'ni', ...ctx }),
    }).catch(() => {});
  } catch(e) {}
}

// ─── Store global de objetos POI ─────────────────────────────────────────
window._pds = {};

// ─── Diario de visitas en localStorage ───────────────────────────────────
function _diarioLoad()  {
  try { return JSON.parse(localStorage.getItem('tr_diario_' + (currentRoute || SLUG)) || '{}'); }
  catch(e) { return {}; }
}
function _diarioSave(d) {
  try { localStorage.setItem('tr_diario_' + (currentRoute || SLUG), JSON.stringify(d)); }
  catch(e) {}
}

(function() {
  const raw = localStorage.getItem('tr_session');
  if (raw === 'demo' || raw === 'null' || raw === 'undefined') localStorage.removeItem('tr_session');
  const s = localStorage.getItem('tr_session');
  _loggedIn = !!s && s !== 'demo';
})();

function _fetchSession(token) {
  return fetch('/api/auth/session.php?token=' + encodeURIComponent(token), {
    headers: { 'Authorization': 'Bearer ' + token }
  }).then(r => r.json());
}

function openLoginModal() {
  document.getElementById('login-modal').classList.add('visible');
}

function closeLoginModal() {
  document.getElementById('login-modal').classList.remove('visible');
  const errEl = document.getElementById('login-error');
  if (errEl) errEl.style.display = 'none';
  // Si cierra sin autenticarse → mostrar intereses-panel como fallback (modo preview)
  if (!_loggedIn) {
    const chk = document.getElementById('sidebar-checking');
    if (chk) chk.classList.remove('visible');
    const ip = document.getElementById('intereses-panel');
    if (ip) ip.style.display = '';
  }
}

function loginWithGoogle() {
  window.location.href = `/api/auth/google.php?redirect=/ruta/${SLUG}`;
}

async function doLogin() {
  const email = document.getElementById('login-email')?.value?.trim();
  const pass  = document.getElementById('login-pass')?.value;
  const errEl = document.getElementById('login-error');
  const btn   = document.getElementById('login-submit-btn');
  if (!email || !pass) { _loginError('Introduce email y contraseña'); return; }
  btn.textContent = 'Entrando…'; btn.disabled = true;
  errEl.style.display = 'none';
  try {
    const res = await fetch('/api/auth/login.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email, password: pass })
    });
    const d = await res.json();
    if (d.ok) {
      localStorage.setItem('tr_session', d.token);
      _loggedIn = true; _currentUser = d.user;
      _applyLoggedInUI(d.user);
      closeLoginModal();
      _cargarEstadoBookmark(SLUG);  // Cargar/restaurar ruta tras login
    } else { _loginError(d.error || 'Email o contraseña incorrectos'); }
  } catch(e) { _loginError('Error de conexión. Inténtalo de nuevo.'); }
  finally { btn.textContent = 'Entrar'; btn.disabled = false; }
}

function _loginError(msg) {
  const el = document.getElementById('login-error');
  el.textContent = msg; el.style.display = 'block';
}

function showRegister() {
  document.getElementById('view-login').style.display = 'none';
  document.getElementById('view-register').style.display = 'block';
  const e = document.getElementById('reg-error');
  if (e) e.style.display = 'none';
}

function showLogin() {
  document.getElementById('view-register').style.display = 'none';
  document.getElementById('view-login').style.display = 'block';
  const e = document.getElementById('login-error');
  if (e) e.style.display = 'none';
}

function _regError(msg) {
  const el = document.getElementById('reg-error');
  if (el) { el.textContent = msg; el.style.display = 'block'; }
}

async function doRegister() {
  const nombre = document.getElementById('reg-nombre')?.value?.trim();
  const email  = document.getElementById('reg-email')?.value?.trim();
  const pass   = document.getElementById('reg-pass')?.value;
  const pass2  = document.getElementById('reg-pass2')?.value;
  const btn    = document.getElementById('reg-submit-btn');
  if (!nombre)         { _regError('Introduce tu nombre'); return; }
  if (!email)          { _regError('Introduce tu email'); return; }
  if (pass.length < 8) { _regError('La contraseña debe tener al menos 8 caracteres'); return; }
  if (pass !== pass2)  { _regError('Las contraseñas no coinciden'); return; }
  btn.textContent = 'Creando cuenta…'; btn.disabled = true;
  try {
    const res = await fetch('/api/auth/register.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ nombre, email, password: pass })
    });
    const d = await res.json();
    if (d.ok) {
      localStorage.setItem('tr_session', d.token);
      _loggedIn = true; _currentUser = d.user; _applyLoggedInUI(d.user);
      closeLoginModal();
      _cargarEstadoBookmark(SLUG);  // Cargar/restaurar ruta tras registro
    } else { _regError(d.error || 'Error al crear la cuenta'); }
  } catch(e) { _regError('Error de conexión. Inténtalo de nuevo.'); }
  finally { btn.textContent = 'Crear cuenta'; btn.disabled = false; }
}

function _applyLoggedInUI(user) {
  const nombre = user?.nombre || 'Viajero';
  const foto   = user?.foto_url || '';
  const first  = nombre.split(' ')[0];
  const mapOverlay = document.getElementById('map-user-overlay');
  const mapAvatar  = document.getElementById('map-avatar');
  const mapNombre  = document.getElementById('map-nombre');
  if (mapOverlay) {
    mapOverlay.style.display = 'flex';
    if (mapNombre) mapNombre.textContent = first;
    if (mapAvatar) {
      if (foto) mapAvatar.innerHTML = `<img src="${foto}" alt="${first}">`;
      else      mapAvatar.textContent = first.charAt(0).toUpperCase();
    }
  }
}

async function doLogout() {
  const token = localStorage.getItem('tr_session');
  if (token) {
    try { await fetch('/api/auth/logout.php', { method:'POST', headers:{'Authorization':'Bearer '+token} }); } catch(e){}
    localStorage.removeItem('tr_session');
  }
  _loggedIn = false; _currentUser = null;
  window.location.href = '/';
}

// ═══════════════════════════════════════════════════
// TABS
// ═══════════════════════════════════════════════════
function switchTab(name, e) {
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
  document.getElementById('tab-' + name).classList.add('active');
  if (e && e.target) e.target.classList.add('active');
  else {
    document.querySelectorAll('.tab-btn').forEach(b => {
      if (b.getAttribute('onclick') && b.getAttribute('onclick').includes("'"+name+"'")) b.classList.add('active');
    });
  }
  if (name === 'camino') {
    if (_modoManual && _manualFavs.size > 0) _renderCaminoManual();
    else _initCaminoTab();
  }
  if (name === 'etapas' && _modoManual && _manualFavs.size > 0) renderPlanManual();
  if (name === 'actividades') _cargarActividades();
  if (name === 'comerdormir') {
    // Abrir el panel que ya estaba activo, o comer por defecto
    const panelActivo = document.querySelector('.cd-panel.active');
    _setComerDormir(panelActivo?.id === 'cd-panel-dormir' ? 'dormir' : 'comer');
  }
  // Panel de fotos solo visible en Visitar y solo si el usuario lo ha abierto manualmente
  if (name !== 'visitar') {
    _ocultarFotosPanel();
    if (name === 'camino') setTimeout(_ocultarFotosPanel, 300);
    // Al salir de Visitar: limpiar marcadores Visitar y restaurar estado del mapa
    _limpiarMapaVisitar();
  }
  // Al entrar en Visitar en modo manual con favoritos → mostrar solo favoritos por defecto
  if (name === 'visitar' && _modoManual && _manualFavs.size > 0) {
    _cargarVisitar();          // re-renderiza para que los aros dorados estén al día
    _setVisitarFiltroModo('favoritos');
    // _setVisitarFiltroModo → _aplicarFiltroVisitar → _actualizarMapaVisitar: ya llama al mapa
  } else if (name === 'visitar') {
    // Modo normal (sin favoritos): actualizar mapa con todos los POIs
    _actualizarMapaVisitar();
  }

  // Modo manual sin favoritos → aviso solo en camino/etapas
  if (_modoManual && (name === 'camino' || name === 'etapas') && _manualFavs.size === 0) {
    const tabEl = document.getElementById('tab-' + name);
    if (tabEl && !tabEl.querySelector('.manual-no-favs-msg')) {
      const msg = document.createElement('div');
      msg.className = 'manual-no-favs-msg';
      msg.innerHTML = `<div class="mf-ico">☆</div>
        <p>Marca con la estrella los puntos de interés que quieres visitar en la pestaña <strong>Visitar</strong>, o genera tu camino de forma automática.</p>
        <button class="mf-btn" onclick="switchTab('visitar',null)">← Ver puntos de interés</button>`;
      tabEl.insertBefore(msg, tabEl.firstChild);
    }
  }
}

// ─── Selector interno Comer / Dormir ────────────────────────────────────
function _setComerDormir(modo) {
  document.getElementById('cd-btn-comer')?.classList.toggle('active',    modo === 'comer');
  document.getElementById('cd-btn-dormir')?.classList.toggle('active',   modo === 'dormir');
  document.getElementById('cd-panel-comer')?.classList.toggle('active',  modo === 'comer');
  document.getElementById('cd-panel-dormir')?.classList.toggle('active', modo === 'dormir');
  if (modo === 'comer')  loadLugares('comida');
  if (modo === 'dormir') loadLugares('dormir');
}

// ═══════════════════════════════════════════════════
// BARRAS DE INTERÉS
// ═══════════════════════════════════════════════════
const BARRAS_DEF = [
  { id:'gastronomia', ico:'🍽', label:'Gastronomía',   desc:'Comida local, sidrerías, mercados' },
  { id:'patrimonio',  ico:'🏛', label:'Patrimonio',    desc:'Historia, monumentos, iglesias' },
  { id:'naturaleza',  ico:'🌿', label:'Naturaleza',    desc:'Paisaje, miradores, fauna' },
  { id:'pueblos',     ico:'🏘', label:'Pueblos',       desc:'Aldeas, gente local, artesanía' },
  { id:'aventura',    ico:'⛰', label:'Aventura',      desc:'Senderismo, deporte, actividades' },
  { id:'cultura',     ico:'🎭', label:'Cultura',       desc:'Fiestas, tradiciones, arte' },
  { id:'fotografia',  ico:'📸', label:'Fotografía',    desc:'Vistas, luz, momentos únicos' },
  { id:'descanso',    ico:'😌', label:'Descanso',      desc:'Ritmo lento, pausas, contemplar' },
];
const BARRAS_DEFAULTS = {
  ni:   { gastronomia:7, naturaleza:6, patrimonio:9, fotografia:6, pueblos:7, aventura:4, descanso:5, cultura:8 },
  n120: { gastronomia:9, naturaleza:8, patrimonio:7, fotografia:7, pueblos:8, aventura:5, descanso:6, cultura:7 },
  n634: { gastronomia:8, naturaleza:9, patrimonio:6, fotografia:9, pueblos:7, aventura:7, descanso:6, cultura:6 },
  n525: { gastronomia:7, naturaleza:7, patrimonio:8, fotografia:6, pueblos:8, aventura:5, descanso:6, cultura:7 },
  n540: { gastronomia:8, naturaleza:8, patrimonio:9, fotografia:7, pueblos:7, aventura:5, descanso:6, cultura:8 },
};
let _caminoCache   = {};
let _caminoLoading = false;
let _lugaresCache  = {};   // caché búsquedas Google Maps Comer/Dormir

// ── Mapeo tipo/subtipo → barra de interés ──────────────────────────────────
const _TIPO_A_BARRA = {
  restaurante:   ['gastronomia'],
  hotel:         ['descanso'],
  mirador:       ['naturaleza','fotografia'],
  monumento:     ['patrimonio','cultura'],
  naturaleza:    ['naturaleza'],
  patrimonio:    ['patrimonio'],
  fotografia:    ['fotografia'],
  pueblo:        ['pueblos','cultura'],
  actividad:     ['aventura'],
  aventura:      ['aventura'],
  senderismo:    ['aventura','naturaleza'],
  ciclismo:      ['aventura'],
  escalada:      ['aventura'],
  surf:          ['aventura'],
  kayak:         ['aventura','naturaleza'],
  via_verde:     ['aventura','naturaleza'],
  cultura:       ['cultura'],
  punto_interes: ['patrimonio'],
};
const _SUBTIPO_A_BARRA = {
  naturaleza_aire_libre:   ['naturaleza','aventura'],
  cultural_historico:      ['patrimonio','cultura'],
  gastronomico:            ['gastronomia'],
  rural_descanso:          ['descanso','naturaleza','pueblos'],
  bienestar_descanso:      ['descanso'],
  aventura_deportes:       ['aventura'],
  nautico_acuatico:        ['aventura','naturaleza'],
  educativo:               ['cultura','patrimonio'],
  urbano:                  ['cultura'],
  experiencias_singulares: ['fotografia','cultura'],
};

/**
 * Auto-selecciona POIs de BD basándose en el perfil de barras del usuario.
 * Devuelve array de POIs de `ROUTES[currentRoute].visitar` listos para
 * añadirlos a `_manualFavs` con el mismo motor que el modo manual.
 */
function _autoSeleccionarPois(barrasVals) {
  const r       = ROUTES[currentRoute];
  if (!r || !r.visitar || !r.visitar.length) return [];
  const totalKm = r.km || 0;
  const numDays = currentDays || 3;
  const inv     = !!window._rutaInvertida;

  // 1. Puntuar cada POI
  const scored = r.visitar.map(p => {
    const rawKm = _parseKm(p.km);
    const kmD   = inv ? (totalKm - rawKm) : rawKm;
    let score   = 0;

    // Tipos → barras
    (p.tipo || '').split(',').forEach(t => {
      t = t.trim();
      (_TIPO_A_BARRA[t] || []).forEach(b => { score += (barrasVals[b] || 5) * 1.0; });
    });

    // Sub-tipos → barras (peso mayor — más específico)
    (p.subtipo || '').split(',').forEach(s => {
      s = s.trim();
      (_SUBTIPO_A_BARRA[s] || []).forEach(b => { score += (barrasVals[b] || 5) * 1.4; });
    });

    // Bonus calidad
    score += (p.estrellas || 3) * 1.2;
    if (p.favorito_admin) score += 4;
    if (p.patrocinado)    score += 1.5;

    return { ...p, kmD, score };
  });

  // 2. Distribuir: dividir ruta en segmentos (1 por día) y tomar los mejores de c/u
  const segKm   = totalKm / numDays;
  const maxPerSeg = 3;  // hasta 3 POIs por etapa
  const selected  = [];

  for (let d = 0; d < numDays; d++) {
    const lo = d * segKm;
    const hi = (d + 1) * segKm + (d === numDays - 1 ? 1 : 0);
    const seg = scored
      .filter(p => p.kmD >= lo && p.kmD < hi && !selected.find(s => s.kmD === p.kmD && s.name === p.name))
      .sort((a, b) => b.score - a.score)
      .slice(0, maxPerSeg);
    selected.push(...seg);
  }

  // 3. Si hay segmentos vacíos, rellenar con los mejores globales no seleccionados
  const minPois = numDays * 2;
  if (selected.length < minPois) {
    scored
      .filter(p => !selected.find(s => s.kmD === p.kmD && s.name === p.name))
      .sort((a, b) => b.score - a.score)
      .slice(0, minPois - selected.length)
      .forEach(p => selected.push(p));
  }

  // Ordenar por km para que `_buildManualDays` los procese en orden
  return selected.sort((a, b) => a.kmD - b.kmD);
}

function _barrasKey() { return 'tr_barras_' + (currentRoute || 'ni'); }
function _getBarrasValues() {
  // Sin sesión → valores medios (no tenemos datos del usuario)
  if (!_loggedIn) {
    const slug = currentRoute || 'ni';
    return BARRAS_DEFAULTS[slug] || { gastronomia:5, naturaleza:5, patrimonio:5, fotografia:5, pueblos:5, aventura:5, descanso:5, cultura:5 };
  }
  const slug = currentRoute || 'ni';
  const saved = JSON.parse(localStorage.getItem(_barrasKey()) || 'null');
  return saved || BARRAS_DEFAULTS[slug] || { gastronomia:6, naturaleza:6, patrimonio:6, fotografia:6, pueblos:6, aventura:6, descanso:6, cultura:6 };
}
function _saveBarrasValues(vals) { localStorage.setItem(_barrasKey(), JSON.stringify(vals)); }
function _buildBarrasHTML(vals) {
  return BARRAS_DEF.map(b => {
    const v = vals[b.id] || 5;
    const pct = ((v - 1) / 9 * 100).toFixed(0);
    return `
    <div class="barra-item">
      <div class="barra-label"><span>${b.ico} ${b.label}</span><span class="barra-val" id="bv-${b.id}">${v}</span></div>
      <input class="barra-range" type="range" min="1" max="10" value="${v}" id="br-${b.id}" data-id="${b.id}" style="--pct:${pct}%" oninput="onBarraChange(this)">
    </div>`;
  }).join('');
}
function initBarras() {
  const grid = document.getElementById('barras-grid');
  if (!grid) return;
  grid.innerHTML = _buildBarrasHTML(_getBarrasValues());
}
function onBarraChange(input) {
  const v = parseInt(input.value);
  const id = input.dataset.id;
  input.style.setProperty('--pct', ((v - 1) / 9 * 100).toFixed(0) + '%');
  const valEl = document.getElementById('bv-' + id);
  if (valEl) valEl.textContent = v;
}

function _actualizarHistorialNota() { /* eliminado */ }

function _topBarrasActivas() {
  const vals = _getBarrasValues();
  return BARRAS_DEF
    .map(b => ({ label: b.label, v: vals[b.id] || 5 }))
    .sort((a, b) => b.v - a.v)
    .slice(0, 3)
    .map(b => b.label)
    .join(' · ');
}

function reabrirIntereses() {
  _modoManual = false;
  _mapaModoFavs = false;
  _restaurarMapaNormal();
  _restaurarBotonCamino();
  _ocultarFotosPanel();
  _actualizarVisitarTabCount();
  document.querySelectorAll('.manual-no-favs-msg').forEach(m => m.remove());
  const sc = document.getElementById('stats-collapsible');
  if (sc) sc.classList.remove('collapsed');
  document.getElementById('intereses-panel').style.display = '';
  const ca = document.getElementById('content-area');
  if (ca) ca.classList.remove('visible');
  _bloquearBotonesFlotantes();
  initBarras();
  _actualizarHistorialNota();
}

function _colapsarIntereses() {
  document.getElementById('intereses-panel').style.display = 'none';
  const sc = document.getElementById('stats-collapsible');
  if (sc) sc.classList.add('collapsed');
}

function _desbloquearBotonesFlotantes() {
  ['btn-hacer-ruta','btn-roadbook','btn-diario','btn-notas'].forEach(id => {
    document.getElementById(id)?.classList.remove('locked');
  });
}

function _bloquearBotonesFlotantes() {
  ['btn-hacer-ruta','btn-roadbook','btn-diario','btn-notas'].forEach(id => {
    document.getElementById(id)?.classList.add('locked');
  });
}

function _lockTab(id)   { document.getElementById(id)?.classList.add('tab-loading'); }
function _unlockTab(id) { document.getElementById(id)?.classList.remove('tab-loading'); }

async function generarMiCamino() {
  _modoManual = false;
  document.querySelectorAll('.manual-no-favs-msg').forEach(m => m.remove());
  // Sin sesión → pedir registro (es gratuito)
  // Usamos el token de localStorage directamente (más fiable que _loggedIn que es async)
  const _sesToken = localStorage.getItem('tr_session');
  if (!_sesToken || _sesToken === 'demo' || _sesToken === 'null' || _sesToken === 'undefined') {
    const vLogin = document.getElementById('view-login');
    const vReg   = document.getElementById('view-register');
    if (vReg && vLogin) {
      vLogin.style.display = 'none';
      vReg.style.display   = 'block';
      const regErr = document.getElementById('reg-error');
      if (regErr) { regErr.style.display = 'none'; }
      // Personalizar mensaje para el contexto de "Generar mi camino"
      const regTitle = vReg.querySelector('.login-title');
      const regSub   = vReg.querySelector('.login-sub');
      if (regTitle) regTitle.textContent = '¡Genera tu camino gratis!';
      if (regSub)   regSub.textContent   = 'Crea tu cuenta gratuita y personaliza tu viaje';
    }
    openLoginModal();
    return;
  }

  const btn = document.getElementById('generar-camino-btn');
  if (btn) { btn.disabled = true; btn.innerHTML = '<span class="gcb-ico">⟳</span> Generando…'; }

  // Leer y guardar barras
  const vals = {};
  BARRAS_DEF.forEach(b => { const el = document.getElementById('br-' + b.id); if (el) vals[b.id] = parseInt(el.value); });
  _saveBarrasValues(vals);

  // Guardar preferencias inmediatamente en el servidor (aunque Sonnet tarde)
  const token = localStorage.getItem('tr_session');
  if (token) {
    fetch('/api/mi_ruta.php?token=' + encodeURIComponent(token), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + token },
      body: JSON.stringify({ slug: currentRoute || 'ni', num_dias: currentDays, invertida: !!window._rutaInvertida, intereses: vals, camino: null }),
    }).catch(() => {});
  }

  // Colapsar stats + intereses como grupo
  const sc = document.getElementById('stats-collapsible');
  if (sc) sc.classList.add('collapsed');

  // Mostrar content area
  const ca = document.getElementById('content-area');
  if (ca) ca.classList.add('visible');

  // Colapsar panel de intereses, mostrar mini-barra
  _colapsarIntereses();

  // Tabs: bloquear Comer&Dormir y Visitar hasta que se cargue su contenido
  _lockTab('tab-btn-comerdormir');
  _lockTab('tab-btn-visitar');

  // Activar tab camino con spinner de carga (POIs de BD aún pueden estar llegando)
  switchTab('camino', null);
  const _caminoEl = document.getElementById('content-camino');
  if (_caminoEl) _caminoEl.innerHTML = `
    <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;padding:4rem 2rem;gap:1rem">
      <div class="camino-ia-spinner"></div>
      <p style="font-size:0.82rem;color:var(--muted);font-style:italic">Preparando tu camino…</p>
    </div>`;

  // Desbloquear botones flotantes del mapa
  _desbloquearBotonesFlotantes();

  // Limpiar caché para forzar regeneración
  const slug = currentRoute || 'ni';
  const key  = slug + (window._rutaInvertida ? '_inv' : '');
  delete _caminoCache[key];

  // ── Modo automático: usa el mismo motor que el manual ─────────────────────
  // Esperar a que los POIs de BD estén completamente cargados (max 5s)
  if (!_dbPoisLoaded) await Promise.race([_loadDBPois(), new Promise(r => setTimeout(r, 5000))]);

  const _rDB = ROUTES[currentRoute];
  const _tieneDBPois = _rDB && _rDB.visitar && _rDB.visitar.some(p => p._fromDB);
  if (_tieneDBPois) {
    _modoManual = true;
    _manualFavs.clear();

    const autoPois = _autoSeleccionarPois(vals);
    autoPois.forEach(p => {
      const rawKm = _parseKm(p.km);
      const key   = `mv:${currentRoute}:${rawKm}:${(p.name||'').toLowerCase().replace(/[^a-z0-9]/g,'').slice(0,15)}`;
      _manualFavs.add(key);
    });

    // Guardar en localStorage para que persista como manual
    _saveManualFavs();

    // Visitar y Camino con los favoritos auto-seleccionados
    _cargarVisitar();
    _aplicarFiltroVisitar();
    _unlockTab('tab-btn-visitar');
    // switchTab ya está en camino — solo renderizamos directamente
    _ocultarFotosPanel();
    _renderCaminoManual();
    renderPlanManual();
    _mostrarZonasPlan('comida');
    _mostrarZonasPlan('dormir');
    _unlockTab('tab-btn-comerdormir');

    if (btn) { btn.disabled = false; btn.innerHTML = '<span class="gcb-ico">✦</span> Generar mi camino'; }
    return;
  }

  // ── Fallback: sin POIs de BD → IA genera el camino (modo anterior) ────────
  loadCaminoIA(true, vals);

  // Visitar: estático, instantáneo
  _cargarVisitar();
  _unlockTab('tab-btn-visitar');
  switchTab('visitar', null);

  // Comer y Dormir
  _mostrarZonasPlan('comida');
  _mostrarZonasPlan('dormir');
  _unlockTab('tab-btn-comerdormir');

  if (btn) { btn.disabled = false; btn.innerHTML = '<span class="gcb-ico">✦</span> Generar mi camino'; }
}

// ── Swipe-down en tabs-bar → volver a preferencias ────────────────────────
(function _initTabsBackGesture() {
  let _tbStartY = 0;
  let _tbActive = false;
  document.addEventListener('touchstart', function(e) {
    const ca = document.getElementById('content-area');
    if (!ca || !ca.classList.contains('visible')) return;
    const tabs = document.getElementById('tabs-bar');
    if (!tabs) return;
    const r = tabs.getBoundingClientRect();
    const ty = e.touches[0].clientY;
    // Solo si el toque empieza dentro de la barra de tabs
    if (ty >= r.top && ty <= r.bottom + 30) {
      _tbStartY = ty;
      _tbActive = true;
    }
  }, { passive: true });
  document.addEventListener('touchend', function(e) {
    if (!_tbActive) return;
    _tbActive = false;
    const dy = e.changedTouches[0].clientY - _tbStartY;
    if (dy > 55) reabrirIntereses();  // deslizar hacia abajo > 55px
  }, { passive: true });
})();

function escogerManualmente() {
  _modoManual = true;
  _visitarFiltroModo = 'todos'; // resetear filtro al entrar
  _loadManualFavs();
  _cargarFavoritosServidor(currentRoute || 'ni'); // merge con servidor si hay sesión
  // Mostrar content area directamente, sin personalización
  const sc = document.getElementById('stats-collapsible');
  if (sc) sc.classList.add('collapsed');

  const ca = document.getElementById('content-area');
  if (ca) ca.classList.add('visible');

  _colapsarIntereses();
  _desbloquearBotonesFlotantes();

  // Bloquear temporalmente tabs que necesitan datos
  _lockTab('tab-btn-comerdormir');
  _lockTab('tab-btn-visitar');

  // Tab camino: renderizar sin IA (estructura básica de días)
  switchTab('camino', null);
  routeReversed ? renderPlanInverted(currentDays) : renderPlan(currentDays);

  // Visitar: estático e instantáneo
  _cargarVisitar();
  _unlockTab('tab-btn-visitar');
  switchTab('visitar', null);

  // Comer y Dormir: zonas sin plan personalizado
  _mostrarZonasPlan('comida');
  _mostrarZonasPlan('dormir');
  _unlockTab('tab-btn-comerdormir');
}

function _mostrarZonasPlan(tipo) {
  const r = ROUTES[currentRoute];
  if (!r || !r.plans) return;
  const planKeys = Object.keys(r.plans).map(Number).sort((a,b) => a-b);
  const nearestKey = planKeys.reduce((prev, curr) =>
    Math.abs(curr - currentDays) < Math.abs(prev - currentDays) ? curr : prev);
  const plan = r.plans[nearestKey] || [];
  const clsFiltro = tipo === 'comida' ? 'meal' : 'sleep';
  const icon      = tipo === 'comida' ? '🍽' : '🛏';
  const tabLabel  = tipo === 'comida' ? 'restaurantes' : 'alojamientos';

  const zonas = [];
  plan.forEach(d => {
    d.stops.filter(s => s.cls === clsFiltro).forEach(s => {
      const zona = s.desc || s.name;
      if (zona && !zonas.find(z => z === zona)) zonas.push(zona);
    });
  });

  const contId = tipo === 'dormir' ? 'content-dormir' : 'content-comer';
  const el = document.getElementById(contId);
  if (!el) return;

  if (!zonas.length) return;

  el.innerHTML = `
    <div style="padding:0.8rem">
      <div style="font-family:'Oswald',sans-serif;font-size:0.62rem;letter-spacing:2px;text-transform:uppercase;color:var(--muted);margin-bottom:0.75rem">
        Zonas planificadas · ${currentDays} día${currentDays>1?'s':''}
      </div>
      ${zonas.map(z => `
        <div style="display:flex;align-items:center;gap:0.8rem;padding:0.8rem;border:1px solid var(--border);margin-bottom:0.5rem;background:var(--parchment);cursor:pointer;transition:background 0.15s"
             onclick="loadLugares('${tipo === 'comida' ? 'comida' : 'dormir'}')"
             onmouseenter="this.style.background='var(--aged)'" onmouseleave="this.style.background='var(--parchment)'">
          <span style="font-size:1.3rem">${icon}</span>
          <div style="flex:1">
            <div style="font-size:0.88rem;font-weight:600;margin-bottom:0.1rem">${z}</div>
            <div style="font-family:'Oswald',sans-serif;font-size:0.65rem;letter-spacing:1px;color:var(--muted)">Buscar ${tabLabel} cerca →</div>
          </div>
        </div>
      `).join('')}
      <div style="font-size:0.75rem;color:var(--muted);font-style:italic;margin-top:0.5rem">
        Las opciones exactas dependen de tu ubicación GPS en el momento de la parada.
      </div>
    </div>`;
}

async function _autoGuardarMiRuta() {
  const token = localStorage.getItem('tr_session');
  if (!token) return; // solo si hay sesión
  const slug = currentRoute || 'ni';
  try {
    await fetch('/api/mi_ruta.php?token=' + encodeURIComponent(token), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + token },
      body: JSON.stringify({
        slug,
        num_dias:  currentDays,
        invertida: !!window._rutaInvertida,
        intereses: _getBarrasValues(),
        camino:    _caminoCache[slug + (window._rutaInvertida ? '_inv' : '')] || null,
      })
    });
    _miRutaGuardada = true;
    const bbtn = document.getElementById('route-bookmark-btn');
    if (bbtn) { bbtn.classList.add('saved'); bbtn.title = 'Ruta guardada automáticamente'; }
  } catch(e) {}
}

// ── Parámetros de planificación temporal (ajustables) ────────────────────
const _POI_VISIT_TIMES = {
  // ── Tipos principales de la BD ──────────────────────────────────────────
  'restaurante':    60,   // comida sentado
  'hotel':          15,   // solo parada/check-in
  'mirador':        20,   // vista + foto
  'monumento':      60,   // visita exterior
  'museo':         150,   // visita completa con colecciones
  'castillo':       90,   // recinto + interior
  'ermita':         20,   // exterior + foto
  'puente':         15,   // foto y paso
  'naturaleza':     90,   // paseo por paraje natural
  'parque_natural': 120,  // reserva o parque con rutas cortas
  'patrimonio':     60,   // similar a monumento
  'fotografia':     20,   // parada fotográfica, no visita
  'pueblo':         90,   // paseo por el casco urbano
  'pueblo_blanco':  90,   // igual que pueblo
  'bodega':        120,   // visita + cata
  'gastronomia':    90,   // mercado, sidrería, espacio gastronómico
  'cultura':        90,   // espacio cultural, teatro, festival
  'aventura':      150,   // actividad de aventura genérica
  'actividad':     120,   // actividad no especificada
  'playa':         120,   // tiempo de playa
  'playa_fluvial': 120,   // playa de río / poza
  'camping':        15,   // parada rápida
  'area_descanso':  30,   // descanso en área de servicio
  'punto_interes':  40,   // punto de interés genérico
  // ── Actividades específicas ──────────────────────────────────────────────
  'senderismo':    180,   // ruta de senderismo completa
  'ciclismo':      120,   // ruta ciclista
  'escalada':      180,   // sesión de escalada
  'via_verde':     150,   // recorrido por vía verde
  'rutas_4x4':     180,   // ruta off-road
  'surf':          180,   // clase o sesión de surf
  'kayak':         120,   // excursión en kayak
  'rafting':       150,   // descenso en aguas bravas
  'tirolina':       60,   // traslado + actividad
  'equitacion':    120,   // ruta a caballo
  'deportes_nauticos': 120,
  'turismo_activo':    120,
  // ── Sub-tipos de actividad ───────────────────────────────────────────────
  'naturaleza_aire_libre':   90,
  'cultural_historico':      75,
  'gastronomico':            90,
  'rural_descanso':          60,
  'bienestar_descanso':      90,
  'aventura_deportes':      150,
  'nautico_acuatico':       120,
  'educativo':               60,
  'urbano':                  60,
  'experiencias_singulares': 120,
};
const _DAILY_HOURS      = 10;  // horas útiles por día (salida 8h → llegada 18h)
const _AVG_SPEED_KMH    = 60;  // velocidad media en carreteras nacionales
const _MEAL_MIN         = 60;  // pausa para comer (minutos)
const _DAY_OVERFLOW_MIN = 60;  // desbordamiento máximo permitido antes de arrastrar al día siguiente

function _poiVisitTime(tipo) {
  const t = ((tipo || '').split(',')[0]).trim();
  return _POI_VISIT_TIMES[t] || 25;
}

/**
 * Calcula los parámetros clave del algoritmo manual para la ruta y días actuales.
 * Todos los valores derivados de constantes modificables → fácil tuning.
 *
 * @returns {{ kmPerDay, driveMinPerDay, visitBudgetPerDay, avgPoiMin, maxPoisPerDay, maxPoisTotal }}
 */
function _calcRouteStats() {
  const r = ROUTES[currentRoute];
  if (!r) return null;
  const totalKm        = r.km || 0;
  const numDays        = currentDays || 3;
  const kmPerDay       = totalKm / numDays;
  const driveMinPerDay = (kmPerDay / _AVG_SPEED_KMH) * 60;
  const visitBudgetPerDay = Math.max(30, (_DAILY_HOURS * 60) - driveMinPerDay - _MEAL_MIN);

  // Tiempo medio POI = media aritmética de todos los valores de _POI_VISIT_TIMES
  const times    = Object.values(_POI_VISIT_TIMES);
  const avgPoiMin = Math.round(times.reduce((s, t) => s + t, 0) / times.length);

  const maxPoisPerDay = Math.max(1, Math.floor(visitBudgetPerDay / avgPoiMin));
  const maxPoisTotal  = maxPoisPerDay * numDays;

  return { kmPerDay, driveMinPerDay, visitBudgetPerDay, avgPoiMin, maxPoisPerDay, maxPoisTotal };
}

/**
 * Calcula cuántos minutos de presupuesto de visita quedan dado lo ya seleccionado.
 * Usa los tiempos REALES de cada POI seleccionado (no el promedio).
 * Se basa en el presupuesto TOTAL de la ruta (todos los días sumados).
 *
 * @returns {{ totalBudget, usedMin, remainingMin, maxMore }}
 */
function _calcRemainingBudget() {
  const stats = _calcRouteStats();
  if (!stats) return null;
  const totalBudget = stats.visitBudgetPerDay * (currentDays || 3);
  const usedMin = [..._manualFavs].reduce((sum, key) => {
    // Buscar el tipo del POI seleccionado en r.visitar
    const r = ROUTES[currentRoute];
    if (!r || !r.visitar) return sum;
    // La key tiene formato "mv:slug:rawKm:nombre" — buscar por rawKm
    const parts  = key.split(':');
    const rawKm  = parseFloat(parts[2]);
    const poi    = r.visitar.find(p => Math.abs((_parseKm(p.km) || 0) - rawKm) < 0.5);
    return sum + _poiVisitTime(poi ? poi.tipo : 'punto_interes');
  }, 0);
  const remainingMin = Math.max(0, totalBudget - usedMin);
  const avgPoiMin    = stats.avgPoiMin;
  const maxMore      = Math.floor(remainingMin / avgPoiMin);
  return { totalBudget, usedMin, remainingMin, maxMore };
}

/**
 * Busca la población más importante cercana al último POI del día.
 * Ventana: lastPoiKm - BACK … lastPoiKm + FWD.
 * Agrupa por municipio, pondera por score / (1 + dist/8) para preferir
 * poblaciones próximas pero ceder ante ciudades muy grandes más adelante.
 * Devuelve { lugar, km, score, dist, candidates[] } para debug.
 */
function _findLargestTown(lastPoiKm, allPois, inv, totalKm) {
  if (!allPois || !allPois.length) return null;
  // Ventana amplia: 30 km hacia atrás, 60 km hacia adelante
  const BACK = 30, FWD = 60;
  const BAD  = /^(desvío|desvio|bifurcación|bifurcacion|km\s|pk\s|salida\s|enlace\s)/i;

  const towns = {};
  for (const p of allPois) {
    const pkm  = inv ? (totalKm - _parseKm(p.km)) : _parseKm(p.km);
    const diff = pkm - lastPoiKm;
    if (diff < -BACK || diff > FWD) continue;
    // Municipio limpio: poblacion (BD) o lugar (estático) — nunca nombre del POI
    const rawMun = (p.poblacion && p.poblacion.trim()) ? p.poblacion.trim()
                 : (p.lugar    && p.lugar.trim())     ? p.lugar.trim() : null;
    const lugar = rawMun && !BAD.test(rawMun) ? rawMun : null;
    if (!lugar) continue;
    const absDist = Math.abs(diff);
    if (!towns[lugar]) towns[lugar] = { km: pkm, score: 0, dist: absDist };
    towns[lugar].score += (p.gmc || 0) + (p.tr || 0) * 100 + (p.estrellas || 0) * 10;
    if (absDist < towns[lugar].dist) { towns[lugar].km = pkm; towns[lugar].dist = absDist; }
  }

  const candidates = Object.entries(towns)
    .map(([lugar, d]) => ({ lugar, km: d.km, score: d.score, dist: Math.round(d.dist),
      weighted: Math.round(d.score / (1 + d.dist / 8)) }))
    .sort((a, b) => b.weighted - a.weighted);

  if (!candidates.length) return null;
  return { ...candidates[0], candidates };
}

/**
 * Devuelve TODOS los municipios presentes en r.visitar entre fromKm y toKm,
 * ordenados de mayor a menor score (gmc + tr×100). Máx. 10 resultados.
 */
function _findAllTownsInRange(fromKm, toKm, allPois, inv, totalKm) {
  if (!allPois || !allPois.length) return [];
  const BAD = /^(desvío|desvio|bifurcación|bifurcacion|km\s|pk\s|salida\s|enlace\s)/i;
  const towns = {};
  for (const p of allPois) {
    const pkm = inv ? (totalKm - _parseKm(p.km)) : _parseKm(p.km);
    if (pkm < fromKm || pkm > toKm) continue;
    const rawMun2 = (p.poblacion && p.poblacion.trim()) ? p.poblacion.trim()
                  : (p.lugar    && p.lugar.trim())     ? p.lugar.trim() : null;
    const lugar = rawMun2 && !BAD.test(rawMun2) ? rawMun2 : null;
    if (!lugar) continue;
    if (!towns[lugar]) towns[lugar] = { km: pkm, score: 0 };
    towns[lugar].score += (p.gmc || 0) + (p.tr || 0) * 100 + (p.estrellas || 0) * 10;
    if (pkm < towns[lugar].km) towns[lugar].km = pkm;
  }
  return Object.entries(towns)
    .map(([lugar, d]) => ({ lugar, km: Math.round(d.km), score: d.score }))
    .sort((a, b) => b.score - a.score)
    .slice(0, 10);
}

// Busca el municipio más cercano al km final del día para sugerir dónde dormir.
// Devuelve p.lugar (municipio) si existe, si no p.name.
// Excluye tipos sin capacidad de alojamiento real.
function _findDormirCerca(kmEnd, allPois) {
  if (!allPois || !allPois.length) return null;
  // Tipos claramente sin alojamiento → saltar
  const AVOID  = new Set(['ermita','mirador','playa','playa_fluvial','puente',
    'area_descanso','punto_interes','senderismo','ciclismo','escalada',
    'rutas_4x4','tirolina','rafting','parapente','surf','kayak','via_verde']);
  // Tipos que suelen estar en núcleos urbanos con oferta hotelera → bonus
  const PREFER = new Set(['museo','gastronomia','pueblo_blanco','bodega','mercado',
    'monumento','castillo']);
  let best = null, bestScore = 9999;
  for (const p of allPois) {
    const pk      = _parseKm(p.km);
    const dist    = Math.abs(pk - kmEnd);
    if (dist > 60) continue;
    const tipoKey = ((p.tipo || '').split(',')[0]).trim();
    if (AVOID.has(tipoKey)) continue;           // excluir sin alojamiento
    const bonus = PREFER.has(tipoKey) ? 15 : 0;
    const score = dist - bonus;
    if (score < bestScore) {
      bestScore = score;
      best = (p.poblacion && p.poblacion.trim()) ? p.poblacion.trim()
           : (p.lugar    && p.lugar.trim())     ? p.lugar.trim() : null;
    }
  }
  return best;
}

// ── Construcción compartida de días manuales por km ──────────────────────
function _getManualFavPois() {
  const r   = ROUTES[currentRoute];
  const inv = !!window._rutaInvertida;
  if (!r || !r.visitar) return [];
  const totalKm = r.km || 0;
  const sorted = [...r.visitar].sort((a, b) => (_parseKm(a.km) || 0) - (_parseKm(b.km) || 0));
  const lista  = inv ? sorted.reverse() : sorted;
  const seen   = new Set();   // deduplicar por nombre+km
  return lista
    .map(p => {
      const rawKm = _parseKm(p.km);
      const kmD   = inv ? (totalKm - rawKm) : rawKm;
      const key   = `mv:${currentRoute}:${rawKm}:${(p.name||'').toLowerCase().replace(/[^a-z0-9]/g,'').slice(0,15)}`;
      return { ...p, rawKm, kmD, key };
    })
    .filter(p => {
      if (!_manualFavs.has(p.key)) return false;
      // Deduplicar por nombre normalizado (misma atracción con km distintos en BD → una sola vez)
      const dk = (p.name || '').toLowerCase().replace(/\s+/g, '');
      if (seen.has(dk)) return false;
      seen.add(dk);
      return true;
    });
}

// Complementa _getManualFavPois con POIs en _manualFavs que no están en r.visitar
// (caso: BD no cargada aún, POIs solo en window._pds de sesiones previas)
function _getManualFavPoisFull() {
  const r     = ROUTES[currentRoute];
  const inv   = !!window._rutaInvertida;
  const totalKm = (r && r.km) || 0;
  const fromVisitar = _getManualFavPois();
  const visitarKeys = new Set(fromVisitar.map(p => p.key));
  const seenNames   = new Set(fromVisitar.map(p => (p.name||'').toLowerCase().replace(/\s+/g,'')));

  // Añadir cualquier favorito cuya clave esté en _manualFavs y en window._pds pero no en r.visitar
  const extra = [];
  _manualFavs.forEach(key => {
    if (visitarKeys.has(key)) return;
    const poi = window._pds?.[key];
    if (!poi) return;
    const dk = (poi.name||'').toLowerCase().replace(/\s+/g,'');
    if (seenNames.has(dk)) return;
    seenNames.add(dk);
    const rawKm = _parseKm(poi.km);
    const kmD   = inv ? (totalKm - rawKm) : rawKm;
    extra.push({ ...poi, rawKm, kmD, key });
  });
  return [...fromVisitar, ...extra].sort((a,b) => a.kmD - b.kmD);
}

/**
 * Reconstruye g.stops y g.horas_est a partir de g.dayPois y g.driveMins.
 * Se llama tanto en la fase inicial como tras el reequilibrado por tiempo.
 */
function _rebuildDayStops(g, isFirst, isLast, numDays) {
  const TIMES_AM_D1 = ['08:30','09:30','10:30','11:30','12:00'];
  const TIMES_AM    = ['09:00','10:00','11:00','12:00','12:30'];
  const TIMES_PM    = ['15:00','16:00','17:00','18:00','19:00'];
  g.horas_est = ((g.driveMins + g.usedVisit + _MEAL_MIN) / 60).toFixed(1);
  const half   = Math.ceil(g.dayPois.length / 2);
  const timesA = isFirst ? TIMES_AM_D1 : TIMES_AM;
  const stops  = [];
  if (isFirst) {
    stops.push({ time:'08:30', icon:'☀️', cls:'meal',
      name:'Salida — inicio del viaje', desc:`km 0 · ${g.driveKm} km por delante` });
  }
  g.dayPois.slice(0, half).forEach((p, i) => {
    stops.push({ time: timesA[Math.min(i, timesA.length-1)], icon: p.icon||'📍',
      cls:'visit', name:p.name, desc:p.desc||'', visitMin:_poiVisitTime(p.tipo) });
  });
  stops.push({ time:'13:30', icon:'🍽', cls:'meal', name:'Parada para comer', desc:'' });
  g.dayPois.slice(half).forEach((p, i) => {
    stops.push({ time: TIMES_PM[Math.min(i, TIMES_PM.length-1)], icon: p.icon||'📍',
      cls:'visit', name:p.name, desc:p.desc||'', visitMin:_poiVisitTime(p.tipo) });
  });
  if (isLast) {
    stops.push({ time:'21:00', icon:'🏁', cls:'visit',
      name:'Llegada — fin de la ruta',
      desc:`km ${g.kmEnd} · Ruta completa en ${numDays} día${numDays>1?'s':''}` });
  } else {
    stops.push({ time:'22:00', icon:'🏨', cls:'sleep',
      name: g.dormir_en ? `Noche en ${g.dormir_en}` : 'Alojamiento de etapa',
      desc:`Etapa ${g.day} · km ${g.kmStart}–${g.kmEnd}` });
  }
  g.stops = stops;
}

function _buildManualDays(favPois) {
  const r       = ROUTES[currentRoute];
  const totalKm = r ? (r.km || 0) : 0;
  const numDays = currentDays || 3;

  // Deduplicar favPois por nombre normalizado (segunda línea de defensa, por si la BD tiene duplicados)
  const _dupSeen = new Set();
  favPois = favPois.filter(p => {
    const dk = (p.name || '').toLowerCase().replace(/\s+/g, '');
    if (_dupSeen.has(dk)) return false;
    _dupSeen.add(dk);
    return true;
  });

  // Para buscar municipios de pernocta: usar POIs estáticos (tienen lugar) + DB (si tienen lugar)
  const dbPois    = (r && r.visitar) ? r.visitar : [];
  const staticRef = _STATIC_POIS[currentRoute] || [];
  // Mezclar: los estáticos con lugar primero, luego los de BD (pueden aportar nombre)
  const allPois   = staticRef.length ? [...staticRef, ...dbPois] : dbPois;

  if (!favPois.length) {
    return Array.from({length: numDays}, (_, d) => ({
      day: d+1, label:`Día ${d+1}`, km:'0 km', kmStart:0, kmEnd:totalKm,
      horas_est:null, dormir_en:null, stops:[], dayPois:[],
    }));
  }

  // ── Algoritmo geográfico con sleeping town real ──────────────────────────
  // Cada día arranca desde el km de la población de pernocta del día anterior
  // (kmCursor). El tramo rough se calcula proporcionalmente a los km restantes.
  // Al final del día, _findLargestTown halla la población más grande entre el
  // último POI del día y el primer POI del siguiente; su km pasa a ser kmEnd
  // real, y a su vez el nuevo kmCursor del día siguiente.
  const inv     = !!window._rutaInvertida;
  const result    = [];
  const carryOver = [];
  let   kmCursor  = 0;   // km real de inicio del día actual (sleeping town del anterior)

  for (let d = 0; d < numDays; d++) {
    const isFirst = d === 0;
    const isLast  = d === numDays - 1;

    // Estimación del km final: reparto proporcional de los km restantes
    const remainingKm   = totalKm - kmCursor;
    const remainingDays = numDays - d;
    const roughKmEnd    = isLast ? totalKm : kmCursor + remainingKm / remainingDays;

    // POIs de este segmento + arrastres, ordenados por km
    const segPois = [
      ...carryOver.splice(0),
      ...favPois.filter(p => p.kmD > kmCursor && p.kmD <= roughKmEnd),
    ].sort((a, b) => a.kmD - b.kmD);

    // Presupuesto de tiempo para visitas
    const roughDriveKm   = roughKmEnd - kmCursor;
    const roughDriveMins = (roughDriveKm / _AVG_SPEED_KMH) * 60;
    const visitBudget    = Math.max((_DAILY_HOURS * 60) - roughDriveMins - _MEAL_MIN, 60);
    let   usedVisit      = 0;
    const dayPois        = [];

    for (const p of segPois) {
      const visitM = _poiVisitTime(p.tipo);
      const fits   = usedVisit + visitM <= visitBudget + _DAY_OVERFLOW_MIN;
      if (fits || dayPois.length === 0) {
        dayPois.push(p); usedVisit += visitM;
      } else if (!isLast) {
        carryOver.push(p);
      } else {
        dayPois.push(p);   // último día: incluir siempre
      }
    }

    // ── Población de pernocta: la más grande en el entorno del último POI del día ──
    let kmEnd      = isLast ? totalKm : roughKmEnd;
    let dormir_en  = null;
    let dormirDebug = null;
    if (!isLast) {
      const lastPoi     = dayPois.length ? dayPois[dayPois.length - 1] : null;
      const lastPoiKm   = lastPoi ? lastPoi.kmD : kmCursor;
      const firstNextPoi = favPois.find(p => p.kmD > roughKmEnd) || null;
      const firstNextKm  = firstNextPoi ? firstNextPoi.kmD : totalKm;

      const town     = _findLargestTown(lastPoiKm, allPois, inv, totalKm);
      const top10    = _findAllTownsInRange(lastPoiKm, firstNextKm, allPois, inv, totalKm);

      dormirDebug = {
        lastPoi:      lastPoi ? { name: lastPoi.name, lugar: lastPoi.lugar||'', km: Math.round(lastPoiKm) } : null,
        firstNextPoi: firstNextPoi ? { name: firstNextPoi.name, lugar: firstNextPoi.lugar||'', km: Math.round(firstNextKm) } : null,
        top10,
        chosen: null,
      };
      if (town && town.km > kmCursor) {
        kmEnd     = town.km;
        dormir_en = town.lugar;
        dormirDebug.chosen = { lugar: town.lugar, km: Math.round(town.km) };
      } else {
        dormir_en = _findDormirCerca(roughKmEnd, allPois);
        dormirDebug.chosen = dormir_en ? { lugar: dormir_en, km: Math.round(roughKmEnd), fallback: true } : null;
      }
    }

    const driveKm   = Math.max(0, Math.round(kmEnd - kmCursor));
    const driveMins = (driveKm / _AVG_SPEED_KMH) * 60;

    // Deduplicar dayPois por nombre antes de calcular tiempos (BD puede tener duplicados)
    { const _ddB = new Set();
      dayPois.splice(0, dayPois.length, ...dayPois.filter(p => {
        const dk = (p.name||'').toLowerCase().replace(/\s+/g,'');
        if (_ddB.has(dk)) return false; _ddB.add(dk); return true;
      }));
      usedVisit = dayPois.reduce((s,p) => s + _poiVisitTime(p.tipo), 0);
    }
    result.push({
      day:        d+1,
      label:      `Día ${d+1} · km ${Math.round(kmCursor)}–${Math.round(kmEnd)}`,
      km:         `${driveKm} km`,
      kmStart:    Math.round(kmCursor),
      kmEnd:      Math.round(kmEnd),
      driveKm,
      driveMins:  Math.round(driveMins),
      usedVisit:  Math.round(usedVisit),
      horas_est:  null,
      dormir_en,
      dormirDebug,
      stops:      [],
      dayPois,
    });
    _rebuildDayStops(result[d], isFirst, isLast, numDays);
    kmCursor = kmEnd;   // el día siguiente arranca desde aquí
  }

  // ── Fase 2: Reequilibrado por tiempo ─────────────────────────────────────
  // Si dos días adyacentes difieren >90 min en tiempo total, desplaza POIs
  // desde el día pesado hacia el ligero. Máx. 5 pasadas, ≥1 POI por día.
  const changed = new Set();
  for (let pass = 0; pass < 5; pass++) {
    let moved = false;
    for (let d = 0; d < result.length - 1; d++) {
      const a = result[d], b = result[d + 1];
      const totalA = a.driveMins + a.usedVisit + _MEAL_MIN;
      const totalB = b.driveMins + b.usedVisit + _MEAL_MIN;
      const diff   = totalA - totalB;
      if (Math.abs(diff) <= 90) continue;

      if (diff > 0 && a.dayPois.length > 1) {
        // Día A demasiado pesado: mover su último POI al frente de B
        const poi    = a.dayPois[a.dayPois.length - 1];
        const visitM = _poiVisitTime(poi.tipo);
        const budgetB = Math.max((_DAILY_HOURS * 60) - b.driveMins - _MEAL_MIN, 60);
        if (b.usedVisit + visitM <= budgetB + _DAY_OVERFLOW_MIN) {
          a.dayPois.pop(); a.usedVisit -= visitM;
          b.dayPois.unshift(poi); b.usedVisit += visitM;
          changed.add(d); changed.add(d + 1); moved = true;
        }
      } else if (diff < 0 && b.dayPois.length > 1) {
        // Día B demasiado pesado: mover su primer POI al final de A
        const poi    = b.dayPois[0];
        const visitM = _poiVisitTime(poi.tipo);
        const budgetA = Math.max((_DAILY_HOURS * 60) - a.driveMins - _MEAL_MIN, 60);
        if (a.usedVisit + visitM <= budgetA + _DAY_OVERFLOW_MIN) {
          b.dayPois.shift(); b.usedVisit -= visitM;
          a.dayPois.push(poi); a.usedVisit += visitM;
          changed.add(d); changed.add(d + 1); moved = true;
        }
      }
    }
    if (!moved) break;
  }
  // Reconstruir stops y horas_est sólo para los días que cambiaron
  changed.forEach(d => _rebuildDayStops(result[d], d === 0, d === numDays - 1, numDays));

  return result;
}

function _renderCaminoManual() {
  const el = document.getElementById('content-camino');
  if (!el) return;
  // Aseguramos que el panel de fotos no quede abierto al mostrar el camino
  _ocultarFotosPanel();
  document.querySelectorAll('.vsf-fotos-btn').forEach(b => b.classList.remove('active'));

  const favPois = _getManualFavPoisFull();
  if (!favPois.length) {
    el.innerHTML = `<div style="padding:2rem 1.5rem;text-align:center;color:var(--muted);font-style:italic;font-size:0.85rem">
      Marca favoritos en <strong>Visitar</strong> para construir tu camino.</div>`;
    return;
  }

  const inv   = !!window._rutaInvertida;
  const days  = _buildManualDays(favPois);
  _manualDaysData = days;
  _openDays = new Set();   // todos cerrados → ruta completa en el mapa

  el.innerHTML = days.map((g, idx) => {
    // Deduplicar dayPois por nombre antes de renderizar
    const _ddR = new Set();
    const dayPoisUniq = (g.dayPois || []).filter(p => {
      const dk = (p.name || '').toLowerCase().replace(/\s+/g, '');
      if (_ddR.has(dk)) return false;
      _ddR.add(dk); return true;
    });
    const items = dayPoisUniq.map(p => {
      // Registrar en store global para que _abrirDetallePoi encuentre los datos
      if (p.key) window._pds[p.key] = p;
      const tipoKey   = ((p.tipo || 'punto_interes').split(',')[0]).trim();
      const td        = _POI_TIPOS_FRONT[tipoKey] || _POI_TIPOS_FRONT['punto_interes'];
      const estrellas = Math.min(5, Math.max(1, p.estrellas || 3));
      const starsHtml = `<span style="color:#f59e0b">${'★'.repeat(estrellas)}</span><span style="color:rgba(0,0,0,0.15)">${'☆'.repeat(5-estrellas)}</span>`;
      const _cImg = p.imagen || (p.imagenes && p.imagenes[0]) || '';
      return `
      <div class="camino-item" data-key="${p.key}" data-km="${p.kmD}" onclick="_irAlPoiEnMapa('${p.key}')" style="cursor:pointer;flex-direction:column;align-items:stretch">
        ${_cImg && window._fotosOn !== false ? `<img src="${_cImg}" alt="${p.name}" loading="lazy" onerror="this.style.display='none'" class="poi-fullimg">` : ''}
        <div style="display:flex">
          <div class="camino-km-col">
            <div class="camino-km-num">${p.kmD > 0 ? p.kmD : 1}</div>
            <div class="camino-km-lbl">km</div>
            <div class="poi-icon-tipo" style="background:${td.bg};border:1.5px solid ${td.color}33;width:26px;height:26px;margin-top:0.4rem">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="${td.color}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">${td.svg}</svg>
            </div>
          </div>
          <div class="camino-body">
            <div class="camino-type feel">${tipoKey.replace(/_/g,' ')}</div>
            <h4>${p.name}</h4>
            <p>${p.desc || ''}</p>
            <div class="poi-estrellas" style="margin-top:0.2rem">${starsHtml}</div>
          </div>
        </div>
      </div>`;
    }).join('') || `<div style="padding:0.8rem 1rem;font-size:0.78rem;color:var(--muted);font-style:italic">Sin paradas en este tramo</div>`;

    // Poblaciones de salida y llegada del día
    const r       = ROUTES[currentRoute];
    const rStart  = inv ? (r.endLabel||'') : (r.startLabel||'');
    const rEnd    = inv ? (r.startLabel||'') : (r.endLabel||'');
    const salida  = idx === 0 ? rStart : (days[idx-1]?.dormir_en || `km ${days[idx-1]?.kmEnd||'?'}` );
    const llegada = idx === days.length - 1 ? rEnd : (g.dormir_en || `km ${g.kmEnd}`);
    const nPois   = g.dayPois.length;
    const dayId   = `cmd-day-body-${idx}`;
    const openCls = '';
    const caretDir = '▼';
    return `<div class="camino-manual-day${openCls}" id="cmd-day-${idx}">
      <div class="camino-manual-day-hdr" onclick="_toggleCaminoDay(${idx})" style="cursor:pointer">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:0.5rem">
          <div>
            <div class="cmd-hdr-line1">${g.label} · ${nPois > 0 ? nPois + ' parada' + (nPois!==1?'s':'') : 'etapa de tránsito'} · ~${g.horas_est||'?'}h</div>
            <div class="cmd-hdr-line2">${salida}${llegada ? ' → ' + llegada : ''}</div>
          </div>
          <div style="display:flex;align-items:center;gap:0.4rem;flex-shrink:0;margin-top:0.2rem">
            <button onclick="event.stopPropagation();_showDayDetail(${idx})" title="Ver desglose del día"
              style="background:none;border:1px solid rgba(0,0,0,0.15);border-radius:50%;width:18px;height:18px;font-size:0.6rem;cursor:pointer;color:var(--muted);display:flex;align-items:center;justify-content:center;padding:0;line-height:1">ⓘ</button>
            <span class="cmd-day-caret" style="font-size:0.55rem;opacity:0.5">${caretDir}</span>
          </div>
        </div>
      </div>
      <div class="camino-day-body" id="${dayId}">${items}</div>
    </div>`;
  }).join('');

  // Mapa en modo favoritos
  _mapaModoFavs = true;
  _updateManualFavMarkers(favPois);
  _updateDormirMarkers(days);
  // Aplicar filtro por días abiertos (día 0 por defecto)
  _updateMapForOpenDays();

  // Botón header → "Regenerar" (onclick sigue en _caminoFilterBtnClick, enruta por modo)
  const hBtn = document.getElementById('camino-filter-btn');
  if (hBtn) { hBtn.textContent = '↻ Regenerar'; hBtn.classList.remove('active'); }

  // ── Serializar el camino manual en formato {modo,dias} y guardarlo en caché ─
  // Así _autoGuardarMiRuta() lo incluye en camino_data y se restaura al volver
  const manualCaminoData = {
    modo: 'manual',
    dias: days.map(g => ({
      dia:             g.day,
      km_inicio:       g.kmStart,
      km_fin:          g.kmEnd,
      horas_estimadas: parseFloat(g.horas_est || 0),
      dormir_en:       g.dormir_en || '',
      paradas: g.dayPois.map(p => ({
        km:         p.kmD,
        tipo:       ((p.tipo || 'punto_interes').split(',')[0]).trim(),
        icono:      p.icon || '📍',
        titulo:     p.name,
        desc:       p.desc || '',
        min_visita: _poiVisitTime(p.tipo),
      })),
    })),
  };
  const _caminoCacheKey = (currentRoute || 'ni') + (window._rutaInvertida ? '_inv' : '');
  _caminoCache[_caminoCacheKey] = manualCaminoData;

  // Guardar Mi Ruta con días, inversión y el camino serializado — activa el corazón
  _autoGuardarMiRuta();
}

function renderPlanManual() {
  const el = document.getElementById('day-plan-content');
  if (!el) return;
  const favPois = _getManualFavPoisFull();
  if (!favPois.length) {
    el.innerHTML = `<div style="padding:2rem 1.5rem;text-align:center;color:var(--muted);font-style:italic;font-size:0.85rem">
      Marca favoritos en <strong>Visitar</strong> para ver tu plan de días.</div>`;
    return;
  }
  const days = _buildManualDays(favPois);
  el.innerHTML = days.map(d => _dayBlockHtml(d)).join('');
}

// ── Popup desglose de tiempo por día ─────────────────────────────────────
function _showDayDetail(idx) {
  const g = _manualDaysData[idx];
  if (!g) return;

  const segs = [];
  const fmtMin = m => m >= 60
    ? `${Math.floor(m/60)}h${m%60>0?' '+(m%60)+'min':''}` : `${m} min`;

  segs.push({ tipo:'drive', icon:'🚗', label:`Conducción · ${g.driveKm} km`,
    min: g.driveMins, color:'#6b7280' });

  // Deduplicar dayPois por nombre antes de renderizar (defensa final)
  const _ddSeen = new Set();
  const dayPoisUniq = (g.dayPois || []).filter(p => {
    const dk = (p.name || '').toLowerCase().replace(/\s+/g, '');
    if (_ddSeen.has(dk)) return false;
    _ddSeen.add(dk);
    return true;
  });

  dayPoisUniq.forEach(p => {
    const m = _poiVisitTime(p.tipo);
    const tipoKey = ((p.tipo||'punto_interes').split(',')[0]).trim();
    segs.push({ tipo:'poi', icon: p.icon||'📍', label: p.name, min: m,
      color:'#b84a2a', subtipo: tipoKey.replace(/_/g,' ') });
  });

  segs.push({ tipo:'meal', icon:'🍽', label:'Parada para comer',
    min: _MEAL_MIN, color:'#d97706' });

  const totalMin = segs.reduce((s,x)=>s+x.min, 0);
  const totalFmt = fmtMin(totalMin);

  // Barra proporcional superior
  const barSegs = segs.map(s =>
    `<div style="flex:${s.min};background:${s.color};opacity:${s.tipo==='drive'?0.35:s.tipo==='meal'?0.55:0.82}" title="${s.label}: ${fmtMin(s.min)}"></div>`
  ).join('');

  // Filas de detalle
  const rows = segs.map(s => {
    const pct = Math.round((s.min/totalMin)*100);
    const isFill = s.tipo==='poi';
    return `
    <div style="display:flex;align-items:flex-start;gap:0.8rem;padding:0.6rem 0;border-bottom:1px solid #f5f0eb">
      <span style="font-size:1.05rem;width:1.6rem;text-align:center;flex-shrink:0;padding-top:0.05rem">${s.icon}</span>
      <div style="flex:1;min-width:0">
        <div style="font-size:0.82rem;font-weight:${isFill?'600':'400'};color:#1c1308;
          white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${s.label}</div>
        ${s.subtipo?`<div style="font-size:0.68rem;color:#9ca3af;margin-top:0.05rem">${s.subtipo}</div>`:''}
        <div style="height:4px;background:#f0ebe4;border-radius:3px;margin-top:0.3rem">
          <div style="height:4px;background:${s.color};border-radius:3px;width:${pct}%;
            opacity:${s.tipo==='drive'?0.45:s.tipo==='meal'?0.6:0.85}"></div>
        </div>
      </div>
      <span style="font-size:0.8rem;font-weight:700;color:#4b5563;flex-shrink:0;
        min-width:4rem;text-align:right;padding-top:0.1rem">${fmtMin(s.min)}</span>
    </div>`;
  }).join('');

  const html = `
  <div id="day-detail-overlay"
    onclick="if(event.target===this)_closeDayDetail()"
    style="position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:10000;
      display:flex;align-items:center;justify-content:center;padding:1rem">
    <div style="background:#fff;border-radius:18px;max-width:400px;width:100%;
      max-height:88vh;overflow-y:auto;box-shadow:0 24px 64px rgba(0,0,0,0.28)">

      <!-- Cabecera -->
      <div style="padding:1.1rem 1.3rem 0.9rem;border-bottom:1px solid #f0ebe4;
        display:flex;align-items:flex-start;justify-content:space-between;gap:0.5rem">
        <div>
          <div style="font-size:0.65rem;text-transform:uppercase;letter-spacing:0.07em;
            color:#9ca3af;margin-bottom:0.25rem">Desglose de tiempo</div>
          <div style="font-size:0.98rem;font-weight:700;color:#1c1308">${g.label}</div>
          <div style="font-size:0.72rem;color:var(--muted);margin-top:0.15rem">${g.km}
            ${g.dormir_en?'· Noche en '+g.dormir_en:''}</div>
        </div>
        <button onclick="_closeDayDetail()"
          style="background:#f5f0eb;border:none;border-radius:50%;width:28px;height:28px;
            font-size:0.75rem;cursor:pointer;color:#6b7280;flex-shrink:0;
            display:flex;align-items:center;justify-content:center">✕</button>
      </div>

      <!-- Barra visual proporcional -->
      <div style="padding:1rem 1.3rem 0.6rem">
        <div style="display:flex;border-radius:8px;overflow:hidden;height:14px;gap:2px">
          ${barSegs}
        </div>
        <div style="display:flex;gap:1rem;margin-top:0.5rem;flex-wrap:wrap">
          <span style="font-size:0.65rem;color:#6b7280;display:flex;align-items:center;gap:0.3rem">
            <span style="width:9px;height:9px;border-radius:2px;background:#6b7280;opacity:0.35;display:inline-block"></span>Conducción</span>
          <span style="font-size:0.65rem;color:#6b7280;display:flex;align-items:center;gap:0.3rem">
            <span style="width:9px;height:9px;border-radius:2px;background:#b84a2a;opacity:0.82;display:inline-block"></span>Visitas</span>
          <span style="font-size:0.65rem;color:#6b7280;display:flex;align-items:center;gap:0.3rem">
            <span style="width:9px;height:9px;border-radius:2px;background:#d97706;opacity:0.55;display:inline-block"></span>Comida</span>
        </div>
      </div>

      <!-- Lista de segmentos -->
      <div style="padding:0.2rem 1.3rem 0.5rem">${rows}</div>

      <!-- Total -->
      <div style="padding:0.8rem 1.3rem 1.1rem;display:flex;align-items:center;justify-content:space-between;border-top:1px solid #f0ebe4">
        <span style="font-size:0.75rem;font-weight:700;text-transform:uppercase;
          letter-spacing:0.06em;color:#1c1308">Total del día</span>
        <span style="font-size:1.1rem;font-weight:800;color:#b84a2a">${totalFmt}</span>
      </div>

      ${(() => {
        const db = g.dormirDebug;
        if (!db) return '';

        const pinRow = (poi, label, color) => poi
          ? `<div style="display:flex;align-items:baseline;gap:0.5rem;padding:0.3rem 0.7rem;
              background:${color};font-size:0.72rem;border-bottom:1px solid #f0ebe4">
              <span style="font-size:0.58rem;text-transform:uppercase;letter-spacing:0.07em;
                color:#9ca3af;white-space:nowrap;flex-shrink:0">${label}</span>
              <span style="font-weight:600;color:#1c1308">${poi.lugar||poi.name}</span>
              <span style="color:#9ca3af;white-space:nowrap;margin-left:auto">km ${poi.km}</span>
             </div>`
          : '';

        const rows = (db.top10 || []).map((c, i) => {
          const isChosen = db.chosen && c.lugar === db.chosen.lugar;
          return `<tr style="background:${isChosen?'#fef3c7':'transparent'}">
            <td style="padding:0.22rem 0.5rem;color:#6b7280;font-size:0.65rem;text-align:right">${i+1}</td>
            <td style="padding:0.22rem 0.4rem;font-weight:${isChosen?700:400};
              color:${isChosen?'#92400e':'#374151'}">${c.lugar}${isChosen?' ★':''}</td>
            <td style="padding:0.22rem 0.5rem;text-align:right;color:#6b7280">km ${c.km}</td>
            <td style="padding:0.22rem 0.5rem;text-align:right;color:#9ca3af;font-size:0.65rem">${c.score.toLocaleString()}</td>
          </tr>`;
        }).join('');

        return `
      <div style="margin:0 1.3rem 1.1rem;border:1px solid #f0ebe4;border-radius:8px;overflow:hidden">
        <div style="background:#f8f5f0;padding:0.4rem 0.7rem;font-size:0.6rem;text-transform:uppercase;
          letter-spacing:0.08em;color:#9ca3af">Análisis de pernocta</div>
        ${pinRow(db.lastPoi,    'Último POI día',         '#fff8f0')}
        ${pinRow(db.firstNextPoi,'1er POI día siguiente', '#f0f7ff')}
        ${db.top10?.length ? `
        <table style="width:100%;border-collapse:collapse;font-size:0.72rem">
          <thead><tr style="border-bottom:1px solid #f0ebe4;color:#9ca3af;font-size:0.6rem;background:#fafafa">
            <th style="padding:0.2rem 0.5rem;text-align:right;font-weight:500">#</th>
            <th style="padding:0.2rem 0.4rem;text-align:left;font-weight:500">Población</th>
            <th style="padding:0.2rem 0.5rem;text-align:right;font-weight:500">Km</th>
            <th style="padding:0.2rem 0.5rem;text-align:right;font-weight:500">Score</th>
          </tr></thead>
          <tbody>${rows}</tbody>
        </table>` : '<div style="padding:0.5rem 0.7rem;font-size:0.72rem;color:#9ca3af;font-style:italic">Sin poblaciones en este tramo</div>'}
      </div>`;
      })()}

    </div>
  </div>`;

  document.getElementById('day-detail-overlay')?.remove();
  document.body.insertAdjacentHTML('beforeend', html);
}

function _closeDayDetail() {
  document.getElementById('day-detail-overlay')?.remove();
}

// Cerrar con Escape
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') _closeDayDetail();
});

function _restaurarMapaNormal() {
  if (!_mapaModoFavs) return;
  _mapaModoFavs = false;
  _favMarkers.forEach(m => { try { _leafletMap.removeLayer(m); } catch(e) {} });
  _favMarkers = [];
  _dormirMarkers.forEach(m => { try { _leafletMap.removeLayer(m); } catch(e) {} });
  _dormirMarkers = [];
}

function _updateDormirMarkers(days) {
  if (!_leafletMap) return;
  _dormirMarkers.forEach(m => { try { _leafletMap.removeLayer(m); } catch(e) {} });
  _dormirMarkers = [];
  const r   = ROUTES[currentRoute];
  if (!r) return;
  const inv = !!window._rutaInvertida;
  // Luna creciente — icono de pernocta/noche
  const moonSvg = '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>';
  const ic = L.divIcon({
    html: '<div style="background:#1e3a8a;border-radius:50%;width:24px;height:24px;'
        + 'border:3px solid white;box-shadow:0 2px 10px rgba(0,0,0,0.5);'
        + 'display:flex;align-items:center;justify-content:center">'
        + '<svg width="12" height="12" viewBox="0 0 24 24" fill="white" stroke="white"'
        + ' stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">' + moonSvg + '</svg></div>',
    className:'', iconSize:[24,24], iconAnchor:[12,12],
  });
  days.forEach((g, idx) => {
    if (!g.dormir_en || idx === days.length - 1) return;   // sin pernocta en último día
    const rawKm = inv ? (r.km - g.kmEnd) : g.kmEnd;
    const ll    = _gpxLatLngAtKm(rawKm) || _poiLatLngFallback(rawKm);
    if (!ll) return;
    const mk = L.marker(ll, { icon: ic, zIndexOffset: 500 })
      .addTo(_leafletMap)
      .bindPopup(`<b style="font-family:serif">Noche en ${g.dormir_en}</b><br>`
               + `<small style="color:#5a7a68">Día ${g.day} → Día ${g.day+1} · km ${g.kmEnd}</small>`);
    _dormirMarkers.push(mk);
  });
}

function _updateManualFavMarkers(favPois) {
  if (!_leafletMap) return;
  // Limpiar solo los markers de favoritos previos — los POIs normales se mantienen visibles
  _favMarkers.forEach(m => { try { _leafletMap.removeLayer(m); } catch(e) {} });
  _favMarkers = [];
  _favMarkersMap = {};
  const r = ROUTES[currentRoute];
  if (!r) return;
  const inv = !!window._rutaInvertida;

  favPois.forEach(p => {
    const rawKm     = _parseKm(p.km);
    const displayKm = inv ? ((r.km || 0) - rawKm) : rawKm;
    const ll = (p.lat && p.lng) ? [parseFloat(p.lat), parseFloat(p.lng)]
             : (_gpxLatLngAtKm(rawKm) || _poiLatLngFallback(rawKm));
    if (!ll) return;
    const tipoKey = (p.tipo || 'punto_interes').split(',')[0].trim();
    const td = _POI_TIPOS_FRONT[tipoKey] || _POI_TIPOS_FRONT['punto_interes'];
    const ic = L.divIcon({
      html: '<div style="background:#fff;border:3px solid #f59e0b;border-radius:50%;'
          + 'width:34px;height:34px;display:flex;align-items:center;justify-content:center;'
          + 'box-shadow:0 0 0 3px rgba(245,158,11,0.30),0 2px 10px rgba(0,0,0,0.4)">'
          + '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="' + td.color + '"'
          + ' stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">' + td.svg + '</svg></div>',
      className:'', iconSize:[34,34], iconAnchor:[17,17],
    });
    const mk = L.marker(ll, { icon: ic }).addTo(_leafletMap)
      .bindPopup(_makePoiMapPopupHtml(p, p.key), { className:'tr-poi-popup', maxWidth:362, minWidth:285 });
    mk._poiKey = p.key;
    _favMarkers.push(mk);
    if (p.key) _favMarkersMap[p.key] = mk;
  });

  // Encuadrar mapa con todos los favoritos
  if (_favMarkers.length > 1) {
    const group = L.featureGroup(_favMarkers);
    if (group.getBounds().isValid()) {
      _leafletMap.fitBounds(group.getBounds(), { padding:[60,60] });
    }
  }
}

function _toggleCaminoDay(idx) {
  const day = document.getElementById('cmd-day-' + idx);
  if (!day) return;
  const isOpen = day.classList.toggle('open');
  const caret  = day.querySelector('.cmd-day-caret');
  if (caret) caret.textContent = isOpen ? '▲' : '▼';
  if (isOpen) _openDays.add(idx); else _openDays.delete(idx);
  _updateMapForOpenDays();
}

function _adaptarMapaDia(idx) {
  if (!_leafletMap) return;
  const g = _manualDaysData?.[idx];
  if (!g) return;
  const r   = ROUTES[currentRoute];
  const inv = !!window._rutaInvertida;
  const totalKm = r?.km || 0;

  // Recoger lat/lng de los POIs del día
  const puntos = [];
  (g.dayPois || []).forEach(p => {
    const ll = (p.lat && p.lng)
      ? [parseFloat(p.lat), parseFloat(p.lng)]
      : (_gpxLatLngAtKm(inv ? totalKm - (p.rawKm||0) : (p.rawKm||0)) || null);
    if (ll) puntos.push(ll);
  });

  // Si no hay POIs con geo, usar los km extremos del día
  if (puntos.length === 0) {
    const llStart = _gpxLatLngAtKm(inv ? totalKm - g.kmStart : g.kmStart);
    const llEnd   = _gpxLatLngAtKm(inv ? totalKm - g.kmEnd   : g.kmEnd);
    if (llStart) puntos.push(llStart);
    if (llEnd)   puntos.push(llEnd);
  }

  if (puntos.length === 1) {
    _leafletMap.setView(puntos[0], 12, { animate: true, duration: 0.5 });
  } else if (puntos.length > 1) {
    const bounds = L.latLngBounds(puntos);
    if (bounds.isValid()) _leafletMap.fitBounds(bounds, { padding: [60, 60], maxZoom: 13, animate: true });
  }
}

// ── Extrae puntos GPX entre kmStart y kmEnd (ruta-km, no invertidos) ─────────
function _gpxSegmentPoints(kmStart, kmEnd) {
  const gpx = _gpxCache[currentRoute];
  if (!gpx || !gpx.allPoints.length) return [];
  const r = ROUTES[currentRoute];
  if (!r || !r.km) return [];
  // Asegurar cumDist calculado (mismo algoritmo que _gpxLatLngAtKm)
  if (!gpx.cumDist) {
    gpx.cumDist = [0];
    for (let i = 1; i < gpx.allPoints.length; i++) {
      const dy = gpx.allPoints[i][0] - gpx.allPoints[i-1][0];
      const dx = gpx.allPoints[i][1] - gpx.allPoints[i-1][1];
      gpx.cumDist.push(gpx.cumDist[i-1] + Math.sqrt(dy*dy + dx*dx) * 111.32);
    }
  }
  const totalDist   = gpx.cumDist[gpx.cumDist.length - 1];
  const scaledStart = Math.min(kmStart / r.km, 1) * totalDist;
  const scaledEnd   = Math.min(kmEnd   / r.km, 1) * totalDist;
  return gpx.allPoints.filter((_, i) =>
    gpx.cumDist[i] >= scaledStart - 0.01 && gpx.cumDist[i] <= scaledEnd + 0.01
  );
}

// ── Actualiza el mapa según los días abiertos ──────────────────────────────
// REGLA: La ruta NUNCA se oculta ni se modifica — siempre permanece visible.
function _updateMapForOpenDays() {
  if (!_leafletMap) return;

  // Limpiar segmentos de día anteriores (overlays encima de la ruta)
  _daySegPolylines.forEach(pl => { try { _leafletMap.removeLayer(pl); } catch(e) {} });
  _daySegPolylines = [];

  if (_openDays.size === 0) {
    // Todos los días cerrados → mostrar todos los favoritos y pernoctas,
    // y adaptar el mapa para ver la ruta completa.
    _favMarkers.forEach(mk => {
      try { if (!_leafletMap.hasLayer(mk)) mk.addTo(_leafletMap); } catch(e) {}
    });
    _dormirMarkers.forEach(mk => {
      try { if (!_leafletMap.hasLayer(mk)) mk.addTo(_leafletMap); } catch(e) {}
    });
    // Ajustar vista a la ruta completa
    try {
      const rb = L.featureGroup(_routePolylines).getBounds();
      if (rb.isValid()) _leafletMap.fitBounds(rb, { padding:[60,60], maxZoom:13, animate:true });
    } catch(e) {}
    return;
  }

  // Día(s) abierto(s) — la ruta permanece intacta.
  // Ocultar markers de pernocta mientras hay días expandidos.
  _dormirMarkers.forEach(mk => { try { _leafletMap.removeLayer(mk); } catch(e) {} });

  // Qué claves de POI pertenecen a días abiertos
  const visibleKeys = new Set();
  _openDays.forEach(idx => {
    const g = _manualDaysData[idx];
    if (g) (g.dayPois || []).forEach(p => { if (p.key) visibleKeys.add(p.key); });
  });

  // Mostrar solo los marcadores de esos días
  Object.entries(_favMarkersMap).forEach(([key, mk]) => {
    try {
      if (visibleKeys.has(key)) { if (!_leafletMap.hasLayer(mk)) mk.addTo(_leafletMap); }
      else                       { if (_leafletMap.hasLayer(mk))  _leafletMap.removeLayer(mk); }
    } catch(e) {}
  });

  const inv     = !!window._rutaInvertida;
  const r       = ROUTES[currentRoute];
  const totalKm = r?.km || 0;
  const allBounds = [];

  // Dibujar un overlay del segmento GPX de cada día abierto (encima de la ruta)
  Array.from(_openDays).sort((a, b) => a - b).forEach(idx => {
    const g = _manualDaysData[idx];
    if (!g) return;
    const kmS = inv ? (totalKm - g.kmEnd)   : g.kmStart;
    const kmE = inv ? (totalKm - g.kmStart) : g.kmEnd;
    const pts = _gpxSegmentPoints(Math.max(0, kmS), Math.min(totalKm, kmE));
    if (pts.length >= 2) {
      _daySegPolylines.push(L.polyline(pts, { color:'#2a1f14', weight:7,  opacity:0.18 }).addTo(_leafletMap));
      _daySegPolylines.push(L.polyline(pts, { color:'#e05c20', weight:4,  opacity:1,    dashArray:'12 6' }).addTo(_leafletMap));
      pts.forEach(p => allBounds.push(p));
    }
  });

  // Añadir POIs visibles a los bounds
  Object.entries(_favMarkersMap).forEach(([key, mk]) => {
    if (visibleKeys.has(key)) {
      const ll = mk.getLatLng();
      allBounds.push([ll.lat, ll.lng]);
    }
  });

  if (allBounds.length > 1) {
    const bounds = L.latLngBounds(allBounds);
    if (bounds.isValid()) _leafletMap.fitBounds(bounds, { padding:[60,60], maxZoom:13, animate:true });
  }
}

function _flashPoiOnMap(key) {
  const mk = _favMarkersMap[key];
  if (!mk || !_leafletMap) return;
  _leafletMap.panTo(mk.getLatLng(), { animate: true, duration: 0.4 });
  mk.openPopup();
  const el = mk.getElement();
  if (!el) return;
  el.classList.remove('marker-flash');
  void el.offsetWidth;   // forzar reflow para reiniciar la animación
  el.classList.add('marker-flash');
  setTimeout(() => el.classList.remove('marker-flash'), 800);
}

let _sidebarClickActive = false; // true mientras se procesa un click desde el sidebar

// Centra el mapa en un POI con flash — usado desde sidebar (Camino/Visitar/Actividades)
// NO abre popup: el popup solo se abre al pulsar directamente el marcador en el mapa.
function _irAlPoiEnMapa(key) {
  if (!_leafletMap) return;
  _sidebarClickActive = true;
  _leafletMap.closePopup();
  // 1. Buscar en marcadores de Camino (favoritos)
  let mk = _favMarkersMap[key];
  // 2. Buscar en marcadores de Visitar / Actividades
  if (!mk) mk = _visitarMarkersMap[key];
  if (mk) {
    _leafletMap.once('moveend', () => {
      _flashMarkerHighlight(mk);
      setTimeout(() => { _sidebarClickActive = false; }, 200);
    });
    _leafletMap.panTo(mk.getLatLng(), { animate: true, duration: 0.4 });
    return;
  }
  // 3. Fallback: posición calculada desde GPX
  const poi = window._pds?.[key];
  setTimeout(() => { _sidebarClickActive = false; }, 600);
  if (!poi) return;
  const rawKm = _parseKm(poi.km);
  const ll = (poi.lat && poi.lng)
    ? [parseFloat(poi.lat), parseFloat(poi.lng)]
    : (_gpxLatLngAtKm(rawKm) || _poiLatLngFallback(rawKm));
  if (ll) _leafletMap.panTo(ll, { animate: true, duration: 0.4 });
}

// Al abrir un bocadillo en el mapa → resalta el POI en el sidebar activo (conservado, ya no se usa desde mapa)
function _resaltarPoiEnSidebar(key) {
  const sel = `.poi-item[data-key="${CSS.escape(key)}"], .act-item[data-key="${CSS.escape(key)}"], .camino-item[data-key="${CSS.escape(key)}"]`;
  let el;
  try { el = document.querySelector(sel); } catch(e) { return; }
  if (!el) return;
  el.scrollIntoView({ behavior: 'smooth', block: 'center' });
  el.classList.remove('sidebar-poi-highlight');
  void el.offsetWidth;
  el.classList.add('sidebar-poi-highlight');
  setTimeout(() => el.classList.remove('sidebar-poi-highlight'), 2600);
}

// ═══════════════════════════════════════════════════
// PANEL LATERAL COMPLETO — Detalle de POI desde mapa
// ═══════════════════════════════════════════════════
let _pspCurrentKey   = null;
let _pspCurrentIdx   = 0;
let _pspCurrentImgs  = [];

function _pspHeartHtml(isFav) {
  const f = isFav ? '#f59e0b' : 'none';
  const s = isFav ? '#f59e0b' : '#fff';
  return `<svg width="18" height="18" viewBox="0 0 24 24" fill="${f}" stroke="${s}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>`;
}

function _pspFavMainHtml(isFav) {
  const f = isFav ? '#f59e0b' : 'none';
  const s = isFav ? '#f59e0b' : 'currentColor';
  return `<svg width="15" height="15" viewBox="0 0 24 24" fill="${f}" stroke="${s}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>${isFav ? 'Quitar de favoritos' : 'Añadir a favoritos'}`;
}

function _abrirPanelDetallePoi(key) {
  const poi = window._pds?.[key];
  if (!poi) return;

  _pspCurrentKey  = key;
  _pspCurrentIdx  = 0;

  // Recopilar imágenes: imagen principal + galería
  const imgs = [];
  if (poi.imagen) imgs.push(poi.imagen);
  if (Array.isArray(poi.imagenes)) {
    poi.imagenes.forEach(u => { if (u && u !== poi.imagen) imgs.push(u); });
  }
  _pspCurrentImgs = imgs.length ? imgs : [''];

  const isFav     = _manualFavs.has(key);
  const estrellas = Math.min(5, Math.max(1, poi.estrellas || 3));
  const starsHtml = '<span style="color:#f59e0b">' + '★'.repeat(estrellas) + '</span>'
                  + '<span style="color:rgba(0,0,0,0.18)">' + '☆'.repeat(5 - estrellas) + '</span>';

  // Pills de tipos
  const tipos = poi.tipos ? (Array.isArray(poi.tipos) ? poi.tipos : [poi.tipos]) : (poi.tipo ? [poi.tipo] : []);
  const pillsHtml = tipos.map(t => {
    const td = _POI_TIPOS_FRONT[t] || _POI_TIPOS_FRONT['punto_interes'];
    return `<span class="psp-pill" style="background:${td.bg};color:${td.color}">
      <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="${td.color}" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">${td.svg}</svg>
      ${td.label || t.replace(/_/g,' ')}
    </span>`;
  }).join('');

  // Carousel: imagen + dots + botones nav
  const multiImg = _pspCurrentImgs.length > 1;
  const firstImg = _pspCurrentImgs[0];

  const dotsHtml = multiImg ? _pspCurrentImgs.map((_, i) =>
    `<span class="psp-dot${i===0?' active':''}" onclick="_pspGoTo(${i})"></span>`
  ).join('') : '';

  const carouselHtml = `
    <div class="psp-carousel-wrap">
      ${firstImg ? `<img class="psp-img" id="psp-img" src="${firstImg}" alt="" onerror="this.style.display='none'">` : '<div class="psp-img" id="psp-img" style="background:#222;display:flex;align-items:center;justify-content:center"><svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.2)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg></div>'}
      ${multiImg ? `<button class="psp-nav psp-prev" onclick="_pspNav(-1)">&#8249;</button>` : ''}
      ${multiImg ? `<button class="psp-nav psp-next" onclick="_pspNav(1)">&#8250;</button>` : ''}
      ${multiImg ? `<div class="psp-dots" id="psp-dots">${dotsHtml}</div>` : ''}
      <button class="psp-fav-overlay" id="psp-fav-overlay" onclick="_pspToggleFav()" title="${isFav?'Quitar favorito':'Añadir a favoritos'}">
        ${_pspHeartHtml(isFav)}
      </button>
    </div>`;

  const kmStr = poi.km ? `km ${poi.km}` : '';
  const locStr = [poi.lugar, kmStr].filter(Boolean).join(' · ');

  const descHtml = poi.desc       ? `<p class="psp-desc">${poi.desc}</p>` : '';
  const descLarga = poi.descripcion && poi.descripcion !== poi.desc
    ? `<p class="psp-desc-larga">${poi.descripcion}</p>` : '';
  const extLink = poi.url || poi.url_externa
    ? `<a class="psp-ext-link" href="${poi.url || poi.url_externa}" target="_blank" rel="noopener">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
        Más información
      </a>` : '';

  const html = `
    <div class="psp-topbar">
      <button class="psp-close" onclick="_cerrarPanelDetallePoi()" title="Cerrar">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
      <span class="psp-topbar-title">Detalle del lugar</span>
    </div>
    ${carouselHtml}
    <div class="psp-body">
      <div class="psp-pills">${pillsHtml}</div>
      <h2 class="psp-name">${poi.name || poi.nombre || ''}</h2>
      <div class="psp-stars">${starsHtml}</div>
      ${locStr ? `<div class="psp-loc">📍 ${locStr}</div>` : ''}
      ${descHtml}
      ${descLarga}
      ${extLink}
      <div class="psp-fav-btn-row">
        <button id="psp-fav-main" class="psp-fav-main${isFav?' starred':''}" onclick="_pspToggleFav()">
          ${_pspFavMainHtml(isFav)}
        </button>
      </div>
    </div>`;

  const panel = document.getElementById('poi-side-panel');
  if (!panel) return;
  panel.innerHTML = html;
  panel.classList.add('psp-open');
}

function _cerrarPanelDetallePoi() {
  const panel = document.getElementById('poi-side-panel');
  if (!panel) return;
  panel.classList.remove('psp-open');
  _pspCurrentKey  = null;
  _pspCurrentImgs = [];
}

function _pspNav(dir) {
  if (!_pspCurrentImgs.length) return;
  const n = _pspCurrentImgs.length;
  _pspGoTo((_pspCurrentIdx + dir + n) % n);
}

function _pspGoTo(idx) {
  _pspCurrentIdx = idx;
  const imgEl = document.getElementById('psp-img');
  if (imgEl) {
    imgEl.style.opacity = '0';
    setTimeout(() => {
      imgEl.src = _pspCurrentImgs[idx] || '';
      imgEl.style.opacity = '1';
    }, 160);
  }
  // Actualizar dots
  const dots = document.querySelectorAll('#psp-dots .psp-dot');
  dots.forEach((d, i) => d.classList.toggle('active', i === idx));
}

function _pspToggleFav() {
  if (!_pspCurrentKey) return;
  toggleManualFav(_pspCurrentKey);
  const isFav = _manualFavs.has(_pspCurrentKey);
  // Actualizar corazón overlay
  const ov = document.getElementById('psp-fav-overlay');
  if (ov) ov.innerHTML = _pspHeartHtml(isFav);
  // Actualizar botón principal
  const fm = document.getElementById('psp-fav-main');
  if (fm) {
    fm.innerHTML  = _pspFavMainHtml(isFav);
    fm.classList.toggle('starred', isFav);
  }
}

// Flash de color en el marcador del mapa: fondo naranja vivo → recupera el original
function _flashMarkerHighlight(mk) {
  const el = mk.getElement();
  if (!el) return;
  const inner = el.querySelector('div');
  if (!inner) return;
  const origBg     = inner.style.background;
  const origBorder = inner.style.border || inner.style.borderColor || '';
  const origShadow = inner.style.boxShadow || '';
  // Escala + color vivo
  el.classList.remove('marker-flash');
  void el.offsetWidth;
  el.classList.add('marker-flash');
  inner.style.transition = 'background 0.15s, box-shadow 0.15s';
  inner.style.background = '#e05c20';
  inner.style.boxShadow  = '0 0 0 5px rgba(224,92,32,0.45), 0 2px 12px rgba(0,0,0,0.5)';
  // Vuelve al original
  setTimeout(() => {
    inner.style.background = origBg;
    inner.style.boxShadow  = origShadow;
    setTimeout(() => {
      inner.style.transition = '';
      el.classList.remove('marker-flash');
    }, 300);
  }, 500);
}

function _caminoFilterBtnClick() {
  if (_modoManual && _manualFavs.size > 0) _renderCaminoManual();
  else toggleCaminoFilter();
}

function _restaurarBotonCamino() {
  const hBtn = document.getElementById('camino-filter-btn');
  if (hBtn) hBtn.textContent = 'Favoritos';
}

function _initCaminoTab() {
  _restaurarBotonCamino();
  // Ya no necesita gestionar barras (están en intereses-panel)
  const token = localStorage.getItem('tr_session');
  const info  = document.getElementById('camino-ia-info');
  if (!token && info) info.textContent = 'Inicia sesión para tu guía personalizada';
}

// Alias de compatibilidad
function generarCaminoConBarras() { generarMiCamino(); }
function toggleBarras() {}
function reabrirBarras() { reabrirIntereses(); }

function _parseKm(val) {
  if (typeof val === 'number') return val;
  return parseInt(String(val).replace(/\D/g,'')) || 0;
}

// ── Favoritos manuales (sin sesión, localStorage) ──────────────────────────
let _manualFavs    = new Set();
let _modoManual    = false;
let _manualDaysData = [];   // días calculados → acceso desde popup de desglose

function _loadManualFavs() {
  const key = 'tr_mfav_' + (currentRoute || 'ni');
  try { _manualFavs = new Set(JSON.parse(localStorage.getItem(key) || '[]')); } catch(e) { _manualFavs = new Set(); }
}
function _saveManualFavs() {
  localStorage.setItem('tr_mfav_' + (currentRoute || 'ni'), JSON.stringify([..._manualFavs]));
}
function toggleManualFav(key) {
  const wasIn  = _manualFavs.has(key);
  if (wasIn) { _manualFavs.delete(key); } else { _manualFavs.add(key); }
  _saveManualFavs();
  const on = _manualFavs.has(key);
  // Tracking: registrar fav/unfav
  const _poi = window._pds?.[key];
  _track(on ? 'poi_fav' : 'poi_unfav', { poi_key: key, nombre: _poi?.name || '' });
  // Actualizar corazón en poi-item (Visitar) y act-item (Actividades)
  document.querySelectorAll(`.poi-item[data-key="${key}"] .poi-manual-star, .act-item[data-key="${key}"] .poi-manual-star`).forEach(star => {
    star.classList.toggle('starred', on);
    star.title = on ? 'Quitar favorito' : 'Añadir a favoritos';
    const svg = star.querySelector('svg');
    if (svg) { svg.setAttribute('fill', on ? '#f59e0b' : 'none'); svg.setAttribute('stroke', on ? '#f59e0b' : 'rgba(0,0,0,0.28)'); }
  });
  // Actualizar aro dorado en el card del poi-item/act-item
  document.querySelectorAll(`.poi-item[data-key="${key}"], .act-item[data-key="${key}"]`).forEach(item => {
    const base = item.style.cssText.replace(/;?box-shadow:[^;]+/g, '').replace(/;+$/,'');
    item.style.cssText = base + (on ? ';box-shadow:inset 0 0 0 2.5px #f59e0b' : '');
  });
  // Actualizar estrella en la foto-card del panel
  const photoCard = document.querySelector(`#poi-photos-panel .poi-photo-card[data-key="${key}"]`);
  if (photoCard) {
    photoCard.classList.toggle('starred', on);
    const svg = photoCard.querySelector('.ppc-star-overlay svg');
    if (svg) { svg.setAttribute('fill', on ? '#f59e0b' : 'none'); svg.setAttribute('stroke', on ? '#f59e0b' : 'rgba(255,255,255,0.7)'); }
  }
  // Si ya hay favoritos, quitar el aviso del camino/etapas si estaba
  if (_manualFavs.size > 0) document.querySelectorAll('.manual-no-favs-msg').forEach(m => m.remove());
  // Reaplica filtro (p.ej. modo favoritos: oculta el item si se desmarca)
  // _suppressMapFit=true: evita que _actualizarMapaVisitar mueva el mapa al marcar un favorito
  if (_modoManual) {
    _suppressMapFit = true;
    _aplicarFiltroVisitar();
    _suppressMapFit = false;
    // Re-renderizar camino/días si están activos
    const activeTab = document.querySelector('.tab-btn.active')?.getAttribute('onclick')?.match(/'(\w+)'/)?.[1];
    if (activeTab === 'camino') _renderCaminoManual();
    if (activeTab === 'etapas') renderPlanManual();
  }
  // Aviso si el usuario supera las paradas previstas
  _checkFavsExceso();
  // Actualizar contador en el tab Visitar
  _actualizarVisitarTabCount();
  // Persistir en servidor si hay sesión
  _persistirFavServidor(key);
}

async function _persistirFavServidor(key) {
  const token = localStorage.getItem('tr_session');
  if (!token) return;
  const slug = currentRoute || 'ni';
  try {
    await fetch('/api/favoritos.php?token=' + encodeURIComponent(token), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + token },
      body: JSON.stringify({ slug, parada_key: key })
    });
  } catch(e) {}
}

async function _cargarFavoritosServidor(slug) {
  const token = localStorage.getItem('tr_session');
  if (!token) return;
  try {
    const r = await fetch(`/api/favoritos.php?slug=${encodeURIComponent(slug)}&token=${encodeURIComponent(token)}`);
    const d = await r.json();
    if (!d.ok) return;
    // Cargar solo las keys de favoritos manuales (mv:...)
    const serverMv = (d.mine || []).filter(k => k.startsWith('mv:'));
    if (serverMv.length > 0) {
      serverMv.forEach(k => _manualFavs.add(k));
      _saveManualFavs();
      // Actualizar estrellas en la UI si ya está renderizado
      serverMv.forEach(k => {
        const item = document.querySelector(`#content-visitar .poi-item[data-key="${k}"]`);
        if (item) {
          const star = item.querySelector('.poi-manual-star');
          if (star) { star.classList.add('starred'); const svg = star.querySelector('svg'); if (svg) { svg.setAttribute('fill','#f59e0b'); svg.setAttribute('stroke','#f59e0b'); } }
        }
        const card = document.querySelector(`#poi-photos-panel .poi-photo-card[data-key="${k}"]`);
        if (card) {
          card.classList.add('starred');
          const svg = card.querySelector('.ppc-star-overlay svg');
          if (svg) { svg.setAttribute('fill','#f59e0b'); svg.setAttribute('stroke','#f59e0b'); }
        }
      });
      _actualizarVisitarTabCount();
    }
  } catch(e) {}
}

let _toastFavsTimer = null;
function _mostrarToastFavsMax(maxTotal) {
  // Toast rápido en la esquina — solo muestra una vez por ráfaga de clics
  clearTimeout(_toastFavsTimer);
  let toast = document.getElementById('favs-max-toast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'favs-max-toast';
    toast.style.cssText = 'position:fixed;bottom:80px;left:50%;transform:translateX(-50%);z-index:9999;background:rgba(220,38,38,0.93);color:#fff;font-size:0.78rem;padding:0.55rem 1rem;border-radius:8px;box-shadow:0 4px 14px rgba(0,0,0,0.25);pointer-events:none;white-space:nowrap;animation:fadeIn 0.2s ease';
    document.body.appendChild(toast);
  }
  toast.textContent = `⚠️  Máximo ~${maxTotal} POIs para ${currentDays} día${currentDays>1?'s':''}`;
  toast.style.opacity = '1';
  _toastFavsTimer = setTimeout(() => {
    if (toast) { toast.style.transition='opacity 0.4s'; toast.style.opacity='0'; setTimeout(()=>toast?.remove(),420); }
  }, 2800);
}

function _checkFavsExceso() {
  document.querySelectorAll('.favs-exceso-msg').forEach(m => m.remove());
  if (!_modoManual) return;
  // Máximo recomendado: paradas de la ruta en BD, o estimación por tiempo si no hay dato
  const r        = ROUTES[currentRoute];
  const maxTotal = (r && r.paradas) ? r.paradas : (_calcRouteStats()?.maxPoisTotal || 99);
  const selected = _manualFavs.size;

  // Aviso solo al superar el máximo recomendado de la ruta
  if (selected > maxTotal) {
    const el = document.getElementById('content-visitar');
    if (!el) return;
    const extra = selected - maxTotal;
    const div = document.createElement('div');
    div.className = 'favs-exceso-msg';
    div.innerHTML = `<span>⚠️</span><span>Tienes <strong>${selected} favoritos</strong> — la ruta recomienda un máximo de <strong>${maxTotal}</strong>. Los ${extra} extra se distribuirán en el camino.</span>`;
    el.prepend(div);
    setTimeout(() => {
      div.style.transition = 'opacity 0.5s';
      div.style.opacity = '0';
      setTimeout(() => div.remove(), 520);
    }, 4500);
  }
}

let _visitarMinEstrellas = 1;
let _visitarFiltroModo   = 'todos'; // 'todos' | 'favoritos'
let _suppressMapFit      = false;   // true → _actualizarMapaVisitar no mueve el mapa

// ── Actualiza los marcadores del mapa según el filtro de Visitar activo ──────
// Llamado desde _aplicarFiltroVisitar() cada vez que cambia el filtro.
// En modo "favoritos" solo pinta los POIs marcados (aro dorado).
// En modo "todos" pinta todos los que cumplen el mínimo de estrellas,
//   diferenciando favoritos (aro dorado) de los demás (aro de tipo).
// Funciona independientemente de _mapaModoFavs.
function _actualizarMapaVisitar() {
  if (!_leafletMap) return;
  const r = ROUTES[currentRoute];
  if (!r || !r.visitar) return;

  // Usar _poiMarkersLayer como capa Visitar (limpiar contenido previo)
  _visitarMarkersMap = {};
  if (!_poiMarkersLayer) {
    _poiMarkersLayer = L.layerGroup().addTo(_leafletMap);
  } else {
    _poiMarkersLayer.clearLayers();
  }

  // Quitar _favMarkers del mapa para no duplicarlos (se restauran al salir de Visitar)
  _favMarkers.forEach(mk => { try { _leafletMap.removeLayer(mk); } catch(e) {} });

  const inv     = !!window._rutaInvertida;
  const totalKm = r.km || 0;
  const seen    = new Set();
  const bounds  = [];

  const sorted = [...r.visitar]
    .filter(p => !_eSoloActividad(p))
    .sort((a, b) => (_parseKm(a.km)||0) - (_parseKm(b.km)||0));
  const lista = inv ? sorted.reverse() : sorted;

  lista.forEach(p => {
    // Dedup por nombre
    const dk = (p.name||'').toLowerCase().replace(/\s+/g,'');
    if (seen.has(dk)) return;
    seen.add(dk);

    const rawKm    = _parseKm(p.km);
    const key      = 'mv:' + currentRoute + ':' + rawKm + ':'
                   + (p.name||'').toLowerCase().replace(/[^a-z0-9]/g,'').slice(0,15);
    const isFav      = _manualFavs.has(key);
    const estrellas  = Math.min(5, Math.max(1, p.estrellas || 3));
    const isSponsored = p.patrocinado > 0;

    // Aplicar filtro activo
    let show;
    if (_visitarFiltroModo === 'favoritos') {
      show = isFav;
    } else {
      show = isSponsored || estrellas >= _visitarMinEstrellas;
    }
    if (!show) return;

    // Posición en mapa
    const ll = (p.lat && p.lng)
      ? [parseFloat(p.lat), parseFloat(p.lng)]
      : (_gpxLatLngAtKm(rawKm) || _poiLatLngFallback(rawKm));
    if (!ll) return;

    const tipoKey = (p.tipo||'punto_interes').split(',')[0].trim();
    const td      = _POI_TIPOS_FRONT[tipoKey] || _POI_TIPOS_FRONT['punto_interes'];

    const size   = isFav ? 36 : (isSponsored ? 36 : 30);
    const anchor = Math.floor(size / 2);
    const svgSz  = size - 14;
    // Favorito: fondo dorado + icono blanco
    // Patrocinado: fondo crema + borde naranja + icono naranja
    // Normal: colores del tipo
    const bg      = isFav ? '#fff'     : (isSponsored ? '#fffbeb' : td.bg);
    const border  = isFav ? '#f59e0b' : (isSponsored ? '#d97706' : td.color);
    const iconClr = isFav ? td.color  : (isSponsored ? '#d97706' : td.color);
    const shadow  = isFav
      ? '0 0 0 3px rgba(245,158,11,0.30),0 2px 10px rgba(0,0,0,0.40)'
      : '0 2px 8px rgba(0,0,0,0.28)';

    const ic = L.divIcon({
      html: '<div style="background:' + bg + ';border:2.5px solid ' + border
          + ';border-radius:50%;width:' + size + 'px;height:' + size + 'px'
          + ';display:flex;align-items:center;justify-content:center'
          + ';box-shadow:' + shadow + '">'
          + '<svg width="' + svgSz + '" height="' + svgSz + '" viewBox="0 0 24 24"'
          + ' fill="none" stroke="' + iconClr + '" stroke-width="2.2"'
          + ' stroke-linecap="round" stroke-linejoin="round">' + td.svg + '</svg></div>',
      className:'', iconSize:[size,size], iconAnchor:[anchor,anchor]
    });

    const popHtml = _makePoiMapPopupHtml(p, key);
    const mk = L.marker(ll, { icon: ic })
      .addTo(_poiMarkersLayer)
      .bindPopup(popHtml, { className:'tr-poi-popup', maxWidth:362, minWidth:285 });
    mk._poiKey = key;
    _visitarMarkersMap[key] = mk;
    bounds.push(Array.isArray(ll) ? ll : [ll.lat, ll.lng]);
  });

  if (!_suppressMapFit && bounds.length > 0) {
    const b = L.latLngBounds(bounds);
    if (b.isValid()) _leafletMap.fitBounds(b, { padding:[60,60], maxZoom:13, animate:true });
  }
}

// Restaura el estado del mapa al salir de la pestaña Visitar
function _limpiarMapaVisitar() {
  if (!_leafletMap) return;
  _visitarMarkersMap = {};
  if (_poiMarkersLayer) { _poiMarkersLayer.clearLayers(); }
  // Restaurar _favMarkers del modo Camino si los había
  if (_mapaModoFavs) {
    _favMarkers.forEach(mk => {
      try { if (!_leafletMap.hasLayer(mk)) mk.addTo(_leafletMap); } catch(e) {}
    });
  }
}

function _visitarStarFilterHtml(total) {
  const stars = [1,2,3,4,5].map(i => {
    const active = i <= _visitarMinEstrellas;
    const fill   = active ? '#f59e0b' : 'none';
    const stroke = active ? '#f59e0b' : 'rgba(0,0,0,0.25)';
    return `<button class="vsf-star-btn" data-val="${i}" onclick="_setVisitarFiltroEstrellas(${i})" title="Mínimo ${i} estrella${i>1?'s':''}"><svg width="13" height="13" viewBox="0 0 24 24" fill="${fill}" stroke="${stroke}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></button>`;
  }).join('');
  const modoTodosActive  = _visitarFiltroModo === 'todos'     ? ' active' : '';
  const modoFavActive    = _visitarFiltroModo === 'favoritos' ? ' active' : '';
  return `<div class="visitar-star-filter" id="visitar-star-filter">
    <div class="vsf-modo">
      <button class="vsf-modo-btn${modoTodosActive}"  id="vsf-modo-todos"     onclick="_setVisitarFiltroModo('todos')">Todos</button>
      <button class="vsf-modo-btn${modoFavActive}"    id="vsf-modo-favoritos" onclick="_setVisitarFiltroModo('favoritos')"><svg width="11" height="11" viewBox="0 0 24 24" fill="${_visitarFiltroModo==='favoritos'?'#d8ede1':'none'}" stroke="${_visitarFiltroModo==='favoritos'?'#d8ede1':'currentColor'}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-right:3px"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>Favoritos</button>
    </div>
    <span class="vsf-sep"></span>
    <span class="vsf-label">Mínimo</span>
    <div class="vsf-stars">${stars}</div>
    <span class="vsf-count" id="vsf-count">${total}</span>
  </div>`;
}

function _setVisitarFiltroModo(modo) {
  _visitarFiltroModo = modo;
  document.getElementById('vsf-modo-todos')?.classList.toggle('active',     modo === 'todos');
  document.getElementById('vsf-modo-favoritos')?.classList.toggle('active', modo === 'favoritos');
  // Al volver a "Todos" en visitar → restaurar mapa normal
  if (modo === 'todos') _restaurarMapaNormal();
  // Ocultar Mínimo + estrellas cuando se está en modo favoritos
  const label  = document.querySelector('.visitar-star-filter .vsf-label');
  const stars  = document.querySelector('.visitar-star-filter .vsf-stars');
  const hidden = modo === 'favoritos';
  if (label) label.style.display = hidden ? 'none' : '';
  if (stars) stars.style.display = hidden ? 'none' : '';
  _aplicarFiltroVisitar();
}

function _setVisitarFiltroEstrellas(n) {
  _visitarMinEstrellas = n;
  document.querySelectorAll('.vsf-star-btn').forEach(btn => {
    const v = parseInt(btn.dataset.val);
    const active = v <= _visitarMinEstrellas;
    btn.querySelector('svg').setAttribute('fill',   active ? '#f59e0b' : 'none');
    btn.querySelector('svg').setAttribute('stroke', active ? '#f59e0b' : 'rgba(0,0,0,0.25)');
  });
  _aplicarFiltroVisitar();
}

function _aplicarFiltroVisitar() {
  let visible = 0, total = 0;
  document.querySelectorAll('#content-visitar .poi-item').forEach(item => {
    total++;
    const est        = parseInt(item.dataset.estrellas || 1);
    const isSponsored = item.dataset.sponsored === '1';
    const key        = item.dataset.key || '';
    const isFav      = _manualFavs.has(key);
    let show;
    if (_visitarFiltroModo === 'favoritos') {
      show = isFav;
    } else {
      show = isSponsored || est >= _visitarMinEstrellas;
    }
    item.style.display = show ? '' : 'none';
    // Aro dorado: siempre actualizar según estado favorito actual
    const base = item.style.cssText.replace(/;?\s*box-shadow:[^;]+/g, '').replace(/;+$/,'');
    item.style.cssText = base + (isFav ? ';box-shadow:inset 0 0 0 2.5px #f59e0b' : '');
    // Restaurar display (puede haber sido borrado por cssText)
    item.style.display = show ? '' : 'none';
    if (show) visible++;
  });
  const cnt = document.getElementById('vsf-count');
  if (cnt) cnt.textContent = visible < total ? `${visible}/${total}` : `${total}`;
  // Sincronizar panel de fotos
  document.querySelectorAll('#poi-photos-panel .poi-photo-card').forEach(card => {
    const est        = parseInt(card.dataset.estrellas || 1);
    const isSponsored = card.dataset.sponsored === '1';
    const key        = card.dataset.key || '';
    let show;
    if (_visitarFiltroModo === 'favoritos') {
      show = _manualFavs.has(key);
    } else {
      show = isSponsored || est >= _visitarMinEstrellas;
    }
    card.classList.toggle('ppc-hidden', !show);
  });
  // Sincronizar mapa con el filtro activo
  _actualizarMapaVisitar();
}

function _cargarVisitar() {
  const r   = ROUTES[currentRoute];
  const el  = document.getElementById('content-visitar');
  if (!el || !r || !r.visitar) return;
  _loadManualFavs();
  _visitarMinEstrellas = 1;      // resetear filtro estrellas en cada carga
  _visitarFiltroModo   = 'todos'; // resetear modo filtro
  const inv     = !!window._rutaInvertida;
  const totalKm = r.km || 0;
  // Ordenar siempre por km ASC y luego invertir si es sentido vuelta
  // POIs SOLO de actividad → salen de Visitar (van a su pestaña)
  // POIs MIXTOS (actividad + otros tipos) → se quedan en Visitar Y aparecen en Actividades
  const listaOrdenada = r.visitar.filter(p => !_eSoloActividad(p)).sort((a, b) => (_parseKm(a.km) || 0) - (_parseKm(b.km) || 0));
  const listaInv = inv ? listaOrdenada.reverse() : listaOrdenada;
  // Eliminar POIs con el mismo nombre (duplicados de BD) — solo mostramos el primero
  const _vSeen = new Set();
  const lista = listaInv.filter(p => {
    const dk = (p.name || '').toLowerCase().replace(/\s+/g, '');
    if (_vSeen.has(dk)) return false;
    _vSeen.add(dk);
    return true;
  });

  const poisHtml = lista.map(p => {
    const rawKm = _parseKm(p.km);
    const kmDesdeInicio = inv ? (totalKm - rawKm) : rawKm;
    const key = `mv:${currentRoute}:${rawKm}:${(p.name||'').toLowerCase().replace(/[^a-z0-9]/g,'').slice(0,15)}`;

    // Pills de tipo — todas las etiquetas del campo tipo
    const tipoKey = ((p.tipo || 'punto_interes').split(',')[0]).trim();
    const td = _POI_TIPOS_FRONT[tipoKey] || _POI_TIPOS_FRONT['punto_interes'];
    // En Visitar no mostramos el tipo genérico "actividad" (va al tab Actividades)
    const _VISITAR_OCULTOS = new Set(['actividad','aventura','turismo_activo','deporte']);
    const tiposVisitarAll = (p.tipo || 'punto_interes').split(',').map(t => t.trim()).filter(Boolean);
    const tiposVisitar    = tiposVisitarAll.filter(t => !_VISITAR_OCULTOS.has(t)).length > 0
        ? tiposVisitarAll.filter(t => !_VISITAR_OCULTOS.has(t))
        : tiposVisitarAll;
    const tiposVisitarHtml = tiposVisitar.map(t => {
      const tdv = _POI_TIPOS_FRONT[t] || _POI_TIPOS_FRONT['punto_interes'];
      const lbl = tdv.label || t.replace(/_/g,' ');
      return `<span class="poi-tipo-pill" style="background:${tdv.bg};color:${tdv.color}"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="${tdv.color}" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">${tdv.svg}</svg> ${lbl}</span>`;
    }).join('');

    // Estrellas de valoración (admin rating, 1–5)
    const estrellas = Math.min(5, Math.max(1, p.estrellas || 3));
    const starsHtml = '<span style="color:#f59e0b">' + '★'.repeat(estrellas) + '</span><span style="color:rgba(0,0,0,0.15)">' + '☆'.repeat(5 - estrellas) + '</span>';

    // Badge patrocinado
    const sponsorBadge = p.patrocinado > 0 ? '<span class="poi-sponsor-badge" title="Patrocinado">$</span>' : '';

    // Favorito manual
    const isFav = _manualFavs.has(key);
    const starFill   = isFav ? '#f59e0b' : 'none';
    const starStroke = isFav ? '#f59e0b' : 'rgba(0,0,0,0.28)';

    const sponsorStyle = p.patrocinado > 0 ? ' style="background:rgba(217,119,6,0.06);border-color:rgba(217,119,6,0.22)"' : '';
    const favRing = isFav ? ';box-shadow:inset 0 0 0 2.5px #f59e0b' : '';

    // Guardar objeto POI en store global para _abrirDetallePoi
    window._pds[key] = p;
    const imgSrc = p.imagen || (p.imagenes && p.imagenes[0]) || '';
    return `
    <div class="poi-item" data-key="${key}" data-km="${kmDesdeInicio}" data-estrellas="${estrellas}" data-sponsored="${p.patrocinado > 0 ? 1 : 0}"${sponsorStyle} onclick="_irAlPoiEnMapa('${key}')" style="flex-direction:column;align-items:stretch;padding:0;overflow:hidden${favRing}">
      ${imgSrc && window._fotosOn !== false ? `<img src="${imgSrc}" alt="${p.name}" loading="lazy" onerror="this.style.display='none'" class="poi-fullimg">` : ''}
      <div style="display:flex;align-items:flex-start;gap:0.9rem;padding:0.85rem;position:relative">
        <div class="poi-icon-tipo" style="background:${td.bg};border:1.5px solid ${td.color}33;flex-shrink:0">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="${td.color}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">${td.svg}</svg>
        </div>
        <div style="flex:1;min-width:0;padding-right:2rem">
          <div class="poi-km">km ${kmDesdeInicio > 0 ? kmDesdeInicio : '–'} · ${p.lugar}</div>
          <h4>${p.name}${sponsorBadge}</h4>
          <p>${p.desc}</p>
          <div class="poi-meta-row">
            ${tiposVisitarHtml}
            <span class="poi-estrellas">${starsHtml}</span>
          </div>
        </div>
        <button class="poi-manual-star${isFav ? ' starred' : ''}" title="${isFav?'Quitar favorito':'Añadir a favoritos'}" onclick="event.stopPropagation();toggleManualFav('${key}')">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="${starFill}" stroke="${starStroke}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
        </button>
      </div>
    </div>`;
  }).join('') || '<p style="padding:1.5rem;text-align:center;color:var(--muted);font-style:italic">Sin puntos de interés registrados en esta ruta.</p>';

  // Barra de filtro siempre visible en Visitar
  el.innerHTML = _visitarStarFilterHtml(lista.length) + poisHtml;

  if (_modoManual) {
    _actualizarVisitarTabCount();
    // Las fotos solo se abren manualmente con el botón — nunca automáticamente
  } else {
    _ocultarFotosPanel();
    loadStarCounts(currentRoute || 'ni');
  }
}

// ═══════════════════════════════════════════════════
// BOCADILLO — Panel detalle POI
// ═══════════════════════════════════════════════════
function _pdpHrtHtml(fav) {
  const f = fav ? '#f59e0b' : 'none';
  const s = fav ? '#f59e0b' : 'currentColor';
  return `<svg width="13" height="13" viewBox="0 0 24 24" fill="${f}" stroke="${s}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>${fav ? 'Quitar favorito' : 'Añadir favorito'}`;
}

function _abrirDetallePoi(key) {
  const poi = window._pds?.[key];
  if (!poi) { toggleManualFav(key); return; } // fallback: toggle fav si no hay datos

  const panel = document.getElementById('poi-detail-panel');
  if (!panel) return;

  const isFav   = _manualFavs.has(key);
  const rawKm   = _parseKm(poi.km);
  const img     = poi.imagen || (poi.imagenes && poi.imagenes[0]) || '';
  const estrs   = Math.min(5, Math.max(1, poi.estrellas || 3));
  const starsH  = '★'.repeat(estrs) + '<span style="color:rgba(0,0,0,0.15)">' + '☆'.repeat(5-estrs) + '</span>';

  // Tipo/subtipo → etiqueta
  const tipoLbl = (poi.tipo || poi.subtipo || 'Punto de interés').charAt(0).toUpperCase()
                + (poi.tipo || poi.subtipo || 'Punto de interés').slice(1);

  panel.innerHTML = `
    <div class="pdp-handle"></div>
    ${img ? `<img class="pdp-img" src="${img}" alt="${poi.name}" loading="lazy">` : '<div class="pdp-img" style="display:flex;align-items:center;justify-content:center;font-size:2.5rem">🏔</div>'}
    <div class="pdp-body">
      <div class="pdp-tipo-pill">${tipoLbl}</div>
      <div class="pdp-name">${poi.name}</div>
      <div class="pdp-meta">km ${rawKm > 0 ? rawKm : '–'} · ${poi.lugar || ''}</div>
      <div class="pdp-estrellas">${starsH}</div>
      <div class="pdp-desc">${poi.desc || ''}</div>
      <div class="pdp-actions">
        <button class="pdp-fav-btn${isFav ? ' starred' : ''}" id="pdp-fav-btn" onclick="_pdpToggleFav('${key}')">
          ${_pdpHrtHtml(isFav)}
        </button>
        <button class="pdp-close-btn" onclick="_cerrarDetallePoi()">✕</button>
      </div>
    </div>`;

  panel.classList.add('open');

  // Overlay para cerrar al tocar fuera
  let overlay = document.getElementById('pdp-overlay');
  if (!overlay) {
    overlay = document.createElement('div');
    overlay.id = 'pdp-overlay';
    overlay.style.cssText = 'position:fixed;inset:0;z-index:1199;background:rgba(0,0,0,0.35)';
    overlay.onclick = _cerrarDetallePoi;
    document.body.appendChild(overlay);
  }
  overlay.style.display = 'block';

  // Tracking
  _track('poi_open', { poi_key: key, nombre: poi.name });

  // Centrar en mapa si está disponible
  if (_leafletMap && poi.lat && poi.lng) {
    _leafletMap.setView([poi.lat, poi.lng], Math.max(_leafletMap.getZoom(), 13), { animate: true });
  } else if (_leafletMap) {
    _flashPoiOnMap(key);
  }
}

function _pdpToggleFav(key) {
  toggleManualFav(key);
  const on = _manualFavs.has(key);
  const btn = document.getElementById('pdp-fav-btn');
  if (btn) {
    btn.classList.toggle('starred', on);
    btn.innerHTML = _pdpHrtHtml(on);
  }
}

function _cerrarDetallePoi() {
  document.getElementById('poi-detail-panel')?.classList.remove('open');
  const ov = document.getElementById('pdp-overlay');
  if (ov) ov.style.display = 'none';
}

// ═══════════════════════════════════════════════════
// POPUP PROXIMIDAD GPS
// ═══════════════════════════════════════════════════
let _proxCooldowns = {};  // poi_key → timestamp último aviso

function _mostrarPopupVisita(poiKey, nombre, lat, lng) {
  // Cooldown de 10 minutos por POI
  const ahora = Date.now();
  if (_proxCooldowns[poiKey] && ahora - _proxCooldowns[poiKey] < 10 * 60 * 1000) return;
  _proxCooldowns[poiKey] = ahora;

  const popup = document.getElementById('prox-popup');
  if (!popup) return;

  // Cargar valoración previa del diario
  const diario = _diarioLoad();
  const prev   = diario[poiKey] || {};
  const prevRating = prev.rating || 0;

  popup.innerHTML = `
    <div class="pp-title">Estás cerca de ${nombre}</div>
    <div class="pp-sub">¿Has visitado este lugar? Valora tu experiencia.</div>
    <div class="pp-stars" id="pp-stars">
      ${[1,2,3,4,5].map(i => `<button class="pp-star-btn${i<=prevRating?' on':''}" data-val="${i}" onclick="_ppSetStar(${i})">${i <= prevRating ? '★' : '☆'}</button>`).join('')}
    </div>
    <textarea class="pp-opinion" id="pp-opinion" rows="2" placeholder="Opinión (opcional)…">${prev.opinion || ''}</textarea>
    <div class="pp-row">
      <button class="pp-save-btn" onclick="_ppGuardar('${poiKey}','${nombre}',${lat},${lng})">Guardar</button>
      <button class="pp-skip-btn" onclick="_ppCerrar()">Saltar</button>
    </div>`;

  popup.classList.add('open');

  // Tracking de proximidad
  _track('poi_proximity', { poi_key: poiKey, nombre, lat, lng });
}

let _ppRatingActual = 0;
function _ppSetStar(val) {
  _ppRatingActual = val;
  document.querySelectorAll('#pp-stars .pp-star-btn').forEach(b => {
    const v = parseInt(b.dataset.val);
    b.classList.toggle('on', v <= val);
    b.textContent = v <= val ? '★' : '☆';
  });
}
function _ppCerrar() {
  document.getElementById('prox-popup')?.classList.remove('open');
}
function _ppGuardar(poiKey, nombre, lat, lng) {
  const opinion = document.getElementById('pp-opinion')?.value || '';
  const rating  = _ppRatingActual;
  if (rating > 0 || opinion) {
    const diario = _diarioLoad();
    diario[poiKey] = { nombre, rating, opinion, lat, lng, ts: Date.now() };
    _diarioSave(diario);
  }
  _ppCerrar();
}

// ─── Geofencing GPS — detección a 300m, cooldown 10 min ──────────────────
const _GPS_RADIO_M = 300;
function _checkProximidadPois(userLat, userLng) {
  const r = ROUTES[currentRoute];
  if (!r || !r.visitar) return;
  r.visitar.forEach(poi => {
    if (!poi.lat || !poi.lng) return;
    const rawKm = _parseKm(poi.km);
    const key   = `mv:${currentRoute}:${rawKm}:${(poi.name||'').toLowerCase().replace(/[^a-z0-9]/g,'').slice(0,15)}`;
    const dist  = _haversineM(userLat, userLng, parseFloat(poi.lat), parseFloat(poi.lng));
    if (dist <= _GPS_RADIO_M) {
      _mostrarPopupVisita(key, poi.name, userLat, userLng);
    }
  });
}
function _haversineM(lat1, lng1, lat2, lng2) {
  const R = 6371000;
  const dLat = (lat2-lat1) * Math.PI/180;
  const dLng = (lng2-lng1) * Math.PI/180;
  const a = Math.sin(dLat/2)*Math.sin(dLat/2) +
            Math.cos(lat1*Math.PI/180)*Math.cos(lat2*Math.PI/180)*Math.sin(dLng/2)*Math.sin(dLng/2);
  return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
}

// ── Panel lateral de fotos (modo manual, ≥768px) ──────────────────────────
function _toggleFotosPanel() {
  if (window.innerWidth < 768) return;
  const layout = document.querySelector('.route-layout');
  if (!layout) return;
  if (layout.classList.contains('visitar-photos-open')) {
    _ocultarFotosPanel();
    document.querySelectorAll('.vsf-fotos-btn').forEach(b => b.classList.remove('active'));
  } else {
    _mostrarFotosPanel();
    document.querySelectorAll('.vsf-fotos-btn').forEach(b => b.classList.add('active'));
  }
}

function _mostrarFotosPanel() {
  const layout = document.querySelector('.route-layout');
  if (!layout || window.innerWidth < 768) return;
  layout.classList.add('visitar-photos-open');
  _actualizarFotosPanel();
  document.querySelectorAll('.vsf-fotos-btn').forEach(b => b.classList.add('active'));
}

function _ocultarFotosPanel() {
  const layout = document.querySelector('.route-layout');
  if (layout) layout.classList.remove('visitar-photos-open');
  const panel = document.getElementById('poi-photos-panel');
  if (panel) panel.innerHTML = '';
}

function _actualizarFotosPanel() {
  const panel = document.getElementById('poi-photos-panel');
  if (!panel) return;
  const r = ROUTES[currentRoute];
  if (!r || !r.visitar) return;
  const inv = !!window._rutaInvertida;
  // Panel de fotos de Visitar: excluir los que son SOLO actividad
  const listaOrdenada = r.visitar.filter(p => !_eSoloActividad(p)).sort((a, b) => (_parseKm(a.km) || 0) - (_parseKm(b.km) || 0));
  const lista = inv ? listaOrdenada.reverse() : listaOrdenada;

  const cards = lista.map(p => {
    const img = p.imagen || (p.imagenes && p.imagenes[0]) || '';
    if (!img) return '';
    const rawKm = _parseKm(p.km);
    const key = `mv:${currentRoute}:${rawKm}:${(p.name||'').toLowerCase().replace(/[^a-z0-9]/g,'').slice(0,15)}`;
    const estrellas = Math.min(5, Math.max(1, p.estrellas || 3));
    const isSponsored = (p.patrocinado || 0) > 0;
    const hidden = (!isSponsored && estrellas < _visitarMinEstrellas) ? ' ppc-hidden' : '';
    const isFavPhoto = _manualFavs.has(key);
    const pStarFill   = isFavPhoto ? '#f59e0b' : 'none';
    const pStarStroke = isFavPhoto ? '#f59e0b' : 'rgba(255,255,255,0.7)';
    return `<div class="poi-photo-card${hidden}${isFavPhoto ? ' starred' : ''}" data-key="${key}" data-estrellas="${estrellas}" data-sponsored="${isSponsored ? 1 : 0}"
                 onclick="toggleManualFav('${key}')" title="${p.name}" style="cursor:pointer;position:relative">
      <img src="${img}" alt="${p.name}" loading="lazy" style="display:block;width:100%">
      <div class="ppc-star-overlay">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="${pStarFill}" stroke="${pStarStroke}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
      </div>
      <div class="ppc-name">${p.name}</div>
    </div>`;
  }).filter(Boolean);

  panel.innerHTML = `<div class="poi-photos-panel-hdr">Fotos · ${cards.length} lugares</div>` + cards.join('');
}

function _resaltarPoiEnLista(key) {
  const item = document.querySelector(`#content-visitar .poi-item[data-key="${key}"]`);
  if (!item || item.style.display === 'none') return;
  item.scrollIntoView({ behavior:'smooth', block:'center' });
  item.classList.add('ppc-highlight');
  setTimeout(() => item.classList.remove('ppc-highlight'), 900);
}

// ── Contador de favoritos en el botón "★ Favoritos" del filtro de Visitar ────
function _actualizarVisitarTabCount() {
  // Contar favoritos sin duplicados de BD (mismo nombre → una sola parada)
  const _favNamesU = new Set();
  _manualFavs.forEach(key => {
    const p = window._pds?.[key];
    const dk = p ? (p.name||'').toLowerCase().replace(/\s+/g,'') : key;
    _favNamesU.add(dk);
  });
  const n = _favNamesU.size;
  const stats  = _calcRouteStats();
  const maxT   = stats ? stats.maxPoisTotal : null;

  const _hrtSvg = (fill, stroke) =>
    `<svg width="11" height="11" viewBox="0 0 24 24" fill="${fill}" stroke="${stroke}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle;margin-right:3px"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>`;

  // Botón "♥ Favoritos" → muestra X / MAX con color semafórico
  const favBtn = document.getElementById('vsf-modo-favoritos');
  if (favBtn) {
    const isActive = favBtn.classList.contains('active');
    const hFill   = isActive ? '#d8ede1' : 'none';
    const hStroke = isActive ? '#d8ede1' : 'currentColor';
    if (n === 0 || !maxT) {
      favBtn.innerHTML = _hrtSvg(hFill, hStroke) + 'Favoritos';
      favBtn.style.color = '';
    } else {
      const ratio = n / maxT;
      const color = ratio >= 1 ? '#dc2626' : ratio >= 0.8 ? '#d97706' : '#16a34a';
      favBtn.innerHTML = _hrtSvg(hFill, hStroke) + `<span style="font-family:'Oswald',sans-serif;font-size:0.85em;color:${isActive?'inherit':color}">${n}&thinsp;/&thinsp;${maxT}</span>`;
    }
  }

  // Badge compacto en la pestaña "Visitar" del menú de tabs
  const tabBtn = document.getElementById('tab-btn-visitar');
  if (tabBtn) {
    let badge = tabBtn.querySelector('.tab-fav-badge');
    if (n > 0) {
      if (!badge) { badge = document.createElement('span'); badge.className = 'tab-fav-badge'; tabBtn.appendChild(badge); }
      badge.textContent = n;
      badge.style.background = (maxT && n >= maxT) ? '#dc2626' : '#f59e0b';
    } else if (badge) {
      badge.remove();
    }
  }
}

async function loadCaminoIA(forzar = false, interesesBarras = null) {
  const slug  = currentRoute || 'ni';
  const inv   = !!window._rutaInvertida;
  const key   = slug + (inv ? '_inv' : '');
  const token = localStorage.getItem('tr_session');
  const el    = document.getElementById('content-camino');
  const info  = document.getElementById('camino-ia-info');
  const rBtn  = document.getElementById('camino-regen-btn');
  if (!el || !token) return;
  if (_caminoLoading) return;
  _caminoLoading = true;
  if (!interesesBarras) interesesBarras = _getBarrasValues();

  el.innerHTML = `<div class="camino-ia-loading"><div class="camino-ia-spinner"></div><p>Preparando tu guía…</p></div>`;
  if (rBtn) { rBtn.disabled = true; rBtn.textContent = '⟳ Generando…'; }
  if (info) info.textContent = 'Preparando…';

  const bodyBase = { slug, invertida: inv, forzar, intereses_barras: interesesBarras, num_dias: currentDays || 3 };
  const hdrs     = { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + token };
  const url      = '/api/camino.php?token=' + encodeURIComponent(token);

  try {
    // Lanzar ambas peticiones al mismo tiempo
    const rapidoPromise  = fetch(url, { method:'POST', headers:hdrs, body:JSON.stringify({...bodyBase, modo:'rapido'})  }).then(r=>r.json()).catch(()=>null);
    const completoPromise = fetch(url, { method:'POST', headers:hdrs, body:JSON.stringify({...bodyBase, modo:'completo'}) }).then(r=>r.json()).catch(()=>null);

    // Mostrar intro rápida en cuanto llegue (~3-5s con Haiku)
    const rapidoData = await rapidoPromise;
    if (rapidoData?.ok && rapidoData.intro) {
      const introHtml = rapidoData.intro.split(/\n+/).filter(Boolean).map(p=>`<p>${_escHtml(p)}</p>`).join('');
      el.innerHTML = `<div class="camino-ia-intro">${introHtml}</div>
        <div class="camino-paradas-loading"><div class="camino-ia-spinner" style="width:14px;height:14px;border-width:2px"></div><span>Cargando detalle de la ruta…</span></div>`;
      if (info) info.textContent = 'Tu guía de ruta';
    }

    // Esperar el contenido completo (Sonnet con paradas)
    const completoData = await completoPromise;
    if (completoData?.ok && completoData.camino) {
      _caminoCache[key] = completoData.camino;
      _renderCaminoIA(completoData.camino);
      if (info) info.textContent = 'Tu guía de ruta';
      _autoGuardarMiRuta();
    } else if (completoData && !completoData.ok) {
      // Si el completo falla pero tenemos intro, dejar la intro visible con botón de reintento
      if (!rapidoData?.ok) {
        el.innerHTML = `<div class="camino-ia-error"><p>${completoData.error || 'No se pudo cargar la guía.'}</p><button onclick="generarCaminoConBarras()">Reintentar</button></div>`;
        if (info) info.textContent = 'Error';
      } else {
        el.querySelector('.camino-paradas-loading')?.remove();
      }
    }
  } catch(err) {
    el.innerHTML = `<div class="camino-ia-error"><p>No se pudo cargar la guía de ruta.</p><button onclick="generarCaminoConBarras()">Reintentar</button></div>`;
    if (info) info.textContent = 'Error de conexión';
  } finally {
    _caminoLoading = false;
    if (rBtn) { rBtn.disabled = false; rBtn.textContent = '⟳ Ajustar'; }
  }
}

function _paradaKey(slug, km, titulo) {
  const t = (titulo || '').toLowerCase().replace(/[^a-z0-9áéíóúñü]/gi, '').slice(0, 30);
  return `${slug}:${km}:${t}`;
}

/**
 * Valida y redistribuye los días de la IA si alguno supera el presupuesto temporal
 * o la distribución de km no tiene sentido (ej. un día con 400 km).
 * También recalcula horas_estimadas de forma fiable.
 */
function _validarYRedistribirDias(diasData, totalKm, numDays) {
  const BUDGET_MAX_MIN = _DAILY_HOURS * 60 * 1.2;  // 10h + 20% margen → 720 min
  const MAX_KM_DIA     = 380;                        // límite duro km/día
  const allPois        = (ROUTES[currentRoute] || {}).visitar || [];

  // Normalizar dias: quitar los que tienen 0 km o km_fin <= km_inicio
  // Y recalcular horas_estimadas con valores reales
  let necesitaRedistribucion = false;
  if (!diasData.dias || !diasData.dias.length) return diasData;

  for (const dia of diasData.dias) {
    const kmDia    = (dia.km_fin || 0) - (dia.km_inicio || 0);
    const driveMin = (kmDia / _AVG_SPEED_KMH) * 60;
    const visitMin = (dia.paradas || []).reduce((s, p) => s + (p.min_visita || 25), 0);
    const totalMin = driveMin + visitMin + _MEAL_MIN;
    // Recalcular siempre las horas reales (no fiar de la IA)
    dia.horas_estimadas = parseFloat((totalMin / 60).toFixed(1));
    if (totalMin > BUDGET_MAX_MIN || kmDia > MAX_KM_DIA || kmDia <= 0) {
      necesitaRedistribucion = true;
    }
  }

  // Si el último día tiene 0 km, también redistribuir
  const ultimoDia = diasData.dias[diasData.dias.length - 1];
  if ((ultimoDia.km_fin || 0) - (ultimoDia.km_inicio || 0) <= 0) necesitaRedistribucion = true;

  if (!necesitaRedistribucion) return diasData;

  // ── Estimar km para paradas sin coordenadas ──────────────────────────────
  // 1. Intentar emparejar por nombre con POIs reales de la BD
  // 2. Si no se encuentra, distribuir linealmente dentro del km_inicio–km_fin del día
  function _estimarKmParada(p, diaData, idx, total) {
    if (p.km > 0) return p.km;
    const tit = (p.titulo || '').toLowerCase();
    // Buscar en POIs conocidos de la ruta
    for (const ap of allPois) {
      const apName = (ap.name || '').toLowerCase();
      if (apName.length > 3 && tit.includes(apName.slice(0, Math.min(8, apName.length)))) {
        return _parseKm(ap.km) || 0;
      }
    }
    // Distribución lineal dentro del tramo del día
    const kmS = diaData.km_inicio || 0;
    const kmE = diaData.km_fin    || totalKm;
    return Math.round(kmS + (idx + 0.5) / Math.max(1, total) * (kmE - kmS));
  }
  // Aplicar estimación a todas las paradas sin km
  for (const dia of diasData.dias) {
    const dPars = dia.paradas || [];
    dPars.forEach((p, idx) => {
      p.km = _estimarKmParada(p, dia, idx, dPars.length);
    });
  }

  // ── Redistribución por tiempo ──────────────────────────────────────────────
  // Recoger todas las paradas con km, ordenadas por km de ruta
  const todasParadas = [];
  for (const dia of diasData.dias) {
    for (const p of (dia.paradas || [])) {
      todasParadas.push(p);
    }
  }
  todasParadas.sort((a, b) => a.km - b.km);

  if (!todasParadas.length) return diasData;

  const totalDriveMin = (totalKm / _AVG_SPEED_KMH) * 60;
  const totalVisitMin = todasParadas.reduce((s, p) => s + (p.min_visita || 25), 0);
  const totalTripMin  = totalDriveMin + totalVisitMin + _MEAL_MIN * numDays;
  const targetPerDay  = totalTripMin / numDays;

  const groups = [];
  let grp = { paradas: [], timeUsed: _MEAL_MIN, kmStart: 0 };

  for (const p of todasParadas) {
    const prevKm  = grp.paradas.length > 0 ? grp.paradas[grp.paradas.length-1].km : grp.kmStart;
    const travelM = Math.max(0, ((p.km - prevKm) / _AVG_SPEED_KMH) * 60);
    const visitM  = p.min_visita || 25;
    const daysLeft = numDays - groups.length;
    if (daysLeft > 1 && grp.timeUsed + travelM + visitM > targetPerDay) {
      groups.push({ ...grp });
      grp = { paradas: [p], timeUsed: _MEAL_MIN + visitM, kmStart: p.km };
    } else {
      grp.timeUsed += travelM + visitM;
      grp.paradas.push(p);
    }
  }
  groups.push(grp);
  while (groups.length < numDays) groups.push({ paradas: [], timeUsed: 0, kmStart: totalKm });

  // Reconstruir dias con la nueva distribución
  const newDias = [];
  for (let d = 0; d < numDays; d++) {
    const g        = groups[d];
    const origDia  = diasData.dias[d] || {};
    const kmStart  = d === 0 ? 0 : g.kmStart;
    const kmEnd    = d === numDays - 1 ? totalKm : (groups[d+1]?.kmStart ?? totalKm);
    const driveMin = Math.max(0, ((kmEnd - kmStart) / _AVG_SPEED_KMH) * 60);
    const visitMin = g.paradas.reduce((s, p) => s + (p.min_visita || 25), 0);
    const horasEst = parseFloat(((driveMin + visitMin + _MEAL_MIN) / 60).toFixed(1));
    // Para dormir_en: intentar con la sugerencia original si es razonable, o buscar en POIs
    const dormirOrig = (origDia.dormir_en || '').trim();
    const dormir = dormirOrig || _findDormirCerca(kmEnd, allPois) || '';
    newDias.push({
      dia: d + 1,
      km_inicio: Math.round(kmStart),
      km_fin:    Math.round(kmEnd),
      horas_estimadas: horasEst,
      dormir_en: dormir,
      paradas:   g.paradas,
    });
  }

  return { ...diasData, dias: newDias };
}

function _renderCaminoIA(data) {
  const el = document.getElementById('content-camino');
  if (!el) return;

  // Si llega como string JSON (doble-codificado desde la API), parsear
  if (typeof data === 'string') {
    try { data = JSON.parse(data); } catch(e) {
      // Si no es JSON válido, mostrar como texto de introducción
      el.innerHTML = `<div class="camino-ia-intro">${data.split(/\n+/).filter(Boolean).map(p=>`<p>${_escHtml(p)}</p>`).join('')}</div>`;
      return;
    }
  }

  if (!data) return;

  const slug = currentRoute || 'ni';

  // Caso 0: formato nuevo día-agrupado con balance temporal { intro, dias:[{dia,km_inicio,km_fin,dormir_en,horas_estimadas,paradas:[]}] }
  if (!Array.isArray(data) && data.dias && Array.isArray(data.dias)) {
    // Validar y redistribuir si la IA no balanceó bien los días
    const rData = ROUTES[currentRoute];
    data = _validarYRedistribirDias(data, rData ? (rData.km || 0) : 0, data.dias.length);

    const introHtml = data.intro
      ? `<div class="camino-ia-intro">${data.intro.split(/\n+/).filter(Boolean).map(p=>`<p>${_escHtml(p)}</p>`).join('')}</div>`
      : '';
    const diasHtml = data.dias.map(dia => {
      const kmIni  = dia.km_inicio ?? 0;
      const kmFin  = dia.km_fin    ?? 0;
      const horas  = dia.horas_estimadas ?? null;
      const dormir = (dia.dormir_en || '').trim();
      const horasTag  = horas  ? ` · <span class="cmd-horas-est">~${horas}h</span>`                      : '';
      const dormirTag = dormir ? ` · <span class="cmd-sleep-town">→ ${_escHtml(dormir)}</span>` : '';
      const hdr = `<div class="camino-manual-day-hdr">Día ${dia.dia} · km ${kmIni}–${kmFin} · ${kmFin-kmIni} km${horasTag}${dormirTag}</div>`;
      const paradasHtml = (dia.paradas || []).map(p => {
        const key    = _paradaKey(slug, p.km, p.titulo);
        const kmShow = p.km > 0 ? p.km : 1;  // km=0 → inicio de ruta = km 1
        return `
        <div class="camino-item" data-key="${_escHtml(key)}" data-km="${p.km}">
          <div class="camino-km-col"><div class="camino-km-num">${kmShow}</div><div class="camino-km-lbl">km</div></div>
          <div class="camino-icon">${p.icono || '📍'}</div>
          <div class="camino-body">
            <div class="camino-type ${p.tipo||'feel'}">${_tipoLabel(p.tipo)}</div>
            <h4>${_escHtml(p.titulo||'')}</h4>
            <p>${_escHtml(p.desc||'')}</p>
            ${p.min_visita ? `<div style="font-size:0.68rem;color:var(--muted);margin-top:0.2rem">⏱ ~${p.min_visita} min</div>` : ''}
          </div>
          <button class="parada-star" data-key="${_escHtml(key)}" onclick="toggleStar(this)" title="Guardar como favorito">
            <span class="star-ico">⭐</span><span class="star-cnt">0</span>
          </button>
        </div>`;
      }).join('');
      return `<div class="camino-manual-day">${hdr}${paradasHtml || '<div style="padding:0.8rem 1rem;font-size:0.78rem;color:var(--muted);font-style:italic">Sin paradas en este tramo</div>'}</div>`;
    }).join('');
    el.innerHTML = introHtml + diasHtml;
    loadStarCounts(slug);
    return;
  }

  // Caso 1: objeto con paradas (formato estructurado completo)
  if (!Array.isArray(data) && data.paradas && Array.isArray(data.paradas)) {
    const introHtml = data.intro
      ? `<div class="camino-ia-intro">${data.intro.split(/\n+/).filter(Boolean).map(p=>`<p>${_escHtml(p)}</p>`).join('')}</div>`
      : '';
    const paradasHtml = data.paradas.map(p => {
      const key = _paradaKey(slug, p.km, p.titulo);
      return `
      <div class="camino-item" data-key="${_escHtml(key)}" data-km="${p.km}">
        <div class="camino-km-col"><div class="camino-km-num">${p.km}</div><div class="camino-km-lbl">km</div></div>
        <div class="camino-icon">${p.icono || '📍'}</div>
        <div class="camino-body">
          <div class="camino-type ${p.tipo||'feel'}">${_tipoLabel(p.tipo)}</div>
          <h4>${_escHtml(p.titulo||'')}</h4>
          <p>${_escHtml(p.desc||'')}</p>
        </div>
        <button class="parada-star" data-key="${_escHtml(key)}" onclick="toggleStar(this)" title="Guardar como favorito">
          <span class="star-ico">⭐</span><span class="star-cnt">0</span>
        </button>
      </div>`;
    }).join('');
    el.innerHTML = introHtml + paradasHtml;
    loadStarCounts(slug);
    return;
  }

  // Caso 2: objeto con solo intro (sin paradas aún)
  if (!Array.isArray(data) && data.intro) {
    el.innerHTML = `<div class="camino-ia-intro">${data.intro.split(/\n+/).filter(Boolean).map(p=>`<p>${_escHtml(p)}</p>`).join('')}</div>`;
    return;
  }

  // Caso 3: array de párrafos (formato antiguo)
  if (Array.isArray(data)) {
    el.innerHTML = `<div class="camino-ia-parrafos">${data.map(p=>`<p class="camino-ia-parrafo">${_escHtml(typeof p==='string'?p:JSON.stringify(p))}</p>`).join('')}</div>`;
    return;
  }

  // Fallback: mostrar objeto completo como aviso de depuración
  el.innerHTML = `<div class="camino-ia-error"><p>Formato de respuesta inesperado. Inténtalo de nuevo.</p><button onclick="generarMiCamino()">Reintentar</button></div>`;
}

// ═══════════════════════════════════════════════════
// FAVORITOS
// ═══════════════════════════════════════════════════
let _starCounts   = {};
let _starMine     = [];
let _filterActive = false;

async function loadStarCounts(slug) {
  const token = localStorage.getItem('tr_session');
  if (!token) return;
  try {
    const r = await fetch(`/api/favoritos.php?slug=${encodeURIComponent(slug)}&token=${encodeURIComponent(token)}`);
    const d = await r.json();
    if (!d.ok) return;
    _starCounts = d.counts || {};
    _starMine   = d.mine  || [];
    _applyStarState();
    _sortParadasByPopularity();
  } catch(e) {}
}

function _applyStarState() {
  // Aplicar a camino-item (camino IA) y poi-item (visitar + recomendaciones)
  document.querySelectorAll('.camino-item[data-key], .poi-item[data-key]').forEach(item => {
    const key = item.dataset.key;
    const total = _starCounts[key] || 0;
    const ismine = _starMine.includes(key);
    const btn = item.querySelector('.parada-star');
    if (btn) {
      btn.classList.toggle('starred', ismine);
      btn.querySelector('.star-cnt').textContent = total > 0 ? total : '';
    }
    item.classList.toggle('is-starred', ismine);
  });
  // Actualizar marcadores del mapa según favoritos
  try { _updateFavMarkers(); } catch(e) {}
}

function _sortParadasByPopularity() {
  if (_modoManual) return;  // en modo manual los items están dentro de cmd-day-* — no mover
  const el = document.getElementById('content-camino');
  if (!el) return;
  const items = [...el.querySelectorAll('.camino-item[data-key]')];
  if (!items.length) return;
  items.sort((a, b) => {
    const ka = a.dataset.key, kb = b.dataset.key;
    const mineA = _starMine.includes(ka), mineB = _starMine.includes(kb);
    if (mineA !== mineB) return mineA ? -1 : 1;
    const cntA = _starCounts[ka] || 0, cntB = _starCounts[kb] || 0;
    if (cntA !== cntB) return cntB - cntA;
    return parseInt(a.dataset.km) - parseInt(b.dataset.km);
  });
  const intro = el.querySelector('.camino-ia-intro');
  items.forEach(item => el.appendChild(item));
  if (intro) el.insertBefore(intro, el.firstChild);
}

async function toggleStar(btn) {
  const token = localStorage.getItem('tr_session');
  if (!token) { alert('Inicia sesión para guardar favoritos'); return; }
  const key  = btn.dataset.key;
  const slug = currentRoute || 'ni';
  const wasStarred = btn.classList.contains('starred');
  btn.classList.toggle('starred', !wasStarred);
  const item = btn.closest('.camino-item') || btn.closest('.poi-item');
  if (item) item.classList.toggle('is-starred', !wasStarred);
  try {
    const r = await fetch('/api/favoritos.php?token=' + encodeURIComponent(token), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + token },
      body: JSON.stringify({ slug, parada_key: key }),
    });
    const d = await r.json();
    if (!d.ok) throw new Error(d.error);
    btn.classList.toggle('starred', d.starred);
    if (item) item.classList.toggle('is-starred', d.starred);
    const cntEl = btn.querySelector('.star-cnt');
    if (cntEl) cntEl.textContent = d.total > 0 ? d.total : '';
    _starCounts[key] = d.total;
    if (d.starred) { if (!_starMine.includes(key)) _starMine.push(key); }
    else           { _starMine = _starMine.filter(k => k !== key); }
    try { _sortParadasByPopularity(); } catch(e2) {}
  } catch(e) {
    btn.classList.toggle('starred', wasStarred);
    if (item) item.classList.toggle('is-starred', wasStarred);
  }
}

function toggleCaminoFilter() {
  _filterActive = !_filterActive;
  const btn = document.getElementById('camino-filter-btn');
  if (btn) btn.classList.toggle('active', _filterActive);
  const el = document.getElementById('content-camino');
  if (!el) return;
  el.querySelectorAll('.camino-item[data-key]').forEach(item => {
    item.classList.toggle('hidden-by-filter', _filterActive && !item.classList.contains('is-starred'));
  });
}

function _tipoLabel(tipo) {
  return { drive:'Conducción', view:'Paisaje', feel:'Experiencia', story:'Historia' }[tipo] || 'Parada';
}
function _escHtml(str) {
  if (!str) return '';
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

// ═══════════════════════════════════════════════════
// BANNER DÍAS PENDIENTE
// ═══════════════════════════════════════════════════
function _mostrarBannerDiasPendiente() {
  const el = document.getElementById('content-camino');
  if (!el) return;
  if (el.querySelector('.camino-pending-banner')) return;
  const banner = document.createElement('div');
  banner.className = 'camino-pending-banner';
  banner.innerHTML = `
    <span>📅 <strong>${currentDays} días</strong> — actualiza el camino cuando quieras</span>
    <button onclick="this.closest('.camino-pending-banner').remove(); generarCaminoConBarras()">Actualizar camino →</button>`;
  el.insertBefore(banner, el.firstChild);
}

// ═══════════════════════════════════════════════════
// GUARDAR MI RUTA
// ═══════════════════════════════════════════════════
let _miRutaGuardada = false;

async function _cargarEstadoBookmark(slug) {
  const token = localStorage.getItem('tr_session');
  const btn   = document.getElementById('route-bookmark-btn');
  const chk   = document.getElementById('sidebar-checking');
  if (!token || !btn) {
    // Sin sesión: pedir identificación
    if (chk) chk.classList.remove('visible');
    openLoginModal();
    return;
  }
  try {
    const _ctrl = new AbortController();
    const _toid = setTimeout(() => _ctrl.abort(), 8000); // 8s timeout
    const r = await fetch(`/api/mi_ruta.php?slug=${slug}&token=${encodeURIComponent(token)}`, { signal: _ctrl.signal });
    clearTimeout(_toid);
    const d = await r.json();
    _miRutaGuardada = !!(d.ok && d.ruta);
    btn.classList.toggle('saved', _miRutaGuardada);
    btn.title = _miRutaGuardada ? 'Ruta guardada' : 'Guardar mi ruta';
    const delBtn = document.getElementById('route-delete-btn');
    if (delBtn) delBtn.style.display = _miRutaGuardada ? '' : 'none';
    if (chk) chk.classList.remove('visible');
    if (_miRutaGuardada && d.ruta) {
      window._miRutaData = d.ruta;
      _restaurarMiRuta();   // restauración silenciosa automática
    } else {
      // Sin ruta guardada: mostrar panel de intereses
      document.getElementById('intereses-panel').style.display = '';
    }
  } catch(e) {
    // En caso de error: mostrar panel de intereses igualmente
    if (chk) chk.classList.remove('visible');
    document.getElementById('intereses-panel').style.display = '';
  }
}

function _restaurarMiRuta() {
  const ruta = window._miRutaData;
  if (!ruta) return;
  const r = ROUTES[currentRoute];
  if (r && ruta.num_dias) {
    const planKeys = Object.keys(r.plans || {}).map(Number).sort((a,b)=>a-b);
    const maxD = planKeys.length ? planKeys[planKeys.length-1] * 2 : 14;
    const minD = Math.max(1, Math.ceil(r.km / 500));
    currentDays = Math.min(maxD, Math.max(minD, ruta.num_dias));
    const kmpdia = Math.round(r.km / currentDays);
    const dnEl = document.getElementById('day-num');
    const dvEl = document.getElementById('stat-dias-v');
    const kpEl = document.getElementById('stat-kmpdia');
    if (dnEl) dnEl.textContent = currentDays;
    if (dvEl) dvEl.textContent = currentDays;
    if (kpEl) kpEl.textContent = kmpdia;
    // Actualizar línea resumen del panel colapsado
    try { updateStatsSummary(); } catch(e) {}
  }
  const savedInv = !!ruta.invertida;
  if (savedInv !== !!window._rutaInvertida) {
    window._rutaInvertida = savedInv;
    routeReversed = savedInv;
    const btn = document.getElementById('reverse-btn');
    if (btn) btn.classList.toggle('reversed', savedInv);
    requestAnimationFrame(() => requestAnimationFrame(() => initMap()));
  }
  if (ruta.intereses && typeof ruta.intereses === 'object') {
    _saveBarrasValues(ruta.intereses);
    const grid = document.getElementById('barras-grid');
    if (grid) grid.innerHTML = _buildBarrasHTML(ruta.intereses);
  }
  if (ruta.camino_data) {
    document.querySelector('.camino-pending-banner')?.remove();
    const ca = document.getElementById('content-area');
    if (ca) ca.classList.add('visible');
    _colapsarIntereses();
    const cacheKey = (currentRoute || 'ni') + (savedInv ? '_inv' : '');
    _caminoCache[cacheKey] = ruta.camino_data;

    // ── Detectar si es un camino manual guardado ─────────────────────────
    const esManual = ruta.camino_data && ruta.camino_data.modo === 'manual';
    if (esManual) {
      // Cargamos los favoritos de localStorage PERO no ponemos _modoManual=true todavía.
      // Si lo hiciéramos, switchTab('camino') dispararía _renderCaminoManual() antes de que
      // los POIs de BD estén cargados → todo aparece en el último día.
      _loadManualFavs();
      // Señalizar que estamos restaurando → _loadDBPois NO llamará renderRoute()
      // aunque content-area ya esté visible (evita destruir el estado que montamos aquí)
      _restoringManual = true;
    }

    const info = document.getElementById('camino-ia-info');
    if (info) info.textContent = esManual ? 'Tu camino manual' : 'Tu guía de ruta';

    if (esManual) {
      // Camino manual: NO renderizar datos guardados (pueden estar obsoletos con el algoritmo antiguo).
      // Mostrar spinner y esperar a que los POIs de BD estén listos → render correcto de una sola vez.
      const _cEl = document.getElementById('content-camino');
      if (_cEl) _cEl.innerHTML = `
        <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;padding:4rem 2rem;gap:1rem">
          <div class="camino-ia-spinner"></div>
          <p style="font-size:0.82rem;color:var(--muted);font-style:italic">Preparando tu camino…</p>
        </div>`;
    } else {
      _renderCaminoIA(ruta.camino_data);   // render inmediato desde datos IA guardados
    }

    switchTab('camino', null);   // _modoManual=false → llama _initCaminoTab(), no _renderCaminoManual
    loadStarCounts(currentRoute || 'ni');
    savedInv ? renderPlanInverted(currentDays) : renderPlan(currentDays);
    // Cargar resto de tabs y desbloquear
    _cargarVisitar();
    _unlockTab('tab-btn-visitar');
    _mostrarZonasPlan('comida');
    _mostrarZonasPlan('dormir');
    _unlockTab('tab-btn-comerdormir');
    _desbloquearBotonesFlotantes();
    const sc = document.getElementById('stats-collapsible');
    if (sc) sc.classList.add('collapsed');

    if (esManual) {
      // Asíncrono: en cuanto los POIs de BD estén disponibles, activar el motor manual
      const _iifeSavedDays = currentDays;
      const _iifeSavedInv  = savedInv;   // closure sobre savedInv de _restaurarMiRuta
      (async () => {
        if (!_dbPoisLoaded) await _loadDBPois();

        // _loadDBPois puede haber llamado renderRoute() internamente (si el contenido
        // ya era visible), lo que resetea _rutaInvertida=false, currentDays, oculta
        // content-area y muestra el panel de intereses. Revertimos todo eso:
        currentDays = _iifeSavedDays;
        window._rutaInvertida = _iifeSavedInv;
        routeReversed         = _iifeSavedInv;
        const _rr = ROUTES[currentRoute];
        const _dnEl = document.getElementById('day-num');
        const _dvEl = document.getElementById('stat-dias-v');
        const _kpEl = document.getElementById('stat-kmpdia');
        if (_dnEl) _dnEl.textContent = currentDays;
        if (_dvEl) _dvEl.textContent = currentDays;
        if (_kpEl && _rr) _kpEl.textContent = Math.round((_rr.km || 0) / currentDays);
        const _ca = document.getElementById('content-area');
        if (_ca) _ca.classList.add('visible');
        _colapsarIntereses();

        _modoManual = true;
        _mapaModoFavs = true;

        // _cargarVisitar primero: recarga _manualFavs desde localStorage con
        // _loadManualFavs(), garantizando que las claves estén disponibles antes
        // de que _renderCaminoManual asigne POIs a días.
        _cargarVisitar();
        if (_mapaModoFavs) _setVisitarFiltroModo('favoritos');

        _renderCaminoManual();
        renderPlanManual();

        // Restauración completada: ahora _loadDBPois puede re-renderizar libremente
        _restoringManual = false;
      })();
    }
  } else {
    // Ruta guardada (preferencias) pero sin camino IA guardado →
    // Ir directamente a las pestañas con todo listo; el usuario puede generar o está en modo manual
    const ca = document.getElementById('content-area');
    if (ca) ca.classList.add('visible');
    _colapsarIntereses();
    // Si tiene favoritos manuales, cargar visitar en modo favoritos
    _loadManualFavs();
    _cargarVisitar();
    _unlockTab('tab-btn-visitar');
    _mostrarZonasPlan('comida');
    _mostrarZonasPlan('dormir');
    _unlockTab('tab-btn-comerdormir');
    _desbloquearBotonesFlotantes();
    const sc = document.getElementById('stats-collapsible');
    if (sc) sc.classList.add('collapsed');
    if (_manualFavs.size > 0) {
      _modoManual = true;
      switchTab('visitar', null);
      _setVisitarFiltroModo('favoritos');
    } else {
      switchTab('camino', null);  // listo para generar con IA
    }
  }
}

async function toggleGuardarRuta() {
  const token = localStorage.getItem('tr_session');
  if (!token) { openLoginModal(); return; }
  const slug = currentRoute || 'ni';
  const btn  = document.getElementById('route-bookmark-btn');
  const payload = {
    slug, num_dias: currentDays || 3, invertida: !!window._rutaInvertida,
    intereses: _getBarrasValues(),
    camino: _caminoCache[slug + (window._rutaInvertida ? '_inv' : '')] || null,
  };
  try {
    const r = await fetch('/api/mi_ruta.php?token=' + encodeURIComponent(token), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + token },
      body: JSON.stringify(payload),
    });
    const d = await r.json();
    if (!d.ok) throw new Error(d.error);
    _miRutaGuardada = true;
    if (btn) { btn.classList.add('saved'); btn.title = 'Ruta guardada'; }
    const _delBtn = document.getElementById('route-delete-btn');
    if (_delBtn) _delBtn.style.display = '';
    _mostrarToast('✅ Ruta guardada');
  } catch(e) { _mostrarToast('❌ Error al guardar: ' + e.message); }
}

async function eliminarMiRuta() {
  const token = localStorage.getItem('tr_session');
  if (!token) return;
  const slug = currentRoute || 'ni';
  if (!confirm('¿Eliminar esta ruta de Mis rutas guardadas?')) return;
  try {
    await fetch('/api/mi_ruta.php', {
      method: 'DELETE',
      headers: { 'Authorization': 'Bearer ' + token, 'Content-Type': 'application/json' },
      body: JSON.stringify({ slug }),
    });
    _miRutaGuardada = false;
    const btn    = document.getElementById('route-bookmark-btn');
    const delBtn = document.getElementById('route-delete-btn');
    if (btn)    { btn.classList.remove('saved'); btn.title = 'Guardar mi ruta'; }
    if (delBtn) delBtn.style.display = 'none';
    _mostrarToast('🗑️ Ruta eliminada');
  } catch(e) { _mostrarToast('❌ Error al eliminar'); }
}

function _mostrarToast(msg) {
  let t = document.getElementById('tr-toast');
  if (!t) {
    t = document.createElement('div'); t.id = 'tr-toast';
    t.style.cssText = `position:fixed;bottom:1.5rem;left:50%;transform:translateX(-50%);
      background:#1a4a32;color:#c8e6d4;padding:0.55rem 1.2rem;border-radius:20px;
      font-family:'Oswald',sans-serif;font-size:0.75rem;letter-spacing:1px;
      z-index:9999;box-shadow:0 4px 16px rgba(0,0,0,0.3);transition:opacity 0.3s;pointer-events:none`;
    document.body.appendChild(t);
  }
  t.textContent = msg; t.style.opacity = '1';
  clearTimeout(t._timer);
  t._timer = setTimeout(() => { t.style.opacity = '0'; }, 2500);
}


// ═══════════════════════════════════════════════════
// ACTIVIDADES
// ═══════════════════════════════════════════════════

// Tipos de POI que se consideran "actividades" (el admin puede asignar estos tipos en la BD)
const _ACTIVITY_TIPOS = new Set([
  'actividad','aventura','senderismo','ciclismo','deportes_nauticos','surf','kayak',
  'escalada','parapente','rutas_4x4','turismo_activo','deporte','espeleologia',
  'playa_fluvial','via_verde','tirolina','rafting','equitacion','golf',
  'nautico','acuatico','paddle','buceo','snorkel','vela','motorizado',
  'cultural','gastronomico','fotografico','astronomia','ornitologia',
  'musica','festival','mercado','feria','teatro',
]);

// Tipos de actividad — incluidos en _POI_TIPOS_FRONT (definido más abajo)

// Estado del tab Actividades
let _actividadesRadio        = 100;     // km de radio (10–200)
let _actividadesPos          = null;    // { lat, lng } del usuario (geoloc)
let _actividadesFiltroModo   = 'todos'; // 'todos' | 'favoritos'
let _actividadesGeoIntent    = false;   // ya intentamos geolocalizar
let _actividadesCargadas     = false;

// Distancia Haversine entre dos puntos geográficos (en km)
function _haversineKm(lat1, lng1, lat2, lng2) {
  const R    = 6371;
  const dLat = (lat2 - lat1) * Math.PI / 180;
  const dLng = (lng2 - lng1) * Math.PI / 180;
  const a    = Math.sin(dLat/2)**2 + Math.cos(lat1*Math.PI/180) * Math.cos(lat2*Math.PI/180) * Math.sin(dLng/2)**2;
  return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

// ¿Tiene este POI al menos un tipo de actividad?
function _esActividad(poi) {
  if (!poi || !poi.tipo) return false;
  return poi.tipo.split(',').some(t => _ACTIVITY_TIPOS.has(t.trim()));
}
// ¿Son TODOS sus tipos actividades? → sale de Visitar completamente
function _eSoloActividad(poi) {
  if (!poi || !poi.tipo) return false;
  const tipos = poi.tipo.split(',').map(t => t.trim()).filter(Boolean);
  return tipos.length > 0 && tipos.every(t => _ACTIVITY_TIPOS.has(t));
}

// Barra de filtro del tab Actividades
function _actFilterBarHtml(total) {
  const mTodos = _actividadesFiltroModo === 'todos'     ? ' active' : '';
  const mFavs  = _actividadesFiltroModo === 'favoritos' ? ' active' : '';
  return `<div class="act-filter-bar" id="act-filter-bar">
    <div class="vsf-modo">
      <button class="vsf-modo-btn${mTodos}" onclick="_actSetModo('todos')">Todos</button>
      <button class="vsf-modo-btn${mFavs}"  onclick="_actSetModo('favoritos')">★ Favoritos</button>
    </div>
    <span class="act-count" id="act-count">${total}</span>
    <div class="act-radio-wrap">
      <span class="act-radio-lbl">Radio</span>
      <input class="act-radio-slider" type="range" min="10" max="200" step="10" value="${_actividadesRadio}" id="act-radio-slider" oninput="_actCambiarRadio(this)">
      <span class="act-radio-val" id="act-radio-val">${_actividadesRadio}km</span>
    </div>
  </div>`;
}

function _actSetModo(modo) {
  _actividadesFiltroModo = modo;
  document.getElementById('act-filter-bar')?.querySelectorAll('.vsf-modo-btn').forEach(b => {
    b.classList.toggle('active', b.textContent.toLowerCase().includes(modo === 'todos' ? 'todos' : '★'));
  });
  _actAplicarFiltro();
}

function _actCambiarRadio(input) {
  _actividadesRadio = parseInt(input.value);
  const lbl = document.getElementById('act-radio-val');
  if (lbl) lbl.textContent = _actividadesRadio + 'km';
  _actAplicarFiltro();
}

function _actAplicarFiltro() {
  let visible = 0, total = 0;
  document.querySelectorAll('#content-actividades .act-item').forEach(item => {
    total++;
    const dist    = parseFloat(item.dataset.dist);   // -1 = sin geo
    const noGeo   = dist < 0;                        // sin lat/lng → siempre mostrar
    const key     = item.dataset.key || '';
    let show;
    if (_actividadesFiltroModo === 'favoritos') {
      show = _manualFavs.has(key);
    } else {
      // Patrocinadas también filtradas por radio. Sin geo → siempre visible
      show = noGeo || dist <= _actividadesRadio || !_actividadesPos;
    }
    item.style.display = show ? '' : 'none';
    if (show) visible++;
  });
  // Mostrar/ocultar separador de patrocinadas si no hay ninguna visible
  const sep = document.getElementById('act-sep-patrocinadas');
  if (sep) {
    const haySpons = [...document.querySelectorAll('#content-actividades .act-item[data-sponsored="1"]')]
      .some(i => i.style.display !== 'none');
    sep.style.display = haySpons ? '' : 'none';
  }
  const cnt = document.getElementById('act-count');
  if (cnt) cnt.textContent = visible < total ? `${visible}/${total}` : `${total}`;
  // Sincronizar fotos panel
  document.querySelectorAll('#poi-photos-panel .poi-photo-card[data-act-card="1"]').forEach(card => {
    const dist  = parseFloat(card.dataset.dist);
    const noGeo = dist < 0;
    const key   = card.dataset.key || '';
    const show  = _actividadesFiltroModo === 'favoritos'
      ? _manualFavs.has(key)
      : (noGeo || dist <= _actividadesRadio || !_actividadesPos);
    card.classList.toggle('ppc-hidden', !show);
  });
}

async function _cargarActividades() {
  const r  = ROUTES[currentRoute];
  const el = document.getElementById('content-actividades');
  if (!el || !r) return;

  const todas = (r.visitar || []).filter(_esActividad);
  _loadManualFavs();

  // Spinner mientras geolocaliza (solo si no lo hemos intentado antes)
  if (!_actividadesGeoIntent) {
    el.innerHTML = `<div class="act-no-geo">📍 Localizando tu posición para mostrar actividades cercanas…</div>`;
    _actividadesGeoIntent = true;
    if (navigator.geolocation) {
      await new Promise(res => {
        navigator.geolocation.getCurrentPosition(
          pos => { _actividadesPos = { lat: pos.coords.latitude, lng: pos.coords.longitude }; res(); },
          () => res(),
          { timeout: 6000, maximumAge: 120000, enableHighAccuracy: false }
        );
      });
    }
  }

  _renderActividades(todas);
}

function _actItemHtml(p, inv, totalKm) {
  const rawKm  = _parseKm(p.km);
  const kmD    = inv ? (totalKm - rawKm) : rawKm;
  const key    = `mv:${currentRoute}:${rawKm}:${(p.name||'').toLowerCase().replace(/[^a-z0-9]/g,'').slice(0,15)}`;
  const isFav  = _manualFavs.has(key);
  const starFill   = isFav ? '#f59e0b' : 'none';
  const starStroke = isFav ? '#f59e0b' : 'rgba(0,0,0,0.28)';
  const dist       = p.dist !== null ? p.dist.toFixed(0) : null;
  const estrellas  = Math.min(5, Math.max(1, p.estrellas || 3));
  const starsHtml  = `<span style="color:#f59e0b">${'★'.repeat(estrellas)}</span><span style="color:rgba(0,0,0,0.15)">${'☆'.repeat(5-estrellas)}</span>`;
  const isSpons    = (p.patrocinado || 0) > 0;
  // Pills de sub-tipo: solo campo `subtipo` de BD; si está vacío, no se muestran pills
  const subtiposRaw = (p.subtipo || '').split(',').map(t => t.trim()).filter(Boolean);
  const tiposMostrarAct = subtiposRaw;
  const tiposHtml = tiposMostrarAct.map(t => {
    const td = _POI_TIPOS_FRONT[t] || _POI_TIPOS_FRONT['actividad'];
    const label = td.label || t.replace(/_/g,' ');
    return `<span class="act-tipo-pill" style="background:${td.bg};color:${td.color}"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="${td.color}" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">${td.svg}</svg>${label}</span>`;
  }).join('');
  const sponsorBadge = isSpons ? '<span class="poi-sponsor-badge" title="Oferta destacada">★</span>' : '';
  const _pinSvg = `<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>`;
  const distBadge    = dist !== null ? `<span class="act-dist-badge">${_pinSvg} ${dist} km</span>` : '';
  // dist=-1 = sin lat/lng → siempre visible (no sabemos dónde está)
  const distData     = p.dist !== null ? p.dist.toFixed(1) : -1;
  const inRadius     = p.dist === null || p.dist <= _actividadesRadio;
  const hiddenStyle  = (!inRadius && _actividadesPos) ? ' style="display:none"' : '';
  // Guardar en store global para bocadillo
  window._pds[key] = p;
  const _aImg = p.imagen || (p.imagenes && p.imagenes[0]) || '';
  return `<div class="act-item" data-key="${key}" data-dist="${distData}" data-sponsored="${isSpons ? 1 : 0}"${hiddenStyle} onclick="_irAlPoiEnMapa('${key}')" style="flex-direction:column;align-items:stretch;padding:0;overflow:hidden">
    ${_aImg && window._fotosOn !== false ? `<img src="${_aImg}" alt="${p.name}" loading="lazy" onerror="this.style.display='none'" class="poi-fullimg">` : ''}
    <div style="display:flex;align-items:flex-start;gap:0.6rem;padding:0.7rem 0.85rem;position:relative">
      <div style="flex-shrink:0;width:32px;height:32px;display:flex;align-items:center;justify-content:center">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--amber)" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
      </div>
      <div style="flex:1;min-width:0;padding-right:2rem">
        <div class="poi-km">km ${kmD > 0 ? kmD : 1} · ${p.lugar || ''}</div>
        <h4>${p.name}${sponsorBadge}</h4>
        <p>${p.desc}</p>
        <div class="poi-meta-row" style="flex-wrap:wrap;gap:0.25rem;margin-top:0.3rem">
          ${tiposHtml}${distBadge}
          <span class="poi-estrellas">${starsHtml}</span>
        </div>
      </div>
      <button class="poi-manual-star${isFav ? ' starred' : ''}" title="${isFav?'Quitar favorito':'Añadir a favoritos'}" onclick="event.stopPropagation();toggleManualFav('${key}')">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="${starFill}" stroke="${starStroke}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
      </button>
    </div>
  </div>`;
}

function _renderActividades(todas) {
  const el = document.getElementById('content-actividades');
  if (!el) return;

  // Calcular distancias
  const conDist = todas.map(p => {
    let dist = null;
    if (_actividadesPos && p.lat && p.lng) {
      dist = _haversineKm(_actividadesPos.lat, _actividadesPos.lng, parseFloat(p.lat), parseFloat(p.lng));
    }
    return { ...p, dist };
  });

  // Separar normales y patrocinadas, cada grupo ordenado por distancia → estrellas
  const byDist = (a, b) => {
    if (a.dist !== null && b.dist !== null) return a.dist - b.dist;
    if (a.dist !== null) return -1;
    if (b.dist !== null) return 1;
    return (b.estrellas||0) - (a.estrellas||0);
  };
  const normales     = conDist.filter(p => !(p.patrocinado > 0)).sort(byDist);
  const patrocinadas = conDist.filter(p =>   p.patrocinado > 0 ).sort(byDist);
  const totalAll     = conDist.length;

  const totalKm = (ROUTES[currentRoute] || {}).km || 0;
  const inv     = !!window._rutaInvertida;

  const normalHtml     = normales.map(p => _actItemHtml(p, inv, totalKm)).join('');
  const patroHtml      = patrocinadas.map(p => _actItemHtml(p, inv, totalKm)).join('');
  const hasPatro       = patrocinadas.length > 0;
  const separadorHtml  = hasPatro ? `
    <div class="act-separator" id="act-sep-patrocinadas">
      <span>Actividades destacadas · Ofertas</span>
    </div>
    ${patroHtml}` : '';

  const filterBar = _actFilterBarHtml(totalAll);
  const geoMsg    = !_actividadesPos
    ? `<div class="act-no-geo">Sin geolocalización — mostrando todas las actividades. El slider de radio activará el filtro cuando detecte tu posición.</div>`
    : '';
  // Debug: mostrar qué tipos tiene la ruta si no hay actividades
  let emptyNorm = '';
  if (!normales.length && !patrocinadas.length) {
    const tiposEnRuta = [...new Set((ROUTES[currentRoute]?.visitar || []).map(p => (p.tipo||'').split(',')[0].trim()))].sort();
    const tiposActStr = [..._ACTIVITY_TIPOS].join(', ');
    emptyNorm = `<div class="act-empty">
      <p>No hay actividades registradas en esta ruta.</p>
      <p style="font-size:0.72rem;color:var(--muted);margin-top:0.5rem">Tipos de POI en la ruta: <strong>${tiposEnRuta.join(', ') || '—'}</strong></p>
      <p style="font-size:0.68rem;color:var(--muted)">Tipos reconocidos como actividad: ${tiposActStr}</p>
    </div>`;
  }

  el.innerHTML = filterBar + geoMsg + (normalHtml || emptyNorm) + separadorHtml;

  // El panel de fotos NO se abre en Actividades — solo desde el botón en Visitar
  _actAplicarFiltro();
}

function _actualizarFotosPanelActividades(lista) {
  const panel = document.getElementById('poi-photos-panel');
  if (!panel) return;
  const inv     = !!window._rutaInvertida;
  const totalKm = (ROUTES[currentRoute] || {}).km || 0;
  const cards = lista.filter(p => p.imagen || (p.imagenes && p.imagenes.length)).map(p => {
    const img    = (p.imagenes && p.imagenes[0]) || p.imagen || '';
    if (!img) return null;
    const rawKm  = _parseKm(p.km);
    const key    = `mv:${currentRoute}:${rawKm}:${(p.name||'').toLowerCase().replace(/[^a-z0-9]/g,'').slice(0,15)}`;
    const isFav  = _manualFavs.has(key);
    const dist   = p.dist !== null ? p.dist.toFixed(1) : -1;  // -1 = sin geo, siempre visible
    const hidden = _actividadesPos && p.dist !== null && p.dist > _actividadesRadio ? ' ppc-hidden' : '';
    const pStarFill = isFav ? '#f59e0b' : 'none';
    const pStarStroke = isFav ? '#f59e0b' : 'rgba(255,255,255,0.7)';
    return `<div class="poi-photo-card${hidden}${isFav ? ' starred' : ''}" data-key="${key}" data-dist="${dist}" data-act-card="1"
                 onclick="toggleManualFav('${key}')" title="${p.name}" style="cursor:pointer;position:relative">
      <img src="${img}" alt="${p.name}" loading="lazy" style="display:block;width:100%">
      <div class="ppc-star-overlay">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="${pStarFill}" stroke="${pStarStroke}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
      </div>
      <div class="ppc-name">${p.name}</div>
    </div>`;
  }).filter(Boolean);

  const layout = document.querySelector('.route-layout');
  if (cards.length > 0) {
    panel.innerHTML = `<div class="poi-photos-panel-hdr">Fotos · ${cards.length} actividades</div>` + cards.join('');
    if (layout) layout.classList.add('visitar-photos-open');
  } else {
    panel.innerHTML = '';
    if (layout) layout.classList.remove('visitar-photos-open');
  }
}

// ═══════════════════════════════════════════════════
// COMER / DORMIR — Google Maps Places
// ═══════════════════════════════════════════════════
let _lugaresLoading = {};

// Compatibilidad: cualquier llamada antigua a loadRecomendaciones redirige aquí
function loadRecomendaciones(tipo) { loadLugares(tipo === 'dormir' ? 'dormir' : 'comida'); }

async function loadLugares(tipo) {
  const contId  = tipo === 'dormir' ? 'content-dormir' : 'content-comer';
  const radioId = tipo === 'dormir' ? 'dormir-radio'    : 'comer-radio';
  const locId   = tipo === 'dormir' ? 'dormir-localidad': 'comer-localidad';
  const el      = document.getElementById(contId);
  if (!el) return;
  if (_lugaresLoading[tipo]) return;

  const radio     = parseInt(document.getElementById(radioId)?.value || 15);
  const localidad = (document.getElementById(locId)?.value || '').trim();

  // Intentar GPS si no hay localidad
  let pos = null;
  if (!localidad) {
    pos = await _getGpsPosition();
    if (!pos) {
      el.innerHTML = `<div class="recom-placeholder">
        <div class="recom-placeholder-icon">${tipo === 'dormir' ? '🛏' : '🍽'}</div>
        <p>Escribe una localidad en el campo de búsqueda,<br>o activa el GPS para buscar cerca de ti.</p>
      </div>`;
      return;
    }
  }

  const lat = pos?.lat || 0;
  const lng = pos?.lng || 0;
  const cacheKey = `${tipo}_${lat.toFixed(3)}_${lng.toFixed(3)}_${radio}_${localidad}`;
  if (_lugaresCache[cacheKey]) { _renderLugares(el, _lugaresCache[cacheKey], tipo); return; }

  _lugaresLoading[tipo] = true;
  el.innerHTML = `<div class="recom-loading">
    <div class="camino-ia-spinner" style="width:22px;height:22px;border-width:2px"></div>
    <span>Buscando en Google Maps…</span>
  </div>`;

  try {
    let url = `/api/lugares.php?tipo=${tipo}&radio=${radio}`;
    if (lat) url += `&lat=${lat}&lng=${lng}`;
    if (localidad) url += `&localidad=${encodeURIComponent(localidad)}`;
    const resp = await fetch(url);
    const data = await resp.json();
    if (!data.ok) throw new Error(data.error || 'Error');
    _lugaresCache[cacheKey] = data;
    _renderLugares(el, data, tipo);
  } catch(err) {
    el.innerHTML = `<div class="recom-placeholder">
      <div class="recom-placeholder-icon">⚠</div>
      <p>${_escHtml(err.message || 'Error al buscar en Google Maps')}</p>
      <button class="recom-load-btn" onclick="loadLugares('${tipo}')">Reintentar</button>
    </div>`;
  } finally { _lugaresLoading[tipo] = false; }
}

function _renderLugares(el, data, tipo) {
  const icono = tipo === 'dormir' ? '🏨' : '🍽';
  if (!data.resultados?.length) {
    const zonaStr = data.localidad || (data.busqueda?.radio_km ? `radio ${data.busqueda.radio_km} km` : '');
    el.innerHTML = `<div class="recom-placeholder">
      <div class="recom-placeholder-icon">${icono}</div>
      <p>Sin resultados${zonaStr ? ` en ${_escHtml(zonaStr)}` : ''}.<br>Prueba con una localidad distinta o amplía el radio.</p>
    </div>`;
    return;
  }

  const locStr   = data.localidad ? ` en <strong>${_escHtml(data.localidad)}</strong>` : '';
  const radioStr = data.busqueda?.radio_km ? ` · radio ${data.busqueda.radio_km} km` : '';

  let html = `<div style="padding:0.5rem 0.9rem;font-size:0.72rem;color:var(--muted);font-style:italic;border-bottom:1px solid var(--border)">
    ${data.total} resultado${data.total!==1?'s':''}${locStr}${radioStr} · orden: valoración + reseñas
  </div>`;

  html += data.resultados.map(r => {
    // Estrellas visuales (media estrella)
    const stars  = Math.round((r.rating || 0) * 2) / 2;
    const fullS  = Math.floor(stars);
    const halfS  = stars % 1 >= 0.5 ? 1 : 0;
    const emptyS = 5 - fullS - halfS;
    const starsHtml = `${'★'.repeat(fullS)}${halfS?'½':''}${'☆'.repeat(emptyS)}`;

    const fotoStyle = r.foto ? `style="background-image:url('${r.foto}')"` : '';
    const distHtml  = r.distancia_km !== null ? `<span class="recom-dist">${r.distancia_km} km</span>` : '';
    const abiertoHtml = r.abierto === true  ? '<span class="recom-abierto-si">● Abierto</span>'
                      : r.abierto === false ? '<span class="recom-abierto-no">● Cerrado</span>'
                      : '';
    const scoreTitle = `Rating ${(r.rating||0).toFixed(1)} + bonus reseñas = ${(r.score||0).toFixed(2)}`;

    return `<div class="recom-card" onclick="window.open('${r.url_gmaps}','_blank')">
      <div class="recom-card-top">
        <div class="recom-card-foto" ${fotoStyle}>${!r.foto ? icono : ''}</div>
        <div class="recom-card-info">
          <div class="recom-card-nombre">${_escHtml(r.nombre)}</div>
          <div class="recom-card-sub">${_escHtml(r.subtipo || '')}</div>
          <div class="recom-card-meta">
            <span class="recom-stars" title="${scoreTitle}" style="cursor:help">${(r.rating||0).toFixed(1)} ${starsHtml}</span>
            <span class="recom-nresenas">(${(r.num_resenas||0).toLocaleString()} reseñas)</span>
            ${distHtml}
            ${abiertoHtml}
          </div>
        </div>
      </div>
      ${r.direccion ? `<div style="font-size:0.72rem;color:var(--muted);margin-top:0.25rem">${_escHtml(r.direccion)}</div>` : ''}
      <a class="recom-ta-link" href="${r.url_gmaps}" target="_blank" onclick="event.stopPropagation()">Ver en Google Maps ↗</a>
    </div>`;
  }).join('');

  el.innerHTML = html;
}

function _getGpsPosition() {
  return new Promise(resolve => {
    if (_gpsMarker) { const ll = _gpsMarker.getLatLng(); resolve({ lat: ll.lat, lng: ll.lng }); return; }
    if (!navigator.geolocation) { resolve(null); return; }
    navigator.geolocation.getCurrentPosition(
      pos => resolve({ lat: pos.coords.latitude, lng: pos.coords.longitude }),
      ()  => resolve(null),
      { enableHighAccuracy: true, timeout: 8000, maximumAge: 30000 }
    );
  });
}

// ═══════════════════════════════════════════════════
// MAPA LEAFLET
// ═══════════════════════════════════════════════════
let _mapGeneration    = 0;
let _leafletMap       = null;
let _routePolylines   = [];
let _gpxCache         = {};
let _rutaStarted      = false;
let _gpsMarker        = null;
let _poiMarkersLayer  = null;   // layer group para marcadores de POIs (clearable)
let _mapaModoFavs     = false;  // true → mapa muestra solo favoritos del usuario
let _gpsWatcher     = null;
let _favMarkers     = [];
let _favMarkersMap  = {};   // key → L.Marker (para flash desde Camino)
let _visitarMarkersMap = {}; // key → L.Marker de la capa Visitar/Actividades
let _dormirMarkers  = [];   // marcadores de pernocta en el mapa
let _openDays       = new Set();   // índices de días Camino abiertos
let _daySegPolylines = [];         // polylines de segmento por día abierto

function destroyMap() {
  if (_leafletMap) { _leafletMap.remove(); _leafletMap = null; }
  _routePolylines    = [];
  _favMarkers        = [];
  _favMarkersMap     = {};
  _visitarMarkersMap = {};
  _dormirMarkers     = [];
  _daySegPolylines   = [];
  _openDays          = new Set();
  _poiMarkersLayer   = null;
  window._mapInit    = false;
}

// ── Mapa de tipos POI con iconos SVG (mismo estilo que el admin) ─────────────
const _POI_TIPOS_FRONT = {
  restaurante:  { color:'#c2410c', bg:'#fff7ed', svg:'<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3zm0 0v7"/>' },
  hotel:        { color:'#1d4ed8', bg:'#eff6ff', svg:'<path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/>' },
  mirador:      { color:'#15803d', bg:'#f0fdf4', svg:'<circle cx="12" cy="12" r="2"/><path d="M12 19c-4 0-7.333-1.333-9-4 1.667-2.667 5-4 9-4s7.333 1.333 9 4c-1.667 2.667-5 4-9 4z"/><path d="M3 8c1.667-2.667 5-4 9-4"/>' },
  monumento:    { color:'#7c3aed', bg:'#faf5ff', svg:'<line x1="3" y1="22" x2="21" y2="22"/><line x1="6" y1="18" x2="6" y2="11"/><line x1="10" y1="18" x2="10" y2="11"/><line x1="14" y1="18" x2="14" y2="11"/><line x1="18" y1="18" x2="18" y2="11"/><polygon points="12 2 20 7 4 7"/>' },
  naturaleza:   { color:'#166534', bg:'#f0fdf4', svg:'<path d="M17 8c0 5-5 9-5 9s-5-4-5-9a5 5 0 0 1 10 0z"/><path d="M12 17v5"/><path d="M8 22h8"/>' },
  patrimonio:   { color:'#b45309', bg:'#fffbeb', svg:'<path d="M3 22V8l9-6 9 6v14"/><path d="M9 22V12h6v10"/><path d="M3 8h18"/>' },
  fotografia:   { color:'#9333ea', bg:'#fdf4ff', svg:'<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/>' },
  pueblo:       { color:'#be123c', bg:'#fff1f2', svg:'<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>' },
  aventura:     { color:'#0369a1', bg:'#f0f9ff', svg:'<path d="M3 17l4-8 4 4 3-5 4 9"/><path d="M3 21h18"/>' },
  cultura:      { color:'#92400e', bg:'#fef3c7', svg:'<circle cx="13.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="10.5" r="2.5"/><circle cx="8.5" cy="7.5" r="2.5"/><circle cx="6.5" cy="12.5" r="2.5"/><path d="M12 20v-8.5"/><path d="M9.5 14.5c1.5-2 4.5-2 5 .5"/>' },
  actividad:        { color:'#0369a1', bg:'#e0f2fe', svg:'<path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/>' },
  punto_interes:    { color:'#4b5563', bg:'#f9fafb', svg:'<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>' },
  // Actividades extendidas
  senderismo:       { color:'#15803d', bg:'#f0fdf4', svg:'<path d="M3 17l4-8 4 4 3-5 4 9"/><path d="M3 21h18"/>' },
  ciclismo:         { color:'#0369a1', bg:'#f0f9ff', svg:'<circle cx="5.5" cy="17.5" r="3.5"/><circle cx="18.5" cy="17.5" r="3.5"/><path d="M15 6a1 1 0 1 0 0-2 1 1 0 0 0 0 2zm-3 11.5L9 10l-3 3 3.5 2"/><path d="m18 10-7.5 1.5L9 10"/>' },
  deportes_nauticos:{ color:'#0891b2', bg:'#ecfeff', svg:'<path d="M3 17h18"/><path d="M2.5 17C2.5 17 6 11 12 11s9.5 6 9.5 6"/><path d="M12 11V4"/><path d="M8 4h8"/>' },
  surf:             { color:'#0891b2', bg:'#ecfeff', svg:'<path d="M2 12C2 12 6 5 12 5s10 7 10 7"/><path d="M3 17C3 17 7 11 12 11s9 6 9 6"/>' },
  kayak:            { color:'#0891b2', bg:'#ecfeff', svg:'<path d="M3 17h18"/><path d="M12 3l3 9H9l3-9z"/><path d="M9 12l-6 5"/><path d="M15 12l6 5"/>' },
  escalada:         { color:'#78350f', bg:'#fef3c7', svg:'<path d="M5 3L3 21l4-3 4 3 4-3 4 3 2-18"/><path d="M9 9l6 3"/>' },
  via_verde:        { color:'#166534', bg:'#f0fdf4', svg:'<path d="M3 17l4-8 4 4 3-5 4 9"/><circle cx="12" cy="5" r="2"/>' },
  rutas_4x4:        { color:'#92400e', bg:'#fef3c7', svg:'<circle cx="5.5" cy="17.5" r="2.5"/><circle cx="18.5" cy="17.5" r="2.5"/><path d="M2 17h1m18 0h1M5.5 15V5h13l3 8"/><path d="M5.5 5L4 2"/>' },
  turismo_activo:   { color:'#0369a1', bg:'#f0f9ff', svg:'<path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/>' },
  tirolina:         { color:'#0369a1', bg:'#e0f2fe', svg:'<path d="M5 3l14 14M8 3a5 5 0 0 0 5 5"/><circle cx="14" cy="16" r="2"/>' },
  equitacion:       { color:'#78350f', bg:'#fef3c7', svg:'<path d="M5 18c0-4 3-8 7-8s7 4 7 8"/><circle cx="12" cy="6" r="3"/><path d="M6 18v2m12-2v2"/>' },
  rafting:          { color:'#0891b2', bg:'#ecfeff', svg:'<path d="M3 17h18M7 17l2-8 3 4 2-3 3 7"/>' },
  // ── Sub-tipos de Actividad (campo `subtipo` en BD) ───────────────────────
  naturaleza_aire_libre:   { color:'#15803d', bg:'#f0fdf4', svg:'<path d="M17 8c0 5-5 9-5 9s-5-4-5-9a5 5 0 0 1 10 0z"/><path d="M12 17v5"/>',          label:'Naturaleza y Aire Libre' },
  cultural_historico:      { color:'#7c3aed', bg:'#f5f3ff', svg:'<path d="M3 22V8l9-6 9 6v14"/><path d="M9 22V12h6v10"/>',                              label:'Cultural e Histórico' },
  gastronomico:            { color:'#d97706', bg:'#fffbeb', svg:'<path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/>',  label:'Gastronómico' },
  rural_descanso:          { color:'#65a30d', bg:'#f7fee7', svg:'<path d="M3 12l9-8 9 8"/><path d="M9 21V12h6v9"/>',                                    label:'Rural y Naturaleza Lenta' },
  bienestar_descanso:      { color:'#0891b2', bg:'#ecfeff', svg:'<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>',  label:'Bienestar y Descanso' },
  aventura_deportes:       { color:'#dc2626', bg:'#fef2f2', svg:'<path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/>',                                          label:'Aventura y Deportes' },
  nautico_acuatico:        { color:'#0369a1', bg:'#e0f2fe', svg:'<path d="M2 20h20M6 20V10l6-6 6 6v10"/><path d="M12 4v16"/>',                          label:'Náutico y Acuático' },
  educativo:               { color:'#4338ca', bg:'#eef2ff', svg:'<path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',        label:'Educativo y Aprendizaje' },
  urbano:                  { color:'#475569', bg:'#f8fafc', svg:'<rect x="2" y="7" width="7" height="14"/><rect x="9" y="3" width="7" height="18"/><rect x="16" y="10" width="7" height="11"/>',  label:'Urbano y de Ciudad' },
  experiencias_singulares: { color:'#be185d', bg:'#fdf2f8', svg:'<path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>',  label:'Experiencias Singulares' },
  // ── Tipos de BD sin renderizado propio hasta ahora ───────────────────────
  museo:         { color:'#6d28d9', bg:'#f5f3ff', label:'Museo',
    svg:'<path d="M2 21h20"/><path d="M6 21V11H4l8-8 8 8h-2v10"/><path d="M10 21v-5h4v5"/>' },
  castillo:      { color:'#78350f', bg:'#fef3c7', label:'Castillo / Fortaleza',
    svg:'<path d="M2 21h20"/><path d="M4 21V11h16v10"/><path d="M4 11V7h2v4h3V7h2v4h3V7h2v4"/><path d="M9 21v-4h6v4"/>' },
  bodega:        { color:'#9f1239', bg:'#fff1f2', label:'Bodega',
    svg:'<ellipse cx="12" cy="12" rx="9" ry="6"/><path d="M12 6v12"/><path d="M5.5 9.5h13M5.5 14.5h13"/>' },
  gastronomia:   { color:'#b45309', bg:'#fef9c3', label:'Gastronomía Local',
    svg:'<path d="M6 2h12l2 7H4L6 2z"/><rect x="4" y="9" width="16" height="5" rx="1"/><path d="M8 14v6m4-6v6m4-6v6"/>' },
  parque_natural:{ color:'#15803d', bg:'#dcfce7', label:'Parque Natural',
    svg:'<path d="M12 22v-8"/><path d="M8 18l4-4 4 4"/><path d="M6 14l6-6 6 6"/><path d="M4 10l8-8 8 8"/>' },
  playa:         { color:'#0891b2', bg:'#ecfeff', label:'Playa',
    svg:'<circle cx="17" cy="6" r="2.5"/><path d="M2 18c2-2 4-3 6-3s4 2 6 2 4-1 6-2"/><path d="M2 22c2-2 4-3 6-3s4 2 6 2 4-1 6-2"/>' },
  playa_fluvial: { color:'#0369a1', bg:'#e0f2fe', label:'Playa Fluvial',
    svg:'<path d="M2 15c2-2 4-3 6-3s4 2 6 2 4-1 6-2"/><path d="M2 19c2-2 4-3 6-3s4 2 6 2 4-1 6-2"/><path d="M9 8l3-4 3 4"/><path d="M12 4v6"/>' },
  pueblo_blanco: { color:'#92400e', bg:'#fef9ee', label:'Pueblo',
    svg:'<path d="M3 21V11l6-6 6 6v10"/><path d="M15 21V15h6v6"/><path d="M3 21h18"/><path d="M9 21v-4h2v4"/><path d="M9 9a3 3 0 0 1 6 0"/>' },
  ermita:        { color:'#a16207', bg:'#fefce8', label:'Ermita / Capilla',
    svg:'<path d="M12 2v5"/><path d="M10 4h4"/><rect x="5" y="8" width="14" height="12"/><path d="M9 20v-4h6v4"/><path d="M5 14h14"/>' },
  puente:        { color:'#475569', bg:'#f8fafc', label:'Puente',
    svg:'<path d="M2 22V14"/><path d="M22 22V14"/><path d="M2 14c5-7 15-7 20 0"/><path d="M7 22v-5"/><path d="M17 22v-5"/><path d="M2 22h20"/>' },
  camping:       { color:'#166534', bg:'#f0fdf4', label:'Camping',
    svg:'<path d="M2 22L12 4l10 18H2z"/><path d="M8.5 22l3.5-6 3.5 6"/>' },
  area_descanso: { color:'#0f766e', bg:'#f0fdfa', label:'Área de Descanso',
    svg:'<rect x="2" y="8" width="20" height="4" rx="1"/><path d="M6 12v7"/><path d="M18 12v7"/><path d="M4 19h16"/>' },
};

// ── Dibuja (o actualiza) los marcadores POI usando un LayerGroup ─────────────
// Los POIs se colocan en su lat/lng real (sin snap a la traza GPX)
// para no alterar visualmente el recorrido de la ruta.
function _redrawPoiMarkers(r) {
  if (!_leafletMap) return;
  if (_mapaModoFavs) return; // mapa en modo favoritos → no sobreescribir
  if (!_poiMarkersLayer) {
    _poiMarkersLayer = L.layerGroup().addTo(_leafletMap);
  } else {
    _poiMarkersLayer.clearLayers();
  }
  if (!r || !r.pois || !r.pois.length) return;

  r.pois.forEach(function(p) {
    // Tipo primario (puede ser coma-separado; usamos el primero)
    var tipoKey = (p.tipo || 'punto_interes').split(',')[0].trim();
    var td      = _POI_TIPOS_FRONT[tipoKey] || _POI_TIPOS_FRONT['punto_interes'];
    var isSponsor = p.patrocinado > 0;
    var border  = isSponsor ? '#d97706' : td.color;
    var bg      = isSponsor ? '#fffbeb' : td.bg;
    var size    = isSponsor ? 36 : 32;
    var anchor  = Math.floor(size / 2);
    var svgSize = isSponsor ? 18 : 16;
    var ic = L.divIcon({
      html: '<div style="background:' + bg + ';border:2.5px solid ' + border + ';border-radius:50%;'
          + 'width:' + size + 'px;height:' + size + 'px;display:flex;align-items:center;'
          + 'justify-content:center;box-shadow:0 2px 10px rgba(0,0,0,0.30)">'
          + '<svg width="' + svgSize + '" height="' + svgSize + '" viewBox="0 0 24 24" fill="none"'
          + ' stroke="' + border + '" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">'
          + td.svg + '</svg></div>',
      className: '', iconSize: [size, size], iconAnchor: [anchor, anchor]
    });
    // Clave para toggle de fav manual
    var rawKm = p.km || 0;
    var poiKey = 'mv:' + currentRoute + ':' + rawKm + ':'
      + (p.name || '').toLowerCase().replace(/[^a-z0-9]/g, '').slice(0, 15);
    var popHtml = _makePoiMapPopupHtml(p, poiKey);
    var mk2 = L.marker(p.ll, { icon: ic })
      .addTo(_poiMarkersLayer)
      .bindPopup(popHtml, { className:'tr-poi-popup', maxWidth:362, minWidth:285 });
    mk2._poiKey = poiKey;
  });
}

// ── Interpolación GPX: devuelve [lat, lng] dado un km de ruta ────────
function _gpxLatLngAtKm(targetKm) {
  const gpx = _gpxCache[currentRoute];
  if (!gpx || !gpx.allPoints.length) return null;
  const pts = gpx.allPoints;
  const r   = ROUTES[currentRoute];
  if (!r || !r.km) return null;
  if (!gpx.cumDist) {
    gpx.cumDist = [0];
    for (let i = 1; i < pts.length; i++) {
      const dy = pts[i][0] - pts[i-1][0];
      const dx = pts[i][1] - pts[i-1][1];
      gpx.cumDist.push(gpx.cumDist[i-1] + Math.sqrt(dy*dy + dx*dx) * 111.32);
    }
  }
  const totalDist = gpx.cumDist[gpx.cumDist.length - 1];
  const scaledKm  = Math.min(targetKm / r.km, 1) * totalDist;
  for (let i = 1; i < gpx.cumDist.length; i++) {
    if (gpx.cumDist[i] >= scaledKm) {
      const t = (scaledKm - gpx.cumDist[i-1]) / (gpx.cumDist[i] - gpx.cumDist[i-1]);
      return [pts[i-1][0] + (pts[i][0] - pts[i-1][0]) * t,
              pts[i-1][1] + (pts[i][1] - pts[i-1][1]) * t];
    }
  }
  return pts[pts.length - 1];
}

// ── Fallback: poi más cercano al km dado ─────────────────────────────
function _poiLatLngFallback(rawKm) {
  const r = ROUTES[currentRoute];
  if (!r || !r.pois) return null;
  let best = null, bestDist = Infinity;
  r.pois.forEach(p => {
    const d = Math.abs((p.km || 0) - rawKm);
    if (d < bestDist) { bestDist = d; best = p; }
  });
  return best?.ll || null;
}

// ── Actualizar marcadores de POI favoritos (o selección aleatoria) ────
function _updateFavMarkers() {
  if (!_leafletMap) return;
  _favMarkers.forEach(m => { try { _leafletMap.removeLayer(m); } catch(e) {} });
  _favMarkers = [];
  const r = ROUTES[currentRoute];
  if (!r || !r.visitar) return;
  const inv = !!window._rutaInvertida;
  // Solo actuar cuando el usuario tiene POIs marcados como favoritos.
  // En modo normal el mapa ya muestra el top-10 via _redrawPoiMarkers
  // (sin interpolación km) — añadir más markers aquí causaría duplicados.
  const starred = r.visitar.filter(p => {
    const rawKm = _parseKm(p.km);
    const key = `v:${currentRoute}:${rawKm}:${(p.name||'').toLowerCase().replace(/[^a-z0-9]/g,'').slice(0,15)}`;
    return _starMine.includes(key);
  });
  if (!starred.length) return;   // sin favoritos → nada que añadir

  starred.forEach(p => {
    const rawKm     = _parseKm(p.km);
    const displayKm = inv ? (r.km - rawKm) : rawKm;
    // Usar lat/lng real del POI si está disponible; si no, interpolar por km
    let ll = (p.lat && p.lng) ? [parseFloat(p.lat), parseFloat(p.lng)]
           : (_gpxLatLngAtKm(rawKm) || _poiLatLngFallback(rawKm));
    if (!ll) return;
    // Icono SVG consistente con _redrawPoiMarkers, con anillo dorado de favorito
    const tipoKey = (p.tipo || 'punto_interes').split(',')[0].trim();
    const td      = _POI_TIPOS_FRONT[tipoKey] || _POI_TIPOS_FRONT['punto_interes'];
    const ic = L.divIcon({
      html: '<div style="background:#fff;border:3px solid #f59e0b;border-radius:50%;'
          + 'width:34px;height:34px;display:flex;align-items:center;justify-content:center;'
          + 'box-shadow:0 0 0 3px rgba(245,158,11,0.30),0 2px 10px rgba(0,0,0,0.4)">'
          + '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="' + td.color + '"'
          + ' stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">' + td.svg + '</svg></div>',
      className:'', iconSize:[34,34], iconAnchor:[17,17],
    });
    const mvKey = `mv:${currentRoute}:${rawKm}:${(p.name||'').toLowerCase().replace(/[^a-z0-9]/g,'').slice(0,15)}`;
    const mk = L.marker(ll, {icon:ic}).addTo(_leafletMap)
      .bindPopup(_makePoiMapPopupHtml(p, mvKey), { className:'tr-poi-popup', maxWidth:362, minWidth:285 });
    _favMarkers.push(mk);
  });
}

// ── Popup enriquecido para cualquier POI del mapa ────────────────────────────
function _makePoiMapPopupHtml(p, key) {
  const imgSrc  = p.imagen || (p.imagenes && p.imagenes[0]) || '';
  const stars   = Math.min(5, Math.max(1, parseInt(p.estrellas || p.estrellas_admin || 3)));
  const isFav   = _manualFavs.has(key);
  const loc     = p.poblacion || p.lugar || '';
  const km      = p.km || p.km_en_ruta || 0;
  const kmStr   = km > 0 ? 'km ' + Math.round(km) : '';
  const safeKey = key.replace(/['"<>&]/g, '_');

  // Pills de tipo — igual que en Visitar (poi-tipo-pill class con Oswald + td.label)
  const tipos = (p.tipo || 'punto_interes').split(',').map(t => t.trim()).filter(Boolean);
  const tiposPills = tipos.map(t => {
    const td  = _POI_TIPOS_FRONT[t] || _POI_TIPOS_FRONT['punto_interes'];
    const lbl = td.label || t.replace(/_/g, ' ');
    return `<span class="poi-tipo-pill" style="background:${td.bg};color:${td.color}">`
      + `<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="${td.color}" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">${td.svg}</svg>${lbl}</span>`;
  }).join('');

  // Estrellas — mismo tamaño que poi-estrellas en Visitar (1.05rem)
  const starsHtml = '<span class="poi-estrellas">'
    + '<span style="color:#f59e0b">' + '★'.repeat(stars) + '</span>'
    + '<span style="color:rgba(0,0,0,0.15)">' + '☆'.repeat(5 - stars) + '</span>'
    + '</span>';

  const heartSvg = `<svg width="14" height="14" viewBox="0 0 24 24" fill="${isFav?'#f59e0b':'none'}"
    stroke="${isFav?'#f59e0b':'rgba(0,0,0,0.45)'}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>`;
  const heartBtn = `<button id="mpop-hrt-${safeKey}" title="${isFav?'Quitar de favoritos':'Añadir a favoritos'}"
    onclick="event.stopPropagation();_mapFavToggle('${safeKey}','${key}')"
    style="position:absolute;top:7px;right:7px;background:rgba(255,255,255,0.93);border:none;
    border-radius:50%;width:32px;height:32px;display:flex;align-items:center;justify-content:center;
    cursor:pointer;box-shadow:0 1px 5px rgba(0,0,0,0.25);z-index:10;padding:0">${heartSvg}</button>`;

  const imgBlock = imgSrc
    ? `<div style="position:relative"><img src="${imgSrc}" alt="${p.name||p.nombre||''}"
        style="width:100%;height:145px;object-fit:cover;display:block"
        onerror="this.style.display='none'">${heartBtn}</div>`
    : `<div style="position:relative;height:28px">${heartBtn}</div>`;

  // Estrella + ubicación en la misma línea
  const loc2 = loc && kmStr ? loc + ' · ' + kmStr : (loc || kmStr);
  const metaRow = `<div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;margin-top:0.3rem">`
    + starsHtml
    + (loc2 ? `<span style="font-family:'Oswald',sans-serif;font-size:0.68rem;color:#6b7280;letter-spacing:0.3px">${loc2}</span>` : '')
    + `</div>`;

  return `<div style="font-family:'Libre Baskerville',serif;min-width:252px">`
    + imgBlock
    + `<div style="padding:0.65rem 0.85rem 0.8rem">`
    + `<div style="display:flex;flex-wrap:wrap;gap:3px;margin-bottom:0.4rem">${tiposPills}</div>`
    + `<div style="font-weight:700;font-size:1.05rem;color:#1c1308;line-height:1.25">${p.name||p.nombre||''}</div>`
    + metaRow
    + `</div></div>`;
}

// Actualiza el corazón del popup abierto y llama al toggle
function _mapFavToggle(safeKey, realKey) {
  toggleManualFav(realKey);
  const isFav   = _manualFavs.has(realKey);
  const heartEl = document.getElementById('mpop-hrt-' + safeKey);
  if (!heartEl) return;
  const svg = heartEl.querySelector('svg');
  if (svg) {
    svg.setAttribute('fill',   isFav ? '#f59e0b' : 'none');
    svg.setAttribute('stroke', isFav ? '#f59e0b' : 'rgba(0,0,0,0.45)');
  }
  heartEl.title = isFav ? 'Quitar de favoritos' : 'Añadir a favoritos';
}

async function initMap(routeOverride) {
  const _thisGen = ++_mapGeneration;
  destroyMap();
  const r = routeOverride || ROUTES[currentRoute];
  window._mapInit = true;
  const mapEl = document.getElementById('map');
  _leafletMap = L.map(mapEl, { zoomControl: false }).setView(r.center, r.zoom);
  L.control.zoom({ position:'bottomright' }).addTo(_leafletMap);
  // Al abrir un bocadillo desde el mapa → abrir panel detalle lateral
  // Ignorado si el origen fue un click en el sidebar (_sidebarClickActive)
  _leafletMap.on('popupopen', function(e) {
    if (_sidebarClickActive) return;
    const key = e.popup._source?._poiKey;
    if (key) { e.popup._source.closePopup(); _abrirPanelDetallePoi(key); }
  });
  L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',{
    attribution:'© Esri, OpenStreetMap', maxZoom:19
  }).addTo(_leafletMap);
  _leafletMap.invalidateSize();
  _routePolylines = [];
  _gpsMarker = null;

  const baseRoute = ROUTES[currentRoute];
  if (baseRoute?.gpxFiles) {
    try {
      const gpx = await loadGpxRoute(currentRoute);
      if (_thisGen !== _mapGeneration) return;
      if (gpx && gpx.displayPoints.length > 0) {
        const step = Math.max(1, Math.floor(gpx.allPoints.length / 4000));
        let pts = gpx.displayPoints;
        if (routeOverride?._gpxInverted) {
          pts = [...gpx.allPoints].reverse().filter((_, i) => i % step === 0);
        }
        _routePolylines.push(L.polyline(pts,{ color:'#2a1f14', weight:5, opacity:0.22 }).addTo(_leafletMap));
        _routePolylines.push(L.polyline(pts,{ color:'#b84a2a', weight:3, opacity:0.9, dashArray:'10 5' }).addTo(_leafletMap));
        const bounds = L.polyline(pts).getBounds();
        if (bounds.isValid()) {
          _leafletMap.fitBounds(bounds, { padding:[50,50] });
          setTimeout(() => { if (_leafletMap) _leafletMap.invalidateSize(); }, 300);
        }
        _addMapMarkers(r);
        setTimeout(() => { try { _updateFavMarkers(); } catch(e) {} }, 300);
        setTimeout(() => { if (_leafletMap) _leafletMap.invalidateSize(); }, 1000);
        return;
      }
    } catch(e) { console.warn('[GPX] initMap falló, usando ruta simplificada:', e); }
  }
  _routePolylines.push(L.polyline(r.route,{ color:'#2a1f14', weight:5, opacity:0.25 }).addTo(_leafletMap));
  _routePolylines.push(L.polyline(r.route,{ color:'#b84a2a', weight:3, opacity:0.9, dashArray:'10 5' }).addTo(_leafletMap));
  _addMapMarkers(r);
  setTimeout(() => { try { _updateFavMarkers(); } catch(e) {} }, 200);
  const line = L.polyline(r.route);
  if (line.getBounds().isValid()) {
    _leafletMap.fitBounds(line.getBounds(), { padding:[50,50] });
    setTimeout(() => { if (_leafletMap) _leafletMap.invalidateSize(); }, 300);
    setTimeout(() => { if (_leafletMap) _leafletMap.invalidateSize(); }, 1000);
  }
}

function _snapToGpx(points, ll) {
  if (!points || !points.length) return ll;
  let best = ll, minD = Infinity;
  for (let i = 0; i < points.length; i++) {
    const d = (points[i][0]-ll[0])*(points[i][0]-ll[0]) + (points[i][1]-ll[1])*(points[i][1]-ll[1]);
    if (d < minD) { minD = d; best = points[i]; }
  }
  return best;
}

function _addMapMarkers(r) {
  if (!_leafletMap) return;
  // Marcadores POI (top-10, clearables)
  _redrawPoiMarkers(r);
  // Marcadores de inicio/fin de ruta
  const gpx      = _gpxCache[r.id] || _gpxCache[currentRoute];
  const trackPts = gpx ? gpx.allPoints : null;
  const endIc = L.divIcon({
    html:`<div style="background:#b84a2a;border-radius:50%;width:14px;height:14px;border:3px solid white;box-shadow:0 2px 8px rgba(0,0,0,0.45)"></div>`,
    className:'', iconSize:[14,14], iconAnchor:[7,7]
  });
  const allPts = trackPts || r.route;
  if (allPts && allPts.length) {
    L.marker(allPts[0], {icon:endIc}).addTo(_leafletMap).bindPopup(`<b>${r.startLabel}</b> — inicio`);
    L.marker(allPts[allPts.length-1], {icon:endIc}).addTo(_leafletMap).bindPopup(`<b>${r.endLabel}</b> — fin`);
  }
}

function _startGpsTracking() {
  if (!navigator.geolocation) return;
  const posIc = L.divIcon({
    html:`<div style="width:18px;height:18px;border-radius:50%;background:#3b82f6;border:3px solid white;box-shadow:0 0 0 6px rgba(59,130,246,0.22),0 2px 10px rgba(0,0,0,0.4)"></div>`,
    className:'', iconSize:[18,18], iconAnchor:[9,9]
  });
  _gpsWatcher = navigator.geolocation.watchPosition(
    pos => {
      const latlng = [pos.coords.latitude, pos.coords.longitude];
      if (!_gpsMarker) {
        _gpsMarker = L.marker(latlng, {icon:posIc, zIndexOffset:1000}).addTo(_leafletMap).bindPopup('<b>Estás aquí</b>');
        _leafletMap.setView(latlng, Math.max(_leafletMap.getZoom(), 11));
      } else { _gpsMarker.setLatLng(latlng); }
      const btn = document.getElementById('gps-btn');
      if (btn) { btn.classList.remove('gps-off'); btn.classList.add('gps-on'); btn.textContent = '⊙'; btn.title = 'GPS activo'; }
      // Geofencing: comprobar proximidad a POIs (300m, cooldown 10 min)
      try { _checkProximidadPois(pos.coords.latitude, pos.coords.longitude); } catch(e) {}
    },
    err => {
      const btn = document.getElementById('gps-btn');
      if (btn) { btn.classList.add('gps-off'); btn.classList.remove('gps-on'); btn.title = 'Activar GPS'; }
    },
    { enableHighAccuracy:true, maximumAge:5000, timeout:10000 }
  );
}

function _stopGpsTracking() {
  if (_gpsWatcher !== null) { navigator.geolocation.clearWatch(_gpsWatcher); _gpsWatcher = null; }
  if (_gpsMarker) { _gpsMarker.remove(); _gpsMarker = null; }
  const btn = document.getElementById('gps-btn');
  if (btn) { btn.classList.add('gps-off'); btn.classList.remove('gps-on'); btn.title = 'Activar GPS'; }
}

function toggleGps() {
  if (_gpsWatcher !== null) _stopGpsTracking();
  else _startGpsTracking();
}

function centerMapOnGps() {
  if (!_leafletMap) return;
  const btn = document.getElementById('map-center-btn');

  // Si ya tenemos marcador GPS, centrar directamente
  if (_gpsMarker) {
    _leafletMap.setView(_gpsMarker.getLatLng(), 13, { animate: true });
    if (btn) { btn.classList.add('gps-active'); setTimeout(() => btn.classList.remove('gps-active'), 1200); }
    return;
  }

  // GPS no activo → activarlo (como si pulsara el botón GPS)
  // Una vez que llegue la primera posición, centrar automáticamente
  if (!navigator.geolocation) { _mostrarToast('❌ GPS no disponible en este dispositivo'); return; }
  if (btn) { btn.style.opacity = '0.5'; btn.title = 'Activando GPS…'; }

  // Activar seguimiento continuo si no estaba ya activo
  if (_gpsWatcher === null) {
    _startGpsTracking(/* centerOnFirst */ true);
  }

  // Fallback: una sola lectura para centrar ya
  navigator.geolocation.getCurrentPosition(
    pos => {
      const ll = [pos.coords.latitude, pos.coords.longitude];
      _leafletMap.setView(ll, 13, { animate: true });
      if (btn) { btn.style.opacity = ''; btn.classList.add('gps-active'); setTimeout(() => btn.classList.remove('gps-active'), 1200); }
    },
    () => { if (btn) { btn.style.opacity = ''; btn.title = 'Centrar en mi ubicación'; } _mostrarToast('No se pudo obtener tu ubicación'); },
    { enableHighAccuracy: true, timeout: 8000, maximumAge: 5000 }
  );
}

// ═══════════════════════════════════════════════════
// GPX
// ═══════════════════════════════════════════════════
function parseGpxText(text) {
  const pts = [];
  const re = /<trkpt[^>]+lat="([\d.eE+\-]+)"[^>]+lon="([\d.eE+\-]+)"/g;
  let m;
  while ((m = re.exec(text)) !== null) {
    const lat = parseFloat(m[1]), lng = parseFloat(m[2]);
    if (!isNaN(lat) && !isNaN(lng)) pts.push([lat, lng]);
  }
  if (!pts.length) {
    const re2 = /<trkpt[^>]+lon="([\d.eE+\-]+)"[^>]+lat="([\d.eE+\-]+)"/g;
    while ((m = re2.exec(text)) !== null) {
      const lng = parseFloat(m[1]), lat = parseFloat(m[2]);
      if (!isNaN(lat) && !isNaN(lng)) pts.push([lat, lng]);
    }
  }
  return pts;
}

async function loadGpxRoute(slug) {
  if (_gpxCache[slug]) return _gpxCache[slug];
  const r = ROUTES[slug];
  if (!r?.gpxFiles) return null;
  const responses = await Promise.all(
    r.gpxFiles.map(u => fetch(u).catch(err => null))
  );
  const texts = await Promise.all(
    responses.map((res, i) => {
      if (!res || !res.ok) return '';
      return res.text();
    })
  );
  let allPoints = [];
  texts.forEach(t => { if (!t) return; allPoints = allPoints.concat(parseGpxText(t)); });
  if (!allPoints.length) return null;
  if (r.gpxReversed) allPoints = allPoints.reverse();
  const step = Math.max(1, Math.floor(allPoints.length / 4000));
  const displayPoints = allPoints.filter((_, i) => i % step === 0);
  _gpxCache[slug] = { allPoints, displayPoints };
  return _gpxCache[slug];
}

// ═══════════════════════════════════════════════════
// HACER RUTA
// ═══════════════════════════════════════════════════
function hacerRuta() {
  if (_rutaStarted) return;
  _rutaStarted = true;
  const revBtn = document.getElementById('reverse-btn');
  if (revBtn) revBtn.style.display = 'none';
  if (_gpsWatcher === null) _startGpsTracking();
  showRumbosToast('🚗 ¡Ruta iniciada! GPS activo — tus RMBS empiezan a contar', 3500);
}

function _abrirRoadbook() {
  // Futuro: abre página /roadbook o panel lateral con el roadbook detallado
  // Por ahora activa el tab Días que es el equivalente más cercano
  const ca = document.getElementById('content-area');
  if (ca && !ca.classList.contains('visible')) {
    _mostrarToast('Genera tu camino primero para ver el Roadbook');
    return;
  }
  switchTab('etapas', null);
  _mostrarToast('📋 Roadbook — aquí están tus etapas día a día');
}

function _abrirDiario() {
  // Futuro: página /diario para anotar el viaje
  _mostrarToast('📓 Diario de ruta — próximamente disponible');
}

function _abrirNotas() {
  // Futuro: panel de notas rápidas anclado a la ruta
  _mostrarToast('✏ Notas de ruta — próximamente disponible');
}

// ═══════════════════════════════════════════════════
// INVERTIR DIRECCIÓN DE RUTA
// ═══════════════════════════════════════════════════
function invertRouteLabel(label) {
  if (!label) return label;
  return label.includes('›')
    ? label.split('›').map(s => s.trim()).reverse().join(' › ')
    : label;
}

function renderPlanInverted(days) {
  const r = ROUTES[currentRoute];
  const planKeys = Object.keys(r.plans).map(Number).sort((a,b) => a-b);
  const maxKey = planKeys[planKeys.length-1];
  const key = planKeys.reduce((prev, curr) =>
    Math.abs(curr - days) < Math.abs(prev - days) ? curr : prev);
  const origDays = days > maxKey ? _buildExtendedDays(r.plans[maxKey], days) : r.plans[key];
  // Invertir simplemente el orden de los días — sin reasignar paradas entre días
  const invPlan = [...origDays].reverse().map((d, idx) => {
    const dashParts = d.label.split('—');
    const routePart = dashParts.length > 1 ? invertRouteLabel(dashParts[1].trim()) : '';
    const newLabel  = `Día ${idx + 1} — ${routePart}`;
    // Invertir también el orden de paradas del día (el viajero va en sentido contrario)
    const newStops  = [...d.stops].reverse();
    return { ...d, day: idx + 1, label: newLabel, stops: newStops };
  });
  const el = document.getElementById('day-plan-content');
  el.innerHTML = invPlan.map(d => _dayBlockHtml(d)).join('');
}

function toggleRouteDirection() {
  routeReversed = !routeReversed;
  window._rutaInvertida = routeReversed;
  const btn = document.getElementById('reverse-btn');
  if (btn) btn.classList.toggle('reversed', routeReversed);
  const key = (currentRoute || 'ni') + (routeReversed ? '_inv' : '');
  delete _caminoCache[key];
  const r = ROUTES[currentRoute];
  if (!routeReversed) {
    renderRoute(currentRoute);
    if (btn) btn.title = 'Invertir sentido de la ruta';
    initMap();
    return;
  }
  if (btn) btn.title = 'Sentido invertido — click para volver al original';
  const titleEl = document.getElementById('sidebar-title');
  const subEl   = document.getElementById('sidebar-sub');
  const gpsEl   = document.querySelectorAll('.gps-txt');
  const titleParts = r.title.split('—');
  if (titleParts.length === 2) {
    titleEl.textContent = `${r.id.toUpperCase()}: ${titleParts[1].trim()} — ${titleParts[0].replace(/^[^:]+:\s*/,'').trim()}`;
  }
  const subParts = r.sub.split(',');
  subEl.textContent = subParts.length > 1 ? [...subParts].reverse().join(', ').trim() : r.sub + ' (sentido inverso)';
  if (gpsEl[0]) gpsEl[0].innerHTML = `Estás en: <strong>${r.endLabel} · km 0</strong>`;
  if (gpsEl[1]) gpsEl[1].innerHTML = `Próximo: <strong>${r.startLabel} · ${r.km} km</strong>`;
  const inv = arr => [...arr].reverse();
  const invKm = p => r.km - p.km;
  // Helper: renderizar scores solo si existen (los de BD no los tienen)
  function _renderScores(p) {
    if (!p.tr && !p.gm) return '';
    return `<div class="poi-scores">${p.tr!=null?`<span class="score-tr">🛣 ${p.tr}</span>`:''}${p.gm!=null?`<span class="score-gmaps"><span class="g-star">★</span> ${p.gm} <span class="g-count">(${(p.gmc||0).toLocaleString('es')})</span></span>`:''}</div>`;
  }
  // Helper: badge de nivel de patrocinio para items de BD
  function _sponsorBadge(p) {
    if (!p.sponsor) return '';
    const niveles = ['','PRO','VIP','INSTITUCIONAL'];
    const niv = p.nivel || 0;
    return `<span style="display:inline-block;margin-left:0.4rem;font-family:'Oswald',sans-serif;font-size:0.58rem;letter-spacing:1.2px;text-transform:uppercase;padding:0.1rem 0.4rem;border-radius:3px;background:linear-gradient(135deg,#1a4a32,#2a6644);color:#a8e6c0;vertical-align:middle">${niveles[niv]||'Colaborador'}</span>`;
  }

  document.getElementById('content-comer').innerHTML = inv(r.comer).map(p => `
    <div class="poi-item${p.active?' active-poi':''}" ${p.url?`onclick="window.open('${p.url}','_blank')"`:''}>
      <div class="poi-icon food">${p.icon}</div>
      <div style="flex:1;min-width:0">
        ${p.km||p.lugar ? `<div class="poi-km">${p.km?'km '+p.km:''}${p.km&&p.lugar?' · ':''}${p.lugar||''}</div>` : ''}
        <h4>${p.name}${_sponsorBadge(p)}</h4>
        <p>${p.desc}</p>
        ${_renderScores(p)}
      </div>
    </div>`).join('') || '<p style="padding:1rem;color:var(--muted);font-style:italic;font-size:0.85rem">Sin restaurantes registrados en esta ruta.</p>';
  document.getElementById('content-dormir').innerHTML = inv(r.dormir).map(p => `
    <div class="poi-item" ${p.url?`onclick="window.open('${p.url}','_blank')"`:''}>
      <div class="poi-icon sleep">${p.icon}</div>
      <div style="flex:1;min-width:0">
        ${p.km||p.lugar ? `<div class="poi-km">${p.km?'km '+p.km:''}${p.km&&p.lugar?' · ':''}${p.lugar||''}</div>` : ''}
        <h4>${p.name}${_sponsorBadge(p)}</h4>
        <p>${p.desc}</p>
        ${_renderScores(p)}
      </div>
    </div>`).join('') || '<p style="padding:1rem;color:var(--muted);font-style:italic;font-size:0.85rem">Sin alojamientos registrados en esta ruta.</p>';
  document.getElementById('content-visitar').innerHTML = inv(r.visitar).map(p => {
    const kmI = p._fromDB ? (p.km || 0) : (r.km - _parseKm(p.km));
    const key = `v:${currentRoute}:${kmI}:${(p.name||'').toLowerCase().replace(/[^a-z0-9]/g,'').slice(0,15)}`;
    return `
    <div class="poi-item" data-key="${key}" data-km="${kmI}" ${p.url?`onclick="event.target.closest('button')||window.open('${p.url}','_blank')"`:''}>
      <div class="poi-icon sight">${p.icon}</div>
      <div style="flex:1;min-width:0">
        ${kmI||p.lugar ? `<div class="poi-km">${kmI?'km '+kmI:''}${kmI&&p.lugar?' · ':''}${p.lugar||''}</div>` : ''}
        <h4>${p.name}${_sponsorBadge(p)}</h4>
        <p>${p.desc}</p>
        ${_renderScores(p)}
      </div>
      <button class="parada-star" data-key="${key}" onclick="event.stopPropagation();toggleStar(this)" title="Guardar como favorito">
        <span class="star-ico">⭐</span><span class="star-cnt"></span>
      </button>
    </div>`;
  }).join('') || '<p style="padding:1rem;color:var(--muted);font-style:italic;font-size:0.85rem">Sin puntos de interés registrados en esta ruta.</p>';
  document.getElementById('content-camino').innerHTML = inv(r.camino).map(c => {
    const title = c.inv?.title || c.title;
    const txt   = c.inv?.txt   || c.txt;
    const label = c.inv?.label || c.label;
    return `
    <div class="camino-item">
      <div class="camino-km-col"><div class="camino-km-num">${r.km - c.km}</div><div class="camino-km-lbl">km</div></div>
      <div class="camino-icon">${c.icon}</div>
      <div class="camino-body">
        <div class="camino-type ${c.type}">${label}</div>
        <h4>${title}</h4>
        <p>${txt}</p>
      </div>
    </div>`;
  }).join('');
  renderPlanInverted(currentDays);
  const invertedRouteData = {
    ...r,
    route:        [...r.route].reverse(),
    gpsPos:       r.route[1],
    startLabel:   r.endLabel,
    endLabel:     r.startLabel,
    pois:         [...r.pois].reverse(),
    _gpxInverted: true,
  };
  initMap(invertedRouteData);
}

// ═══════════════════════════════════════════════════
// RUMBOS + ELEVACIÓN
// ═══════════════════════════════════════════════════
let _rumbos         = 0;
let _kmTracked      = 0;
let _gpsWatchId     = null;
let _gpsTracking    = false;
let _fueraRuta      = false;
let _offRuteTimer   = null;
let _lastGpsPos     = null;
let _elevMode       = 'prog';
let _rutaKmProgress = 0;
const _sessionId    = 'sess_' + Math.random().toString(36).slice(2);

const _DAY_COLORS = ['#2a6644','#e8a030','#d94f22','#5bbcd6','#8b5cf6','#16a34a','#ea580c'];

function setElevMode(mode, btn) {
  _elevMode = mode;
  document.querySelectorAll('.elev-mode-btn').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
  const mElev = document.getElementById('elev-mode-elev');
  const mProg = document.getElementById('elev-mode-prog');
  if (mElev) mElev.style.display = mode === 'elev' ? 'flex' : 'none';
  if (mProg) mProg.style.display = mode === 'prog' ? 'flex' : 'none';
  if (mode === 'prog') updateElevProgress();
}

function setProgressSegments() {
  const r = ROUTES[currentRoute];
  if (!r) return;
  const seg = document.getElementById('elev-seg-bg');
  if (!seg) return;
  const plan = r.plans && r.plans[currentDays];
  if (!plan || !plan.length) { seg.style.background = _DAY_COLORS[0]; return; }
  let kmAcc = 0;
  const stops = [];
  plan.forEach((day, i) => {
    const s = ((kmAcc / r.km) * 100).toFixed(1);
    kmAcc += parseInt((day.km||'0').replace(/[^\d]/g,'')) || 0;
    const e = Math.min(100, (kmAcc / r.km) * 100).toFixed(1);
    const c = _DAY_COLORS[i % _DAY_COLORS.length];
    stops.push(`${c} ${s}%`, `${c} ${e}%`);
  });
  seg.style.background = `linear-gradient(90deg, ${stops.join(', ')})`;
}

function updateElevProgress(kmDone) {
  if (kmDone !== undefined) _rutaKmProgress = kmDone;
  const r = ROUTES[currentRoute];
  if (!r) return;
  const pct    = Math.min(100, (_rutaKmProgress / r.km) * 100);
  const future = document.getElementById('elev-future');
  const dot    = document.getElementById('elev-pos-dot');
  const pctEl  = document.getElementById('elev-prog-pct');
  const kmEl   = document.getElementById('elev-prog-km');
  if (future) future.style.width = (100 - pct) + '%';
  if (dot)    dot.style.left     = Math.max(1, Math.min(99, pct)) + '%';
  if (pctEl)  pctEl.textContent  = Math.round(pct) + '%';
  if (kmEl)   kmEl.textContent   = `${Math.round(_rutaKmProgress)} / ${r.km} km`;
}

function awardRumbos(amount, reason) {
  _rumbos = Math.max(0, _rumbos + amount);
  const el = document.getElementById('ll-val');
  if (el) el.innerHTML = `${_rumbos.toLocaleString('es')} <small style="font-size:0.6em;opacity:0.7">RMBS</small>`;
  showRumbosToast((amount >= 0 ? '+' : '') + amount + ' rumbos — ' + reason);
}

function showRumbosToast(msg) {
  const old = document.querySelector('.rumbos-toast');
  if (old) old.remove();
  const t = document.createElement('div');
  t.className = 'rumbos-toast';
  t.textContent = msg;
  document.body.appendChild(t);
  setTimeout(() => { t.style.opacity='0'; t.style.transition='opacity 0.4s'; setTimeout(()=>t.remove(),400); }, 2400);
}

function haversineKm(lat1, lng1, lat2, lng2) {
  const R = 6371;
  const dLat = (lat2 - lat1) * Math.PI / 180;
  const dLng = (lng2 - lng1) * Math.PI / 180;
  const a = Math.sin(dLat/2)**2 + Math.cos(lat1*Math.PI/180) * Math.cos(lat2*Math.PI/180) * Math.sin(dLng/2)**2;
  return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
}

function isOnRoute(lat, lng, route, threshKm) {
  return route.some(([rlat, rlng]) => haversineKm(lat, lng, rlat, rlng) < threshKm);
}

function loadLeaderboard() {
  fetch('/api/rumbos.php?ruta=' + currentRoute)
    .then(r => r.json())
    .then(d => {
      if (!d.ok || !d.data.length) return;
      const medals = ['gold','silver','bronze'];
      const lbList = document.getElementById('lb-list');
      if (lbList) lbList.innerHTML = d.data.map((row, i) => `
        <div class="lb-row${row.session_id === _sessionId ? ' lb-you' : ''}">
          <span class="lb-pos ${medals[i]||''}">${i+1}</span>
          <span class="lb-name">@${row.alias || 'viajero'}</span>
          <span class="lb-km">${row.km_recorridos} km</span>
          <span class="lb-score">${parseInt(row.rumbos).toLocaleString('es')} rumbos</span>
        </div>`).join('');
    }).catch(() => {});
}

document.addEventListener('visibilitychange', () => {
  if (document.hidden && _gpsTracking) {
    fetch('/api/rumbos.php', {
      method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({ ruta_slug: currentRoute, rumbos: _rumbos, km_recorridos: Math.round(_kmTracked*100)/100, session_id: _sessionId })
    }).catch(()=>{});
  }
});

// ═══════════════════════════════════════════════════
// INIT
// ═══════════════════════════════════════════════════
document.addEventListener('DOMContentLoaded', () => {
  // Renderizar la ruta según el slug PHP
  try { renderRoute(SLUG); } catch(e) {
    console.error('[TrotaRoad] renderRoute falló:', e);
    // Aún así mostrar el panel de intereses para que la UI no quede muerta
    try {
      const _ip = document.getElementById('intereses-panel');
      if (_ip) _ip.style.display = '';
      const chk = document.getElementById('sidebar-checking');
      if (chk) chk.classList.remove('visible');
    } catch(_) {}
    try { _cargarEstadoBookmark(SLUG); } catch(_) {}
  }

  // Inicializar mapa — independiente de renderRoute para que siempre cargue
  try { initMap(); } catch(e) { console.error('[TrotaRoad] initMap falló:', e); }

  // Modo progreso por defecto
  setElevMode('prog', document.getElementById('elev-btn-prog'));

  // Leer sesión — verificar con servidor
  const session = localStorage.getItem('tr_session');
  if (session && session !== 'demo') {
    _fetchSession(session).then(d => {
      if (d.ok) {
        _loggedIn = true; _currentUser = d.user; _applyLoggedInUI(d.user);
      } else {
        // Solo borrar si el servidor dice explícitamente que es inválida (no si es error de red)
        _loggedIn = false;
        localStorage.removeItem('tr_session');
      }
    }).catch(() => {
      // Error de red — mantener token, asumir logueado por localStorage
      // _loggedIn ya es true por el IIFE sincrónico si hay token
    });
  }

  // Manejar vuelta de OAuth: ?session=TOKEN
  const params    = new URLSearchParams(window.location.search);
  const oauthToken = params.get('session');
  const errorCode  = params.get('error');

  if (errorCode) {
    const msgs = {
      'google_not_configured': 'Google Login no está activado aún. Usa email y contraseña.',
      'google_denied':         'Acceso cancelado. Inténtalo de nuevo.',
      'token_exchange_failed': 'Error al conectar con Google. Inténtalo de nuevo.',
      'db_error':              'Error interno. Inténtalo en unos minutos.',
    };
    window.history.replaceState({}, '', window.location.pathname);
    document.getElementById('login-modal')?.classList.add('visible');
    const errEl = document.getElementById('login-error');
    if (errEl) { errEl.textContent = msgs[errorCode] || 'Error al iniciar sesión.'; errEl.style.display = 'block'; }
  }

  if (oauthToken) {
    localStorage.setItem('tr_session', oauthToken);
    _loggedIn = true;
    window.history.replaceState({}, '', window.location.pathname);
    _fetchSession(oauthToken).then(d => {
      if (d.ok) { _currentUser = d.user; _applyLoggedInUI(d.user); }
      // Tras login OAuth, recargar estado del bookmark con el nuevo token
      _cargarEstadoBookmark(SLUG);
    }).catch(() => {});
  }
  // Nota: _cargarEstadoBookmark ya se llama dentro de renderRoute(SLUG) arriba
});
</script>

<!-- Panel detalle POI (bocadillo) -->
<div id="poi-detail-panel"></div>

<!-- Popup proximidad GPS -->
<div id="prox-popup"></div>

</body>
</html>

