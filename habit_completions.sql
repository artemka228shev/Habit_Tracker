-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1:3306
-- Время создания: Дек 05 2025 г., 23:25
-- Версия сервера: 8.0.30
-- Версия PHP: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `habit_tracker`
--

-- --------------------------------------------------------

--
-- Структура таблицы `habit_completions`
--

CREATE TABLE `habit_completions` (
  `id` int NOT NULL,
  `habit_id` int NOT NULL,
  `completion_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `habit_completions`
--

INSERT INTO `habit_completions` (`id`, `habit_id`, `completion_date`, `created_at`) VALUES
(7, 5, '2025-11-23', '2025-11-23 12:28:30'),
(51, 14, '2025-11-24', '2025-11-23 23:36:56'),
(53, 14, '2025-11-25', '2025-11-25 08:52:29'),
(57, 15, '2025-11-25', '2025-11-25 09:43:29'),
(63, 14, '2025-11-26', '2025-11-26 14:03:44'),
(64, 16, '2025-11-26', '2025-11-26 14:04:19'),
(65, 15, '2025-11-26', '2025-11-26 14:12:18'),
(66, 14, '2025-11-27', '2025-11-27 09:12:03'),
(77, 17, '2025-11-27', '2025-11-27 11:55:14'),
(86, 17, '2025-11-28', '2025-11-28 12:28:15'),
(89, 17, '2025-11-29', '2025-11-28 21:08:40');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `habit_completions`
--
ALTER TABLE `habit_completions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_habit_date` (`habit_id`,`completion_date`),
  ADD KEY `idx_habit_id` (`habit_id`),
  ADD KEY `idx_completion_date` (`completion_date`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `habit_completions`
--
ALTER TABLE `habit_completions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=98;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `habit_completions`
--
ALTER TABLE `habit_completions`
  ADD CONSTRAINT `habit_completions_ibfk_1` FOREIGN KEY (`habit_id`) REFERENCES `habits` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
