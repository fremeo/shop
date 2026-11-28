# Konzept: Artikelfenster aus der Kategorieverwaltung

Status: Idee zur spaeteren Klaerung; nicht umgesetzt.

## Ziel

In der Kategorieverwaltung soll „Bearbeiten“ bei einem Artikel ein Fenster
ueber `wp.window.open` oeffnen. Das Fenster laedt seinen Inhalt per AJAX.
Zuerst soll es eine leere Seite laden und die Artikel-ID als `R[Id]`
uebergeben. Die Artikelbearbeitung und ihre Speicherung folgen erst in
einem spaeteren Schritt.

Fuer verschiedene Artikel sind eigene Fenster vorgesehen. Die vorhandenen
Schaltflaechen von `wp.window` sollen zunaechst sichtbar bleiben; die leere
Seite enthaelt weder Artikelbearbeitung noch Speicherfunktion.

## Idee fuer die Template-Vererbung

Ein allgemeines `admin__blank.tpl` koennte den aeusseren Smarty-Block `page`
ersetzen und darin einen leeren Inhaltsblock anbieten. Eine Shop-Seite
`blank__article.edit.tpl` koennte diesen Block spaeter mit dem Fensterinhalt
befuellen. Die Namenskonvention sieht grundsaetzlich folgende Kette vor:

```text
index.tpl
  -> index__index.tpl
  -> index__admin.tpl
  -> admin__admin.tpl (Beitraege aktiver Module)
  -> admin__blank.tpl
  -> blank__article.edit.tpl
```

Die Admin-Vorlagen blieben in der Vererbungskette, aber ihr HTML und die
Dokumenthuelle sollen durch das Ersetzen von `page` nicht ausgegeben werden.
Die AJAX-Antwort soll nur den Fensterinhalt und kein vollstaendiges
HTML-Dokument enthalten. Die tatsaechliche Kette und Smarty-Ausgabe sind vor
einer Umsetzung zu pruefen; die Idee ist noch keine festgelegte Loesung.

## Offen: Berechtigungen

Die zentrale Rechtepruefung verwendet den angeforderten Seitennamen, nicht die
Template-Vererbungskette. Fuer `R[Page]=blank__article.edit` gilt das
Wildcard-Recht `admin__` daher nicht automatisch, auch wenn
`admin__blank.tpl` in der Kette steht. Wie der Zugriff auf Fensterseiten
passend und ohne Abschwaechung bestehender Schutzmechanismen geregelt wird,
muss vor der Umsetzung geklaert werden.

Eine Alternative waere eine eigene `admin__`-Route, die `page` selbst ersetzt
und ein gemeinsames Fenster-Include verwendet. Sie unterliegt der normalen
Pruefung ihres eigenen Seitennamens; ein ausschliesslich fuer
`admin__article.edit` vergebenes Einzelrecht gilt nicht automatisch fuer sie.
Zwischen diesen Varianten wurde noch nicht abschliessend entschieden.

## Weitere Hinweise

- `wp.window` minimiert ein bereits vorhandenes Fenster bei erneutem Aufruf.
  Der dafuer verwendete `layer_footer` fehlt derzeit im Admin-Layout; ein
  minimiertes Fenster ist damit nicht zuverlaessig wiederherstellbar. Eine
  Aenderung dieses Verhaltens ist vorerst nicht beauftragt.
- Die bestehende Artikelseite verwendet unter anderem Multipart-Uploads,
  Validierung und Fehlerbehandlung. Diese Funktionen sind durch das bisherige
  AJAX-Speichern von `wp.window` nicht automatisch abgedeckt und muessen vor
  der spaeteren Artikelintegration gesondert geklaert werden.
- Vor einer Umsetzung sind die echte Template-Kette, die Rechtepruefung und
  die Fragment-Ausgabe sowie das Fensterverhalten zu testen. Die bestehende
  Artikelseite und ihre Schutzmechanismen bleiben bis dahin unveraendert.
