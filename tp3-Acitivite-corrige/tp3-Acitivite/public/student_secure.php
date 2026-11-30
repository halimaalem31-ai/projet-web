<?php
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
$id       = null;
$raw      = (string)($_GET['id'] ?? '');

// 1. Connexion PDO avec gestion des exceptions
try {
    require __DIR__ . '/db.php';
    $pdo = db();
} catch (PDOException $ex) {
    http_response_code(500);
    error_log($ex->getMessage());                 // détail : journal serveur
    $error = 'Erreur de connexion à la base.';    // message générique : client
}

if ($pdo !== null) {
    try {
        // Liste pour le menu de sélection (aucune entrée utilisateur ici)
        $all = $pdo->query('SELECT id, name FROM students ORDER BY id')->fetchAll();

        // 2. Lecture du paramètre id depuis $_GET
        if ($raw !== '') {
            $searched = true;
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

            if ($id === false || $id === null || $id < 1) {
                http_response_code(400);
                $error = 'Identifiant invalide : un entier positif est attendu (exemple : 1).';
                $id = null;
            } else {
                // 3. SELECT sur students : requête préparée
                $stmt = $pdo->prepare('SELECT id, name, email, department FROM students WHERE id = :id');
                $stmt->bindValue(':id', $id, PDO::PARAM_INT);
                $stmt->execute();
                $students = $stmt->fetchAll();
            }
        }
    } catch (PDOException $ex) {
        http_response_code(500);
        error_log($ex->getMessage());
        $error = 'Erreur lors de la recherche.';
    }
}

$status = http_response_code() ?: 200;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Activité 3 - Recherche sécurisée</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="topbar">
  <h1>Recherche d'étudiant · version sécurisée</h1>
  <span>TP3 · Activité 3 · PDO + validation + requête préparée</span>
  <a href="index.php">← Accueil</a>
</div>

<div class="layout">
  <!-- Colonne gauche : sélection de l'identifiant -->
  <aside>
    <div class="card">
      <h2>Choisir un étudiant</h2>
      <form method="get" action="student_secure.php" id="pick">
        <label for="sel">Liste des étudiants</label>
        <select id="sel" name="id">
          <option value="">— sélectionner —</option>
          <?php foreach ($all as $row): ?>
            <option value="<?= e((string)$row['id']) ?>" <?= ($id === (int)$row['id']) ? 'selected' : '' ?>>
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
      <form method="get" action="student_secure.php">
        <label for="manual">Identifiant (modifiable librement)</label>
        <div class="row">
          <input type="text" id="manual" name="id" value="<?= e($raw) ?>" placeholder="ex : 1" autocomplete="off">
          <button type="submit">OK</button>
        </div>
        <p class="hint">Champ texte volontairement libre : essayez <code>abc</code> ou <code>0</code> pour voir la validation (erreur 400).</p>
      </form>
    </div>

    <div class="card">
      <h2>Accès rapide</h2>
      <ul class="quick">
        <?php foreach ($all as $row): ?>
          <li><a href="student_secure.php?id=<?= (int)$row['id'] ?>" class="<?= ($id === (int)$row['id']) ? 'active' : '' ?>">
            <span><?= e($row['name']) ?></span><small>id=<?= (int)$row['id'] ?></small></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </aside>

  <!-- Colonne droite : résultats -->
  <main>
    <div class="card">
      <h2>Résultat</h2>
      <?php if ($error): ?>
        <div class="alert err"><?= e($error) ?></div>
      <?php elseif (!$searched): ?>
        <div class="alert info">Choisissez un étudiant dans la liste ou saisissez un identifiant.</div>
      <?php elseif (!$students): ?>
        <div class="alert empty">Aucun étudiant trouvé pour l'identifiant <?= (int)$id ?>.</div>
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
      <h2>Requête SQL (structure ≠ valeur)</h2>
      <pre>SELECT id, name, email, department
FROM students
WHERE id = :id</pre>
      <p class="hint">Valeur liée séparément (PARAM_INT) :
        <strong><?= $id !== null ? ':id = ' . (int)$id : 'aucune (id absent ou invalide)' ?></strong></p>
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
