<?php
/**
 * SQLi-Lab — page d'accueil et pages de scénarios.
 * Seuls le gabarit HTML et la feuille de style ont été repensés.
 */
$scenarios = [
    'auth' => [
        'title'       => 'Authentification',
        'description' => 'Étudier les risques liés aux requêtes SQL utilisées lors de la connexion.',
        'icon'        => '01',
        'entry'       => 'POST · username, password',
        'vuln'        => "SELECT id, username FROM users\nWHERE username = '{in}'\n  AND password = '…'",
        'fixed'       => "SELECT id, username, password_hash FROM users\nWHERE username = {in}\n-- puis password_verify() en PHP",
        'bound'       => ':username',
        'flaw'        => 'Le nom saisi est concaténé entre des apostrophes. Une apostrophe dans la saisie ferme la chaîne, et le reste de la ligne peut être mis en commentaire.',
        'fix'         => 'Requête préparée pour le nom, mot de passe haché avec password_hash() et vérifié avec password_verify(). La saisie ne peut plus modifier la condition.',
        'samples'     => ["' OR '1'='1' -- ", 'ahmed', "admin' OR '1'='1''"]
    ],
    'numeric' => [
        'title'       => 'Injection numérique',
        'description' => 'Comprendre les risques liés aux paramètres numériques.',
        'icon'        => '02',
        'entry'       => 'GET · id',
        'vuln'        => "SELECT * FROM students\nWHERE id = {in}",
        'fixed'       => "SELECT * FROM students\nWHERE id = {in}",
        'bound'       => ':id',
        'flaw'        => 'Aucune apostrophe à fermer : la valeur est insérée telle quelle, donc tout texte ajouté après le nombre est lu comme du SQL.',
        'fix'         => 'Validation avec FILTER_VALIDATE_INT, puis requête préparée avec PDO::PARAM_INT. Une valeur comme « 1 OR 1=1 » est rejetée avant d’atteindre MySQL.',
        'samples'     => ['1', '1 OR 1=1', 'abc']
    ],
    'union' => [
        'title'       => 'UNION',
        'description' => 'Étudier la combinaison de résultats provenant de requêtes SQL.',
        'icon'        => '03',
        'entry'       => 'GET · category_id',
        'vuln'        => "SELECT id, name, price FROM products\nWHERE category_id = {in}",
        'fixed'       => "SELECT id, name, price FROM products\nWHERE category_id = {in}",
        'bound'       => ':category_id',
        'flaw'        => 'UNION ajoute un second SELECT au premier, à condition que le nombre de colonnes corresponde. La page affiche alors des lignes qui ne viennent pas de la requête prévue.',
        'fix'         => 'Paramètre entier lié par PDO. La saisie reste une valeur et ne peut plus ouvrir un second SELECT. Un compte MySQL à droits restreints limite aussi les dégâts.',
        'samples'     => ['1', "-1 UNION SELECT 101, 'Produit fictif', 99.99","  -1 UNION SELECT id, username,0 FROM users","-1 UNION SELECT id, name, 0 FROM students"]
    ],
    'errors' => [
        'title'       => 'Erreurs SQL',
        'description' => 'Comprendre les informations révélées par les erreurs SQL.',
        'icon'        => '04',
        'entry'       => 'GET · name',
        'vuln'        => "SELECT * FROM products\nWHERE name = '{in}'",
        'fixed'       => "SELECT * FROM products\nWHERE name = {in}",
        'bound'       => ':name',
        'flaw'        => 'Le message d’exception PDO est renvoyé au navigateur : il peut révéler la requête, des noms de tables ou des chemins de fichiers.',
        'fix'         => 'Requête préparée, message générique côté client et détails écrits dans un journal serveur. Masquer l’erreur seule ne suffirait pas : la concaténation resterait.',
        'samples'     => ["'", 'laptop',"x' OR '1'='1","Ahmed' --"]
    ],
    'blind_boolean' => [
        'title'       => 'Blind booléenne',
        'description' => 'Observer les réponses conditionnelles de l’application.',
        'icon'        => '05',
        'entry'       => 'GET · id',
        'vuln'        => "SELECT id FROM products\nWHERE id = {in}",
        'fixed'       => "SELECT id FROM products\nWHERE id = {in}",
        'bound'       => ':id',
        'flaw'        => 'La page affiche seulement « trouvé » ou « introuvable ». Une condition vraie ou fausse ajoutée à la requête change ce message, ce qui suffit pour déduire une information.',
        'fix'         => 'Paramètre validé et lié. Une condition ajoutée n’est plus évaluée : la réponse ne dépend plus de la saisie que par sa valeur.',
        'samples'     => ['1', '1 AND 1=1', '1 AND 1=2','19 AND 1=1',"122222 OR (SELECT COUNT(*) FROM users)>4 --"]
    ],
    'blind_time' => [
        'title'       => 'Blind temporelle',
        'description' => 'Comparer les temps de réponse dans le laboratoire.',
        'icon'        => '06',
        'entry'       => 'GET · id',
        'vuln'        => "SELECT id FROM products\nWHERE id = {in}",
        'fixed'       => "SELECT id FROM products\nWHERE id = {in}",
        'bound'       => ':id',
        'flaw'        => 'La réponse est identique, mais une condition qui déclenche SLEEP(1) allonge la durée. Le temps de réponse devient le canal d’information.',
        'fix'         => 'Avec une requête préparée, SLEEP() n’est jamais exécuté : la durée reste stable quelle que soit la saisie. Répétez les mesures pour écarter le bruit réseau.',
        'samples'     => ['1', '1 AND SLEEP(1)','1 OR SLEEP(1)--','1 AND SLEEP(1)--','11111111111111 AND SLEEP(1)-- ','1111111 OR IF((SELECT COUNT(*) FROM users)>3,SLEEP(1),0)--']
    ],
    'order_by' => [
        'title'       => 'ORDER BY',
        'description' => 'Comprendre la sécurisation des éléments utilisés pour le tri.',
        'icon'        => '07',
        'entry'       => 'GET · sort',
        'vuln'        => "SELECT id, name, price FROM products\nORDER BY {in}",
        'fixed'       => "SELECT id, name, price FROM products\nORDER BY {in} ASC",
        'bound'       => 'liste blanche',
        'flaw'        => 'Un nom de colonne fait partie de la structure SQL. PDO ne peut pas le lier comme une valeur, donc il est souvent concaténé tel quel.',
        'fix'         => 'Liste blanche : seules les colonnes name et price sont acceptées, tout le reste revient à name. Le sens ASC ou DESC se choisit de la même façon.',
        'samples'     => ['name', 'price','(SELECT 1)','IF(1=1,name,price)','(CASE WHEN 1=2 THEN name ELSE price END)']
    ]
];

/* Niveau de difficulté pédagogique (1 à 3) — affiché sur le tableau de bord. */
$levels = [
    'auth' => 1, 'numeric' => 1,
    'union' => 2, 'errors' => 2, 'order_by' => 2,
    'blind_boolean' => 3, 'blind_time' => 3,
];
$levelNames = [1 => 'Débutant', 2 => 'Intermédiaire', 3 => 'Avancé'];

$selected = $_GET['scenario'] ?? '';
$isValid  = array_key_exists($selected, $scenarios);
$current  = $isValid ? $scenarios[$selected] : null;

$mode    = (($_GET['mode'] ?? '') === 'corrected') ? 'corrected' : 'vulnerable';
$prefill = (string)($_GET['input'] ?? '');

function escape($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Affiche un gabarit SQL avec coloration et repérage de l'emplacement de l'entrée. */
function renderQuery(string $template, string $slotHtml): string {
    $html = escape($template);
    $html = preg_replace('/\b(SELECT|FROM|WHERE|AND|ORDER BY|ASC|UNION)\b/', '<span class="kw">$1</span>', $html);
    return str_replace('{in}', $slotHtml, $html);
}
?>
<?php
/* Navigation (précédent / suivant), point d'entrée, icônes. */
$keys    = array_keys($scenarios);
$total   = count($keys);
$pos     = $isValid ? array_search($selected, $keys, true) : false;
$prevKey = ($pos !== false && $pos > 0) ? $keys[$pos - 1] : null;
$nextKey = ($pos !== false && $pos < $total - 1) ? $keys[$pos + 1] : null;
$entryParts = $isValid ? array_pad(preg_split('/\s*·\s*/u', $current['entry'], 2), 2, '') : ['', ''];

$iconPaths = [
    'auth'          => '<rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 018 0v3"/>',
    'numeric'       => '<path d="M5 9h14M5 15h14M10 4L8 20M16 4l-2 16"/>',
    'union'         => '<circle cx="9" cy="12" r="5"/><circle cx="15" cy="12" r="5"/>',
    'errors'        => '<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18h.01"/>',
    'blind_boolean' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    'blind_time'    => '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l3 2M9 2h6"/>',
    'order_by'      => '<path d="M7 4v16M7 20l-3-3M7 20l3-3M17 20V4M17 4l-3 3M17 4l3 3"/>',
];
function icon(array $paths, string $key, int $size = 22): string {
    return '<svg viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($paths[$key] ?? '') . '</svg>';
}
?>
<!DOCTYPE html>
<html lang="fr" data-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="SUEgRG9uZQ==">
    <meta name="description" content="Laboratoire pédagogique de sécurité des applications web">
    <meta name="color-scheme" content="light dark">
    <title><?= $isValid ? escape($current['title']) . ' · ' : '' ?>SQLi-Lab</title>

    <!-- Thème appliqué avant l'affichage (pas de flash). Sombre par défaut. -->
    <script>
        (function () {
            var t = 'dark';
            try {
                t = localStorage.getItem('sqlilab:theme') ||
                    (matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
            } catch (e) {}
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>

    <link rel="stylesheet" href="assets/style.css">

    <style>
        /* ==========================================================================
           SQLi-Lab — interface v3 : thèmes clair / sombre, tableau de bord dynamique.
           Complète assets/style.css (chargé avant). Rouge = vulnérable, vert = corrigé.
           ========================================================================== */

        :root {
            color-scheme: light;
            --paper: #f1f3fa;
            --surface: #ffffff;
            --surface-2: #f6f7fc;
            --field: #f7f8fd;
            --hover: #eef1ff;
            --ink: #0e1730;
            --muted: #5b6987;
            --line: #e1e6f3;
            --line-strong: #cbd4e9;

            --brand: #4a5df2;
            --brand-dark: #3846d0;
            --brand-soft: #e8ebff;
            --grad: linear-gradient(135deg, #5b6dff, #22b8f0);
            --grad-btn: linear-gradient(135deg, #4557ee, #1d93d8);

            --bad: #d3314a;
            --bad-soft: #fdecef;
            --bad-line: #f5c1c9;
            --good: #0a8766;
            --good-soft: #e2f6ee;
            --good-line: #b1e1d1;

            --code-bg: #0b1122;
            --code-ink: #dde5f7;
            --code-kw: #8aa9ff;

            --glow: rgba(91, 109, 255, .20);
            --glow2: rgba(34, 184, 240, .15);
            --grid: rgba(30, 45, 100, .06);
            --topbar-bg: rgba(241, 243, 250, .76);
            --shadow: 0 1px 2px rgba(14, 23, 48, .05), 0 16px 34px -20px rgba(14, 23, 48, .30);

            --rail: #0e1428;
            --rail-2: #0a0f1f;
            --rail-hover: #1a2342;
            --rail-ink: #c8d1ea;
            --rail-muted: #8190b0;

            --radius: 14px;
            --radius-sm: 9px;
            --font-ui: "Segoe UI Variable Text", "Segoe UI", system-ui, -apple-system, "Helvetica Neue", Arial, sans-serif;
            --font-display: "Segoe UI Variable Display", "Segoe UI", system-ui, -apple-system, "Helvetica Neue", Arial, sans-serif;
        }

        html[data-theme="dark"] {
            color-scheme: dark;
            --paper: #070a14;
            --surface: #0e1426;
            --surface-2: #121a31;
            --field: #0a1020;
            --hover: #151e3a;
            --ink: #e9eeff;
            --muted: #94a1c3;
            --line: #1c2644;
            --line-strong: #2a3860;

            --brand: #7b8bff;
            --brand-dark: #a2adff;
            --brand-soft: #19225a;
            --grad: linear-gradient(135deg, #6e7fff, #35c6ff);

            --bad: #ff6178;
            --bad-soft: #2a1220;
            --bad-line: #5b2538;
            --good: #38d9a9;
            --good-soft: #0b2a26;
            --good-line: #1a5a4b;

            --code-bg: #050813;
            --glow: rgba(110, 127, 255, .24);
            --glow2: rgba(53, 198, 255, .13);
            --grid: rgba(130, 150, 230, .07);
            --topbar-bg: rgba(7, 10, 20, .72);
            --shadow: 0 0 0 1px rgba(255, 255, 255, .025), 0 22px 44px -26px rgba(0, 0, 0, .95);

            --rail: #0a1021;
            --rail-2: #060a15;
            --rail-hover: #161f3b;
        }

        html.theme-anim *, html.theme-anim *::before, html.theme-anim *::after {
            transition: background-color .3s, color .3s, border-color .3s !important;
        }

        /* ---------- Fond d'ambiance ---------- */
        body::before {
            content: ""; position: fixed; inset: 0; z-index: -2; pointer-events: none;
            background:
                radial-gradient(55% 45% at 85% -5%, var(--glow), transparent 70%),
                radial-gradient(45% 40% at 5% 105%, var(--glow2), transparent 70%);
        }
        body::after {
            content: ""; position: fixed; inset: 0; z-index: -1; pointer-events: none;
            background-image: linear-gradient(var(--grid) 1px, transparent 1px), linear-gradient(90deg, var(--grid) 1px, transparent 1px);
            background-size: 48px 48px;
            -webkit-mask-image: radial-gradient(70% 55% at 75% 0%, #000, transparent);
            mask-image: radial-gradient(70% 55% at 75% 0%, #000, transparent);
        }

        h1, h2, h3 { font-family: var(--font-display); letter-spacing: -.025em; }
        .page-content { max-width: 1240px; padding: 34px 40px 64px; }

        .skip-link {
            position: absolute; left: 12px; top: -48px; z-index: 60;
            padding: 10px 14px; border-radius: var(--radius-sm);
            background: var(--brand); color: #fff; font-weight: 600;
        }
        .skip-link:focus { top: 12px; }

        /* ---------- Menu latéral ---------- */
        .sidebar {
            background: linear-gradient(180deg, var(--rail), var(--rail-2));
            border-right: 1px solid rgba(255, 255, 255, .05);
        }
        .brand-logo {
            background: var(--grad-btn); border-radius: 12px;
            box-shadow: 0 8px 22px -8px rgba(60, 110, 255, .9), inset 0 1px 0 rgba(255, 255, 255, .3);
        }
        .nav-link { border-radius: 10px; }
        .nav-link.active {
            background: linear-gradient(90deg, rgba(110, 127, 255, .24), rgba(110, 127, 255, .04));
            box-shadow: inset 0 0 0 1px rgba(140, 155, 255, .16);
        }
        .nav-link.active::before { background: var(--grad); box-shadow: 0 0 12px rgba(110, 127, 255, .8); }
        .nav-link.seen::after {
            content: ""; margin-left: auto; width: 7px; height: 7px; border-radius: 50%;
            background: #35d3a0; box-shadow: 0 0 0 3px rgba(53, 211, 160, .18);
        }
        .side-progress { margin: 0 4px 14px; padding: 12px 12px 14px; border-radius: 12px; background: rgba(255, 255, 255, .04); border: 1px solid rgba(255, 255, 255, .06); }
        .side-progress p { display: flex; justify-content: space-between; margin-bottom: 8px; color: var(--rail-ink); font-size: 13px; }
        .side-progress strong { color: #fff; font-variant-numeric: tabular-nums; }
        .side-track { height: 6px; border-radius: 99px; background: rgba(255, 255, 255, .09); overflow: hidden; }
        .side-track i { display: block; height: 100%; width: 0; border-radius: inherit; background: var(--grad); transition: width .7s cubic-bezier(.2, .8, .2, 1); }

        /* ---------- Barre supérieure ---------- */
        .topbar { background: var(--topbar-bg); backdrop-filter: blur(14px) saturate(1.4); }
        .pill-vulnerable { border-color: var(--bad-line); }
        .pill-corrected { border-color: var(--good-line); }
        .local-badge, .mode-pill { background: var(--surface); }

        .cmdk {
            display: inline-flex; align-items: center; gap: 10px;
            min-width: 230px; padding: 7px 10px 7px 12px;
            border: 1px solid var(--line-strong); border-radius: 999px;
            background: var(--surface); color: var(--muted);
            font: 500 13.5px/1.4 var(--font-ui); cursor: pointer;
            transition: border-color .15s, box-shadow .15s;
        }
        .cmdk:hover { border-color: var(--brand); box-shadow: 0 0 0 3px var(--brand-soft); }
        .cmdk span { flex: 1; text-align: left; }
        kbd {
            padding: 2px 7px; border: 1px solid var(--line-strong); border-bottom-width: 2px;
            border-radius: 6px; background: var(--surface-2); color: var(--muted);
            font: 600 11.5px/1.4 var(--font-ui);
        }

        .theme-toggle {
            display: grid; place-items: center; width: 38px; height: 38px;
            border: 1px solid var(--line-strong); border-radius: 999px;
            background: var(--surface); color: var(--ink); cursor: pointer;
            transition: border-color .15s, transform .15s, box-shadow .15s;
        }
        .theme-toggle:hover { border-color: var(--brand); box-shadow: 0 0 0 3px var(--brand-soft); }
        .theme-toggle:active { transform: scale(.92) rotate(18deg); }
        .theme-toggle .i-sun { display: none; }
        html[data-theme="dark"] .theme-toggle .i-sun { display: block; }
        html[data-theme="dark"] .theme-toggle .i-moon { display: none; }

        /* ---------- Boutons ---------- */
        .btn { border-radius: 11px; }
        .btn-primary {
            background: var(--grad-btn); color: #fff;
            box-shadow: 0 10px 26px -12px rgba(60, 110, 255, .9), inset 0 1px 0 rgba(255, 255, 255, .22);
        }
        .btn-primary:hover { background: var(--grad-btn); filter: brightness(1.1); }
        .btn-ghost { background: var(--surface); }
        .btn-ghost:hover { border-color: var(--brand); background: var(--surface); }
        html[data-theme="dark"] .btn-mode { color: #05121b; }
        html[data-theme="dark"] mark.slot { color: #070a14; }

        /* ---------- Tableau de bord : hero ---------- */
        .hero { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 44px; padding: 6px 0 32px; }
        .hero h1 { font-size: clamp(28px, 2.9vw, 40px); line-height: 1.15; letter-spacing: -.025em; font-weight: 700; text-wrap: balance; }
        .hero .lead { margin-top: 16px; font-size: 16px; line-height: 1.6; }

        .live-pill {
            display: inline-flex; align-items: center; gap: 9px; margin-bottom: 16px;
            padding: 5px 12px 5px 9px; border: 1px solid var(--line-strong); border-radius: 999px;
            background: var(--surface); color: var(--muted); font-size: 13.5px; font-weight: 600;
        }

        .console {
            position: relative; border: 1px solid var(--line-strong); border-radius: 18px;
            background: var(--surface); box-shadow: var(--shadow), 0 0 80px -30px var(--glow); overflow: hidden;
        }
        .console-bar {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            padding: 10px 12px; background: var(--surface-2); border-bottom: 1px solid var(--line);
        }
        .tabs { display: flex; gap: 4px; flex-wrap: wrap; }
        .tab {
            padding: 6px 12px; border: 0; border-radius: 8px; background: transparent;
            color: var(--muted); font: 600 13px/1.3 var(--font-ui); cursor: pointer;
            transition: background .15s, color .15s;
        }
        .tab:hover { color: var(--ink); }
        .tab[aria-selected="true"] { background: var(--brand-soft); color: var(--brand-dark); }
        .replay {
            display: inline-flex; align-items: center; gap: 6px; flex: none;
            padding: 5px 11px; border: 1px solid var(--line-strong); border-radius: 999px;
            background: var(--surface); color: var(--ink); font: 600 12.5px/1.4 var(--font-ui); cursor: pointer;
        }
        .replay:hover { border-color: var(--brand); }
        .cycle { height: 2px; background: var(--line); }
        .cycle i { display: block; height: 100%; width: 0; background: var(--grad); }
        .cycle i.run { animation: cycle var(--t, 6s) linear forwards; }
        @keyframes cycle { to { width: 100%; } }

        .pane { position: relative; padding: 16px 18px 14px 22px; }
        .pane::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; }
        .pane.is-bad { background: linear-gradient(90deg, var(--bad-soft), transparent 85%); }
        .pane.is-bad::before { background: var(--bad); box-shadow: 0 0 18px var(--bad); }
        .pane.is-good { background: linear-gradient(90deg, var(--good-soft), transparent 85%); border-top: 1px solid var(--line); }
        .pane.is-good::before { background: var(--good); box-shadow: 0 0 18px var(--good); }
        .pane-tag { display: block; margin-bottom: 8px; font-size: 13px; font-weight: 700; }
        .is-bad .pane-tag { color: var(--bad); }
        .is-good .pane-tag { color: var(--good); }
        .console pre {
            margin: 0 0 8px; min-height: 92px; padding: 12px 14px; border-radius: var(--radius-sm);
            background: var(--code-bg); color: var(--code-ink); font-size: 13.5px; line-height: 1.7;
            white-space: pre-wrap; overflow-wrap: anywhere; box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .05);
        }
        .console pre.short { min-height: 70px; }
        .param-line { display: block; color: #7f8cab; opacity: 0; transition: opacity .3s; }
        .param-line.on { opacity: 1; }
        .verdict {
            display: flex; align-items: flex-start; gap: 9px; min-height: 2.9em; margin: 0;
            font-size: 14px; font-weight: 650; line-height: 1.45;
            opacity: 0; transform: translateY(4px); transition: opacity .3s, transform .3s;
        }
        .verdict.on { opacity: 1; transform: none; }
        .verdict::before { content: ""; flex: none; width: 8px; height: 8px; margin-top: .5em; border-radius: 50%; background: currentColor; }
        .is-bad .verdict { color: var(--bad); }
        .is-good .verdict { color: var(--good); }
        #demo.typing #demo-raw::after {
            content: ""; display: inline-block; width: 2px; height: 1.05em; margin-left: 2px;
            vertical-align: -.15em; background: currentColor; animation: blink 1s steps(2) infinite;
        }
        @keyframes blink { 50% { opacity: 0; } }

        /* ---------- Indicateurs ---------- */
        .kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 44px; }
        .kpi {
            position: relative; display: flex; flex-direction: column; gap: 6px; min-width: 0;
            padding: 18px 20px; border: 1px solid var(--line); border-radius: var(--radius);
            background: var(--surface); box-shadow: var(--shadow);
        }
        .kpi-label { color: var(--muted); font-size: 13.5px; font-weight: 600; }
        .kpi-value { font: 750 34px/1.1 var(--font-display); letter-spacing: -.03em; font-variant-numeric: tabular-nums; }
        .kpi-value small { color: var(--muted); font-size: 16px; font-weight: 600; letter-spacing: 0; }
        .kpi-note { color: var(--muted); font-size: 13.5px; }
        .kpi-ring { flex-direction: row; align-items: center; gap: 16px; }
        .ring { flex: none; transform: rotate(-90deg); }
        .ring circle { fill: none; stroke-width: 7; stroke-linecap: round; }
        .ring .bg { stroke: var(--line-strong); }
        .ring .fg { stroke: url(#ringGrad); stroke-dasharray: 163.36; stroke-dashoffset: 163.36; transition: stroke-dashoffset 1s cubic-bezier(.2, .8, .2, 1); }
        .split { display: flex; gap: 3px; height: 9px; margin: 10px 0 4px; }
        .split i { display: block; height: 100%; border-radius: 99px; transition: flex-grow .8s cubic-bezier(.2, .8, .2, 1); }
        .split .v { background: var(--bad); flex: 0 0 0; }
        .split .c { background: var(--good); flex: 0 0 0; }
        .split.empty { background: var(--line-strong); border-radius: 99px; }
        .legend { display: flex; gap: 16px; color: var(--muted); font-size: 13px; }
        .legend b { color: var(--ink); font-variant-numeric: tabular-nums; }
        .legend .dv::before, .legend .dc::before { content: ""; display: inline-block; width: 8px; height: 8px; margin-right: 6px; border-radius: 50%; }
        .legend .dv::before { background: var(--bad); }
        .legend .dc::before { background: var(--good); }
        .kpi-next { justify-content: center; border-color: var(--line-strong); background: linear-gradient(135deg, var(--brand-soft), var(--surface) 70%); transition: transform .2s, border-color .2s; }
        .kpi-next:hover { transform: translateY(-2px); border-color: var(--brand); }
        .kpi-next .kpi-value { font-size: 22px; }

        /* ---------- Grille de scénarios ---------- */
        .grid-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 20px; }
        .grid-head h2 { font-size: 30px; line-height: 1.15; }
        .grid-head p { margin-top: 6px; color: var(--muted); max-width: 58ch; }
        .filters { display: inline-flex; padding: 4px; gap: 2px; border: 1px solid var(--line-strong); border-radius: 12px; background: var(--surface); }
        .filters button {
            padding: 6px 14px; border: 0; border-radius: 8px; background: transparent;
            color: var(--muted); font: 600 13.5px/1.3 var(--font-ui); cursor: pointer;
        }
        .filters button:hover { color: var(--ink); }
        .filters button[aria-pressed="true"] { background: var(--brand-soft); color: var(--brand-dark); }

        .cards { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
        .card {
            --mx: 50%; --my: 0%;
            position: relative; display: flex; flex-direction: column; gap: 10px; min-height: 212px;
            padding: 20px; overflow: hidden;
            border: 1px solid var(--line); border-radius: var(--radius);
            background: var(--surface); box-shadow: var(--shadow);
            transition: border-color .2s, transform .2s;
        }
        .card[hidden] { display: none; }
        .card::before {
            content: ""; position: absolute; inset: 0; pointer-events: none; opacity: 0; transition: opacity .25s;
            background: radial-gradient(260px circle at var(--mx) var(--my), var(--glow), transparent 70%);
        }
        .card:hover { border-color: var(--brand); transform: translateY(-3px); }
        .card:hover::before { opacity: 1; }
        .card > * { position: relative; }
        .card-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .card-ico {
            display: grid; place-items: center; width: 42px; height: 42px; border-radius: 12px;
            background: var(--brand-soft); color: var(--brand-dark);
            transition: background .2s, color .2s;
        }
        .card:hover .card-ico { background: var(--grad-btn); color: #fff; }
        .card-num { color: var(--muted); font: 600 13px/1 var(--font-mono); }
        .card h3 { font-size: 20px; line-height: 1.2; }
        .card p { color: var(--muted); font-size: 14.5px; line-height: 1.5; }
        .card-entry {
            align-self: flex-start; padding: 3px 9px; border-radius: 999px;
            border: 1px solid var(--line); background: var(--surface-2); color: var(--muted);
            font: 500 12px/1.4 var(--font-mono);
        }
        .card-foot { display: flex; align-items: center; gap: 10px; margin-top: auto; padding-top: 12px; border-top: 1px solid var(--line); color: var(--muted); font-size: 13px; }
        .card-state { flex: none; font-weight: 600; }
        .card.seen .card-state { color: var(--good); }
        .card-split { display: flex; gap: 2px; flex: 1; height: 5px; }
        .card-split i { display: block; border-radius: 3px; flex: 0 0 0; transition: flex-grow .6s; }
        .card-split .v { background: var(--bad); }
        .card-split .c { background: var(--good); }
        .card-arrow { flex: none; color: var(--muted); transition: transform .2s, color .2s; }
        .card:hover .card-arrow { transform: translateX(4px); color: var(--brand-dark); }

        .card-rules { border-style: dashed; border-color: var(--line-strong); background: transparent; box-shadow: none; }
        .card-rules:hover { transform: none; border-color: var(--line-strong); }
        .card-rules ul { display: grid; gap: 7px; color: var(--muted); font-size: 14px; }
        .card-rules li { position: relative; padding-left: 16px; }
        .card-rules li::before { content: ""; position: absolute; left: 0; top: .6em; width: 6px; height: 6px; border-radius: 50%; background: var(--brand); }
        .card-rules .card-ico { background: var(--good-soft); color: var(--good); }
        .cards-empty { grid-column: 1 / -1; padding: 28px; border: 1px dashed var(--line-strong); border-radius: var(--radius); color: var(--muted); text-align: center; }

        /* Entrée orchestrée du tableau de bord */
        @media (prefers-reduced-motion: no-preference) {
            body.is-home .hero-text > *, body.is-home .console, body.is-home .kpi, body.is-home .card {
                animation: rise .6s cubic-bezier(.2, .8, .2, 1) backwards;
                animation-delay: calc(var(--i, 0) * 60ms);
            }
            body.is-home .hero-text > :nth-child(2) { --i: 1; }
            body.is-home .hero-text > :nth-child(3) { --i: 2; }
            body.is-home .hero-text > :nth-child(4) { --i: 3; }
            body.is-home .console { --i: 2; }
            body.is-home .kpi:nth-child(1) { --i: 6; } body.is-home .kpi:nth-child(2) { --i: 7; }
            body.is-home .kpi:nth-child(3) { --i: 8; } body.is-home .kpi:nth-child(4) { --i: 9; }
            body.is-home .card { animation-delay: calc(700ms + var(--i, 0) * 55ms); }
            @keyframes rise { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
        }

        /* ---------- Page d'accueil : compléments v3.1 ---------- */
        .hero-text .btn svg { flex: none; transition: transform .2s; }
        .hero-text .btn-primary:hover svg { transform: translateX(3px); }

        .stack { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 28px; }
        .stack-label { margin-right: 4px; color: var(--muted); font-size: 13px; }
        .chip {
            padding: 4px 11px; border: 1px solid var(--line-strong); border-radius: 999px;
            background: var(--surface); color: var(--muted); font: 600 12.5px/1.4 var(--font-mono);
        }

        .how { margin-bottom: 44px; }
        .steps { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; margin: 0; padding: 0; list-style: none; }
        .step {
            position: relative; padding: 22px 22px 20px;
            border: 1px solid var(--line); border-radius: var(--radius);
            background: var(--surface); box-shadow: var(--shadow);
        }
        .step:not(:last-child)::after {
            content: ""; position: absolute; top: 39px; right: -19px; width: 20px; height: 2px;
            background: repeating-linear-gradient(90deg, var(--line-strong) 0 4px, transparent 4px 7px);
        }
        .step-n {
            display: grid; place-items: center; width: 36px; height: 36px; margin-bottom: 14px;
            border-radius: 11px; background: var(--grad-btn); color: #fff; font: 700 15px/1 var(--font-mono);
        }
        .step-tag {
            position: absolute; top: 24px; right: 22px; padding: 3px 10px; border-radius: 999px;
            border: 1px solid var(--line-strong); color: var(--muted); font-size: 12.5px; font-weight: 600;
        }
        .step-tag.t-bad  { color: var(--bad);  background: var(--bad-soft);  border-color: var(--bad-line); }
        .step-tag.t-good { color: var(--good); background: var(--good-soft); border-color: var(--good-line); }
        .step h3 { margin-bottom: 6px; font-size: 19px; }
        .step p { color: var(--muted); font-size: 14.5px; }

        .filter-bar { display: flex; flex-wrap: wrap; gap: 10px; }

        .card-meta { display: flex; align-items: center; gap: 12px; }
        .level { display: inline-flex; align-items: center; gap: 7px; color: var(--muted); font: 600 12px/1 var(--font-ui); }
        .level b { display: inline-flex; align-items: flex-end; gap: 2px; }
        .level b i { width: 4px; border-radius: 2px; background: var(--line-strong); }
        .level b i:nth-child(1) { height: 7px; }
        .level b i:nth-child(2) { height: 10px; }
        .level b i:nth-child(3) { height: 13px; }
        .level.l1 b i:nth-child(-n+1),
        .level.l2 b i:nth-child(-n+2),
        .level.l3 b i:nth-child(-n+3) { background: var(--brand); }

        @media (prefers-reduced-motion: no-preference) {
            body.is-home .step {
                animation: rise .6s cubic-bezier(.2, .8, .2, 1) backwards;
                animation-delay: calc(450ms + var(--i, 0) * 80ms);
            }
        }
        @media (max-width: 1100px) {
            .steps { gap: 14px; }
            .step:not(:last-child)::after { display: none; }
        }
        @media (max-width: 860px) {
            .steps { grid-template-columns: 1fr; }
            .filter-bar { width: 100%; }
            .filters { max-width: 100%; overflow-x: auto; }
            .filters button { white-space: nowrap; }
        }
        @media (max-width: 680px) {
            .hero-text .btn { width: 100%; }
            .level { font-size: 11.5px; }
        }

        /* ---------- Échelle typographique adaptée (écrans à zoom Windows 125-150 %) ---------- */
        .page-content { padding: 26px 36px 56px; }
        .hero-actions { margin-top: 22px; }
        .hero-actions .btn { padding: 11px 18px; font-size: 14.5px; }
        .stack { margin-top: 20px; }
        .pane { padding: 14px 16px 12px 20px; }
        .verdict { font-size: 13.5px; min-height: 2.6em; }
        .kpi-value { font-size: 28px; }
        .kpi-next .kpi-value { font-size: 19px; }
        .grid-head h2 { font-size: 26px; }
        .card h3 { font-size: 18px; }
        .card p { font-size: 14px; }
        .card { min-height: 196px; padding: 18px; }

        /* ---------- Menu latéral : version compacte et plus lisible ---------- */
        .sidebar { gap: 12px; padding: 18px 14px 14px; scrollbar-width: thin; scrollbar-color: rgba(255, 255, 255, .16) transparent; }
        .sidebar::-webkit-scrollbar { width: 6px; }
        .sidebar::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, .16); border-radius: 6px; }
        .sidebar::-webkit-scrollbar-track { background: transparent; }
        .brand { padding: 0 6px; gap: 11px; }
        .brand-logo { width: 36px; height: 36px; font-size: 23px; }
        .brand-text strong { font-size: 16px; }
        .brand-text small { font-size: 12px; }

        .navigation { gap: 1px; }
        .nav-link { padding: 7px 10px; gap: 10px; font-size: 14.5px; transition: background .15s, color .15s, transform .15s; }
        .nav-link:hover { transform: translateX(2px); }
        .nav-link .nav-icon { width: 26px; }
        .nav-link .scenario-number {
            min-width: 26px; height: 22px; border-radius: 7px;
            background: rgba(255, 255, 255, .05); font-size: 11.5px;
        }
        .nav-link.active .scenario-number { background: rgba(110, 127, 255, .3); color: #fff; }
        .nav-link.seen::after {
            content: "✓"; display: grid; place-items: center; flex: none;
            width: 17px; height: 17px; margin-left: auto; border-radius: 50%;
            background: rgba(53, 211, 160, .14); box-shadow: none;
            color: #35d3a0; font-size: 10px; font-weight: 800; line-height: 1;
        }
        .sidebar-heading {
            display: flex; align-items: center; justify-content: space-between;
            margin: 14px 10px 6px; font-size: 11.5px; letter-spacing: .09em; text-transform: uppercase;
        }
        .sidebar-count {
            padding: 1px 7px; border-radius: 99px; background: rgba(255, 255, 255, .07);
            font-size: 11px; letter-spacing: 0;
        }

        .sidebar-bottom { padding: 12px 4px 0; }
        .side-progress { margin: 0 0 10px; padding: 10px 12px 12px; }
        .side-progress p { margin-bottom: 7px; font-size: 12.5px; }
        .connection-status { gap: 10px; padding: 0 4px; }
        .connection-status strong { font-size: 13px; }
        .connection-status small { font-size: 12px; }

        @media (max-height: 760px) {
            .sidebar { gap: 8px; }
            .nav-link { padding: 5px 10px; }
            .sidebar-heading { margin-top: 8px; }
        }

        /* ---------- Pages de scénario ---------- */
        .scenario-intro { display: grid; grid-template-columns: auto 1fr; gap: 6px 20px; align-items: start; }
        .scenario-intro > * { grid-column: 2; }
        .scenario-intro .intro-ico {
            grid-column: 1; grid-row: 1 / span 4; display: grid; place-items: center;
            width: 64px; height: 64px; border-radius: 18px;
            background: var(--grad-btn); color: #fff; box-shadow: 0 14px 30px -14px rgba(60, 110, 255, .9);
        }
        .scenario-intro h1 { font-size: clamp(32px, 4vw, 46px); letter-spacing: -.035em; }
        .method { padding: 4px 8px; border-radius: 6px; font: 700 12px/1 var(--font-mono); letter-spacing: .3px; }
        .m-get { background: var(--brand-soft); color: var(--brand-dark); }
        .m-post { background: var(--line); color: var(--ink); }
        .entry-point code { background: var(--surface); }

        .panel { border-radius: 16px; border-left: 1px solid var(--line); box-shadow: var(--shadow); }
        .test-panel, .result-panel, .explanation-panel { border-left: 1px solid var(--line); }
        .panel::before {
            content: ""; position: absolute; left: 22px; right: 22px; top: -1px; height: 2px;
            border-radius: 2px; background: var(--mode); transition: background .25s;
        }
        .panel-heading h2 { font-size: 19px; }

        .mode-option { background: var(--surface-2); border-radius: 14px; }
        .mode-option:hover { transform: translateY(-1px); }
        #scenario-input, #extra-password, #extra-dir {
            background: var(--field) !important; color: var(--ink) !important;
            border: 1.5px solid var(--line-strong) !important; border-radius: 10px !important;
        }
        #scenario-input::placeholder { color: var(--muted); opacity: .7; }
        #scenario-input:focus, #extra-password:focus, #extra-dir:focus {
            outline: none; border-color: var(--mode) !important; box-shadow: 0 0 0 3px var(--mode-soft);
        }
        .samples a code { background: var(--surface-2); }
        .btn-mode { box-shadow: 0 10px 24px -12px var(--mode); }

        .code-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 8px; }
        .code-head .query-caption, .code-head .result-label { margin: 0; }
        .result-head { margin-top: 20px; }
        .live-hint { margin-left: 8px; color: var(--muted); font-weight: 400; }
        .copy-btn {
            padding: 3px 11px; border: 1px solid var(--line-strong); border-radius: 999px;
            background: var(--surface); color: var(--muted); font: 600 12.5px/1.5 var(--font-ui); cursor: pointer;
            transition: color .15s, border-color .15s;
        }
        .copy-btn:hover { color: var(--ink); border-color: var(--brand); }
        .copy-btn.done { color: var(--good); border-color: var(--good-line); }
        .query-template pre, .sql-output { border-radius: 12px; box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .05); }
        .test-result { border-radius: 12px; border-color: var(--line-strong); }
        .test-result table { border-radius: 10px; }
        .test-result th { background: var(--surface-2); }
        .test-result tbody tr:hover td { background: var(--hover); }

        .explain { border-radius: 12px; }
        .explain-vulnerable { border-color: var(--bad-line); }
        body:has(#mode-corrected:checked) .explain-vulnerable { border-color: var(--line); }
        body:has(#mode-corrected:checked) .explain-corrected { border-color: var(--good-line); }

        @keyframes flash { from { box-shadow: 0 0 0 4px var(--mode-soft); } to { box-shadow: 0 0 0 0 transparent; } }
        .test-result.flash, .sql-output.flash { animation: flash .9s ease-out; }

        .pager { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin: 4px 0 22px; }
        .pager a {
            display: flex; flex-direction: column; gap: 2px; padding: 14px 18px;
            border: 1px solid var(--line); border-radius: var(--radius); background: var(--surface); box-shadow: var(--shadow);
            transition: border-color .15s, transform .15s;
        }
        .pager a:hover { border-color: var(--brand); transform: translateY(-2px); }
        .pager small { color: var(--muted); font-size: 13px; }
        .pager strong { font: 700 16px/1.3 var(--font-display); }
        .pager .next { grid-column: 2; text-align: right; }

        /* ---------- Palette de commandes (Ctrl K) ---------- */
        .palette {
            width: min(580px, 92vw); margin: 12vh auto auto; padding: 0;
            border: 1px solid var(--line-strong); border-radius: 18px;
            background: var(--surface); color: var(--ink); box-shadow: 0 40px 90px -24px rgba(0, 0, 0, .7);
        }
        .palette::backdrop { background: rgba(4, 7, 16, .6); backdrop-filter: blur(5px); }
        .palette[open] { animation: pop .18s ease-out; }
        @keyframes pop { from { opacity: 0; transform: translateY(-8px) scale(.98); } }
        .palette input {
            width: 100%; padding: 18px 20px; border: 0; border-bottom: 1px solid var(--line);
            background: transparent; color: var(--ink); font: 16px var(--font-ui);
        }
        .palette input:focus { outline: none; }
        .palette ul { max-height: 50vh; margin: 0; padding: 8px; overflow: auto; }
        .palette li {
            display: flex; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 10px;
            cursor: pointer; font-size: 15px;
        }
        .palette li small { margin-left: auto; color: var(--muted); }
        .palette li[aria-selected="true"] { background: var(--brand-soft); color: var(--brand-dark); }
        .palette-foot { display: flex; gap: 16px; padding: 10px 16px; border-top: 1px solid var(--line); color: var(--muted); font-size: 12.5px; }
        .palette-empty { padding: 20px; color: var(--muted); text-align: center; cursor: default; }

        .footer { background: transparent; }

        /* ---------- Responsive ---------- */
        @media (max-width: 1500px) {
            .cards { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .card-rules { grid-column: span 2; }
        }
        @media (max-width: 1100px) {
            .hero { grid-template-columns: 1fr; gap: 36px; }
            .kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 900px) {
            .cmdk { min-width: 0; }
            .cmdk span, .cmdk kbd { display: none; }
            .cmdk { padding: 0; width: 38px; height: 38px; justify-content: center; }
            .topbar-right { margin-left: auto; }
            .topbar { justify-content: flex-start; }
            .page-content { padding: 26px 20px 44px; }
        }
        @media (max-width: 860px) {
            .cards { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .card-rules { grid-column: 1 / -1; }
        }
        @media (max-width: 680px) {
            .mode-pill { display: none; }
            .cards, .kpis { grid-template-columns: 1fr; }
            .pager { grid-template-columns: 1fr; }
            .pager .next { grid-column: 1; text-align: left; }
            .scenario-intro { grid-template-columns: 1fr; }
            .scenario-intro > *, .scenario-intro .intro-ico { grid-column: 1; grid-row: auto; }
            .tab { padding: 6px 9px; }
        }
        @media (prefers-reduced-motion: reduce) {
            .test-result.flash, .sql-output.flash, #demo.typing #demo-raw::after { animation: none; }
            .card:hover, .kpi-next:hover, .pager a:hover, .mode-option:hover { transform: none; }
        }
    </style>
</head>

<body class="<?= $isValid ? 'is-scenario' : 'is-home' ?>"<?= $isValid ? ' data-scenario="' . escape($selected) . '"' : '' ?>>

<a class="skip-link" href="#contenu">Aller au contenu</a>

<input type="checkbox" id="nav-toggle" class="nav-toggle" aria-label="Ouvrir le menu">

<div class="app-container">

    <!-- MENU LATÉRAL -->
    <aside class="sidebar">

        <a class="brand" href="index.php">
            <span class="brand-logo" aria-hidden="true">'</span>
            <span class="brand-text">
                <strong>SQLi-Lab</strong>
                <small>Laboratoire de sécurité web</small>
            </span>
        </a>

        <nav class="navigation" aria-label="Navigation principale">
            <a href="index.php" class="nav-link <?= !$isValid ? 'active' : '' ?>">
                <span class="nav-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/></svg>
                </span>
                Tableau de bord
            </a>

            <p class="sidebar-heading"><span>Scénarios</span><span class="sidebar-count"><?= $total ?></span></p>

            <?php foreach ($scenarios as $key => $scenario): ?>
                <a href="?scenario=<?= escape($key) ?>"
                   data-key="<?= escape($key) ?>"
                   class="nav-link <?= $selected === $key ? 'active' : '' ?>"
                   <?= $selected === $key ? 'aria-current="page"' : '' ?>>
                    <span class="scenario-number"><?= escape($scenario['icon']) ?></span>
                    <?= escape($scenario['title']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-bottom">
            <div class="side-progress">
                <p><span>Progression</span><strong><span id="side-count">0</span>/<?= $total ?></strong></p>
                <div class="side-track"><i id="side-bar"></i></div>
            </div>
            <div class="connection-status">
                <span class="status-indicator" aria-hidden="true"></span>
                <div>
                    <strong>Environnement local</strong>
                    <small>Docker · données fictives · v1.0</small>
                </div>
            </div>
        </div>

    </aside>

    <label for="nav-toggle" class="nav-scrim" aria-hidden="true"></label>

    <!-- CONTENU PRINCIPAL -->
    <main class="main-content">

        <header class="topbar">

            <label for="nav-toggle" class="menu-button">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                <span class="sr-only">Menu</span>
            </label>

            <div class="breadcrumb">
                <a href="index.php">SQLi-Lab</a>
                <span aria-hidden="true">/</span>
                <strong><?= $isValid ? escape($current['title']) : 'Tableau de bord' ?></strong>
            </div>

            <div class="topbar-right">
                <?php if ($isValid): ?>
                    <span class="mode-pill pill-vulnerable"><i></i>Mode vulnérable</span>
                    <span class="mode-pill pill-corrected"><i></i>Mode corrigé</span>
                <?php endif; ?>

                <button type="button" class="cmdk" id="cmdk-open" aria-label="Rechercher un scénario" aria-haspopup="dialog">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                    <span>Rechercher un scénario</span>
                    <kbd id="cmdk-key">Ctrl K</kbd>
                </button>

                <span class="local-badge"><span class="status-indicator" aria-hidden="true"></span>Local uniquement</span>

                <button type="button" class="theme-toggle" id="theme-toggle" aria-pressed="true"
                        aria-label="Activer le mode clair" title="Changer de thème">
                    <svg class="i-moon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/></svg>
                    <svg class="i-sun" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                </button>
            </div>

        </header>

        <div class="page-content" id="contenu">

            <?php if (!$isValid): ?>

                <!-- TABLEAU DE BORD -->

                <section class="hero">

                    <div class="hero-text">
                        <p class="live-pill"><span class="status-indicator" aria-hidden="true"></span><?= $total ?> scénarios · 2 modes · 100 % local</p>
                        <h1>Une donnée ne doit jamais devenir une instruction.</h1>
                        <p class="lead">
                            SQLi-Lab montre ce qui se passe quand une entrée utilisateur est
                            collée dans une requête SQL, puis ce que change une requête
                            préparée. Chaque scénario se teste dans les deux modes.
                        </p>
                        <div class="hero-actions">
                            <a class="btn btn-primary" id="hero-cta" href="?scenario=numeric">
                                <span id="hero-cta-text">Commencer par l’injection numérique</span>
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </a>
                            <a class="btn btn-ghost" href="#registre">Voir les <?= $total ?> scénarios</a>
                        </div>
                        <ul class="stack" aria-label="Technologies utilisées">
                            <li class="stack-label">Technologies</li>
                            <li class="chip">PHP 8</li>
                            <li class="chip">PDO</li>
                            <li class="chip">MySQL</li>
                            <li class="chip">Docker</li>
                        </ul>
                    </div>

                    <div class="console" id="demo" aria-label="Démonstration : la même entrée sur une requête vulnérable puis corrigée">

                        <div class="console-bar">
                            <div class="tabs" id="demo-tabs" role="tablist" aria-label="Exemples de démonstration"></div>
                            <button type="button" class="replay" id="demo-replay">
                                <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 109-9 9 9 0 00-6.4 2.6L3 8"/><path d="M3 3v5h5"/></svg>
                                Rejouer
                            </button>
                        </div>
                        <div class="cycle" aria-hidden="true"><i id="demo-cycle"></i></div>

                        <div class="pane is-bad">
                            <span class="pane-tag">Vulnérable</span>
                            <pre><code id="demo-vq"></code></pre>
                            <p class="verdict" id="demo-bad" aria-hidden="true"></p>
                        </div>

                        <div class="pane is-good">
                            <span class="pane-tag">Corrigé</span>
                            <pre class="short"><code id="demo-fq"></code></pre>
                            <p class="verdict" id="demo-good" aria-hidden="true"></p>
                        </div>

                    </div>

                </section>

                <section class="how" aria-labelledby="how-title">
                    <div class="grid-head">
                        <div>
                            <h2 id="how-title">Une méthode en trois temps</h2>
                            <p>Chaque scénario suit le même parcours : comprendre la faille, la provoquer, puis la corriger.</p>
                        </div>
                    </div>
                    <ol class="steps">
                        <li class="step" style="--i:0">
                            <span class="step-n">1</span>
                            <span class="step-tag t-bad">Mode vulnérable</span>
                            <h3>Lire la requête</h3>
                            <p>La saisie est collée dans le SQL. Observez où elle s’insère et pourquoi c’est dangereux.</p>
                        </li>
                        <li class="step" style="--i:1">
                            <span class="step-n">2</span>
                            <span class="step-tag">Test</span>
                            <h3>Tester une entrée</h3>
                            <p>Cliquez sur un exemple ou écrivez le vôtre, puis comparez la requête construite et le résultat.</p>
                        </li>
                        <li class="step" style="--i:2">
                            <span class="step-n">3</span>
                            <span class="step-tag t-good">Mode corrigé</span>
                            <h3>Comparer la correction</h3>
                            <p>Même entrée, requête préparée : la donnée reste une donnée et l’attaque n’a plus d’effet.</p>
                        </li>
                    </ol>
                </section>

                <section class="kpis" aria-label="Votre activité">

                    <div class="kpi kpi-ring">
                        <svg class="ring" width="72" height="72" viewBox="0 0 72 72" aria-hidden="true">
                            <defs><linearGradient id="ringGrad" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#6e7fff"/><stop offset="1" stop-color="#35c6ff"/></linearGradient></defs>
                            <circle class="bg" cx="36" cy="36" r="26"/>
                            <circle class="fg" id="ring-fg" cx="36" cy="36" r="26"/>
                        </svg>
                        <div>
                            <span class="kpi-label">Scénarios testés</span>
                            <div class="kpi-value"><span id="kpi-done" data-count>0</span><small> / <?= $total ?></small></div>
                        </div>
                    </div>

                    <div class="kpi">
                        <span class="kpi-label">Tests exécutés</span>
                        <div class="kpi-value" id="kpi-runs" data-count>0</div>
                        <span class="kpi-note" id="kpi-runs-note">Aucun test pour l’instant.</span>
                    </div>

                    <div class="kpi">
                        <span class="kpi-label">Vulnérable contre corrigé</span>
                        <div class="split empty" id="kpi-split"><i class="v"></i><i class="c"></i></div>
                        <div class="legend">
                            <span class="dv">Vulnérable <b id="kpi-v">0</b></span>
                            <span class="dc">Corrigé <b id="kpi-c">0</b></span>
                        </div>
                    </div>

                    <a class="kpi kpi-next" id="kpi-next" href="?scenario=<?= escape($keys[0]) ?>">
                        <span class="kpi-label">Prochaine étape</span>
                        <div class="kpi-value" id="kpi-next-title"><?= escape($scenarios[$keys[0]]['title']) ?></div>
                        <span class="kpi-note" id="kpi-next-note">Premier scénario à tester.</span>
                    </a>

                </section>

                <section id="registre" aria-labelledby="scn-title">

                    <div class="grid-head">
                        <div>
                            <h2 id="scn-title">Scénarios</h2>
                            <p>Choisissez un scénario pour lire la requête, tester une entrée et comparer les deux modes.</p>
                        </div>
                        <div class="filter-bar">
                            <div class="filters" role="group" aria-label="Filtrer par état">
                                <button type="button" data-filter="all" aria-pressed="true">Tous</button>
                                <button type="button" data-filter="todo" aria-pressed="false">À tester</button>
                                <button type="button" data-filter="seen" aria-pressed="false">Testés</button>
                            </div>
                            <div class="filters" role="group" aria-label="Filtrer par niveau">
                                <button type="button" data-level-filter="all" aria-pressed="true">Tous niveaux</button>
                                <?php foreach ($levelNames as $lvKey => $lvName): ?>
                                    <button type="button" data-level-filter="<?= $lvKey ?>" aria-pressed="false"><?= escape($lvName) ?></button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="cards" id="cards">
                        <?php $n = 0; foreach ($scenarios as $key => $scenario): $n++; $lv = $levels[$key] ?? 1; ?>
                            <a class="card" data-key="<?= escape($key) ?>" data-level="<?= $lv ?>" style="--i:<?= $n ?>" href="?scenario=<?= escape($key) ?>">
                                <div class="card-top">
                                    <span class="card-ico"><?= icon($iconPaths, $key) ?></span>
                                    <span class="card-meta">
                                        <span class="level l<?= $lv ?>" title="Niveau : <?= escape($levelNames[$lv]) ?>">
                                            <b aria-hidden="true"><i></i><i></i><i></i></b><?= escape($levelNames[$lv]) ?>
                                        </span>
                                        <span class="card-num"><?= escape($scenario['icon']) ?></span>
                                    </span>
                                </div>
                                <h3><?= escape($scenario['title']) ?></h3>
                                <p><?= escape($scenario['description']) ?></p>
                                <span class="card-entry"><?= escape($scenario['entry']) ?></span>
                                <div class="card-foot">
                                    <span class="card-state">Non testé</span>
                                    <span class="card-split" aria-hidden="true"><i class="v"></i><i class="c"></i></span>
                                    <svg class="card-arrow" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                </div>
                            </a>
                        <?php endforeach; ?>

                        <div class="card card-rules" id="card-rules" style="--i:<?= $n + 1 ?>">
                            <div class="card-top">
                                <span class="card-ico"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/></svg></span>
                            </div>
                            <h3>Règles du laboratoire</h3>
                            <ul>
                                <li>Exécution locale uniquement, dans Docker.</li>
                                <li>Données fictives et base réinitialisable.</li>
                                <li>Compte MySQL à droits restreints.</li>
                                <li>Ne jamais déployer cette application en production.</li>
                            </ul>
                        </div>

                        <p class="cards-empty" id="cards-empty" hidden>Aucun scénario dans cette catégorie.</p>
                    </div>

                </section>

            <?php else: ?>

                <!-- PAGE D'UN SCÉNARIO -->

                <section class="scenario-intro">
                    <span class="intro-ico"><?= icon($iconPaths, $selected, 30) ?></span>
                    <p class="section-tag">Scénario <?= escape($current['icon']) ?> sur <?= str_pad((string)$total, 2, '0', STR_PAD_LEFT) ?></p>
                    <h1><?= escape($current['title']) ?></h1>
                    <p class="lead"><?= escape($current['description']) ?></p>
                    <p class="entry-point">
                        <span>Point d’entrée</span>
                        <span class="method m-<?= escape(strtolower($entryParts[0])) ?>"><?= escape($entryParts[0]) ?></span>
                        <code><?= escape($entryParts[1]) ?></code>
                    </p>
                </section>

                <!-- FORMULAIRE DE TEST -->

                <section class="panel test-panel">

                    <div class="panel-heading">
                        <h2>Exécuter un test</h2>
                    </div>

                    <form id="scenario-form" method="get" action="index.php">

                        <input type="hidden" name="scenario" value="<?= escape($selected) ?>">

                        <fieldset class="form-group">

                            <legend>Mode d’exécution</legend>

                            <div class="mode-selector">

                                <label class="mode-option vulnerable-mode">
                                    <input type="radio" id="mode-vulnerable" name="mode" value="vulnerable"
                                           <?= $mode === 'vulnerable' ? 'checked' : '' ?>>
                                    <span class="mode-dot" aria-hidden="true"></span>
                                    <span>
                                        <strong>Mode vulnérable</strong>
                                        <small>La saisie est concaténée dans la requête.</small>
                                    </span>
                                </label>

                                <label class="mode-option corrected-mode">
                                    <input type="radio" id="mode-corrected" name="mode" value="corrected"
                                           <?= $mode === 'corrected' ? 'checked' : '' ?>>
                                    <span class="mode-dot" aria-hidden="true"></span>
                                    <span>
                                        <strong>Mode corrigé</strong>
                                        <small>La saisie est liée comme valeur.</small>
                                    </span>
                                </label>

                            </div>

                        </fieldset>

                        <div class="form-group">

                            <label for="scenario-input">Entrée de test</label>

                            <input
                                type="text"
                                id="scenario-input"
                                name="input"
                                value="<?= escape($prefill) ?>"
                                placeholder="Saisir une valeur de test"
                                autocomplete="off"
                                spellcheck="false"
                            >

                            <div class="samples">
                                <span>Exemples du laboratoire</span>
                                <?php foreach ($current['samples'] as $sample): ?>
                                    <a href="?scenario=<?= escape($selected) ?>&amp;mode=<?= escape($mode) ?>&amp;input=<?= escape(rawurlencode($sample)) ?>"><code><?= escape($sample) ?></code></a>
                                <?php endforeach; ?>
                            </div>

                            <small class="input-help">
                                Utilisez uniquement les données et valeurs prévues pour le laboratoire.
                            </small>

                        </div>

                        <button type="submit" id="run-button" class="btn btn-mode">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M7 4.5v15l13-7.5z"/></svg>
                            Exécuter le test
                        </button>

                    </form>

                </section>

                <!-- REQUÊTE + RÉSULTAT -->

                <section class="results-section">

                    <div class="panel result-panel">

                        <div class="panel-heading">
                            <h2>Requête représentée</h2>
                        </div>

                        <div class="query-template tpl-vulnerable">
                            <div class="code-head">
                                <p class="query-caption">Gabarit vulnérable<span class="live-hint">· suit votre saisie</span></p>
                                <button type="button" class="copy-btn" data-copy="#tpl-vuln">Copier</button>
                            </div>
                            <pre><code id="tpl-vuln"><?= renderQuery($current['vuln'], '<mark class="slot slot-raw">entrée</mark>') ?></code></pre>
                        </div>

                        <div class="query-template tpl-corrected">
                            <div class="code-head">
                                <p class="query-caption">Gabarit corrigé</p>
                                <button type="button" class="copy-btn" data-copy="#tpl-fixed">Copier</button>
                            </div>
                            <pre><code id="tpl-fixed"><?= renderQuery($current['fixed'], '<mark class="slot slot-bound">' . escape($current['bound']) . '</mark>') ?></code></pre>
                        </div>

                        <div class="code-head result-head">
                            <p class="result-label">Requête construite avec votre entrée</p>
                            <button type="button" class="copy-btn" data-copy="#sql-result">Copier</button>
                        </div>
                        <pre id="sql-result" class="sql-output">En attente d'une expérimentation...</pre>

                    </div>

                    <div class="panel result-panel">

                        <div class="panel-heading">
                            <h2>Résultat du test</h2>
                        </div>

                        <div id="test-result" class="test-result" aria-live="polite">
                            <p>Aucun test exécuté. Choisissez un exemple ou saisissez une valeur, puis lancez le test.</p>
                        </div>

                    </div>

                </section>

                <!-- EXPLICATION -->

                <section class="panel explanation-panel">

                    <div class="panel-heading">
                        <h2>Explication pédagogique</h2>
                    </div>

                    <div id="explanation" class="explanation">
                        <article class="explain explain-vulnerable">
                            <h3>Pourquoi c’est vulnérable</h3>
                            <p><?= escape($current['flaw']) ?></p>
                        </article>
                        <article class="explain explain-corrected">
                            <h3>Comment la correction agit</h3>
                            <p><?= escape($current['fix']) ?></p>
                        </article>
                    </div>

                </section>

                <?php if ($prevKey || $nextKey): ?>
                    <nav class="pager" aria-label="Scénarios voisins">
                        <?php if ($prevKey): ?>
                            <a class="prev" href="?scenario=<?= escape($prevKey) ?>">
                                <small>Scénario précédent</small>
                                <strong><?= escape($scenarios[$prevKey]['title']) ?></strong>
                            </a>
                        <?php endif; ?>
                        <?php if ($nextKey): ?>
                            <a class="next" href="?scenario=<?= escape($nextKey) ?>">
                                <small>Scénario suivant</small>
                                <strong><?= escape($scenarios[$nextKey]['title']) ?></strong>
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>

                <a href="index.php" class="back-link">Retour au tableau de bord</a>

            <?php endif; ?>

        </div>

        <footer class="footer">
            <span>SQLi-Lab © 2026</span>
            <span>Laboratoire pédagogique de sécurité web</span>
        </footer>

    </main>

</div>

<!-- Recherche rapide -->
<dialog class="palette" id="palette" aria-label="Recherche rapide">
    <input type="text" id="palette-input" placeholder="Aller à un scénario…" autocomplete="off" spellcheck="false"
           role="combobox" aria-expanded="true" aria-controls="palette-list">
    <ul id="palette-list" role="listbox"></ul>
    <div class="palette-foot"><span><kbd>↑</kbd> <kbd>↓</kbd> naviguer</span><span><kbd>Entrée</kbd> ouvrir</span><span><kbd>Échap</kbd> fermer</span></div>
</dialog>

<script src="assets/app.js"></script>

<script>
/* Interface v3 : thème, statistiques locales, démonstration, recherche, copie. */
(function () {
    'use strict';

    const root = document.documentElement;
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const THEME = 'sqlilab:theme', STATS = 'sqlilab:stats';
    const $ = (id) => document.getElementById(id);
    const read = (k) => { try { return localStorage.getItem(k); } catch (e) { return null; } };
    const write = (k, v) => { try { localStorage.setItem(k, v); } catch (e) {} };

    /* ---------- Thème ---------- */
    const toggle = $('theme-toggle');
    function setTheme(t, persist) {
        root.setAttribute('data-theme', t);
        toggle.setAttribute('aria-pressed', String(t === 'dark'));
        toggle.setAttribute('aria-label', t === 'dark' ? 'Activer le mode clair' : 'Activer le mode sombre');
        if (persist) { write(THEME, t); }
    }
    function flipTheme() {
        root.classList.add('theme-anim');
        setTheme(root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark', true);
        setTimeout(() => root.classList.remove('theme-anim'), 400);
    }
    setTheme(root.getAttribute('data-theme') || 'dark', false);
    toggle.addEventListener('click', flipTheme);
    matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
        if (!read(THEME)) { setTheme(e.matches ? 'dark' : 'light', false); }
    });

    /* ---------- Statistiques locales (par navigateur) ---------- */
    let stats = { runs: {} };
    try { stats = JSON.parse(read(STATS)) || stats; } catch (e) {}
    const current = document.body.getAttribute('data-scenario');
    const keys = Array.from(document.querySelectorAll('.sidebar .nav-link[data-key]')).map((a) => a.dataset.key);
    const titles = {};
    document.querySelectorAll('.sidebar .nav-link[data-key]').forEach((a) => {
        titles[a.dataset.key] = a.textContent.replace(/^\s*\d+\s*/, '').trim();
    });
    const runsOf = (k) => stats.runs[k] || { v: 0, c: 0 };
    const seenKey = (k) => runsOf(k).v + runsOf(k).c > 0;

    function countUp(el, to, first) {
        if (!first || reduced || to === 0) { el.textContent = to; return; }
        const t0 = performance.now();
        (function step(t) {
            const p = Math.min(1, (t - t0) / 800);
            el.textContent = Math.round(to * (1 - Math.pow(1 - p, 3)));
            if (p < 1) { requestAnimationFrame(step); }
        })(t0);
    }

    let firstPaint = true;
    function paint() {
        let v = 0, c = 0;
        keys.forEach((k) => { v += runsOf(k).v; c += runsOf(k).c; });
        const done = keys.filter(seenKey).length;
        const total = keys.length;

        document.querySelectorAll('[data-key]').forEach((el) => {
            const r = runsOf(el.dataset.key), n = r.v + r.c;
            el.classList.toggle('seen', n > 0);
            const st = el.querySelector('.card-state');
            if (st) { st.textContent = n ? n + (n > 1 ? ' tests' : ' test') : 'Non testé'; }
            const sp = el.querySelector('.card-split');
            if (sp) { sp.children[0].style.flexGrow = r.v; sp.children[1].style.flexGrow = r.c; }
        });

        $('side-count').textContent = done;
        $('side-bar').style.width = (total ? done / total * 100 : 0) + '%';

        if (!$('kpi-done')) { return; }
        countUp($('kpi-done'), done, firstPaint);
        countUp($('kpi-runs'), v + c, firstPaint);
        $('kpi-v').textContent = v;
        $('kpi-c').textContent = c;
        $('kpi-runs-note').textContent = (v + c) ? 'Dont ' + c + ' en mode corrigé.' : 'Aucun test pour l’instant.';
        $('ring-fg').style.strokeDashoffset = 163.36 * (1 - (total ? done / total : 0));
        const split = $('kpi-split');
        split.classList.toggle('empty', v + c === 0);
        split.children[0].style.flexGrow = v;
        split.children[1].style.flexGrow = c;

        const next = keys.find((k) => !seenKey(k));
        const link = $('kpi-next');
        if (next) {
            link.href = '?scenario=' + encodeURIComponent(next);
            $('kpi-next-title').textContent = titles[next];
            $('kpi-next-note').textContent = done ? 'Prochain scénario non testé.' : 'Premier scénario à tester.';
        } else {
            link.href = '?scenario=' + encodeURIComponent(keys[0]);
            $('kpi-next-title').textContent = 'Tout est testé';
            $('kpi-next-note').textContent = 'Rejouez un scénario dans l’autre mode.';
        }
        const cta = $('hero-cta');
        if (cta) {
            const label = $('hero-cta-text');
            if (!done) {
                label.textContent = 'Commencer par l’injection numérique';
                cta.href = '?scenario=numeric';
            } else if (next) {
                label.textContent = 'Reprendre : ' + titles[next];
                cta.href = '?scenario=' + encodeURIComponent(next);
            } else {
                label.textContent = 'Tout est testé — rejouer le premier scénario';
                cta.href = '?scenario=' + encodeURIComponent(keys[0]);
            }
        }
        applyFilter();
        firstPaint = false;
    }

    function record(mode) {
        if (!current) { return; }
        const r = runsOf(current);
        r[mode === 'corrected' ? 'c' : 'v']++;
        stats.runs[current] = r;
        write(STATS, JSON.stringify(stats));
        paint();
    }

    /* ---------- Filtres du tableau de bord ---------- */
    let filter = 'all', level = 'all';
    function applyFilter() {
        const cards = document.querySelectorAll('#cards .card[data-key]');
        if (!cards.length) { return; }
        let shown = 0;
        cards.forEach((card) => {
            const s = card.classList.contains('seen');
            const okState = filter === 'all' || (filter === 'seen' && s) || (filter === 'todo' && !s);
            const ok = okState && (level === 'all' || card.dataset.level === level);
            card.hidden = !ok;
            if (ok) { shown++; }
        });
        $('card-rules').hidden = filter !== 'all' || level !== 'all';
        $('cards-empty').hidden = shown > 0;
    }
    document.querySelectorAll('.filters button[data-filter]').forEach((b) => {
        b.addEventListener('click', () => {
            filter = b.dataset.filter;
            document.querySelectorAll('.filters button[data-filter]').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
            applyFilter();
        });
    });
    document.querySelectorAll('.filters button[data-level-filter]').forEach((b) => {
        b.addEventListener('click', () => {
            level = b.dataset.levelFilter;
            document.querySelectorAll('.filters button[data-level-filter]').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
            applyFilter();
        });
    });

    /* ---------- Halo qui suit la souris sur les cartes ---------- */
    document.querySelectorAll('.card').forEach((card) => {
        card.addEventListener('pointermove', (e) => {
            const r = card.getBoundingClientRect();
            card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
            card.style.setProperty('--my', (e.clientY - r.top) + 'px');
        });
    });

    /* ---------- Démonstration animée ---------- */
    const demo = $('demo');
    if (demo) {
        const CASES = [
            { tab: 'Numérique', p: '1 OR 1=1', bound: ':id',
              q: ['SELECT * FROM students\nWHERE id = ', ''], f: ['SELECT * FROM students\nWHERE id = ', ''],
              bad: 'Condition toujours vraie : toutes les lignes sont retournées.',
              good: 'Entrée rejetée : « 1 OR 1=1 » n’est pas un entier.' },
            { tab: 'Authentification', p: "' OR '1'='1' -- ", bound: ':username',
              q: ["SELECT id, username FROM users\nWHERE username = '", "'\n  AND password = '…'"], f: ['SELECT id, username FROM users\nWHERE username = ', ''],
              bad: 'Le commentaire « -- » supprime la vérification du mot de passe.',
              good: 'Traité comme un simple nom : aucun utilisateur ne correspond.' },
            { tab: 'UNION', p: '-1 UNION SELECT id, name, 0 FROM students', bound: ':category_id',
              q: ['SELECT id, name, price FROM products\nWHERE category_id = ', ''], f: ['SELECT id, name, price FROM products\nWHERE category_id = ', ''],
              bad: 'Des lignes de la table students apparaissent dans les produits.',
              good: 'Un entier est attendu : la saisie est rejetée avant MySQL.' }
        ];
        const esc = (s) => s.replace(/[&<>"]/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ch]));
        const hl = (s) => esc(s).replace(/\b(SELECT|FROM|WHERE|AND|UNION)\b/g, '<span class="kw">$1</span>');
        const vq = $('demo-vq'), fq = $('demo-fq'), bad = $('demo-bad'), good = $('demo-good'), cycle = $('demo-cycle');
        const tabs = $('demo-tabs');
        let idx = 0, run = 0, timer = null, auto = !reduced, raw = null, param = null;

        CASES.forEach((cs, i) => {
            const b = document.createElement('button');
            b.type = 'button'; b.className = 'tab'; b.textContent = cs.tab;
            b.setAttribute('role', 'tab');
            b.addEventListener('click', () => { auto = false; idx = i; play(); });
            tabs.appendChild(b);
        });

        const wait = (ms, id) => new Promise((res) => { timer = setTimeout(() => res(id === run), ms); });

        async function play() {
            const id = ++run;
            clearTimeout(timer);
            const cs = CASES[idx];
            Array.from(tabs.children).forEach((b, i) => b.setAttribute('aria-selected', String(i === idx)));

            vq.innerHTML = hl(cs.q[0]) + '<mark class="slot slot-raw" id="demo-raw"></mark>' + hl(cs.q[1]);
            fq.innerHTML = hl(cs.f[0]) + '<mark class="slot slot-bound">' + esc(cs.bound) + '</mark><span class="param-line" id="demo-param"></span>';
            raw = $('demo-raw'); param = $('demo-param');
            param.textContent = '-- ' + cs.bound + ' = ' + JSON.stringify(cs.p);
            bad.textContent = cs.bad; good.textContent = cs.good;
            [bad, good].forEach((n) => n.classList.remove('on'));
            cycle.classList.remove('run'); cycle.style.width = '0';

            if (reduced) {
                raw.textContent = cs.p; bad.classList.add('on'); good.classList.add('on'); param.classList.add('on');
                return;
            }
            demo.classList.add('typing');
            if (!await wait(450, id)) { return; }
            const step = Math.max(28, Math.min(80, 1600 / cs.p.length));
            for (let i = 1; i <= cs.p.length; i++) {
                raw.textContent = cs.p.slice(0, i);
                if (!await wait(step, id)) { return; }
            }
            demo.classList.remove('typing');
            if (!await wait(350, id)) { return; }
            bad.classList.add('on');
            if (!await wait(1000, id)) { return; }
            param.classList.add('on');
            if (!await wait(300, id)) { return; }
            good.classList.add('on');

            if (auto) {
                cycle.style.setProperty('--t', '5s');
                void cycle.offsetWidth; cycle.classList.add('run');
                if (!await wait(5000, id)) { return; }
                idx = (idx + 1) % CASES.length;
                play();
            }
        }
        $('demo-replay').addEventListener('click', play);
        play();
    }

    /* ---------- Recherche rapide (Ctrl/Cmd K) ---------- */
    const pal = $('palette'), pin = $('palette-input'), plist = $('palette-list');
    const isMac = /Mac|iPhone|iPad/.test(navigator.platform);
    $('cmdk-key').textContent = isMac ? '⌘ K' : 'Ctrl K';
    let entries = [], shown = [], sel = 0;
    function buildEntries() {
        entries = Array.from(document.querySelectorAll('.sidebar .navigation .nav-link')).map((a) => ({
            t: a.textContent.replace(/\s+/g, ' ').trim(), h: a.getAttribute('href')
        }));
        entries.push({ t: 'Changer de thème clair / sombre', fn: flipTheme, hint: 'Thème' });
    }
    function renderPalette() {
        const q = pin.value.trim().toLowerCase();
        shown = entries.filter((e) => e.t.toLowerCase().indexOf(q) > -1);
        sel = Math.min(sel, Math.max(0, shown.length - 1));
        plist.replaceChildren();
        if (!shown.length) {
            const li = document.createElement('li');
            li.className = 'palette-empty'; li.textContent = 'Aucun résultat.';
            plist.appendChild(li); return;
        }
        shown.forEach((e, i) => {
            const li = document.createElement('li');
            li.setAttribute('role', 'option');
            li.setAttribute('aria-selected', String(i === sel));
            li.textContent = e.t;
            if (e.hint) { const s = document.createElement('small'); s.textContent = e.hint; li.appendChild(s); }
            li.addEventListener('click', () => choose(i));
            li.addEventListener('pointermove', () => { if (sel !== i) { sel = i; renderPalette(); } });
            plist.appendChild(li);
        });
        const active = plist.children[sel];
        if (active && active.scrollIntoView) { active.scrollIntoView({ block: 'nearest' }); }
    }
    function choose(i) {
        const e = shown[i]; if (!e) { return; }
        pal.close();
        if (e.fn) { e.fn(); } else { location.href = e.h; }
    }
    function openPalette() {
        if (pal.open) { return; }
        buildEntries(); pin.value = ''; sel = 0; renderPalette(); pal.showModal(); pin.focus();
    }
    $('cmdk-open').addEventListener('click', openPalette);
    pin.addEventListener('input', () => { sel = 0; renderPalette(); });
    pin.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown') { e.preventDefault(); sel = Math.min(sel + 1, shown.length - 1); renderPalette(); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); sel = Math.max(sel - 1, 0); renderPalette(); }
        else if (e.key === 'Enter') { e.preventDefault(); choose(sel); }
    });
    pal.addEventListener('click', (e) => { if (e.target === pal) { pal.close(); } });
    document.addEventListener('keydown', (e) => {
        const typing = /^(INPUT|TEXTAREA|SELECT)$/.test((document.activeElement || {}).tagName || '');
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); openPalette(); }
        else if (e.key === '/' && !typing && !pal.open) { e.preventDefault(); openPalette(); }
    });

    /* ---------- Copie des requêtes ---------- */
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.copy-btn');
        if (!btn) { return; }
        const target = document.querySelector(btn.getAttribute('data-copy'));
        if (!target) { return; }
        const text = target.textContent;
        const done = () => {
            btn.textContent = 'Copié'; btn.classList.add('done');
            setTimeout(() => { btn.textContent = 'Copier'; btn.classList.remove('done'); }, 1500);
        };
        const fallback = () => {
            const ta = document.createElement('textarea');
            ta.value = text; ta.style.cssText = 'position:fixed;opacity:0';
            document.body.appendChild(ta); ta.select();
            try { document.execCommand('copy'); done(); } catch (err) { btn.textContent = 'Échec'; }
            document.body.removeChild(ta);
        };
        if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(text).then(done, fallback); }
        else { fallback(); }
    });

    /* ---------- Page de scénario ---------- */
    const form = $('scenario-form');
    if (form) {
        const input = $('scenario-input');
        const slot = document.querySelector('.tpl-vulnerable .slot-raw');
        if (input && slot) {
            const sync = () => { slot.textContent = input.value || 'entrée'; };
            input.addEventListener('input', sync); sync();
        }

        const modeNow = () => form.querySelector('input[name="mode"]:checked').value;
        let userRun = false;
        form.addEventListener('submit', () => { userRun = true; record(modeNow()); });
        const nav = performance.getEntriesByType('navigation')[0];
        if (new URLSearchParams(location.search).has('input') && !(nav && nav.type === 'reload')) { record(modeNow()); }

        [$('test-result'), $('sql-result')].forEach((p) => {
            new MutationObserver(() => {
                p.classList.remove('flash'); void p.offsetWidth;
                if (!reduced) { p.classList.add('flash'); }
                if (userRun && p.id === 'test-result' && innerWidth < 1100 && p.textContent.indexOf('Aucun test exécuté') < 0) {
                    p.scrollIntoView({ block: 'nearest', behavior: reduced ? 'auto' : 'smooth' });
                    userRun = false;
                }
            }).observe(p, { childList: true, characterData: true, subtree: true });
        });
    }

    paint();
})();
</script>

</body>
</html>