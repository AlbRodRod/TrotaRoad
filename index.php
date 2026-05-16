<?php
/**
 * TrotaRoad — Home · Portada dinámica desde BD
 */
define('DB_HOST', 'PMYSQL126.dns-servicio.com');
define('DB_NAME', '8542231_trotaroad');
define('DB_USER', 'trotaroad-adm');
define('DB_PASS', 'ViajarEsVivir*1971Vs');

?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TrotaRoad</title>
<link rel="icon" type="image/x-icon" href="/favicon.ico">
<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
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
  font-family: 'Libre Baskerville', Georgia, serif;
  background: var(--cream);
  color: var(--ink);
  background-image:
    url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='400' height='400'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.75' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='400' height='400' filter='url(%23n)' opacity='0.03'/%3E%3C/svg%3E");
}

/* ── NAV ── */
nav {
  background: transparent;
  padding: 0 2.5rem;
  display: flex; align-items: center; justify-content: space-between;
  height: 80px;
  position: fixed; top:0; left:0; right:0; z-index:1000;
  transition: background 0.3s, backdrop-filter 0.3s;
}
nav.nav-solid {
  background: rgba(10,24,16,0.88);
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  border-bottom: 1px solid rgba(255,255,255,0.07);
}
.logo img {
  height: 110px; width: auto;
  display: block;
  filter: drop-shadow(0 2px 18px rgba(0,0,0,0.75));
  transition: height 0.3s;
}
nav.nav-solid .logo img { height: 68px; }
.nav-btn {
  background: var(--rust); color: white;
  border:none; padding:0.55rem 1.4rem;
  font-family:'Oswald',sans-serif; font-size:0.75rem;
  letter-spacing:2px; text-transform:uppercase;
  cursor:pointer; transition:background 0.2s;
  clip-path: polygon(6px 0%, 100% 0%, calc(100% - 6px) 100%, 0% 100%);
}
.nav-btn:hover { background: #b83c18; }

/* ── NAV USER widget ── */
.nav-user {
  display:flex; align-items:center; gap:0.55rem;
  cursor:pointer; padding:0.3rem 0.7rem 0.3rem 0.3rem;
  border-radius:40px; border:1px solid rgba(255,255,255,0.12);
  transition:background 0.2s, border-color 0.2s;
}
.nav-user:hover { background:rgba(255,255,255,0.08); border-color:var(--amber); }
.nav-avatar-img {
  width:34px; height:34px; border-radius:50%;
  border:2px solid var(--amber);
  background:var(--forest2);
  display:flex; align-items:center; justify-content:center;
  font-family:'Oswald',sans-serif; font-size:0.8rem; font-weight:600;
  color:white; overflow:hidden; flex-shrink:0;
}
.nav-avatar-img img { width:100%; height:100%; object-fit:cover; }
.nav-user-name {
  font-family:'Oswald',sans-serif; font-size:0.72rem;
  letter-spacing:1.5px; text-transform:uppercase;
  color:rgba(255,255,255,0.88); white-space:nowrap;
}

/* ── SCREENS ── */
.screen { display:none; min-height:100vh; }
.screen.active { display:block; }
#screen-rutas { padding-top: 80px; }

/* ═══════════════════════════
   PANTALLA 1 — HOME
═══════════════════════════ */

/* Hero */
.hero {
  position:relative; overflow:hidden;
  height: 100vh; min-height: 600px;
  display:flex; flex-direction:column;
  justify-content:flex-end;
  padding: 0 0 4rem 0;
  text-align:center;
}
/* Placeholder visible mientras el vídeo no está listo */
.hero-video-placeholder {
  position:absolute; inset:0; z-index:0;
  background: linear-gradient(160deg, #071510 0%, #0d2518 40%, #1a3d28 70%, #0a1f14 100%);
  transition: opacity 1s ease;
}
.hero-video-placeholder.hidden { opacity:0; pointer-events:none; }

.hero-video {
  position:absolute; inset:0; z-index:0;
  width:100%; height:100%;
  object-fit:cover; object-position:center;
  filter: saturate(0.9) brightness(0.92);
  opacity:0; transition: opacity 0.5s ease;
}
.hero-video.visible { opacity:1; }
.hero-overlay {
  position:absolute; inset:0; z-index:1;
  background: linear-gradient(
    to bottom,
    rgba(5,20,12,0.45) 0%,
    rgba(5,20,12,0.30) 25%,
    rgba(5,20,12,0.55) 55%,
    rgba(5,20,12,0.88) 80%,
    rgba(5,20,12,0.97) 100%
  );
  backdrop-filter: blur(1px);
}
.hero-content {
  position:relative; z-index:2;
  padding: 0 2rem;
}
.hero-logo-wrap {
  margin-bottom: 1.8rem;
}
.hero-logo-wrap img { height: 240px; width:auto; filter: drop-shadow(0 4px 40px rgba(0,0,0,0.8)); }
nav.nav-home .logo { display: none; }
.hero-philosophy {
  font-family:'Playfair Display',serif; font-style:italic;
  font-size: clamp(1.3rem, 3vw, 2rem);
  color: white; line-height:1.4; margin-bottom:0.6rem;
  text-shadow: 0 2px 20px rgba(0,0,0,0.6);
}
.hero-philosophy em {
  color: var(--amber); font-style:normal;
}
.hero-tagline {
  font-family:'Oswald',sans-serif;
  letter-spacing:4px; text-transform:uppercase;
  color:rgba(255,255,255,0.5); font-size:0.7rem;
  margin:0 0 2.5rem; position:relative; z-index:1;
}
.hero-divider {
  display:flex; align-items:center; justify-content:center;
  gap:1rem; margin-bottom:2rem; position:relative; z-index:1;
}
.hero-divider span { color:var(--amber); opacity:0.5; font-size:1rem; }
.hero-divider::before, .hero-divider::after {
  content:''; flex:1; max-width:100px;
  height:1px; background:linear-gradient(90deg,transparent,rgba(255,255,255,0.3));
}
.hero-divider::after { background:linear-gradient(90deg,rgba(255,255,255,0.3),transparent); }
.hero-btns { display:flex; gap:1rem; justify-content:center; flex-wrap:wrap; position:relative; z-index:1; }
.hero-scroll {
  position:absolute; bottom:1.5rem; left:50%; transform:translateX(-50%);
  z-index:2; display:flex; flex-direction:column; align-items:center; gap:0.4rem;
  color:rgba(255,255,255,0.4); font-family:'Oswald',sans-serif;
  font-size:0.6rem; letter-spacing:3px; text-transform:uppercase;
  animation: bounce 2s infinite;
}
@keyframes bounce {
  0%,100% { transform:translateX(-50%) translateY(0); }
  50%      { transform:translateX(-50%) translateY(6px); }
}

.btn-adventure {
  background:var(--rust); color:var(--parchment);
  border:none; padding:1rem 2.5rem;
  font-family:'Oswald',sans-serif; font-size:0.9rem;
  letter-spacing:3px; text-transform:uppercase; cursor:pointer;
  transition:all 0.2s;
  clip-path:polygon(10px 0%,100% 0%,calc(100% - 10px) 100%,0% 100%);
}
.btn-adventure:hover { background:#9e3a1e; transform:translateY(-2px); }
.btn-ghost {
  background:transparent; color:var(--amber);
  border:1px solid rgba(200,148,58,0.4);
  padding:1rem 2.5rem;
  font-family:'Oswald',sans-serif; font-size:0.9rem;
  letter-spacing:3px; text-transform:uppercase; cursor:pointer;
  transition:all 0.2s;
}
.btn-ghost:hover { border-color:var(--amber); background:rgba(200,148,58,0.07); }

/* Road tape */
.road-tape {
  display:flex; align-items:center; overflow:hidden;
  background:var(--ink); height:44px;
}
.road-line {
  flex:1; height:3px;
  background:repeating-linear-gradient(90deg,
    var(--amber) 0, var(--amber) 30px,
    transparent 30px, transparent 50px);
}
.road-center {
  padding:0 1.5rem;
  font-family:'Oswald',sans-serif; font-size:0.7rem;
  letter-spacing:6px; text-transform:uppercase;
  color:rgba(200,148,58,0.5); white-space:nowrap;
}

/* Section header */
.section-hdr {
  padding:3rem 3rem 0.5rem;
  display:flex; align-items:baseline; justify-content:space-between;
}
.section-hdr h2 {
  font-family:'Playfair Display',serif; font-size:2rem; font-weight:700;
  color:var(--ink);
  display:flex; align-items:center; gap:0.8rem;
}
.section-hdr h2::after {
  content:''; display:inline-block; width:60px; height:2px;
  background:var(--rust); margin-left:0.5rem;
}
.section-hdr a {
  font-family:'Oswald',sans-serif; font-size:0.75rem;
  letter-spacing:2px; text-transform:uppercase; color:var(--rust);
  text-decoration:none;
}
.section-intro {
  padding:0.5rem 3rem 2rem;
  font-style:italic; color:var(--muted); font-size:0.9rem;
}

/* Route cards */
.routes-grid {
  display:grid;
  grid-template-columns:repeat(auto-fill,minmax(320px,1fr));
  gap:2rem; padding:0 3rem 4rem;
}
.route-card {
  background:var(--parchment);
  border:1px solid var(--border);
  cursor:pointer; transition:transform 0.25s, box-shadow 0.25s;
  position:relative; overflow:hidden;
}
.route-card::before {
  content:''; position:absolute; inset:0;
  background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='200' height='200'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4'/%3E%3C/filter%3E%3Crect width='200' height='200' filter='url(%23n)' opacity='0.04'/%3E%3C/svg%3E");
  pointer-events:none; z-index:1;
}
.route-card:hover { transform:translateY(-4px) rotate(-0.3deg); box-shadow:0 16px 40px rgba(28,20,16,0.18); }
.route-card-map {
  height:220px; position:relative; overflow:hidden;
  background-size:cover; background-position:center;
  transition: transform 0.4s ease;
}
.route-card:hover .route-card-map { transform: scale(1.04); }
.route-card-map::after {
  content:''; position:absolute; inset:0;
  background: linear-gradient(to bottom, rgba(0,0,0,0.1) 0%, rgba(0,0,0,0.55) 100%);
}
.route-card-map svg { position:absolute; inset:0; width:100%; height:100%; }

/* ── Card photo slider ── */
.card-slider { position:absolute; inset:0; }
.card-slide {
  position:absolute; inset:0;
  background-size:cover; background-position:center;
  opacity:0; transition:opacity 0.9s ease;
}
.card-slide.active { opacity:1; }
.card-dots {
  position:absolute; bottom:10px; left:50%; transform:translateX(-50%);
  display:flex; gap:5px; z-index:4;
}
.card-dot {
  width:5px; height:5px; border-radius:50%;
  background:rgba(255,255,255,0.4); cursor:pointer;
  transition:background 0.3s, transform 0.2s;
  border:1px solid rgba(255,255,255,0.15);
}
.card-dot.active { background:rgba(255,255,255,0.92); transform:scale(1.25); }
.route-national {
  position:absolute; top:14px; left:14px; z-index:3;
  background:rgba(0,0,0,0.72); color:var(--amber);
  font-family:'Oswald',sans-serif; font-weight:600;
  font-size:1rem; letter-spacing:1px;
  padding:0.3rem 0.8rem;
  border:2px solid var(--amber);
  backdrop-filter:blur(4px);
}
.route-card-body { padding:1.4rem 1.4rem 1.2rem; position:relative; z-index:2; }
.route-card-body h3 {
  font-family:'Playfair Display',serif; font-size:1.3rem;
  margin-bottom:0.2rem;
}
.route-card-body .sub {
  font-style:italic; color:var(--muted); font-size:0.85rem;
  margin-bottom:1rem; display:block;
}
.route-meta {
  display:flex; gap:1.2rem;
  font-family:'Oswald',sans-serif; font-size:0.75rem;
  letter-spacing:1px; color:var(--muted); text-transform:uppercase;
  border-top:1px solid var(--border); padding-top:0.8rem; margin-top:0.5rem;
}
.route-coming {
  position:absolute; inset:0; z-index:10;
  background:rgba(244,234,216,0.85);
  display:flex; align-items:center; justify-content:center;
}
.route-coming span {
  font-family:'Oswald',sans-serif; letter-spacing:4px;
  text-transform:uppercase; font-size:0.75rem; color:var(--muted);
  border:1px solid var(--border); padding:0.4rem 1rem;
}

/* ── Free / Premium badges ── */
.route-access {
  position:absolute; top:14px; right:14px; z-index:3;
  font-family:'Oswald',sans-serif; font-size:0.65rem;
  letter-spacing:2px; text-transform:uppercase;
  padding:0.25rem 0.6rem; border-radius:2px;
}
.route-access.free {
  background:var(--forest); color:#a8e6c0; border:1px solid #2a6644;
}
.route-access.premium {
  background:var(--rust); color:white;
}
.route-access.premium::before { content:'🔒 '; font-size:0.6rem; }

/* ── Catálogo de rutas ── */
.catalog-page { max-width:1200px; margin:0 auto; padding:3rem 3rem 4rem; }
.catalog-page .catalog-header { margin-bottom:2rem; }
.catalog-page .catalog-header h1 {
  font-family:'Playfair Display',serif; font-size:2.2rem;
  color:var(--ink); margin-bottom:0.4rem;
}
.catalog-page .catalog-header p {
  font-style:italic; color:var(--muted); font-size:0.95rem;
}
.catalog-filters {
  display:flex; gap:0.6rem; flex-wrap:wrap; margin-bottom:2rem;
}
.catalog-filter-btn {
  font-family:'Oswald',sans-serif; font-size:0.72rem; letter-spacing:1.5px;
  text-transform:uppercase; padding:0.45rem 1.1rem;
  border:1px solid var(--border); background:var(--parchment);
  color:var(--muted); cursor:pointer; border-radius:2px;
  transition:all 0.18s;
}
.catalog-filter-btn:hover { border-color:var(--forest); color:var(--forest); }
.catalog-filter-btn.active {
  background:var(--forest); color:#c8e6d4; border-color:var(--forest);
}
/* Skeleton loading */
.route-card-skeleton {
  background:var(--parchment); border:1px solid var(--border);
  border-radius:4px; overflow:hidden;
}
.skel-img { height:220px; background:linear-gradient(90deg,#dde8e2 25%,#c8d8ce 50%,#dde8e2 75%); background-size:200% 100%; animation:skel-shimmer 1.5s infinite; }
.skel-body { padding:1.4rem; }
.skel-line { height:12px; border-radius:3px; margin-bottom:0.75rem; background:linear-gradient(90deg,#dde8e2 25%,#c8d8ce 50%,#dde8e2 75%); background-size:200% 100%; animation:skel-shimmer 1.5s infinite; }
.skel-line.w90 { width:90%; }
.skel-line.w70 { width:70%; }
.skel-line.w50 { width:50%; }
@keyframes skel-shimmer { 0%{background-position:200% 0} 100%{background-position:-200% 0} }
/* Error / empty */
.catalog-msg {
  grid-column:1/-1; text-align:center; padding:4rem 1rem;
  font-style:italic; color:var(--muted);
}
.catalog-msg strong { display:block; font-size:1.2rem; color:var(--ink); margin-bottom:0.5rem; font-style:normal; }

/* ── Sponsor badge ── */
.sponsor-badge {
  display:inline-flex; align-items:center; gap:0.3rem;
  background:#fffbe8; border:1px solid #e8c840;
  font-family:'Oswald',sans-serif; font-size:0.6rem;
  letter-spacing:1.5px; text-transform:uppercase;
  color:#8a7010; padding:0.1rem 0.4rem; border-radius:2px;
  margin-left:0.3rem;
}
.sponsor-badge::before { content:'★'; color:#e8c840; font-size:0.7rem; }

/* ── Login modal ── */
.login-overlay {
  position:fixed; inset:0; z-index:4000;
  background:rgba(5,15,10,0.88);
  backdrop-filter:blur(12px); -webkit-backdrop-filter:blur(12px);
  display:none; align-items:center; justify-content:center; padding:1rem;
}
.login-overlay.visible { display:flex; }
.login-box {
  background:var(--parchment);
  max-width:400px; width:100%; padding:2.5rem 2rem;
  position:relative;
  background-image:repeating-linear-gradient(transparent,transparent 27px,rgba(200,148,58,0.07) 27px,rgba(200,148,58,0.07) 28px);
}
.login-close {
  position:absolute; top:1rem; right:1rem;
  background:none; border:none; cursor:pointer;
  color:var(--muted); font-size:1rem; padding:0.2rem 0.5rem;
}
.login-logo { text-align:center; margin-bottom:1.2rem; }
.login-title {
  font-family:'Playfair Display',serif; font-size:1.6rem;
  font-style:italic; text-align:center; margin-bottom:0.3rem; color:var(--ink);
}
.login-sub { text-align:center; color:var(--muted); font-style:italic; font-size:0.85rem; margin-bottom:1.5rem; }
.login-google {
  width:100%; padding:0.75rem; margin-bottom:1rem;
  background:white; border:1px solid var(--border); cursor:pointer;
  font-family:'Oswald',sans-serif; font-size:0.8rem; letter-spacing:1.5px;
  text-transform:uppercase; display:flex; align-items:center; justify-content:center; gap:0.6rem;
  transition:background 0.15s;
}
.login-google:hover { background:var(--aged); }
.login-divider {
  display:flex; align-items:center; gap:0.8rem; margin-bottom:1rem;
  color:var(--muted); font-size:0.75rem;
}
.login-divider::before,.login-divider::after { content:''; flex:1; height:1px; background:var(--border); }
.login-input {
  width:100%; border:1px solid var(--border); padding:0.7rem 0.9rem;
  font-family:'Libre Baskerville',serif; font-size:0.88rem; margin-bottom:0.75rem;
  background:white; color:var(--ink);
}
.login-input:focus { outline:none; border-color:var(--amber); }
.login-submit {
  width:100%; background:var(--rust); color:white; border:none; padding:0.8rem;
  font-family:'Oswald',sans-serif; font-size:0.82rem; letter-spacing:2px;
  text-transform:uppercase; cursor:pointer; margin-bottom:1rem; transition:background 0.2s;
}
.login-submit:hover { background:#b83c18; }
.login-footer { text-align:center; font-size:0.78rem; color:var(--muted); }
.login-footer a { color:var(--rust); text-decoration:none; }

/* ── Manifiesto ── */
.manifesto {
  background: var(--dark);
  padding: 4rem 3rem;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 4rem;
  align-items: center;
}
.manifesto-quote {
  border-left: 4px solid var(--rust);
  padding-left: 2rem;
}
.manifesto-quote blockquote {
  font-family: 'Playfair Display', serif;
  font-size: 2rem; font-style: italic;
  color: white; line-height: 1.3;
  margin-bottom: 1rem;
}
.manifesto-quote blockquote em { color: var(--rust); font-style: normal; }
.manifesto-quote cite {
  font-family: 'Oswald', sans-serif; font-size: 0.7rem;
  letter-spacing: 3px; text-transform: uppercase;
  color: var(--muted); font-style: normal;
}
.manifesto-tagline {
  margin-top: 1.6rem;
  font-family: 'Playfair Display', serif;
  font-style: italic;
  font-size: 1.05rem;
  color: var(--amber);
  letter-spacing: 0.5px;
}
.manifesto-pillars {
  display: flex; flex-direction: column; gap: 1.5rem;
}
.pillar {
  display: flex; gap: 1.2rem; align-items: flex-start;
}
.pillar-icon {
  font-size: 1.6rem; flex-shrink: 0;
  width: 48px; height: 48px;
  background: rgba(255,255,255,0.04);
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
}
.pillar-text h4 {
  font-family: 'Oswald', sans-serif; font-size: 0.8rem;
  letter-spacing: 2px; text-transform: uppercase;
  color: var(--amber); margin-bottom: 0.3rem;
}
.pillar-text p {
  font-size: 0.9rem; color: #6a8a78; line-height: 1.65; font-style: italic;
}

/* ── Perfil de viajero ── */
.profile-strip {
  background:var(--forest); padding:1rem 2rem;
  display:flex; align-items:center; gap:1rem; flex-wrap:wrap;
  border-bottom:1px solid var(--border);
}
.profile-strip-lbl {
  font-family:'Oswald',sans-serif; font-size:0.7rem;
  letter-spacing:3px; text-transform:uppercase; color:var(--amber);
}
.profile-chips { display:flex; gap:0.5rem; flex-wrap:wrap; }
.profile-chip {
  display:flex; align-items:center; gap:0.4rem;
  padding:0.35rem 0.85rem; border-radius:20px; cursor:pointer;
  font-family:'Oswald',sans-serif; font-size:0.75rem; letter-spacing:1px;
  border:1.5px solid transparent; transition:all 0.2s;
  background:rgba(255,255,255,0.06); color:var(--aged);
}
.profile-chip:hover { border-color:var(--amber); color:var(--amber); }
.profile-chip.active { background:var(--amber); color:var(--dark); border-color:var(--amber); font-weight:700; }
.profile-chip .chip-icon { font-size:1rem; }
.profile-lbl-hint {
  margin-left:auto; font-size:0.72rem; color:var(--muted);
  font-style:italic;
}

/* ── Nav right ── */
.nav-right { display:flex; align-items:center; gap:0.75rem; margin-left:auto; }
.nav-btn-ghost {
  background:transparent; color:var(--aged);
  border:1px solid rgba(255,255,255,0.15); padding:0.45rem 0.9rem;
  font-family:'Oswald',sans-serif; font-size:0.72rem; letter-spacing:2px;
  text-transform:uppercase; cursor:pointer; border-radius:2px;
  transition:all 0.15s;
}
.nav-btn-ghost:hover { border-color:var(--amber); color:var(--amber); }

/* ════════════════════════════════════
   RESPONSIVE — TABLET (≤ 1024px)
════════════════════════════════════ */
@media (max-width: 1024px) {
  nav { padding: 0 1.5rem; }
  .routes-grid { grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); padding: 0 1.5rem 3rem; }
  .section-hdr { padding: 2rem 1.5rem 0.5rem; }
  .section-intro { padding: 0.5rem 1.5rem 1.5rem; }
}

/* ════════════════════════════════════
   RESPONSIVE — MÓVIL (≤ 768px)
════════════════════════════════════ */
@media (max-width: 768px) {
  /* Nav */
  nav {
    height: 56px;
    padding: 0 1rem;
  }
  .logo img { height: 72px; }
  nav.nav-solid .logo img { height: 46px; }
  .nav-btn { font-size: 0.65rem; padding: 0.4rem 0.8rem; }
  #screen-rutas { padding-top: 56px; }

  /* Hero */
  .hero { min-height: 100svh; padding-bottom: 2rem; }
  .hero-philosophy { font-size: clamp(1.1rem, 5vw, 1.6rem); }
  .hero-btns { flex-direction: column; align-items: center; gap: 0.75rem; }
  .btn-adventure, .btn-ghost { width: 220px; padding: 0.85rem 1.5rem; }
  .profile-strip { padding: 0.75rem 1rem; gap: 0.5rem; }
  .profile-lbl-hint { display: none; }
  .routes-grid { grid-template-columns: 1fr; padding: 0 1rem 2rem; gap: 1.25rem; }
  .section-hdr { padding: 1.5rem 1rem 0.5rem; }
  .section-intro { padding: 0.25rem 1rem 1rem; }
  .manifesto { grid-template-columns: 1fr; gap: 2rem; padding: 2rem 1.5rem; }
  .manifesto-quote blockquote { font-size: 1.4rem; }
}

/* ════════════════════════════════════
   RESPONSIVE — MÓVIL PEQUEÑO (≤ 380px)
════════════════════════════════════ */
@media (max-width: 380px) {
  .hero-philosophy { font-size: 1.1rem; }
}
</style>
<script>
// Mostrar home solo si la URL es raíz — evita flash en /ruta/xxx sin romper Leaflet
(function(){
  if (/^\/(index\.html)?$/.test(location.pathname)) {
    document.write('<style>#screen-home{display:block}</style>');
  }
})();
</script>
</head>
<body>

<!-- NAV -->
<nav id="main-nav" class="nav-home">
  <div class="logo">
    <a href="/" onclick="showScreen('home');return false">
      <img src="/logo.png" alt="TrotaRoad">
    </a>
  </div>
  <div class="nav-right">
    <button class="nav-btn" id="nav-entrar-btn" onclick="requireLogin()">Entrar</button>
    <div class="nav-user" id="nav-user" style="display:none">
      <div class="nav-avatar-img" id="nav-avatar" onclick="location.href='/perfil'" style="cursor:pointer">A</div>
      <span class="nav-user-name" id="nav-nombre-short" onclick="location.href='/perfil'" style="cursor:pointer">Yo</span>
      <button onclick="doLogout()" title="Cerrar sesión" style="background:none;border:none;color:rgba(255,255,255,0.4);cursor:pointer;font-size:0.75rem;padding:0.2rem 0.3rem;margin-left:0.1rem;transition:color 0.2s" onmouseover="this.style.color='rgba(255,255,255,0.8)'" onmouseout="this.style.color='rgba(255,255,255,0.4)'">✕</button>
    </div>
  </div>
</nav>

<!-- MODAL LOGIN / REGISTRO -->
<div class="login-overlay" id="login-modal" onclick="if(event.target===this)closeLoginModal()">
  <div class="login-box">
    <button class="login-close" onclick="closeLoginModal()">✕</button>
    <div class="login-logo"><img src="/logo.png" alt="TrotaRoad" style="height:56px"></div>

    <!-- ── Vista LOGIN ── -->
    <div id="view-login">
      <h2 class="login-title">Entra en TrotaRoad</h2>
      <p class="login-sub">Tu cuaderno de ruta te espera</p>

      <button class="login-google" onclick="loginWithGoogle()">
        <svg style="width:18px;height:18px;flex-shrink:0" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
        Continuar con Google
      </button>

      <div class="login-divider"><span>o con email</span></div>

      <input class="login-input" id="login-email" type="email" placeholder="correo@ejemplo.com" autocomplete="email">
      <input class="login-input" id="login-pass" type="password" placeholder="Contraseña" autocomplete="current-password">
      <div id="login-error" style="display:none;color:var(--rust);font-size:0.8rem;margin-bottom:0.6rem;text-align:center"></div>
      <button class="login-submit" id="login-submit-btn" onclick="doLogin()">Entrar</button>

      <div class="login-footer">
        ¿No tienes cuenta? <a href="#" onclick="showRegister();return false">Crear cuenta gratis</a>
      </div>
    </div>

    <!-- ── Vista REGISTRO ── -->
    <div id="view-register" style="display:none">
      <h2 class="login-title">Crear cuenta</h2>
      <p class="login-sub">Empieza a trotar — es gratis</p>

      <button class="login-google" onclick="loginWithGoogle()">
        <svg style="width:18px;height:18px;flex-shrink:0" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
        Registrarse con Google
      </button>

      <div class="login-divider"><span>o con email</span></div>

      <input class="login-input" id="reg-nombre" type="text" placeholder="Tu nombre" autocomplete="name">
      <input class="login-input" id="reg-email" type="email" placeholder="correo@ejemplo.com" autocomplete="email">
      <input class="login-input" id="reg-pass" type="password" placeholder="Contraseña (mín. 8 caracteres)" autocomplete="new-password">
      <input class="login-input" id="reg-pass2" type="password" placeholder="Repite la contraseña" autocomplete="new-password">
      <div id="reg-error" style="display:none;color:var(--rust);font-size:0.8rem;margin-bottom:0.6rem;text-align:center"></div>
      <button class="login-submit" id="reg-submit-btn" onclick="doRegister()">Crear cuenta</button>

      <div class="login-footer">
        ¿Ya tienes cuenta? <a href="#" onclick="showLogin();return false">Entrar</a>
      </div>
    </div>

  </div>
</div>

<!-- MODAL QUÉ ES TROTAROAD -->
<div class="login-overlay" id="quees-modal" onclick="if(event.target===this)closeQueEs()">
  <div class="login-box" style="max-width:520px;padding:2.5rem 2rem 2rem">
    <button class="login-close" onclick="closeQueEs()">✕</button>
    <div style="text-align:center;margin-bottom:1.5rem">
      <img src="/logo.png" alt="TrotaRoad" style="height:56px;margin-bottom:0.8rem">
      <h2 style="font-family:'Playfair Display',serif;font-size:1.6rem;font-style:italic;color:var(--ink)">Tu cuaderno de ruta digital</h2>
      <p style="font-style:italic;color:var(--muted);font-size:0.88rem;margin-top:0.3rem">Para quien tiene tiempo. Para quien va despacio.</p>
    </div>
    <div style="display:grid;gap:1rem">
      <div style="display:flex;gap:0.9rem;align-items:flex-start">
        <div style="font-size:1.5rem;flex-shrink:0;margin-top:0.1rem">🛣</div>
        <div>
          <strong style="font-family:'Oswald',sans-serif;letter-spacing:1px;font-size:0.82rem;text-transform:uppercase;color:var(--forest)">Rutas por carreteras nacionales</strong>
          <p style="font-size:0.84rem;color:var(--muted);margin-top:0.15rem">N-I, N-120, N-634… Cada ruta incluye trazado GPX real, paradas, dónde comer y dónde dormir.</p>
        </div>
      </div>
      <div style="display:flex;gap:0.9rem;align-items:flex-start">
        <div style="font-size:1.5rem;flex-shrink:0;margin-top:0.1rem">🗺</div>
        <div>
          <strong style="font-family:'Oswald',sans-serif;letter-spacing:1px;font-size:0.82rem;text-transform:uppercase;color:var(--forest)">Navegación con mapa real</strong>
          <p style="font-size:0.84rem;color:var(--muted);margin-top:0.15rem">El GPS te sitúa en el trazado de la ruta. Sin autopistas, sin atajos. Solo la nacional.</p>
        </div>
      </div>
      <div style="display:flex;gap:0.9rem;align-items:flex-start">
        <div style="font-size:1.5rem;flex-shrink:0;margin-top:0.1rem">🧭</div>
        <div>
          <strong style="font-family:'Oswald',sans-serif;letter-spacing:1px;font-size:0.82rem;text-transform:uppercase;color:var(--forest)">Sistema de Rumbos (RMBS)</strong>
          <p style="font-size:0.84rem;color:var(--muted);margin-top:0.15rem">Gana puntos por explorar, dejar notas y completar etapas. Sube de Curioso a TrotaRoad.</p>
        </div>
      </div>
      <div style="display:flex;gap:0.9rem;align-items:flex-start">
        <div style="font-size:1.5rem;flex-shrink:0;margin-top:0.1rem">📔</div>
        <div>
          <strong style="font-family:'Oswald',sans-serif;letter-spacing:1px;font-size:0.82rem;text-transform:uppercase;color:var(--forest)">Tu diario de viaje</strong>
          <p style="font-size:0.84rem;color:var(--muted);margin-top:0.15rem">Anota, fotografía, recuerda. Cada parada merece una historia. Tuya.</p>
        </div>
      </div>
      <div style="display:flex;gap:0.9rem;align-items:flex-start">
        <div style="font-size:1.5rem;flex-shrink:0;margin-top:0.1rem">👥</div>
        <div>
          <strong style="font-family:'Oswald',sans-serif;letter-spacing:1px;font-size:0.82rem;text-transform:uppercase;color:var(--forest)">Comunidad de trotamundos</strong>
          <p style="font-size:0.84rem;color:var(--muted);margin-top:0.15rem">Comparte rutas y descubre rincones que no aparecen en ninguna guía turística.</p>
        </div>
      </div>
    </div>
    <button class="login-submit" style="margin-top:1.5rem" onclick="closeQueEs();requireLogin()">Empezar a trotar</button>
  </div>
</div>

<!-- ══════════════════════════════════
     PANTALLA 1 — HOME
══════════════════════════════════ -->
<div class="screen" id="screen-home">

  <div class="hero">
    <!-- Placeholder instantáneo — visible mientras carga el vídeo -->
    <div class="hero-video-placeholder" id="hero-placeholder"></div>
    <!-- Vídeo: carga en background, aparece con fundido cuando está listo -->
    <video class="hero-video" id="hero-video" muted loop playsinline autoplay preload="auto">
      <source src="/hero_compressed.mp4" type="video/mp4">
    </video>
    <div class="hero-overlay"></div>

    <div class="hero-content">
      <div class="hero-logo-wrap">
        <img src="/logo.png" alt="TrotaRoad">
      </div>

      <p class="hero-philosophy">
        Lo importante es <em>el camino,</em><br>no el destino.
      </p>

      <p style="font-family:'Libre Baskerville',serif;font-style:italic;color:rgba(255,255,255,0.68);font-size:0.9rem;max-width:540px;margin:0.8rem auto 1.8rem;line-height:1.75;text-shadow:0 1px 10px rgba(0,0,0,0.5)">
        Guías <strong style="color:var(--amber);font-style:normal">GRATUITAS</strong> de viaje por carretera — qué visitar, dónde comer,
        dónde dormir y mucho más, del destino y del propio camino.
      </p>

      <div class="hero-divider"><span>✦</span></div>

      <div class="hero-btns">
        <button class="btn-adventure" onclick="location.href='/rutas.php'">Rutas</button>
        <a class="btn-adventure" href="/explorar.php" style="text-decoration:none;display:inline-flex;align-items:center;gap:.5rem;background:#1a5f8a;color:#e0f2fe"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg> Puntos de interés</a>
      </div>
    </div>

  </div>

  <div class="road-tape">
    <div class="road-line"></div>
    <div class="road-center">N-I · N-II · N-III · N-IV · N-V · N-VI</div>
    <div class="road-line"></div>
  </div>

  <div class="manifesto">
    <div class="manifesto-quote">
      <blockquote>
        Lo importante es<br><em>el camino,</em><br>no el destino.
      </blockquote>
      <cite>— La filosofía TrotaRoad</cite>
      <p class="manifesto-tagline">«&nbsp;No es el destino, sino el viaje&nbsp;»</p>
    </div>
    <div class="manifesto-pillars">
      <div class="pillar">
        <div class="pillar-icon">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--amber)" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h18M3 6h6M15 6h6M3 18h6M15 18h6"/><circle cx="9" cy="6" r="2" fill="var(--amber)" stroke="none"/><circle cx="15" cy="18" r="2" fill="var(--amber)" stroke="none"/></svg>
        </div>
        <div class="pillar-text">
          <h4>Conduce despacio</h4>
          <p>Las nacionales no son para llegar antes. Son para ver lo que la autopista esconde detrás del guardarraíl.</p>
        </div>
      </div>
      <div class="pillar">
        <div class="pillar-icon">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--amber)" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg>
        </div>
        <div class="pillar-text">
          <h4>Piérdete con criterio</h4>
          <p>Cada desvío de cinco kilómetros puede ser el mejor recuerdo del viaje. Te lo prometemos.</p>
        </div>
      </div>
      <div class="pillar">
        <div class="pillar-icon">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--amber)" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </div>
        <div class="pillar-text">
          <h4>El tiempo es el lujo</h4>
          <p>Si tienes prisa, coge la autovía. Si tienes tiempo de verdad, bienvenido a TrotaRoad.</p>
        </div>
      </div>
      <div class="pillar">
        <div class="pillar-icon">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--amber)" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="2" x2="12" y2="12"/><line x1="12" y1="12" x2="17" y2="9"/><circle cx="12" cy="12" r="2" fill="var(--amber)" stroke="none"/></svg>
        </div>
        <div class="pillar-text">
          <h4>España tiene más capas</h4>
          <p>Debajo del asfalto hay décadas de historia, personas y paisajes que esperan ser redescubiertos.</p>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- ══════════════════════════════════
     PANTALLA: CATÁLOGO DE RUTAS
══════════════════════════════════ -->
<div class="screen" id="screen-rutas">
  <div class="catalog-page">

    <div class="catalog-header">
      <h1>Rutas disponibles</h1>
      <p>Cuadernos de viaje por las carreteras nacionales de España</p>
    </div>

    <div class="catalog-filters" id="catalog-filters">
      <button class="catalog-filter-btn active" onclick="filterRutas('todas',this)">Todas</button>
      <button class="catalog-filter-btn" onclick="filterRutas('gratuita',this)">Gratuitas</button>
      <button class="catalog-filter-btn" onclick="filterRutas('premium',this)">Premium</button>
    </div>

    <div class="routes-grid" id="rutas-grid">
      <!-- Se rellena con JS al entrar en la pantalla -->
    </div>

  </div>
</div>


<script>
// ═══════════════════════════════════════════════════
// NAV scroll handler
// ═══════════════════════════════════════════════════
window.addEventListener('scroll', () => {
  _setNavSolid(window.scrollY > 60);
});

function _setNavSolid(solid) {
  const nav = document.getElementById('main-nav');
  if (!nav) return;
  if (solid) {
    nav.classList.add('nav-solid');
    nav.classList.remove('nav-home');
  } else {
    nav.classList.remove('nav-solid');
    nav.classList.add('nav-home');
  }
}

// ═══════════════════════════════════════════════════
// PANTALLAS
// ═══════════════════════════════════════════════════
function showScreen(name) {
  // Rutas: página independiente, siempre redirigir
  if (name === 'rutas') { window.location.href = '/rutas'; return; }
  // Ruta: página independiente
  if (name === 'ruta')  { window.location.href = '/ruta/' + (arguments[1] || 'ni'); return; }
  // home: scroll arriba
  document.querySelectorAll('.screen').forEach(s => s.classList.remove('active'));
  const el = document.getElementById('screen-' + name);
  if (el) el.classList.add('active');
  _setNavSolid(name !== 'home');
}

// ── Sliders de fotos en tarjetas de ruta ────────────
function initCardSliders() {
  document.querySelectorAll('.card-slider').forEach(slider => {
    const slides = slider.querySelectorAll('.card-slide');
    const dots   = slider.querySelectorAll('.card-dot');
    if (slides.length <= 1) return;
    let idx = 0;

    function goTo(n) {
      slides[idx].classList.remove('active');
      dots[idx]?.classList.remove('active');
      idx = (n + slides.length) % slides.length;
      slides[idx].classList.add('active');
      dots[idx]?.classList.add('active');
    }

    // Avance automático
    let timer = setInterval(() => goTo(idx + 1), 4200);

    // Click en puntos
    dots.forEach((d, i) => d.addEventListener('click', e => {
      e.stopPropagation();
      clearInterval(timer);
      goTo(i);
      timer = setInterval(() => goTo(idx + 1), 4200);
    }));
  });
}

// ═══════════════════════════════════════════════════
// PERFIL DE VIAJERO
// ═══════════════════════════════════════════════════
const PROFILE_HINTS = {
  todos:       'Las rutas se adaptan a tus intereses',
  monumental:  '🏛 Modo Monumental — priorizamos castillos, catedrales e historia viva',
  naturaleza:  '🌿 Modo Naturaleza — miradores, rutas de senderismo y paisajes únicos primero',
  gastronauta: '🍽 Modo Gastronauta — restaurantes Michelin, Repsol, bodegas y mercados',
  motorista:   '🚗 Modo Motorista — curvas con encanto, museos del motor y bares de carretera míticos',
};

function setProfile(p) {
  document.querySelectorAll('.profile-chip').forEach(c => {
    c.classList.toggle('active', c.dataset.p === p);
  });
  const hint = document.getElementById('profile-hint');
  if (hint) hint.textContent = PROFILE_HINTS[p] || '';
}

// ═══════════════════════════════════════════════════
// CATÁLOGO DE RUTAS — carga desde backend
// ═══════════════════════════════════════════════════
let _rutasLoaded = false;
let _rutasData   = [];
let _rutasFiltro = 'todas';

function loadRutas(force) {
  if (_rutasLoaded && !force) { renderRutas(_rutasData, _rutasFiltro); return; }
  const grid = document.getElementById('rutas-grid');
  if (!grid) return;
  grid.innerHTML = [1,2,3,4].map(() => `
    <div class="route-card-skeleton">
      <div class="skel-img"></div>
      <div class="skel-body">
        <div class="skel-line w70"></div>
        <div class="skel-line w90"></div>
        <div class="skel-line w50"></div>
      </div>
    </div>`).join('');

  fetch('/api/rutas.php')
    .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
    .then(d => {
      if (!d.ok) throw new Error(d.error || 'Error del servidor');
      _rutasLoaded = true;
      _rutasData   = d.data;
      renderRutas(d.data, _rutasFiltro);
    })
    .catch(err => {
      console.warn('API rutas no disponible:', err.message);
      grid.innerHTML = `<div class="catalog-msg"><strong>Sin conexión</strong>No se pudieron cargar las rutas.</div>`;
    });
}

function renderRutas(rutas, filtro) {
  filtro = filtro || 'todas';
  const grid = document.getElementById('rutas-grid');
  if (!grid) return;

  const lista = rutas.filter(r => {
    if (filtro === 'gratuita') return parseFloat(r.precio) === 0;
    if (filtro === 'premium')  return parseFloat(r.precio) > 0;
    return true;
  });

  if (!lista.length) {
    grid.innerHTML = `<div class="catalog-msg"><strong>Sin rutas</strong>No hay rutas con el filtro seleccionado.</div>`;
    return;
  }

  grid.innerHTML = lista.map(r => {
    const gratuita  = parseFloat(r.precio) === 0;
    const accBadge  = gratuita
      ? `<div class="route-access free">Gratuita</div>`
      : `<div class="route-access premium">${parseFloat(r.precio).toFixed(2).replace('.',',')} €</div>`;
    const diasLabel = r.dias_min === r.dias_max
      ? `${r.dias_min} día${r.dias_min > 1 ? 's' : ''}`
      : `${r.dias_min}–${r.dias_max} días`;
    const carretera = r.carretera.replace('-','·');
    const onclick   = gratuita
      ? `location.href='/ruta/${r.slug}'`
      : `alert('Ruta premium — próximamente disponible')`;
    const imgs = (r.imagenes && r.imagenes.length) ? r.imagenes : (r.imagen_url ? [r.imagen_url] : []);
    const sliderHtml = imgs.length
      ? `<div class="card-slider" id="slider-cat-${r.slug}">
           ${imgs.map((u,i) => `<div class="card-slide ${i===0?'active':''}" style="background-image:url('${u}')"></div>`).join('')}
           ${imgs.length > 1 ? `<div class="card-dots">${imgs.map((_,i) => `<div class="card-dot ${i===0?'active':''}"></div>`).join('')}</div>` : ''}
         </div>`
      : `<div style="height:100%;background:var(--forest)"></div>`;

    return `
      <div class="route-card" onclick="${onclick}" data-slug="${r.slug}">
        <div class="route-card-map">${sliderHtml}
          <div class="route-national">${carretera}</div>
          ${accBadge}
        </div>
        <div class="route-card-body">
          <h3>${r.nombre}</h3>
          <span class="sub">${r.descripcion || ''}</span>
          <div class="route-meta">
            <span>${r.km} km</span>
            <span>·</span>
            <span>${r.num_paradas} paradas</span>
            <span>·</span>
            <span>${diasLabel}</span>
            ${!gratuita ? `<span>·</span><span style="color:var(--rust);font-weight:600">${parseFloat(r.precio).toFixed(2).replace('.',',')} €</span>` : ''}
          </div>
        </div>
      </div>`;
  }).join('');
  // Activar sliders en las tarjetas del catálogo
  initCardSliders();
}

function filterRutas(filtro, btn) {
  _rutasFiltro = filtro;
  document.querySelectorAll('.catalog-filter-btn').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
  renderRutas(_rutasData, filtro);
}

// ═══════════════════════════════════════════════════
// AUTH
// ═══════════════════════════════════════════════════
let _pendingRoute = null;
let _currentUser  = null;

// Limpiar sesiones demo antiguas
(function() {
  const raw = localStorage.getItem('tr_session');
  if (raw === 'demo' || raw === 'null' || raw === 'undefined') {
    localStorage.removeItem('tr_session');
  }
})();

let _loggedIn = (function() {
  const s = localStorage.getItem('tr_session');
  return !!s && s !== 'demo';
})();

function _fetchSession(token) {
  return fetch('/api/auth/session.php?token=' + encodeURIComponent(token), {
    headers: { 'Authorization': 'Bearer ' + token }
  }).then(r => r.json());
}

function _applyLoggedOutUI() {
  const btnEntrar = document.getElementById('nav-entrar-btn');
  const navUser   = document.getElementById('nav-user');
  if (btnEntrar) btnEntrar.style.display = '';
  if (navUser)   navUser.style.display   = 'none';
  const banner = document.getElementById('banner-registro');
  if (banner) banner.style.display = 'flex';
}

async function doLogout() {
  const token = localStorage.getItem('tr_session');
  if (token) {
    try {
      await fetch('/api/auth/logout.php?token=' + encodeURIComponent(token), {
        method: 'POST',
        headers: { 'Authorization': 'Bearer ' + token }
      });
    } catch(e) {}
    localStorage.removeItem('tr_session');
  }
  _loggedIn = false;
  _currentUser = null;
  _applyLoggedOutUI();
}

// Leer sesión del localStorage al cargar
(function() {
  // ── 1. Leer parámetros de URL SIEMPRE (antes de cualquier return) ──
  const params      = new URLSearchParams(window.location.search);
  const token       = params.get('session');
  const ruta        = params.get('ruta');
  const loginForced = params.get('login');
  const errorCode   = params.get('error');

  // ── 2. Vuelta de OAuth: token en URL → guardar y redirigir ──
  if (token) {
    localStorage.setItem('tr_session', token);
    _loggedIn = true;
    const afterOAuthUrl = ruta ? '/ruta/' + ruta : '/';
    window.history.replaceState({}, '', afterOAuthUrl);
    _fetchSession(token).then(d => {
      if (d.ok) { _currentUser = d.user; _applyLoggedInUI(d.user); }
    }).catch(() => {});
    if (ruta) setTimeout(() => { location.href = '/ruta/' + ruta; }, 200);
    return; // token procesado
  }

  // ── 3. Error OAuth ──
  if (errorCode) {
    const errorMessages = {
      'google_not_configured': 'Google Login no está activado aún. Usa email y contraseña.',
      'google_denied':         'Acceso cancelado. Inténtalo de nuevo.',
      'token_exchange_failed': 'Error al conectar con Google. Inténtalo de nuevo.',
      'db_error':              'Error interno. Inténtalo en unos minutos.',
    };
    const msg = errorMessages[errorCode] || 'Error al iniciar sesión. Inténtalo de nuevo.';
    window.history.replaceState({}, '', '/');
    const openWithError = () => {
      document.getElementById('login-modal')?.classList.add('visible');
      const errEl = document.getElementById('login-error');
      if (errEl) { errEl.textContent = msg; errEl.style.display = 'block'; }
    };
    document.readyState === 'loading'
      ? document.addEventListener('DOMContentLoaded', openWithError)
      : openWithError();
  }

  // ── 4. Comprobar sesión en localStorage ──
  const session = localStorage.getItem('tr_session');

  // Sin sesión → aplicar UI de visitante
  if (!session || session === 'demo') {
    // Si viene con ?ruta= o ?login= → abrir modal de login
    if (loginForced || ruta) {
      _pendingRoute = ruta || null;
      window.history.replaceState({}, '', '/');
      const openModal = () => document.getElementById('login-modal')?.classList.add('visible');
      document.readyState === 'loading'
        ? document.addEventListener('DOMContentLoaded', openModal)
        : openModal();
    } else {
      document.addEventListener('DOMContentLoaded', () => { _applyLoggedOutUI(); });
    }
    return;
  }

  // Con sesión: ocultar "Entrar" mientras verificamos (evita flash)
  document.addEventListener('DOMContentLoaded', () => {
    const btnEntrar = document.getElementById('nav-entrar-btn');
    if (btnEntrar) btnEntrar.style.display = 'none';
  });

  _fetchSession(session).then(d => {
    if (d.ok) {
      _loggedIn = true;
      _currentUser = d.user;
      _applyLoggedInUI(d.user);
      const banner = document.getElementById('banner-registro');
      if (banner) banner.style.display = 'none';
      // Si venía con ?ruta= redirigir
      if (ruta) setTimeout(() => { location.href = '/ruta/' + ruta; }, 200);
    } else {
      localStorage.removeItem('tr_session');
      _loggedIn = false;
      _applyLoggedOutUI();
    }
  }).catch(() => { _applyLoggedOutUI(); });
})();

function _applyLoggedInUI(user) {
  const nombre = user?.nombre   || 'Viajero';
  const foto   = user?.foto_url || '';
  const first  = nombre.split(' ')[0];

  const btnEntrar = document.getElementById('nav-entrar-btn');
  const navUser   = document.getElementById('nav-user');
  const navAvatar = document.getElementById('nav-avatar');
  const navNombre = document.getElementById('nav-nombre-short');
  if (btnEntrar) btnEntrar.style.display = 'none';
  if (navUser)   navUser.style.display   = 'flex';
  if (navNombre) navNombre.textContent   = first;
  if (navAvatar) {
    if (foto) navAvatar.innerHTML = `<img src="${foto}" alt="${first}">`;
    else      navAvatar.textContent = first.charAt(0).toUpperCase();
  }
}

function requireLogin(routeSlug) {
  if (_loggedIn) {
    if (routeSlug) location.href = '/ruta/' + routeSlug;
    return;
  }
  _pendingRoute = routeSlug || null;
  document.getElementById('login-modal').classList.add('visible');
}

function closeLoginModal() {
  document.getElementById('login-modal').classList.remove('visible');
  const errEl = document.getElementById('login-error');
  if (errEl) errEl.style.display = 'none';
}

function openQueEs()  { document.getElementById('quees-modal').classList.add('visible'); }
function closeQueEs() { document.getElementById('quees-modal').classList.remove('visible'); }

function loginWithGoogle() {
  const pending = _pendingRoute ? `&ruta=${encodeURIComponent(_pendingRoute)}` : '';
  window.location.href = `/api/auth/google.php?redirect=/${pending}`;
}

async function doLogin() {
  const email = document.getElementById('login-email')?.value?.trim();
  const pass  = document.getElementById('login-pass')?.value;
  const errEl = document.getElementById('login-error');
  const btn   = document.getElementById('login-submit-btn');

  if (!email || !pass) { _loginError('Introduce email y contraseña'); return; }

  btn.textContent = 'Entrando…';
  btn.disabled = true;
  if (errEl) errEl.style.display = 'none';

  try {
    const res = await fetch('/api/auth/login.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email, password: pass })
    });
    const d = await res.json();
    if (d.ok) {
      localStorage.setItem('tr_session', d.token);
      _loggedIn = true;
      _currentUser = d.user;
      _applyLoggedInUI(d.user);
      closeLoginModal();
      if (_pendingRoute) { location.href = '/ruta/' + _pendingRoute; _pendingRoute = null; }
    } else {
      _loginError(d.error || 'Email o contraseña incorrectos');
    }
  } catch(e) {
    _loginError('Error de conexión. Inténtalo de nuevo.');
  } finally {
    btn.textContent = 'Entrar';
    btn.disabled = false;
  }
}

function _loginError(msg) {
  const el = document.getElementById('login-error');
  if (el) { el.textContent = msg; el.style.display = 'block'; }
}

function showRegister() {
  document.getElementById('view-login').style.display = 'none';
  document.getElementById('view-register').style.display = 'block';
  const errEl = document.getElementById('reg-error');
  if (errEl) errEl.style.display = 'none';
}

function showLogin() {
  document.getElementById('view-register').style.display = 'none';
  document.getElementById('view-login').style.display = 'block';
  const errEl = document.getElementById('login-error');
  if (errEl) errEl.style.display = 'none';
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
      if (_pendingRoute) { location.href = '/ruta/' + _pendingRoute; _pendingRoute = null; }
    } else { _regError(d.error || 'Error al crear la cuenta'); }
  } catch(e) { _regError('Error de conexión. Inténtalo de nuevo.'); }
  finally { btn.textContent = 'Crear cuenta'; btn.disabled = false; }
}

function _escHtml(str) {
  if (!str) return '';
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

// ═══════════════════════════════════════════════════
// DOMContentLoaded
// ═══════════════════════════════════════════════════
const TR_VERSION = 'v1.4';

document.addEventListener('DOMContentLoaded', () => {
  // Vídeo: cargar de forma diferida para no bloquear la página
  const v = document.getElementById('hero-video');
  const ph = document.getElementById('hero-placeholder');
  if (v) {
    const _showVideo = () => {
      if (v.classList.contains('visible')) return;
      v.classList.add('visible');
      if (ph) ph.classList.add('hidden');
    };
    // Si ya tiene datos suficientes (cargado de caché), mostrar inmediatamente
    if (v.readyState >= 3) { _showVideo(); }
    else {
      v.addEventListener('canplay', _showVideo, { once: true });
      // Fallback: tras 1.5s mostramos lo que haya (video ya en caché o parcial)
      setTimeout(() => { if (!v.classList.contains('visible')) _showVideo(); }, 1500);
    }
    v.play().catch(() => {});
  }
  // Nav: home por defecto
  _setNavSolid(false);
  // Sliders de fotos
  initCardSliders();
  // Si estamos en /rutas, cargar catálogo
  if (window.location.pathname === '/rutas') {
    const el = document.getElementById('screen-rutas');
    if (el) el.classList.add('active');
    loadRutas();
  }
});
</script>

<!-- ── FOOTER LEGAL ─────────────────────────────────────────────── -->
<footer style="background:#060e09;border-top:3px solid rgba(200,148,58,0.35);padding:2.5rem 3rem 1.5rem;margin-top:auto">
  <div style="max-width:960px;margin:0 auto">

    <!-- Logo + descripción -->
    <div style="display:flex;flex-wrap:wrap;gap:2rem;margin-bottom:2rem;align-items:flex-start">
      <div style="flex:1;min-width:220px">
        <a href="/" style="display:inline-block;margin-bottom:0.7rem">
          <img src="/logo.png" alt="TrotaRoad" style="height:104px;width:auto;filter:brightness(0.85)">
        </a>
        <p style="font-family:'Libre Baskerville',serif;font-size:0.83rem;color:#5a7a68;line-height:1.7;font-style:italic;max-width:280px">El cuaderno de viaje digital para recorrer el mundo a través de las carreteras y caminos convencionales, recuperar el alma del viajero de siempre y volver a la vida muchos lugares increíbles y muchas veces olvidados.</p>
      </div>

      <!-- Links legales -->
      <div style="flex:1;min-width:180px">
        <p style="font-family:'Oswald',sans-serif;font-size:0.62rem;letter-spacing:2px;text-transform:uppercase;color:#3a5a48;margin-bottom:0.75rem">Legal</p>
        <div style="display:flex;flex-direction:column;gap:0.45rem">
          <a href="/legal/aviso-legal" style="font-size:0.8rem;color:#5a7a68;text-decoration:none;transition:color 0.2s" onmouseover="this.style.color='#a8c8b8'" onmouseout="this.style.color='#5a7a68'">Aviso legal</a>
          <a href="/legal/privacidad" style="font-size:0.8rem;color:#5a7a68;text-decoration:none" onmouseover="this.style.color='#a8c8b8'" onmouseout="this.style.color='#5a7a68'">Política de privacidad</a>
          <a href="/legal/cookies" style="font-size:0.8rem;color:#5a7a68;text-decoration:none" onmouseover="this.style.color='#a8c8b8'" onmouseout="this.style.color='#5a7a68'">Política de cookies</a>
        </div>
      </div>

      <!-- Quiénes somos + contacto -->
      <div style="flex:1;min-width:180px">
        <p style="font-family:'Oswald',sans-serif;font-size:0.62rem;letter-spacing:2px;text-transform:uppercase;color:#3a5a48;margin-bottom:0.75rem">Sobre nosotros</p>
        <div style="display:flex;flex-direction:column;gap:0.45rem">
          <a href="/quienes-somos" style="font-size:0.8rem;color:#5a7a68;text-decoration:none" onmouseover="this.style.color='#a8c8b8'" onmouseout="this.style.color='#5a7a68'">Quiénes somos</a>
          <a href="/colaboradores" style="font-size:0.8rem;color:#5a7a68;text-decoration:none" onmouseover="this.style.color='#a8c8b8'" onmouseout="this.style.color='#5a7a68'">Colaboradores</a>
          <a href="mailto:hola@trotaroad.com" style="font-size:0.8rem;color:#5a7a68;text-decoration:none" onmouseover="this.style.color='#a8c8b8'" onmouseout="this.style.color='#5a7a68'">Contacto</a>
          <a href="/rutas" style="font-size:0.8rem;color:#5a7a68;text-decoration:none" onmouseover="this.style.color='#a8c8b8'" onmouseout="this.style.color='#5a7a68'">Ver todas las rutas</a>
        </div>
      </div>
    </div>

    <!-- Línea inferior -->
    <div style="border-top:1px solid rgba(255,255,255,0.05);padding-top:1rem;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:0.5rem">
      <p style="font-size:0.72rem;color:#2a4a36;font-family:'Oswald',sans-serif;letter-spacing:0.5px">
        © <span id="footer-year"></span> TrotaRoad · Todos los derechos reservados
      </p>
      <p style="font-size:0.68rem;color:#2a4a36;font-family:'Oswald',sans-serif;letter-spacing:1px" id="footer-version"></p>
    </div>

    <script>
      document.getElementById('footer-year').textContent = new Date().getFullYear();
      document.getElementById('footer-version').textContent = typeof TR_VERSION !== 'undefined' ? TR_VERSION : '';
    </script>
  </div>
</footer>
</body>
</html>
