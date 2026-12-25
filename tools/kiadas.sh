#!/bin/sh
# Kiadás-ZIP készítése: dist/madworks-core.zip, benne a madworks-core/ gyökérmappával.
#
# A ZIP a legutóbbi COMMIT állapotából készül (git archive), nem a munkamappából:
# ami nincs commitolva, az nem kerül bele. A .gitattributes `export-ignore`
# sorai mondják meg, mi marad ki a csomagból (tools/, dist/).
#
# Futtatás a bővítmény gyökeréből:  sh tools/kiadas.sh

set -e

cd "$(dirname "$0")/.."

VERZIO=$(sed -n 's/^ \* Version: *//p' madworks-core.php | tr -d '\r')
KONSTANS=$(sed -n "s/^define( 'MWC_VERSION', '\(.*\)' );/\1/p" madworks-core.php | tr -d '\r')

if [ "$VERZIO" != "$KONSTANS" ]; then
	echo "HIBA: a fejléc verziója ($VERZIO) és a MWC_VERSION ($KONSTANS) eltér." >&2
	exit 1
fi

if ! grep -q "^## $VERZIO" CHANGELOG.md; then
	echo "HIBA: a CHANGELOG.md-ben nincs '## $VERZIO' szakasz." >&2
	exit 1
fi

if [ -n "$(git status --porcelain)" ]; then
	echo "HIBA: van nem commitolt változás. Előbb commit, utána kiadás." >&2
	exit 1
fi

mkdir -p dist
git archive --format=zip --prefix=madworks-core/ -o dist/madworks-core.zip HEAD

# A csomag teljessége: a főfájl és minden inc/*.php benne van-e. Egy hiányzó
# kötelező fájl (pl. inc/modules.php) az oldal betöltését állítaná meg.
LISTA=$(unzip -Z1 dist/madworks-core.zip)
for f in madworks-core.php inc/*.php; do
	if ! printf '%s\n' "$LISTA" | grep -qx "madworks-core/$f"; then
		echo "HIBA: a csomagból hiányzik: $f" >&2
		exit 1
	fi
done

echo "Kész: dist/madworks-core.zip (verzió: $VERZIO)"
echo "Következő lépés: GitHub-kiadás a '$VERZIO' címkével, a ZIP feltöltve madworks-core.zip néven."
