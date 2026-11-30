<?php
// ACTIVITÉ 1 - Recherche d'étudiant (version SANS sécurisation)
// Même interface que la version sécurisée, mais : pas de validation, pas de requête préparée.
declare(strict_types=1);

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

$pdo      = null;
$all      = [];      // liste complète pour la sélection
$students = [];      // résultat de la recherche
$searched = false;
$error    = null;
$raw      = (string)($_GET['id'] ?? '');                 // entrée brute, non validée
$prefix   = 'SELECT id, name, email, department FROM students WHERE id = ';
$sql      = $prefix . $raw;                              // concaténation directe
$selected = ctype_digit($raw) ? (int)$raw : null;        // seulement pour l'affichage (liste)

// 1. Connexion PDO
try {
    require __DIR__ . '/db.php';
    $pdo = db();
} catch (PDOException $ex) {
    http_response_code(500);
    error_log($ex->getMessage());
    $error = 'Erreur de connexion à la base.';
}

if ($pdo !== null) {
    try {
        // Liste pour le menu de sélection
        $all = $pdo->query('SELECT id, name FROM students ORDER BY id')->fetchAll();

        // 2. Lecture du paramètre id et exécution directe (aucune validation)
        if ($raw !== '') {
            $searched = true;
            $students = $pdo->query($sql)->fetchAll();   // query() : aucune séparation structure/valeur
        }
    } catch (PDOException $ex) {
        http_response_code(500);
        error_log($ex->getMessage());
        $error = 'Erreur SQL (détail dans le journal serveur).';
    }
}

$status = http_response_code() ?: 200;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Activité 1 - Recherche d'étudiant</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>mark{background:#ffe08a;color:#1d2433;padding:0 3px;border-radius:3px}</style>
</head>
<body>
<div class="topbar">
  <h1>Recherche d'étudiant</h1>
  <span>TP3 · Activité 1 · PHP – PDO – MySQL (Docker) · sans sécurisation</span>
  <a href="index.php">← Accueil</a>
</div>

<div class="layout">
  <!-- Colonne gauche : sélection de l'identifiant -->
  <aside>
    <div class="card">
      <h2>Choisir un étudiant</h2>
      <form method="get" action="student.php" id="pick">
        <label for="sel">Liste des étudiants</label>
        <select id="sel" name="id">
          <option value="">— sélectionner —</option>
          <?php foreach ($all as $row): ?>
            <option value="<?= e((string)$row['id']) ?>" <?= ($selected === (int)$row['id']) ? 'selected' : '' ?>>
              #<?= e((string)$row['id']) ?> · <?= e($row['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <p class="hint">La recherche se lance dès que vous choisissez.</p>
        <noscript><button type="submit">Rechercher</button></noscript>
      </form>
    </div>

    <div class="card">
      <h2>Saisie manuelle de l'id</h2>
      <form method="get" action="student.php">
        <label for="manual">Identifiant (modifiable librement)</label>
        <div class="row">
          <input type="text" id="manual" name="id" value="<?= e($raw) ?>" placeholder="ex : 1" autocomplete="off">
          <button type="submit">OK</button>
        </div>
        <p class="hint">Aucun contrôle côté serveur : la valeur saisie est envoyée telle quelle à la base.</p>
      </form>
    </div>

    <div class="card">
      <h2>Accès rapide</h2>
      <ul class="quick">
        <?php foreach ($all as $row): ?>
          <li><a href="student.php?id=<?= (int)$row['id'] ?>" class="<?= ($selected === (int)$row['id']) ? 'active' : '' ?>">
            <span><?= e($row['name']) ?></span><small>id=<?= (int)$row['id'] ?></small></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </aside>

  <!-- Colonne droite : résultats -->
  <main>
    <div class="card">
      <h2>Résultat (<?= count($students) ?> ligne<?= count($students) > 1 ? 's' : '' ?>)</h2>
      <?php if ($error): ?>
        <div class="alert err"><?= e($error) ?></div>
      <?php elseif (!$searched): ?>
        <div class="alert info">Choisissez un étudiant dans la liste ou saisissez un identifiant.</div>
      <?php elseif (!$students): ?>
        <div class="alert empty">Aucun étudiant trouvé pour « <?= e($raw) ?> ».</div>
      <?php else: ?>
        <?php foreach ($students as $s): ?>
          <div class="profile">
            <div class="avatar"><?= e(mb_strtoupper(mb_substr($s['name'], 0, 1))) ?></div>
            <div>
              <h3><?= e($s['name']) ?></h3>
              <span class="badge"><?= e($s['department']) ?></span>
            </div>
          </div>
          <table>
            <tr><th>ID</th><th>Nom</th><th>Email</th><th>Département</th></tr>
            <tr>
              <td><?= e((string)$s['id']) ?></td>
              <td><?= e($s['name']) ?></td>
              <td><?= e($s['email']) ?></td>
              <td><?= e($s['department']) ?></td>
            </tr>
          </table>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="card">
      <h2>Requête SQL construite</h2>
      <pre><?= e($prefix) ?><mark><?= e($raw !== '' ? $raw : '…') ?></mark></pre>
      <p class="hint">Surligné : la valeur reçue, collée directement dans la requête (concaténation, <code>query()</code>).</p>
    </div>

    <div class="card">
      <h2>Requête HTTP</h2>
      <dl class="kv">
        <dt>Méthode</dt><dd><?= e($_SERVER['REQUEST_METHOD'] ?? 'GET') ?></dd>
        <dt>Paramètre reçu</dt><dd>id = "<?= e($raw) ?>"</dd>
        <dt>Statut</dt><dd class="status-<?= (int)$status ?>"><?= (int)$status ?></dd>
      </dl>
      <p class="hint">Comparez avec F12 › Network.</p>
    </div>
  </main>
</div>

<script>
  document.getElementById('sel').addEventListener('change', function () {
    if (this.value !== '') { document.getElementById('pick').submit(); }
  });
</script>
</body>
</html>
