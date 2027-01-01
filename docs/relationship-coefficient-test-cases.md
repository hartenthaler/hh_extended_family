# Testfälle zu individuellen Verwandtschaftskoeffizienten (#352)

## Stand der Abnahme

- Der Maintainer hat die Werte in `komplex-erweitert.ged` geprüft und als korrekt
  beschrieben. Das ist keine allgemeine Abnahme aller synthetischen Testfälle.
- Die zunächst auffälligen Werte bei Neffen/Nichten betreffen nach Rückmeldung
  des Maintainers **Kinder von Geschwistern seiner Frau**. Die kleinen Werte
  sind für eine zusätzliche entfernte Blutsverwandtschaft schlüssig; sie sind
  kein Nachweis eines Berechnungsfehlers. Der typische Familienteilwert von 25 %
  gilt für biologische Kinder eigener biologischer vollbürtiger Geschwister.
- Der Maintainer hat die bereitgestellte Checkliste mit der synthetischen GEDCOM
  erfolgreich auf seinem Testserver geprüft und den Abschluss von #352 freigegeben.
  Das umfasst Grundverwandtschaften, Adoption pro Elternteil, eigene/angeheiratete
  Neffen, mehrdeutige Eltern, Schleifen, die aufgeführten Besucher-/Verwalterfälle,
  Anzeigemodi, Labelgestaltung, lokalisierte Zahlen und den Dialog-/Druckzugriff.
- Damit ist die funktionale Checklisten-Abnahme abgeschlossen. Nicht in der
  kurzen Checkliste enthaltene Prüfungen werden dadurch nicht als durchgeführt
  gewertet; insbesondere bleiben der unten beschriebene Änderungsfall und
  umfangreiche Performance-/Browsermessungen separat dokumentiert.
- Umfangreiche Performance- und Browserprüfungen sind nicht durchgeführt.

## Beobachteter Vergleich mit Vesta

Der Maintainer hat für die beiden Partner in seinem Testfall Vestas Anzeige
„Nichtkorrigierter CoR: 0,2 %“ mit der Anzeige von 0,195 % in Großfamilie
verglichen. Die Werte sind bei der unterschiedlichen Anzeigegenauigkeit
konsistent. Die kleine synthetische Reproduktion weiter unten hat exakt
0,1953125 % und zeigt denselben Rundungseffekt.

Dies ist ein beobachteter Vergleich dieses einen Falls, kein Nachweis der
Gleichheit beider Definitionen bei beliebigen Stammbäumen. Vestas hier genannte
unkorrigierte Größe und Wrights normalisierter Wert können insbesondere bei
Inzucht unterschiedlich ausfallen. Weitere Vesta-/Referenzvergleiche sind damit
nicht vollständig geprüft.
Die funktionale Abnahme der Checkliste ist inzwischen abgeschlossen; #352 wird
auf Anweisung des Maintainers geschlossen.

## Dateien und Vorbereitung

- [Kleine synthetische GEDCOM](../tests/fixtures/relationship-coefficients-synthetic.ged):
  68 erfundene Personen, 32 Familien, keine realen persönlichen Daten.
- [26 Referenzfälle mit exakten Zahlenwerten](../tests/fixtures/relationship-coefficients-cases.json).
- [Generator der kleinen Dateien](../tests/fixtures/generate-coefficient-cases.py).
- [Automatisierte Prüfung](../tests/coefficient-synthetic-fixture.php): nutzt die
  tatsächlichen webtrees-Objekte und prüft zusätzlich die Untergruppen für eigene
  und angeheiratete Neffen sowie Großneffen. Sie importiert keinen realen Baum.

Die GEDCOM in einen separaten Teststammbaum importieren. Personenkennungen bei
der Auswertung beibehalten. Die Namen beginnen überwiegend mit ihrer Kennung.
Alle Personen sind als verstorben markiert, damit Schutz lebender Personen den
Zahlenvergleich nicht unbeabsichtigt beeinflusst. Gesonderte vertrauliche
Datensätze/Fakten sind Teil der Datenschutzfälle. Der Baum enthält absichtlich
auch eine fehlerhafte Abstammungsschleife und mehrdeutige Elternangaben.

Für die Grundprüfung die Personenkoeffizienten auf **immer** stellen und die
betroffenen Familienteile einschalten. Die nachstehenden Prozentwerte beziehen
sich auf Wrights `r`, nicht auf gemessene DNA. Gerundete Anzeigen sind zulässig;
intern werden die exakten Referenzwerte verglichen.

## Grundverwandtschaft und Adoption

| Proband | Vergleichsperson | Erwartung |
|---|---|---|
| BP | BF | Elternteil: 50 % |
| BP | BS | Vollgeschwister: 50 % |
| BP | BH | Halbgeschwister: 25 % |
| BP | BU | Onkel: 25 % |
| BP | BC | Cousin/Cousine 1. Grades: 12,5 % |
| BP | BCH | Eigenes Kind: 50 % |
| DX | DY | Doppelte Cousins 1. Grades: 25 % |
| AX | AM | Biologische Mutter trotz `_FREL Adopted / _MREL Natural`: 50 % |
| AX | AF | Adoptiver Vater: kein positiver Koeffizient über diese Zuordnung |
| AY | AM | Biologische Mutter bei fehlendem PEDI und `ADOP HUSB`: 50 % |
| AY | AF | Adoptiver Vater laut `ADOP HUSB`: kein positiver Koeffizient |
| AX | AZ | Halbgeschwister über AM: 25 % |

Bei intern null wird kein Label „nicht verwandt“ ausgegeben. Die Annahmen gelten
für die erfassten zugänglichen Verbindungen; fehlende Ahnen sind kein Beweis
fehlender tatsächlicher Verwandtschaft.

## Eigene und angeheiratete Neffen unterscheiden

RPRO und RWIFE sind Cousin/Cousine 4. Grades. Die Verbindung zu RN entsteht
über ihre gemeinsamen Vorfahren und RWSIB, nicht durch eine genetische Kante
zwischen Partnern. Deshalb ist die Ehe selbst kein Rechenschritt.

| Proband | Person | Untergruppe / Erwartung |
|---|---|---|
| RPRO | RWIFE | Ehepartnerin und zugleich entfernte biologische Verwandte: 0,1953125 % |
| RPRO | RN | Kind eines Geschwisters der Partnerin: 0,09765625 % |
| RPRO | RGN | Kind dieses angeheirateten Neffen: 0,048828125 % |
| RPRO | RON | Biologisches Kind des eigenen vollbürtigen Geschwisters: 25 % |
| RPRO | ROGN | Biologisches Enkelkind des eigenen vollbürtigen Geschwisters: 12,5 % |

Die Anzeige rundet beispielsweise auf 0,195 %, 0,0977 % und 0,0488 %.
Der Hauptwert eines Familienteils beschreibt dessen ausdrücklich benannte
biologische Standardgruppe und nicht jede soziale/angeheiratete Untergruppe.

## Mehrdeutigkeit, Schleifen und Datenschutz

| Proband | Vergleich | Testrolle | Erwartung |
|---|---|---|---|
| QCH | QM | beliebig berechtigt | Zwei verschiedene biologische Väter in QF0/QF3: kein genauer Koeffizient, Erklärung der Mehrdeutigkeit |
| CY1 | BG1 | beliebig berechtigt | Abstammungsschleife: kein genauer Koeffizient |
| CY3 | BG1 | beliebig berechtigt | Nachkomme der Schleife: ebenfalls kein genauer Koeffizient |
| PC | PM | Besucher | Vertrauliches FAMC liefert keinen biologischen Pfad und kein positives Label |
| PC | PM | berechtigter Verwalter | Zugängliches FAMC: 50 % |
| PAC | PM | Besucher | Vertrauliche ADOP-Angabe darf nicht durch eine biologische Annahme ersetzt werden |
| PAC | PM | berechtigter Verwalter | ADOP HUSB ist sichtbar; Mutter bleibt biologisch: 50 % |
| HC1 | HC2 | Besucher | Einziger gemeinsamer Vorfahr HG ist vertraulich: kein positiver Pfad |
| HC1 | HC2 | berechtigter Verwalter | Gemeinsamer Vorfahr HG zugänglich: 6,25 % |

Die jeweilige Person, das Modul und der Teststammbaum müssen für den Testnutzer
ansonsten zugänglich sein. Keine vertraulichen Namen, Pfade oder Häufigkeiten
dürfen über den Koeffizienten oder den Dialog offengelegt werden.

## Aktualität nach Änderungen / ergänzender manueller Fall

1. BP–BU prüfen: 25 %.
2. In Familie BF1 den Vater BF durch BU ersetzen, zunächst nur als unbestätigte
   Änderung speichern: Für die Berechnung gelten weiterhin die akzeptierten Daten.
3. Änderung bestätigen und die Personenseite in einem neuen Request laden:
   BP–BU muss jetzt 50 % liefern. Es ist kein geteilter Koeffizientencache zu leeren.
4. Die Änderung rückgängig machen, bestätigen und neu laden: wieder 25 %.

Dieser Fall ist als manuelle Prüfung dokumentiert, nicht als bereits auf einem
laufenden Testserver durchgeführtes Ergebnis.

## Anzeigemodi und Format

- **Immer:** verfügbaren positiven Personenwert anzeigen.
- **Nur bei Abweichung:** BP–BU im Onkel-Familienteil bei sichtbarer Referenz 25 %
  ausblenden; RN/RGN bei RPRO weiterhin anzeigen, weil sie vom jeweiligen
  allgemeinen 25-/12,5-%-Wert abweichen.
- **Referenzlabel fehlt:** Familienteil-Parameter abschalten; der bedingte Modus
  muss dieselben Werte wie „immer“ anzeigen. Das gilt auch für Paten/Trauzeugen,
  die kein solches allgemeines Referenzlabel haben.
- **Nie:** keine Personenkoeffizienten, kein entsprechender Berechnungsdienst.
  Das unabhängige Blutsverwandtschaftslabel darf weiterhin aktiv sein.
- Personenlabel klein/grün wie das Blutsverwandtschaftslabel; Dialog per Tastatur
  und Klick erreichbar, im Ausdruck Text statt Schaltfläche.
- Familienteil-Prozentwerte durch webtrees lokalisieren, z. B. `12,5 %` im
  Deutschen statt `12.5%`. Überflüssige Endnullen und die Position/Abstände des
  Prozentzeichens richten sich nach dem webtrees-Sprachformat.

## Performancefall: angelegt, nicht ausgeführt

Der optionale Generator `tests/fixtures/generate-coefficient-performance.py`
erzeugt 100.000 synthetische Personen in 30 Generationen mit wiederholtem
Ahnenimplex. Er gehört nicht zum normalen kleinen Testlauf. Beispiel für eine
spätere Messung im Rahmen von #216/#339 (siehe [Testkonzept](testing.md)):

```text
python tests/fixtures/generate-coefficient-performance.py --people 100000 --generations 30 --output <neue-datei.ged>
```

Zu erfassen sind Importumfang, kalte/warme Seitenladezeit, Abfragenzahl,
PHP-Speichermaximum, Einstellungen, webtrees-/PHP-Version und tatsächliche
Vollständigkeit der Ergebnisse. Ein Erreichen der Grenzen muss erklärt werden
und darf nicht als vollständiger Nullwert erscheinen. Dieser große Datensatz
wurde hier weder erzeugt noch importiert oder ausgeführt.

## Kleine automatisierte Prüfung

```text
php tests/coefficient-synthetic-fixture.php <webtrees-root>
php -d extension=pdo_sqlite tests/relationship-coefficients.php <webtrees-root>
```

Die erste Datei prüft die 26 GEDCOM-Referenzen und vier tatsächliche Untergruppen;
die zweite die Einstellungen, Darstellung, Grenzen und Datenschutzfälle mit
kleinen Objekten und einer isolierten In-Memory-Datenbank. Diese lokalen Checks
ergänzen die inzwischen erfolgreiche manuelle Checklisten-Prüfung. Sie sind kein
Ersatz für die gesondert dokumentierten Performance- und weiteren Prüfungen.
