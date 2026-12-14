-- phpMyAdmin SQL Dump
-- version 5.0.4
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1:3306
-- Время создания: Дек 14 2026 г., 15:32
-- Версия сервера: 5.7.29-log
-- Версия PHP: 8.0.1

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `variant_08`
--

-- --------------------------------------------------------

--
-- Структура таблицы `books`
--

CREATE TABLE `books` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` date NOT NULL,
  `pages` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `books`
--

INSERT INTO `books` (`id`, `title`, `content`, `created_at`, `pages`) VALUES
(1, 'Практикум по HTTP и REST API', 'Разбор методов запросов, кодов ответа, заголовков и отладки в браузере на учебных примерах.', '2026-09-10', 240),
(2, 'Сборник задач по SQL', 'Упражнения на выборки, соединение таблиц, транзакции и проверку планов запросов.', '2026-09-11', 240),
(3, 'Практикум по алгоритмам', 'Разбор самых популярных алгоритмов и области их применения.', '2026-09-13', 415),
(4, 'Конспект по тегу <b>Тест</b> и экранированию', 'Проверка вывода строк с тегами <b>Тест</b> и <script>alert(1)</script> без выполнения скрипта.', '2026-09-13', 126),
(5, 'Задачник по структурам данных', 'Списки, стеки, очереди, деревья и графы с разбором сложности операций.', '2026-09-14', 374),
(6, 'Практикум по сетям и протоколам', 'TCP/IP, DNS, TLS и диагностика сетевых подключений на примерах.', '2026-09-15', 178),
(7, 'Руководство \"Безопасность веб-приложений\"', 'Защита форм, фильтрация входных данных и безопасный вывод информации.', '2026-09-16', 263),
(8, 'Курс по проектированию баз данных', 'Нормализация, индексы, связи между таблицами и проектирование схем.', '2026-09-17', 674),
(9, 'Практикум по отладке и тестированию', 'Поиск ошибок в коде, разбор журналов и проверка граничных условий.', '2026-09-18', 453),
(10, 'Справочник по Linux и командной строке', 'Навигация по файловой системе, права доступа, утилиты и работа с процессами.', '2026-09-19', 327),
(11, 'Архитектура веб-приложений: практикум', 'Разделение слоёв, шаблонизация, работа с сессиями и конфигурацией.', '2026-09-20', 684),
(12, 'Большой практикум по серверному PHP', 'Обработка форм, работа с базами данных и построение учебных сервисов.', '2026-09-21', 934);

-- --------------------------------------------------------

--
-- Структура таблицы `contacts`
--

CREATE TABLE `contacts` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `working_hours` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `contacts`
--

INSERT INTO `contacts` (`id`, `name`, `email`, `address`, `working_hours`) VALUES
(1, 'Учебный отдел и поддержка практикумов', 'practicum@variant08.local', 'Учебный корпус, ауд. 205', 'Понедельник - пятница, 09:00-17:00'),
(2, 'Куратор дисциплины «Веб-программирование»\r\n', 'curator@variant08.local', 'Учебный корпус, ауд. 312', 'Вторник и четверг, 11:00-15:00');

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'TestUser', 'TestEmail@mail.com', '$2y$10$EkIu3MVADDDI3dALvwLiz.f.eVGvOASD.AqJrZeKhERUQ.OqFXBLG', 'admin', '2026-12-14 11:28:37');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `books`
--
ALTER TABLE `books`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT для таблицы `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
