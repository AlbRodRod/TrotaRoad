<?php http_response_code(404); ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TrotaRoad — Página no encontrada</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;1,400&family=Libre+Baskerville:ital@0;1&family=Oswald:wght@400;600&display=swap">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
:root {
  --ink:#0f1e18; --rust:#d94f22; --amber:#e8a030;
  --parchment:#f0f7f2; --aged:#ddeee5; --cream:#f5faf7;
  --forest:#1a4a32; --forest2:#2a6644; --muted:#5a7a68;
  --border:#a8c8b8;
}
body {
  font-family:'Libre Baskerville',Georgia,serif;
  background:var(--cream); color:var(--ink);
  min-height:100vh; display:flex; flex-direction:column;
  align-items:center; justify-content:center;
  padding:2rem;
  background-image:
    radial-gradient(ellipse at 20% 50%, rgba(26,74,50,0.04) 0%, transparent 60%),
    radial-gradient(ellipse at 80% 20%, rgba(200,148,58,0.06) 0%, transparent 50%);
}
.wrap {
  max-width:520px; width:100%; text-align:center;
}
.logo {
  font-family:'Playfair Display',serif; font-size:1.6rem; font-weight:700;
  color:var(--forest); letter-spacing:-0.02em; margin-bottom:2.5rem;
  text-decoration:none; display:inline-block;
}
.logo span { color:var(--rust); }
.code-block {
  background:var(--aged); border:1px solid var(--border);
  border-radius:6px; padding:1.5rem 2rem 1.8rem; margin-bottom:2rem;
  position:relative;
}
.code-block::before {
  content:'404';
  font-family:'Oswald',sans-serif; font-size:5rem; font-weight:600;
  color:rgba(26,74,50,0.07); position:absolute;
  top:50%; left:50%; transform:translate(-50%,-50%);
  letter-spacing:-4px; user-select:none;
}
.compass {
  font-size:3.5rem; display:block; margin-bottom:0.6rem; position:relative; z-index:1;
}
.code-block h1 {
  font-family:'Playfair Display',serif; font-size:1.4rem;
  margin-bottom:0.4rem; position:relative; z-index:1;
}
.code-block p {
  font-style:italic; color:var(--muted); font-size:0.9rem;
  line-height:1.65; position:relative; z-index:1;
}
.divider {
  width:40px; height:2px; background:var(--amber);
  margin:1.5rem auto; border-radius:2px;
}
.hint {
  font-family:'Oswald',sans-serif; font-size:0.68rem;
  letter-spacing:2px; text-transform:uppercase; color:var(--muted);
  margin-bottom:1.2rem;
}
.btns { display:flex; gap:0.8rem; justify-content:center; flex-wrap:wrap; }
.btn-primary {
  font-family:'Oswald',sans-serif; font-size:0.82rem; letter-spacing:1.5px;
  text-transform:uppercase; background:var(--forest); color:#c8e6d4;
  border:none; border-radius:4px; padding:0.7rem 1.4rem;
  cursor:pointer; text-decoration:none;
  transition:background 0.18s;
}
.btn-primary:hover { background:var(--forest2); }
.btn-secondary {
  font-family:'Oswald',sans-serif; font-size:0.82rem; letter-spacing:1.5px;
  text-transform:uppercase; background:none; color:var(--rust);
  border:1.5px solid var(--rust); border-radius:4px; padding:0.7rem 1.4rem;
  cursor:pointer; text-decoration:none;
  transition:background 0.18s, color 0.18s;
}
.btn-secondary:hover { background:var(--rust); color:white; }
footer {
  margin-top:3rem; font-family:'Oswald',sans-serif; font-size:0.62rem;
  letter-spacing:1.5px; text-transform:uppercase; color:var(--muted);
}
</style>
</head>
<body>
<div class="wrap">
  <a href="/" class="logo">Trota<span>Road</span></a>

  <div class="code-block">
    <span class="compass">🧭</span>
    <h1>Camino no encontrado</h1>
    <p>Esta página se ha perdido en algún cruce de carretera nacional.<br>
    Comprueba la URL o vuelve al inicio para retomar la ruta.</p>
  </div>

  <div class="divider"></div>
  <p class="hint">¿Qué quieres hacer ahora?</p>

  <div class="btns">
    <a href="/" class="btn-primary">← Inicio</a>
    <a href="/rutas" class="btn-secondary">Ver rutas</a>
  </div>

  <footer>TrotaRoad · Rutas por carreteras nacionales de España</footer>
</div>
</body>
</html>
