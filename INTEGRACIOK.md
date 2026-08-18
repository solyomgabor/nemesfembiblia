# SimplePay + Számlázz.hu bekötési checklist

## SimplePay

1. Merchant szerződés + sandbox hozzáférés.
2. WooCommerce fizetési kapu plugin telepítése / aktiválása.
3. Beállítások (sandbox előbb):
   - Merchant ID / HUF account
   - Secret key (ne commitold)
   - Return / cancel / timeout / IPN URL-ek
4. Tesztkártyákkal:
   - sikeres fizetés → rendelés `processing` / `paid`
   - megszakítás → megfelelő státusz
   - sikertelen → megfelelő státusz
5. Éles kulcsok csak staging zöld után.

## Számlázz.hu

1. Számlázz.hu fiók + API kulcs.
2. WooCommerce számlázó plugin.
3. Trigger: **csak sikeres fizetés után** (ne rendelésleadáskor).
4. Mezők: név, cím, email; cégnél adószám.
5. Ellenőrzés: egy rendelés = egy számla (ne duplikáljon).
6. Számla PDF / sorszám látszik a rendelés adminban.

## Közös go-live

1. Staging E2E OK.
2. Staging → éles másolás.
3. Éles kulcsok.
4. 1 valós próbarendelés.
5. Monitorozás 24–48 óráig.
