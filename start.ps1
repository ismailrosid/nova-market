$root = Split-Path -Parent $MyInvocation.MyCommand.Path

Write-Host "Starting NOVA MARKET..." -ForegroundColor Cyan

Start-Process powershell -ArgumentList "-NoExit", "-Command", "cd '$root\backend'; php artisan serve --host=127.0.0.1 --port=8000"
Start-Process powershell -ArgumentList "-NoExit", "-Command", "cd '$root\frontend'; npm run dev -- --host 127.0.0.1 --port 5173"

Write-Host ""
Write-Host "Frontend : http://127.0.0.1:5173" -ForegroundColor Green
Write-Host "Backend  : http://127.0.0.1:8000/api" -ForegroundColor Green
Write-Host ""
Write-Host "Demo Customer : customer@novamarket.test / password"
Write-Host "Demo Admin    : admin@novamarket.test / password"
