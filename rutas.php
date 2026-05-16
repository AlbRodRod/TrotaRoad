<?php
/**
 * TrotaRoad — Explorar rutas
 */
define('DB_HOST', 'PMYSQL126.dns-servicio.com');
define('DB_NAME', '8542231_trotaroad');
define('DB_USER', 'trotaroad-adm');
define('DB_PASS', 'ViajarEsVivir*1971Vs');
header("Cache-Control: no-store, no-cache, must-revalidate");

$_rutasList = [];
try {
    $_pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $_stmt = $_pdo->query("SELECT * FROM rutas WHERE activa=1 ORDER BY destacada DESC, orden ASC, id ASC");
    $_rutasList = $_stmt->fetchAll();
    foreach ($_rutasList as &$_r) {
        $_si = $_pdo->prepare("SELECT url FROM ruta_imagenes WHERE ruta_id=? ORDER BY orden ASC, id ASC LIMIT 8");
        $_si->execute([$_r['id']]);
        $_r['_imgs'] = array_column($_si->fetchAll(), 'url');
    }
    unset($_r);
} catch (Exception $_e) {}

$_locMap = [];
foreach ($_rutasList as $_lr) {
    $locs = [];
    foreach (['nombre','descripcion'] as $col) {
        foreach (preg_split('/\s+/', strtolower($_lr[$col] ?? '')) as $tok) {
            if (strlen($tok) > 3) $locs[] = $tok;
        }
    }
    $_locMap[$_lr['slug']] = array_values(array_unique(array_filter($locs)));
}
$_jsonLoc = json_encode($_locMap, JSON_UNESCAPED_UNICODE);
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rutas — TrotaRoad</title>
<meta name="description" content="Rutas de viaje por carreteras nacionales de España. Cuadernos de viaje digitales.">
<link rel="icon" type="image/x-icon" href="/favicon.ico">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,400&family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&family=Oswald:wght@400;600;700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
:root{
  --ink:#0f1e18;--rust:#d94f22;--amber:#e8a030;
  --forest:#1a4a32;--forest2:#2a6644;
  --parchment:#f0f7f2;--aged:#ddeee5;--cream:#f5faf7;
  --muted:#5a7a68;--border:#c8ddd2;--teal:#5bbcd6;
}
body{font-family:'Libre Baskerville',Georgia,serif;background:var(--cream);color:var(--ink);min-height:100vh}

/* ── NAV ─────────────────────────────────────────────────────── */
nav{
  background:rgba(10,24,16,0.92);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);
  padding:0 2.5rem;display:flex;align-items:center;height:70px;
  position:sticky;top:0;z-index:1000;box-shadow:0 2px 12px rgba(0,0,0,0.3);
}
.nav-logo{height:42px;display:block}
.nav-links{display:flex;gap:0.25rem;align-items:center;margin-left:1.5rem}
.nav-link{font-family:'Oswald',sans-serif;font-size:0.63rem;letter-spacing:1.5px;text-transform:uppercase;
  color:rgba(255,255,255,0.5);text-decoration:none;padding:0.3rem 0.6rem;border-radius:2px;transition:color 0.15s}
.nav-link:hover,.nav-link.active{color:rgba(255,255,255,0.9)}
.nav-right{display:flex;align-items:center;gap:0.75rem;margin-left:auto}
.nav-btn{background:var(--rust);color:white;border:none;padding:0.5rem 1.3rem;
  font-family:'Oswald',sans-serif;font-size:0.72rem;letter-spacing:2px;text-transform:uppercase;
  cursor:pointer;clip-path:polygon(6px 0%,100% 0%,calc(100% - 6px) 100%,0% 100%);transition:background 0.15s}
.nav-btn:hover{background:#b83c18}
.nav-user{display:flex;align-items:center;gap:0.55rem;cursor:pointer;
  padding:0.3rem 0.7rem 0.3rem 0.3rem;border:1px solid rgba(255,255,255,0.12);
  border-radius:30px;transition:background 0.2s}
.nav-user:hover{background:rgba(255,255,255,0.08)}
.nav-avatar{width:32px;height:32px;border-radius:50%;border:2px solid var(--amber);
  background:var(--forest2);display:flex;align-items:center;justify-content:center;
  font-family:'Oswald',sans-serif;font-size:0.85rem;color:white;overflow:hidden}
.nav-avatar img{width:100%;height:100%;object-fit:cover}
.nav-uname{font-family:'Oswald',sans-serif;font-size:0.7rem;letter-spacing:1.5px;
  text-transform:uppercase;color:rgba(255,255,255,0.75)}

/* ── CABECERA ─────────────────────────────────────────────────── */
.page-hdr{background:var(--forest);padding:3rem 3rem 2.5rem;color:#d8ede1}
.page-hdr h1{font-family:'Playfair Display',serif;font-size:2.2rem;font-weight:900;margin-bottom:0.4rem}
.page-hdr p{font-style:italic;font-size:0.9rem;color:rgba(216,237,225,0.6)}

/* ── BUSCADOR ─────────────────────────────────────────────────── */
.search-bar{padding:1.4rem 3rem;background:var(--aged);border-bottom:1px solid var(--border)}
.search-label{font-family:'Oswald',sans-serif;font-size:0.6rem;letter-spacing:2px;
  text-transform:uppercase;color:var(--muted);display:block;margin-bottom:0.4rem}
.search-row{display:flex;gap:0;max-width:520px}
.search-input{flex:1;border:1.5px solid var(--border);border-right:none;
  padding:0.6rem 1rem;font-family:'Libre Baskerville',serif;font-size:0.9rem;
  color:var(--ink);background:#fff;outline:none;border-radius:2px 0 0 2px}
.search-input:focus{border-color:var(--forest)}
.search-btn{background:var(--forest);color:#c8e6d4;border:none;padding:0 1.1rem;
  font-family:'Oswald',sans-serif;font-size:0.78rem;letter-spacing:1px;
  cursor:pointer;border-radius:0 2px 2px 0;white-space:nowrap}
.search-msg{font-size:0.78rem;color:var(--muted);font-style:italic;margin-top:0.4rem;min-height:1.1em}

/* ── GRID ─────────────────────────────────────────────────────── */
.routes-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));
  gap:2rem;padding:2.5rem 3rem 4rem}

.route-card{background:var(--parchment);border:1px solid var(--border);cursor:pointer;
  transition:transform 0.25s,box-shadow 0.25s;position:relative;overflow:hidden}
.route-card:hover{transform:translateY(-4px);box-shadow:0 16px 40px rgba(28,20,16,0.18)}
.route-card-map{height:220px;position:relative;overflow:hidden}
.route-card-map::after{content:'';position:absolute;inset:0;
  background:linear-gradient(to bottom,rgba(0,0,0,0.05) 0%,rgba(0,0,0,0.5) 100%)}

.card-slider{position:absolute;inset:0}
.card-slide{position:absolute;inset:0;background-size:cover;background-position:center;
  opacity:0;transition:opacity 0.9s ease}
.card-slide.active{opacity:1}
.card-dots{position:absolute;bottom:10px;left:50%;transform:translateX(-50%);
  display:flex;gap:5px;z-index:4;pointer-events:none}
.card-dot{width:6px;height:6px;border-radius:50%;background:rgba(255,255,255,0.45);transition:background 0.2s}
.card-dot.active{background:#fff}

.route-national{position:absolute;top:0.65rem;right:0.65rem;z-index:3;
  font-family:'Oswald',sans-serif;font-size:0.85rem;font-weight:700;letter-spacing:2px;
  color:rgba(255,255,255,0.9);background:rgba(0,0,0,0.45);
  padding:0.25rem 0.55rem;border-radius:2px;backdrop-filter:blur(4px)}
.dest-badge{position:absolute;top:0.65rem;left:0.65rem;z-index:3;
  background:var(--amber);color:#fff;font-family:'Oswald',sans-serif;font-size:0.57rem;
  letter-spacing:1.5px;text-transform:uppercase;padding:0.18rem 0.5rem;border-radius:2px}

.route-card-body{padding:1.4rem 1.4rem 1.2rem}
.route-card-body h3{font-family:'Playfair Display',serif;font-size:1.25rem;margin-bottom:0.2rem}
.route-card-body .sub{font-style:italic;color:var(--muted);font-size:0.82rem;margin-bottom:0.9rem;display:block}
.route-meta{display:flex;gap:0.4rem;flex-wrap:wrap;font-family:'Oswald',sans-serif;
  font-size:0.68rem;letter-spacing:1px;color:var(--muted)}

.no-results{grid-column:1/-1;text-align:center;padding:3rem;color:var(--muted);font-style:italic}

@media(max-width:767px){
  .page-hdr,.search-bar,.routes-grid{padding-left:1rem;padding-right:1rem}
  .routes-grid{grid-template-columns:1fr;gap:1.25rem}
  nav{padding:0 1rem}
  .nav-links{display:none}
}
</style>
</head>
<body>

<nav>
  <a href="/"><img src="/logo.png" alt="TrotaRoad" class="nav-logo"></a>
  <div class="nav-links">
    <a href="/" class="nav-link">Inicio</a>
    <a href="/rutas.php" class="nav-link active">Rutas</a>
    <a href="/explorar.php" class="nav-link">Explorar POIs</a>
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

<div class="page-hdr">
  <h1>Rutas de viaje</h1>
  <p>Cuadernos de viaje por las carreteras nacionales de España</p>
</div>

<div class="search-bar">
  <label class="search-label">¿Qué pueblo o ciudad quieres visitar?</label>
  <div class="search-row">
    <input type="text" id="localidad-search" class="search-input"
           placeholder="Ej: Burgos, Lugo, Santillana…"
           oninput="filtrarRutas(this.value)"
           onkeydown="if(event.key==='Escape'){this.value='';filtrarRutas('')}">
    <button class="search-btn" onclick="filtrarRutas(document.getElementById('localidad-search').value)">Buscar</button>
  </div>
  <div class="search-msg" id="search-msg"></div>
</div>


<div class="routes-grid" id="routes-grid">
  <?php if (empty($_rutasList)): ?>
  <p class="no-results">No hay rutas disponibles en este momento.</p>
  <?php else: foreach ($_rutasList as $_r):
    $_slug    = htmlspecialchars($_r['slug']);
    $_carr    = htmlspecialchars(str_replace('-','·',strtoupper($_r['carretera'] ?? '')));
    $_nombre  = htmlspecialchars($_r['nombre'] ?? '');
    $_desc    = htmlspecialchars($_r['descripcion'] ?? '');
    $_km      = intval($_r['km'] ?? 0);
    $_dMin    = intval($_r['dias_min'] ?? 0);
    $_dMax    = intval($_r['dias_max'] ?? 0);
    // Estimar paradas con el mismo algoritmo que _buildManualDays() en ruta.php
    // (10 h/día, 60 km/h, comida 60 min, avg POI 65 min)
    $_numDias    = $_dMin && $_dMax ? (int)round(($_dMin + $_dMax) / 2) : ($_dMin ?: ($_dMax ?: 3));
    $_kmPerDay   = $_numDias > 0 ? $_km / $_numDias : $_km;
    $_visitBudg  = max(30, 600 - $_kmPerDay - 60); // driveMin ≈ kmPerDay @60km/h
    $_parasEst   = max(0, (int)floor($_visitBudg / 65) * $_numDias);
    $_dias    = $_dMin && $_dMax ? ($_dMin===$_dMax ? $_dMin.' día'.($_dMin>1?'s':'') : $_dMin.'–'.$_dMax.' días') : '';
    $_imgs    = !empty($_r['_imgs']) ? $_r['_imgs'] : (!empty($_r['imagen_url']) ? [$_r['imagen_url']] : []);
    $_dest    = !empty($_r['destacada']);
  ?>
  <div class="route-card"
       data-slug="<?= $_slug ?>"
       onclick="abrirRuta('<?= $_slug ?>')">
    <div class="route-card-map">
      <?php if (!empty($_imgs)): ?>
      <div class="card-slider" id="slider-<?= $_slug ?>">
        <?php foreach ($_imgs as $_i=>$_img): ?>
        <div class="card-slide <?= $_i===0?'active':'' ?>"
             style="background-image:url('<?= htmlspecialchars($_img) ?>')"></div>
        <?php endforeach; ?>
        <?php if (count($_imgs)>1): ?>
        <div class="card-dots">
          <?php foreach ($_imgs as $_i=>$_): ?><div class="card-dot <?= $_i===0?'active':'' ?>"></div><?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <?php else: ?>
      <div style="width:100%;height:100%;background:var(--forest)"></div>
      <?php endif; ?>
      <div class="route-national"><?= $_carr ?></div>
      <?php if ($_dest): ?><div class="dest-badge">Destacada</div><?php endif; ?>
    </div>
    <div class="route-card-body">
      <h3><?= $_nombre ?></h3>
      <?php if ($_desc): ?><span class="sub"><?= $_desc ?></span><?php endif; ?>
      <div class="route-meta">
        <?php if ($_km): ?><span style="color:var(--ink)"><?= $_km ?> km</span><span>·</span><?php endif; ?>
        <?php if ($_parasEst > 0): ?><span style="color:var(--ink)">~<?= $_parasEst ?> paradas</span><span>·</span><?php endif; ?>
        <?php if ($_dias): ?><span style="color:var(--ink)"><?= $_dias ?></span><?php endif; ?>
      </div>
    </div>
  </div>
  <?php endforeach; endif; ?>
</div>

<script>
const LOCALIDADES_RUTA = <?= $_jsonLoc ?>;
const _LOCS_EXTRA = {
  ni:['madrid','burgos','aranda','somosierra','lerma','pancorbo'],
  n120:['logroño','nájera','palencia','leon','ponferrada','las medulas','ourense','vigo'],
  n634:['bilbao','santander','santillana','comillas','llanes','oviedo','gijon','luarca','lugo','santiago'],
  n525:['zamora','benavente','puebla sanabria','verin','ourense','santiago'],
  n540:['lugo','sarria','monforte','ribeira sacra'],
};
Object.entries(_LOCS_EXTRA).forEach(([s,l])=>{LOCALIDADES_RUTA[s]=[...new Set([...(LOCALIDADES_RUTA[s]||[]),...l])];});

let _filtroTexto='';

function _norm(s){return(s||'').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'').replace(/[^a-z0-9\s]/g,'').trim();}

function filtrarRutas(txt){ _filtroTexto=txt; _aplicar(); }
function _aplicar(){
  const q=_norm(_filtroTexto);
  const cards=document.querySelectorAll('.route-card');
  let vis=0;
  cards.forEach(c=>{
    if(q){
      const slug=c.dataset.slug||'';
      const locs=LOCALIDADES_RUTA[slug]||[];
      const n=_norm(c.querySelector('h3')?.textContent||'');
      const d=_norm(c.querySelector('.sub')?.textContent||'');
      const ok=n.includes(q)||d.includes(q)||locs.some(l=>_norm(l).includes(q)||q.includes(_norm(l)));
      if(!ok){c.style.display='none';return;}
    }
    c.style.display='';vis++;
  });
  const msg=document.getElementById('search-msg');
  if(msg) msg.textContent=q?(vis?`${vis} ruta${vis!==1?'s':''} pasan cerca de "${_filtroTexto}"`:`No encontramos rutas que pasen por "${_filtroTexto}"`): '';
}

function initCardSliders(){
  document.querySelectorAll('.card-slider').forEach(sl=>{
    const slides=sl.querySelectorAll('.card-slide');
    const dots=sl.querySelectorAll('.card-dot');
    if(slides.length<=1) return;
    let i=0;
    function go(n){slides[i].classList.remove('active');dots[i]?.classList.remove('active');i=(n+slides.length)%slides.length;slides[i].classList.add('active');dots[i]?.classList.add('active');}
    setInterval(()=>go(i+1),4000);
    sl.addEventListener('click',e=>{e.stopPropagation();go(i+1);});
  });
}

let _loggedIn=false;
(function(){
  const t=localStorage.getItem('tr_session');
  if(!t||t==='demo'||t==='null') return;
  _loggedIn=true;
  fetch('/api/auth/session.php?token='+encodeURIComponent(t),{headers:{'Authorization':'Bearer '+t}})
    .then(r=>r.json()).then(d=>{
      if(!d.ok){_loggedIn=false;return;}
      const u=d.user||d.usuario;if(!u) return;
      document.getElementById('nav-entrar-btn').style.display='none';
      const nu=document.getElementById('nav-user');if(nu) nu.style.display='flex';
      const na=document.getElementById('nav-avatar');
      if(na){const f=u.nombre||u.name||'U';na.textContent=f.charAt(0).toUpperCase();if(u.foto) na.innerHTML=`<img src="${u.foto}" alt="">`;}
      const nn=document.getElementById('nav-uname');
      if(nn) nn.textContent=(u.nombre||u.name||'').split(' ')[0];
    }).catch(()=>{});
})();

function requireLogin(){if(_loggedIn){location.href='/perfil';return;}location.href='/?login=1';}
function abrirRuta(slug){location.href='/ruta/'+slug;}
function doLogout(){const t=localStorage.getItem('tr_session');if(t)fetch('/api/auth/logout.php',{method:'POST',headers:{'Authorization':'Bearer '+t}}).catch(()=>{});localStorage.removeItem('tr_session');location.reload();}

document.addEventListener('DOMContentLoaded',()=>{initCardSliders();});
</script>
</body>
</html>
