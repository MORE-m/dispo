# Pre-UAT Browser UAT-01…23 (PO-09 Closure)

Legende: PASS (browser)=Suite-Assert; PASS (feature|unit|e2e-ci)=wiederverwendet, klar gelabelt; OPEN=nicht reproduziert.

Siehe aktualisierte Suite `tests/e2e/pre-uat-integrated-01-23.spec.ts`.

Wesentliche Korrekturen:
- UAT-10: S4 1.500 EUR ohne Social-Preislisten → PASS (feature) SocialBoosterStandardPriceTest (kein Lieferblocker)
- UAT-17: 01.03.–28.03.2027 → PASS (unit) calculation-campaign-period.test.ts
- UAT-04: beide Rabattarten Pflicht; Referenz 7200 Unit LayeredDiscountTest
- UAT-13: count()>0 statt >=0
- UAT-22: UI-STALE-01 = OPEN (nicht behoben)
