# Plan: Shop-Navigation (NAVIGATION_NODE)

## Ziel und Abgrenzung

Backend-Seite `admin__navigation` im Shop zur Pflege eines Navigationsbaums
(`NAVIGATION_NODE`), Zuordnung mehrerer `PRODUCT_TYPE` per Drag-and-drop,
automatische SEO-Links mit gespeichertem Standardfilter und Ausgabe im
Frontend ueber den Block `navigation_main_before`. Core und CData werden
nicht geaendert.

## Entscheidungen

- Keine feste Wurzel: Knoten mit leerer `ParentId` sind Hauptmenuepunkte.
- Geschwister werden aufsteigend nach `NAVIGATION_NODE.Sort`, bei gleichem oder fehlendem Wert nach Titel sortiert.
- Navigationspunkte lassen sich per Drag-and-drop innerhalb ihrer Ebene neu sortieren; beim Verschieben werden betroffene Geschwister mit aufsteigenden Sort-Werten neu nummeriert.
- Eine Produkttyp-Zuordnung umfasst den gesamten Produkttyp-Unterzweig.
- Vererbung nach oben: Der Filter eines Knotens umfasst die eigenen
  Produkttypen und die aller Unterknoten, jeweils inklusive Unterzweig.
- Zielseite ist die bestehende `frontend__article.list`. Der SEO-Link
  speichert in `ToURL` den Filter
  `R[F][ARTICLE][W][0][ProductTypeId][]=...`; `start.php` uebernimmt ihn in
  `$D['R']['F']`, die Artikelliste mischt ihn bereits in `$F`.
- Knoten ohne eigene oder geerbte Produkttypen erhalten einen Link ohne
  Filter und zeigen alle Artikel.
- Der Filter wird nur beim Speichern der Navigation neu berechnet; die
  Produkttypseite bleibt unveraendert.
- SEO-URL je Sprache mit Elternpfad (z. B. `herren/hosen`) ueber
  `Link::normalize`. Bei Titel- oder Elternaenderung wird der Link mit
  `Link::rename` umbenannt, auch fuer betroffene Unterknoten; die `LinkId`
  steht unter `LANGUAGE.D[<Sprache>].LinkId`.
- Das Loeschen eines Knotens loescht seine Unterknoten und deren SEO-Links
  (`Link::deleteById`).
- Menue: Hauptpunkte mit Bootstrap-Dropdown fuer Unterknoten; tiefere Ebenen
  stehen eingerueckt im selben Dropdown, der erste Dropdown-Eintrag verlinkt
  den Hauptpunkt selbst.
- Aktion ueber `R[ACTION]=save`; gespeichert wird erst ueber das
  Seitenformular.

## Umsetzung

1. `admin__navigation.php`
   - `R[ACTION]=save`: Bestand von `NAVIGATION_NODE` (mit `LANGUAGE` und
     `PRODUCT_TYPE`) sowie `PRODUCT_TYPE` laden, Hierarchie gegen Zyklen wie
     bei den Produkttypen pruefen, geloeschte Knoten samt Unterknoten
     ermitteln und `set_object($D)` aufrufen.
   - Danach Links je Knoten und Sprache anlegen, umbenennen oder loeschen,
     `ToURL` mit dem berechneten Filter ueber die Shop-CData auf `LINK`
     aktualisieren und die `LinkId` speichern; Redirect 303 und Ende.
   - Neue Knoten-IDs als CRC32 aus einem Timestamp mit Kollisionspruefung
     nach dem Muster der Produkttypseite.
   - Anzeige: Navigationsbaum, Produkttypbaum und Zuordnungen laden.
2. `admin__navigation.tpl` nach dem Muster von `admin__categorie.list.tpl`
   - Links der Navigationsbaum (Seiten-eigener Tree, Kontextmenue: neu, umbenennen,
     verschieben, loeschen; Titel DE).
   - Knoten samt Unterknoten per Drag-and-drop verschieben. Ablage im
     mittleren Bereich eines Knotens macht diesen zum Elternknoten;
     Ablage am oberen/unteren Rand sortiert vor/nach diesem Geschwister.
     Eine Ablage auf einen eigenen Nachfahren wird nicht angenommen; die
     Ablageflaeche „Hauptebene“ setzt eine leere `ParentId`.
   - Sort-Werte der Geschwister bei Sortierung/Verschiebung aktualisieren.
     Die Drag-Daten unterscheiden Navigationsknoten und Produkttyp.
   - Rechts der Produkttyp-Baum; das Ziehen eines Produkttyps auf einen
     Knoten setzt `D[NAVIGATION_NODE][D][id][PRODUCT_TYPE][D][ptId][Active]`.
   - Zugeordnete Produkttypen stehen als Badges am Knoten; der
     Entfernen-Button setzt `__DELETE__`.
   - Vorregistrierte `{input}`-Hidden-Felder mit vollstaendigem
     `D[...]`-Pfad; Entwuerfe bleiben lokal bis zum Speichern.
3. `frontend__frontend.php` und `.tpl`: aktive Knoten und zugehoerige
   `LINK` laden, Baum nach `Sort` (Titel als Rueckfall) sortieren und ueber
   `{block name="navigation_main_before" append}` als Navbar-Eintraege und
   Dropdowns ausgeben.
4. `admin__admin.tpl`: Menueeintrag „Navigation“; Sprachtexte in `de.php`
   und `en.php`.
5. Tests fuer Filterberechnung, Link-Anlage, -Umbenennung und -Loeschung
   sowie die Vererbung nach oben; PHP-Lint, `git diff --check` und
   Browserpruefung.
6. Dokumentation in `Konzept_Shop.md` (Abschnitt Navigation) und im
   `CHANGELOG` unter `#0.0.3`.

## Hinweise und Einschraenkungen

- Der Filter ist eine Momentaufnahme: Aenderungen am Produkttyp-Baum wirken
  erst nach erneutem Speichern der Navigation.
- Ausser dem Hierarchieschutz analog zur Produkttypseite sind keine
  zusaetzlichen Validierungen oder Meldungen vorgesehen.
