<?php
// ⚠ VOLONTAIREMENT VULNÉRABLE - Activité 6 (erreurs) - laboratoire local uniquement
declare(strict_types=1);

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

require __DIR__ . '/db.php';

$prefix   = "SELECT * FROM students WHERE name = '";
$suffix   = "'";
$name     = $_GET['name'] ?? '';
$sql      = $prefix . $name . $suffix;     // ← ICI la donnée devient syntaxe SQL
$rows     = [];
$pdoError = null;                          // message PDO brut, affiché volontairement
$searched = ($name !== '');

if ($searched) {
    try {
        $rows = db()->query($sql)->fetchAll();
    } catch (PDOException $ex) {
        // ⚠ Faille étudiée : le détail technique est renvoyé au client au lieu d'être
        // uniquement journalisé côté serveur.
        $pdoError = $ex->getMessage();
        error_log($ex->getMessage());
    }
}

$examples = [
    ['Ahmed Benali', 'normal'],
    ["Ahmed' --",    'commentaire'],
    ["'",            "guillemet seul : erreur de syntaxe"],
    ["x' OR '1'='1", 'injection sans erreur'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Activité 6 - Erreurs vulnérable</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>mark{background:#ffe08a;color:#1d2433;padding:0 3px;border-radius:3px}
         .vuln{border-left:4px solid var(--err)}
         .errbox{white-space:pre-wrap;font-family:ui-monospace,Consolas,monospace;font-size:13px}</style>
</head>
<body>
<div class="topbar">
  <h1>Activité 6 · Injection fondée sur les erreurs</h1>
  <span>Version volontairement vulnérable</span>
  <a href="index.php">← Accueil</a>
</div>

<div class="layout">
  <aside>
    <div class="card vuln">
      <h2>Recherche par nom</h2>
      <form method="get" action="errors_vuln.php">
        <label for="name">Paramètre name (non échappé)</label>
        <div class="row">
          <input type="text" id="name" name="name" value="<?= e((string)$name) ?>" autocomplete="off">
          <button type="submit">Tester</button>
        </div>
      </form>
    </div>
    <div class="card">
      <h2>Essais rapides</h2>
      <ul class="quick">
        <?php foreach ($examples as [$payload, $label]): ?>
          <li><a href="errors_vuln.php?name=<?= rawurlencode($payload) ?>">
            <span><?= e($payload) ?></span><small><?= e($label) ?></small></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </aside>

  <main>
    <div class="card vuln">
      <h2>Requête SQL construite</h2>
      <pre><?= e($prefix) ?><mark><?= e((string)$name) ?></mark><?= e($suffix) ?></pre>
      <p class="hint">Une simple apostrophe dans <code>name</code> ferme la chaîne SQL trop tôt :
        la syntaxe devient invalide et MySQL renvoie une erreur.</p>
    </div>

    <?php if ($pdoError): ?>
    <div class="card vuln">
      <h2>Message renvoyé au client (faille)</h2>
      <div class="alert err errbox"><?= e($pdoError) ?></div>
      <p class="hint">Ce message peut révéler : le nom de la table, le nom des colonnes,
        le fragment de requête fautif, parfois la version du moteur SQL. Toute information
        utile à un attaquant pour affiner son injection.</p>
    </div>
    <?php endif; ?>

    <div class="card">
      <h2>Résultat (<?= count($rows) ?> ligne<?= count($rows) > 1 ? 's' : '' ?>)</h2>
      <?php if (!$searched): ?>
        <div class="alert info">Saisissez une valeur ou utilisez les essais rapides.</div>
      <?php elseif ($pdoError): ?>
        <div class="alert empty">Aucun résultat (erreur SQL ci-dessus).</div>
      <?php elseif (!$rows): ?>
        <div class="alert empty">Aucune ligne retournée.</div>
      <?php else: ?>
        <table>
          <tr><th>ID</th><th>Nom</th><th>Email</th><th>Département</th></tr>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= e((string)$r['id']) ?></td>
              <td><?= e($r['name']) ?></td>
              <td><?= e($r['email']) ?></td>
              <td><?= e($r['department']) ?></td>
            </tr>
          <?php endforeach; ?>
        </table>
      <?php endif; ?>
    </div>
  </main>
</div>
</body>
</html>