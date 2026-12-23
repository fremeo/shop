# Plan: Shop-Kategoriebaum und Attributvererbung

Hinweis: Die bisherige Kategoriestruktur wird als Produkttyp-Hierarchie unter
`PRODUCT_TYPE` gefuehrt; Artikel verwenden `ProductTypeId`. Die nachfolgenden
historischen Begriffe Kategorie und Kategoriebaum bezeichnen diese Produkttypen.
Eine Ausgabe des Baums in der Frontend-Navigation ist nicht mehr vorgesehen.

## Ziel und Abgrenzung

Eine kompakte Kategorieverwaltung mit Ordnerbaum nach den Screenshots,
Kategorieeinstellungen und vererbten Attributen im Shop planen. Der Baum
liegt links, rechts steht eine nach Kategorie filterbare Artikelliste.
Auf breiten Ansichten bleibt der Baum beim Scrollen der Artikelliste sichtbar;
bei Platzmangel scrollt seine Box unabhaengig von der Artikelliste.
Der Nutzer hat einen allgemeinen, wiederverwendbaren Tree und ein separates
Kontextmenue in `fremeo/core` ausdruecklich beauftragt. Der Tree liegt in
`system/template/include/tree.tpl` und wird am Ende von `input.tpl`
eingebunden; das Kontextmenue ist auch ausserhalb des Trees verwendbar.

Beim Laden zeigt die Artikelliste alle Hauptartikel einschliesslich Artikeln
ohne Kategorie. Eine Kategorie filtert auf direkt zugeordnete Hauptartikel;
„Alle Artikel“ hebt den Filter auf. Varianten bleiben wie in der bisherigen
Artikelliste ausgeschlossen. Hauptartikel lassen sich per Drag-and-drop auf
bestehende oder neue Kategorieentwuerfe zuordnen und gemeinsam speichern;
die Artikelsuche bleibt zurueckgestellt. Die Artikelmaske wertet die
Attributvererbung anhand der vorhandenen `ProductTypeId` aus.

## Kategorien und Navigation

- `main` ist eine geschuetzte Hauptkategorie. Weitere Wurzelkategorien auf
  derselben Ebene sind zulaessig; neue Hauptkategorien koennen ohne ParentId
  angelegt und Kategorien auf die Hauptebene verschoben werden. Die Migration legt `main` mit
  `Active = 1`, ID `main` und deutschem Titel `Main` an, falls nicht bereits
  vorhanden. Vorhandenes `main` nicht ueberschreiben. `main` darf nicht
  geloescht, verschoben oder deaktiviert, aber umbenannt werden.
- Beliebig tiefe Unterkategorien anlegen, auswaehlen, umbenennen,
  aktivieren/deaktivieren, per Menue oder Drag-and-drop verschieben und
  nach Bestaetigung loeschen. Verschieben aendert die Elternzuordnung,
  nicht die Reihenfolge. Fehlende Eltern, Selbstreferenzen und Zyklen
  serverseitig verhindern.
- Ausschliesslich Blattkategorien ohne direkt zugeordnete Artikel koennen
  geloescht werden. `main` ist unabhaengig davon geschuetzt. Die Pruefung
  erfolgt auch serverseitig gegen den Bestand und vorgemerkte Artikelzuordnungen;
  Varianten mit eigener Kategorie bleiben beim Loeschschutz beruecksichtigt.
- Geschwister im Browser anhand des aktuell angezeigten, sprachabhaengigen
  Namens sortieren; bei fehlendem Titel nach der angezeigten Ersatzbeschriftung.
  Kein Sortierfeld und keine gespeicherte manuelle Reihenfolge einfuehren.
- Ordner haben ein allgemeines Kontextmenue mit Oeffnen, Unterkategorie anlegen,
  Umbenennen, Verschieben, Loeschen und Einstellungen; fuer geschuetzte
  Aktionen an `main` keine entsprechende Ausfuehrung zulassen. Es oeffnet
  per Rechtsklick auf den Ordner oder ueber dessen Menue-Button. Ein Klick
  waehlt die Kategorie, die Einstellungen oeffnen ueber das Menue.
  Inaktive Kategorien bleiben sichtbar und bearbeitbar.
- Baum- und Einstellungsaktionen aendern zunaechst nur einen lokalen Entwurf.
  Im Dialog uebernehmen/OK uebernimmt in den Entwurf; Abbrechen verwirft
  die betreffenden nicht uebernommenen Aenderungen. Das Seitenformular
  speichert oder verwirft die gesammelten Aenderungen. Beim Wechsel der
  Kategorie duerfen Entwuerfe nicht unbemerkt verloren gehen.

## Attribute, Properties und Vererbung

- In den Kategorieeinstellungen aktive Pool-Attribute direkt zuordnen und
  eigene Zuordnungen entfernen. Inaktive Pool-Attribute stehen nicht fuer neue
  Zuordnungen zur Auswahl; vorhandene Zuordnungen bleiben unveraendert.
  Pro Kategorie direkte und geerbte Attribute samt Properties anzeigen,
  einschliesslich Herkunft, Aktivstatus und inaktiver Zuordnungen. Eine
  rein geerbte Zuordnung laesst sich nicht in der Unterkategorie entfernen.
- Unterkategorien duerfen am geerbten Attribut lokale Einstellungen
  speichern. Dies ist ein Override und keine zweite sichtbare Zuordnung:
  Ein Attribut erscheint hoechstens einmal in der effektiven Liste.
  `Active` ist kategoriebezogen ueberschreibbar; der naechste gesetzte Wert
  gilt, einschliesslich Reaktivierung in einer tieferen Kategorie.
  `Required` fuer Properties nach derselben Naechste-Wert-Regel bearbeiten.
- Der Kategorie-Attributdatensatz verwendet die Pool-Attribut-ID. Werden
  Einstellungen in einer Unterkategorie gespeichert, besteht dort derselbe
  Attributdatensatz als lokaler Override. Wird die Zuordnung im Vorfahren
  entfernt, bleibt dieser Datensatz erhalten und wird dort als direkte
  Zuordnung sichtbar; Pool-Attribute und Artikelwerte bleiben unveraendert.
  Auch bei Verschiebung unter einen Vorfahren mit demselben Attribut lokale
  Datensaetze erhalten und als Overrides betrachten, nicht verschieben
  verweigern oder Daten loeschen.
- Einzelne lokale `Active`-, `Required`-, Standardwert- und Auswahlwert-
  Einstellungen lassen sich zuruecksetzen. Ein leerer Standardwert entfernt
  den lokalen Override und erbt wieder. Besteht nach vollstaendigem
  Zuruecksetzen keine lokale Einstellung mehr, einen rein lokalen Override
  entfernen; eine bestehende eigenstaendige Zuordnung ohne Vorfahren nicht
  versehentlich loeschen.
- Standardwerte nur fuer Properties: Bei Nicht-Auswahltypen einen JSON-Skalar
  in `PROPERTY.Enum` speichern, bei `I18n` sprachabhaengig in
  `PROPERTY.LANGUAGE.D[Sprache].Enum`, sonst sprachunabhaengig. Der naechste
  gesetzte Wert ueberschreibt den Wert der Vorfahren. Fuer einfache
  Attribute ohne Properties keine neue Standardwertpflege einfuehren.
- Bei Properties mit `select`, `radio` oder `multiselect` enthaelt `Enum`
  Auswahlwerte statt eines separat markierten Standardwerts. Bestehende
  skalare JSON-Listen und das bisherige Format beibehalten, keine neue
  Schluessel-/Label-Objektstruktur. Auswahlwerte aus dem Pool und den
  Kategorieebenen zusammenfuehren: tiefste Kategorie zuerst, dann weitere
  Vorfahren bis `main`, dann Pool. Gleiche Werte/Schluessel einmal anzeigen,
  mit Vorrang der tieferen Ebene. Je Ebene fuer die gewuenschte Sprache
  deren Enum verwenden, sonst das allgemeine Enum. Lokale Ergaenzungen
  koennen einzeln zurueckgesetzt werden; geerbte Auswahlwerte nicht
  veraendern. Einfache Select-Attribute ohne Property hier nicht erweitern.
- Die Kategorieverwaltung bietet weiterhin nur die bisher implementierten
  Property-Einstellungen an. Die Artikelmaske wertet vorhandene Overrides
  einschliesslich `FieldType`, `I18n`, `EnumState` und Enum aus.

## Technischer Ansatz und Aufgaben

1. **Umsetzungsstand.** Der allgemeine Tree und das Kontextmenue sowie das
   PRODUCT_TYPE-Pattern und die Migration fuer `main` sind vorbereitet.
   Die verlinkte Seite zeigt den Baum und verwaltet Kategorieentwuerfe fuer
   Anlage, Umbenennung, Aktivstatus, Verschieben und Loeschen. Sie prueft
   serverseitig den Schutz der Wurzel, die Elternhierarchie und
   Artikelreferenzen beim Loeschen. Der Einstellungsdialog ermoeglicht
   direkte Attributzuordnungen und deren Entfernung, zeigt geerbte Attribute
   und bietet lokale Aktivstatus-Overrides mit Ruecksetzen. Properties
   werden mit vererbtem und lokal ueberschreibbarem Pflichtstatus angezeigt.
   Standard- und Auswahlwerte der Properties sind noch offen. Rechts zeigt
   die Seite Hauptartikel und filtert sie anhand ihrer vorhandenen ProductTypeId;
   Hauptartikel lassen sich per Drag-and-drop in bestehende und neue Kategorien
   verschieben; die Zuordnung wird erst beim Seiten-Speichern dauerhaft.
   Die Artikelmaske wertet bestehende Kategorie- und Vorfahren-Overrides aus.
2. **Allgemeiner Tree und Kontextmenue im Core.** Den Tree in
   `system/template/include/tree.tpl` implementieren und am Ende von
   `system/template/include/input.tpl` einbinden, damit er mit den
   gemeinsamen Eingabefunktionen verfuegbar ist. Daten und Optionen liefert
   der Aufrufer; Auf-/Zuklappen, Auswahl, Drag-and-drop und Aktionsereignisse
   sind ohne Shop-Sonderlogik nutzbar. Speichern, Hierarchieregeln und Rechte
   bleiben beim aufrufenden Modul.

   Das Ordner-Popup als eigenstaendiges, allgemein benanntes Kontextmenue
   implementieren, z.B. `contextmenu.tpl`, und unabhaengig vom Tree auch auf
   anderen Elementen nutzbar machen. Aufrufende Seiten bestimmen Eintraege
   und Aktionen; Oeffnen per Rechtsklick oder optional ueber einen Button.
   Tree und Kontextmenue kompakt im Windows-11-Stil, themefaehig und ohne
   Shop-spezifische Inhalte gestalten. Tastaturbedienung, Fokus, Escape,
   Schliessen beim Klick ausserhalb, Positionierung am Bildschirmrand,
   Escaping und mehrere unabhaengige Instanzen beruecksichtigen.

   Das vorhandene `wp.contextmenu` in Core- und Frontend-Theme vor der
   Umsetzung auf Wiederverwendung und bestehende Nutzer pruefen; seine API
   nicht ungefragt brechen oder ueberschreiben. Die Smarty-Einbindung der
   Templatefunktionen auch bei mehrmaligem Laden und direkter Verwendung
   ausserhalb des Trees pruefen. Bestehende Eingabetypen unveraendert lassen.
   Core-Tests, Core-`CHANGELOG` und zutreffende Dokumentation pflegen.
3. **Shop-Pattern und Migration.** Das vorhandene `PRODUCT_TYPE`-Pattern in
   `system/default/default.pattern.php` CData-konform korrigieren:
   `LANGUAGE` und `ATTRIBUTE` unter `PRODUCT_TYPE.D` einordnen und den inzwischen
   vorhandenen `ATTRIBUTE.D.PROPERTY`-Zweig samt Feldern erhalten. `Enum`
   und sprachabhaengiges `Enum` fuer die vereinbarten Werte verwenden;
   keine unnoetigen Felder, kein `Sort` und keine Breadcrumb-Befuellung.
   Migration fuer `main` fuer neue und bestehende Installationen bereitstellen
   und Bestandsdaten nicht ungefragt ueberschreiben.
4. **Shop-Seite.** Navigation um
   `?R[Page]=admin__categorie.list&R[ModuleId]=fremeo/shop` ergaenzen.
   Neue Seite und Template laden Kategorien, deren Sprach- und
   Attribut-/Property-Unterdaten, Pool-Definitionen und Artikel; Artikel
   auch fuer den notwendigen Loeschschutz pruefen. Den allgemeinen Core-Tree
   verwenden, Fachlogik und Speicherung ausschliesslich im Shop halten.
   Kategorieeinstellungen im kompakten gemeinsamen Admin-Dialog umsetzen.
5. **Sicherheit und Oberflaeche.** Pattern-Teilbaeume direkt mit CData
   speichern, erforderliche fachliche Bestandspruefungen durchfuehren,
   verwendete Filter aus `$F` entfernen und Redirect-Requests beenden.
   `input.tpl` fuer Eingaben und vollstaendig serverseitig registrierte
   dynamische Feldnamen verwenden; Security-Hashung nicht durch Anhaengen
    lesbarer Pfade umgehen. Neue IDs standardmaessig als Timestamp-CRC32 mit
    Kollisionspruefung erzeugen; beim Anlegen darf optional eine freie ID aus
    Buchstaben, Ziffern, Unterstrich und Bindestrich angegeben werden.
   Den Admin-Baum und Dialog minimalistisch und fein wie Windows 11 gestalten:
   kompakte Zeilen und Eingaben, gut lesbar, themefaehig, responsiv,
   keine unnoetige horizontale Scrollbar. Bestehende Berechtigungen,
   deutsche Sprachvariablen und die feste untere Aktionsleiste erhalten.
6. **Versionen und Dokumentation.** Neue Core-Funktion im Core-Changelog
   unter der naechsten Version nach dem letzten GitHub-Tag aufnehmen und
   im Shop-`composer.json` die passende Core-Mindestversion anheben;
   passende Lock-Dateien und Release-Reihenfolge beachten. Shop-Changelog
   und `docs/Konzept_Shop.md` bei der Umsetzung pflegen und geplante von
   implementierter Artikelintegration trennen. Keine CData-Erweiterung
   ohne weitere ausdrueckliche Zustimmung.
7. **Gezielte Verifikation.** Core-Tests und Browserpruefung fuer Tree und
   eigenstaendiges Kontextmenue: Einbindung ueber `input.tpl`, Verwendung
   ausserhalb des Trees, Rechtsklick und optionaler Button, mehrere
   Instanzen, Tastatur, Fokus, Schliessen, Positionierung, Sortierung,
   Drag-and-drop und unveraenderte bestehende Eingabetypen und Menues.
   Shop-Integrationstests mit echter
   CData und temporaerer Datenbank fuer Migration, Root-Schutz,
   mehrstufiges Anlegen und Verschieben, Zyklen und Loeschschutz bei
   Unterkategorien und Artikeln, Entwurf/Speichern/Abbrechen, direkte und
   geerbte Zuordnungen, Reaktivierung und Required-Overrides,
   Enum-JSON-Skalare, Pool-/Kategorie-Auswahlwerte, Sprachen, Duplikate,
   Zuruecksetzen und Erhalt/Umdeutung von Overrides beim Entfernen und
   Verschieben. Sicherheitspruefung mit aktiver Feldnamen-Hashung,
   Smarty-Rendering, PHP-Lint und gezielte PHPUnit-Tests. Browseransicht
   bei mehreren Desktopbreiten und mit vertikaler Scrollleiste pruefen.

## Hinweise

- Der bisherige Shop-Plan verbietet doppelte Zuordnungen entlang der
  Hierarchie und sieht keine Core-Erweiterung vor. Beides wird durch die
  inzwischen ausdruecklich vereinbarten lokalen Overrides und die
  allgemeine Core-Tree-Komponente ersetzt.
- Im Shop und im Core bestehen uncommittete Aenderungen, auch an Pattern,
  Konzept, Changelogs und `input.tpl`. Sie erhalten und vor Umsetzung
  erneut pruefen.
- CLI-PHP ist nicht im PATH; `C:\xampp\php\php.exe` und der Core-PHPUnit-
  Runner sind vorhanden. Ausfuehrbarkeit bei Umsetzung pruefen.
