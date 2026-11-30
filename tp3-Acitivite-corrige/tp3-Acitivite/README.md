# TP3 - Activités (Docker)
```powershell
docker compose down -v      # IMPORTANT la 1re fois : repart d'une base vide
docker compose up --build -d
docker compose logs db      # init.sql doit s'exécuter sans erreur
```
Ouvrir http://127.0.0.1:8080
Vérifier la base :
`docker compose exec db mysql -ulab_user -plab_pass sqli_lab -e "SELECT * FROM students;"`

## Interface (Activité 1)
`http://127.0.0.1:8080/student.php` : sélection de l'étudiant par menu déroulant, saisie manuelle de l'id,
accès rapide, résultat, requête SQL (structure/valeur) et rappel de la requête HTTP.
