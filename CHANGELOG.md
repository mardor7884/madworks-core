# Változások

## 1.0.1 – kiadásra vár

Javítókiadás, új funkció nélkül. A legtöbb oldalon semmi nem változik. Ahol igen, az lent áll.

**Javítva**

- Mérés: ha GTM-konténer és GA4-azonosító is be van állítva, a közvetlen GA4-betöltés (`gtag.js`) kimarad, ahogy a leírás eddig is állította.
- Belépés: az általános hibaüzenet csak a WordPress saját név- és jelszóhibáit váltja ki. A WordPress belépőoldalán ez hibánként történik: más bővítmények hibái (pl. a Wordfence kétlépcsős kódja vagy zárolása) megmaradnak, vegyes esetben is. Más belépő-űrlapokon (pl. a WooCommerce Fiókom oldala) a csere csak akkor történik meg, ha a megjelenő szöveg szóról szóra a WordPress saját név- vagy jelszóhibája.
- Két azonos példány: ha a bővítmény két mappában is fent van, a második csendben kilép. A kapcsoló-függvények ezért külön fájlba kerültek (`inc/modules.php`).
- Fejlécek: a biztonsági fejlécek küldése előtt ellenőrzés, hogy még küldhetők-e.
- Yoast SEO mellett a szerzői oldaltérkép üres, és kikerül az oldaltérkép-indexből (a szerzői archívumot a bővítmény eddig is átirányította).
- Állapot-jelentés: azt mutatja, ami a betöltéskor ténylegesen történt, és jelzi, ha a mostani beállítás ettől eltér.
- A kiadás-script ellenőrzi, hogy a csomag hiánytalan.

**Új szűrő**

- `mwc_comments_keep_post_types`: tartalomtípusonként megtartható a komment vagy értékelés. Alapból üres, tehát minden zárva marad. Webshopnál: `array( 'product' )`.

**Ahol a frissítés után változik valami**

- **GTM és GA4 azonosító együtt:** a közvetlen GA4 megszűnik. Ha a GTM-konténer nem küld GA4-mérést, a GA4 a frissítés után nem mér. Frissítés előtt tisztázandó, melyik küldi.
- **Yoast SEO szerzői oldaltérképpel:** a térkép eltűnik az indexből.
- **Belépési hibák:** a Wordfence és más bővítmények üzenetei mostantól láthatók (eddig a bővítmény elnyelte őket).

**Frissítési szabály**

- Egy oldalon egy példány: a bővítmény a meglévő mappájában frissüljön. Két KÜLÖNBÖZŐ verzió két mappában végzetes hibát okozhat, mert az 1.0.0 és a régebbi példányokban nincs védelem.
- Termékértékelés: ha egy webshopon kell, a `mwc_comments_keep_post_types` szűrőt a bővítmény első felrakása ELŐTT kell beállítani. A már lezárt termékeket utólag egyenként kell visszanyitni.
- A `mwc_enable_<modul>` szűrő témából nem hat (a téma később tölt be, mint a bővítmény).

## 1.0.0 – 2026-12-25

Az első nyilvános kiadás. A bővítmény mostantól csak a minden oldalon közös réteget tartalmazza.

**Új**

- Frissítés a GitHub-kiadásokból: az új verzió megjelenik a WordPress és a MainWP frissítései között.
- Háromszintű modul-kapcsoló: `wp-config` konstans → távoli kapcsoló (`wp mwc enable|disable|reset`) → alapérték.
- Állapot-jelentés: Honlap egészség → Info, és `wp mwc status`.
- A kísérő bővítmények a `mwc_modules` szűrővel jelenthetik be a saját moduljaikat.

**Javítva**

- A szerző-átirányítás már nem fut le REST-kérésekre (a szerkesztő szerzőre szűrt lekérdezései eddig átirányítást kaptak).
- A `?author=N` kérés a WordPress saját átirányítása előtt kap választ, így a felhasználónév nem szivárog ki a Location fejlécben.

**Kiköltözött**

- A foglalás-, számlázás- és utalvány-modulok a MadWorks Foglalás bővítménybe kerültek. A `MWC_*` kapcsolók neve nem változott.
- A Flexi foglalás-mérés a MadWorks Flexi bővítménybe került.
- Ha egy oldalon a régi kapcsolók élnek, de az új helyük nincs telepítve, admin-értesítő figyelmeztet.

**Átállás 0.x-ről**

Ahol kiköltözött modul fut: előbb a kísérő bővítményt kell feltenni és aktiválni, utána frissíthető ez a bővítmény 1.0-ra.
