<?php
declare(strict_types=1);

function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

/* ---------- En-têtes de sécurité ---------- */
$nonce = base64_encode(random_bytes(16));
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce'; style-src 'nonce-$nonce'; "
     . "connect-src 'self'; img-src data:; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

/* ---------- Statut : index.php?ping=1 (aucun détail technique renvoyé) ---------- */
if (isset($_GET['ping'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    try {
        require __DIR__ . '/db.php';
        echo json_encode(['ok' => true, 'students' => (int)db()->query('SELECT COUNT(*) FROM students')->fetchColumn()]);
    } catch (Throwable $ex) {
        http_response_code(503);
        error_log($ex->getMessage());
        echo json_encode(['ok' => false]);
    }
    exit;
}

/* ---------- Parcours : modifiez les textes et liens ici ----------
   kind : bad = vulnérable · warn = sans protection · ok = sécurisé · info = analyse */
$activities = [
    ['id' => 'a1', 'num' => '01', 'title' => "Recherche d'étudiant", 'badge' => 'Sans protection', 'kind' => 'warn',
     'desc' => "Liste, saisie libre et accès rapide. Requête construite par concaténation.",
     'links' => [['Ouvrir', 'student.php', 'warn']]],
    ['id' => 'a2', 'num' => '02', 'title' => 'Identifier une injection', 'badge' => 'Vulnérable', 'kind' => 'bad',
     'desc' => "Voir comment une donnée devient de la syntaxe SQL et détourne la clause WHERE.",
     'links' => [['Ouvrir', 'student_vuln.php?id=1', 'bad']]],
    ['id' => 'a3', 'num' => '03', 'title' => 'Version corrigée', 'badge' => 'Sécurisé', 'kind' => 'ok',
     'desc' => "Validation de l'entier, requête préparée, valeur liée, statut 400.",
     'links' => [['Ouvrir', 'student_secure.php', 'ok']]],
    
    ['id' => 'a4', 'num' => '04', 'title' => 'Comparatif', 'badge' => 'Analyse', 'kind' => 'info',
     'desc' => "Une même entrée envoyée aux deux versions, résultats côte à côte.",
     'links' => [['Ouvrir', 'compare.php', 'info']]],

     ['id' => 'a5', 'num' => '05', 'title' => 'Authentification', 'badge' => 'Avant / après', 'kind' => 'bad',
     'desc' => "Contourner un login avec une injection, puis le corriger (requête préparée, password_verify).",
     'links' => [['Activité 4 – Login vulnérable', 'login_vuln.php', 'bad'],
                 ['Activité 4 – Login corrigé', 'login_secure.php', 'ok']]],
    ['id' => 'a6', 'num' => '06', 'title' => 'Injection UNION', 'badge' => 'Avant / après', 'kind' => 'bad',
     'desc' => "Extraire des données d'une autre table avec UNION SELECT, puis corriger avec une requête préparée.",
     'links' => [['Activité 5 – Union vulnérable', 'union_vuln.php', 'bad'],
                 ['Activité 5 – Union corrigé', 'union_secure.php', 'ok']]],
    ['id' => 'a7', 'num' => '07', 'title' => 'Injection fondée sur les erreurs', 'badge' => 'Avant / après', 'kind' => 'bad',
      'desc' => "Observer les détails techniques renvoyés par une exception PDO, puis les masquer côté client en gardant le journal serveur.",
      'links' => [['Activité 6 – Erreurs vulnérable', 'errors_vuln.php', 'bad'],
             ['Activité 6 – Erreurs corrigé', 'errors_secure.php', 'ok']]],
    
    ['id' => 'a8', 'num' => '08', 'title' => 'Blind SQLi booléenne', 'badge' => 'Avant / après', 'kind' => 'bad',
     'desc' => "Déduire une information vraie/faux sans voir aucune donnée ni erreur, en observant juste le message « trouvé / introuvable ».",
     'links' => [['Activité 7 – Blind booléenne vulnérable', 'blind_boolean_vuln.php', 'bad'],

     ['Activité 7 – Blind booléenne corrigé', 'blind_boolean_secure.php', 'ok']]], 
    ['id' => 'a9', 'num' => '09', 'title' => 'Blind SQLi temporelle', 'badge' => 'Avant / après', 'kind' => 'bad',
     'desc' => "Déduire une condition grâce au temps de réponse (SLEEP), sans aucune donnée ni message différent affiché.",
     'links' => [['Activité 8 – Blind temporelle vulnérable', 'blind_time_vuln.php', 'bad'],
                 ['Activité 8 – Blind temporelle corrigé', 'blind_time_secure.php', 'ok']]],
        ['id' => 'a10', 'num' => '10', 'title' => 'Injection dans ORDER BY', 'badge' => 'Avant / après', 'kind' => 'bad',
     'desc' => "Un nom de colonne ou une direction de tri ne peuvent pas être liés par PDO : seule une liste blanche les sécurise.",
     'links' => [['Activité 9 – ORDER BY vulnérable', 'order_by_vuln.php', 'bad'],
                 ['Activité 9 – ORDER BY corrigé', 'order_by_secure.php', 'ok']]],  

];


/* ---------- Console : fichier => libellé ---------- */
$targets = [
    'student.php'              => 'Activité 1 · Recherche (id)',
    'student_vuln.php'         => 'Activité 2 · Vulnérable (id)',
    'student_secure.php'       => 'Activité 3 · Corrigée (id)',
    'union_vuln.php'           => 'Activité 5 · Union vulnérable (category_id)',
    'union_secure.php'         => 'Activité 5 · Union corrigée (category_id)',
    'errors_vuln.php'          => 'Activité 6 · Erreurs vulnérable (name)',
    'errors_secure.php'        => 'Activité 6 · Erreurs corrigée (name)',
    'blind_boolean_vuln.php'   => 'Activité 7 · Blind vulnérable (q)',
    'blind_boolean_secure.php' => 'Activité 7 · Blind corrigée (q)',
    'blind_time_vuln.php'      => 'Activité 8 · Blind temporelle vulnérable (q)',
    'blind_time_secure.php'    => 'Activité 8 · Blind temporelle corrigée (q)',
    'order_by_vuln.php'   => 'Activité 9 · ORDER BY vulnérable (sort)',
    'order_by_secure.php' => 'Activité 9 · ORDER BY corrigée (sort+dir)',

];
$presets = [['1', 'valide'], ['1 OR 1=1', 'injection'], ['abc', 'texte'], ['0', 'hors plage']];
?>
<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="dark light">
  <title>TP3 · SQLi Lab</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%234f8cff' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 3l8 3v6c0 4.5-3.2 8.2-8 9-4.8-.8-8-4.5-8-9V6l8-3z'/%3E%3C/svg%3E">
  <style nonce="<?= $nonce ?>">
    :root{color-scheme:dark;--bg:#0b1020;--card:#121a2d;--line:#1f2a44;--fg:#e8ecf5;--muted:#8d99b5;
      --accent:#5b8cff;--ok:#22c55e;--warn:#f59e0b;--bad:#f43f5e;--info:#5b8cff;--mono:ui-monospace,Consolas,monospace}
    [data-theme="light"]{color-scheme:light;--bg:#f5f7fc;--card:#fff;--line:#e2e8f3;--fg:#0f1a2e;--muted:#5d6b87;
      --accent:#2f6df6;--ok:#16a34a;--warn:#d97706;--bad:#e11d48;--info:#2f6df6}
    *{box-sizing:border-box}
    body{margin:0;background:var(--bg);color:var(--fg);font:15px/1.6 system-ui,-apple-system,"Segoe UI",sans-serif;
      background-image:radial-gradient(900px 400px at 10% -10%,color-mix(in srgb,var(--accent) 18%,transparent),transparent 70%)}
    a{color:inherit;text-decoration:none}
    .wrap{max-width:1040px;margin:0 auto;padding:0 20px}
    .ico{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;flex:none}
    :focus-visible{outline:2px solid var(--accent);outline-offset:2px;border-radius:6px}

    /* Barre du haut */
    .top{position:sticky;top:0;z-index:10;backdrop-filter:blur(12px);background:color-mix(in srgb,var(--bg) 80%,transparent);border-bottom:1px solid var(--line)}
    .top .wrap{display:flex;align-items:center;justify-content:space-between;height:60px}
    .brand{display:flex;align-items:center;gap:10px;font-weight:700}
    .brand i{width:30px;height:30px;border-radius:9px;display:grid;place-items:center;color:#fff;background:linear-gradient(135deg,var(--accent),#22d3ee)}
    .tools{display:flex;align-items:center;gap:10px}
    .pill{display:flex;align-items:center;gap:8px;padding:5px 12px;border:1px solid var(--line);border-radius:99px;background:var(--card);font-size:13px;color:var(--muted)}
    .dot{width:8px;height:8px;border-radius:50%;background:var(--muted)}
    .pill.ok{color:var(--fg)} .pill.ok .dot{background:var(--ok);animation:pulse 2s infinite}
    .pill.ko .dot{background:var(--bad)}
    @keyframes pulse{0%{box-shadow:0 0 0 0 color-mix(in srgb,var(--ok) 50%,transparent)}80%,100%{box-shadow:0 0 0 7px transparent}}
    .iconbtn{width:36px;height:36px;display:grid;place-items:center;border:1px solid var(--line);border-radius:10px;background:var(--card);color:var(--fg);cursor:pointer}
    .iconbtn:hover{border-color:var(--accent);color:var(--accent)}
    [data-theme="dark"] .t-sun,[data-theme="light"] .t-moon{display:none}

    /* Introduction */
    .hero{padding:56px 0 26px}
    .eyebrow{font-size:12px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--accent)}
    h1{margin:10px 0 12px;font-size:clamp(30px,5vw,46px);line-height:1.1;letter-spacing:-.02em}
    .grad{background:linear-gradient(90deg,var(--accent),#22d3ee);-webkit-background-clip:text;background-clip:text;color:transparent}
    .lead{margin:0 0 22px;color:var(--muted);max-width:58ch;font-size:16.5px}
    .progress{display:flex;align-items:center;gap:12px;max-width:360px;font-size:13px;color:var(--muted)}
    .bar{flex:1;height:7px;border-radius:99px;background:var(--line);overflow:hidden}
    .bar i{display:block;width:0;height:100%;background:linear-gradient(90deg,var(--accent),#22d3ee);transition:width .5s}

    /* Cartes */
    .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:16px;padding:10px 0 30px}
    .card{--c:var(--accent);position:relative;display:flex;flex-direction:column;gap:12px;padding:20px;border:1px solid var(--line);
      border-radius:16px;background:var(--card);overflow:hidden;transition:transform .2s,border-color .2s}
    .card.bad{--c:var(--bad)} .card.warn{--c:var(--warn)} .card.ok{--c:var(--ok)} .card.info{--c:var(--info)}
    .card::before{content:"";position:absolute;inset:0 0 auto 0;height:3px;background:var(--c)}
    .card::after{content:"";position:absolute;inset:0;opacity:0;pointer-events:none;transition:opacity .25s;
      background:radial-gradient(220px circle at var(--mx,50%) var(--my,0),color-mix(in srgb,var(--c) 13%,transparent),transparent 65%)}
    .card:hover{transform:translateY(-3px);border-color:color-mix(in srgb,var(--c) 50%,var(--line))}
    .card:hover::after{opacity:1}
    .card.done{border-color:color-mix(in srgb,var(--ok) 45%,var(--line))}
    .head{display:flex;align-items:center;justify-content:space-between}
    .num{font:700 12px var(--mono);color:var(--muted);letter-spacing:.08em}
    .badge{font-size:12px;font-weight:600;padding:2px 10px;border-radius:99px;color:var(--c);background:color-mix(in srgb,var(--c) 14%,transparent)}
    .card h2{margin:0;font-size:18px;line-height:1.3}
    .card p{margin:0;color:var(--muted);font-size:14px;flex:1}
    .links{display:flex;flex-direction:column;gap:8px}
    .link{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 12px;border-radius:10px;font-weight:600;font-size:14px;
      border:1px solid var(--line);color:var(--fg);transition:.15s}
    .link .ico{width:15px;height:15px;transition:transform .2s;color:var(--l)}
    .link.bad{--l:var(--bad)} .link.warn{--l:var(--warn)} .link.ok{--l:var(--ok)} .link.info{--l:var(--info)}
    .link:hover{border-color:var(--l);background:color-mix(in srgb,var(--l) 8%,transparent)}
    .link:hover .ico{transform:translateX(3px)}
    .foot{display:flex;justify-content:flex-end}
    .done-btn{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:8px;border:1px solid var(--line);background:transparent;
      color:var(--muted);font:inherit;font-size:12.5px;cursor:pointer}
    .done-btn:hover{border-color:var(--ok);color:var(--ok)}
    .done-btn[aria-pressed="true"]{border-color:var(--ok);color:var(--ok);background:color-mix(in srgb,var(--ok) 12%,transparent)}
    .done-btn .ico{width:13px;height:13px}

    /* Console */
    .console{padding:22px;border:1px solid var(--line);border-radius:16px;background:var(--card);margin-bottom:34px}
    .console h2{margin:0 0 4px;font-size:18px}
    .console>p{margin:0 0 16px;color:var(--muted);font-size:14px}
    .row{display:flex;gap:10px;flex-wrap:wrap}
    select,input{padding:10px 12px;border-radius:10px;border:1px solid var(--line);background:var(--bg);color:var(--fg);font:inherit;font-size:14px}
    select{min-width:210px} input{flex:1;min-width:180px;font-family:var(--mono)}
    select:focus,input:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px color-mix(in srgb,var(--accent) 22%,transparent)}
    .btn{padding:10px 18px;border:0;border-radius:10px;font:inherit;font-weight:600;color:#fff;cursor:pointer;
      background:linear-gradient(135deg,var(--accent),#3aa8ff)}
    .btn:hover{filter:brightness(1.08)}
    .chips{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
    .chip{padding:4px 10px;border-radius:99px;border:1px solid var(--line);background:transparent;color:var(--fg);font:12.5px var(--mono);cursor:pointer}
    .chip:hover{border-color:var(--accent)} .chip small{color:var(--muted);font-family:system-ui}
    .req{margin-top:14px;padding:11px 14px;border-radius:10px;background:var(--bg);border:1px solid var(--line);font:13px var(--mono);color:var(--muted);overflow-x:auto;white-space:pre}
    .req b{color:var(--accent)}
    footer{padding:22px 0 40px;border-top:1px solid var(--line);color:var(--muted);font-size:13px}

    .rv{opacity:0;transform:translateY(14px);transition:opacity .55s,transform .55s}
    .rv.in{opacity:1;transform:none}
    @media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}.rv{opacity:1;transform:none}}
  </style>
</head>
<body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 4.5-3.2 8.2-8 9-4.8-.8-8-4.5-8-9V6l8-3z"/></symbol>
  <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
  <symbol id="i-check" viewBox="0 0 24 24"><path d="M5 12l5 5 9-10"/></symbol>
  <symbol id="i-moon" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/></symbol>
  <symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></symbol>
</svg>

<header class="top">
  <div class="wrap">
    <a class="brand" href="index.php"><i><svg class="ico"><use href="#i-shield"/></svg></i> SQLi Lab</a>
    <div class="tools">
      <div class="pill" id="status"><span class="dot"></span><span id="statusTxt">Vérification…</span></div>
      <button class="iconbtn" id="theme" type="button" aria-label="Changer de thème">
        <svg class="ico t-moon"><use href="#i-moon"/></svg><svg class="ico t-sun"><use href="#i-sun"/></svg>
      </button>
    </div>
  </div>
</header>

<main class="wrap">
  <section class="hero">
    <div class="eyebrow">TP3 · Injections SQL</div>
    <h1>Attaquer, comprendre,<br><span class="grad">corriger.</span></h1>
    <p class="lead">Un laboratoire local pour observer une injection SQL, puis la corriger avec PDO et les requêtes préparées.</p>
    <div class="progress" aria-live="polite"><span>Progression</span><div class="bar"><i id="barFill"></i></div><b id="barTxt">0 / <?= count($activities) ?></b></div>
  </section>

  <section class="grid" aria-label="Activités">
    <?php foreach ($activities as $a): ?>
      <article class="card rv <?= e($a['kind']) ?>" data-id="<?= e($a['id']) ?>">
        <div class="head"><span class="num"><?= e($a['num']) ?></span><span class="badge"><?= e($a['badge']) ?></span></div>
        <h2><?= e($a['title']) ?></h2>
        <p><?= e($a['desc']) ?></p>
        <div class="links">
          <?php foreach ($a['links'] as $l): ?>
            <a class="link <?= e($l[2]) ?>" href="<?= e($l[1]) ?>"><?= e($l[0]) ?> <svg class="ico"><use href="#i-arrow"/></svg></a>
          <?php endforeach; ?>
        </div>
        <div class="foot"><button class="done-btn" type="button" aria-pressed="false"><svg class="ico"><use href="#i-check"/></svg><span>Marquer terminé</span></button></div>
      </article>
    <?php endforeach; ?>
  </section>

  <section class="console rv" id="console">
    <h2>Console de test</h2>
    <p>Choisissez une page et une valeur pour <code>id</code>, puis exécutez.</p>
    <form id="cform" autocomplete="off">
      <div class="row">
        <select id="ctarget" aria-label="Cible">
          <?php foreach ($targets as $file => $label): ?><option value="<?= e($file) ?>"><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <input type="text" id="cid" value="1" spellcheck="false" maxlength="120" aria-label="Valeur de id">
        <button class="btn" type="submit">Exécuter</button>
      </div>
      <div class="chips">
        <?php foreach ($presets as $p): ?><button type="button" class="chip" data-v="<?= e($p[0]) ?>"><?= e($p[0]) ?> <small><?= e($p[1]) ?></small></button><?php endforeach; ?>
      </div>
    </form>
    <div class="req" id="req" aria-live="polite"></div>
  </section>
</main>

<footer><div class="wrap">Laboratoire local · données fictives · accès 127.0.0.1 · compte MySQL en lecture seule</div></footer>

<script nonce="<?= $nonce ?>">
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var store = {
    get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  };

  /* Thème */
  var root = document.documentElement;
  root.setAttribute('data-theme', store.get('tp3-theme') || (matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark'));
  $('#theme').addEventListener('click', function () {
    var t = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme', t); store.set('tp3-theme', t);
  });

  /* Apparition progressive */
  var rv = $$('.rv');
  rv.forEach(function (el, i) { el.style.transitionDelay = (i % 4) * 70 + 'ms'; });
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
    }, { threshold: .1 });
    rv.forEach(function (el) { io.observe(el); });
  } else { rv.forEach(function (el) { el.classList.add('in'); }); }

  /* Statut de la base */
  function ping() {
    var t = performance.now(), box = $('#status');
    fetch('index.php?ping=1', { cache: 'no-store' })
      .then(function (r) { if (!r.ok) throw 0; return r.json(); })
      .then(function (d) {
        box.className = 'pill ok';
        $('#statusTxt').textContent = 'Base connectée · ' + d.students + ' étudiants · ' + Math.max(1, Math.round(performance.now() - t)) + ' ms';
      })
      .catch(function () { box.className = 'pill ko'; $('#statusTxt').textContent = 'Base indisponible'; });
  }
  ping(); setInterval(ping, 8000);

  /* Progression (conservée dans ce navigateur) */
  var done = [], cards = $$('.card[data-id]');
  try { done = JSON.parse(store.get('tp3-done') || '[]'); } catch (e) { done = []; }
  function paint() {
    cards.forEach(function (c) {
      var on = done.indexOf(c.dataset.id) !== -1, b = $('.done-btn', c);
      c.classList.toggle('done', on);
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
      $('span', b).textContent = on ? 'Terminé' : 'Marquer terminé';
    });
    $('#barFill').style.width = (done.length / cards.length * 100) + '%';
    $('#barTxt').textContent = done.length + ' / ' + cards.length;
  }
  cards.forEach(function (c) {
    $('.done-btn', c).addEventListener('click', function () {
      var i = done.indexOf(c.dataset.id);
      if (i === -1) done.push(c.dataset.id); else done.splice(i, 1);
      store.set('tp3-done', JSON.stringify(done)); paint();
    });
    c.addEventListener('pointermove', function (e) {
      var r = c.getBoundingClientRect();
      c.style.setProperty('--mx', (e.clientX - r.left) + 'px');
      c.style.setProperty('--my', (e.clientY - r.top) + 'px');
    });
  });
  paint();

  /* Console */
  var target = $('#ctarget'), idIn = $('#cid'), req = $('#req');
  function update() {
    req.textContent = '';
    var m = document.createElement('b'); m.textContent = 'GET ';
    req.appendChild(m);
    req.appendChild(document.createTextNode('/' + target.value + '?id=' + encodeURIComponent(idIn.value) + ' HTTP/1.1'));
  }
  target.addEventListener('change', update);
  idIn.addEventListener('input', update);
  $$('.chip').forEach(function (b) {
    b.addEventListener('click', function () { idIn.value = b.dataset.v; update(); idIn.focus(); });
  });
  $('#cform').addEventListener('submit', function (e) {
    e.preventDefault();
    location.href = target.value + '?id=' + encodeURIComponent(idIn.value);
  });
  document.addEventListener('keydown', function (e) {
    var tag = (document.activeElement || {}).tagName;
    if (e.key === '/' && tag !== 'INPUT' && tag !== 'SELECT') { e.preventDefault(); $('#console').scrollIntoView({ behavior: 'smooth' }); idIn.focus(); idIn.select(); }
  });
  update();
})();
</script>
</body>
</html>