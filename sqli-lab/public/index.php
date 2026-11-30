
<?php
$scenarios = [
    'auth' => [
        'title' => 'Authentification',
        'description' => 'Étudier les risques liés aux requêtes SQL utilisées lors de la connexion.',
        'icon' => '01'
    ],
    'numeric' => [
        'title' => 'Injection numérique',
        'description' => 'Comprendre les risques liés aux paramètres numériques.',
        'icon' => '02'
    ],
    'union' => [
        'title' => 'UNION',
        'description' => 'Étudier la combinaison de résultats provenant de requêtes SQL.',
        'icon' => '03'
    ],
    'errors' => [
        'title' => 'Erreurs SQL',
        'description' => 'Comprendre les informations révélées par les erreurs SQL.',
        'icon' => '04'
    ],
    'blind_boolean' => [
        'title' => 'Blind booléenne',
        'description' => 'Observer les réponses conditionnelles de l’application.',
        'icon' => '05'
    ],
    'blind_time' => [
        'title' => 'Blind temporelle',
        'description' => 'Comparer les temps de réponse dans le laboratoire.',
        'icon' => '06'
    ],
    'order_by' => [
        'title' => 'ORDER BY',
        'description' => 'Comprendre la sécurisation des éléments utilisés pour le tri.',
        'icon' => '07'
    ]
];

$selected = $_GET['scenario'] ?? '';
$isValid = array_key_exists($selected, $scenarios);
$current = $isValid ? $scenarios[$selected] : null;

function escape($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="SQLi-Lab">
    <meta name="description" content="Laboratoire pédagogique de sécurité des applications web">
    <title>SQLi-Lab | Security Laboratory</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

<div class="app-container">

    <!-- MENU LATERAL -->
    <aside class="sidebar">

        <div class="brand">
            <div class="brand-logo">S</div>
            <div class="brand-text">
                <h2>SQLi-Lab</h2>
                <span>SECURITY LABORATORY</span>
            </div>
        </div>

        <div class="sidebar-section">
            <p class="sidebar-heading">MENU PRINCIPAL</p>

            <nav class="navigation">
                <a href="index.php"
                   class="<?= !$isValid ? 'active' : '' ?>">
                    <span class="nav-icon">⌂</span>
                    Tableau de bord
                </a>
            </nav>
        </div>

        <div class="sidebar-section">
            <p class="sidebar-heading">SCÉNARIOS SQL INJECTION</p>

            <nav class="navigation">
                <?php foreach ($scenarios as $key => $scenario): ?>
                    <a href="?scenario=<?= escape($key) ?>"
                       class="<?= $selected === $key ? 'active' : '' ?>">

                        <span class="scenario-number">
                            <?= escape($scenario['icon']) ?>
                        </span>

                        <?= escape($scenario['title']) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>

        <div class="sidebar-bottom">
            <div class="connection-status">
                <span class="status-indicator"></span>
                <div>
                    <strong>Environnement local</strong>
                    <small>Laboratoire actif</small>
                </div>
            </div>

            <p class="sidebar-version">SQLi-Lab · Version 1.0</p>
        </div>

    </aside>

    <!-- CONTENU PRINCIPAL -->
    <main class="main-content">

        <!-- BARRE SUPERIEURE -->
        <header class="topbar">

            <div class="breadcrumb">
                <span>SQLi-Lab</span>
                <span>/</span>
                <strong>
                    <?= $isValid ? escape($current['title']) : 'Tableau de bord' ?>
                </strong>
            </div>

            <div class="topbar-right">
                <span class="local-badge">
                    <span class="status-indicator"></span>
                    LOCAL ENVIRONMENT
                </span>
            </div>

        </header>

        <div class="page-content">

            <?php if (!$isValid): ?>

                <!-- TABLEAU DE BORD -->

                <section class="welcome-section">

                    <div class="welcome-text">
                        <span class="section-tag">WEB APPLICATION SECURITY</span>

                        <h1>Bienvenue dans <span>SQLi-Lab</span></h1>

                        <p>
                            Une plateforme pédagogique pour comprendre les injections SQL,
                            analyser les comportements vulnérables et découvrir les
                            méthodes de protection.
                        </p>
                    </div>

                    <div class="welcome-icon">
                        <span>SQL</span>
                        <small>SECURITY</small>
                    </div>

                </section>

                <!-- STATISTIQUES -->

                <section class="statistics">

                    <article class="stat-card">
                        <div class="stat-icon">01</div>
                        <div>
                            <p>Scénarios disponibles</p>
                            <h2>07</h2>
                        </div>
                    </article>

                    <article class="stat-card">
                        <div class="stat-icon">02</div>
                        <div>
                            <p>Modes d'exécution</p>
                            <h2>02</h2>
                        </div>
                    </article>

                    <article class="stat-card">
                        <div class="stat-icon">03</div>
                        <div>
                            <p>Base de données</p>
                            <h2>MySQL</h2>
                        </div>
                    </article>

                </section>

                <!-- CARTES DES SCENARIOS -->

                <section class="scenarios-section">

                    <div class="section-header">
                        <div>
                            <span class="section-tag">EXPÉRIMENTATION</span>
                            <h2>Scénarios disponibles</h2>
                            <p>Sélectionnez un scénario pour commencer l'étude.</p>
                        </div>

                        <span class="scenario-count">07 SCÉNARIOS</span>
                    </div>

                    <div class="scenario-grid">

                        <?php foreach ($scenarios as $key => $scenario): ?>

                            <a class="scenario-card"
                               href="?scenario=<?= escape($key) ?>">

                                <div class="scenario-card-top">
                                    <span class="scenario-number">
                                        <?= escape($scenario['icon']) ?>
                                    </span>

                                    <span class="card-arrow">↗</span>
                                </div>

                                <h3><?= escape($scenario['title']) ?></h3>

                                <p><?= escape($scenario['description']) ?></p>

                                <div class="scenario-card-footer">
                                    <span>Explorer le scénario</span>
                                    <span>→</span>
                                </div>

                            </a>

                        <?php endforeach; ?>

                    </div>

                </section>

                <!-- INFORMATION -->

                <section class="information-panel">
                    <div class="information-symbol">i</div>
                    <div>
                        <h3>À propos du laboratoire</h3>
                        <p>
                            Les expérimentations sont limitées à cet environnement
                            Docker local et utilisent exclusivement des données fictives.
                        </p>
                    </div>
                </section>

            <?php else: ?>

                <!-- PAGE D'UN SCENARIO -->

                <section class="scenario-intro">

                    <span class="section-tag">SCÉNARIO PÉDAGOGIQUE</span>

                    <h1><?= escape($current['title']) ?></h1>

                    <p><?= escape($current['description']) ?></p>

                </section>

                <!-- FORMULAIRE DE TEST -->

                <section class="panel test-panel">

                    <div class="panel-heading">
                        <div>
                            <span class="section-tag">CONFIGURATION</span>
                            <h2>Exécuter une expérimentation</h2>
                        </div>

                        <span class="panel-number">
                            SCÉNARIO <?= escape($current['icon']) ?>
                        </span>
                    </div>

                    <form id="scenario-form">

                        <input type="hidden"
                               name="scenario"
                               value="<?= escape($selected) ?>">

                        <div class="form-group">

                            <label>Mode d'exécution</label>

                            <div class="mode-selector">

                                <label class="mode-option vulnerable-mode">
                                    <input type="radio"
                                           name="mode"
                                           value="vulnerable"
                                           checked>

                                    <span>
                                        <strong>Mode vulnérable</strong>
                                        <small>Comportement non sécurisé simulé</small>
                                    </span>
                                </label>

                                <label class="mode-option corrected-mode">
                                    <input type="radio"
                                           name="mode"
                                           value="corrected">

                                    <span>
                                        <strong>Mode corrigé</strong>
                                        <small>Comportement avec protection</small>
                                    </span>
                                </label>

                            </div>

                        </div>

                        <div class="form-group">

                            <label for="scenario-input">
                                Entrée de test
                            </label>

                            <input
                                type="text"
                                id="scenario-input"
                                name="input"
                                placeholder="Saisir une valeur de test..."
                                autocomplete="off"
                            >

                            <small class="input-help">
                                Utilisez uniquement les données et valeurs
                                prévues pour le laboratoire.
                            </small>

                        </div>

                        <button type="submit" id="run-button">
                            <span>▶</span>
                            Exécuter le test
                        </button>

                    </form>

                </section>

                <!-- RESULTATS -->

                <section class="results-section">

                    <div class="panel result-panel">

                        <div class="panel-heading">
                            <div>
                                <span class="section-tag">ANALYSE SQL</span>
                                <h2>Requête représentée</h2>
                            </div>
                        </div>

                        <pre id="sql-result">En attente d'une expérimentation...</pre>

                    </div>

                    <div class="panel result-panel">

                        <div class="panel-heading">
                            <div>
                                <span class="section-tag">OBSERVATION</span>
                                <h2>Résultat du test</h2>
                            </div>
                        </div>

                        <div id="test-result">
                            <p>Aucun test exécuté.</p>
                        </div>

                    </div>

                </section>

                <!-- EXPLICATION -->

                <section class="panel explanation-panel">

                    <div class="panel-heading">
                        <div>
                            <span class="section-tag">APPRENTISSAGE</span>
                            <h2>Explication pédagogique</h2>
                        </div>
                    </div>

                    <div id="explanation">
                        <p>
                            Exécutez une expérimentation pour afficher
                            l'analyse et l'explication de la protection.
                        </p>
                    </div>

                </section>

                <a href="index.php" class="back-link">
                    ← Retour au tableau de bord
                </a>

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
