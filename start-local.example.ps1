$env:DB_USER = "root"
$env:DB_PASSWORD = "YOUR_MYSQL_PASSWORD"
$env:DB_DSN = "mysql:host=127.0.0.1;port=3306;dbname=krishirakshak;charset=utf8mb4"

$env:GROQ_API_KEY = "YOUR_GROQ_API_KEY"

Set-Location $PSScriptRoot
New-Item -ItemType Directory -Force -Path ".\storage" | Out-Null

& "C:\xampp\php\php.exe" -S localhost:8000 -t public