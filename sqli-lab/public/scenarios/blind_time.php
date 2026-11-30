<?php
require __DIR__ . '/../../src/Database.php';
require __DIR__ . '/../../src/ScenarioRunner.php';

ScenarioRunner::run(
    function (PDO $pdo, array &$c) {
        $id = $_REQUEST['id'] ?? '';
        $c['sql'] = "SELECT id FROM products WHERE id = $id";
        $pdo->query($c['sql'])->fetch();
        $c['message'] = 'Requête traitée.';            // réponse identique ; seul le temps varie
    },
    function (PDO $pdo, array &$c) {
        $id = filter_var($_REQUEST['id'] ?? '', FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) { $c['sql'] = '(aucune requête)'; $c['message'] = 'Requête traitée.'; return; }
        $c['sql'] = 'SELECT id FROM products WHERE id = :id';
        $c['params'] = [':id' => $id];
        $s = $pdo->prepare($c['sql']); $s->bindValue(':id', $id, PDO::PARAM_INT); $s->execute(); $s->fetch();
        $c['message'] = 'Requête traitée.';
    }
);