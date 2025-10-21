@echo off
echo Starting Consultation Hub WebSocket Server...
cd /d "C:\xampp\htdocs\consultation_hub"
"C:\xampp\php\php.exe" websocket_server.php
pause