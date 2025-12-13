# Warehouse Management System (WMS)

Учебный проект системы управления складом (WMS) на Symfony.
Проект реализует полный цикл складских операций и предназначен
для демонстрации архитектуры, бизнес-логики и асинхронных процессов.

---

## 📦 Возможности

### Сущности
- Товар (SKU, название, характеристики)
- Склад
- Локация (зона / ряд / полка / ячейка)
- Остаток (партии, срок годности)
- Приёмка
- Заказ на сбор
- Инвентаризация
- Движения товара

### Функциональность
- CRUD для всех сущностей
- FIFO / LIFO списание
- Резервирование с блокировками
- Поиск ближайшего остатка
- Подсчёт доступного количества
- Оптимизация маршрута сборщика
- Кэширование остатков по SKU
- Асинхронные процессы (Messenger)
- Импорт / экспорт CSV
- Логирование движений
- Unit-тесты

---

## 🧱 Технологии

- PHP 8.2+
- Symfony 6.4
- Doctrine ORM
- MySQL
- Symfony Messenger
- Twig + Bootstrap
- PHPUnit

---

## 🚀 Установка и запуск

### 1. Клонирование репозитория

git clone https://github.com/USERNAME/warehouse-management-system.git  
cd warehouse-management-system

---

### 2. Установка зависимостей

composer install

---

### 3. Настройка окружения

Скопируй файл окружения:

cp .env .env.local

Отредактируй DATABASE_URL в .env.local:

DATABASE_URL="mysql://user:password@127.0.0.1:3306/warehouse?serverVersion=8.0"

---

### 4. База данных

Создание базы данных:

php bin/console doctrine:database:create

Применение миграций:

php bin/console doctrine:migrations:migrate

(или, если без миграций)

php bin/console doctrine:schema:create

---

### 5. Загрузка тестовых данных

php bin/console doctrine:fixtures:load

---

### 6. Запуск сервера

symfony server:start

или

php -S 127.0.0.1:8000 -t public

Открыть в браузере:

http://127.0.0.1:8000

---

## 🧭 Дашборд

Главная точка входа:

/dashboard

Содержит:
- сценарии приёмки и сборки
- быстрые ссылки на все сущности
- импорт / экспорт
- отчёты и кэш

---

## 🔄 Асинхронные процессы

### Запуск воркера

php bin/console messenger:consume async -v

### Ночная сверка

php bin/console app:night-reconcile

---

## 📥 Импорт / 📤 Экспорт

Импорт:
- /import/products
- /import/stocks

Экспорт:
- /export/products.csv
- /export/stocks.csv

---

## 🧪 Тесты

### Настройка тестовой БД

В .env.test:

DATABASE_URL="mysql://user:password@127.0.0.1:3306/warehouse_test?serverVersion=8.0"

Создание схемы:

APP_ENV=test php bin/console doctrine:database:create  
APP_ENV=test php bin/console doctrine:schema:create

### Запуск тестов

php bin/phpunit

---

## 📂 Архитектура

- Контроллеры — тонкие
- Вся бизнес-логика в Service
- Логирование движений товара
- Pessimistic locking
- Изолированный кэш
- Асинхронка через Messenger

---

## 📌 Статус проекта

Проект завершён как полноценный учебный WMS.
Готов для демонстрации и дальнейшего развития.

---

## 👨‍💻 Автор

Pet-проект для демонстрации:
Symfony / PHP / WMS domain