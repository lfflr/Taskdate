# TaskDate – Übergabe an Maria (gemeinsames ChatGPT-Projekt)

**Stand:** 29.11.2026  
**Repository:** https://github.com/lfflr/Taskdate  
**Maßgeblicher Entwicklungsbranch:** `release/appstore-readiness-2026-11-26`  
**PR #1:** https://github.com/lfflr/Taskdate/pull/1 (Draft; App-Store-Vorbereitung, nicht ohne Freigabe mergen)  
**Verifizierter Branch-Commit vor dieser Übergabe:** `1c1d3e33cd8bb117b7cc5e9a5ba845b7056d611a`  
**Version:** 0.2.3, App-ID `taskdate`  
**Kompatibilitätsdeklaration:** Nextcloud min=35/max=35. NC36+ erst nach gesonderter Entscheidung; **keine NC33/NC34-Tests**.

## Ziel der Übergabe

Maria kann in einem **eigenen Chat** innerhalb des geteilten ChatGPT-Projekts an TaskDate mitarbeiten. Das geteilte ChatGPT-Projekt überträgt nicht automatisch GitHub-Schreibrechte und synchronisiert nicht die laufenden Gedankengänge oder Änderungen paralleler Chats. Ausschließlich der tatsächliche GitHub-Stand und die Dokumentation im Repository sind maßgeblich.

**Vorgeschlagene Zuständigkeit Maria:** gebündelte Browser-/Client-Abnahme von Nextcloud Tasks und Kalender, externe CalDAV-Clients sowie Anzeige und Synchronisation von Floating-Time-Fälligkeiten. Dazu eine eigenständige Prüfdokumentation und bei nachgewiesenen Fehlern gezielte Regressionstests. **Nicht** parallel den bestehenden App-Store-PR #1 umbauen.

## Technischer Stand und Nachweise

- TaskDate verarbeitet CalDAV-VTODO vor dem Speichern über ein deklarativ in `appinfo/info.xml` registriertes SabreDAV-Plugin; keine direkten Schreibzugriffe auf interne `OCA\\DAV\\CalDAV\\CalDavBackend`-Klassen.
- Automatische Datumserkennung und Titelbereinigung, Schutz manueller und gelöschter Fälligkeiten, Benutzerzeitzonen und DST-Grenzfälle, stabile relative Daten bei erneutem Speichern.
- Schutz bei `DTSTART`, Wiederholungen, erledigten/stornierten Aufgaben, explizit zonierten oder gemischten Kalenderobjekten.
- Server-Prüfungen umfassen Benutzertrennung, Kalenderfreigaben, ETags und bedingte CalDAV-Schreibvorgänge.
- Installations-Staging mit expliziter Laufzeit-Allowlist, Versionskontrolle (NC35) und `CHANGELOG.md` für 0.2.3.
- **Aktuelle belegte CI:** [PHP/Paket #191](https://github.com/lfflr/Taskdate/actions/runs/46229245750), [NC35 End-to-End #105](https://github.com/lfflr/Taskdate/actions/runs/46229245767), [ZIP-Testpaket #1](https://github.com/lfflr/Taskdate/actions/runs/46229245805) – alle erfolgreich.
- **Testdownload:** [GitHub Actions, Artefakt „TaskDate-0.2.3-NC35-Testpaket“](https://github.com/lfflr/Taskdate/actions/runs/46229245805). Das GitHub-Artefakt enthält die eigentliche Installations-ZIP und SHA-256-Prüfsumme. Unsignierter Testkandidat, kein öffentlicher Release.
- **Manuelle Rückmeldung des Projektinhabers:** Optik unauffällig, automatische Datumserkennung bei einer neu erstellten Aufgabe funktioniert. Dies ist **keine** vollständige UI-/Client-Abnahme.

## Konkretes Arbeitspaket für Maria

1. Zunächst `docs/HANDOVER.md`, `docs/DEVELOPMENT_PLAN.md`, `docs/APPSTORE_RELEASE.md` und `docs/UI_CLIENT_ACCEPTANCE.md` lesen und den Stand mit GitHub abgleichen.
2. Eigenen Branch **von dem aktuellen Entwicklungsbranch** anlegen, z. B. `qa/maria-tasks-client-nc35`. PR #1 nicht direkt verändern oder mergen. Falls kein GitHub-Schreibrecht besteht, Ergebnisse im geteilten Chat zusammentragen und einen Patch/PR-Vorschlag erstellen.
3. Die Tests aus `docs/UI_CLIENT_ACCEPTANCE.md` möglichst als **einen gebündelten Abnahmeblock** durchführen: Titel/DUE, Nachbearbeitung, manuelle Fälligkeiten, Aufgaben im Kalender, Startdatum-/Wiederholungsfälle, Zeitzonen/DST, echte externe CalDAV-Clients und freigegebene Kalender. Bestehende Server-Tests nicht als Browser-Nachweise ausgeben.
4. Bei Fehlern reproduzierbare Schritte, Nextcloud-/Tasks-/Kalender-Versionen, tatsächliche/erwartete Felder sowie redigierte Logs oder Screenshots festhalten. Nur dann gezielt Code ändern und entsprechende PHP-/SabreDAV-/NC35-Regressionen ergänzen.
5. Ergebnisse als eigenen PR gegen den Entwicklungsbranch einreichen. Eigene Übergabedatei im Maria-Branch aktualisieren, aber die zentrale `docs/HANDOVER.md` im gemeinsamen Branch erst nach Abstimmung übernehmen.

## Verbindliche Arbeitsregeln

- Nur **Nextcloud 35** testen. NC36+ nicht ohne gesonderte Freigabe einbeziehen; NC33/34 nicht testen.
- Keine produktiven Nutzerdaten berühren; bevorzugt isolierte Testinstallation, eigene Testnutzer und Testkalender.
- Große Arbeitspakete, möglichst wenig Rückfragen; GitHub Actions sparsam.
- **Keine Branch-Löschungen**, kein Merge von PR #1, kein Tag, kein signiertes Release und keine App-Store-Einreichung ohne ausdrückliche Freigabe des Projektinhabers.
- Kein gemeinsames Schreiben an demselben Branch durch unabhängige Chats; vor Änderungen HEAD und Zuständigkeit prüfen.
- Dokumentiere Ausgangs-/End-SHA, Änderungen, tatsächlich ausgeführte Tests, offene Punkte, PR-Links und nächsten Schritt. Behaupte keine nicht ausgeführten Tests.

## Weiterhin bei der bisherigen Entwicklung

- PR #1 und App-Store-Finalisierung; nach UI-/Client-Abnahme: Lizenz-/Rechteprüfung, Screenshots/Metadaten, App-ID, Signaturzertifikat, signiertes Paket, Merge und Release – jeweils nur nach Freigabe.
- Der Projektinhaber übernimmt notwendige eigene Account-/Zertifikats- und Hostzugänge.

**Abgrenzung:** Die Aufgabenverteilung ist ein Vorschlag für die Zusammenarbeit, keine bereits von Maria bestätigte Übernahme.
