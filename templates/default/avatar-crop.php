<div class="avatar-crop" data-avatar-editor hidden>
    <p>Przeciągnij zdjęcie lub użyj suwaków, aby ustawić kadr.</p>
    <canvas width="384" height="384" role="img" aria-label="Podgląd przyciętego zdjęcia LevelFace"></canvas>
    <div class="avatar-crop-sliders">
        <label>Przybliżenie <input type="range" data-zoom min="1" max="3" step="0.01" value="1"></label>
        <label>Poziom <input type="range" data-x min="0" max="100" step="0.1" value="50"></label>
        <label>Pion <input type="range" data-y min="0" max="100" step="0.1" value="50"></label>
    </div>
    <button class="avatar-crop-reset" data-avatar-reset type="button">Wyśrodkuj</button>
    <?php if(empty($legacyCrop)):?><button class="avatar-crop-reset" data-avatar-cancel type="button">Anuluj wybór zdjęcia</button><?php endif;?>
</div>
<p class="avatar-crop-status" data-avatar-status role="status" hidden></p>
