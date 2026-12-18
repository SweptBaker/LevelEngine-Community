<div class="hub-push-control" data-hub-push>
    <div>
        <h3>Powiadomienia na komputer i telefon</h3>
        <p>Dowiaduj się od razu o nowych wiadomościach, także przy zamkniętej karcie Huba.</p>
    </div>
    <div class="hub-push-actions">
        <button class="button btn primary" type="button" data-push-enable hidden>Włącz na tym urządzeniu</button>
        <button class="button btn" type="button" data-push-disable hidden>Wyłącz na tym urządzeniu</button>
        <button class="button btn" type="button" data-push-test hidden>Wyślij test</button>
    </div>
    <p class="hub-push-status" role="status" data-push-status>Sprawdzamy dostępność powiadomień na tym urządzeniu.</p>
    <noscript><p>Włącz JavaScript, aby móc zmienić zgodę na tym urządzeniu.</p></noscript>
    <?=csrf_field()?>
</div>
