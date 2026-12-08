param([int]$Port = 8085, [string]$Xampp = 'C:\xampp')
$ErrorActionPreference = 'Stop'
$env:LAVAGE_XAMPP = (Resolve-Path -LiteralPath $Xampp).Path.Replace('\','/')
$env:LAVAGE_PROJET = $PSScriptRoot.Replace('\','/')
$env:LAVAGE_PORT = [string]$Port
$env:Path = "$Xampp\php;$env:Path"
$runtime = Join-Path $PSScriptRoot 'var'
[void][IO.Directory]::CreateDirectory($runtime)
$config = "$env:LAVAGE_PROJET/Config/apache-local.conf"
$httpd = Join-Path $Xampp 'apache\bin\httpd.exe'
& $httpd -d "$env:LAVAGE_XAMPP/apache" -t -f $config
if ($LASTEXITCODE) { exit $LASTEXITCODE }
Write-Host "Lavage Auto : http://127.0.0.1:$Port/ (Ctrl+C pour quitter)"
& $httpd -d "$env:LAVAGE_XAMPP/apache" -f $config
exit $LASTEXITCODE
