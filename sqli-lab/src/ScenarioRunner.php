<?php

/**
 * Exécute un scénario en mode vulnérable ou corrigé et renvoie un JSON
 * consommé par public/assets/app.js.
 *
 * Contrat : chaque closure reçoit (PDO $pdo, array &$c) et remplit :
 *   $c['sql']     requête construite (affichée à l'étudiant)
 *   $c['params']  paramètres liés (mode corrigé)
 *   $c['rows']    lignes retournées
 *   $c['message'] message public
 */
final class ScenarioRunner
{
    public static function run(
        callable $vulnerable,
        callable $corrected,
        bool $leakErrorsWhenVulnerable = false
    ): void {
        $mode = (($_REQUEST['mode'] ?? '') === 'corrected') ? 'corrected' : 'vulnerable';

        $c = ['sql' => '', 'params' => [], 'rows' => [], 'message' => ''];
        $error = null;
        $status = 200;

        $start = hrtime(true);
        try {
            $pdo = Database::connect();
            $handler = ($mode === 'corrected') ? $corrected : $vulnerable;
            $handler($pdo, $c);
            $status = http_response_code() ?: 200;
        } catch (Throwable $e) {
            // Journal technique côté serveur (toujours)
            error_log('[sqli-lab] ' . get_class($e) . ' : ' . $e->getMessage()
                . ' @ ' . $e->getFile() . ':' . $e->getLine());

            $status = 500;
            if ($mode === 'vulnerable' && $leakErrorsWhenVulnerable) {
                // Fuite volontaire (scénario « erreurs »)
                $error = [
                    'leaked' => true,
                    'detail' => $e->getMessage(),
                    'file'   => $e->getFile() . ':' . $e->getLine(),
                ];
                $c['message'] = 'Erreur SQL affichée à l’utilisateur';
            } else {
                // Message public générique
                $error = ['leaked' => false, 'detail' => 'Une erreur est survenue.'];
                $c['message'] = 'Erreur interne (détails journalisés côté serveur)';
            }
        }
        $elapsedMs = (int) round((hrtime(true) - $start) / 1_000_000);

        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode([
            'mode'       => $mode,
            'sql'        => $c['sql'],
            'params'     => $c['params'],
            'rows'       => $c['rows'],
            'message'    => $c['message'],
            'error'      => $error,
            'elapsed_ms' => $elapsedMs,
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }
}