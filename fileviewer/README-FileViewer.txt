FILEVIEWER 2.1.0 — 05-12-2026
==========================

INSTALLATIE / UPDATE
1. Maak een back-up van de huidige installatie, inclusief .htaccess en count_file.txt.
2. Gebruik een aparte map of subdomein voor FileViewer, uitsluitend met bestanden
   die openbaar mogen zijn. Geen andere websites of privégegevens in deze map.
3. Pak de ZIP uit en upload alle bestanden, ook het verborgen .htaccess-bestand.
   Overschrijf index.php, icons/index.php en .htaccess.
   Behoud bij een update jouw bestaande count_file.txt. Deze ZIP bevat bewust
   geen count_file.txt, zodat de bestaande tellerstand niet wordt overschreven.
   Bij een nieuwe installatie wordt dit bestand automatisch aangemaakt als PHP
   schrijfrechten in de installatiemap heeft. Anders maak je het bestand zelf
   aan met de inhoud 0. Verwijder oude stats.php en data.php; ze zijn niet nodig.
4. Verwijder een eventueel bestaand ip.txt van de webserver of verplaats het naar
   een beveiligde locatie buiten de webroot als je het wettelijk moet bewaren.
   De nieuwe versie maakt dit bestand niet meer aan en leest het niet meer.
   De oude icons-map met PNG-bestanden is niet meer nodig; mag worden verwijderd.
5. Activeer HTTPS op hostingniveau (bijvoorbeeld Force SSL Redirect in DirectAdmin).
   De oude redirect met een dynamische hostname is niet overgenomen.
6. Open de URL naar de installatie. Controleer dat /count_file.txt, /ip.txt
   (indien nog aanwezig), /data.php en directe URL's naar mediabestanden niet
   toegankelijk zijn. Op Apache moeten deze verzoeken HTTP 403 geven.
   Test ook dat de stylesheet, app.js, iconen en normale downloads wel werken.
   Als de blokkering niet werkt, publiceer de installatie dan nog niet.
7. Normale rechten: mappen 755, bestanden 644. De PHP-gebruiker moet
   count_file.txt kunnen schrijven; pas zo nodig eigenaar/groep aan, geen 777.
   Als de teller niet schrijfbaar is blijft de viewer werken.

VEREISTEN
- PHP 8.1 of hoger (getest met PHP 8.4.28); bij voorkeur een ondersteunde PHP-versie.
- 64-bit PHP aanbevolen voor bestanden groter dan 2 GiB.
- Apache 2.4 met mod_rewrite en AllowOverride voor de gebruikte directives,
  of een compatibele LiteSpeed-configuratie. LiteSpeed niet live getest.
- PHP fileinfo optioneel (voor gecontroleerde inline previews).
- Geen database, cron, Composer, cURL, GD, externe API of CDN nodig.
- JavaScript is alleen nodig voor de kopieerknop; zonder JavaScript blijven
  alle andere acties werken. HTTPS aanbevolen voor toegang tot het klembord.

ROOT EN BEVEILIGING
- FV_ROOT in index.php staat standaard op __DIR__ (map van index.php).
  Voor extra afscherming kan dit een aparte, leesbare map buiten de webroot zijn,
  mits de hosting open_basedir die map toestaat.
- Het is een openbare, alleen-lezen bestandsbrowser, geen login- of uploadportaal.
  Gebruik hostingauthenticatie voor besloten toegang en zorg dat ALLE endpoints
  eronder vallen. Publiceer nooit privébestanden of onbetrouwbare uploads.
- Geen symbolische links; verborgen namen en bekende gevoelige bestandstypen
  worden uitgesloten. Dit is een aanvullende blokkadelijst, geen garantie dat
  alle vertrouwelijke bestanden worden herkend. Ook ZIP/PDF/TXT kan privédata
  bevatten. Publiceer geen onbetrouwbare submappen met serverconfiguratie,
  bijvoorbeeld .htaccess; voorkom dat derden bestanden of mappen wijzigen.
- De .htaccess blokkeert directe bestands-URL's behalve app-assets en index.php.
  Oude directe links moeten worden vervangen door index.php?download=pad.
  Niet combineren met een andere site in dezelfde map. Gebruik op Nginx of
  andere servers equivalente serverregels; PHP alleen beveiligt directe URL's niet.
- Downloads zijn standaard attachments. Inline preview alleen voor geselecteerde
  rasterafbeeldingen/audio/video na een MIME-controle. Geen inline HTML/SVG/PDF,
  geen conversie/transcoding; codec-ondersteuning hangt af van de browser.
- Downloads ondersteunen enkelvoudige HTTP byte ranges. PHP streamt in blokken
  van 256 KiB; grote downloads houden wel een PHP-worker bezet. Hostinglimieten
  en timeouts blijven van toepassing. Voor zeer veel gelijktijdige grote downloads
  is gecontroleerde webserver-offloading een mogelijke volgende optimalisatie.

WIJZIGINGEN
- Versie 2.1.0: Engels is de standaard. Kies Nederlands, Spaans, Duits, Frans
  of vereenvoudigd Chinees bovenaan en druk op de pijl. De taalkeuze staat
  in de URL en blijft behouden bij navigeren, filteren, sorteren en pagineren.
  De vertalingen staan in fv-assets/translations.php.
- Versie 2.0.3: actiekolom 98 px op desktop; lokale lijniconen voor openen,
  bekijken, link kopiëren en downloaden. Grotere tikvlakken op touchscreens.
  De kopieerknop gebruikt de absolute, beveiligde download-URL en toont een
  groen vinkje na succes. Als automatisch kopiëren niet lukt, verschijnt een
  dialoog met de URL om handmatig te kopiëren. De .htaccess staat nu expliciet
  fv-assets/app.js toe (in 2.0.2 ontbrak die uitzondering). CSS/JS krijgen
  een versieparameter om verouderde browsercache bij updates te voorkomen.
- Nieuwe server-side HTML-rendering, natuurlijke sortering, paginering 50/100/200,
  lokale zoekfunctie en typefilter. Geen recursieve directoryscan. Iedere aanvraag
  scant de huidige map en sorteert de overeenkomende namen; geen persistente cache.
  Mapgrootte totaal is niet meer weergegeven: scheelt metadatawerk, vooral op
  grote mappen. Bestandsgrootte en wijzigingsdatum blijven zichtbaar per bestand.
- 507 unieke extensies, 43 categorieën, 45 lokale iconbestanden. Extensies
  in fv-assets/types.php; pas daar de mapping aan. Samengestelde tar-extensies
  en hoofdletters worden herkend. Sommige extensies zijn meerduidig (TS, 3DS).
  Veilige iconclassificatie is geen bestandsvalidatie. Onbekende typen krijgen
  een algemeen icoon; gevoelige typen blijven geblokkeerd, ook als zij in de
  mapping staan. Oude PNG-iconen uit het oorspronkelijke archief zijn behouden.
- De teller registreert bezoeken aan de hoofdmap, geen unieke bezoekers.
  Bestandsvergrendeling voorkomt normale gelijktijdige schrijfraces.
  De oude IP-statistieken en externe HTTP Geo-IP-verzoeken zijn verwijderd.
  De legacy endpoints stats.php en data.php zijn niet meer meegeleverd en blijven
  geblokkeerd via Apache. De tabbladtitel volgt automatisch de gevalideerde
  domeinnaam (inclusief subdomein, zonder poort), met FileViewer als terugval.
  De naam is uitsluitend voor weergave en wordt HTML-geescaped.
- Systeemlettertype en lichte of donkere modus volgens de OS-instelling.

TESTS
- Versie 2.1.0: alle zes talen, navigatie, filters, paginering, vertaalde
  foutmeldingen en downloads getest op Apache 2.4.71 met PHP 8.4.28.
  Taalwissel, download, klembord en mobiele weergave getest met Chromium.
- Versie 2.0.3: PHP- en JavaScript-syntax, lokale Apache 2.4/PHP 8.4.24,
  HTML-knopvolgorde, assets, download, submap met speciale tekens, byte ranges,
  traversal en geblokkeerde directe URL's getest. Kopieerlogica getest met
  gesimuleerde browser-API's (succes, geweigerde toestemming, HTTP-fallback
  en handmatig kopiëren). Chromium blokkeerde lokale navigatie in de
  testomgeving; geen volledige visuele of echte klembordtest uitgevoerd.
- Versie 2.0.1: PHP syntaxcontrole, domeintitel, subdomein, afwijkende Host-header,
  tellerbehoud en tellerincrement lokaal gecontroleerd.
- Versie 2.0.0: PHP syntaxcheck, lokale Apache 2.4 / PHP 8.4.24, installatie in /browse/.
- HTML-escaping van een XSS-achtige bestandsnaam; speciale tekens en submappen.
- Traversal, symlinks, verborgen bestanden, PHP-dubbele extensies en logs geblokkeerd.
- Directe bestandsverzoeken geweigerd, assets bereikbaar, download en byte range OK.
- 12.000 testbestanden in één map; eerste/laatste pagina, typegrootte-/datumsortering
  en zoeken getest. Maximaal 100 rijen per standaardpagina. Gemeten 43–86 ms per
  verzoek in de lokale testomgeving (geen productiebenchmark).
- Geen onafhankelijke pentest, geen echte DirectAdmin/LiteSpeed- of PHP 8.5-test,
  geen volledige browser- of gelijktijdige belastingstest uitgevoerd.
