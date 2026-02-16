# API бронирования слотов с горячим кешем и защитой от оверсела

## Установка и запуск

### 1. Клонировать репозиторий
```
https://github.com/just-another-name/hold.git
```

### 2. Перейти в папку проекта
```
cd hold
```

### 3. Клонировать репозиторий
```
cp .env.example .env
```

### 4. Настроить подключение к базе и прочие параметры в `.env`

### 5. Запустить composer
```
composer install
```

### 6. Клонировать репозиторий
```
php artisan key:generate
```

### 7. Клонировать репозиторий
```
php artisan migrate
```

### 8. Вставляем значения в базу
```
php artisan db:seed
```

### 9. Запускаем проект
```
php artisan serve
```
Проект будет доступен на `http://localhost:8000`.

## Тестирование

### 1. Получение доступных слотов
```
curl -X GET http://localhost:8000/slots/availability
```

### 2. Создание холда
```
curl -X POST http://localhost:8000/slots/1/hold -H "Idempotency-Key: f68706fa-05af-4498-bd53-e9c664b581fe"
```

### 3. Повтор с тем же ключом
Повторите запрос из пункта 2.

### 4. Создание второго холда
```
curl -X POST http://localhost:8000/slots/1/hold -H "Idempotency-Key: c8a437fd-33c8-4fc9-9425-971f14449405"
```

### 5. Подтверждение холда
```
curl -X POST http://localhost:8000/slots/1/hold -H "Idempotency-Key: c8a437fd-33c8-4fc9-9425-971f14449405"
```

### 6. Проверьте, как изменились доступные слоты
Повторите запрос из пункта 1.

### 7. Отмена холда
```
curl -X DELETE http://localhost:8000/holds/2
```

### 8. Проверьте, как изменились доступные слоты
Повторите запрос из пункта 1.

### 9. Конфликт при оверселе
Выполните следующие запросы:
```
curl -X POST http://localhost:8000/slots/2/hold -H "Idempotency-Key: 7b8ca61c-b644-4038-a1c5-bd6a457c85df"
curl -X POST http://localhost:8000/slots/2/hold -H "Idempotency-Key: 3552954e-af57-4e7f-b30f-7c52c63039b6"
curl -X POST http://localhost:8000/holds/3/confirm
curl -X POST http://localhost:8000/holds/4/confirm
curl -X POST http://localhost:8000/holds/4/confirm -I
```
При выполнении `/holds/4/confirm` возникнет конфликт оверсела, будет выдано сообщение "Capacity исчерпан", статус 409 можно посмотреть с помощью `-I`.
