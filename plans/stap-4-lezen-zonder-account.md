# Stap 4: Lezen zonder account

Live op zondag 31 januari 2027. Vier delen, elk met een eigen branch en pull request. `main` werkt na elke merge.

Stand: 30 november 2026. Deel A (PR #6) en deel B (PR #8) zijn gemerged. Deel C wacht op de besluiten onder "Jij beslist".

## Doel

Een jeugdtrainer vindt zonder account een serie voor zijn leeftijdsgroep, ziet de oefeningen in volgorde en bekijkt elke oefening stap voor stap. Er staan drie series live: Kruisen, De break en 6-0-dekking.

## Aanpak

| Deel | Wat | Wie |
|---|---|---|
| A | Export: van Markdown en serie-bestanden naar één JSON-bestand | Claude Code |
| B | Datamodel en import in de database | Claude Code: de tests, het datamodel en het importcommando. Kay reviewt |
| C | De drie pagina's | Kay schrijft de eerste versie, Claude Code de tests, de review en de afwerking |
| D | Vindbaarheid, deploy en vrijgave | Claude Code, Kay controleert live |

**A. Export.** `scripts/export-library.mjs` leest de items uit `coachboard/src/content/library/` en de series uit `content/series/nl/`. Het laadt de code van het Coachboard via Vite, zoals `coachboard/scripts/import-link.mjs` doet, en gebruikt dezelfde controles als de build van het Coachboard. Het schrijft `database/data/library.json`, dat niet in git komt. Per Nederlands item: slug, type, titel, categorie, leeftijden, niveau, samenvatting, de lijsten, het bord, de link (met `encode()`) en het pad van de Coachboard-pagina (met `itemPath()`). Elke fout stopt het script.

Een serie-bestand is `content/series/nl/<slug>.md` met `title`, `summary`, `ages` en `items` (de slugs in volgorde). Kay schrijft de drie bestanden.

**B. Datamodel en import.** De tabellen. Claude Code schrijft de migraties en de modellen, Kay reviewt ze: besluit van 30 november. Eerst stond hier dat Kay ze zelf schrijft.

- `series`: `lang`, `slug`, `title`, `summary`, `ages` (jsonb), `position`. Uniek op `lang` en `slug`.
- `exercises`: `lang`, `slug`, `type`, `title`, `category`, `ages` (jsonb), `level`, `summary`, `details` (jsonb), `board` (jsonb), `link`, `canonical_path`, `archived_at`. Uniek op `lang` en `slug`.
- `exercise_series`: `series_id`, `exercise_id`, `position`. Uniek op serie en positie, en op serie en oefening. De naam is die van Laravel zelf: de twee modellen op alfabet.

`ages` is de lijst leeftijdsgroepen zoals in `library.json` en het Coachboard, de jongste eerst, bijvoorbeeld `["u12", "u14"]`. `agesLabel()` krijgt hem zo, en het filter zoekt met `whereJsonContains`.

`php artisan library:import` leest het JSON-bestand in één transactie. Opnieuw draaien verandert niets. Een oefening die uit de bron verdwijnt wordt gearchiveerd en niet verwijderd, zodat bewaarde trainingen in stap 5 heel blijven.

**C. Pagina's.** Drie routes, zonder account bereikbaar:

- `/nl`: de series, met een filter op leeftijd als gewone links.
- `/nl/series/{serie}`: de oefeningen in volgorde.
- `/nl/series/{serie}/{oefening}`: titel, kenmerken, samenvatting, de stappen als tekening met hun zin, de lijsten, en Vorige en Volgende binnen de serie. De opbouw volgt de itempagina van het Coachboard.

Elke oefening heeft twee knoppen naar het Coachboard: "Afspelen" (`/nl/board/link/#t=<link>`) en "Open in het bord" (`/nl/board/#t=<link>`). De viewer leest het bord uit de URL, dus inline afspelen komt later.

Bestaande teksten komen uit de submodule (`t()`, `agesLabel()`, `levelLabel()`, `categoryInfo()`), zodat de woorden gelijk blijven.

**D. Vindbaarheid en vrijgave.** De canonical van een oefening wijst naar de Coachboard-pagina (`https://handballcoachboard.com/nl/<canonical_path>`). Series en de startpagina zijn hun eigen canonical. Op Laravel Cloud komen `npm run export` vóór `npm run build:ssr` in de build-commando's, en `php artisan migrate --force` en `php artisan library:import` in de deploy-commando's.

## Tekst ter goedkeuring

Nieuwe tekst is eerst van Kay. Voorstel:

- Startpagina: de kop en één zin eronder. Voorstel voor de zin: "Oefeningen in een vaste opbouw, stap voor stap op het bord."
- Filter: "Leeftijd" en "Alle leeftijden".
- Serie: "{n} oefeningen". Oefening: "Oefening {n} van {count}" en "Terug naar {serie}".
- Paginatitels in de vorm van het Coachboard, met de naam van deze site (voorstel 6): een oefening "Kruisen in tweetallen – handbaloefening | {naam}", een tactiek "… – handbaltactiek | {naam}", een serie "Kruisen – oefenserie | {naam}", de startpagina "{naam}". De beschrijving is de samenvatting; op de startpagina de zin onder de kop.

Bestaand en ongewijzigd: "Afspelen", "Open in het bord", "Vorige", "Volgende", "Stap voor stap", "Aandachtspunten" en de kopjes van een oefening.

**Besluit:** open.

## Risico's

- **Twee waarheden.** De export controleert opnieuw wat de build van het Coachboard al controleert. Wijken die twee af, dan is de code in `coachboard/` de maatstaf, niet onze kopie van de regels.
- **Link per omgeving.** Dezelfde tekening kan per omgeving tot andere bytes comprimeren. Vergelijk in tests daarom borden, nooit de tekst van een link.
- **Dubbele inhoud.** Dezelfde oefening staat op twee adressen. De canonical lost dat op; een test bewaakt hem.
- **Inhoud op tijd.** Drie series met elk drie oefeningen vragen nieuwe items in januari. Die komen uit de schrijfkalender van stap 2.
- **Vite+.** De starterkit bouwt met Vite+ (`vp`); `vite` is daar een alias. Het exportscript laadt de code van het Coachboard via die Vite. Deel A bewijst als eerste dat dat werkt.

## Jij beslist

Open op 30 november. Elk besluit staat bij zijn voorstel.

- Vóór deel C, sessie 1: voorstel 1, 2, 3 en 5 in de aanvullingen hieronder.
- Vóór deel C, sessie 2: de tekst onder "Tekst ter goedkeuring" en voorstel 6, de naam van de site.
- Vóór deel D: voorstel 4 en de drie serie-bestanden. Voor de bestanden staan voorstellen bovenaan `plans/oefeningen/kruisen.md`, `de-break.md` en `6-0-dekking.md`. Kay schrijft ze, eerst met de twee oefeningen per serie die al in het Coachboard staan. **Besluit:** open.
- De vorm van het filter in de URL, alleen bij nee op voorstel 3. Voorstel: `/nl?age=13-14`, in jaren zoals op de site.
- Drie dev-dependencies:
  - `yaml` (npm): de front matter lezen in het exportscript. Zonder: een eigen parser, en die is breekbaar. **Besloten:** ja, samen met `zod`, in deel A (PR #6).
  - `@playwright/test` en `@axe-core/playwright` (npm): browsertests en toegankelijkheid, zoals in het Coachboard. De starterkit brengt zelf geen browsertests mee. Claude Code weegt eerst de browsertests van Pest af en legt het verschil voor, in deel C, sessie 2.

## Aanvulling van 23 november 2026

Drie voorstellen, uit het plan van stap 2 en dat van stap 5. Elk geldt pas na Kays ja; het besluit staat eronder. De startprompts van deel C en D verwijzen hiernaar.

### 1. Publieke pagina's zonder sessie en zonder cookie

`/nl` loopt nu door de groep `web`. Elke bezoeker krijgt daardoor twee cookies: de sessie en `XSRF-TOKEN`. Met `SESSION_DRIVER=database`, de standaard in `config/session.php` en `.env.example`, komt er per bezoeker ook een rij in `sessions`, met IP-adres en browser. De documentatie van Laravel Cloud noemt die instelling als iets wat je zelf zet. Kijk bij de variabelen van de omgeving wat er live geldt.

Voorstel: de publieke routes krijgen een eigen groep, zonder sessie, cookies en CSRF. Lezen laat dan niets achter in de database. De rand van Laravel Cloud kan een antwoord met `Set-Cookie` ook niet bewaren; zonder cookie kan dat later wel. Het gevolg voor stap 5: een publieke pagina weet niet wie er is ingelogd, en linkt daarom gewoon naar de pagina's achter het inloggen.

Bij ja, in deel C, sessie 1: tests dat de startpagina, een serie en een oefening geen `Set-Cookie` sturen en geen rij in `sessions` schrijven, ook met de sessie in de database. `HandleInertiaRequests` deelt nu `auth.user`, en dat vraagt een sessie: zoek in de documentatie van Inertia 3 uit wat een pagina zonder sessie nodig heeft. Lukt het niet, stop en meld het.

**Besluit:** open.

### 2. Een korte privacypagina

Vanaf 31 januari sturen we trainers naar de site. De host verwerkt dan hun IP-adres. De privacypagina van het Coachboard gaat over Cloudflare, niet over Laravel Cloud. Voorstel: `/nl/privacy` met de tekst hieronder, gelinkt in de voet van elke pagina. Stap 5 breidt haar uit. Het is een vierde paginatype: een route, een test en een toegankelijkheidscontrole erbij.

Voorstel voor de tekst, met de zinnen van het Coachboard waar die passen:

> Lezen kan zonder account. Deze site zet daarbij geen cookies.
>
> **Wie deze site beheert.** Deze site wordt beheerd door Kay Hardam. Vragen over je privacy? Mail naar contact@handballcoachboard.com. Je adres en je bericht gebruiken we alleen om je te antwoorden.
>
> **Hosting.** De site draait bij Laravel Cloud, in Frankfurt. Om pagina's te leveren en de site tegen misbruik te beschermen, verwerken Laravel Cloud en Cloudflare technische gegevens, zoals je IP-adres en je browser. Dat doet elke webserver. Wij gebruiken die gegevens niet om je te herkennen. Logregels verdwijnen na één dag.
>
> **Het bord.** Afspelen en Open in het bord brengen je naar handballcoachboard.com. Daar geldt de privacypagina van het Coachboard.
>
> **Wijzigingen.** Verandert er iets, dan passen we deze pagina aan en de datum bovenaan.

De eerste zin klopt alleen met voorstel 1. "Na één dag" geldt voor het plan Starter van Laravel Cloud. Dit is geen juridisch advies.

Bij ja: de pagina komt in deel C, en in deel D in de SSR-test en de Lighthouse-meting.

**Besluit:** open.

### 3. Het filter op leeftijd later

Alle acht series zijn voor 13 t/m 16 jaar (`plans/stap-2-inhoud.md`). "13-14 jaar" en "15-16 jaar" tonen dus dezelfde lijst: een filter dat niets doet. Voorstel: stap 4 bouwt het filter niet. Het komt terug zodra een serie andere leeftijden heeft. De kolom `ages` blijft, en elke serie toont haar leeftijd met `agesLabel()`.

Bij ja vervalt: het filter in de tests en de pagina's van deel C, de teksten "Leeftijd" en "Alle leeftijden", de vorm van het filter in de URL en de regel over het filter in "Klaar als". De browsertest gaat van de startpagina direct naar een serie.

**Besluit:** open.

## Aanvulling van 30 november 2026

Drie voorstellen na deel B. Elk geldt pas na Kays ja; het besluit staat eronder. De startprompts van deel C en D verwijzen hiernaar.

### 4. Een bestand zonder series is een fout

Nu mag `library.json` zonder series: de serie-bestanden zijn er nog niet. Door besluit A haalt zo'n bestand alle series weg, met hun koppelingen. De volgende goede import zet ze terug, met nieuwe ids; tot dan heeft de site geen series. Voorstel: zodra de drie serie-bestanden er zijn, is een bestand zonder series een fout en blijft de database ongemoeid, net als bij besluit C.

Bij ja: in deel D, met een test. Tot dan mag een lege lijst.

**Besluit:** open.

### 5. Een gepubliceerde URL van een oefening blijft werken

Een oefening staat onder haar serie: `/nl/series/{serie}/{oefening}`. Haalt een import haar uit die serie of archiveert hij haar, dan geeft dat adres een 404, want gearchiveerde oefeningen vallen overal weg. Volgens `AGENTS.md` blijft een gepubliceerde URL werken. Voorstel:

- Staat de oefening nu in een andere serie, dan stuurt het adres door (301) naar haar plek daar; bij meer series naar de eerste op positie.
- Staat ze in geen serie meer, of is ze gearchiveerd, dan stuurt het adres door naar de serie.
- Een slug die nooit heeft bestaan, geeft een 404.

Een serie die je weghaalt (besluit A), geeft daarna een 404, met alles eronder. Wil je dat niet, dan wordt een serie net als een oefening gearchiveerd: een migratie en een aanpassing van de import erbij.

Bij ja: in deel C, sessie 1, een test voor elk geval. Bij nee: ook een gearchiveerde slug geeft een 404.

**Besluit:** open.

### 6. De naam van de site

De site heeft nog een werktitel. De naam komt in de kop van de startpagina, in elke paginatitel (deel D) en als afzender van de mail in stap 5. Voorstel: Handball Coachboard Academy. Zo heet ook het adres, academy.handballcoachboard.com, en het sluit aan op Handball Coachboard.

Bij ja: de naam komt overal waar nu de werktitel staat, ook in `AGENTS.md` en `plan.md`.

**Besluit:** open.

## Klaar als

- [ ] Drie series staan live, elk met minstens drie oefeningen.
- [ ] De startpagina, een serie en een oefening tonen hun inhoud zonder JavaScript.
- [ ] Het filter op leeftijd werkt met gewone links.
- [ ] "Afspelen" opent de viewer van het Coachboard met het juiste bord, en "Open in het bord" de editor.
- [ ] De canonical van elke oefening wijst naar de Coachboard-pagina.
- [ ] De tests zijn groen in CI: export, import, routes, en de browsertest op telefoonformaat met toegankelijkheidscontrole.
- [ ] Een Lighthouse-meting op telefoonformaat van de drie paginatypes staat in de pull request van deel D.
- [ ] Kay heeft elke diff gelezen, de tekst goedgekeurd en gemerged.

## Startprompts

Controleer elke prompt vóór gebruik tegen wat de vorige sessie heeft opgeleverd.

### Deel A: export

```text
Lees AGENTS.md en plans/stap-4-lezen-zonder-account.md. Werk alleen aan deel A, op de branch step-4a-export.

Doel: scripts/export-library.mjs maakt database/data/library.json uit de submodule en de serie-bestanden.

1. Lees in coachboard/, zonder er iets te wijzigen: docs/link-format.md, src/content.config.ts,
   src/content/AGENTS.md ("The build fails on"), src/data/library.ts, src/lib/library.ts,
   src/data/categories.ts en scripts/import-link.mjs (het patroon om TypeScript via Vite te laden).
2. Leg het formaat van een serie-bestand vast: content/series/nl/<slug>.md met title, summary (minstens
   50 tekens), ages (een aaneengesloten reeks uit AGES) en items (slugs in volgorde). Kay levert de echte
   bestanden; maak zelf alleen fixtures voor de tests.
3. Schrijf het script. Het leest alle items in alle talen, past dezelfde controles toe als de build van het
   Coachboard (met de functies uit coachboard/, niet met een eigen versie), en schrijft de Nederlandse items en
   de series weg zoals het plan beschrijft. Een serie die naar een onbekend item wijst is een fout. Bij een
   fout: één regel per fout en exit 1.
4. Zet de pure functies in scripts/lib/ en test ze met node --test. Vergelijk borden, nooit linkteksten.
5. Voeg het npm-script "export" toe, zet database/data/library.json in .gitignore en laat CI de export en
   de tests draaien.

Dependency ter goedkeuring: yaml (npm, dev) voor de front matter. Noem versie, grootte, reden en het
alternatief, en wacht op Kays ja voordat je hem toevoegt.

Lees je eigen diff na en open de pull request: wat, waarom, hoe te testen, risico's, en wat je niet hebt
kunnen testen.
```

### Deel B, sessie 1: tests voor het datamodel en de import

```text
Lees AGENTS.md en plans/stap-4-lezen-zonder-account.md. Werk alleen aan deel B, sessie 1, op de branch
step-4b-import.

Doel: tests die nu nog falen. Kay schrijft daarna zelf de migraties en de modellen.

1. Maak een kleine fixture van library.json: twee series, vier oefeningen, één oefening in beide series.
2. Schrijf tests voor de modellen: een serie geeft haar oefeningen in volgorde, een oefening kent haar
   series, en gearchiveerde oefeningen doen niet mee.
3. Schrijf tests voor php artisan library:import: de eerste run vult de tabellen, een tweede run verandert
   niets, een gewijzigde titel wordt bijgewerkt, een verdwenen oefening wordt gearchiveerd, en een kapot
   bestand laat de database ongemoeid en geeft een foutcode.
4. Schrijf voor Kay op, in het Nederlands: welke migraties en modellen de tests verwachten, en waar in de
   Laravel-documentatie hij migraties, Eloquent-relaties en casts vindt.

Schrijf zelf geen migraties, modellen of het commando. Stop na punt 4.
```

### Deel B, sessie 2: het datamodel en het importcommando

Op 30 november besloot Kay dat Claude Code de migraties en de modellen schrijft. Dit is de startprompt van die dag. Hij vervangt de eerdere, waarin Claude Code Kays migraties zou reviewen.

```text
Lees AGENTS.md en plans/stap-4-lezen-zonder-account.md. Werk alleen aan deel B, sessie 2, op de branch
step-4b-import.

Kay heeft op 30 november besloten dat jij de migraties en de modellen schrijft. Hij reviewt ze in de pull
request. De tests van sessie 1 zijn de opdracht: verander ze niet. Lijkt een test fout, stop dan en leg
het voor.

1. Schrijf de migraties en de modellen voor de tabellen van deel B, tot de modeltests van sessie 1 slagen.
2. Schrijf php artisan library:import tot alle tests van sessie 1 slagen. Eén transactie; duidelijke
   meldingen; een foutcode bij elke fout.
3. Controleer dat de tests op PostgreSQL draaien, lokaal en in CI.
4. Lees je eigen diff na en open de pull request: wat, waarom, hoe te testen, risico's, en wat je niet hebt
   kunnen testen. Leg daarin in gewone taal uit wat elke migratie en elk model doet, met een link naar de
   documentatie van Laravel.
```

Kays besluiten bij deze sessie, uitgevoerd in PR #8: A. Een serie die uit library.json verdwijnt wordt verwijderd, met haar koppelingen. B. Een test dat lang+slug uniek is, voor series en oefeningen. C. Een bestand zonder oefeningen is een fout en laat de database ongemoeid. Let op bij jsonb: Postgres zet de sleutels in een andere volgorde. Controleer dat een tweede run dan niets wijzigt (test 2), ook updated_at niet. De koppeltabel heet `exercise_series`, zoals in de migratie.

### Deel C, sessie 1: tests voor de pagina's

```text
Lees AGENTS.md en plans/stap-4-lezen-zonder-account.md. Werk alleen aan deel C, sessie 1, op de branch
step-4c-pages.

Doel: tests die nu nog falen. Kay schrijft daarna zelf de routes, de controllers en de eerste versie van de
pagina's.

Lees eerst de aanvullingen van 23 en 30 november 2026 in het plan: een voorstel met het besluit ja hoort
bij dit deel, een voorstel dat nog open is niet. Lees ook app/Models/Series.php en app/Models/Exercise.php.

1. Schrijf tests voor de drie routes: de startpagina toont de series op positie; het filter op leeftijd
   toont alleen passende series; een serie toont haar oefeningen in volgorde; een oefening krijgt haar bord,
   haar link, en de vorige en volgende in de serie; een onbekende slug geeft 404, en een gearchiveerde ook,
   tenzij voorstel 5 ja is.
2. Schrijf voor Kay op, in het Nederlands: welke routes, controllers en pagina's de tests verwachten, welke
   props elke pagina krijgt, hoe hij StepDrawing gebruikt, en welke functies hij uit @coachboard haalt voor
   de bestaande teksten.

Schrijf zelf geen routes, controllers of pagina's. Stop na punt 2.
```

### Deel C, sessie 2: review, afwerking en browsertests

```text
Lees AGENTS.md en plans/stap-4-lezen-zonder-account.md. Werk alleen aan deel C, sessie 2, op de branch
step-4c-pages.

Kay heeft de routes, de controllers en de eerste versie van de pagina's geschreven.

Lees eerst de aanvullingen van 23 en 30 november 2026 in het plan: een voorstel met het besluit ja hoort
bij dit deel, een voorstel dat nog open is niet.

1. Review zijn code: leg uit wat beter kan en waarom. Pas alleen aan wat hij goedkeurt.
2. Werk de pagina's af volgens het plan: telefoon eerst, de opbouw van de itempagina van het Coachboard
   (lees coachboard/src/components/LibraryItem.astro en StepStrip.astro), de twee knoppen, Vorige en Volgende.
   Gebruik alleen tekst die Kay heeft goedgekeurd of die uit @coachboard komt.
3. Browsertests op telefoonformaat (390 bij 844): van de startpagina via het filter naar een serie en een
   oefening; dezelfde inhoud met JavaScript uit; een toegankelijkheidscontrole op elk paginatype.
4. Lees je eigen diff na en open de pull request: wat, waarom, hoe te testen, risico's, en wat je niet hebt
   kunnen testen.

Dependencies ter goedkeuring: @playwright/test en @axe-core/playwright. De starterkit brengt zelf geen
browsertests mee; leg eerst het verschil voor met de browsertests van Pest. Wacht op Kays ja.
```

### Deel D: vindbaarheid en vrijgave

```text
Lees AGENTS.md en plans/stap-4-lezen-zonder-account.md. Werk alleen aan deel D, op de branch
step-4d-release.

Lees eerst de aanvullingen van 23 en 30 november 2026 in het plan: een voorstel met het besluit ja hoort
bij dit deel, een voorstel dat nog open is niet.

1. Paginatitels en beschrijvingen volgens de door Kay goedgekeurde vorm. De canonical van een oefening wijst
   naar https://handballcoachboard.com/nl/<canonical_path>; series en de startpagina zijn hun eigen canonical.
2. Breid de SSR-test uit naar de drie paginatypes: titel, eerste stap en canonical staan in de server-HTML.
3. Schrijf in het pull request welke build- en deploy-commando's Kay op Laravel Cloud instelt, volgens het
   plan en de documentatie van Laravel Cloud.
4. Meet de drie paginatypes met Lighthouse op telefoonformaat en zet de uitkomst in de pull request.
5. Lees je eigen diff na en open de pull request: wat, waarom, hoe te testen, risico's, en wat je niet hebt
   kunnen testen.
```
