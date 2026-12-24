# libxl_php8 - PHP Extension for LibXL

PHP extension for reading and writing Excel files using the [LibXL](http://www.libxl.com/) library.

## About This Fork

This is a modernized fork with **PHP 7.4+ and 8.x support** and compatibility with **LibXL 5.x**.

**Minimum requirement: PHP 7.4.** For older PHP versions use the repositories of the previous authors (see below).

### Changes in This Fork

- **PHP 8.x Compatibility:**
  - Added `zend_bool` typedef for PHP 8 (uses native `bool`)
  - Replaced deprecated `z/` specifier in `zend_parse_parameters` with `z` + `ZVAL_DEREF`
  - Fixed object memory allocation using `zend_object_alloc()` (PHP 7.3+)
  - Replaced deprecated `zval_dtor()` with `zval_ptr_dtor()`
  - Added `PHP_FE_END` macro for function entry terminators
  - Switched from `E_WARNING` to `ExcelException`
  - Added XLSX format checks for XLSX-only features
  - Memory safety fixes (writeError NULL check, ZVAL_UNDEF)
  - Named constants for formatting limits

- **LibXL 5.x Compatibility:**
  - Added fractional font sizes, outline levels and load progress with LibXL 5.3.0+
  - Fixed `const char**` type incompatibility in `xlFilterColumnGetCustomFilter`
  - Added LibXL 5.2.0 API wrappers for data validations, table filters, and AutoFilter sort levels

- **Docker Support:**
  - Added `Dockerfile` for building and testing
  - Added `docker-compose.yml` for multi-version PHP testing (7.4, 8.2–8.5)

### Migration performed by

**Claude** (Anthropic AI Assistant) - code analysis, PHP 8 migration, LibXL 5.x compatibility fixes, Docker configuration.

---

## Original Authors & Repositories

This project is based on the work of many contributors:

| Author | Contribution |
|--------|-------------|
| **[Ilia Alshanetsky](https://github.com/iliaal)** | Original author, main development |
| **[Johannes Mueller](https://github.com/johmue)** | Major contributor |
| **[Jan Ehrhardt](https://github.com/Jan-E)** | PHP 7/8 support, maintenance |
| **[doPhp](https://github.com/doPhp)** | Excel extension fork |
| **Philip Hofstetter** | Contributions |
| **Stephan Fischer** | Contributions |
| **Pierre Joye** | Contributions |
| **Sebastian Brandt** | Contributions |

### Original Repositories

- **Original:** https://github.com/iliaal/php_excel
- **PHP 7/8 Fork:** https://github.com/Jan-E/php_excel
- **doPhp Fork:** https://github.com/doPhp/excel

---

## Requirements

- PHP 7.4+
- [LibXL](http://www.libxl.com/) 3.6.0+ (tested through 5.3.1; commercial library, trial version available)
- Platforms: CI builds and tests on Linux x86_64. The macOS instructions below and the Windows build (`config.w32`) have not been verified with LibXL 5.3.

## LibXL 5.3 features

Use LibXL 5.3.1 for the data validation and conditional formatting fixes. Rebuild the extension with headers and a shared library from the same SDK. The font ABI changed in 5.3.0. An older extension can corrupt memory if only the shared library is upgraded, so `new ExcelBook()` throws `ExcelException` when the library is on the other side of 5.3.0 or older than the headers the extension was built with.

```php
$book = new ExcelBook(null, null, true);
$book->setLoadCallback(function (int $percent) {
    printf("%d%%\n", $percent);
}, 10240);

if ($book->loadFile('report.xlsx')) {
    $book->setDefaultFont('Arial', 11.5);
    $font = $book->addFont();
    $font->size(12.5);
    $sheet = $book->getSheet(0);
    echo $sheet->rowOutlineLevel(2), ' ', $sheet->colOutlineLevel(1);
}
$book->setLoadCallback(null);
```

- `ExcelFont::size()` and `getDefaultFont()['font_size']` return integers for whole sizes and floats for fractional sizes. Both setters accept sizes from 1 to 409, as Excel does, and return `false` for anything else, including NaN and infinity. `ExcelFont::size()` and `ExcelFont::size(null)` read the current size.
- Outline levels use zero-based indices. Invalid indices return `false`. Empty XLSX rows can report level zero before saving.
- `setLoadCallback(?callable $callback, int $stepBytes = 10240)` registers a synchronous handler for the book. Use a positive step up to INT_MAX. Passing `null` disables it. Accessing the loading book from its handler raises `ExcelException`. A thrown exception stops further notifications and propagates after LibXL returns. The native load can still complete. `exit()` and fatal errors in the handler also wait for LibXL to return, so the book stays usable in shutdown functions. The handler cannot replace or remove itself, so call `setLoadCallback()` before or after loading.
- The handler runs for `load()`, `loadFile()`, `loadInfo()`, `loadInfoRaw()` and `loadWithoutEmptyCells()`. Progress depends on the format and the loader. Both `load()` and `loadFile()` read from memory. XLS may produce no events, and XLSX may finish below 100%. Check the load result for success.

## Installation

Both PIE and PECL methods require the [LibXL](http://www.libxl.com/) library to be installed on your system first (see [Requirements](#requirements)).

### Installation via PIE (Recommended)

[PIE](https://github.com/php/pie) is the modern PHP extension installer:

```bash
pie install shuguroff/libxl-php \
    --with-libxl-incdir=/opt/libxl/include_c \
    --with-libxl-libdir=/opt/libxl/lib64
```

### Installation via PECL

Download the `.tgz` package from [GitHub Releases](https://github.com/shuguroff/libxl_php8/releases) and install:

```bash
curl -fLO https://github.com/shuguroff/libxl_php8/releases/download/1.5.1/excel-1.5.1.tgz
pecl install excel-1.5.1.tgz
```

`pecl` cannot download from GitHub Releases directly, so fetch the file first.

Without options, `pecl` looks for LibXL in `/opt/libxl/include_c` and `/opt/libxl/lib64`, then in `/usr/local` and `/usr`. To use another location, pass `--configureoptions` before the package file:

```bash
pecl install --configureoptions \
    'with-libxl-incdir="/path/to/libxl/include_c" with-libxl-libdir="/path/to/libxl/lib64"' \
    excel-1.5.1.tgz
```

### Building from Source

#### 1. Clone the Repository

```bash
git clone https://github.com/shuguroff/libxl_php8.git
cd libxl_php8
```

#### 2a. Using Docker (Recommended for Testing)

Requires [Docker](https://docs.docker.com/get-docker/) with Docker Compose.

```bash
# Download LibXL for Linux (x86_64)
curl -L -o libxl.tar.gz "https://www.libxl.com/download/libxl-lin-5.3.1.tar.gz"
tar -xzf libxl.tar.gz
mv libxl-5.3.1.0 libxl
rm libxl.tar.gz

# Build and test on a specific PHP version
docker compose build php83
docker compose up php83

# Or test on all PHP versions (7.4, 8.2, 8.3, 8.4, 8.5)
docker compose build
docker compose up
```

GitHub Actions uses LibXL Trial for branches, pull requests and releases. Tests that require a license skip automatically. No LibXL secrets are needed on GitHub.

For full coverage, set `LIBXL_LICENSE_NAME` and `LIBXL_LICENSE_KEY` in the local, ignored `.env` file and run `docker compose up`. Docker Compose passes them at runtime. Never commit credentials or pass them as Docker build arguments.

#### 2b. Manual Build on Linux

Install prerequisites:

```bash
# Debian/Ubuntu
sudo apt-get install php-dev libxml2-dev make gcc

# RHEL/CentOS/Fedora
sudo dnf install php-devel libxml2-devel make gcc
```

Download and install LibXL:

```bash
curl -L -o libxl.tar.gz "https://www.libxl.com/download/libxl-lin-5.3.1.tar.gz"
tar -xzf libxl.tar.gz
sudo mv libxl-5.3.1.0 /opt/libxl
rm libxl.tar.gz

# Make the library available system-wide
sudo ln -sf /opt/libxl/lib64/libxl.so /usr/lib/libxl.so
sudo ldconfig
```

Build and install the extension:

```bash
phpize
./configure \
    --with-excel \
    --with-libxl-incdir=/opt/libxl/include_c \
    --with-libxl-libdir=/opt/libxl/lib64
make
sudo make install
```

Enable the extension:

```bash
# Find your php.ini
php --ini | head -1

# Add the extension (adjust path to your php.ini)
echo "extension=excel.so" | sudo tee /etc/php/conf.d/excel.ini
```

**Library directory by platform:**

| Platform | Directory |
|----------|-----------|
| Linux x86_64 | `lib64` |
| Linux ARM64 | `lib-aarch64` |
| Linux ARM32 | `lib-armhf` |
| Linux x86 | `lib` |

#### 2c. Manual Build on macOS

> Not yet verified with LibXL 5.3. Please report results, including `tests/161`–`168`, in an issue.

Install prerequisites:

```bash
# If using Homebrew PHP
brew install php

# Or ensure phpize is available
phpize --version
```

Download and extract LibXL for macOS:

```bash
curl -L -o libxl.tar.gz "https://www.libxl.com/download/libxl-mac-5.3.1.tar.gz"
tar -xzf libxl.tar.gz
mv libxl-mac-5.3.1 libxl-mac
rm libxl.tar.gz
```

**Fix the library install name** (required on macOS, otherwise the extension will fail to load silently):

```bash
# Check the current install name (will likely show just "libxl.dylib" without a path)
otool -D libxl-mac/lib/libxl.dylib

# Set the full absolute path as install name
install_name_tool -id "$(pwd)/libxl-mac/lib/libxl.dylib" libxl-mac/lib/libxl.dylib

# Re-sign the library (required after modification on macOS)
codesign -f -s - libxl-mac/lib/libxl.dylib
```

Build the extension:

```bash
phpize
./configure \
    --with-excel \
    --with-libxl-incdir="$(pwd)/libxl-mac/include_c" \
    --with-libxl-libdir="$(pwd)/libxl-mac/lib"
make
```

Verify it loads:

```bash
php -d "extension=$(pwd)/modules/excel.so" -m | grep excel
```

Install:

```bash
# Copy to the PHP extensions directory
cp modules/excel.so "$(php-config --extension-dir)/excel.so"

# Find your php.ini and add the extension
php --ini | head -1
# Add this line to your php.ini:
#   extension=excel.so
```

> **Note:** The absolute path to `libxl-mac/lib/libxl.dylib` is embedded in `excel.so`.
> If you move the `libxl-mac` directory, you will need to rebuild the extension.

## Updating LibXL

The PHP extension is compiled and linked against a specific version of LibXL. When you update the LibXL library, you **must rebuild** the extension from scratch.

**Docker:**

```bash
# Replace the libxl directory with the new version, then rebuild
docker compose build php83
docker compose up php83
```

**Manual (native):**

```bash
# Start from a clean source checkout with the SDK installed outside the source tree
phpize
./configure --with-excel --with-libxl-incdir=/path/to/libxl/include_c \
            --with-libxl-libdir=/path/to/libxl/lib
make
make install
```

> Simply replacing the `.so`/`.dylib` file without rebuilding is **not supported** — ABI changes between LibXL versions may cause crashes or undefined behavior.

## Quick Start

```php
<?php
// Create new Excel workbook (xlsx format)
$book = new ExcelBook(null, null, true);
$book->setLocale('UTF-8');

// Add a sheet
$sheet = $book->addSheet('Sheet1');

// Write data
$sheet->write(0, 0, 'Hello');
$sheet->write(0, 1, 'World');
$sheet->write(1, 0, 42);
$sheet->write(1, 1, 3.14);

// Write formula
$sheet->write(2, 0, '=A2+B2');

// Save file
$book->save('example.xlsx');
```

## Configuration (php.ini)

```ini
[excel]
; License credentials (optional, for licensed LibXL)
excel.license_name="YOUR_LICENSE_NAME"
excel.license_key="YOUR_LICENSE_KEY"

; Skip empty cells when writing (0=no, 1=skip null, 2=skip null and empty strings)
excel.skip_empty=0
```

## Documentation

- See `docs/` directory for API documentation
- See `tests/` directory for usage examples
- See [EXAMPLES.md](EXAMPLES.md) for comprehensive PHP examples
- [LibXL C API Documentation](http://www.libxl.com/documentation.html)

## Testing

```bash
# Run tests
make test

# Run tests with license
make test TESTS="-d excel.license_name=NAME -d excel.license_key=KEY"
```

## License

PHP License 3.01 - see [LICENSE](http://www.php.net/license/3_01.txt)

LibXL is a commercial library - see [libxl.com](http://www.libxl.com/) for licensing.

## Contributing

1. Fork the repository
2. Clone your fork: `git clone https://github.com/<your-username>/libxl_php8.git`
3. Create a feature branch: `git checkout -b my-feature`
4. Make your changes
5. Run tests: `docker compose build php83 && docker compose up php83`
6. Submit a pull request

## Known Issues

- **Object invalidation:** `ExcelBook::load*()`, `clear()`, and a successful `deleteSheet()` invalidate all previously returned child objects; using one throws `ExcelException`. Fetch fresh objects from the book after these calls.
- **Formulas:** LibXL stores only formulas, not calculated values. Open and save in Excel to calculate.
- **Trial version:** LibXL writes a banner into the first row and limits some reads. Tests that need a license skip themselves when `excel.license_name` and `excel.license_key` are not set.
- **`make clean` deletes LibXL `.so` files:** The auto-generated Makefile runs `find . -name \*.so | xargs rm -f`, which recursively deletes all `.so` files — including `libxl/lib64/libxl.so` and others. If you store LibXL in the `libxl/` directory for Docker builds, avoid running `make clean` locally, or you will need to re-download the library.

## Links

- [LibXL Official Website](http://www.libxl.com/)
- [Original php_excel Repository](https://github.com/iliaal/php_excel)
- [Jan-E's PHP 7/8 Fork](https://github.com/Jan-E/php_excel)
- [doPhp's Excel Fork](https://github.com/doPhp/excel)
