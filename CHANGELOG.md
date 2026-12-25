# Változások

## 1.0.0 – kiadásra vár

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
