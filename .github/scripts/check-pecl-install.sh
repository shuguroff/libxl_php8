#!/bin/sh
# Build the PECL package and install it with pecl the way README.md documents it.
# Run inside a php CLI image with the repository at /src and the LibXL SDK at /libxl:
#   docker run --rm -v "$PWD:/src:ro" -v "$PWD/libxl:/libxl:ro" php:8.3-cli \
#     sh /src/.github/scripts/check-pecl-install.sh
set -eu

cp -a /src /tmp/src
cd /tmp/src
pear package package.xml > /dev/null
version=$(php -r 'echo simplexml_load_file("package.xml")->version->release;')
package="$PWD/excel-$version.tgz"

# $1 = scenario, $2 = LibXL dir that configure must report
verify() {
  for kind in include_c lib64; do
    if ! grep -Fq "found in $2/$kind" /tmp/pecl.log; then
      echo "$1: configure did not use $2/$kind"
      cat /tmp/pecl.log
      exit 1
    fi
  done
  LD_LIBRARY_PATH="$2/lib64" php -d extension=excel.so -r '
    $book = new ExcelBook();
    $book->addSheet("Sheet");
    exit(phpversion("excel") === $argv[1] ? 0 : 1);' "$version"
  pecl uninstall excel > /dev/null
  echo "ok: $1"
}

install() {
  if ! pecl install "$@" < /dev/null > /tmp/pecl.log 2>&1; then
    cat /tmp/pecl.log
    exit 1
  fi
}

# LibXL outside the default location: paths come from --configureoptions.
cp -a /libxl /tmp/custom-libxl
install --configureoptions \
  'with-libxl-incdir="/tmp/custom-libxl/include_c" with-libxl-libdir="/tmp/custom-libxl/lib64"' \
  "$package"
verify "pecl install --configureoptions" /tmp/custom-libxl

# No options: the package.xml defaults point at /opt/libxl.
mkdir -p /opt
cp -a /libxl /opt/libxl
install "$package"
verify "pecl install with defaults" /opt/libxl
