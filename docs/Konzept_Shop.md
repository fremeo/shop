# Konzept: Shop-Kundenkonten und Benutzer

Status: Fachliches Zielkonzept mit Admin-Kundenliste, begrenzter Account-Edit-Seite und Frontend-Adressverwaltung.
Dieses Dokument beschreibt die vereinbarte Trennung zwischen Core-Benutzern
und Shop-Kundenkonten. Nur die unter Umsetzungsstand genannten Funktionen
sind bereits umgesetzt; der uebrige Text bleibt Zielkonzept.

## Verbindliche Pflege

Bei jeder Anpassung oder Erweiterung des Shop-Konzepts muss diese Markdown-Datei
im selben Arbeitsschritt entsprechend aktualisiert werden. Das gilt auch fuer
Aenderungen bei der spaeteren Umsetzung, insbesondere an Datenmodell,
Pattern-Struktur, Account-Zuordnungen und fachlichen Regeln.
Ueberholte Aussagen ersetzen und Konzept, Umsetzungsstand sowie ausdruecklich
zurueckgestellte Funktionen widerspruchsfrei halten. Keine automatische
Dokumentgenerierung zur Laufzeit.

## Produkttypen: Vorbereitungsstand

Das Shop-Pattern definiert `PRODUCT_TYPE` mit sprachabhaengigen Titeln und
Attribut-/Property-Unterdaten in der CData-typischen `D`-Ebene. Eine
Migration legt die Wurzel `main` mit deutschem Titel `Main` und Aktivstatus
an, sofern diese ID noch nicht existiert; vorhandene Daten bleiben erhalten.
`down()` entfernt `main` samt ihren Sprach- und Attribut-Unterdaten auch dann,
wenn `main` vor der Migration bereits bestand. Untertypen und Artikel
werden nicht geloescht und koennen danach auf eine fehlende Wurzel verweisen.
Die verlinkte Produkttypverwaltung zeigt den gemeinsamen Baum und verwaltet
Anlage, Umbenennung, Aktivstatus, Verschieben und Loeschen als lokale
Entwuerfe bis zum Speichern. Der Produkttypbaum bleibt auf breiten Ansichten
beim Scrollen der Artikelliste im sichtbaren Bereich und scrollt bei
Platzmangel innerhalb seiner Box separat. Neue Produkttypen erhalten
Timestamp-CRC32-IDs; vollstaendige Feldnamen werden serverseitig registriert.
Die Seite prueft
serverseitig den Schutz von `main`, die Elternhierarchie und Artikelreferenzen
beim Loeschen. Im Einstellungsdialog lassen sich Poolattribute direkt zuordnen
und direkte Zuordnungen entfernen. Nur aktive Poolattribute stehen fuer neue
Zuordnungen zur Auswahl; bereits zugeordnete inaktive Attribute bleiben erhalten.
Geerbte Attribute erscheinen mit Herkunft;
der lokale Aktivstatus laesst sich ueberschreiben oder auf Vererbung
zuruecksetzen. Properties zeigen ihren Pflichtstatus aus dem naechsten
Vorfahren, sonst aus dem Attributpool oder optional, sofern kein Wert gesetzt ist. Ein lokaler Wert
ueberschreibt ihn und kann zurueckgesetzt werden; andere Property-Felder
bleiben dabei erhalten. Dialogaenderungen bleiben bis zum Seiten-Speichern
Entwuerfe. Die Admin-Produkttypverwaltung verwendet ihre eigene
Speichern-/Abbrechen-Leiste und den regulaeren Seitenaufruf. Auch beim
Loeschen eines noch nicht gespeicherten Produkttyps wird ein registrierter
Loeschmarker gesendet. Eine Workspace-Fassung wird spaeter geplant.
Rechts werden beim Laden alle Hauptartikel einschliesslich der
Artikel ohne Produkttyp angezeigt; die Auswahl filtert auf direkt
zugeordnete Hauptartikel. Das Artikelbild stammt aus der Property `FileId`
von `ProductMedia`: Ein Eintrag mit `Role=main` hat Vorrang, sonst wird der
erste Eintrag mit Bild verwendet. Fehlt dort ein Bild, dient das Attribut
`Image` als Rueckfall. Der Titel stammt aus der Property `Title` des
ersten Items im Attribut `Title` (Sprache DE); die Artikelnummer aus der
Property `Value` des ersten Items im Attribut `Identifiers`, dessen Property
`Type` den Wert `Sku` hat. „Alle Artikel“ entfernt den Filter. Hauptartikel
lassen sich per Drag-and-drop auf bestehende oder neu angelegte Produkttypen
ziehen; die geaenderte Zuordnung ist bis zum Speichern ein Entwurf und der
Filter zeigt diesen Stand. Abbrechen verwirft den Entwurf. Beim Loeschen einer
Produkttyps prueft der Server die Artikelzuordnungen einschliesslich der
vorgemerkten Verschiebungen und weiterhin auch Varianten mit eigenem Produkttyp.
Varianten bleiben in der Artikelliste ausgeschlossen.
Die Artikelmaske wertet Produkttypattribute aus. Standard- und Auswahlwerte der Properties
sind ebenfalls noch nicht umgesetzt. Die abgestimmte Planung steht in
[Admin_Kategorie_Plan.md](Admin_Kategorie_Plan.md).
Die Idee fuer ein Artikelfenster aus der Produkttypverwaltung ist in
[Konzept_Artikelfenster.md](Konzept_Artikelfenster.md) festgehalten; Aufbau
und Berechtigungen sind noch zu klaeren.

Die Migration uebertraegt bestehende `CATEGORY`-Datensaetze einschliesslich
Unterdaten nach `PRODUCT_TYPE` und `ARTICLE.CategoryId` nach
`ARTICLE.ProductTypeId`. Sie bricht bei vorhandenen Zieldaten ab; `down()`
uebertraegt die Daten in die alte Struktur zurueck.

## Shop-Navigation

`NAVIGATION_NODE` verwaltet die Shop-Menuepunkte unabhaengig von
`PRODUCT_TYPE`. `ParentId` bildet den Navigationsbaum, `Sort` ordnet
Geschwister aufsteigend; bei gleichem oder fehlendem Sort-Wert dient der
deutsche Titel als Rueckfall. Titel und `LinkId` liegen je Sprache unter
`LANGUAGE`. Ein Navigationspunkt kann mehrere Produkttypen zugeordnet haben.
Der SEO-Link wird aus dem normalisierten Titelpfad der Vorfahren aufgebaut
und zeigt auf `frontend__article.list`.

Im Admin werden Navigation und Produkttypen getrennt in Baeumen angezeigt.
Produkttypen koennen per Drag-and-drop zugeordnet und Zuordnungen am
Navigationspunkt entfernt werden. Produkttyp-Zuordnungen werden als Kopie
abgelegt; das Verschieben von Navigationspunkten bleibt eine getrennte Aktion.
Navigationspunkte lassen sich mit allen
Unterpunkten verschieben: Ein Drop in die Mitte eines Knotens macht diesen
zum Elternknoten, ein Drop am oberen oder unteren Rand sortiert vor oder
hinter diesem Geschwister. Die Hauptebene nimmt Knoten ohne `ParentId` auf.
Nach Sortierung oder Verschieben werden die Sort-Werte der betroffenen
Geschwister neu gesetzt. Loeschungen erfassen den ganzen Unterbaum und
entfernen dessen SEO-Links.

Der im `LINK.ToURL` gespeicherte Filter umfasst die zugeordneten
Produkttypen, deren Untertypen sowie Zuordnungen untergeordneter
Navigationspunkte. Er ist eine Momentaufnahme und wird beim Speichern der
Navigation neu berechnet. Ohne zugeordnete Produkttypen wird kein Filter
gesetzt; der Link zeigt dann alle Artikel. Das Frontend fuegt aktive
Hauptpunkte vor der bestehenden Hauptnavigation ein und stellt Unterpunkte
in einem Dropdown mit eingerueckten tieferen Ebenen dar.

Pro Navigationspunkt koennen aktive ARTICLE-Attribute unabhaengig von ihrer
Rolle als Filter konfiguriert werden. Auswahlfaehige Properties werden in
Gruppen angeordnet; bei mehreren Properties werden die gewuenschten
Kombinationen manuell als geordnete JSON-Werte gespeichert. Jede Gruppe kann
ODER oder UND verwenden. Einfache Auswahloptionen werden alphabetisch nach dem
sichtbaren Label sortiert. Das Frontend zeigt fuer den besuchten Knoten die
Standard-Auswahlwerte als Checkboxen, Radio-Buttons oder Dropdowns. Die
Auswahl wird als kompaktes `R[Filter]` in der URL gespeichert. `~` trennt Werte einer Gruppe, `__` trennt Filtergruppen. Mehrere Werte
innerhalb einer Gruppe folgen deren MatchMode, verschiedene Gruppen werden
UND-verknuepft.

Die Artikeltreffer werden auf Hauptartikel-ID abgebildet; passende Varianten
werden in der Karte lokal ausgewaehlt und koennen das grosse Bild sowie den
Detail-Link wechseln. Weitere passende Varianten erhalten einen Trefferrahmen.
Dynamische Facetten, Trefferzahlen je Option, Filterindex und CCache folgen
in einer spaeteren Stufe.

## Versandarten im Admin

`admin__shipping.list` verwaltet alle Versandarten aus `SHIPPING`. Die Liste
zeigt ID, deutschen Titel, Tracking-URL und bearbeitbaren Aktivstatus.
Anlage und Bearbeitung erfolgen auf derselben Admin-Seite mit regulaeren
Seitenaufrufen; neue IDs entstehen aus einem Timestamp per CRC32 mit
Kollisionspruefung. Die Maske pflegt Aktivstatus, Tracking-URL sowie Titel
und Beschreibung je aktiver Sprache.
Alle Poolattribute der Section `SHIPPING` erscheinen automatisch ohne manuelle
Zuordnung. Werte liegen unter `SHIPPING.D[id].ATTRIBUTE.D[id].ITEM.D[id].PROPERTY.D[id]`,
mehrsprachige Werte unter `LANGUAGE.D[Sprache].Value`, sonst unter `Value`.
Die Maske verwendet aktive Properties, deren Feldtypen, Auswahlwerte,
Beschreibungen und Internationalisierung. Eintraege lassen sich wie in der
Artikelmaske hinzufuegen und entfernen; ItemMin und ItemMax steuern die
Schaltflaechen. Weitere Eintraege erhalten serverseitig registrierte vollstaendige
Feldpfade und Timestamp-CRC32-IDs. Attribute anderer Sections und vorhandene
Altzuordnungen bleiben gespeichert, werden hier aber nicht bearbeitet.
Bild- und Datei-Uploads sind nicht eingerichtet und werden als solche angezeigt;
die vorhandenen SHIPPING-Properties verwenden Text- und Zahlenfelder.
Versandarten werden nach Bestaetigung zum Loeschen markiert; Eintraege werden
ebenfalls erst beim Speichern entfernt. Vollstaendige Pattern-Feldnamen
werden serverseitig registriert; geaenderte Teilbaeume werden direkt gespeichert.
Abbrechen verwirft ungespeicherte Aenderungen. Versandkostenberechnung und
Checkout-Anbindung sind nicht Bestandteil dieser Verwaltung.

## Zahlungsarten im Admin

`admin__payment.list` verwaltet `PAYMENT` analog zu Versandarten mit regulaeren
Admin-Seitenaufrufen. Die Liste zeigt alle Zahlungsarten mit ID, deutschem Titel,
Sortierung und Aktivstatus, aufsteigend nach Sortierung und ID geladen.
Die Bearbeitungsmaske pflegt Aktivstatus, ganzzahlige Sortierung sowie Titel
und Beschreibung je aktiver Sprache. Alle Poolattribute der Section `PAYMENT`
erscheinen automatisch; aktive Properties verwenden ihre Feldtypen,
Auswahlwerte, Beschreibungen und Internationalisierung.
Werte liegen unter `PAYMENT.D[id].ATTRIBUTE.D[id].ITEM.D[id].PROPERTY.D[id]`,
mehrsprachig unter `LANGUAGE.D[Sprache].Value`, sonst unter `Value`.
Versand- und Zahlungsarten teilen die Darstellung und Bedienung der Eintraege.
Die gemeinsamen Includes werden ueber den registrierten Shop-Modulpfad geladen,
da die Laufzeit nur das Core-Templateverzeichnis als allgemeinen Suchpfad registriert.
ItemMin und ItemMax steuern Hinzufuegen und Entfernen. Neue Zahlungsarten und
weitere Eintraege erhalten Timestamp-CRC32-IDs mit Kollisionspruefung;
vollstaendige Feldpfade werden serverseitig registriert.
Geaenderte Teilbaeume werden direkt gespeichert; andere Sprachwerte,
Properties und Sections bleiben erhalten. Bestaetigte Zahlungsartenloeschungen
und vorgemerkte Eintragsloeschungen erfolgen erst beim Speichern.
Abbrechen verwirft ungespeicherte Aenderungen.
Bild-/Datei-Uploads, Zahlungsabwicklung und Checkout-Anbindung sind nicht
Bestandteil dieser Verwaltung.

## Attribute im Admin

Die Seite `admin__attribute.list` pflegt den Attribut-Pool mit Suche und einem
Section-Filter ueber Tabs. Nur Sections mit vorhandenen Attributen erscheinen;
Attribute ohne Section stehen unter `Unsortiert`. Suche und bestehende
Sortierung gelten innerhalb des gewaehlten Tabs. Im Attributdialog laesst sich
die Section und die Rolle (`Core` oder `Spec`) aus den registrierten
Pattern-Enums setzen oder leeren. `Core` kennzeichnet Kernattribute, `Spec`
Merkmale; bestehende Attribute ohne Rolle bleiben unveraendert.
Die Produkttyp-Zuordnung bietet nur aktive Poolattribute mit Section `ARTICLE`
fuer neue Zuordnungen an; vorhandene und geerbte Zuordnungen bleiben erhalten.
Die Tabelle zeigt Aktivstatus, ID-Kopiersymbol, Titel und Rolle; der Tooltip
des Symbols zeigt die ID und ein Klick kopiert sie in die Zwischenablage.

Die Seite verwendet ein
verschiebbares Fenster fuer ATTRIBUTE und PROPERTYs. Uebernehmen speichert
und laesst das Fenster offen; OK speichert und schliesst es nach erfolgreicher
Speicherung. Abbrechen verwirft nur noch nicht gespeicherte Aenderungen.
Der Dialog verwendet fuer seine dynamischen Formularfelder die gemeinsame
`input.tpl`-Aenderungserkennung und uebertraegt geaenderte Pattern-Pfade.
Die Feldtypen fuer Properties kommen aus dem bereits registrierten Shop-Pattern.
In der Liste lassen sich Aktivstatus aendern und Loeschungen nach Bestaetigung
vormerken. Die untere Speichern-Aktion uebernimmt diese Aenderungen; Abbrechen
verwirft sie.
Bearbeiten und Loeschen erscheinen als beschriftete Symbolaktionen. Die Liste
sortiert aufsteigend nach `Sort`; fehlende Sortierwerte stehen nach allen
gesetzten Zahlen, `0` ist ein eigener Zahlenwert. Bei gleichem oder fehlendem
Sortierwert entscheidet der deutsche Titel; fehlt dieser, dient die ID als
Sortierschluessel.
Attribute enthalten Aktivstatus, Sortierung, optionale Item-Grenzen und
sprachabhaengige Titel und Beschreibungen. Properties enthalten Feldtyp,
Internationalisierung, Pflichtstatus, Sortierung, Aktivstatus sowie allgemeine und
sprachabhaengige Auswahlwerte. Die Strukturtypen `simple`, `object` und
`collection` werden nicht mehr verwendet. `isFilterable` und `isSpecial` werden
weder bei Attributen noch bei Produkttypzuordnungen gepflegt.
Neue Attribut- und PROPERTY-IDs koennen bei der Anlage selbst angegeben werden;
bleiben sie leer, werden sie im Browser als CRC32 aus einem Timestamp erzeugt.
Bereits vorhandene IDs sind nicht aenderbar; doppelte IDs werden gegen den
angezeigten Bestand und lokale Entwuerfe geprueft. Gleichzeitig in anderen
Sitzungen angelegte IDs sind dabei nicht bekannt.
Loeschen entfernt das Pool-Objekt, nicht Produkttypzuordnungen oder Artikelwerte.
Ein Attribut darf ohne PROPERTY bestehen. Die dynamische Attributpflege sendet
vollstaendige `D[...]`-Pfade und setzt derzeit deaktivierte Feldnamen-Security
voraus; das Anhaengen von Unterpfaden an einen registrierten SD-Praefix entfaellt.

## Artikelbearbeitung: Items, Properties und Varianten

Die kompakte Artikelbearbeitung zeigt links den Hauptartikel und seine
Varianten. Die Variantenbeschriftung kombiniert die Werte der am Hauptartikel
gewaehlten `VarianteGroup`-Attribute; ohne Wert erscheint die Varianten-ID.
Varianten sind fortlaufend nummeriert und getrennt scrollbar, waehrend der
Hauptartikel sichtbar bleibt; beim Ueberfahren werden sie hervorgehoben.
Der Artikel-Tab zeigt jeweils den ausgewaehlten, bereits geladenen Datensatz.
Der Set-Tab verwaltet dessen `ArticleSet.ITEM`-Eintraege mit `ArticleId`,
`Stock` und `Unit`. Einzelartikel und Varianten lassen sich ueber Artikel-ID
oder eindeutige Artikelnummer hinzufuegen; Artikel mit Varianten sind nicht
als Set-Bestandteil zulaessig. Hinzufuegen, Mengen- und Einheitsaenderungen
sowie Entfernen werden erst mit dem Artikel gespeichert. Die Tabelle zeigt
Aktivstatus, Bild, Artikelnummer, Titel, Preis und internen Bestand.
Varianten zeigen Set-Eintraege des Hauptartikels zusaetzlich zu ihren eigenen;
geerbte Eintraege koennen nicht einzeln fuer eine Variante entfernt werden.
Attributzuordnung, Property-Aktivstatus und Item-Grenzen bleiben massgeblich.
Die feste Sprachauswahl DE/EN blendet die vorhandenen sprachabhaengigen
Felder einschliesslich neuer Eintraege um, ohne neu zu laden. Welche Felder
vorhanden sind, richtet sich weiterhin nach den aktiven Shop-Sprachen.

`admin__article.edit` verwendet `ProductTypeId`: Zugeordnete Attribute und ihre
Einstellungen werden vom Pool ueber die Vorfahren bis zum konkreten
Produkttyp vererbt. Naeher gesetzte Werte wie `Active`, `Required`, `I18n`,
`FieldType` und Item-Grenzen haben Vorrang. Die Maske zeigt nur aktive
Zuordnungen des Produkttypzweigs sowie bereits vorhandene oder geerbte
Artikel-Attributdatensaetze. Ohne Produkttyp erscheinen nur diese Bestandsdaten;
Varianten ohne eigenen Produkttyp erben den des Vaters.
Vorhandene, nicht zugewiesene oder deaktivierte Attribute tragen einen gelben
Namen mit Hinweis. Fehlt die Definition, erscheint `Attribut gelöscht` rot;
gespeicherte Property- und Sprachwerte werden anhand ihrer IDs als Text
bearbeitet. Dort bleiben nur bereits vorhandene Wertpfade bearbeitbar.
Der Papierkorb unter dem Attributnamen markiert den eigenen Artikelzweig nach
Bestaetigung zur Loeschung beim Speichern, unabhaengig von Pflichtwerten und
Item-Minimum. Zugeordnete Attribute bleiben fuer neue Eingaben sichtbar.
Varianten behalten geerbte Vaterwerte; beim Loeschen werden auch zum Attribut
gehoerende eigene Bildstatus entfernt, nicht aber Dateien.
Fuer die Attributreihenfolge stehen zuerst `Core`, dann `Spec` und zuletzt
Attribute ohne bekannte Rolle. Innerhalb dieser Gruppen gilt der naechste
gesetzte `Sort`-Wert der Produkttyphierarchie, sonst der Wert aus dem
Attributpool. Fehlende Werte stehen nach gesetzten Zahlen; bei gleichem oder
fehlendem Wert entscheidet der deutsche Titel, ersatzweise die ID.
Auswahlwerte werden pro Produkttypebene gemaess `EnumState` verarbeitet,
ohne Modus stehen tiefere Werte zuerst. Artikelwerte liegen ausschliesslich
unter `ATTRIBUTE.D[id].ITEM.D[id].PROPERTY.D[id]`. Ein lokalisierter Wert
verwendet `LANGUAGE.D[Sprache].Value` je aktiver Sprache, sonst `Value`.
Eintraege werden ueber Plus- und Papierkorb-Symbole hinzugefuegt und entfernt;
die Aktionen tragen lokalisierte Beschriftungen fuer Assistenztechnologien.
Bei Erreichen von `ItemMin` wird Entfernen ausgeblendet. Bei `ItemMin = 1`
bleibt zudem der erste sichtbare Eintrag geschuetzt. Bei `ItemMax` wird Plus
ausgeblendet. Daneben zeigt ein Zaehler die aktuelle Anzahl und, falls gesetzt,
die maximale Anzahl. Nicht gespeicherte Eintraege zaehlen mit, vorgemerkte
Loeschungen nicht.
`FieldType` verwendet die gemeinsamen `{input}`-Typen `text`, `number`,
`select`, `checkbox`, `radio`, `multiselect`, `json`, `textarea`, `wysiwyg`,
`datetime`, `image` und `fileinput`. Diese Typen werden von der Artikelmaske
direkt an `{input}` weitergegeben; `select` verwendet optionale Enums.
`image` und `fileinput` senden Dateien erst beim Speichern im selben
Multipart-Formular. Der Shop-Dateidienst legt sie im Shop-Datenordner ab
und registriert sie in `FILE`. Bestaetigte MD5-IDs werden ohne Duplikate
als JSON-Liste im Attributwert gespeichert. `fileinput` haengt neue IDs an;
`image` speichert die gemeinsame Reihenfolge neuer und vorhandener Bilder.
Einzelne gespeicherte IDs werden
weiterhin gelesen. `image` ist auf Bildendungen beschraenkt; `fileinput`
verwendet die bestehenden Regeln des Core-Dateidienstes.
Bei Bildattributen aendern Drag-and-drop und der Papierkorb die Reihenfolge
bzw. Auswahl der Referenzen. Gespeichert wird erst mit dem Artikel; Dateien
und `FILE`-Eintraege bleiben auch beim Entfernen der letzten Referenz erhalten.
Neu ausgewaehlte oder hineingezogene Bilder erscheinen zuvor als lokale,
blau umrandete Miniaturen. Der Papierkorb nimmt neue Bilder aus der
Dateiauswahl, bevor etwas hochgeladen wird. Beim Speichern ersetzt der
Shop die Uploadpositionen der gemischten Liste durch bestaetigte Datei-IDs.
Das Hidden-Feld `[data-image-ids]` bildet die Auswahl und Reihenfolge bereits
vor dem Absenden ab: `.value` enthaelt die aktuelle JSON-Liste aus
Datei-IDs und nullbasierten Positionen in der nativen Dateiliste.
Die frueheren Werte `selection`,
`DateTime`, `price` und `measurement` bleiben beim Rendern gespeicherter
Altdaten kompatibel.

Die flache Tabelle bleibt erhalten. Sie zeigt alle
gespeicherten Eintraege und bietet Hinzufuegen und Entfernen an. Das
Speichern prueft bei geaenderten Items die resultierende Anzahl
sowie Pflichtwerte der bearbeiteten Properties bzw. Eintraege. Leere
unveraenderte Entwuerfe werden nicht gespeichert. Varianten koennen Werte
eines Vatereintrags mit derselben Item-ID propertyweise ueberschreiben;
nicht gesetzte Properties und Sprachen bleiben dynamisch geerbt.
Text- und Zahlenfelder zeigen den Vaterwert als Platzhalter, Auswahlfelder
als Hinweis. Die Pflichtpruefung beruecksichtigt diese Vaterwerte.
Geerbte Mehrfachauswahl- und Datumsfelder bleiben vorerst lesend, da deren
gemeinsame Eingabe versteckte Werte auch unveraendert absendet. Geerbte
Dateifelder bleiben wie bisher lesend.
Bildfelder sind auch bei Varianten bearbeitbar. `append` haengt Vaterbilder
an, `prepend` stellt sie voran; `overwrite` oder keine Einstellung
zeigt nur eigene Bilder. Bei `append` und `prepend` kommen neue Vaterbilder
beim erneuten Laden automatisch hinzu. Der Papierkorb blendet ein Vaterbild
nur fuer diese Variante aus. Eigene IDs, Ausnahmen und die gespeicherte
Reihenfolge liegen pro Feldpfad in `ARTICLE.VariantImageState`, ohne eine
reine Bildbearbeitung in einen Override der geerbten Textwerte umzuwandeln.
Item-Eintraege selbst bleiben unsortierbar.

Die Frontend-Artikelliste bietet unter der Navigation eine zentrierte
Produktsuche. Sie durchsucht die deutschen Titel im Attribut
`Title.ITEM.PROPERTY.Title.LANGUAGE.DE.Value`; Treffer aktiver Varianten
zeigen ihren aktiven Hauptartikel. Die Suche wird vor der Begrenzung der
Artikelliste angewendet und bleibt bei Auswahl der Anzeigeanzahl erhalten.
Die Suche behaelt die aktuelle SEO-Adresse und vorhandene URL-Parameter;
beim Leeren wird nur der Suchparameter entfernt.
Bild und Aktionslink einer Artikelkarte, Variantenwahl und Wunschlisten
verwenden `Link.ITEM.PROPERTY.LinkId` und die zugehoerige aktive
`LINK.FromURL` des Shop-Moduls. Ohne aktiven Link fuehrt ein direkter
Seitenaufruf mit Artikel-ID zur jeweiligen Detailseite. Die Migration
uebernimmt vorhandene Artikel-Links anhand der bisherigen URL oder eindeutig
zugeordneter Link-Ziele; alte Werte und LINK-Datensaetze bleiben erhalten.
Beim erfolgreichen Speichern der Artikelbearbeitung erzeugt der Shop fuer
den Hauptartikel und angezeigte Varianten ohne eigene `LinkId` serverseitig
einen SEO-Link mit dem Core-Linkdienst. Grundlage ist der deutsche Artikeltitel;
hat eine Variante keinen eigenen Titel, werden der Vatertitel und die Werte
der Variationsgruppen verwendet. Bestehende LinkIds bleiben unveraendert,
gleiche URL-Vorschlaege erhalten durch den Linkdienst ein freies Suffix.
Ohne verwendbaren Titel wird kein Link erzeugt. Wird der eigene Linkzweig
oder die LinkId beim Speichern entfernt, loescht der Shop den zugehoerigen
LINK-Eintrag und erstellt anhand des aktuellen Titels einen neuen Link.
Die serverseitige Erstellung ist eine Besonderheit der Artikelbearbeitung;
sie ersetzt nicht die allgemeine clientseitige SEO-Vorschlagsfunktion.

Die Frontend-Artikelliste zeigt allgemeine Euro-Preise aus dem Attribut `Price`:
Bei gleicher Menge gilt der guenstigste anwendbare Normal- oder Aktionspreis;
zusaetzlich werden UVP und gegebenenfalls der Normalpreis angezeigt.
Preise mit Kundengruppe bleiben unberuecksichtigt; fehlende Waehrung gilt
vorerst als Euro. Varianten erben Property-Werte anhand
der Item-ID vom Hauptartikel. Bei Varianten wird der niedrigste effektive
Variantenpreis angezeigt und bei unterschiedlichen Preisen mit „ab“ versehen;
UVP und Normalpreis stammen von der Variante mit dem niedrigsten Preis.
Der Hauptartikelpreis zaehlt nur, wenn keine Varianten vorhanden sind.

Die Artikeldetailseite verwendet dieselbe Preisberechnung. Titel, Beschreibung,
Artikelnummer und Bilder werden aus der Item-/Property-Struktur gelesen;
vorhandene alte Attributwerte bleiben lesbar. Variantenbilder beruecksichtigen
die Produkttypeinstellung und den gespeicherten Bildstatus wie im Artikeleditor.
Die Admin-Artikelliste, die Frontend-Artikelliste mit Varianten und die
Artikeldetailseite verwenden dieselbe Bildauswahl wie die Produkttypverwaltung:
`ProductMedia` mit `Role=main` zuerst, weitere Bilder danach; `Image` bleibt
Rueckfall, wenn keine ProductMedia-Bilddaten vorliegen. Die gemeinsame
Bildauswahl wird auch von Warenkorb und Wunschlisten verwendet.

Mehrere Normalpreise mit Mindestmenge bilden eine Staffel. Die Detailseite
zeigt die Staffel und berechnet die Preisvorschau aus der ausgewaehlten und
der bereits im Warenkorb vorhandenen Menge derselben Variante. Warenkorb und
Checkout berechnen den Preis serverseitig fuer die jeweilige Positionsmenge;
Variantenmengen werden nicht zusammengezaehlt. Fehlende Preiseinheiten gelten
als Stueck (`st`). Widersprechen sich die Einheiten der Kaufpreise einer
Variante, wird fuer sie kein Preis angewendet. Die Preiseinheit wird in der
Bestellposition gespeichert.
Bei mehreren Variantengruppen fuehrt die Auswahl zu einer verfuegbaren
Kombination und behaelt dabei moeglichst viele bisherige Werte bei. Werte ohne
aktive Variante sind deaktiviert. Ohne JavaScript stehen Links
zu den verfuegbaren Varianten bereit. Variantenwerte werden aus der Property
`Value` oder einer nach der Attribut-ID benannten Property gelesen; die erste
Gruppe verwendet kompakte, einheitliche Kacheln mit kleinen Bildern.

Bei aktiver Feldnamen-Security werden auch neue Item-Zeilen mit
vollstaendig serverseitig registrierten Namen gerendert. Weitere Entwuerfe
laedt die Seite ueber dieselbe Adminroute, ohne das Formular abzusenden.
JavaScript uebernimmt die Namen unveraendert.

Bearbeitungslinks uebergeben die Artikel-ID als `R[Id]`. Alte Links mit
`D[_ID]` funktionieren weiterhin: Die Maske verwendet nur diese ID aus der
URL zum Laden, ohne ungehashte Formulardaten zu uebernehmen.

Keine separate Upload-Route und kein neuer Transportzweig: Der Handler
ordnet Multipart-Felder anhand der vorhandenen Attributdefinitionen und
vollstaendigen registrierten Pattern-Namen zu. WYSIWYG-Properties verwenden den gemeinsamen
WYSIWYG aus `input.tpl` mit urspruenglicher Werkzeugleiste, registrierten
Pattern-Namen, Sandbox und HTML-Quelltextansicht; kein separater Editor-Modus.
Attribute ohne PROPERTY erhalten keine erfundene Ersatz-Property; ihre
Definitionen werden separat gepflegt. Type/I18n direkt am alten Attribut
werden dafuer nicht als Ersatz interpretiert.

Nach erfolgreicher Fachpruefung speichert CData den uebermittelten
Teilbaum und laedt den Artikelzweig ohne gepostete Reste neu. Werte in
einem unpassenden Strukturzweig werden nicht umgeschrieben oder migriert.

## 1. Zustaendigkeiten

- Der Core verwaltet `USER`: eine persoenliche Identitaet mit Anmeldung,
  E-Mail-Adresse, Passwort, Aktivstatus und allgemeinen Benutzergruppen.
- Eine E-Mail-Adresse darf nur einem Core-User zugeordnet sein. Die
  Registrierung muss diese Eindeutigkeit sicherstellen.
- Core-Benutzergruppen regeln allgemeine Anwendungsrechte, beispielsweise
  Administrator oder normaler Benutzer. Sie sind keine Shop-Kundengruppen.
- Der Shop verwaltet `ACCOUNT`: das kaufmaennische Kundenkonto einer Firma
  oder eines Privatkunden mit Adressen, Merklisten und Bestellungen.
- Ein Privatkunde verwendet dasselbe Modell: normalerweise ein Account mit
  einem zugeordneten User. Keine gesonderte Privatkunden-Architektur.
- Shop-Kundengruppen fuer spaetere Konditionen oder Preise gehoeren fachlich
  zum Account, nicht zur persoenlichen Core-Benutzergruppe. Ihre konkrete
  Umsetzung ist hier noch nicht festgelegt.
- Shop-Accounts und ihre Benutzerzuordnungen liegen ausschliesslich in der
  Shop-Datenbank. Keine Account-Stammdaten oder Gegenzuordnungen im Core
  duplizieren. Die bisherigen Core-Pattern `ACCOUNT` und `USER.D.ACCOUNT`
  wurden auskommentiert; das allein migriert oder entfernt keine Bestandsdaten.

## 2. Mehrere Benutzer und mehrere Accounts

Die Beziehung zwischen Core-User und Shop-Account ist n:m:

- Ein Firmenaccount kann mehrere Mitarbeiter als User zugeordnet haben.
- Ein User kann mehreren Accounts zugeordnet sein, beispielsweise als
  Einkaeufer fuer zwei Unternehmen.
- Dafuer wird weder eine zweite E-Mail-Adresse noch ein weiterer Login benoetigt.
- Jeder Mitarbeiter meldet sich mit seinem persoenlichen Core-User an.
  Es gibt keine gemeinsam verwendeten Firmen-Zugangsdaten.

Die Zuordnung wird nur einmal gespeichert: im Shop unter
`ACCOUNT.D[AccountId].USER.D[CoreUserId]`. Die Datensatz-ID der Zuordnung
ist die referenzierte Core-User-ID; E-Mail und Passwort werden nicht kopiert.
Ein `Active`-Feld kennzeichnet die aktive Mitgliedschaft.
Der Shop prueft die Existenz und den Aktivstatus des referenzierten Core-Users.

## 3. Berechtigungen und Account-Kontext

Aktiv zugeordnete User duerfen die fuer Kunden vorgesehenen Funktionen
innerhalb des ausgewaehlten Accounts verwenden. Bei Wunschlisten gelten die
im Abschnitt 5 beschriebenen Bearbeitungsrechte. Weitere individuelle
Mitgliedsrechte, Rollen oder Felder wie `ManageUsers`, `EditBasket` oder
`PlaceOrder` sind vorerst nicht vorgesehen.

Das ist keine Freigabe fremder Accounts oder allgemeiner Backend-
Administratorrechte. Bei jedem geschuetzten Account-Zugriff muessen
angemeldeter User, aktiver Account und aktive Mitgliedschaft geprueft werden.
Eine vom Browser uebergebene oder in der Sitzung gespeicherte Account-ID
ersetzt diese Pruefung nicht.

Die Sitzung unterscheidet fachlich zwischen:

```text
UserId        = angemeldete Person
ShopAccountId = ausgewaehltes Shop-Kundenkonto
```

Diese Bezeichnungen beschreiben das Ziel, keine bereits erfolgte Umbenennung
bestehender Session-Felder. Beim Aufruf des Account-Bereichs legt der Shop
einen eigenen Account mit aktiver Mitgliedschaft an, falls fuer den User noch
kein eigener Account (`ACCOUNT.UserId`) existiert, auch wenn bereits fremde
Mitgliedschaften bestehen. Der neue Account heisst `Mein Account`; seine
Timestamp-CRC32-ID wird gegen vorhandene Account-IDs geprueft.
Ein vorhandener deaktivierter eigener Account oder eine deaktivierte eigene
Mitgliedschaft wird nicht durch einen neuen Account umgangen.

Fuer Wunschlisten, Checkout und Bestellansichten wird ein separater Account-Kontext in der Session verwendet.
In `Meine Übersicht` kann der User zwischen aktiven Accounts mit eigener
aktiver Mitgliedschaft wechseln; inaktive Accounts und Mitgliedschaften
stehen nicht zur Auswahl. Standard ist der aktive eigene Account. Ist der
eigene Account nicht verfuegbar, bleiben aktive fremde Mitgliedschaften
auswaehlbar; bei genau einer wird diese verwendet. Die Auswahl gilt nur fuer
die laufende Session und aendert nicht die bestehende `AccountId` anderer
Shop-Funktionen wie die eigenstaendige Adressverwaltung. Checkout und Bestellansichten
pruefen den ausgewaehlten Account und die aktive Mitgliedschaft bei jedem Aufruf;
Bestellungen eines anderen Accounts werden nicht geladen.
Die Kontoauswahl erweitert die Smarty-Bloecke `account_body` und
`account_navi_left` eines geeigneten Account-Templates. Das Formular sendet
an die aktuelle Adresse und setzt keine feste Seiten- oder Template-Modul-ID.
Der Shop deklariert keine Abhaengigkeit von einem bestimmten Template-Modul.

`account/user` verwendet denselben ausgewaehlten Account und zeigt dessen
Benutzerzuordnungen einschliesslich inaktiver Mitgliedschaften. Der ueber
`ACCOUNT.UserId` bestimmte Besitzer erscheint nicht in der Liste, auch wenn
fuer ihn eine technische `ACCOUNT.USER`-Zuordnung existiert. Nur der
Besitzer darf eine aktive Zuordnung eines anderen Benutzers deaktivieren;
die Berechtigung und Zugehoerigkeit werden serverseitig bei jedem POST
geprueft. Deaktiviert wird ausschliesslich `ACCOUNT.USER.Active` dieses
Accounts, nicht der Core-User oder eine andere Account-Mitgliedschaft.
Der eigene Besitzerzugang kann auf diesem Weg nicht deaktiviert werden.

Wie neue Mitglieder eingeladen und Zuordnungen bestaetigt werden, ist noch
festzulegen. Die Kenntnis einer E-Mail-Adresse allein darf keine fremde
Identitaet uebernehmen oder einen bestehenden User ungeprueft zuordnen.
Davon getrennt kann die berechtigte Administration bestehende aktive
Core-User im Kundenkonto explizit auswaehlen und zuordnen.

## 4. Vorgesehene Pattern-Struktur

Moduldefinitionen liegen gemaess allgemeiner Modulregel in
`system/default/default.pattern.php`; `init.php` laedt und registriert sie
isoliert beim Shop-CData. Folgender Baum zeigt das fachliche Ziel,
nicht einen bereits umgesetzten Pattern-Stand:

```text
ACCOUNT
  D[AccountId]
    Active
    Name
    Number
    D
      USER
        D[CoreUserId]
          Active
      ADDRESS
        D[AddressId]
          ... Adressdaten
      MEMO
        D[ListId]
          Active
          Name
          OwnerUserId
          D
            ARTICLE
              D[ArticleId]
                Active
                Quantity
      ORDER
        D[OrderId]
          CreatedByUserId
          ... Bestelldaten und historische Positionen
```

`D` ist die vorhandene CData-Datensatzebene. Account-ID und Core-User-ID sind
unterschiedliche Identitaeten und duerfen nicht gleichgesetzt werden.
`Number` bezeichnet gemaess aktuellem Pattern eine fachliche Kundennummer,
nicht die Login-ID.
Bestehende Pattern-Felder werden nicht allein durch dieses Konzept umbenannt.

### Umsetzungsstand: Admin-Kundenliste

`admin__account.list` verwendet ausschliesslich die vorhandenen Shop-Patterns:

- Account-ID, `Number`, `Name` und `Active`; Adressen mit Kontaktinformationen
  sowie Anzahl der Benutzerzuordnungen, Merklisten und Bestellungen.
  Zaehler enthalten alle vorhandenen Zuordnungen/Datensaetze, auch inaktive.
- `Active`, `Name` und `Number` stehen als Account-Felder direkt unter
  `ACCOUNT`, nicht innerhalb der Untertypdefinition `ACCOUNT.D`.
  Diese Verschachtelung wurde nach ausdruecklicher Freigabe korrigiert;
  keine neuen Pattern-Felder und keine Bestandsdatenmigration.
- Aktivierung und Deaktivierung erfolgen ueber den Aktiv-Haken und Speichern.
  Die Speicheraktion verwendet `R[ACTION]=save`. Der Tabellenkopf folgt dem
  aktiven Farbschema statt einer fest hellen Darstellung. Adressen werden
  kompakt mit Anschrift in einer umbrechenden Zeile dargestellt; Standard-
  Rechnungsadresse und inaktive Adressen sind gekennzeichnet.
  Name, Kundennummer und Unterdaten sind in dieser Liste nur lesbar.
- Accounts ohne Bestellungen koennen nach Bestaetigung zum Loeschen markiert
  werden. Erst Speichern entfernt Account samt Adressen, Shop-Mitgliedschaften
  und Merklisten. Die referenzierten Core-User bleiben erhalten.
- Bei Accounts mit Bestellungen ist der Loeschbutton ausgeblendet.
  Auch manipulierte Loeschanfragen werden serverseitig abgelehnt,
  ohne den Account automatisch zu deaktivieren. Zum Deaktivieren muss der
  Benutzer ausdruecklich den Aktiv-Haken entfernen und speichern.
- Bei ungueltigen Eingaben, verschwundenen Accounts oder geschuetzten
  Loeschzielen wird der gesamte angefragte Speichervorgang vor dem Schreiben
  abgelehnt und eine Fehlermeldung angezeigt. Keine Neuanlage ueber diese Liste.
  Eingaben werden gemeinsam ueber die erlaubten Feldnamen und strikten
  0/1-Werte geprueft; bestehende Accounts werden nur fuer die Existenz- und
  Bestellpruefung gesammelt geladen. Geaenderte Pattern-Teilbaeume werden
  anschliessend direkt mit `set_object($D)` gespeichert.
  Die paginierte Anzeige verwendet denselben Ladepfad auch beim Zuruecksetzen
  einer nicht mehr vorhandenen Seite auf die letzte Seite.
- Leere oder ungueltige Account-IDs sind nicht vorgesehen. Die Liste erlaubt
  fuer solche IDs keine Aenderungen; ein bereinigungsbeduerftiger Altbestand
  wird gesondert untersucht, nicht bei normalen Seitenaufrufen automatisch geloescht.
- Keine allgemeine Bedienungsbeschreibung oder dauerhafte Altbestandswarnung
  oberhalb der Tabelle anzeigen. Konkrete Speicherfehler bleiben sichtbar.
- Speichern ausschliesslich per POST; Abbrechen verwirft nicht gespeicherte
  Aenderungen. Speichern/Abbrechen stehen in der gemeinsamen unteren Aktionsleiste.
  Die Liste zeigt maximal 50 Accounts je Seite. Eine breite Tabelle scrollt
  ausschliesslich im lokalen responsiven Container.
- Der Bearbeiten-Button oeffnet `admin__account.edit` mit der Account-ID
  unter `R[Id]`. Fuer ungueltige Bestands-IDs wird kein Edit-Link angeboten.
- Die ueberarbeitete Seite verwendet `{i18n}` und die deutsche Modul-Sprachdatei.
  Eine englische Uebersetzung ist gemaess Modulregel vor Veroeffentlichung faellig.

Die Liste implementiert keine Registrierung, Einladung, Account-Auswahl,
Mitgliedschaftsverwaltung oder individuellen User-Rechte und keinen Basket.

### Umsetzungsstand: Admin-Kundenkonto bearbeiten

`admin__account.edit` bearbeitet ausschliesslich vorhandene Account-Unterdaten
gemaess unveraendertem Pattern:

- Account-ID, Name und Kundennummer werden nur angezeigt.
- Alle zu diesem Account gehoerenden Adressen werden in einer kompakten Liste
  angezeigt, auch inaktive. Aktivstatus und Standard-Rechnungsadresse werden
  direkt in der Liste bedient. Die vollstaendigen Felder einer Adresse werden
  bei Bedarf inline aufgeklappt. Editierbar sind `Active`, `FName`, `LName`,
  `Street`, `HNumber`, `Postcode`, `City`, `CountryId`, `Phone` und `Mail`.
- Die Standard-Rechnungsadresse wird im Account-Feld `InvoiceAddressId`
  gespeichert. Nur aktive Adressen koennen neu ausgewaehlt werden. Wird die
  aktuell ausgewaehlte Adresse deaktiviert, bleibt sie Rechnungsadresse, bis
  eine andere aktive Adresse gewaehlt wird. Eine ausgewaehlte Rechnungsadresse
  kann nur geloescht werden, wenn beim selben Speichern eine andere aktive
  Rechnungsadresse ausgewaehlt wird.
- Adressen koennen nach Bestaetigung zum Loeschen markiert werden.
  Erst Speichern entfernt die Adresse. Bestelldaten und dort gespeicherte
  historische Adressen bleiben unveraendert.
- Benutzerzuordnungen ausser dem ueber `ACCOUNT.UserId` bestimmten Besitzer
  werden mit Core-User-ID, Name und E-Mail aufgelistet.
  Ein gesonderter Status zeigt, ob der Core-User aktiv, inaktiv oder nicht
  mehr vorhanden ist. Ausser Name, E-Mail und Aktivstatus werden keine
  Core-User-Attribute, insbesondere keine Passwortfelder, ans Template weitergegeben.
- Der Aktiv-Haken je Zuordnung aendert ausschliesslich deren
  `ACCOUNT.D[AccountId].USER.D[CoreUserId].Active`. Deaktivieren oder erneutes
  Aktivieren aendert weder den Core-User noch seine Mitgliedschaft in anderen
  Accounts. Eine aktive Zuordnung ersetzt keine erforderliche aktive
  Core-Anmeldung.
- Bestehende aktive Core-User koennen nach Name oder E-Mail gesucht und per
  Plus zur Zuordnung vorgemerkt werden. Bereits zugeordnete Benutzer und der
  Besitzer stehen nicht zur Auswahl. Die vollstaendigen Pattern-Feldnamen
  werden serverseitig registriert; Vormerken und Entfernen wirken nur im
  Formular. Erst Speichern legt die aktive Mitgliedschaft an.
- Speichern erfolgt ausschliesslich per POST. Es werden vorhandene
  Adressen und Zuordnungen dieses Accounts sowie neue Zuordnungen zu
  vorhandenen aktiven Core-Usern akzeptiert, keine neuen Adressen,
  fremden Accounts, zusaetzlichen Felder oder Loeschung von User-Zuordnungen.
  Bei ungueltigen Eingaben wird die gesamte Aenderung vor dem Schreiben
  abgelehnt und ein Fehler angezeigt. Nach Speichern werden die Daten neu geladen.
- Geaenderte Pattern-Teilbaeume werden direkt aus `$D` mit `set_object($D)`
  gespeichert, ohne separaten Formular- oder Update-Baum. Die Bestandsabfrage
  erfolgt nur beim Speichern fuer Account-Grenzen, vorhandene Unterdaten und
  Rechnungsadresspruefung. Filter werden schrittweise in `$F` aufgebaut und
  danach entfernt; CData-Aufrufe stehen ausserhalb von Schleifen.
- Fehlende oder ungueltige Account-IDs erzeugen eine sichtbare Fehlermeldung
  ohne Speichern-Button. Eine Account-ID `0` bleibt eine gueltige ID.
- Speichern und Abbrechen stehen in der gemeinsamen unteren Aktionsleiste.
  Abbrechen kehrt zur Kundenliste zurueck, ohne Aenderungen zu speichern.
  Die Seite verwendet deutsche Modul-Sprachvariablen und bestehende
  `input`-Controls mit registrierten Formularnamen.

Anlegen von Accounts oder Adressen sowie Bearbeiten
persoenlicher Core-User-Daten bleiben ausserhalb dieser Seite.
Individuelle Mitgliedsrechte und Basket werden weiterhin nicht umgesetzt.

## 5. Adressen und Merklisten

Adressen gehoeren zum jeweiligen Account. Mehrere Rechnungs- und
Lieferadressen sind moeglich; deren konkrete Kennzeichnung wird bei der
spaeteren Umsetzung festgelegt.

### Umsetzungsstand: Frontend-Adressverwaltung

- `account__address` verwaltet Adressen des aktiven Shop-Accounts nur fuer
  angemeldete User mit aktiver Shop-Mitgliedschaft. Die Adressseite nutzt
  denselben in „Meine Uebersicht“ ausgewaehlten Account wie Checkout und
  Bestellungen. Ausschliesslich dessen `ACCOUNT.ADDRESS` wird geladen und
  gelistet, einschliesslich im Checkout gespeicherter Anschriften; keine
  Bestell-Snapshots oder Benutzeradressen werden als Adressbucheintraege ergaenzt.
- Adressen koennen angelegt, bearbeitet, aktiviert und deaktiviert werden.
  Sie erscheinen als umrahmte Liste ueber die gesamte Breite; Bearbeiten und
  Anlegen zeigen das vorhandene Adressformular in einer eigenen Ansicht.
  Name, Anschrift und Kontaktdaten bleiben bei wenig Platz umbrechend.
  Der Aktivstatus wird im Bearbeitungsformular geaendert. Neue Adressen
  erhalten eine kollisionsgepruefte dezimale CRC32-ID aus dem Zeitstempel in
  Millisekunden und sind aktiv; Vorname, Nachname, Strasse, Hausnummer, PLZ, Ort
  und Laendercode sind im Formular als Pflichtfelder markiert. Telefon und
  E-Mail sind optional. CData prueft derzeit keine Pflichtfelder; direkte
  Anfragen koennen die Formularvalidierung umgehen.
- Aktive Adressen koennen beim Bearbeiten oder Anlegen per Checkbox als
  Standard-Rechnungsadresse ausgewaehlt werden; die aktuelle Auswahl bleibt
  bis zur Auswahl einer anderen aktiven Adresse bestehen.
  Ein bestehender Standard bleibt bei Deaktivierung erhalten. Vor dessen
  Loeschung muss bei vorhandener anderer aktiver Adresse ein anderer Standard
  gewaehlt werden; andernfalls wird der Verweis beim Loeschen entfernt.
- Loeschen wird nach Bestaetigung vorgemerkt und erst beim Speichern ausgefuehrt.
  Historische Rechnungs- und Lieferadressen bleiben unveraendert.
- Formulare uebertragen Adress- und Standardwerte direkt im `D`-Datenbaum;
  `R[ACTION]=save` kennzeichnet den Speichervorgang. Die Auswahl der
  Standard-Rechnungsadresse aendert `ACCOUNT.InvoiceAddressId` fuer kuenftige
  Checkouts; historische Bestellungen bleiben unveraendert.

Jeder User kann eigene benannte Wunschlisten innerhalb eines Accounts
anlegen. `account/memo` verwendet den in `Meine Übersicht` ausgewaehlten
Account und bietet keine eigene Accountauswahl. Das bestehende Feld
`MEMO.UserId` kennzeichnet den Eigentuemer.
Alle aktiven Mitglieder duerfen die Listen ihres Accounts einsehen. Bearbeiten
und Loeschen duerfen der Eigentuemer sowie der Account-Ersteller
(`ACCOUNT.UserId`), letzterer auch Listen ohne Eigentuemer und Listen ehemaliger
Mitglieder. Fuer jede Aktion werden aktiver Account und aktive Mitgliedschaft
geprueft. Ohne Anmeldung oder aktive Mitgliedschaft wird ein Hinweis angezeigt.

Beim Hinzufuegen aus der Artikelliste wird ohne eigene Liste `Memo1` angelegt,
bei genau einer eigenen Liste direkt hinzugefuegt und bei mehreren eine Auswahl
angeboten. Bereits enthaltene Artikel bleiben unveraendert. Listen lassen sich
anlegen, umbenennen und nach Bestaetigung loeschen; Artikel lassen sich
entfernen und ihre Mengen bearbeiten.
Die Listen werden als Tabs angezeigt. „Neue Liste“ legt unmittelbar eine
Liste mit diesem Standardnamen an; der bestehende Editor erlaubt das Umbenennen.
Die Artikel erscheinen tabellarisch mit Bild, Artikelnummer, Titel und
gewuenschter Menge. Artikelwerte stammen aus den Item-/Property-Attributen;
Varianten beruecksichtigen Vaterwerte und die bestehende Bildvererbung.
Mengen speichern und Artikel entfernen verwenden beschriftete Symbolaktionen.
Account- und Listen-IDs in Anfragen
ersetzen keine Rechtepruefung. Der fruehere ungepruefte globale `addMemo`-
Speicherpfad ist entfernt.

Listen bleiben an ihren Account gebunden, auch wenn derselbe User fuer
mehrere Firmen arbeitet. Artikelzuordnungen koennen eine gewuenschte Menge
enthalten. Eine spaetere Uebernahme in einen Warenkorb soll Artikel und Mengen
kopieren, nicht die Liste loeschen oder dauerhaft live verknuepfen.
Diese Uebernahme wird jetzt nicht umgesetzt.

## 6. Bestellungen

Die Produkttypuebersicht bietet keine Wunschlistenaktion an. Auf Artikeldetails
ist sie fuer angemeldete Benutzer unabhaengig von Bestand, Preis und Bestellregeln sichtbar, bei
Vaterartikeln mit Varianten also erst auf der ausgewaehlten Variante.
Beim Hinzufuegen werden aktive Artikel und gegebenenfalls aktive Vaterartikel
geprueft; Vaterartikel mit Varianten werden abgelehnt. Die bestehende Auswahl
zwischen eigenen Listen bleibt erhalten. Der Titel jedes Wunschlisteneintrags
verlinkt die eigene Artikel-/Varianten-URL, ohne URL per Artikel-ID auf die Detailseite.

Eine Bestellung gehoert zum Kundenaccount. `CreatedByUserId` dokumentiert
zusaetzlich die ausloesende Person, nicht den Kundenaccount.

Rechnungs- und Lieferadressen, Artikelbezeichnungen, Mengen, Preise und
Steuern werden zum Bestellzeitpunkt als historische Momentaufnahme
gespeichert. Spaetere Aenderungen an Usern, Accounts, Adressen oder Artikeln
duerfen bestehende Bestellungen nicht nachtraeglich umschreiben.
Das Entfernen einer Mitgliedschaft entfernt keine Bestellhistorie.

Die Bestelluebersicht zeigt Datum, Bestellnummer, historischen Gesamtbetrag
und aktuelle Artikelbilder. Der Nachkauf uebernimmt die bestellten Mengen
in den bestehenden Session-Warenkorb und verwendet dieselben Mengen- und
Verfuegbarkeitsregeln wie das Hinzufuegen auf der Artikelseite. Nicht mehr
verfuegbare oder nach diesen Regeln ungueltige Positionen werden ausgelassen.
Die Uebersicht meldet, ob mindestens ein Artikel uebernommen wurde.
Bestellstatus und Rechnungslink sind noch nicht umgesetzt.
Die Bestelldetails zeigen links Zahlungspositionen und Gesamtbetrag sowie
die Rechnungsadresse. Rechts erscheint jedes Paket mit Versandart,
Sendungsnummer, zugeordneten Artikelmengen und eigener Lieferadresse. Ohne Zuordnung werden
keine Artikel als Paketinhalt angenommen; Artikelbilder sind aktuelle Bilder.

Die Administration listet unter `admin__order.list` Bestellungen aller
Shop-Accounts mit Nummer, Datum, Kundenkonto, Bestellwert und Trackingnummern.
`admin__order.edit` oeffnet eine Bestellung eindeutig ueber AccountId und Id.
Rechnungsanschrift, Zahlungsart, Bestellnummer sowie Mengen und Preise der
Bestellpositionen sind dort bearbeitbar. Die vorhandene Admin-Berechtigung
bleibt erforderlich; diese Seiten verwenden keinen Workspace-AJAX-Ablauf.

Mehrere Pakete/Teillieferungen werden als eigene `ACCOUNT.ORDER.DELIVERY`
gefuehrt. Jede Lieferung hat eine eigene Anschrift, Versandart und
TrackingNumber. Weitere Lieferungen uebernehmen die Anschrift und Versandart
der beim Checkout angelegten Lieferung 0, aber keine Trackingnummer und
keine bereits zugeordneten Artikelmengen. „Weitere Lieferung anlegen“
speichert zugleich die bisher vorgenommenen Aenderungen.
`ORDER.ARTICLE` enthaelt weiterhin die bestellten Positionen;
`ORDER.DELIVERY.ARTICLE` referenziert dieselbe Positions-ID und speichert
unter Stock die Menge im jeweiligen Paket. Eine Paketmenge veraendert
nicht die bestellte Menge oder den Positionspreis. Alle Daten verwenden
das bereits vorhandene Pattern, ohne Migration oder Core-Aenderung.

## 7. Session-Warenkorb

Artikel und ausgewaehlte Varianten koennen auf der Artikeldetailseite mit
Mengenangabe in den bestehenden Session-Warenkorb gelegt werden. Er gilt fuer
Gaeste und angemeldete Benutzer; erneutes Hinzufuegen addiert die Mengen.
Im Warenkorb kann die Menge angepasst und eine Position per Papierkorb oder
durch Speichern der Menge null entfernt werden. Die SKU des gewaehlten Artikels
erscheint in der eigenen Spalte „Art.Nr.“ vor dessen Titel. Sie wird ausschliesslich
aus dem Artikel im Warenkorb gelesen, ohne Rueckgriff auf die Vaterartikel-SKU;
fehlt eine eigene SKU, bleibt die Zelle leer. Die ungenutzte Auswahlcheckbox samt Spalte entfaellt.
Bilder und Variantenwerte
verwenden die aktuellen Artikelattribute und deren Vererbung. Die Regeln werden serverseitig
auch fuer die Gesamtmenge der Position geprueft.

Voraussetzung sind ein allgemeiner Preis und mindestens ein `Inventory`-Eintrag
mit Typ `internal`. Deren Bestaende werden addiert; wenn mindestens einer
Nachbestellungen erlaubt, begrenzt der Bestand die Menge nicht. `OrderRules`
begrenzt die Menge pro Position durch Mindest-, Hoechst- und Schrittmenge.
Varianten erben Artikelwerte anhand der Item-ID. Ein Hauptartikel mit
Varianten wird nicht selbst in den Warenkorb gelegt.

Checkout-Schritt 1 speichert beim Weitergehen Rechnungsadresse, Lieferadresse
und deren Auswahl in der Session und laedt sie bei Rueckkehr erneut.
Beim Weitergehen werden die Anschriften ausserdem als aktive `ACCOUNT.ADDRESS`
im ausgewaehlten Account angemeldeter Benutzer gespeichert. Identische aktive Anschriften werden
wiederverwendet; Aenderungen erzeugen eine neue Anschrift, ohne vorhandene
Adressbucheintraege umzuschreiben. Die Rechnungsadresse wird als
`ACCOUNT.InvoiceAddressId` hinterlegt. Eine gespeicherte aktive Adresse laesst
sich in Schritt 1 als Rechnungs- oder Lieferanschrift uebernehmen.
Der Warenkorb verlinkt direkt Schritt 2, wenn InvoiceAddressId auf eine
vorhandene aktive Adresse dieses Accounts zeigt. Dabei wird diese Adresse
in die Session uebernommen und zunaechst auch als Lieferanschrift verwendet.
Der Rueckweg zu Schritt 1 bleibt verfuegbar. Account-Zugehoerigkeit und aktive
Mitgliedschaft werden vor jedem Lesen/Speichern geprueft; fremde Address-IDs
werden nicht angenommen. Adressdaten bleiben auf die bestehenden Patternfelder
beschraenkt; Company ist weiterhin kein ADDRESS-Feld.

Nicht angemeldete Kunden koennen den Checkout ohne die bisherige
Anmelde-/Account-Auswahl-Fehlermeldung beginnen. Die rechte Spalte von
Schritt 1 verwendet den vorhandenen Login-Bereich: Anmeldung ueber den
Core-Login mit Rueckkehr zur Anschrift oder zweimalige Passworteingabe fuer
ein neues Kundenkonto. Die E-Mail kommt aus der Rechnungsanschrift; weitere
Registrierungsfelder sind nicht erforderlich. Native Passwortfelder sind
dem Adressformular ueber dessen ID zugeordnet, ohne Core-/CData-Erweiterung.
Der Login bleibt ein separates Formular und erhaelt den Session-Warenkorb.

Bis zum Bestellabschluss bleiben neue Anschriften nur in der Session.
Ein Passwort wird ausschliesslich mit `PASSWORD_DEFAULT` gehasht in der
Session hinterlegt, an die aktuelle Bestell-ID gebunden und nicht an das
Template ausgegeben. Beim Rueckweg zu Schritt 1 duerfen beide Passwortfelder
leer bleiben, um den vorhandenen Hash beizubehalten. Unterschiedliche
Passwoerter und eine bereits belegte E-Mail verhindern die Registrierung;
auch inaktive Core-Benutzer belegen ihre E-Mail. Die E-Mail-Pruefung erfolgt
ohne Beachtung der Gross-/Kleinschreibung erneut beim Abschluss.

Erst nach erfolgreicher Pruefung von Warenkorb, Preisen, Versand-/Zahlungsart,
Bestellkontext und rechtlichen Bestaetigungen wird der aktive Core-USER mit
der normalen Gruppe `user` angelegt und angemeldet. Der bestehende
Account-Mechanismus erzeugt dessen eigenen Shop-ACCOUNT samt aktiver
Mitgliedschaft. Rechnungs-/Lieferanschriften und InvoiceAddressId werden
zusammen mit der Bestellung im Shop gespeichert; Zugangsdaten gehoeren
ausschliesslich zum Core-USER, nicht zum Shop-Account. Nach Abschluss wird
der vorgemerkte Registrierungshash aus der Session entfernt. Ein Wechsel zu
einer anderen Bestellung oder eine Anmeldung verwirft die Vormerkung ebenfalls.
Ein bereits angemeldeter Benutzer ohne verfuegbaren aktiven Account bleibt
gesperrt; deaktivierte Accounts/Mitgliedschaften werden nicht umgangen.

Schritt 2 bietet aktive Versand- und Zahlungsarten an und merkt die Auswahl in
der Session. Jeder `ShippingMethode`-Item ist eine eigene Versandoption;
`BasisPrice` faellt genau einmal je Bestellung an. Warenkorb, Schritt 2 und
Bestellabschluss verwenden dieselbe Packpruefung mit `dvdoug/boxpacker` v4
(PHP mindestens 8.2). Jede Versandoption wird separat geprueft; der gesamte
Warenkorb muss in genau ein Paket passen. Die Paketdaten stammen aus dem
ersten Item von `PackageDimensions` und `PackageWeight`, mit bestehender
Variantenvererbung nach Item-ID. `Length`, `Width` und `Height` werden jeweils
mit `LengthUnit`, `WidthUnit` bzw. `HeightUnit` in mm umgerechnet (mm/cm/dm);
`PackageWeight.Value` wird anhand von `Unit` in Gramm umgerechnet (g/kg).
Artikelmasse und Artikelgewicht sind kein Ersatz fuer fehlende Paketdaten.
BoxPacker verwendet ganze Millimeter/Gramm; Artikelwerte werden aufgerundet,
Versandgrenzen abgerundet. Es werden nur positive, gueltige Paketdaten und
ganze Packstueckmengen verarbeitet; Artikel duerfen frei gedreht werden.
`MaxLength`, `MaxWidth`, `MaxHeight` gelten vorerst als nutzbare Innenmasse;
Verpackungsgewicht und Wandstaerke werden nicht zusaetzlich angesetzt.
`MaxWeight` begrenzt das Gesamtgewicht. Optionales positives `MaxGirth`
begrenzt die umschliessenden Masse der gefundenen Packung: laengste Seite plus
zweimal die beiden anderen Seiten. Negative oder ungueltige Versandgrenzen
werden nicht ignoriert; die betreffende Methode wird nicht angeboten.
Bei fehlenden Paketdaten oder keiner passenden Option erscheint
„Versandarten nicht waehlbar“, statt ungepruefte Optionen anzubieten.
Die Packung ist heuristisch und garantiert keine mathematisch optimale Loesung.
Es gibt keine Aufteilung in mehrere Pakete und keine Kostenmultiplikation.
`OrderLimit.MinCart` und `MaxCart` begrenzen den Artikelwert ohne Versand;
auch sprachabhaengige Property-Werte werden gelesen.

Schritt 3 zeigt Adressen, aktuelle Artikelpreise, Mengen, SKU, Varianten,
Versandposition und Gesamtsumme. Ohne separate Lieferanschrift wird die
Rechnungsanschrift verwendet. Beim Abschluss werden Artikelverfuegbarkeit,
Inventory/OrderRules, Methoden und aktive Account-Mitgliedschaft erneut
geprueft. Aenderungen an Account, Warenkorb oder geprueften Preisen erfordern
eine erneute Bestellpruefung. Die bestehenden drei rechtlichen Bestaetigungen
bleiben erforderlich; ihre bislang nicht konfigurierten Zielseiten bleiben offen.
Der Abschluss erfolgt per POST; bestehende Bestell-IDs werden nicht ueberschrieben.
Er speichert eine Momentaufnahme der Artikelpositionen und Anschriften im
ausgewaehlten Account sowie Versandkosten als zusaetzliche Position mit Menge 1.
Nach erfolgreichem Speichern wird der Session-Warenkorb entfernt und per Redirect
auf die Bestaetigung gewechselt. Bestellliste und Details verwenden gespeicherte
Positionspreise und berechnen Summen je Bestellung einschliesslich Versand.
Das bestehende ORDER-Pattern enthaelt kein Company-Feld; Firmenname,
CreatedByUserId und Steueraufteilung sind noch nicht als Bestell-Snapshot umgesetzt.
Es erfolgt keine E-Mail, Zahlungsausfuehrung oder Bestandsreservierung/-abbuchung.
In der lokalen Entwicklungsumgebung ist BoxPacker isoliert unter dem Shop-vendor
installiert, weil die vom Shop benoetigte Core-Version noch nicht veroeffentlicht
ist. Bei regulaerer Composer-Installation wird der gemeinsame Autoloader
verwendet; der lokale Shop-Autoloader ist nur bei fehlender Paketklasse notwendig.

## 8. Ausdruecklich zurueckgestellt

- Individuelle User-Rechte und Rollen innerhalb eines Accounts.
- Private beziehungsweise differenziert freigegebene Sichtbarkeit von Merklisten.
- Basket-Pattern und gemeinsame Warenkoerbe.
- Warenkorb-Synchronisierung und Parallelbearbeitung gemeinsamer Warenkoerbe.
- Zahlungsabwicklung, E-Mail-Versand, Verpackungsgewicht/-innenmasse und Bestandsreservierung.

Der langfristige Wunsch eines gemeinsam befuellten und spaeter gemeinsam
bestellten Warenkorbs bleibt festgehalten. Dafuer werden jetzt aber keine
Basket-Felder, Positionsstrukturen oder Sperr-/Versionsmechanismen eingefuehrt.
Der oben beschriebene Session-Warenkorb ist kein gemeinsamer Account-Warenkorb.

## 9. Spaetere Umsetzung und Pruefung

Vor der Implementierung bestehende Account-Verwendungen, Session-Felder
und Datenbankinhalte pruefen und eine erforderliche Migration gesondert planen.
Insbesondere den bisher aus dem Core stammenden Account-Begriff nicht
ungeprueft mit dem neuen Shop-Account gleichsetzen.

Mindestens pruefen:

- Ein Core-User kann zwei Shop-Accounts ohne zweiten Login verwenden.
- Mehrere User koennen demselben Account zugeordnet sein.
- Ein User ohne aktive Zuordnung kann nicht auf einen fremden Account zugreifen.
- Alle aktiven Mitglieder koennen Merklisten sehen; Eigentum und
  Account-Ersteller bestimmen deren Bearbeitung.
- Account-Wechsel trennt Adressen, Merklisten und Bestellungen zuverlaessig.
- Persoenliche Login-Daten bleiben ausschliesslich im Core.
- Bestellhistorie bleibt bei Aenderungen an Stammdaten oder Mitgliedschaften erhalten.
- Bestehende Daten werden nur durch eine ausdrueckliche Migration veraendert.
