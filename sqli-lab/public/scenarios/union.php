<?php
require __DIR__ . '/../../src/Database.php';
require __DIR__ . '/../../src/ScenarioRunner.php';

ScenarioRunner::run(
    function (PDO $pdo, array &$c) {
        $cat = $_REQUEST['category_id'] ?? '';
        $c['sql'] = "SELECT id, name, price FROM products WHERE category_id = $cat";
        $c['rows'] = $pdo->query($c['sql'])->fetchAll();
        $c['message'] = count($c['rows']) . ' produit(s)';
    },
    function (PDO $pdo, array &$c) {
        $cat = filter_var($_REQUEST['category_id'] ?? '', FILTER_VALIDATE_INT);
        if ($cat === false || $cat < 1) {
            http_response_code(400);
            $c['sql'] = '(aucune requête exécutée)';
            $c['message'] = 'Catégorie invalide : entrée rejetée';
            return;
        }
        $c['sql'] = 'SELECT id, name, price FROM products WHERE category_id = :cat';
        $c['params'] = [':cat' => $cat];
        $s = $pdo->prepare($c['sql']);
        $s->bindValue(':cat', $cat, PDO::PARAM_INT);
        $s->execute();
        $c['rows'] = $s->fetchAll();
        $c['message'] = count($c['rows']) . ' produit(s)';
    }
);