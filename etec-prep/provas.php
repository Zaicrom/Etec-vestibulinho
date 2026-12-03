<?php
require_once __DIR__ . '/includes/funcoes.php';

$provas = db()->query(
    'SELECT p.*, (SELECT COUNT(*) FROM comentarios c WHERE c.prova_id = p.id) AS total_comentarios
     FROM provas p ORDER BY p.ano DESC'
)->fetchAll();

$titulo = 'Provas e gabaritos';
$pagina = 'provas';
require __DIR__ . '/includes/header.php';
?>
<section class="faixa">
  <div class="container"><h1>Provas e gabaritos</h1></div>
</section>

<div class="container">
  <p class="intro">Aprenda com as experiências passadas! Consulte as últimas provas do Vestibulinho da Etec e os respectivos gabaritos.</p>

  <?php if (!$provas): ?>
    <p class="vazio">Nenhuma prova cadastrada ainda.</p>
  <?php endif; ?>

  <?php foreach ($provas as $p): ?>
    <article class="prova-item">
      <h2><a href="<?= url('prova.php?id=' . (int)$p['id']) ?>"><?= e(rotulo_prova($p)) ?></a></h2>
      <?php if ($p['data_exame']): ?>
        <p class="meta">Prova aplicada em <?= e(date('d/m/Y', strtotime($p['data_exame']))) ?></p>
      <?php endif; ?>
      <ul class="links-seta">
        <li>
          <?php if ($p['arquivo_prova']): ?>
            <a href="<?= e(link_arquivo($p['arquivo_prova'])) ?>" target="_blank" rel="noopener">Prova</a>
          <?php else: ?><span class="indisp">Prova ainda não disponível</span><?php endif; ?>
        </li>
        <li>
          <?php if ($p['arquivo_gabarito']): ?>
            <a href="<?= e(link_arquivo($p['arquivo_gabarito'])) ?>" target="_blank" rel="noopener">Gabarito</a>
          <?php else: ?><span class="indisp">Gabarito ainda não disponível</span><?php endif; ?>
        </li>
        <li><a href="<?= url('prova.php?id=' . (int)$p['id']) ?>#comentarios">Comentários (<?= (int)$p['total_comentarios'] ?>)</a></li>
      </ul>
    </article>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
