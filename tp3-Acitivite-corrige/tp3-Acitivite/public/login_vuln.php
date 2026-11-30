<?php
// ⚠ VOLONTAIREMENT VULNÉRABLE - Activité 4 - laboratoire local uniquement
declare(strict_types=1);

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

require __DIR__ . '/db.php';

$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';
$submitted = ($_SERVER['REQUEST_METHOD'] === 'POST');
$sql = '';
$user = null;
$error = null;

if ($submitted) {
    // ← ICI la donnée devient syntaxe SQL (concaténation)
    $sql = "SELECT id, username FROM users_plain WHERE username = '$username' AND password = '$password'";
    try {
        $user = db()->query($sql)->fetch();
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $error = 'Erreur SQL (détail dans le journal serveur).';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Activité 4 - Login vulnérable</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>.vuln{border-left:4px solid var(--err)}</style>
</head>
<body>
<div class="topbar">
  <h1>Activité 4 · Contournement d'authentification</h1>
  <span>Version volontairement vulnérable</span>
  <a href="index.php">← Accueil</a>
</div>

<div class="layout">
  <aside>
    <div class="card vuln">
      <h2>Connexion</h2>
      <form method="post" action="login_vuln.php">
        <label for="username">Nom d'utilisateur</label>
        <input type="text" id="username" name="username" value="<?= e($username) ?>" autocomplete="off">
        <label for="password">Mot de passe</label>
        <input type="text" id="password" name="password" value="<?= e($password) ?>" autocomplete="off">
        <button type="submit">Se connecter</button>
      </form>
      <p class="hint">Test normal : <code>admin</code> / <code>admin123</code><br>
        Test détournement (nom) : <code>' OR '1'='1' -- </code> (espace final obligatoire), mot de passe quelconque.</p>
    </div>
  </aside>

  <main>
    <div class="card vuln">
      <h2>Requête SQL générée</h2>
      <pre><?= $submitted ? e($sql) : 'Soumettez le formulaire pour voir la requête.' ?></pre>
      <p class="hint">Avec <code>' OR '1'='1' -- </code> dans le nom : la condition devient
        <code>username = '' OR '1'='1'</code> (toujours vraie) et <code>-- </code> met en commentaire
        tout le reste, donc <code>AND password = ...</code> n'est jamais évalué.</p>
    </div>

    <div class="card">
      <h2>Résultat</h2>
      <?php if ($error): ?>
        <div class="alert err"><?= e($error) ?></div>
      <?php elseif (!$submitted): ?>
        <div class="alert info">Aucun essai pour l'instant.</div>
      <?php elseif ($user): ?>
        <div class="alert err">Connecté en tant que <b><?= e($user['username']) ?></b> (id <?= e((string)$user['id']) ?>)
          <?php if ($username !== $user['username']): ?> – authentification contournée !<?php endif; ?></div>
      <?php else: ?>
        <div class="alert empty">Identifiants invalides.</div>
      <?php endif; ?>
    </div>
  </main>
</div>
</body>
</html>