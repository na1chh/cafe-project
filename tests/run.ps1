# Uçtan uca testler. DİKKAT: atelier_cafe_db silinip yeniden kurulur.
# Önkoşul: Apache ve MySQL çalışıyor, projenin güncel kopyası web klasöründe.
# Kullanım: powershell -ExecutionPolicy Bypass -File tests\run.ps1
param([string]$Xampp = 'C:\xampp')
$root = (Split-Path $PSScriptRoot -Parent).Replace('\', '/')
$mysql = "$Xampp\mysql\bin\mysql.exe"
$env:MYSQL_BIN = $mysql
function Import-Sql($file) { & $mysql -u root --default-character-set=utf8mb4 -e "source $root/$file"; if ($LASTEXITCODE) { throw "$file yüklenemedi" } }

Import-Sql 'tests/ornek_veri.sql'
# PHP eklentileri XAMPP klasöründen çalışınca yüklenir
Push-Location $Xampp
& "$Xampp\php\php.exe" "$root/tests/test.php"
$code = $LASTEXITCODE
Pop-Location
# Demo veriler geri yüklenir
Import-Sql 'tests/ornek_veri.sql'
& $mysql -u root --default-character-set=utf8mb4 atelier_cafe_db -e "source $root/seed_kazanc_demo.sql"
exit $code