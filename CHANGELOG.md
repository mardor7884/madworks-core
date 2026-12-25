# Változások

## 1.0.1 – kiadásra vár

Javítókiadás, új funkció nélkül. Egyetlen oldal viselkedése sem változik magától.

**Javítva**

- Mérés: ha GTM-konténer és GA4-azonosító is be van állítva, a GA4 `gtag.js` kimarad (eddig duplán mért, a leírással ellentétben).
- Belépés: az általános hibaüzenet csak a WordPress saját név- és jelszóhibáit cseréli. Más bővítmények üzenetei (pl. a Wordfence kétlépcsős kódja vagy zárolása) változatlanul megjelennek.
- Két példány: ha a bővítmény két mappában is fent van, a második csendben kilép, nem okoz végzetes hibát. A kapcsoló-függvények ezért külön fájlba kerültek (`inc/modules.php`).
- Fejlécek: a biztonsági fejlécek küldése előtt ellenőrzés, hogy még küldhetők-e.
- Yoast SEO mellett a szerzői oldaltérkép nem adja ki a felhasználóneveket (a térkép az indexből is kikerül).
- Állapot-jelentés: azt mutatja, ami a betöltéskor ténylegesen történt. A későn érkező modul-szűrőt külön jelzi.

**Új szűrő**

- `mwc_comments_keep_post_types`: tartalomtípusonként megtartható a komment vagy értékelés (alapból üres, tehát minden zárva marad). Webshopnál: `array( 'product' )`.

**Leírás**

- A `mwc_enable_<modul>` szűrő témából nem hat (a téma később tölt be, mint a bővítmény); ezt a README kimondja.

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
