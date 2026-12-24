# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

libxl_php8 — PHP-расширение (PECL-style) для работы с Excel-файлами через библиотеку LibXL. Форк с полной поддержкой PHP 8.x и LibXL 5.x.

**Требования:** PHP 7.4+, LibXL 3.6.0+

## Build & Test (Docker only)

Сборка и тестирование выполняются **только через Docker**. Локальная сборка (phpize/make) не используется.

```bash
# Сборка и тестирование на конкретной версии PHP
docker compose build php83
docker compose up php83

# Проверка компиляции (warnings/errors) — смотреть вывод docker compose build
# Проверка тестов — смотреть вывод docker compose up

# Запуск тестов с лицензией LibXL
docker compose build php83
LIBXL_LICENSE_NAME="Name" LIBXL_LICENSE_KEY="key" docker compose up php83
```

**Важно:** Не использовать `make clean` локально — удалит `.so` файлы из `libxl/`.

## Architecture

### Core Files
- `excel.c` — основная реализация (9700+ строк): ExcelBook, ExcelSheet, ExcelFont, ExcelFormat, фильтры, константы
- `excel_richstring.c`, `excel_formcontrol.c`, `excel_condformat.c`, `excel_coreprops.c`, `excel_table.c` — классы LibXL 3.9+/4.x/5.x
- `php_excel.h` — заголовочный файл: макросы, структуры объектов, глобальные переменные модуля
- `config.m4` — конфигурация сборки Unix/Linux

### Object Model

Основные классы:
- **ExcelBook** — рабочая книга (создание, загрузка, сохранение, шрифты, форматы, изображения)
- **ExcelSheet** — лист (чтение/запись ячеек, форматирование, объединение, печать)
- **ExcelFont** — шрифт (размер, цвет, стиль)
- **ExcelFormat** — формат ячейки (выравнивание, границы, заливка)
- **ExcelAutoFilter** — автофильтр (LibXL 3.7.0+)
- **ExcelFilterColumn** — колонка фильтра (LibXL 3.7.0+)
- **ExcelRichString**, **ExcelFormControl**, **ExcelConditionalFormat**, **ExcelConditionalFormatting**, **ExcelCoreProperties**, **ExcelTable** — LibXL 3.9.0–5.x

Дочерние объекты хранят ссылку на книгу и её `generation`. `load*()`, `clear()` и `deleteSheet()` увеличивают `generation`, и старые объекты выбрасывают `ExcelException`.

### Memory Management Pattern

Каждый класс имеет C-структуру:
```c
typedef struct _excel_book_object {
    BookHandle book;           // LibXL дескриптор
    zend_object std;           // Zend объект (ДОЛЖЕН быть последним)
} excel_book_object;
```

Макросы для извлечения объектов:
```c
BOOK_FROM_OBJECT(book, object)
SHEET_FROM_OBJECT(sheet, object)
FONT_FROM_OBJECT(font, object)
FORMAT_FROM_OBJECT(format, object)
```

### Version-Specific Compilation

Условная компиляция для разных версий LibXL:
```c
#if LIBXL_VERSION >= 0x03070000  // AutoFilter, FilterColumn
#if LIBXL_VERSION >= 0x03080000  // addPictureAsLink(), moveSheet()
#if LIBXL_VERSION >= 0x05030000  // double font sizes, setLoadCallback(), row/colOutlineLevel()
#if LIBXL_VERSION < 0x05030100   // обход неверного макроса xlSheetRemoveConditionalFormatting
```

С 5.3.0 у функций размера шрифта поменялся ABI (`int` → `double`) без переименования символов. `MINIT` сравнивает `xlBookVersion()` с `LIBXL_VERSION`, и при несовместимой библиотеке `new ExcelBook()` выбрасывает `ExcelException`. Заголовки и библиотека должны быть из одного SDK.

## Testing

Тесты в формате `.phpt` (167 файлов в `tests/`). Тесты, которым нужна лицензия, подключают `tests/skipif_license.inc` и без лицензии пропускаются. CI и публикация релизов работают в режиме Trial без ключа. CI проверяет LibXL 5.3.1, 5.3.0 и 5.2.0.1. Полный набор тестов с лицензией запускается локально. Структура:
```
--TEST--
Description
--SKIPIF--
<?php if (!condition) print "skip"; ?>
--FILE--
<?php // test code ?>
--EXPECT--
Expected output
```

## Documentation

- `docs/` — PHP stub файлы для IDE автодополнения (ExcelBook.php, ExcelSheet.php и др.)
- `README.md` — установка, Docker, примеры

## php.ini Configuration

```ini
[excel]
excel.license_name = "NAME"   ; LibXL лицензия
excel.license_key = "KEY"     ; LibXL ключ
excel.skip_empty = 0          ; 0=нет, 1=пропускать null, 2=+пустые строки
```

## Key Technical Notes

- Trial версия LibXL добавляет водяной знак в первую строку
- Формулы хранятся без вычисленных значений (требуется пересчет в Excel)
- Обработчик `setLoadCallback()` вызывается LibXL без пользовательских данных: книга определяется по текущему кадру PHP (`EX(This)`). `exit()` и fatal error внутри обработчика откладываются до возврата из LibXL (`EXCEL_LOAD_FINISH`)
- Размеры шрифта ограничены диапазоном Excel 1–409
- PHP 8 совместимость: `zend_object_alloc()`, `zval_ptr_dtor()`, `ZVAL_DEREF`
