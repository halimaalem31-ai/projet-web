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
        'samples'     => ['1', "-1 UNION SELECT 101, 'Produit fictif', 99.99","-1 UNION SELECT name, email, department from students","-1 UNION SELECT id, name, 0 FROM students"]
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
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="SUEgRG9uZQ==">
    <meta name="description" content="Laboratoire pédagogique de sécurité des applications web">
    <title><?= $isValid ? escape($current['title']) . ' · ' : '' ?>SQLi-Lab</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body class="<?= $isValid ? 'is-scenario' : 'is-home' ?>">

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

            <p class="sidebar-heading">Scénarios</p>

            <?php foreach ($scenarios as $key => $scenario): ?>
                <a href="?scenario=<?= escape($key) ?>"
                   class="nav-link <?= $selected === $key ? 'active' : '' ?>"
                   <?= $selected === $key ? 'aria-current="page"' : '' ?>>
                    <span class="scenario-number"><?= escape($scenario['icon']) ?></span>
                    <?= escape($scenario['title']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-bottom">
            <div class="connection-status">
                <span class="status-indicator" aria-hidden="true"></span>
                <div>
                    <strong>Environnement local</strong>
                    <small>Docker · données fictives</small>
                </div>
            </div>
            <p class="sidebar-version">Version 1.0</p>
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
                <span class="local-badge"><span class="status-indicator" aria-hidden="true"></span>Local uniquement</span>
            </div>

        </header>

        <div class="page-content">

            <?php if (!$isValid): ?>

                <!-- TABLEAU DE BORD -->

                <section class="hero">

                    <div class="hero-text">
                        <p class="section-tag">Sécurité des applications web</p>
                        <h1>Une donnée ne doit jamais devenir une instruction.</h1>
                        <p class="lead">
                            SQLi-Lab montre ce qui se passe quand une entrée utilisateur est
                            collée dans une requête SQL, puis ce que change une requête
                            préparée. Chaque scénario se teste dans les deux modes.
                        </p>
                        <div class="hero-actions">
                            <a class="btn btn-primary" href="?scenario=numeric">Commencer par l’injection numérique</a>
                            <a class="btn btn-ghost" href="#registre">Voir les 7 scénarios</a>
                        </div>
                    </div>

                    <div class="contrast" aria-label="Comparaison entre requête vulnérable et corrigée">

                        <div class="contrast-row is-bad">
                            <span class="contrast-tag">Vulnérable</span>
                            <pre><code><span class="kw">SELECT</span> * <span class="kw">FROM</span> students
<span class="kw">WHERE</span> id = <mark class="slot slot-raw">1 OR 1=1</mark></code></pre>
                            <p>L’entrée est concaténée : elle est lue comme de la syntaxe et la condition devient toujours vraie.</p>
                        </div>

                        <div class="contrast-row is-good">
                            <span class="contrast-tag">Corrigé</span>
                            <pre><code><span class="kw">SELECT</span> * <span class="kw">FROM</span> students
<span class="kw">WHERE</span> id = <mark class="slot slot-bound">:id</mark></code></pre>
                            <p>L’entrée est validée puis liée comme valeur : elle ne peut pas modifier la structure de la requête.</p>
                        </div>

                    </div>

                </section>

                <section class="facts" aria-label="Chiffres clés">
                    <div><strong>7</strong><span>scénarios d’injection</span></div>
                    <div><strong>2</strong><span>modes : vulnérable et corrigé</span></div>
                    <div><strong>PHP + PDO</strong><span>sur MySQL, sous Docker</span></div>
                </section>

                <section class="registry" id="registre">

                    <div class="section-header">
                        <h2>Scénarios</h2>
                        <p>Choisissez un scénario pour lire la requête, tester une entrée et comparer les deux modes.</p>
                    </div>

                    <div class="registry-list">
                        <?php foreach ($scenarios as $key => $scenario): ?>
                            <a class="registry-row" href="?scenario=<?= escape($key) ?>">
                                <span class="scenario-number"><?= escape($scenario['icon']) ?></span>
                                <span class="registry-main">
                                    <strong><?= escape($scenario['title']) ?></strong>
                                    <span><?= escape($scenario['description']) ?></span>
                                </span>
                                <span class="registry-entry"><?= escape($scenario['entry']) ?></span>
                                <svg class="registry-chevron" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                            </a>
                        <?php endforeach; ?>
                    </div>

                </section>

                <section class="rules">
                    <h3>Règles du laboratoire</h3>
                    <ul>
                        <li>Exécution locale uniquement, dans Docker.</li>
                        <li>Données fictives et base réinitialisable.</li>
                        <li>Compte MySQL à droits restreints.</li>
                        <li>Ne jamais déployer cette application en production.</li>
                    </ul>
                </section>

            <?php else: ?>

                <!-- PAGE D'UN SCÉNARIO -->

                <section class="scenario-intro">
                    <p class="section-tag">Scénario <?= escape($current['icon']) ?> sur 07</p>
                    <h1><?= escape($current['title']) ?></h1>
                    <p class="lead"><?= escape($current['description']) ?></p>
                    <p class="entry-point">
                        <span>Point d’entrée</span>
                        <code><?= escape($current['entry']) ?></code>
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
                            <p class="query-caption">Gabarit vulnérable</p>
                            <pre><code><?= renderQuery($current['vuln'], '<mark class="slot slot-raw">entrée</mark>') ?></code></pre>
                        </div>

                        <div class="query-template tpl-corrected">
                            <p class="query-caption">Gabarit corrigé</p>
                            <pre><code><?= renderQuery($current['fixed'], '<mark class="slot slot-bound">' . escape($current['bound']) . '</mark>') ?></code></pre>
                        </div>

                        <p class="result-label">Requête construite avec votre entrée</p>
                        <pre id="sql-result" class="sql-output">En attente d'une expérimentation...</pre>

                    </div>

                    <div class="panel result-panel">

                        <div class="panel-heading">
                            <h2>Résultat du test</h2>
                        </div>

                        <div id="test-result" class="test-result">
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

                <a href="index.php" class="back-link">Retour au tableau de bord</a>

            <?php endif; ?>

        </div>

        <footer class="footer">
            <span>SQLi-Lab © 2026</span>
            <span>Laboratoire pédagogique de sécurité web</span>
        </footer>

    </main>

</div>

<script src="assets/app.js"></script>

</body>
</html>