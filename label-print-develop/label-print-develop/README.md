# Label Print
REST API сервер печати на Zebra принтерах (один контейнер) + CUPS сервер (второй контейнер)
- https://label-print.7flowers.ru/ - клиент
- https://label-print-server.7flowers.ru:631/ - сервер

## Состав
- Контейнер label-print - NGINX/PHP-FPM/REST сервер + cups-client пакет
- Контейнер label-print-server - CUPS сервер

Поддерживаются только Zebra и Atoll

## Настройки
- На хосте в /srv/label-print-server/cups содержатся настройки cups - они монтируются в контейнер label-print-server в /etc/cups

При добавлении нового принтера лучше заливать конфигурацию cups в репо: из /srv/label-print-server/cups на хосте в /conf/cups репозитория

## API
### POST (form-data):
 - /v1/print - напечатать файл

Поля обязательно:
 - file - тип FILE - файл этикетки ('pdf', 'png', 'jpg', 'jpeg', 'zpl')
 - printer - имя принтера
 - key - секретный ключ, получить можно в ИТ.

Поля необязательно: 
 - qty - количество экземпляров
 - orientation=landscape - повернуть (поддерживается не очень)

Ответ:
JSON:
```
{
    "status": "success",
    "filepath": "/var/www/html/public/uploads/testpdf2_58c36bf0d8315c08.pdf",
    "message": "success (code 0): request id is ATOLL-23 (1 file(s))"
}
```
### Формат ответа:
Response Code:
- 200 success
- 400 wrong params
- 500 system error

### GET:
- /v1/printer/list - Список подключеных принтеров. Возващает массив с названиями и моделями. 
 Модели определяются из названий

## Ответ:
JSON:
```
{
    "status": "success",
    "message": [
        {
            "name": "atoll",
            "model": "atoll"
        },
        {
            "name": "zebra",
            "model": "zebra"
        },
        {
            "name": "zebra-decor",
            "model": "zebra"
        }
    ]
}
```

### GET:
- /v1/status/printer - выдает статус принтера

Поля обязательно:
- printer - имя принтера

### Формат ответа:
Response Code:
- 200 success

JSON:
```
{
    "result": "success",
    "message": "idle"
}
```

### GET:
- /v1/queue - выдает статус очереди печати

Поля обязательно:
- printer - имя принтера

### Формат ответа:
Response Code:
- 200 success
- 400 wrong params
- 500 system error

JSON:
```
{
    "status": "success",
    "message": "success (code 0): ZEBRA is ready\nno entries"
}
```

### GET:
- /ping - выдает статус сервиса, если работает
```
{"status":"success"}
```
