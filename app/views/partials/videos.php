<?php /* Tira de videos: $videos = claves de content()['videos']. Cada uno se carga recién al tocarlo. */ ?>
<ul class="corre vids" tabindex="0" aria-label="<?= e($rotulo ?? 'Videos') ?>">
  <?php foreach ($videos as $k): $v = content()['videos'][$k]; ?>
  <li class="<?= !empty($v['h']) ? 'vid-h' : '' ?>">
    <button type="button" class="vid" data-video="<?= e(media('pv-' . $k . '.mp4')) ?>" aria-label="Ver video: <?= e($v['t']) ?>">
      <img src="<?= e(media('pv-' . $k . '.webp')) ?>" alt="" loading="lazy">
      <span class="vid-p"><?= icon('play', 26) ?></span>
      <span class="vid-d"><?= e($v['s']) ?></span>
    </button>
    <p><?= e($v['t']) ?></p>
  </li>
  <?php endforeach; ?>
</ul>
