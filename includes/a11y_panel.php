<?php
declare(strict_types=1);
?>
<div class="a11y-panel" id="a11y-panel" role="group" aria-labelledby="a11y-panel-title" hidden>
  <p class="a11y-panel__title" id="a11y-panel-title">Accesibilidad</p>
  <label class="a11y-opt"><input type="checkbox" data-a11y="dark"> Modo oscuro</label>
  <label class="a11y-opt"><input type="checkbox" data-a11y="contrast"> Alto contraste</label>
  <label class="a11y-opt"><input type="checkbox" data-a11y="reduceMotion"> Reducir animaciones</label>
  <label class="a11y-opt"><input type="checkbox" data-a11y="readableFont"> Fuente fácil de leer</label>
  <label class="a11y-opt"><input type="checkbox" data-a11y="highlightLinks"> Resaltar enlaces</label>
  <label class="a11y-opt"><input type="checkbox" data-a11y="spacing"> Más espaciado</label>
  <label class="a11y-opt a11y-opt--select">
    <span>Tamaño de texto</span>
    <select data-a11y="fontSize">
      <option value="normal">Normal</option>
      <option value="large">Grande</option>
      <option value="xlarge">Muy grande</option>
    </select>
  </label>
  <button type="button" class="btn btn--ghost btn--sm a11y-reset" data-a11y-reset>Restablecer</button>
</div>
