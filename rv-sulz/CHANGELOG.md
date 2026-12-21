# Änderungsprotokoll – RV Sulz Theme

Versionsschema `MAJOR.MINOR.PATCH`:
- **PATCH** (1.4.**6**): Fehlerbehebungen, kleine Korrekturen
- **MINOR** (1.**5**.0): neue Funktionen, abwärtskompatibel
- **MAJOR** (**2**.0.0): größere Umbauten, Einstellungen müssen evtl. neu gesetzt werden

Die Versionsnummer steht nur im Kopf von `style.css`. Neue Version bauen:
`tools\build.ps1 -Bump patch|minor|major` (siehe readme.txt).

## [1.24.1] – 2026-12-21
### Behoben
- Vorschaudaten: Bei passwortgeschützten Beiträgen steht kein Text aus dem Inhalt mehr im Seitenkopf.
- Kalender-Abo: Kann Google kurz nicht geladen werden, bleibt die letzte gute Terminliste erhalten (ohne Liste: Status 503),
  statt die Termine bei Abonnenten zu löschen. Vergangene Termine bleiben bis zu einem Jahr im Abo.
- Laufende mehrtägige Termine bleiben bis zum letzten Tag sichtbar („läuft gerade“) und erscheinen nur einmal.
- Das Abo enthält alle Termine des Kalenders, nicht nur die erste Ansicht. Der Link „In Kalender übernehmen“
  erscheint auch nach dem Blättern und nicht mehr mitten in Aufzählungen der Beschreibung.
- Zeilenumbrüche der Beschreibung bleiben in der Kalenderdatei erhalten; Text nach „<10“ wird nicht mehr abgeschnitten.

## [1.24.0] – 2026-12-16
### Neu
- Seite „Termine“: unter jedem kommenden Termin der Link „In Kalender übernehmen“ (.ics, wie auf der Startseite).
### Behoben
- Kalenderdateien hatten statt der echten Endzeit immer 2 Stunden Dauer (Simple Calendar liefert das Ende
  in einem anderen Element als erwartet). Jetzt stimmt das Ende, z. B. 17:00–1:00.

## [1.23.0] – 2026-12-16
### Neu
- Termine in den eigenen Kalender übernehmen:
  - Startseite, „Nächste Termine“: Kalender-Symbol je Termin lädt den Termin als .ics (Handy/PC öffnet den Kalender).
  - Seite „Termine“: Kasten zum Abonnieren aller Termine – „iPhone, Mac & Outlook“ (webcal), „Google Kalender“
    und „als Datei laden“. Abonnierte Kalender holen neue und geänderte Termine selbst (ca. alle 6 Stunden).
  - Quelle ist der Simple-Calendar-Kalender der Seite „Termine“; Ende, Ort und Beschreibung werden übernommen.
### Behoben
- Beitragstitel wie „38.Nichtradballer Turnier“ (Punkt ohne Leerzeichen) brechen in schmalen Kacheln nicht mehr
  mitten im Wort um („…BALLE / R“), sondern nach dem Punkt. Der Titel selbst bleibt unverändert.

## [1.22.0] – 2026-12-10
### Neu
- Vorschaudaten fürs Teilen (Open Graph): Links zur Homepage zeigen bei Facebook, WhatsApp, Signal, Telegram & Co.
  Titel, Kurztext und Beitragsbild. Das Bild wird in einer Größe unter 300 KB geliefert, damit WhatsApp es anzeigt.
- Customizer → Website-Informationen → „Vorschaubild beim Teilen“: Bild für Startseite und Seiten ohne Beitragsbild
  (ideal 1200 × 630 px). Ohne Angabe: Website-Icon, sonst Logo.
- Ist ein SEO-Plugin aktiv (Yoast, Rank Math …), überlässt das Theme ihm die Vorschaudaten; Jetpack gibt keine zweiten aus.

## [1.21.0] – 2026-12-10
### Neu
- Knopf „Beitrag bearbeiten“ bzw. „Seite bearbeiten“ am Ende des Inhalts – nur sichtbar für angemeldete
  Personen, die genau diesen Inhalt bearbeiten dürfen. Führt direkt in den Editor.

## [1.20.2] – 2026-12-10
### Behoben
- Bilder/Galerien am iPhone: öffnen sich mit einem Tipp. Vorher blendete der erste Tipp nur das Vergrößern-Symbol ein
  (Hover-Effekt von WordPress), erst der zweite öffnete das Bild. Auf Geräten ohne Maus ist dieses Einblenden jetzt aus.

## [1.20.1] – 2026-12-09
### Neu
- Startseite, Spalte „Verein aktuell“: nur Beiträge der letzten 12 Monate (Customizer → Startseite, 0 = alle).
  Bleibt kein Beitrag übrig, wird die Spalte ausgeblendet statt nur mit Überschrift zu stehen.
### Behoben
- Karussell: das zweite Bild lädt sofort mit, die Kachel ist beim ersten Weiterblättern nicht mehr kurz leer.
- Kacheltitel: Silbentrennung mit Bindestrich, wo der Browser sie kann; lange Wörter werden nie abgeschnitten.
- Touchgeräte: größere Klickfläche für Kategorie-Schildchen und Untermenü-Pfeile (Aussehen unverändert).
- Trainingskarten: Fotos haben einen Alternativtext („Kunstrad-Training in der Halle“).

## [1.20.0] – 2026-12-09
### Neu
- Startseite: Leiste „Nächste Termine“ unter dem Karussell. Zeigt die nächsten 3 Termine (Handy: 2) aus dem
  Simple-Calendar-Kalender der Seite „Termine“, den nächsten mit Countdown („in 5 Tagen“), Sparten-Schild bei Radball/Kunstrad.
  Ohne kommende Termine erscheint sie nicht. Customizer → Startseite: ein-/ausblenden, Kalender-ID (0 = automatisch).
  Daten werden 30 Minuten zwischengespeichert.

## [1.19.2] – 2026-12-09
### Behoben
- Startseite, Trainingskarten: „Mehr über …“ steht immer rechts, auch wenn die Ansprechperson lang ist und in eine eigene Zeile umbricht.

## [1.19.1] – 2026-12-09
### Behoben
- Vergrößerte Bilder: deckender Nachtblau-Hintergrund statt halbdurchsichtigem Weiß. Die Seite scheint beim
  Durchblättern nicht mehr durch, im Dunkelmodus kein heller Blitz; weiße Knöpfe mit sichtbarem Tastatur-Fokus.
- Vergrößern gilt nur noch für Bilder im Beitrags-/Seiteninhalt; das Vereinslogo im Fußbereich ist nicht mehr anklickbar.

## [1.19.0] – 2026-12-09
### Neu
- Bilder vergrößern per Klick: Einzelbilder und Galerien öffnen sich beim Anklicken groß (WordPress-Lightbox),
  standardmäßig für alle Beiträge und Seiten, auch ältere. Pro Bild im Editor abschaltbar.
  Sponsorenlogos (Gruppe `rv-sponsors`) sind ausgenommen.

## [1.18.1] – 2026-12-08
### Behoben
- Sponsoren-Raster: Logos werden nicht mehr abgerundet; bei Logos, die bis zum Bildrand reichen (z. B. immo 7), fehlten sonst die Ecken.

## [1.18.0] – 2026-12-08
### Neu
- Sponsoren-Raster: Gruppe mit der Klasse `rv-sponsors` zeigt Logos in gleich großen weißen Karten
  (Desktop automatisch mehrere Spalten, Handy 2 Spalten). Logos werden in Höhe und Breite begrenzt,
  damit breite und kompakte Logos ähnlich groß wirken; im Dunkelmodus bleibt der Kartengrund weiß.
  Ersetzt die alte, ungenutzte Graustufen-Regel.

## [1.17.0] – 2026-12-08
### Neu
- Suche im Handy-Menü: Beim Öffnen des Menüs steht oben ein großes Suchfeld (48 px hoch,
  16 px Schrift ohne iPhone-Zoom, passt zu hell/dunkel). Wird automatisch ins Hauptmenü
  eingefügt (inc/menus.php), am Desktop bleibt die Lupe im Kopfbereich.
### Behoben
- Desktop: Die Lupe im Kopfbereich saß einige Pixel zu hoch; sie steht jetzt auf einer Linie
  mit Menü und Dunkelmodus-Knopf.

## [1.16.2] – 2026-12-02
### Behoben
- Formular-Mails landeten im Spam: Der technische Umschlag-Absender (Return-Path) war der Server-Benutzer
  statt der Absenderadresse. Jetzt gleich dem Absender, sofern dieser @rv-sulz.at ist (inc/mail.php) –
  damit greift der SPF-Eintrag der Domain. Ein SMTP-Plugin, das selbst einen Absender setzt, hat Vorrang.

## [1.16.1] – 2026-12-02
### Neu
- Tabellen (Block „Tabelle“) im Theme-Design: Kopfzeile im Vereinsblau mit Barlow-Großbuchstaben,
  ruhige Zeilenstreifen, abgerundeter Rahmen, am Handy waagrecht scrollbar. Im Dunkelmodus nachtblaue
  Kopfzeile mit hellblauer Linie, dezente Streifen, helle Schrift. Gewinnt auch gegen älteres Zusatz-CSS.

## [1.16.0] – 2026-12-02
### Neu
- Startseite: dritte News-Spalte „Verein aktuell“ neben Kunstrad und Radball (Vorgabe: Kategorie Allgemein,
  4 Beiträge). Customizer → Startseite: ein-/ausblenden, Kategorie, Überschrift, Anzahl.
### Geändert
- Jeder Beitrag erscheint auf der Startseite nur noch einmal: Eine Spalte überspringt Beiträge, die schon in
  einer Spalte links davon stehen (z. B. Beitrag in Kunstrad + Allgemein nur unter Kunstrad).
- Bei drei Spalten auf mittleren Bildschirmbreiten kleinere Vorschaubilder.

## [1.15.0] – 2026-12-02
### Neu
- Startseite: Die zwei kleinen Kacheln rechts neben dem Karussell zeigen zuerst die neuesten Beiträge der
  gewählten Kategorie (Customizer → Startseite → „Kleine Kacheln rechts: Kategorie“, z. B. Ankündigungen).
  Gibt es weniger als zwei, wird mit den neuesten anderen Beiträgen aufgefüllt – rechts bleibt nie eine Lücke.
  Diese Beiträge laufen nicht zusätzlich im Karussell mit.

## [1.14.6] – 2026-12-02
### Neu
- Eigene Abzeichen-Farbe für die Kategorie „Ankündigungen“ (Slug `ankuendigungen`): Weinrot #A3123A,
  weiße Schrift 7,8:1 – auf Kacheln, Karten, Beitragskopf und im Archiv (Filter und Karten).

## [1.14.5] – 2026-12-02
### Geändert
- Startseite, Block „Mitmachen“: Knopf „Trainingszeiten ansehen“ entfernt – die Trainingszeiten stehen
  direkt darunter.

## [1.14.4] – 2026-12-02
### Geändert
- Einheitliche Sparten-Bezeichnung „Kunstrad“ statt „Kunstradfahren“: Text im Fußbereich
  („Kunstrad und Radball in Sulz, Vorarlberg – seit 1924 …“) und Muster „Vorstand“.

## [1.14.3] – 2026-12-02
### Geändert
- Schnuppertraining hat eine eigene Seite (/schnuppertraining/), /kontakt/ ist die allgemeine Nachricht an
  den Verein. Vorgabe für den Knopf „Schnuppertraining anfragen“ (Mitmachen-Block) und das Muster
  „Mitmachen“ zeigen jetzt auf /schnuppertraining/.

## [1.14.2] – 2026-12-01
### Geändert
- Karussell am Handy: Beim letzten Beitrag weiterwischen springt zurück zum ersten, beim ersten
  zurückwischen zum letzten – wie bei den Pfeilen.

## [1.14.1] – 2026-12-01
### Geändert
- Karussell: Bedienleiste (Pfeile, Punkte, Pause) unten statt oben – am Computer unten rechts auf Höhe
  des Datums, am Handy mittig unter dem Bild.
### Behoben
- Karussell blätterte nicht automatisch weiter, wenn im System „Animationen reduzieren“ eingeschaltet ist
  (z. B. Windows „Animationseffekte“ aus) – jetzt wird weitergeschaltet, nur ohne Gleiten.
- Nach einem Klick auf Pfeil oder Punkt blieb das automatische Weiterblättern dauerhaft stehen; ebenso
  am Handy nach dem Wischen. Es hält jetzt nur noch per Pause-Knopf oder bei Tastaturbedienung an
  (nicht mehr, wenn die Maus darüber liegt).

## [1.14.0] – 2026-12-01
### Neu
- Startseite: Die große Top-Kachel ist jetzt ein **Karussell** mit mehreren Beiträgen – wischen am Handy,
  Pfeile und Punkte am Computer, Pfeiltasten per Tastatur, automatisches Weiterblättern mit Pause-Knopf
  (hält an, solange Maus oder Fokus darauf liegen; bei „Bewegung reduzieren“ im System aus).
- Customizer → Startseite: Karussell-Kategorien per Häkchen (mehrere wählbar, keine = alle),
  Anzahl Beiträge (1–10), automatisch weiterblättern ein/aus, Sekunden pro Beitrag.
### Geändert
- Die zwei kleinen Kacheln rechts zeigen die neuesten Beiträge, die nicht schon im Karussell laufen;
  ihre Kategorie heißt jetzt „Kleine Kacheln rechts“. News-Spalten und Raster überspringen alle Beiträge
  aus dem oberen Bereich.
- Ladezeit: Nur das erste Karussell-Bild lädt sofort, die weiteren erst bei Bedarf.

## [1.13.2] – 2026-11-24
### Behoben
- Trainingszeiten: Ist nur eine Sparte eingetragen, nimmt ihre Karte die halbe Breite statt der ganzen
  (vorher übergroßes Bild); mit zwei Sparten stehen die Karten nebeneinander.

## [1.13.1] – 2026-11-24
### Behoben
- Dunkelmodus: „das erste Training ist gratis.“ auf der Startseite war dunkelblau auf Nachtblau (2,2:1) –
  der Selektor griff nicht; jetzt hellblau (8,1:1).
- Archiv am Handy: Das Suchfeld ragte über den Rand (Seite ließ sich seitlich schieben), „Suchen“ war
  abgeschnitten und 37px hoch – jetzt volle Breite, Knopf 44px.
- Touch-Geräte: Facebook-/Instagram-Symbole im Fußbereich jetzt 44 × 44 (vorher 24 × 24).
- Dachzeile auf dem blauen Verlauf etwas heller (5,1:1 statt 4,3:1 am hellen Ende).
- Dunkelmodus: Hauptknöpfe (Schnuppertraining, Formular, Cookie-Banner) mit hellem Rand, damit sie sich
  vom dunklen Hintergrund abheben.
- Kontaktseite am Handy: „Hier trainieren wir“ steht vor dem Formular (vorher erst nach ca. 1500px);
  Kartenlinks auf Touch-Geräten 44px hoch.

## [1.13.0] – 2026-11-24
### Geändert
- Ladezeit (inc/performance.php):
  - Bild der großen Top-Kachel (größtes sichtbares Element) lädt sofort mit hoher Priorität statt
    „lazy“ (vorher Start erst nach ca. 1,4 s) und in passender Größe.
  - Weißes Logo (48 KB) wird nur noch geladen, wenn es sichtbar ist (Dunkelmodus, Fußbereich).
  - Contact Form 7 lädt Skripte und Styles nur noch auf Seiten mit Formular (vorher 6 Dateien auf jeder Seite).
  - Inter und Barlow Condensed 800 werden vorab geladen – Überschriften springen weniger um.
- 404-Seite: „Abgestiegen!“ statt „Abseits!“ (Abseits gibt es bei Radball und Kunstrad nicht).

## [1.12.0] – 2026-11-24
### Geändert
- Startseite: Die News-Spalten Kunstrad | Radball zeigen keine Beiträge mehr, die schon als Top-Kachel
  oben stehen (vorher erschien ein Beitrag bis zu dreimal).
- Startseite am Handy: die zwei kleinen Top-Kacheln stehen nebeneinander (je ein Sparten-Abzeichen);
  „Probier’s aus“ beginnt dadurch bei ca. 720 statt 1090 px, also auf dem ersten Bildschirm.
- Einheitlicher Abschnitts-Abstand (Rolle --rv-section-space, Stufe XL) für „Probier’s aus“,
  Trainingszeiten, News-Spalten und Archiv/Chronik; das blaue Sparten-Band bleibt großzügiger.
- Sparten-Abzeichen überall gleich (Top-Kacheln, Karten, Beitragskopf, Archiv): gefüllte Pille mit fester
  Sparten-Farbe, 13px. Farben abgedunkelt für ausreichenden Kontrast (Kunstrad 6,5:1, Radball 8,1:1,
  Veranstaltung 5,8:1, Allgemein 6,0:1; vorher Grün 4,3:1 und Orange 3,5:1). Datum in Karten immer
  in eigener Zeile.
- Termine: dekorativer Farbstreifen links an Terminen (Liste und Monatsansicht) entfernt – Karte bzw.
  Fläche tragen die Gruppe allein.
### Behoben
- „Weitere Neuigkeiten“ unter einem Beitrag zeigt den gerade gelesenen Beitrag nicht mehr.

## [1.11.0] – 2026-11-24
### Geändert
- Typografie mit fester Rollen-Skala statt rund 40 Einzelwerten: Etikett 13px, Meta 15px, Text 18px
  (vorher 17px), Einleitung 18–22px, Titel 20–24px, großer Titel 26–36px (CSS-Variablen --rv-type-*,
  neue Schriftgrößen „Etikett“ und „Titel“ im Editor). Kalender-Monatsraster bleibt kompakt.
- Lesebreite 660px statt 760px: Beiträge und Seiten haben jetzt ca. 75 statt 92 Zeichen pro Zeile.
- Alle Knöpfe einheitlich im Knopf-Stil des Themes (Barlow Condensed, Großbuchstaben).
- Überschriften brechen ausgewogen um (text-wrap: balance), Fließtext ohne einzelne Wörter in der
  letzten Zeile (text-wrap: pretty).

## [1.10.2] – 2026-11-24
### Behoben
- Dunkelmodus: Als Link gebaute Knöpfe („Schnuppertraining anfragen“, „Mehr laden“ im Archiv, Kacheln
  „Archiv“/„Chronik“) bekamen hellblaue Schrift auf Blau (Kontrast 3,8:1) – jetzt weiß (8,1:1).
- Touch-Geräte: Tippflächen mindestens 44 × 44 px – Menü-Knopf (vorher 24 px), Social-Symbole,
  Dunkelmodus-Umschalter (38 px), „Alle →“ (42 × 17), Fußzeilen-Links und „Cookie-Einstellungen“ (16–22 px hoch),
  Archiv-Filter und Seitenzahlen. Nur die Klickfläche wächst, das Aussehen am Desktop bleibt gleich.

## [1.10.1] – 2026-11-24
### Entfernt
- Werkzeug „Alte Website importieren“ wieder entfernt – der einmalige Import ist erledigt
  (118 Dateien in der Mediathek, Links umgestellt). Mediathek und Beiträge bleiben unverändert.

## [1.10.0] – 2026-11-24
### Neu
- Werkzeuge → „Alte Website importieren“: holt PDFs, Excel-/Word-Dateien, Bilder und Videos, auf die
  Beiträge und Seiten noch bei www.rv-sulz.at verlinken, in die Mediathek (am Beitrag angehängt) und
  stellt die Links auf relative Pfade um. HTML-Seiten der alten Website bleiben verlinkt. Bereits
  importierte Dateien werden erkannt; jede Inhaltsänderung ist als Revision gespeichert (inc/import-alt.php).

## [1.9.0] – 2026-11-24
### Neu
- Einwilligungs-Banner für die Besucherstatistik: Google Analytics (Plugin „Site Kit“) lädt erst nach
  „Erlauben“; vorher keine Verbindung zu Google und keine Cookies. „Ablehnen“ und „Erlauben“ sind
  gleichwertig, Link zur Datenschutzerklärung. „Cookie-Einstellungen“ in der Fußzeile öffnet das Banner
  wieder; beim Widerruf werden die Statistik-Cookies gelöscht. Wahl nur im Browser, 12 Monate gültig.
  Ohne Statistik-Skript erscheinen weder Banner noch Link (inc/consent.php, assets/js/consent.js).

## [1.8.0] – 2026-11-24
### Neu
- Startseite auf neue Mitglieder ausgerichtet. Neue Reihenfolge: Top-Beiträge → „Probier’s aus“
  (Knopf „Schnuppertraining anfragen“ und drei Schritte) → Trainingszeiten → News Kunstrad | Radball
  → Sparten-Band → Kacheln „Beiträge im Archiv“ und „Chronik“.
- Customizer-Bereich „Mitmachen & Training“: Überschrift, Text, Knopf, drei Schritte; je Sparte
  Wann, Wo, Alter, Kosten, Ansprechperson (Funktion) und Foto; Gründungsjahr und Chronik-Adresse.
  Trainingszeiten erscheinen erst, wenn „Wann“ ausgefüllt ist.
- Drei neue Blöcke für den Website-Editor: „RV Sulz: Probier’s aus“, „RV Sulz: Trainingszeiten“,
  „RV Sulz: Archiv & Chronik“.
- Formulare aus „Contact Form 7“ im Theme-Design: Felder, Auswahl, Zustimmungs-Kästchen, Absenden-Knopf,
  Fehler- und Erfolgsmeldungen, Dunkelmodus (assets/css/forms.css).
- Muster „Kontakt & Schnuppertraining“: Anfrage-Formular, Trainingsort mit Kartenlink und
  Ansprechpersonen je Funktion. Formular-Vorlage zum Kopieren: docs/contact-form-7-schnuppertraining.txt.
### Geändert
- Das Neuigkeiten-Raster (mit Seitenblättern) und das Band „Komm ins Training!“ sind nicht mehr
  Teil der Startseite; der Aufruf steht jetzt oben. Die Muster bleiben im Editor verfügbar.
- Seiten (Vorlage „Seite“): breite Muster dürfen jetzt die volle Breite (1240px) nutzen,
  normaler Text bleibt schmal (760px).

## [1.7.0] – 2026-11-20
### Neu
- Muster „Vorstand“: Obmann als breite Karte, Karten für Funktionäre und sportliche Leitung
  (Foto oder Personen-Symbol, Funktion als Abzeichen, Aufgabe, Kontakt-Link), Kassaprüfer als
  Namens-Chips und Mitmach-Aufruf. Inkl. Dunkelmodus und Handy-Ansicht.
- Muster „Ehrenmitglieder“ (Karten mit Foto oder Stern) und Menüpunkt „Ehrenmitglieder“ unter Verein.
- Chronik-Seite: Design für den eigenen HTML-Block (assets/css/chronik.css), nur dort geladen.
### Behoben
- Archiv: Zurück-Taste bei aktivem Suchfeld lud die ganze Seite neu und setzte den alten Suchbegriff wieder ein.

## [1.6.1] – 2026-11-19
### Behoben
- Update-Prüfung: „Erneut überprüfen“ unter Dashboard → Aktualisierungen holt den neuesten
  GitHub-Release jetzt sofort. Bisher konnte ein neues Release bis zu einer Stunde lang
  unsichtbar bleiben, weil die gespeicherte Antwort von GitHub nicht verworfen wurde.

## [1.6.0] – 2026-11-19
### Neu
- Durchsuchbares Archiv: Block „RV Sulz: Archiv“ (auch als Shortcode `[rv_archiv]`) mit
  Jahres-Leiste samt Beitragsanzahl, Filter nach Sparte (Kategorie), Suchfeld und Beitragskarten
  mit Bild. Filter und „Mehr laden“ ohne Neuladen der Seite; ohne JavaScript über normale Links.
- Vorlage `page-archiv` für die Seite /archiv/: zeigt das neue Archiv automatisch; der alte
  Block „Archiv“ (Jahresliste) wird dort ausgeblendet.

 

## [1.5.1] – 2026-11-19
### Geändert
- Beschreibungen ohne Verweise auf andere Themes: README/GitHub-Startseite, readme.txt und
  Beschreibung des Customizer-Bereichs „Startseite“. Funktion unverändert.
- GitHub-Startseite um „Updates direkt aus GitHub“ ergänzt.

## [1.5.0] – 2026-11-19
### Neu
- Updates direkt aus GitHub: Das Theme meldet neue Versionen unter Dashboard → Aktualisierungen
  (WordPress-Schnittstelle „Update URI“, kein Plugin). Quelle ist das ZIP im neuesten
  GitHub-Release; für das private Repository Lese-Token `RV_SULZ_GITHUB_TOKEN` in `wp-config.php`.
- Build-Skript: `-Push` legt zusätzlich das GitHub-Release mit ZIP an; `-GitHubRelease` holt
  ein Release für die aktuelle Version nach.
### Geändert
- Theme-Autor im Kopf von `style.css` ist jetzt der Verein statt einer Person.

## [1.4.6] – 2026-11-19
### Geändert
- Versionierung eingeführt: Version wird nur noch in `style.css` gepflegt
  (`functions.php` liest sie aus), Änderungsprotokoll, Build-Skript `tools\build.ps1`
  mit `-Bump`, `-Release` und `-Push`; ZIPs liegen jetzt in `dist\rv-sulz-<version>.zip`.
- readme.txt: Abschnitt „Versionierung & GitHub“.

## [1.4.5] – 2026-11-19
Stand bei Einführung der Versionierung (Git-Tag `v1.4.5`). Frühere Änderungen sind nicht
einzeln protokolliert.
### Enthalten
- Block-Theme mit Startseite: Top-Beiträge, News-Spalten Kunstrad | Radball, Sparten-Band,
  Neuigkeiten-Raster, Mitmach-Aufruf – einstellbar unter Customizer → Startseite.
- Menüs und Fußbereich verwaltbar wie bei HybridMag (Design → Menüs / Widgets).
- Seiten /kunstrad/ und /radball/ mit den neuesten Beiträgen der Kategorie.
- Dunkelmodus mit Umschalter, weißes Logo im Dunkelmodus.
- Design für Termine aus „Simple Calendar“ (Monats- und Listenansicht).
- Lokal eingebundene Schriften (Inter, Barlow Condensed), keine Google-Verbindung.
