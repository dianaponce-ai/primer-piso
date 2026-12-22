<section class="phero phero-plain">
  <div class="wrap phero-in">
    <nav class="crumbs" aria-label="Ruta"><a href="<?= url() ?>">Inicio</a><span>/</span><span>Preguntas frecuentes</span></nav>
    <h1>Preguntas frecuentes</h1>
    <p class="phero-sub"><?= e($c['faq_intro']) ?></p>
  </div>
</section>
<section class="sec">
  <div class="wrap faq-page">
    <nav class="faq-idx" aria-label="Temas">
      <?php foreach (array_keys($c['faq']) as $t): ?><a href="#<?= e(slug($t)) ?>"><?= e($t) ?></a><?php endforeach; ?>
    </nav>
    <div>
      <?php foreach ($c['faq'] as $t => $qs): ?>
        <div class="faq-g" id="<?= e(slug($t)) ?>">
          <h2><?= e($t) ?></h2>
          <div class="acc"><?php foreach ($qs as [$qq, $aa]): ?><details><summary><?= e($qq) ?><?= icon('plus', 18) ?></summary><p><?= e($aa) ?></p></details><?php endforeach; ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<script type="application/ld+json"><?php
$ents = [];
foreach ($c['faq'] as $qs) foreach ($qs as [$qq, $aa]) $ents[] = ['@type' => 'Question', 'name' => $qq, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $aa]];
echo json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $ents], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?></script>
<?= view('partials/cta', ['c' => $c]) ?>
