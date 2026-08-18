# Nemesfém Biblia — WordPress + Elementor Free telepítés

## Mit tartalmaz ez a mappa?

`wp-content/plugins/nemesfem-biblia/` — egyedi bővítmény:

- Landing megjelenés shortcode-dal: `[nfb_landing]`
- Rendelési kalkulátor + „Megrendelem” → WooCommerce checkout
- Termék-ID beállítások (Beállítások → Nemesfém Biblia)
- Dedikálás támogatás (külön termék vagy kosár-díj)

## 1) Staging WordPress felállítása

1. Hozz létre staging site-ot (subdomain / Local / tárhely staging).
2. Telepítsd:
   - WordPress (PHP 8.0+)
   - **Hello Elementor** téma
   - **Elementor** (Free)
   - **WooCommerce**
   - **Nemesfém Biblia** bővítmény (ezt a mappát másold a `wp-content/plugins/` alá, vagy ZIP-eld fel)
3. Aktiváld a bővítményeket.

## 2) Elementor főoldal

1. Oldalak → Új oldal: pl. „Főoldal”.
2. Szerkesztés Elementorral.
3. Oldalbeállítások → Page Layout: **Elementor Canvas** (ha elérhető) vagy Full Width.
4. Adj hozzá egy **Shortcode** widgetet:
   ```
   [nfb_landing]
   ```
5. A shortcode-ot tartalmazó Elementor konténer:
   - Content Width: **Full Width** (ne Boxed ~1140px)
   - Padding: **0**
6. Publikáld.
7. Beállítások → Olvasás → A kezdőlap megjelenítése: **Egy statikus oldal** → válaszd a Főoldalt.

## 3) WooCommerce termékek

Hozz létre egyszerű termékeket (bruttó HUF árakkal), például:

| Termék | Ajánlott ár |
|--------|-------------|
| Kemény fedeles könyv | 12.900 Ft |
| Kemény fedeles + munkafüzet | 14.900 Ft |
| Kemény fedeles bundle | (csomagár) |
| Puha fedeles könyv | 9.900 Ft |
| Puha fedeles + munkafüzet | 11.900 Ft |
| Puha fedeles bundle | (csomagár) |
| Dedikálás | 1.000 Ft |

Másold be a termék ID-kat: **Beállítások → Nemesfém Biblia**.

## 4) SimplePay (következő lépés)

1. WooCommerce SimplePay gateway plugin telepítése.
2. Sandbox merchant adatok.
3. Callback / IPN URL a plugin doksija szerint.
4. Teszt: sikeres / megszakított / sikertelen fizetés.

Ajánlott plugin: a SimplePay hivatalos vagy jól karbantartott WooCommerce gateway (pl. OTP SimplePay / SimplePay for WooCommerce — a merchant szerződéshez igazítva).

## 5) Számlázz.hu (következő lépés)

1. WooCommerce ↔ Számlázz.hu plugin.
2. API kulcs staging/teszt fiókhoz.
3. Szabály: számla **csak fizetett** rendelésnél.
4. Teszt: 1 sikeres rendelés → e-számla e-mailben.

## 6) Gyors ellenőrzőlista

- [ ] `[nfb_landing]` megjelenik a főoldalon
- [ ] Kalkulátor számol
- [ ] „Megrendelem” a checkoutra visz (nem `#`)
- [ ] Kosárban a helyes termék
- [ ] HTTPS aktív
- [ ] ÁSZF / adatkezelés oldalak + checkout checkbox
- [ ] Favicon megjelenik a böngészőben

## Elementor szerkesztő (WP 7+)

Ha a szerkesztő nem tölt be (`elementorFrontend` / cross-origin frame hiba):

1. Frissítsd a **Nemesfém Biblia** bővítményt (1.1.5+): kikapcsolja a zavaró Document-Isolation-Policy headereket.
2. `wp-config.php`-ban emeld a WP memóriát (a System Info-ban most **40M** látszik — ez kevés):
   ```php
   define( 'WP_MEMORY_LIMIT', '256M' );
   ```
3. Elementor → Beállítások → Funkciók: kapcsold **ki** az **Editor V4** / Atomic Widgets kísérleteket, ments, hard refresh.
4. Böngészőben tiltsd az adblockert erre a domainre, majd próbáld inkognitóban.

## Fejlesztői megjegyzés

A landing HTML a bővítmény `templates/landing-body.html` fájljában van. CSS/JS: `assets/`.
A közvetlen rendelés URL: `/?nfb_order=1&pid=ID&qty=N&_wpnonce=...`

Éles feltöltés (cPanel FTP): a `.env` tartalmazza a belépési adatokat (nincs gitben). A plugin mappát a `deploy-plugin.py` viszi a `public_html/wp-content/plugins/nemesfem-biblia/` alá — ZIP-et nem kell kézzel feltölteni.

Fejlesztési zár (1.1.7+): a nyilvános oldal HTTP Basic Auth mögött van. Alapértelmezett belépés: felhasználó `nfb`, jelszó `AranyBiblia2026`. Kikapcsolás / csere: Beállítások → Nemesfém Biblia. WordPress adminba belépve a zár nem kérdezi.
