# Uitleg: `includes/medewerker_functies.php`

Dit bestand bevat de rekenlogica voor het deel Medewerker (eisen 11-15): welke banen zijn vrij en hoe vol zit de dag. Er staan nog geen pagina's in; de pagina's gebruiken deze functies later.

## Het grote idee: rekenen en ophalen scheiden

- **Pure functies** krijgen alles als parameter en praten niet met de database. Daardoor test je ze met vaste testdata, snel en zonder database.
- **Database-functies** halen alleen gegevens op (met `prepare()` en `?`, nooit variabelen in de SQL) en geven die door aan een pure functie.

Een reservering is een rij met `id`, `baan_id`, `start_uur`, `uren` en `status`. De eindtijd is `start_uur + uren` en telt zelf niet mee: 14:00-16:00 en 16:00-18:00 botsen dus niet.

## De functies

### Pure functies

| Functie | Wat doet hij | Waarom zo |
|---|---|---|
| `medewerkerActieve($reserveringen)` | Houdt alleen reserveringen met status `actief` over. | Op een plek geregeld dat geannuleerd nergens meetelt. |
| `medewerkerBezetteBaanuren($reserveringen, $datum)` | Telt de bezette baanuren (1 baan x 1 uur). | Basis voor het percentage. Uren buiten de openingstijden tellen niet mee. |
| `medewerkerBezettingsgraad($reserveringen, $datum)` | Bezette baanuren / beschikbare baanuren x 100, afgerond op een geheel getal. | Beschikbaar = `AANTAL_BANEN` x (`sluitUur($datum)` - `OPEN_UUR`), dus openingstijden komen uit `config.php` en `regels.php`. |
| `medewerkerBouwRaster($reserveringen)` | Maakt `$raster[baan_id][uur] = reservering` voor het dagoverzicht. | De pagina hoeft dan alleen per baan en uur op te zoeken of er iets staat. |
| `medewerkerIsBaanVrij($opBaan, $start, $uren, $negeerId)` | Is deze baan vrij? Gebruikt `tijdenOverlappen()`. | `$negeerId` slaat de reservering zelf over, nodig bij wijzigen (anders botst je met jezelf). |
| `medewerkerVrijeBanen($banen, $reserveringen, $start, $uren, $alleenHekjes, $negeerId)` | Geeft de banen die vrij zijn, eventueel alleen met hekjes. | Hekjes (baan 7 en 8) zijn voor kinderen. |

### Database-functies

| Functie | Wat doet hij |
|---|---|
| `medewerkerReserveringenVanDag($pdo, $datum)` | Alle reserveringen van een dag, ook geannuleerde, met `baan_nummer`, `hekjes` en `klantnaam` (naam van het account, anders `gast_naam`; via `LEFT JOIN` en `COALESCE`). De pure functies negeren geannuleerde zelf. |
| `medewerkerAlleBanen($pdo)` | De 8 banen op nummer. |
| `medewerkerBeschikbareBanen($pdo, $datum, $start, $uren, $alleenHekjes, $negeerReserveringId)` | Combineert de twee hierboven met `medewerkerVrijeBanen()`. |

## Rekenvoorbeelden

- **Doordeweeks:** 8 banen x (22 - 14) = 64 baanuren. Vier reserveringen van 4 uur = 16 bezet. 16 / 64 = 25%.
- **Weekend:** 8 x (24 - 14) = 80 baanuren. 20 bezet = 25%.
- **Geannuleerd:** op maandag een actieve reservering van 2 uur en een geannuleerde van 2 uur: 2 / 64 = 3,1%, dus 3%.
- **Overlap:** baan 1 is bezet van 14 tot 16. Zoek je 15-16, dan botst het. Zoek je 16-17, dan niet.
- **Wijzigen:** reservering 5 staat op baan 1 van 14 tot 16 en wordt 15 tot 17. Met `$negeerId = 5` is baan 1 vrij, zonder niet.

## Welke test hoort erbij

De tests staan in `tests/medewerker_test.php`.

| Test | Wat wordt gecontroleerd |
|---|---|
| UT-34 | Lege dag: 8 banen vrij |
| UT-35 | Bezet 14-16: niet vrij om 15, wel om 16 |
| UT-36 | Geannuleerd telt niet mee |
| UT-37 | Slot 15-17 raakt reservering 16-17 |
| UT-38 | Zelfde baan overlappend = conflict (`medewerkerIsBaanVrij` geeft `false`), andere baan niet |
| UT-39 | Eigen reservering negeren bij wijzigen |
| UT-40 t/m UT-43 | Bezettingsgraad: lege dag, maandag 25%, zaterdag 25%, geannuleerd |
| MW-01 t/m MW-19 | Extra: verkeerd `$negeerId`, aansluitende tijden, hekjesfilter, volle dag = 100%, grenzen 14:00, 21-22 en 22-24, magic-bowlenuren in het weekend, het raster |
| DB-01 t/m DB-10 | Database: banen, klantnaam, dagfilter, bezetting, beschikbaarheid, hekjes, `negeerId`, SQL-injectie |

UT-44 t/m UT-48 (annuleren, bewerkbaar, zoekfilter) gaan over andere functies (`annuleerWaarden`, `medewerkerMagBewerken`, `filterReserveringen`) en staan hier dus niet. Ze zijn later gebouwd en staan uitgelegd in `15-uitleg-reserveringen.md`.

## Hoe de pagina's ze later gebruiken (alleen beschrijving)

- **`bezetting.php`:** haalt met `medewerkerReserveringenVanDag()` en `medewerkerAlleBanen()` de data op, toont het rooster uit `medewerkerBouwRaster()` en het percentage uit `medewerkerBezettingsgraad()`. Alles dat je uitvoert gaat door `e()`.
- **`reservering_nieuw.php`:** na `valideerTijdslot()` en `valideerGasten()` roept hij `medewerkerBeschikbareBanen()` aan voor de keuzelijst met banen (met `$alleenHekjes = true` als er kinderen meespelen). Vlak voor het opslaan controleer je opnieuw, want een collega kan net dezelfde baan hebben geboekt.
- **`reserveringen.php`:** gebruikt `medewerkerReserveringenVanDag()` voor de lijst en bij verplaatsen `medewerkerBeschikbareBanen(..., $negeerReserveringId)`.

## Tests draaien

Eerst `mariadb -uroot < bowling.sql` (zodat de database bestaat), dan in de projectmap:

```
php tests/medewerker_test.php
php tests/regels_test.php
php tests/auth_test.php
```

Met XAMPP: open de shell en gebruik PHP van XAMPP, bijvoorbeeld `C:\xampp\php\php.exe tests\medewerker_test.php` (MySQL in XAMPP moet aan staan voor de database-tests). Elke regel begint met OK of FOUT; de exitcode is 0 als alles slaagt. Zonder databaseverbinding staat er "DB-tests overgeslagen" en draait alleen het pure deel. De database-tests draaien in een transactie die wordt teruggedraaid, dus de testdata verandert niet.

## Keuzes en aannames

- De plannen noemen `beschikbareBanen`, `heeftConflict` en `bezettingsgraad`. Ik gebruik het voorvoegsel `medewerker` (werkafspraken). `heeftConflict` is `medewerkerIsBaanVrij` geworden, met omgekeerde uitkomst (vrij = geen conflict). `bezettingsgraad` geeft een `int` in plaats van een `float`.
- De pure functie `medewerkerVrijeBanen` controleert de openingstijden niet; dat doet `valideerTijdslot()` in de pagina.
- Een reservering die over de sluitingstijd heen loopt (bij foute data) telt alleen de uren binnen de openingstijd.
- `medewerkerReserveringenVanDag` geeft ook geannuleerde reserveringen terug, zodat de pagina ze kan tonen; de pure functies negeren ze.
- Afronden gebeurt met `round()`: 2 van 64 baanuren is 3%.
- De database-tests gebruiken datum 2030-01-07, zodat ze de testdata van `bowling.sql` niet raken.
