<?php script('taskdate', 'personal'); ?>
<section class="section" id="taskdate-personal-settings">
    <h2>TaskDate</h2>
    <form id="taskdate-event-calendar-form">
        <label for="taskdate-event-calendar">Kalendertermin zur Fälligkeit erstellen</label>
        <select id="taskdate-event-calendar" name="calendar" aria-describedby="taskdate-event-calendar-help">
            <option value=""<?php if ($_['selected'] === '') { ?> selected<?php } ?>>Aus</option>
            <?php foreach ($_['calendars'] as $uri => $name) { ?>
                <option value="<?php p($uri); ?>"<?php if ($_['selected'] === $uri) { ?> selected<?php } ?>><?php p($name); ?></option>
            <?php } ?>
        </select>
        <button type="submit">Speichern</button>
        <p id="taskdate-event-calendar-help">Wähle einen eigenen Kalender für Termine. Bei neu gespeicherten Aufgaben mit Uhrzeit gleicht TaskDate den Termin mit der Fälligkeit ab. Beim Ausschalten oder Kalenderwechsel bleiben bisher erzeugte Termine im bisherigen Kalender.</p>
        <p id="taskdate-event-calendar-status" role="status"></p>
    </form>
</section>
