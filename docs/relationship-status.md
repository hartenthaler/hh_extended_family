# Beziehungsstatus: Festlegungen und Fallmatrix

Verbindliche Grundlage für [#240](https://github.com/hartenthaler/hh_extended_family/issues/240), abgestimmt am 3. Dezember 2026. Verwandt: [#317](https://github.com/hartenthaler/hh_extended_family/issues/317) zur Anzeige konkreter Ehe-/Partnerschaftsereignisse bei der richtigen Familienverbindung.

## Grundsatz

Beschrieben wird die dokumentierte Verbindung zwischen zwei Personen einschließlich ihres Verlaufs, nicht der heutige Familienstand einer Person. Ereignisse sind Belege für einen Status. **Ehe** ist eine Statusbezeichnung, **Heirat/Eheschließung** eine Ereignisbezeichnung. Eine historische Ehe muss nicht heute noch bestehen.

Das Ergebnis besteht aus **Beziehungsart, Verlauf, gemeinsamen Kindern und sichtbaren Belegen**. Beispiel: **Ehe – geschieden; mit gemeinsamen biologischen Kindern**. Die Angaben dürfen in der Oberfläche auf mehrere Zeilen verteilt werden. Kinder bestimmen nicht automatisch den Ehestatus. Kinderzahlen gehören zunächst nicht in die Statusbezeichnung: sichtbare Datensätze müssen keine vollständige Anzahl ergeben.

Jede konkrete FAM-Verbindung wird einzeln ausgewertet. Unterschiedliche FAM-Datensätze desselben Paares werden weder zusammengeführt noch willkürlich ausgewählt. Mehrere Darstellungen derselben Person erhöhen innerhalb einer Gruppe nicht die Personenzahl.

Nur für den aktuellen Nutzer sichtbare Angaben dürfen Belege sein. Fehlende und geschützte Statusangaben führen zur gleichen neutralen Anzeige. Es gibt keine Hinweise auf verborgene Angaben, Familiennummern oder Zählungen verborgener Verbindungen.

## 1. Ehe und Partnerschaft

| ID | Dokumentierte Angaben | Anzeige / Regel |
| --- | --- | --- |
| S01 | Eheschließung, kein belegtes Ende | **Ehe**; keine Behauptung einer heute bestehenden Ehe. |
| S02 | Standesamtliche und kirchliche Eheschließung | **Ehe**; nicht automatisch zwei Ehephasen. |
| S03 | Ehe, danach Scheidung | **Ehe – geschieden**. |
| S04 | Scheidung ohne eingetragene Eheschließung | **Ehe – geschieden**; Beginn unbekannt. |
| S05 | Ehe, danach Annullierung | **Annullierte Ehe**. |
| S06 | Annullierung ohne Eheschließung | **Annullierte Ehe**; kein erfundener Beginn. |
| S07 | Ehe und sichtbares Todesereignis eines Ehepartners | **Ehe – durch Tod beendet**, auch bei undatiertem `DEAT` oder `DEAT Y`, sofern kein anderes Ende, unklarer Verlauf oder zeitlicher Widerspruch entgegensteht. |
| S08 | Scheidung, danach Tod eines ehemaligen Ehepartners | **Ehe – geschieden**. |
| S09 | Nur Verlobung | **Verlobung**; keine Behauptung, dass später keine Ehe geschlossen wurde. |
| S10 | Verlobung und Ehe | **Ehe**; Verlobung bleibt im Belegverlauf erhalten. |
| S11 | Ausdrücklich nichteheliche Partnerschaft | **Nichteheliche Partnerschaft** im dokumentierten Zusammenhang. |
| S12 | Ausdrücklich beendete nichteheliche Partnerschaft | **Nichteheliche Partnerschaft – beendet**, wenn Beginn und Ende zugeordnet werden können. |
| S13 | Nur Familienverbindung, keine näheren Angaben | **Verbindung – Beziehungsart unbekannt**. |
| S14 | Nur gemeinsame Elternschaft bekannt | **Elternverbindung – Ehestatus unbekannt**. |
| S15 | Unauflösbar widersprüchliche Angaben | **Verbindung – Status unklar**. |

„Nicht verheiratet“ und „nie verheiratet“ sind verschieden. Eine datierte Angabe „nicht verheiratet“ kann vor einer späteren Eheschließung oder nach einer Scheidung zutreffen. Eine undatierte oder zeitlich nicht erklärbare Kombination wird nicht willkürlich aufgelöst. „Nie verheiratet“ zusammen mit einem Ehebeleg ist widersprüchlich.

## 2. Verlauf und mehrere Verbindungen

| ID | Fall | Anzeige / Regel |
| --- | --- | --- |
| V01 | Ehe → Scheidung → erneute Ehe desselben Paares | **Ehe – erneut miteinander verheiratet**; frühere Scheidung bleibt im Verlauf. |
| V02 | Dieser Verlauf, danach erneute Scheidung | **Ehe – geschieden**; alle Phasen bleiben im Verlauf. |
| V03 | Mehrere Eheschließungen ohne belegte getrennte Phasen | **Ehe**; keine automatische Wiederheirat. |
| V04 | Dasselbe Paar in mehreren FAM | Jede Verbindung einzeln erhalten und auswerten. |
| V05 | Eine Person mit mehreren Partnern | Jede Verbindung unabhängig bewerten. |
| V06 | Neue Partnerschaft bei dokumentierter Ehe | Kein Ende der anderen Verbindung ableiten. |
| V07 | Eine Eheschließung und eine Scheidung ohne verwertbare Reihenfolge | **Ehe – geschieden**, sofern kein Hinweis auf weitere Phasen oder ein Widerspruch vorliegt. |
| V08 | Mehrere mögliche Ehephasen, Reihenfolge unklar | **Ehe – Verlauf unklar**. |
| V09 | Überlappende Datumsbereiche oder ungefähre Datierung | Keine künstliche Reihenfolge; nötigenfalls **Ehe – Verlauf unklar**. |
| V10 | Tod oder Eheschließung undatiert | Ein sichtbares Todesereignis genügt für **Ehe – durch Tod beendet**, sofern kein konkurrierendes Ende oder unklarer Verlauf vorliegt. Bekannte überlappende Datumsbereiche belegen hingegen keine Reihenfolge. |
| V11 | Ausdrückliche Trennung ohne Scheidung | **Ehe – getrennt lebend**. |
| V12 | Scheidungsantrag ohne belegte Scheidung | Nicht „geschieden“; bei belegter Ehe **Ehe – Scheidung beantragt**. |
| V13 | Nur Aufgebot, Heiratserlaubnis, Ehevertrag oder vergleichbare Vorbereitung | Keine Ehe ableiten. |

Dateireihenfolge und die Sortierung von webtrees-Fakten sind keine Chronologie. Eine sichere Reihenfolge setzt strikt getrennte Datumsintervalle voraus. Angaben mit `ABT`, `CAL` oder `EST` gelten nicht als sichere Grenzen. Ein dokumentiertes Ereignis nach dem Tod eines beteiligten Partners wird nicht als gesicherte spätere Ehephase ausgegeben. Scheidung und Annullierung derselben nicht unterscheidbaren Ehephase sind widersprüchlich.

## 3. Gemeinsame Kinder

**Konvention:** Ist ein Kind einer FAM zugeordnet und keine abweichende Zuordnung wie Adoption, Pflege oder Rada angegeben, gilt die Zuordnung als biologisch. Unbekannte tatsächliche Abweichungen werden nicht unterstellt.

| ID | Dokumentierte Zuordnung | Ergänzung |
| --- | --- | --- |
| K01 | Gemeinsames Kind ohne abweichende Zuordnung | **Mit gemeinsamen biologischen Kindern**. |
| K02 | Ausdrücklich biologische Zuordnung | Wie K01. |
| K03 | Gemeinsame Adoptivkinder | **Mit gemeinsamen Adoptivkindern**. |
| K04 | Gemeinsame Pflegekinder | **Mit gemeinsamen Pflegekindern**. |
| K05 | Rada-Zuordnung | Gesondert **mit gemeinsamen Rada-Kindern**. |
| K06 | Mehrere Zuordnungsarten | Zutreffende Arten kombinieren. |
| K07 | Biologische oder Adoptivzuordnung ausdrücklich nur zu einem Partner | Nicht als gemeinsam biologisch bzw. gemeinsam adoptiert ausgeben. |
| K08 | Kind aus einer anderen Familienverbindung | Nicht als gemeinsames Kind dieses Paares übernehmen. |
| K09 | Keine sichtbaren Kindereinträge | Keine Aussage zur Kinderlosigkeit. |
| K10 | Ausdrücklich Kinderzahl null | **Ohne gemeinsame Kinder**, sofern keine widersprechenden sichtbaren Angaben bestehen. |
| K11 | Kinderzahl null und zugeordnete Kinder / positive Kinderzahl | Keine Kinderlosigkeit behaupten. |
| K12 | Widersprüchliche oder unklare Zuordnung | Keine bestimmte biologische oder soziale Zuordnung behaupten. |

Die Auswertung benötigt sichtbare Familienlinks und sichtbare beteiligte Datensätze. Für eine bestimmte gemeinsame Zuordnungsart werden zwei sichtbare Elternlinks benötigt. Eine vorhandene passende `FAMC`-Zuordnung liefert die `PEDI`-Angabe. **Auch ein sichtbarer `CHIL`-Eintrag ohne rückseitigen `FAMC`-Eintrag gilt ohne abweichende Angabe als biologisch.** Daten werden dabei nicht verändert oder repariert. Geschützte Zuordnungs-/Adoptionsangaben dürfen diese Voreinstellung nicht fälschlich auslösen. Die Prüfung ihrer Sichtbarkeit liest keine geschützten Inhalte.

`ADOP:FAMC:ADOP HUSB/WIFE` belegt keine gemeinsame Adoption. `BOTH` bezeichnet gemeinsame Adoption. Unbekannte explizite Zuordnungswerte, bestrittene Verknüpfungen und widersprüchliche Zuordnungen bleiben unspezifiziert. Sichtbar widerlegte Verknüpfungen (`STAT DISPROVEN`) begründen dagegen keine gemeinsame Elternschaft und werden ausgelassen (#361). Andere Kind-Familien-Zuordnungen werden nicht übernommen.

Elternspezifische Angaben in `FAM:CHIL:_FREL` und `_MREL` werden ebenfalls berücksichtigt. Die festen Werte `birth`/`biological`/`natural`, `adopted`/`adoptive`, `foster` und `rada` sind auswertbar; andere explizite Werte bleiben unspezifiziert. Unterschiedliche Zuordnungen zu beiden Eltern ergeben keine gemeinsame biologische oder gemeinsame Adoptivzuordnung. Eine ausdrückliche widersprechende `PEDI`-Angabe wird nicht überschrieben.

## 4. Datenschutz

| ID | Informationslage | Regel |
| --- | --- | --- |
| P01 | Ehe sichtbar, Scheidung verborgen | Nur sichtbare Ehe berücksichtigen; kein Hinweis auf verborgene Scheidung. |
| P02 | Familienverbindung sichtbar, Statusangaben verborgen | Wie fehlende Statusangaben; geschützte Familien liefern keine Details. |
| P03 | Kind oder dessen Familienlink unsichtbar | Daraus keine Ergänzung zu gemeinsamen Kindern erzeugen. |
| P04 | Elternzuordnung nicht zugänglich | Nicht ersatzweise „biologisch“ behaupten. |
| P05 | Tod nicht sichtbar | Kein „durch Tod beendet“. |
| P06 | Eine von mehreren Verbindungen verborgen | Keine zusätzlichen Hinweise, Nummerierungen oder Zählungen. |

Auch `SHOW_PRIVATE_RELATIONSHIPS` erlaubt nicht automatisch die Anzeige der Eigenschaften geschützter Personen. Administrative Zugriffsrechte bleiben wirksam. Alle neuen Belege müssen aus sichtbaren Fakten stammen, nicht aus ungefiltertem GEDCOM, geschätzten Todesdaten oder einer beliebigen anderen Familie.

## Technische Umsetzung

- `Relationships/RelationshipStatusResolver` ermittelt pro FAM ein strukturiertes Ergebnis. Der reine Auswertungsteil ist unabhängig von Darstellung und Datenbank testbar. Erhaltene Belege enthalten Typ und sichere Datumsgrenzen; sie sind keine frei sortierte Behauptung eines vollständigen Verlaufs.
- Die Auswertung ist in fachliche Bausteine gegliedert: `FamilyRelationshipEvidence` sammelt sichtbare Belege, `EventTimeline` beantwortet zeitliche Fragen, `MarriageEnding` unterscheidet Eheende und spätere Ehephasen, und `RelationshipHistory` bestimmt den Status. `SharedChildrenResolver` prüft die auswertbaren Kinderverbindungen; `ChildParentage` führt die Zuordnungen eines einzelnen Kindes zusammen. Der öffentliche Einstieg bleibt `RelationshipStatusResolver`; die Fallmatrix bleibt unverändert.
- `Relationships/RelationshipStatus` hält Beziehungsart, Verlaufsergebnis, Kinderzuordnungen und sichtbare Belege. Alle Statusanzeigen verwenden dieselbe Übersetzung. Die Kontexte `Family relationship status` und `Family relationship children` verhindern Überschneidungen mit webtrees-Ereignisbezeichnungen.
- Jede Statusangabe bei einer konkreten Familienverbindung enthält auch deren Familienverweis, unabhängig vom Statuswort. Zugängliche Familien bleiben verlinkt, auch wenn Namen maskiert werden müssen; dann wird die webtrees-Familienroute ohne namenshaltigen URL-Slug verwendet. Geschützte Familien bleiben unverlinkt. `tests/family-status-links.php` prüft alle neuen Statustexte in den betroffenen Ansichten und Sichtbarkeitszweigen.
- `MARR`, `DIV`, `ANUL`, `ENGA`, `DIVF`, `_SEPR`, `_NMR`, `NO MARR` und die festen `_STAT`-Werte `NOT MARRIED`, `NEVER MARRIED` werden ausgewertet. `_STAT UNKNOWN` und sonstiger Freitext belegen keine bestimmte Beziehungsart. Negierte Ereignisse (`MARR N`, `DIV N` usw.) sind keine positiven Belege.
- Für ein ausdrücklich beendetes nichteheliches Verhältnis unterstützt das Modul zusätzlich den festen `_STAT`-Wert `PARTNERSHIP ENDED` mit Datum und einem zeitlich vorausgehenden nichtehelichen Beleg. Das ist eine Modulkonvention, kein standardisierter GEDCOM-Status. Trennung allein belegt kein Ende einer nichtehelichen Partnerschaft.
- Die Anzeige von Ereignisdatum/-ort gemäß #317 kann dieselben sichtbaren Belege nutzen; sie ist eine eigene Aufgabe. Es gibt keinen Rückgriff auf eine beliebige aktuelle Familie einer Person.
- Regeln zur Aufnahme in Verwandtschaftsgruppen, insbesondere zeitliche Regeln für Stiefeltern und frühere Partner von Eltern, werden durch diese Statusauswertung nicht neu definiert.
- Tests: `php tests/relationship-status.php <webtrees-mit-vendor>` und `php tests/privacy.php <webtrees-mit-vendor>` mit webtrees 2.2 und 2.3. Tests umfassen umgekehrte Dateireihenfolge, tatsächliche webtrees-Faktberechtigungen und historische Verläufe. Übersetzungen werden mit dem normalen Poedit-/gettext-Verfahren gepflegt.

Semantische Referenz: [GEDCOM 7 specification](https://gedcom.io/specifications/FamilySearchGEDCOMv7.html). Die Anzeige beschreibt genealogische Dokumentation; sie entscheidet keine personenstandsrechtlichen Fragen.
