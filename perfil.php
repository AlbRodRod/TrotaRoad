<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mi perfil — TrotaRoad</title>
<link rel="icon" type="image/x-icon" href="/favicon.ico">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,400;1,700&family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&family=Oswald:wght@400;600&display=swap" rel="stylesheet">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
:root {
  --ink:      #0f1e18;
  --rust:     #d94f22;
  --amber:    #e8a030;
  --parchment:#f0f7f2;
  --aged:     #ddeee5;
  --cream:    #f5faf7;
  --forest:   #1a4a32;
  --forest2:  #2a6644;
  --muted:    #5a7a68;
  --border:   #a8c8b8;
  --dark:     #0f2a1e;
  --teal:     #5bbcd6;
}
body {
  font-family:'Libre Baskerville',Georgia,serif;
  background:var(--cream); color:var(--ink);
  background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='400' height='400'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.75' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='400' height='400' filter='url(%23n)' opacity='0.03'/%3E%3C/svg%3E");
  min-height:100vh;
}

/* ── NAV ── */
nav {
  background:rgba(10,24,16,0.96);
  backdrop-filter:blur(14px); -webkit-backdrop-filter:blur(14px);
  padding:0 2.5rem;
  display:flex; align-items:center; justify-content:space-between;
  height:80px;
  position:fixed; top:0; left:0; right:0; z-index:1000;
  border-bottom:1px solid rgba(255,255,255,0.07);
}
.logo img { height:110px; width:auto; display:block; filter:drop-shadow(0 2px 18px rgba(0,0,0,0.75)); }
.nav-actions { display:flex; align-items:center; gap:0.75rem; }
.nav-back {
  color:rgba(255,255,255,0.55); font-family:'Oswald',sans-serif;
  font-size:0.72rem; letter-spacing:1.5px; text-transform:uppercase;
  text-decoration:none; transition:color 0.2s; cursor:pointer; background:none; border:none;
}
.nav-back:hover { color:#fff; }

/* ── PAGE ── */
.page-wrap { padding-top:80px; min-height:100vh; }

/* ── HERO BANDA ── */
.perfil-hero {
  background:linear-gradient(135deg,var(--dark) 0%,var(--forest) 100%);
  padding:3rem 3rem 0;
  position:relative; overflow:hidden;
}
.perfil-hero::before {
  content:''; position:absolute; inset:0;
  background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='400' height='400'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.65' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='400' height='400' filter='url(%23n)' opacity='0.06'/%3E%3C/svg%3E");
  pointer-events:none;
}
.perfil-hero-inner { max-width:960px; margin:0 auto; position:relative; }
.perfil-hero-kicker {
  font-family:'Oswald',sans-serif; font-size:0.72rem; letter-spacing:3px;
  text-transform:uppercase; color:var(--amber); margin-bottom:1.5rem;
}
.perfil-card-top {
  display:flex; align-items:flex-end; gap:2rem; padding-bottom:0;
}
.perfil-avatar {
  width:96px; height:96px; border-radius:50%;
  border:3px solid var(--amber);
  background:var(--forest2);
  display:flex; align-items:center; justify-content:center;
  font-family:'Oswald',sans-serif; font-size:2rem; font-weight:600;
  color:white; overflow:hidden; flex-shrink:0;
  box-shadow:0 4px 24px rgba(0,0,0,0.5);
}
.perfil-avatar img { width:100%; height:100%; object-fit:cover; }
.perfil-ident { flex:1; }
.perfil-ident h1 {
  font-family:'Playfair Display',serif; font-size:2rem; color:#e8f5ee;
  font-weight:700; line-height:1.1; margin-bottom:0.3rem;
}
.perfil-ident .email {
  color:rgba(200,230,215,0.5); font-size:0.82rem; font-style:italic;
}
.perfil-tabs-bar {
  display:flex; gap:0; margin-top:2rem;
  border-bottom:none;
}
.ptab {
  font-family:'Oswald',sans-serif; font-size:0.72rem; letter-spacing:2px; text-transform:uppercase;
  color:rgba(200,230,215,0.5); padding:0.75rem 1.5rem;
  border:none; background:none; cursor:pointer; transition:color 0.2s, border-bottom 0.2s;
  border-bottom:2px solid transparent; position:relative; top:1px;
}
.ptab:hover { color:rgba(200,230,215,0.85); }
.ptab.active { color:var(--amber); border-bottom:2px solid var(--amber); }

/* ── BODY TABS ── */
.perfil-body { max-width:960px; margin:0 auto; padding:2.5rem 3rem 5rem; }
.ptab-pane { display:none; }
.ptab-pane.active { display:block; }

/* ── SECCIÓN GENÉRICA ── */
.pf-section { margin-bottom:2.5rem; }
.pf-section-title {
  font-family:'Oswald',sans-serif; font-size:0.72rem; letter-spacing:3px;
  text-transform:uppercase; color:var(--muted); margin-bottom:1rem;
  padding-bottom:0.5rem; border-bottom:1px solid var(--border);
}

/* ── NIVEL / RMBS ── */
.nivel-banda {
  background:var(--parchment); border:1px solid var(--border);
  padding:1.2rem 1.5rem; display:flex; align-items:center; gap:1.5rem;
  margin-bottom:1.5rem;
}
.nivel-icon { font-size:2rem; }
.nivel-info { flex:1; }
.nivel-nombre {
  font-family:'Playfair Display',serif; font-size:1.2rem; font-weight:700; margin-bottom:0.2rem;
}
.nivel-sub { font-size:0.82rem; color:var(--muted); font-style:italic; }
.nivel-rmbs {
  font-family:'Oswald',sans-serif; font-size:1.4rem; font-weight:600; color:var(--amber);
  text-align:right;
}
.nivel-rmbs small { display:block; font-size:0.65rem; letter-spacing:2px; text-transform:uppercase; color:var(--muted); }

/* ── STATS ── */
.stats-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:1rem; margin-bottom:1.5rem; }
.stat-box {
  background:var(--parchment); border:1px solid var(--border); padding:1.2rem 1rem; text-align:center;
}
.stat-box .sv { font-family:'Oswald',sans-serif; font-size:2rem; font-weight:600; color:var(--forest); }
.stat-box .sl { font-family:'Oswald',sans-serif; font-size:0.65rem; letter-spacing:2px; text-transform:uppercase; color:var(--muted); margin-top:0.2rem; }

/* ── RUTAS GUARDADAS ── */
.rutas-list { display:flex; flex-direction:column; gap:0.75rem; }
.ruta-item {
  background:var(--parchment); border:1px solid var(--border);
  padding:1rem 1.2rem; display:flex; align-items:center; gap:1.2rem;
  cursor:pointer; transition:transform 0.15s, box-shadow 0.15s; text-decoration:none; color:inherit;
}
.ruta-item:hover { transform:translateX(4px); box-shadow:0 4px 16px rgba(28,20,16,0.1); }
.ruta-badge {
  font-family:'Oswald',sans-serif; font-size:0.72rem; letter-spacing:2px; text-transform:uppercase;
  background:rgba(0,0,0,0.72); color:var(--amber);
  padding:0.25rem 0.6rem; border:1.5px solid var(--amber); border-radius:2px; flex-shrink:0;
}
.ruta-info { flex:1; }
.ruta-info strong { font-family:'Playfair Display',serif; font-size:1rem; display:block; }
.ruta-info small { color:var(--muted); font-size:0.78rem; font-style:italic; }
.ruta-arrow { color:var(--muted); font-size:1rem; }
.ruta-item-vacia {
  background:var(--parchment); border:1px dashed var(--border);
  padding:2rem; text-align:center; color:var(--muted); font-style:italic; font-size:0.9rem;
}

/* ── PERFIL VIAJERO ── */
.pref-grid { display:grid; grid-template-columns:repeat(2,1fr); gap:1rem; }
.pref-item { background:var(--parchment); border:1px solid var(--border); padding:1rem 1.2rem; }
.pref-label { font-family:'Oswald',sans-serif; font-size:0.65rem; letter-spacing:2px; text-transform:uppercase; color:var(--muted); margin-bottom:0.3rem; }
.pref-value { font-size:0.95rem; color:var(--ink); }
.pref-value.empty { color:var(--muted); font-style:italic; font-size:0.85rem; }
.intereses-tags { display:flex; flex-wrap:wrap; gap:0.4rem; margin-top:0.2rem; }
.interes-tag {
  font-family:'Oswald',sans-serif; font-size:0.68rem; letter-spacing:1.5px; text-transform:uppercase;
  background:var(--aged); color:var(--forest); padding:0.2rem 0.55rem; border:1px solid var(--border);
}

/* ── EDITAR PERFIL FORM ── */
.edit-form { background:var(--parchment); border:1px solid var(--border); padding:1.5rem; }
.form-group { margin-bottom:1.2rem; }
.form-group label {
  display:block; font-family:'Oswald',sans-serif; font-size:0.68rem;
  letter-spacing:2px; text-transform:uppercase; color:var(--muted); margin-bottom:0.4rem;
}
.form-group input,
.form-group select {
  width:100%; background:var(--cream); border:1px solid var(--border);
  padding:0.55rem 0.8rem; font-family:'Libre Baskerville',Georgia,serif; font-size:0.9rem;
  color:var(--ink); outline:none; transition:border-color 0.2s;
}
.form-group input:focus,
.form-group select:focus { border-color:var(--forest2); }
.form-row { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
.btn-guardar {
  background:var(--forest); color:#c8e6d4;
  font-family:'Oswald',sans-serif; font-size:0.75rem; letter-spacing:2px; text-transform:uppercase;
  padding:0.65rem 2rem; border:none; cursor:pointer; transition:background 0.2s;
  clip-path:polygon(6px 0%,100% 0%,calc(100% - 6px) 100%,0% 100%);
}
.btn-guardar:hover { background:var(--forest2); }
.form-ok { color:var(--forest2); font-size:0.85rem; margin-top:0.6rem; display:none; font-family:'Oswald',sans-serif; letter-spacing:1px; }

/* ── FAVORITOS RESUMEN ── */
.fav-list { display:flex; flex-direction:column; gap:0.5rem; }
.fav-item {
  background:var(--parchment); border:1px solid var(--border); padding:0.8rem 1.2rem;
  display:flex; align-items:center; gap:1rem; cursor:pointer; text-decoration:none; color:inherit;
  transition:background 0.15s;
}
.fav-item:hover { background:var(--aged); }
.fav-slug { font-family:'Oswald',sans-serif; font-size:0.7rem; letter-spacing:2px; text-transform:uppercase; color:var(--amber); min-width:60px; }
.fav-count { font-family:'Oswald',sans-serif; font-size:0.8rem; color:var(--muted); margin-left:auto; }

/* ── CERRAR SESIÓN ── */
.logout-btn {
  background:none; border:1px solid rgba(217,79,34,0.35); color:var(--rust);
  font-family:'Oswald',sans-serif; font-size:0.72rem; letter-spacing:2px; text-transform:uppercase;
  padding:0.55rem 1.5rem; cursor:pointer; transition:background 0.2s, color 0.2s;
  clip-path:polygon(5px 0%,100% 0%,calc(100% - 5px) 100%,0% 100%);
}
.logout-btn:hover { background:var(--rust); color:white; }

/* ── LOADING ── */
#perfil-loading {
  padding:5rem 2rem; text-align:center;
  font-family:'Oswald',sans-serif; font-size:0.8rem; letter-spacing:2px; text-transform:uppercase;
  color:var(--muted);
}
.spin {
  display:inline-block; width:22px; height:22px;
  border:2px solid var(--border); border-top-color:var(--forest);
  border-radius:50%; animation:spin 0.7s linear infinite; margin-right:0.7rem; vertical-align:middle;
}
@keyframes spin { to { transform:rotate(360deg); } }

/* ── ERROR ── */
#perfil-error {
  display:none; padding:3rem; text-align:center;
}
#perfil-error h2 { font-family:'Playfair Display',serif; color:var(--rust); margin-bottom:0.5rem; }
#perfil-error p { color:var(--muted); font-style:italic; }

/* ── RESPONSIVE ── */
@media(max-width:768px) {
  nav { padding:0 1.2rem; }
  .logo img { height:72px; }
  .perfil-hero { padding:2rem 1.2rem 0; }
  .perfil-body { padding:1.5rem 1.2rem 4rem; }
  .stats-grid { grid-template-columns:1fr 1fr; }
  .pref-grid { grid-template-columns:1fr; }
  .form-row { grid-template-columns:1fr; }
  .perfil-card-top { gap:1rem; }
  .perfil-avatar { width:72px; height:72px; font-size:1.5rem; }
  .perfil-ident h1 { font-size:1.5rem; }
  .ptab { padding:0.65rem 1rem; font-size:0.65rem; }
}
</style>
</head>
<body>

<nav>
  <div class="logo">
    <a href="/"><img src="/logo.png" alt="TrotaRoad"></a>
  </div>
  <div class="nav-actions">
    <button class="nav-back" onclick="history.back()">← Volver</button>
    <button class="logout-btn" onclick="cerrarSesion()">Cerrar sesión</button>
  </div>
</nav>

<div class="page-wrap">

  <!-- LOADING STATE -->
  <div id="perfil-loading">
    <span class="spin"></span>Cargando tu perfil…
  </div>

  <!-- ERROR STATE -->
  <div id="perfil-error">
    <h2>Sesión no válida</h2>
    <p>Inicia sesión para ver tu perfil de viajero.</p>
    <br>
    <button class="btn-guardar" onclick="location.href='/?login=1'" style="margin-top:1rem">Iniciar sesión</button>
  </div>

  <!-- PERFIL CONTENT (hidden until loaded) -->
  <div id="perfil-content" style="display:none">

    <!-- HERO -->
    <div class="perfil-hero">
      <div class="perfil-hero-inner">
        <div class="perfil-hero-kicker">TrotaRoad · Mi perfil</div>
        <div class="perfil-card-top">
          <div class="perfil-avatar" id="p-avatar">?</div>
          <div class="perfil-ident">
            <h1 id="p-nombre">Cargando…</h1>
            <span class="email" id="p-email"></span>
          </div>
        </div>
        <div class="perfil-tabs-bar">
          <button class="ptab active" data-tab="resumen">Resumen</button>
          <button class="ptab" data-tab="rutas">Mis rutas</button>
          <button class="ptab" data-tab="favoritos">Favoritos</button>
          <button class="ptab" data-tab="ajustes">Ajustes</button>
        </div>
      </div>
    </div>

    <div class="perfil-body">

      <!-- TAB RESUMEN -->
      <div class="ptab-pane active" id="tab-resumen">

        <div class="pf-section">
          <div class="nivel-banda">
            <div class="nivel-icon" id="p-nivel-icon">🧭</div>
            <div class="nivel-info">
              <div class="nivel-nombre" id="p-nivel-nombre">Viajero</div>
              <div class="nivel-sub" id="p-miembro">Miembro desde —</div>
            </div>
            <div class="nivel-rmbs">
              <span id="p-rmbs">0</span>
              <small>Rumbos</small>
            </div>
          </div>
        </div>

        <div class="pf-section">
          <div class="pf-section-title">Tu actividad</div>
          <div class="stats-grid">
            <div class="stat-box">
              <div class="sv" id="st-paradas">0</div>
              <div class="sl">Paradas realizadas</div>
            </div>
            <div class="stat-box">
              <div class="sv" id="st-rutas">0</div>
              <div class="sl">Rutas activas</div>
            </div>
            <div class="stat-box">
              <div class="sv" id="st-horas">0h</div>
              <div class="sl">Horas en ruta</div>
            </div>
          </div>
        </div>

        <div class="pf-section">
          <div class="pf-section-title">Perfil viajero</div>
          <div class="pref-grid">
            <div class="pref-item">
              <div class="pref-label">Vehículo</div>
              <div class="pref-value" id="pv-vehiculo"><span class="empty">No indicado</span></div>
            </div>
            <div class="pref-item">
              <div class="pref-label">Tipo de viajero</div>
              <div class="pref-value" id="pv-viajero"><span class="empty">No indicado</span></div>
            </div>
            <div class="pref-item">
              <div class="pref-label">Precio restaurantes</div>
              <div class="pref-value" id="pv-rest"><span class="empty">No indicado</span></div>
            </div>
            <div class="pref-item">
              <div class="pref-label">Precio alojamiento</div>
              <div class="pref-value" id="pv-hab"><span class="empty">No indicado</span></div>
            </div>
            <div class="pref-item">
              <div class="pref-label">Km/día preferido</div>
              <div class="pref-value" id="pv-km"><span class="empty">No indicado</span></div>
            </div>
            <div class="pref-item">
              <div class="pref-label">Horario</div>
              <div class="pref-value" id="pv-madrugador"><span class="empty">No indicado</span></div>
            </div>
          </div>
          <div style="margin-top:0.75rem">
            <div class="pref-item">
              <div class="pref-label">Intereses</div>
              <div class="intereses-tags" id="pv-intereses"><span class="empty">No indicados</span></div>
            </div>
          </div>
        </div>

      </div><!-- /tab resumen -->

      <!-- TAB RUTAS -->
      <div class="ptab-pane" id="tab-rutas">
        <div class="pf-section">
          <div class="pf-section-title">Rutas guardadas</div>
          <div class="rutas-list" id="rutas-list">
            <div class="ruta-item-vacia">No tienes rutas guardadas aún. ¡Explora el catálogo y genera tu primer camino!</div>
          </div>
          <div style="margin-top:1.5rem">
            <button class="btn-guardar" onclick="location.href='/rutas'">Ver catálogo de rutas →</button>
          </div>
        </div>
      </div>

      <!-- TAB FAVORITOS -->
      <div class="ptab-pane" id="tab-favoritos">
        <div class="pf-section">
          <div class="pf-section-title">Paradas favoritas por ruta</div>
          <div class="fav-list" id="fav-list">
            <div class="ruta-item-vacia">Aún no tienes paradas marcadas como favoritas. ⭐</div>
          </div>
        </div>
      </div>

      <!-- TAB AJUSTES -->
      <div class="ptab-pane" id="tab-ajustes">
        <div class="pf-section">
          <div class="pf-section-title">Editar perfil</div>
          <div class="edit-form">
            <div class="form-group">
              <label>Nombre</label>
              <input type="text" id="f-nombre" placeholder="Tu nombre de viajero" maxlength="200">
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Vehículo principal</label>
                <select id="f-vehiculo">
                  <option value="">Sin especificar</option>
                  <option value="moto">Moto</option>
                  <option value="coche">Coche</option>
                  <option value="furgoneta">Furgoneta</option>
                  <option value="camper">Camper / Autocaravana</option>
                  <option value="bici">Bicicleta</option>
                  <option value="otro">Otro</option>
                </select>
              </div>
              <div class="form-group">
                <label>Tipo de viajero</label>
                <select id="f-viajero">
                  <option value="">Sin especificar</option>
                  <option value="solo">Solo</option>
                  <option value="pareja">En pareja</option>
                  <option value="familia">En familia</option>
                  <option value="grupo">En grupo</option>
                </select>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Precio restaurantes</label>
                <select id="f-precio-rest">
                  <option value="">Sin especificar</option>
                  <option value="bajo">Económico</option>
                  <option value="medio">Medio</option>
                  <option value="medio-alto">Medio-alto</option>
                  <option value="alto">Premium</option>
                </select>
              </div>
              <div class="form-group">
                <label>Precio alojamiento</label>
                <select id="f-precio-hab">
                  <option value="">Sin especificar</option>
                  <option value="bajo">Económico</option>
                  <option value="medio">Medio</option>
                  <option value="medio-alto">Medio-alto</option>
                  <option value="alto">Premium</option>
                </select>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Km/día preferido</label>
                <input type="number" id="f-km" placeholder="Ej: 200" min="50" max="800">
              </div>
              <div class="form-group">
                <label>Horario de viaje</label>
                <select id="f-madrugador">
                  <option value="">Sin especificar</option>
                  <option value="1">Madrugador (salgo temprano)</option>
                  <option value="0">Tranquilo (sin prisas)</option>
                </select>
              </div>
            </div>
            <button class="btn-guardar" onclick="guardarPerfil()">Guardar cambios</button>
            <div class="form-ok" id="form-ok">✓ Perfil actualizado correctamente</div>
          </div>
        </div>

        <div class="pf-section">
          <div class="pf-section-title">Cuenta</div>
          <p style="color:var(--muted);font-size:0.85rem;font-style:italic;margin-bottom:1.2rem">
            Al cerrar sesión deberás volver a iniciar sesión para acceder a tus rutas y favoritos guardados.
          </p>
          <button class="logout-btn" onclick="cerrarSesion()">Cerrar sesión</button>
        </div>
      </div>

    </div><!-- /perfil-body -->
  </div><!-- /perfil-content -->

</div><!-- /page-wrap -->

<script>
const SLUG_NOMBRES = {
  ni:   'N-I · Madrid — Burgos',
  n120: 'N-120 · Logroño — Vigo',
  n634: 'N-634 · San Sebastián — Ferrol',
  n525: 'N-525 · Zamora — Santiago',
  n540: 'N-540 · Lugo — Monforte de Lemos',
};

const NIVEL_ICONOS = ['','🧭','🚗','🗺️','🌍','⭐'];
const VEHICULO_LABELS = {moto:'Moto',coche:'Coche',furgoneta:'Furgoneta',camper:'Camper / Autocaravana',bici:'Bicicleta',otro:'Otro'};
const VIAJERO_LABELS  = {solo:'Solo',pareja:'En pareja',familia:'En familia',grupo:'En grupo'};
const PRECIO_LABELS   = {bajo:'Económico',medio:'Medio','medio-alto':'Medio-alto',alto:'Premium'};

let _token = '';
let _perfilData = null;

function getToken() {
  const s = localStorage.getItem('tr_session');
  if (!s || s === 'demo' || s === 'null' || s === 'undefined') return '';
  return s;
}

async function cargarPerfil() {
  _token = getToken();
  if (!_token) {
    document.getElementById('perfil-loading').style.display = 'none';
    document.getElementById('perfil-error').style.display = 'block';
    return;
  }

  try {
    const res = await fetch('/api/perfil.php?token=' + encodeURIComponent(_token), {
      headers: { Authorization: 'Bearer ' + _token }
    });
    const data = await res.json();
    if (!data.ok) throw new Error(data.error || 'Error');

    _perfilData = data;
    document.getElementById('perfil-loading').style.display = 'none';
    document.getElementById('perfil-content').style.display = 'block';
    renderPerfil(data);
  } catch(e) {
    document.getElementById('perfil-loading').style.display = 'none';
    document.getElementById('perfil-error').style.display = 'block';
  }
}

function renderPerfil(d) {
  const u = d.usuario;

  // Avatar
  const av = document.getElementById('p-avatar');
  if (u.foto_url) {
    av.innerHTML = `<img src="${u.foto_url}" alt="${u.nombre}">`;
  } else {
    av.textContent = (u.nombre || '?')[0].toUpperCase();
  }

  // Nombre / email
  document.getElementById('p-nombre').textContent = u.nombre || 'Viajero';
  document.getElementById('p-email').textContent = u.email || '';

  // Nivel
  const niv = Math.min(u.nivel || 1, 5);
  document.getElementById('p-nivel-icon').textContent  = NIVEL_ICONOS[niv] || '🧭';
  document.getElementById('p-nivel-nombre').textContent = u.nivel_nombre || 'Viajero';
  document.getElementById('p-miembro').textContent = u.miembro_desde
    ? 'Miembro desde ' + u.miembro_desde.replace('-', '/')
    : '';
  document.getElementById('p-rmbs').textContent = (u.rmbs || 0).toLocaleString('es-ES');

  // Stats
  document.getElementById('st-paradas').textContent = d.estadisticas.total_paradas || 0;
  document.getElementById('st-rutas').textContent   = d.estadisticas.rutas_activas || 0;
  document.getElementById('st-horas').textContent   = (d.estadisticas.horas_en_ruta || 0) + 'h';

  // Prefs
  setText('pv-vehiculo', VEHICULO_LABELS[u.tipo_vehiculo]);
  setText('pv-viajero',  VIAJERO_LABELS[u.tipo_viajero]);
  setText('pv-rest',     PRECIO_LABELS[u.rango_precio_rest]);
  setText('pv-hab',      PRECIO_LABELS[u.rango_precio_hab]);
  setText('pv-km',       u.km_dia_preferido ? u.km_dia_preferido + ' km/día' : null);
  setText('pv-madrugador', u.madrugador === true ? 'Madrugador' : u.madrugador === false ? 'Sin prisas' : null);

  // Intereses
  const intEl = document.getElementById('pv-intereses');
  if (u.intereses && u.intereses.length) {
    intEl.innerHTML = u.intereses.map(i =>
      `<span class="interes-tag">${i}</span>`
    ).join('');
  } else {
    intEl.innerHTML = '<span class="empty">No indicados</span>';
  }

  // Rutas guardadas
  const rutasList = document.getElementById('rutas-list');
  if (d.rutas_guardadas && d.rutas_guardadas.length) {
    rutasList.innerHTML = d.rutas_guardadas.map(r => {
      const nombre = SLUG_NOMBRES[r.slug_ruta] || r.slug_ruta.toUpperCase();
      const dias = r.num_dias ? r.num_dias + (r.num_dias === 1 ? ' día' : ' días') : '';
      const inv  = r.invertida ? ' · Invertida' : '';
      const cam  = r.tiene_camino ? ' · Camino generado' : '';
      return `
        <a class="ruta-item" href="/ruta/${r.slug_ruta}">
          <span class="ruta-badge">${r.slug_ruta.toUpperCase().replace('NI','N-I').replace('N','N-')}</span>
          <div class="ruta-info">
            <strong>${nombre}</strong>
            <small>${[dias+inv+cam].filter(Boolean).join(' ')}</small>
          </div>
          <span class="ruta-arrow">→</span>
        </a>`;
    }).join('');
  }

  // Favoritos
  const favList = document.getElementById('fav-list');
  if (d.favoritos_resumen && d.favoritos_resumen.length) {
    favList.innerHTML = d.favoritos_resumen.map(f => {
      const nombre = SLUG_NOMBRES[f.slug_ruta] || f.slug_ruta.toUpperCase();
      return `
        <a class="fav-item" href="/ruta/${f.slug_ruta}">
          <span class="fav-slug">${f.slug_ruta.toUpperCase()}</span>
          <span>${nombre.split('·')[1]?.trim() || nombre}</span>
          <span class="fav-count">⭐ ${f.total}</span>
        </a>`;
    }).join('');
  }

  // Rellenar form ajustes
  document.getElementById('f-nombre').value    = u.nombre || '';
  document.getElementById('f-vehiculo').value  = u.tipo_vehiculo || '';
  document.getElementById('f-viajero').value   = u.tipo_viajero || '';
  document.getElementById('f-precio-rest').value = u.rango_precio_rest || '';
  document.getElementById('f-precio-hab').value  = u.rango_precio_hab || '';
  document.getElementById('f-km').value        = u.km_dia_preferido || '';
  if (u.madrugador === true)  document.getElementById('f-madrugador').value = '1';
  else if (u.madrugador === false) document.getElementById('f-madrugador').value = '0';
}

function setText(id, val) {
  const el = document.getElementById(id);
  if (!el) return;
  if (val) {
    el.textContent = val;
    el.classList.remove('empty');
  } else {
    el.innerHTML = '<span class="empty">No indicado</span>';
  }
}

async function guardarPerfil() {
  if (!_token) return;
  const body = {
    nombre:           document.getElementById('f-nombre').value.trim(),
    tipo_vehiculo:    document.getElementById('f-vehiculo').value || null,
    tipo_viajero:     document.getElementById('f-viajero').value || null,
    rango_precio_rest:document.getElementById('f-precio-rest').value || null,
    rango_precio_hab: document.getElementById('f-precio-hab').value || null,
    km_dia_preferido: parseInt(document.getElementById('f-km').value) || null,
    madrugador:       document.getElementById('f-madrugador').value === '' ? null
                        : document.getElementById('f-madrugador').value === '1',
  };
  try {
    const res = await fetch('/api/perfil.php', {
      method:'POST',
      headers:{ Authorization: 'Bearer ' + _token, 'Content-Type':'application/json' },
      body: JSON.stringify(body)
    });
    const data = await res.json();
    if (data.ok) {
      const ok = document.getElementById('form-ok');
      ok.style.display = 'block';
      setTimeout(() => ok.style.display = 'none', 3000);
      // Recargar perfil para reflejar cambios en el resumen
      await cargarPerfil();
    }
  } catch(e) {}
}

function cerrarSesion() {
  if (!confirm('¿Cerrar sesión en TrotaRoad?')) return;
  localStorage.removeItem('tr_session');
  sessionStorage.clear();
  window.location.href = '/';
}

// ── TABS ──
document.querySelectorAll('.ptab').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.ptab').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.ptab-pane').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
  });
});

// Deep link: ?tab=rutas etc.
const urlTab = new URLSearchParams(location.search).get('tab');
if (urlTab) {
  const tabBtn = document.querySelector(`.ptab[data-tab="${urlTab}"]`);
  if (tabBtn) tabBtn.click();
}

cargarPerfil();
</script>
</body>
</html>
