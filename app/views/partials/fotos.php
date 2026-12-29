<?php /* Galería de fotos que se amplían: $fotos = [[archivo, descripción], …] */ ?>
<div class="<?= e($clase ?? 'fotos') ?>" data-fotos>
  <?php foreach ($fotos as [$img, $alt]): ?>
    <button type="button" class="ob" data-full="<?= e(media($img, 1780)) ?>" data-cap="<?= e($alt) ?>"><img src="<?= e(media($img, 900)) ?>" alt="<?= e($alt) ?>" loading="lazy"></button>
  <?php endforeach; ?>
</div>
