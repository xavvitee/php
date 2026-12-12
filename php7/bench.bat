@echo off
rem Автоматичні заміри для практичної №7.
rem Запуск:  bench.bat before   (версія з N+1, без кешу; перед цим видаліть індекс)
rem          bench.bat after    (оптимізована версія; індекс створено)
rem Результат пишеться у results\<режим>_bench.txt

set "BASE=http://localhost/php_lab7/api.php"
set "AB=C:\xampp\apache\bin\ab.exe"

set "MODE=%~1"
if "%MODE%"=="" set "MODE=after"
set "IMPL="
if /i "%MODE%"=="before" set "IMPL=&impl=slow"

if not exist results mkdir results
set "OUT=results\%MODE%_bench.txt"

echo Режим: %MODE% > "%OUT%"
echo. >> "%OUT%"

echo === curl x3: X-Exec-Time-Ms / X-Peak-Memory-MB / X-SQL-Queries === >> "%OUT%"
for /l %%i in (1,1,3) do curl.exe -s -D - -o NUL "%BASE%?resource=articles%IMPL%" | findstr /i "X-Exec X-Peak X-SQL" >> "%OUT%"

echo. >> "%OUT%"
echo === ab: список статей === >> "%OUT%"
"%AB%" -n 200 -c 20 "%BASE%?resource=articles%IMPL%" >> "%OUT%"

echo. >> "%OUT%"
echo === ab: recent=5 === >> "%OUT%"
"%AB%" -n 200 -c 20 "%BASE%?resource=articles&recent=5%IMPL%" >> "%OUT%"

echo Готово: %OUT%
pause
