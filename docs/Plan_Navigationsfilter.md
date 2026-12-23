# Plan: Navigationsfilter konfigurieren und anzeigen

Status: zweite Stufe umgesetzt. Die Filter wirken auf Artikel und Varianten, und die Auswahl wird ueber `R[Filter]` in der URL gespeichert.
Die drei vereinbarten Filter sind fuer den lokalen Knoten `/schalter` angelegt.

Geprueft: CData-Speicherung und Linkaufloesung, Registrierung bestehender und
neuer Security-Feldpfade, Frontend-Grenzfaelle und HTML-Escaping sowie die
Navigations- und Artikellisten-Regressionstests. Im Browser wurden Hinzufuegen,
Kombinationen, Umordnen, Bearbeiten und Verwerfen sowie `/schalter` und die
lokale Auswahl mit Zuruecksetzen geprueft. Der Vergleich in einer temporaeren
Datenbank zeigte keine zusaetzlichen Artikelabfragen durch die Filteranzeige.

## Ziel und Abgrenzung

In der Admin-Navigationsverwaltung werden Filter und Properties pro
`NAVIGATION_NODE` konfiguriert. Im Frontend erscheinen links neben der
Artikelliste die Standard-Auswahlwerte aus den Attributdefinitionen, auch
wenn sie bei keinem Artikel verwendet werden.

Checkboxen, Radio-Buttons und Dropdowns sind bedienbar und werden ueber
`R[Filter]` auf Artikel- und Variantentreffer angewendet. Varianten koennen
in der Artikelliste lokal das grosse Bild wechseln, ohne zur Detailseite
zu navigieren. Mehrere Treffer erhalten einen orangenen Rahmen; die erste
passende aktive Variante wird gross/vorausgewaehlt.

Dynamische Facetten, Trefferzahlen je Option, Filterindex und CCache werden
erst in einer spaeteren Stufe aufgebaut. Die bereits fuer Produktkarten
benoetigten Artikelabfragen bleiben bestehen. Die tatsaechliche
Artikelfilterung und die Persistenz der Filterauswahl folgen spaeter.

## Festgelegte Regeln

- Alle aktiven ARTICLE-Attribute koennen unabhaengig von ihrer Rolle
  konfiguriert werden. Verwendbar sind aktive Properties vom Typ `select`,
  `selection`, `radio`, `multiselect` oder `checkbox`. Freitext, freie
  Zahlen und Datei-, Bild- und Langtextfelder bleiben ausgeschlossen.
- Einfache Property-Gruppen zeigen die hinterlegten Standard-Enum-Optionen
  alphabetisch nach ihrem angezeigten Label. `VALUE|Label` wird im bestehenden Format aufgeloest;
  Checkboxen verwenden 0/1 mit lokalisierten Ja-/Nein-Beschriftungen.
  Erste Ausgabesprache ist DE; nicht lokalisierte Enums kommen aus der
  Propertydefinition.
- Mehrteilige Property-Gruppen unterstuetzen beliebige Property-IDs und ihre
  Reihenfolge. Gewuenschte Kombinationen werden im Backend aus den
  Property-Auswahllisten ausgewaehlt und gespeichert. Nur diese erscheinen;
  weder alle moeglichen Kombinationen noch Artikelwerte werden automatisch
  ermittelt. Die Werte einer Kombination werden in Property-Reihenfolge als
  strukturiertes JSON-Array gespeichert.
- `PROPERTY.MatchMode` unterstuetzt `OR` und `AND`; fehlt der Wert, gilt
  `OR`. Mehrere Werte innerhalb einer Property-Gruppe folgen dem Modus;
  verschiedene Property-Gruppen werden UND-verknuepft.
- `FILTER.DisplayType` unterstuetzt zunaechst `checkbox`, `radio` und
  `dropdown`. Filter und Property-Gruppen werden nach `Sort` geordnet;
  fehlende Sortierung wird anhand von Titel und ID stabil aufgeloest.
- Die Filterleiste erscheint, wenn dem aktuellen Navigationsknoten mindestens
  ein aktiver Filter zugeordnet ist. Auch bei fehlenden Optionen bleibt die
  Leiste sichtbar. Filterkonfigurationen werden nicht zwischen Navigations-
  Eltern und -Kindern vererbt; massgeblich ist der besuchte Knoten.
- Fuer den bestehenden Navigationsknoten der SEO-Seite `/schalter` werden
  Verbindungstechnologie sowie Farben, ausschliesslich mit Property
  `ColorMap`, und Marke konfiguriert. Bestehende Zuordnungen und Einstellungen
  bleiben erhalten; keine Duplikate anlegen.
- Vor der Zuordnung `/schalter` und die konkreten Attribut- und Property-IDs,
  Aktivstatus, Feldtypen und Standard-Enums in der vorhandenen Verwaltung
  oder lesend mit CData pruefen. Bei fehlenden, mehrdeutigen oder nicht
  auswahlfaehigen Definitionen das weitere Vorgehen abstimmen; keine
  Attributdefinitionen oder Artikelwerte ungefragt aendern.

## Umsetzung

1. Das vorhandene Pattern `NAVIGATION_NODE.FILTER.PROPERTY` minimal um eine
   `OPTION`-Unterstruktur erweitern. `OPTION.Values` speichert ein JSON-Array
   entsprechend der Reihenfolge von `PropertyIds`, `OPTION.Sort` die
   Reihenfolge expliziter Kombinationen. Bestehende Felder und Daten bleiben
   erhalten; CData wird nicht erweitert.
2. `admin__navigation.php` laedt die Filter-, Property- und Option-Struktur
   sowie die benoetigten aktiven ATTRIBUTE mit LANGUAGE und PROPERTY/Enum.
   Navigationshierarchie, Produkttypzuordnung, SEO-Links, Redirect und
   bestehende Fehlerbehandlung bleiben erhalten.
3. `admin__navigation.tpl` ergaenzt die Filterkonfiguration fuer den
   ausgewaehlten Knoten: Attribute und Darstellungstyp auswaehlen, Properties
   gruppieren und sortieren, Kombinationen konfigurieren sowie Filter,
   Gruppen und Optionen anlegen, bearbeiten und entfernen. Aenderungen
   bleiben bis zum bestehenden Seitenspeichern lokale Entwuerfe; Abbrechen
   schreibt nicht.
4. Dynamische Formularpfade vollstaendig durch die bestehende Feldnamen-
   Security registrieren. Serverseitig vorbereitete Draft-Felder analog
   `navigation_fields` und `navigationNewFields` verwenden; keine gehashten
   Praefixe per JavaScript erweitern und Security nicht abschalten. IDs nach
   Projektregeln mit Kollisionspruefung erzeugen.
5. Den aufgerufenen Navigationsknoten im Frontend ueber den bestehenden
   LinkId-/SEO-Aufloesungsweg bestimmen und seine Filterkonfiguration sowie
   die benoetigten Attributdefinitionen laden. Den CData-Filter fuer LinkId
   zuerst im Integrationstest nachweisen. Ohne eindeutig zugeordneten Knoten
   erscheinen keine Filter. Bestehende `LINK.ToURL`, Produkttypfilter,
   SEO-Adressen, Suche, Seitengroesse und Kategorien nicht aendern.
6. `frontend__article.list.tpl` um eine responsive linke Filterleiste
   entsprechend der Referenz erweitern: kompakte Filtergruppen,
   Checkboxen, Radio-Buttons, Dropdowns, ODER/UND-Umschalter,
   Ein-/Ausklappen und Zuruecksetzen. Auswahl und Modus werden als
   `R[Filter]` in der URL gespeichert und direkt angewendet. Dynamische
   Werte escapen und barrierefrei beschriften; mobile Ansichten
   beruecksichtigen. Benoetigte Texte in `de.php` und `en.php` hinterlegen.
7. Nach den temporaeren Integrationstests den realen `/schalter`-Knoten
   anhand seines SEO-Links identifizieren und die drei beauftragten Filter
   gezielt in der lokalen Shop-Datenbank ergaenzen. Vorhandene Einstellungen
   bleiben erhalten; ausschliesslich die beauftragte Navigationskonfiguration
   wird geschrieben.
8. `Konzept_Shop.md` und Shop-`CHANGELOG` aktualisieren: konfigurierte,
   noch nicht wirksame Frontendanzeige, Filtertypen, Kombinationen sowie
   zurueckgestellte Indexierung und Artikelfilterung.

## Pruefung

- `AdminNavigationTest.php`: Filter, Gruppen und Kombinationen anlegen,
  sortieren, aendern und entfernen; mehrere Knoten, Teilbaum-Updates,
  Abbrechen, neue Knoten, Sonderzeichen sowie bestehende Hierarchie- und
  Linkregeln. Vollstaendige registrierte Feldnamen bei aktivierter Security
  und fuer dynamische Entwuerfe pruefen.
- `FrontendArticleListTest.php`: SEO-Link zum richtigen Knoten, Direktaufruf
  ohne Knoten, mehrere Gruppen, alle Rollen, inaktive Definitionen,
  Enum-Werte und Labels, explizite Kombinationen, Reihenfolge, leere oder
  fehlende Definitionen sowie XSS-Schutz. Filterleiste bei mindestens einem
  aktiven Filter, auch ohne Optionen; keine Leiste bei keinem oder nur
  inaktiven Filtern. ODER/UND, Treffer-ID-Mengen, Varianten-Vorauswahl,
  Trefferrahmen, Suche, STEP und leere Treffer werden getestet.
- PHP-Syntax und fokussierte Shop-PHPUnit-Tests mit `--do-not-cache-result`
  und temporaeren Datenbanken pruefen. Browserpruefung fuer Admin und
  `/schalter`, einschliesslich Abbrechen, Speichern, Auswahl und Darstellung
  auf kleinen und grossen Ansichten. Keine echten Produktdaten fuer Tests
  veraendern.
- Mit einer temporaeren Datenbank pruefen, dass fuer die Filteranzeige keine
  zusaetzliche allgemeine Artikel-/Merkmalsabfrage ausgefuehrt wird. Keine
  ungepruefte Performancegarantie abgeben.

## Umgesetzte Filterwirkung

`R[Filter]` verwendet das Format
`R[Filter]=gruppenId.o~wert1~wert2__gruppenId.a~wert1~wert2`. `.o~` bedeutet ODER und `.a~` bedeutet UND. `~` trennt Werte innerhalb einer Gruppe, `__` trennt Filtergruppen.
Verschiedene Gruppen werden AND-verknuepft. Der Modus ist pro Property-Gruppe
konfigurierbar und fehlt bei bestehenden Daten standardmaessig als OR.
Der Parameter ist serverseitig auf 8192 Zeichen begrenzt. Beim Erreichen dieser
Grenze wird die Filterauswertung nicht ausgefuehrt, damit keine Teilwerte
entstehen. Apache oder Browser koennen vor PHP bereits eine kuerzere Grenze
haben und die Anfrage mit HTTP 414 ablehnen. Praktisch ist deshalb eine geringe
Anzahl ausgewaehlter Gruppen und Werte vorgesehen; fuer sehr viele Werte wird
spaeter eine kuerzere Filter-ID-Codierung oder ein separater POST-/Session-Weg
notwendig.

Ausgewählte Artikel-/Variantentreffer werden serverseitig auf Hauptartikel-ID
abgebildet und mit Suche, Produkttyp und Seitengroesse kombiniert. Varianten
wechseln lokal das grosse Kartenbild und den Detail-Link; nur das grosse Bild
oeffnet die Variante. Mehrere passende Varianten erhalten einen Trefferrahmen,
die erste passende aktive Variante wird vorausgewaehlt.

## Zurueckgestellt

Dynamische Facetten aus verwendeten Werten, Filterindex und CCache,
zentraler Index-Aktualisierer, Preisfilter, numerische Bereichsregler,
Einheitenumrechnung, CData-Erweiterungen, automatische Rollen- oder
Produkttypzuordnung sowie globale Filtervererbung.