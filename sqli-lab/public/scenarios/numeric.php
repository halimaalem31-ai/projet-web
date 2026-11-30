<?php
require __DIR__ . '/../../src/Database.php';
require __DIR__ . '/../../src/ScenarioRunner.php';

ScenarioRunner::run(
    function (PDO $pdo, array &$c) {
        $id = $_REQUEST['id'] ?? '';
        $c['sql'] = "SELECT * FROM students WHERE id = $id";
        $c['rows'] = $pdo->query($c['sql'])->fetchAll();
        $c['message'] = count($c['rows']) . ' ligne(s)';
    },
    function (PDO $pdo, array &$c) {
        $id = filter_var($_REQUEST['id'] ?? '', FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            http_response_code(400);
            $c['sql'] = '(aucune requête exécutée)';
            $c['message'] = 'Identifiant invalide : entrée rejetée';
            return;
        }
        $c['sql'] = 'SELECT * FROM students WHERE id = :id';
        $c['params'] = [':id' => $id];
        $s = $pdo->prepare($c['sql']);
        $s->bindValue(':id', $id, PDO::PARAM_INT);
        $s->execute();
        $c['rows'] = $s->fetchAll();
        $c['message'] = count($c['rows']) . ' ligne(s)';
    }
);