# Attribut-Sets: abgeloester Ansatz

`ATTRIBUTE_SET` und `ATTRIBUTE_GROUP` sind veraltet. Das Pattern und die
bisherige Verwaltungsseite bleiben vorerst als Altbestand bestehen;
bestehende Daten werden nicht automatisch migriert oder geloescht.
Die Artikelbearbeitung verwendet keine Set- oder Gruppenzuordnung mehr.

Der Attribut-Pool definiert Attribute und deren Properties. Kategorien
ordnen Poolattribute zu und koennen Einstellungen ueberschreiben;
Unterkategorien und Artikel erben die jeweils naechste Einstellung.
Artikelwerte liegen immer unter `ATTRIBUTE -> ITEM -> PROPERTY`.
Details zum aktuellen Stand stehen in [Konzept_Shop.md](Konzept_Shop.md)
und [Admin_Kategorie_Plan.md](Admin_Kategorie_Plan.md).
