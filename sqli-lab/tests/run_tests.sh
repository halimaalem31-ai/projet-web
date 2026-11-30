#!/usr/bin/env bash
# Protocole de tests reproductible (matrice de validation du TP).
# Usage : docker compose up -d --build && bash tests/run_tests.sh
BASE="${BASE:-http://127.0.0.1:8081}"
PASS=0; FAIL=0

# req <scénario> <mode> [options curl...]  ->  BODY, CODE, TIME
req() {
  local s="$1" m="$2"; shift 2
  local out
  out=$(curl -s -X POST "$BASE/scenarios/$s.php" --data-urlencode "mode=$m" "$@" \
        -w $'\n%{http_code} %{time_total}')
  BODY="${out%$'\n'*}"
  local tail="${out##*$'\n'}"
  CODE="${tail% *}"; TIME="${tail#* }"
}

check() { # check <description> <commande de test...>
  local d="$1"; shift
  if "$@"; then echo "  [OK]   $d"; PASS=$((PASS+1)); else echo "  [FAIL] $d"; FAIL=$((FAIL+1)); fi
}
has()    { grep -qF -- "$1" <<<"$BODY"; }
hasnt()  { ! grep -qF -- "$1" <<<"$BODY"; }
rows()   { grep -o "\"$1\":" <<<"$BODY" | wc -l | tr -d ' '; }
rows_eq(){ [ "$(rows "$1")" -eq "$2" ]; }
code_eq(){ [ "$CODE" = "$1" ]; }
slower() { awk -v t="$TIME" 'BEGIN{exit !(t >= 0.9)}'; }
faster() { awk -v t="$TIME" 'BEGIN{exit !(t < 0.7)}'; }

echo "Attente du serveur ($BASE)…"
for i in $(seq 1 60); do
  [ "$(curl -s -o /dev/null -w '%{http_code}' "$BASE/index.php")" = "200" ] && break
  sleep 2
done

echo; echo "== 02 Numérique =="
req numeric vulnerable --data-urlencode "id=1";          check "vuln  id=1       -> 1 ligne"      rows_eq name 1
req numeric vulnerable --data-urlencode "id=1 OR 1=1";   check "vuln  1 OR 1=1   -> sélection élargie (3)" rows_eq name 3
req numeric corrected  --data-urlencode "id=1";          check "corr. id=1       -> 1 ligne"      rows_eq name 1
req numeric corrected  --data-urlencode "id=1 OR 1=1";   check "corr. 1 OR 1=1   -> rejeté (HTTP 400)" code_eq 400
                                                         check "corr. 1 OR 1=1   -> 0 ligne"      rows_eq name 0
req numeric corrected  --data-urlencode "id=abc";        check "corr. abc        -> rejeté (HTTP 400)" code_eq 400

echo; echo "== 01 Authentification =="
req auth vulnerable --data-urlencode "username=' OR '1'='1' -- " --data-urlencode "password="
                                                         check "vuln  contournement -> RÉUSSIE" has "Authentification RÉUSSIE"
req auth corrected  --data-urlencode "username=' OR '1'='1' -- " --data-urlencode "password="
                                                         check "corr. contournement -> refusé"  has "Identifiants invalides"
req auth corrected  --data-urlencode "username=admin" --data-urlencode "password=Admin#2026"
                                                         check "corr. identifiants valides -> RÉUSSIE" has "Authentification RÉUSSIE"
req auth corrected  --data-urlencode "username=admin" --data-urlencode "password=mauvais"
                                                         check "corr. mauvais mot de passe -> refusé" has "Identifiants invalides"

echo; echo "== 03 UNION =="
req union vulnerable --data-urlencode "category_id=1";   check "vuln  catégorie 1 -> 3 produits" rows_eq name 3
req union vulnerable --data-urlencode "category_id=-1 UNION SELECT 101, 'Produit fictif', 99.99"
                                                         check "vuln  UNION -> ligne injectée" has "Produit fictif"
req union corrected  --data-urlencode "category_id=-1 UNION SELECT 101, 'Produit fictif', 99.99"
                                                         check "corr. UNION -> aucune donnée injectée" hasnt "Produit fictif"
                                                         check "corr. UNION -> rejeté (HTTP 400)" code_eq 400

echo; echo "== 04 Erreurs =="
req errors vulnerable --data-urlencode "name='";         check "vuln  ' -> erreur SQL exposée" has "SQLSTATE"
req errors corrected  --data-urlencode "name='";         check "corr. ' -> aucune interprétation SQL" hasnt "SQLSTATE"
                                                         check "corr. ' -> 0 résultat" has "0 résultat"
req errors corrected  --data-urlencode "name=Sara Mansouri"; check "corr. valeur normale -> 1 résultat" has "1 résultat"

echo; echo "== 05 Blind booléenne =="
req blind_boolean vulnerable --data-urlencode "id=1 AND 1=1"; check "vuln  condition vraie -> trouvé"     has "Produit trouvé"
req blind_boolean vulnerable --data-urlencode "id=1 AND 1=2"; check "vuln  condition fausse -> introuvable" has "Produit introuvable"
req blind_boolean corrected  --data-urlencode "id=1 AND 1=1"; check "corr. pas d'inférence (rejeté)"      has "Produit introuvable"
req blind_boolean corrected  --data-urlencode "id=1";         check "corr. id=1 -> trouvé"                has "Produit trouvé"

echo; echo "== 06 Blind temporelle =="
req blind_time vulnerable --data-urlencode "id=1";            check "vuln  id=1 -> pas de retard"  faster
req blind_time vulnerable --data-urlencode "id=1 AND SLEEP(1)"; check "vuln  SLEEP(1) -> retard ≥ 0,9 s" slower
req blind_time corrected  --data-urlencode "id=1 AND SLEEP(1)"; check "corr. SLEEP(1) -> aucun retard"   faster

echo; echo "== 07 ORDER BY =="
req order_by vulnerable --data-urlencode "sort=price DESC"; check "vuln  structure modifiable (price DESC)" has "ORDER BY price DESC"
req order_by corrected  --data-urlencode "sort=price DESC"; check "corr. valeur hors liste -> tri par défaut" has "ORDER BY name ASC"
req order_by corrected  --data-urlencode "sort=price" --data-urlencode "dir=DESC"
                                                            check "corr. liste blanche (price DESC)" has "ORDER BY price DESC"

echo; echo "Résultat : $PASS réussi(s), $FAIL échec(s)"
[ "$FAIL" -eq 0 ]