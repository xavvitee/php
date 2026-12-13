# API
Відповідь: `{"success":true,"data":...}` або `{"success":false,"error":"...","fields":{}}`

| Запит | Коди |
|---|---|
| GET `api.php?resource=csrf` (токен) | 200 |
| GET `api.php?resource=articles` (`author`, `q`, `recent`, `impl=slow`) | 200, 400 |
| GET `...&id=N` | 200, 400, 404 |
| POST `...` (title, content, author) | 201, 400, 403 |
| POST `...&action=publish&id=N` | 200, 400, 403, 404 |

POST вимагає cookie сесії та заголовок `X-CSRF-Token`. Інші методи: 405.

```bash
B=http://localhost/php_lab8/api.php
T=$(curl -s -c jar "$B?resource=csrf" | sed 's/.*"token":"\([^"]*\)".*/\1/')
curl -i -b jar -H "X-CSRF-Token: $T" -X POST "$B?resource=articles&action=publish&id=1"
```
