# Depuis la racine du dépôt. Chaque exécution crée une nouvelle base de recette.
param([string]$Mysql = 'C:\xampp\mysql\bin\mysql.exe')
$ErrorActionPreference = 'Stop'
$name = 'lavageauto_test_' + [Guid]::NewGuid().ToString('N')
& $Mysql -u root -e "CREATE DATABASE $name CHARACTER SET utf8mb4"
if ($LASTEXITCODE) { throw 'Création impossible' }
foreach ($script in 'schema','migration_001','seed','schema','migration_001','seed') {
    & $Mysql -u root --default-character-set=utf8mb4 $name -e "source Database/$script.sql"
    if ($LASTEXITCODE) { throw "Échec de $script" }
}
$env:LAVAGE_TEST_DB = $name
Write-Host "Base de recette : $name"
php Tests/database.php
if ($LASTEXITCODE) { throw 'Échec des tests relationnels' }
