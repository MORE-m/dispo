# WP-P2-03 – MDT Schema 2.1.0 / Verarbeitung 2.2.0

**Datum:** 2026-12-02  
**Anlass:** Social-Stammdaten im Master Data Transfer

## Schema 2.1.0

Neue Pflicht-`DATA_FILES` (dürfen leer sein):

- `data/social_service_types.json` – Fachstammdaten, natürlicher Schlüssel `code`
- `data/social_price_lists.json` – Preisfamilie `social`, Schlüssel `inventory_code|medium_code|service_type_code|year|revision_number`

Inhalts-Apply schreibt neue Listen immer als `draft` (`PRICE_STATUS_ON_APPLY`).

## Verarbeitung 2.2.0

Preisstatus-Phase (Slice 7) um Familie `social` erweitert (Draft/Active/Archived, One-Active je Slot, Pin-/Referenzschutz).

## Nicht im Transfer

Calc-/Dispo-Social-Kinder bleiben in `EXCLUDED_TABLES` (Bewegungsdaten).
