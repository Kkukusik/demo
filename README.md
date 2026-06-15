# Демо-экзамен PHP: сервисный центр

Максимально простой проект для XAMPP: авторизация, роли, CRUD заявок, поиск, фильтр по статусу и загрузка картинок.

## Быстрый запуск

1. Скопируйте папку `exam_php_demo` в `C:\xampp\htdocs\exam_php_demo`.
2. Запустите Apache и MySQL в XAMPP.
3. Откройте `http://localhost/phpmyadmin`.
4. Импортируйте файл `database.sql`.
5. Откройте `http://localhost/exam_php_demo`.

## Доступы

- `admin` / `admin123` - администратор, может удалять заявки.
- `operator` / `operator123` - оператор, может создавать и редактировать заявки.

## Что можно показать на защите

- Подключение к MySQL через PDO в `config.php`.
- Авторизация через `password_verify`.
- Добавление, редактирование, удаление заявок.
- Загрузка фото к заявке в папку `uploads`.
- Поиск по клиенту, оборудованию и проблеме.
- Фильтр по статусу заявки.

## GitHub

```bash
git init
git add .
git commit -m "Add PHP demo exam project"
git branch -M main
git remote add origin https://github.com/USERNAME/REPOSITORY.git
git push -u origin main
```
