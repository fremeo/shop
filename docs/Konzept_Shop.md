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

## Kategorien: Vorbereitungsstand

Das Shop-Pattern definiert `CATEGORY` mit sprachabhaengigen Titeln und
Attribut-/Property-Unterdaten in der CData-typischen `D`-Ebene. Eine
Migration legt die Wurzel `main` mit deutschem Titel `Main` und Aktivstatus
an, sofern diese ID noch nicht existiert; vorhandene Daten bleiben erhalten.
`down()` entfernt `main` samt ihren Sprach- und Attribut-Unterdaten auch dann,
wenn `main` vor der Migration bereits bestand. Unterkategorien und Artikel
werden nicht geloescht und koennen danach auf eine fehlende Wurzel verweisen.
Die verlinkte Kategorieverwaltung zeigt den gemeinsamen Baum und verwaltet
Anlage, Umbenennung, Aktivstatus, Verschieben und Loeschen als lokale
Entwuerfe bis zum Speichern. Neue Kategorien erhalten Timestamp-CRC32-IDs;
vollstaendige Feldnamen werden serverseitig registriert. Die Seite prueft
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
Entwuerfe. Die Admin-Kategorieverwaltung verwendet wieder ihre eigene
Speichern-/Abbrechen-Leiste und den regulaeren Seitenaufruf. Auch beim
Loeschen einer noch nicht gespeicherten Kategorie wird ein registrierter
Loeschmarker gesendet. Eine Workspace-Fassung wird spaeter geplant.
Rechts werden beim Laden alle Hauptartikel einschliesslich der
Artikel ohne Kategorie angezeigt; die Kategorieauswahl filtert auf direkt
zugeordnete Hauptartikel. Der Titel stammt aus der Property `Title` des
ersten Items im Attribut `Title` (Sprache DE). „Alle Artikel“ entfernt den Filter. Varianten und
die Zuordnung von Artikeln in der Kategorieverwaltung bleiben zurueckgestellt.
Die Artikelmaske wertet Kategorieattribute aus. Standard- und Auswahlwerte der Properties
sind ebenfalls noch nicht umgesetzt. Die abgestimmte Planung steht in
[Admin_Kategorie_Plan.md](Admin_Kategorie_Plan.md).
Die Idee fuer ein Artikelfenster aus der Kategorieverwaltung ist in
[Konzept_Artikelfenster.md](Konzept_Artikelfenster.md) festgehalten; Aufbau
und Berechtigungen sind noch zu klaeren.

## Attribute im Admin

Die Seite `admin__attribute.list` pflegt den Attribut-Pool mit Suche und einem
verschiebbaren Fenster fuer ATTRIBUTE und PROPERTYs. Uebernehmen speichert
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
`collection` werden nicht mehr verwendet.
Neue Attribut- und PROPERTY-IDs koennen bei der Anlage selbst angegeben werden;
bleiben sie leer, werden sie im Browser als CRC32 aus einem Timestamp erzeugt.
Bereits vorhandene IDs sind nicht aenderbar; doppelte IDs werden gegen den
angezeigten Bestand und lokale Entwuerfe geprueft. Gleichzeitig in anderen
Sitzungen angelegte IDs sind dabei nicht bekannt.
Loeschen entfernt das Pool-Objekt, nicht Kategoriezuordnungen oder Artikelwerte.
Ein Attribut darf ohne PROPERTY bestehen. Die dynamische Attributpflege sendet
vollstaendige `D[...]`-Pfade und setzt derzeit deaktivierte Feldnamen-Security
voraus; das Anhaengen von Unterpfaden an einen registrierten SD-Praefix entfaellt.
`ATTRIBUTE_SET` und die zugehoerige Altverwaltung gelten als veraltet; Daten
werden weder automatisch migriert noch geloescht.

## Artikelbearbeitung: Items, Properties und Varianten

`admin__article.edit` verwendet `CategoryId`: Zugeordnete Attribute und ihre
Einstellungen werden vom Pool ueber die Kategorievorfahren bis zur konkreten
Kategorie vererbt. Naeher gesetzte Werte wie `Active`, `Required`, `I18n`,
`FieldType` und Item-Grenzen haben Vorrang. Ohne Kategorie zeigt die Maske
aktive Poolattribute; Varianten ohne eigene Kategorie erben die des Vaters.
Fuer die Attributreihenfolge gilt der naechste gesetzte `Sort`-Wert der
Kategoriehierarchie, sonst der Wert aus dem Attributpool. Fehlende Werte
stehen nach gesetzten Zahlen; bei gleichem oder fehlendem Wert entscheidet
der deutsche Titel, ersatzweise die ID.
Auswahlwerte werden pro Kategorieebene gemaess `EnumState` verarbeitet,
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
Item-Eintraege selbst bleiben unsortierbar. Das Frontend bleibt unveraendert.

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

Zunaechst duerfen alle aktiv zugeordneten User saemtliche fuer Kunden
vorgesehenen Funktionen innerhalb des ausgewaehlten Accounts verwenden.
Es gibt vorerst keine individuellen Mitgliedsrechte, Rollen oder Felder wie
`ManageUsers`, `EditBasket` oder `PlaceOrder`.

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
bestehender Session-Felder. Bei mehreren zugeordneten Accounts muss ein Wechsel
des Account-Kontexts moeglich sein. Account-bezogene Daten duerfen beim Wechsel
nicht zwischen Firmen vermischt werden.

Wie neue Mitglieder eingeladen und Zuordnungen bestaetigt werden, ist noch
festzulegen. Die Kenntnis einer E-Mail-Adresse allein darf keine fremde
Identitaet uebernehmen oder einen bestehenden User ungeprueft zuordnen.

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
- Alle Benutzerzuordnungen werden mit Core-User-ID, Name und E-Mail aufgelistet.
  Ein gesonderter Status zeigt, ob der Core-User aktiv, inaktiv oder nicht
  mehr vorhanden ist. Ausser Name, E-Mail und Aktivstatus werden keine
  Core-User-Attribute, insbesondere keine Passwortfelder, ans Template weitergegeben.
- Der Aktiv-Haken je Zuordnung aendert ausschliesslich deren
  `ACCOUNT.D[AccountId].USER.D[CoreUserId].Active`. Deaktivieren oder erneutes
  Aktivieren aendert weder den Core-User noch seine Mitgliedschaft in anderen
  Accounts. Eine aktive Zuordnung ersetzt keine erforderliche aktive
  Core-Anmeldung.
- Speichern erfolgt ausschliesslich per POST. Es werden nur vorhandene
  Adressen und Zuordnungen dieses Accounts akzeptiert, keine Neuanlage,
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

Anlegen von Accounts, Adressen oder Benutzerzuordnungen sowie Bearbeiten
persoenlicher Core-User-Daten bleiben ausserhalb dieser Seite.
Individuelle Mitgliedsrechte und Basket werden weiterhin nicht umgesetzt.

## 5. Adressen und Merklisten

Adressen gehoeren zum jeweiligen Account. Mehrere Rechnungs- und
Lieferadressen sind moeglich; deren konkrete Kennzeichnung wird bei der
spaeteren Umsetzung festgelegt.

### Umsetzungsstand: Frontend-Adressverwaltung

- `account__address` verwaltet Adressen des aktiven Shop-Accounts nur fuer
  angemeldete User mit aktiver Shop-Mitgliedschaft. Fehlende Accounts und
  Zuordnungen werden nicht automatisch angelegt.
- Adressen koennen angelegt, bearbeitet, aktiviert und deaktiviert werden.
  Der Aktivstatus wird per Checkbox und Speichern geaendert. Neue Adressen
  erhalten eine kollisionsgepruefte dezimale CRC32-ID aus dem Zeitstempel in
  Millisekunden und sind aktiv; Vorname, Nachname, Strasse, Hausnummer, PLZ, Ort
  und Laendercode sind im Formular als Pflichtfelder markiert. Telefon und
  E-Mail sind optional. CData prueft derzeit keine Pflichtfelder; direkte
  Anfragen koennen die Formularvalidierung umgehen.
- Aktive Adressen koennen als Standard-Rechnungsadresse ausgewaehlt werden.
  Ein bestehender Standard bleibt bei Deaktivierung erhalten. Vor dessen
  Loeschung muss bei vorhandener anderer aktiver Adresse ein anderer Standard
  gewaehlt werden; andernfalls wird der Verweis beim Loeschen entfernt.
- Loeschen wird nach Bestaetigung vorgemerkt und erst beim Speichern ausgefuehrt.
  Historische Rechnungs- und Lieferadressen bleiben unveraendert.
- Formulare uebertragen Adress- und Standardwerte direkt im `D`-Datenbaum;
  `R[Action]=save` kennzeichnet den Speichervorgang.
- Die Auswahl von Rechnungs- und Lieferadressen bei Bestellungen ist weiterhin
  nicht Bestandteil dieser Umsetzung.

Jeder User kann eigene benannte Memo-/Wunschlisten innerhalb eines Accounts
anlegen. `OwnerUserId` kennzeichnet den Ersteller beziehungsweise Eigentuemer;
dieses Feld fuehrt vorerst keine private Sichtbarkeit oder Bearbeitungssperre
ein. Gemaess aktuellem Berechtigungsmodell duerfen alle zugeordneten User
auch diese Listen innerhalb ihres Accounts verwenden und bearbeiten.
Ein zusaetzliches `Shared`-Feld oder private Listenrechte werden vorerst
nicht vorgesehen.

Listen bleiben an ihren Account gebunden, auch wenn derselbe User fuer
mehrere Firmen arbeitet. Artikelzuordnungen koennen eine gewuenschte Menge
enthalten. Eine spaetere Uebernahme in einen Warenkorb soll Artikel und Mengen
kopieren, nicht die Liste loeschen oder dauerhaft live verknuepfen.
Diese Uebernahme wird jetzt nicht umgesetzt.

## 6. Bestellungen

Eine Bestellung gehoert zum Kundenaccount. `CreatedByUserId` dokumentiert
zusaetzlich die ausloesende Person, nicht den Kundenaccount.

Rechnungs- und Lieferadressen, Artikelbezeichnungen, Mengen, Preise und
Steuern werden zum Bestellzeitpunkt als historische Momentaufnahme
gespeichert. Spaetere Aenderungen an Usern, Accounts, Adressen oder Artikeln
duerfen bestehende Bestellungen nicht nachtraeglich umschreiben.
Das Entfernen einer Mitgliedschaft entfernt keine Bestellhistorie.

## 7. Ausdruecklich zurueckgestellt

- Individuelle User-Rechte und Rollen innerhalb eines Accounts.
- Private beziehungsweise differenziert freigegebene Merklisten.
- Basket-Pattern, gemeinsame Warenkoerbe und deren technische Umsetzung.
- Warenkorb-Synchronisierung, Parallelbearbeitung und Checkout-Anbindung.

Der langfristige Wunsch eines gemeinsam befuellten und spaeter gemeinsam
bestellten Warenkorbs bleibt festgehalten. Dafuer werden jetzt aber keine
Basket-Felder, Positionsstrukturen oder Sperr-/Versionsmechanismen eingefuehrt.
Vorhandener Warenkorbcode wird durch diese Dokumentation nicht veraendert.

## 8. Spaetere Umsetzung und Pruefung

Vor der Implementierung bestehende Account-Verwendungen, Session-Felder
und Datenbankinhalte pruefen und eine erforderliche Migration gesondert planen.
Insbesondere den bisher aus dem Core stammenden Account-Begriff nicht
ungeprueft mit dem neuen Shop-Account gleichsetzen.

Mindestens pruefen:

- Ein Core-User kann zwei Shop-Accounts ohne zweiten Login verwenden.
- Mehrere User koennen demselben Account zugeordnet sein.
- Ein User ohne aktive Zuordnung kann nicht auf einen fremden Account zugreifen.
- Alle aktiven Mitglieder haben vorerst dieselben Account-Befugnisse.
- Account-Wechsel trennt Adressen, Merklisten und Bestellungen zuverlaessig.
- Persoenliche Login-Daten bleiben ausschliesslich im Core.
- Bestellhistorie bleibt bei Aenderungen an Stammdaten oder Mitgliedschaften erhalten.
- Bestehende Daten werden nur durch eine ausdrueckliche Migration veraendert.
