---

# BridgeOne

Integracioni servis između HotelSync API-ja i eksternog sistema. Koristi lokalnu MySQL bazu podataka za mapiranje i evidenciju rezervacija.

**Tehnološki stek:** PHP 8.2 (proceduralni pristup), MySQL 8.0, mysqli, cURL.

---

## Brzi start (Quick Start)

### 1. Pokretanje putem Docker-a

```bash
cp .env.example .env

docker-compose up -d
```

Prilikom prvog pokretanja, potrebno je izvršiti SQL skriptu iz `docker/db/schemas.sql` (migracija pri inicijalizaciji kontejnera).

### 2. Izvršavanje komandi

Komande se pokreću unutar kontejnera `bridgeone_app`:

```bash
docker exec -it bridgeone_app php /var/www/html/commands/sync_catalog.php
docker exec -it bridgeone_app php /var/www/html/commands/sync_reservations.php
docker exec -it bridgeone_app php /var/www/html/commands/update_reservation.php --reservation_id=606308
docker exec -it bridgeone_app php /var/www/html/commands/generate_invoice.php --reservation_id=606308
```

---

## Implementirane funkcionalnosti

### Zadatak 1 — Sinhronizacija kataloga

* Autorizacija na HotelSync API.
* Preuzimanje soba i tarifnih planova.
* Upis/ažuriranje u lokalnoj bazi podataka.
* `room_uid`: format `HS-{ROOM_ID}-{slug_room_name}`.
* `plan_uid`: format `HS-{RATE_PLAN_ID}-{meal_plan}`.

### Zadatak 2 — Import rezervacija

* Preuzimanje rezervacija iz API-ja.
* Mapiranje soba i tarifnih planova.
* Upis u tabele `reservations` i `reservation_items`.
* `lock_id`: format `LOCK-{reservation_id}-{arrival_date}`.

### Zadatak 3 — Ažuriranje / otkazivanje rezervacije

* Preuzimanje podataka iz API-ja i provera postojanja u bazi.
* Poređenje `payload hash`-a; ako postoje promene — vrši se ažuriranje.
* Zapis u `audit_log` (statusi: updated / cancelled).
* Otkazane rezervacije ostaju u bazi, a događaj se beleži u logu.

### Zadatak 4 — Generisanje računa (Invoice)

* Kreiranje računa i upis u tabelu `invoices`.
* Format broja: `HS-INV-YYYY-000001`.
* Zaštita od dupliranja pri paralelnom pokretanju (atomski brojač `invoice_counter`).
* U slučaju greške pri slanju — do 5 pokušaja (`retry`), zatim status postao `failed`.
* Stavke računa (`line items`) se čuvaju u JSON formatu (sobe, cene).

### Zadatak 5 — Webhook
**Endpoint:** `POST /webhooks/otasync.php`

* Prijem i validacija JSON-a (objekat rezervacije, identičan onom iz `get-reservation`).
* Računanje `payload hash`-a i čuvanje događaja u `webhook_events`.
* Zaštita od duplih zahteva na osnovu `payload_hash`.
* Ažuriranje rezervacije u bazi podataka.
* Podržani tipovi događaja: `created`, `updated`, `cancelled`.

---

## Struktura projekta

```
bridgeone/
├── docker/
│   ├── db/
│   │   └── schemas.sql      # Šema baze
│   ├── nginx/
│   └── php/
├── src/
│   ├── commands/            # CLI skripte
│   │   ├── sync_catalog.php
│   │   ├── sync_reservations.php
│   │   ├── update_reservation.php
│   │   └── generate_invoice.php
│   ├── webhooks/
│   │   └── otasync.php
│   ├── utils/
│   │   ├── api.php
│   │   ├── auth.php
│   │   ├── db.php
│   │   └── reservation_helpers.php
│   ├── bootstrap.php
│   └── config.php
└── docker-compose.yml
```

---

## Varijable okruženja (.env)

| Varijabla | Opis |
| :--- | :--- |
| **DB_HOST** | Host MySQL baze (u Docker-u: `db`) |
| **DB_NAME** | Naziv baze podataka |
| **DB_USER** | Korisničko ime |
| **DB_PASS** | Lozinka |
| **API_BASE_URL** | URL HotelSync API-ja |
| **HOTELSYNC_TOKEN** | API token |
| **HS_USER_LOGIN** | HotelSync korisničko ime |
| **HS_USER_PASSWORD** | HotelSync lozinka |
| **HS_PROPERTY_ID** | ID objekta (property) |

---

## Portovi

* **8080** — nginx (web server)
* **3307** — MySQL (eksterni port za pristup bazi)

---

