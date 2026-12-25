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

# A csomag teljessége. Egy hiányzó kötelező fájl (pl. inc/modules.php) az oldal
# betöltését állítaná meg. A kötelező fájlok NÉV SZERINT állnak itt: így az is
# kiderül, ha egy fájl már a commitból hiányzik. Új inc-fájlnál ezt a listát
# bővíteni kell; a munkamappa többi inc/*.php fájlját is ellenőrizzük.
KOTELEZO="madworks-core.php uninstall.php inc/modules.php inc/security.php inc/performance.php inc/comments.php inc/analytics.php inc/gtm.php inc/updater.php inc/status.php inc/legacy-notice.php inc/cli.php"
LISTA=$(unzip -Z1 dist/madworks-core.zip)
for f in $KOTELEZO inc/*.php; do
	if ! printf '%s\n' "$LISTA" | grep -qx "madworks-core/$f"; then
		echo "HIBA: a csomagból hiányzik: $f" >&2
		exit 1
	fi
done

echo "Kész: dist/madworks-core.zip (verzió: $VERZIO)"
echo "Következő lépés: GitHub-kiadás a '$VERZIO' címkével, a ZIP feltöltve madworks-core.zip néven."
