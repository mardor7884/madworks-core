# MadWorks Core

A MadWorks üzemeltetési alaprétege WordPress-bővítményként. Téma-független: bármilyen témájú oldalon fut, témaváltást és téma-frissítést túlél. A GitHub-kiadásokból frissül, így egy új verzió a WordPress (és a MainWP) frissítései között magától megjelenik.

## Mi való ide, és mi nem

Ebben a bővítményben csak az van, ami **minden** oldalon ugyanúgy kell. A döntési szabály:

1. Minden oldalon ugyanúgy kell → ide.
2. Több oldalon kellhet, de nem mindenhol → külön kísérő bővítménybe (foglalás és számlázás, fogászati foglaló).
3. Egyetlen oldal üzleti logikája → az oldal saját bővítményébe.

## Modulok

| Modul | Mit ad | Alapérték |
|---|---|---|
| `security` | XML-RPC ki, REST user-végpont és user-enumeration védelem, általános login-hiba, verzió-rejtés, biztonsági fejlécek (`mwc_security_headers` szűrővel bővíthető), admin bar a fronton ki | be |
| `performance` | emoji-script ki, heartbeat a fronton ki, `wp_head`-takarítás, SVG-filter ki, feedek ki (`mwc_disable_feeds` szűrővel visszaadható) | be |
| `disable_comments` | kommentek teljes kikapcsolása (front és admin); a `mwc_comments_keep_post_types` szűrővel tartalomtípusonként megtartható (pl. termékértékelés) | be |
| `analytics` | GA4, Meta pixel és GTM-konténer, kizárólag `wp-config` konstansokból, host-őrrel | be |

Plusz: `DISALLOW_FILE_EDIT`, ha a `wp-config.php` nem definiálta.

## Kapcsolók: három szint

Erősorrendben:

1. **`wp-config.php` konstans** — végső szó.
   ```php
   define( 'MWC_SECURITY', false );
   define( 'MWC_PERFORMANCE', false );
   define( 'MWC_DISABLE_COMMENTS', false ); // a kommentek maradjanak
   define( 'MWC_ANALYTICS', false );
   ```
2. **Távoli kapcsoló** az adatbázisban (`mwc_modules` option), WP-CLI-ből:
   ```
   wp mwc status
   wp mwc disable security
   wp mwc enable security
   wp mwc reset security
   ```
3. **Alapérték** a kódban.

Kód-szintű kivétel: `add_filter( 'mwc_enable_security', '__return_false' );`. A modulok a bővítmény betöltésekor dőlnek el, ezért ez a szűrő csak kötelezően betöltődő (mu-plugin) fájlból vagy korábban betöltő bővítményből hat. **Témából nem hat**: a téma később tölt be. Az állapot-jelentés mindig a ténylegesen betöltött állapotot mutatja, és jelzi (`elteres`), ha a mostani beállítás ettől eltér.

Webshop, ahol kell a termékértékelés (ez témából is adható, mert később fut):

```php
add_filter( 'mwc_comments_keep_post_types', function () { return array( 'product' ); } );
```

Kezelőfelület a WordPress adminban szándékosan nincs. Az állapot az Eszközök → Honlap egészség → Info → „MadWorks Core" szakaszban olvasható.

### Új funkciók bevezetése

Új biztonsági funkció az első kiadásban kikapcsolt alapértékkel érkezik. A kanári-csoporton távolról bekapcsoljuk, és ha rendben van, a következő kiadás hozza alapból bekapcsolva.

## Mérőkód

Azonosító nincs a kódban. Oldalanként a `wp-config.php`-ba valók:

```php
define( 'MWC_GA4_ID',          'G-XXXXXXXXXX' );
define( 'MWC_FB_PIXEL_ID',     '1234567890' );
define( 'MWC_GTM_ID',          'GTM-XXXXXXX' );
define( 'MWC_ANALYTICS_HOSTS', 'pelda.hu,www.pelda.hu' ); // csak itt mér!
```

A `MWC_ANALYTICS_HOSTS` a legfontosabb védelem: enélkül a helyi és a teszt-példány is az éles mérésbe írna. A GTM és a GA4 kizárja egymást: ha mindkettő be van állítva, a GTM nyer, és admin-értesítő szól.

## Ami szándékosan nincs benne

- **HSTS, rate-limit, WAF, éles CSP** — a szerver-réteg dolga. CSP-hez a `mwc_security_headers` szűrővel adható Report-Only fejléc.
- **Login-lassítás PHP-ból** — a `sleep()` szerver-folyamatot foglal; biztonsági bővítmény vagy a szerver feladata.
- **Cache és optimalizálás** — a cache-bővítmény rétege.

## Frissítés

A bővítmény a repó **kiadásait** figyeli (nem az ágat). Csak az jelenik meg frissítésként, amit tudatosan kiadásnak jelöltünk. Magától semmi nem települ.

Kiadás készítése:

1. Verzió-emelés a fejlécben és a `MWC_VERSION`-ben, új szakasz a `CHANGELOG.md`-ben, commit.
2. `sh tools/kiadas.sh` — elkészíti a `madworks-core.zip` fájlt a `dist/` mappába.
3. GitHub-kiadás a verzió címkéjével (`1.2.3` vagy `v1.2.3`), a ZIP feltöltve `madworks-core.zip` néven.

Az oldalak legfeljebb 12 órás késéssel látják az új kiadást.

## Verziózás

Semver. A változások a `CHANGELOG.md`-ben.
