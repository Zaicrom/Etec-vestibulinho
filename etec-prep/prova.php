<?php
require_once __DIR__ . '/includes/funcoes.php';

$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT * FROM provas WHERE id = ?');
$st->execute([$id]);
$prova = $st->fetch();
if (!$prova) {
    http_response_code(404);
    exit('Prova não encontrada.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        flash('erro', 'Sessão expirada. Tente de novo.');
        redirecionar('prova.php?id=' . $id);
    }
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'comentar') {
        $texto = trim($_POST['texto'] ?? '');
        $autor = usuario() ? usuario()['nome'] : trim($_POST['autor'] ?? '');
        $autor = $autor !== '' ? mb_substr($autor, 0, 80) : 'Anônimo';
        if (mb_strlen($texto) < 3 || mb_strlen($texto) > 1000) {
            flash('erro', 'O comentário precisa ter entre 3 e 1000 caracteres.');
        } else {
            $ins = db()->prepare('INSERT INTO comentarios (prova_id, autor, texto) VALUES (?, ?, ?)');
            $ins->execute([$id, $autor, $texto]);
            flash('ok', 'Comentário publicado.');
        }
    } elseif ($acao === 'excluir_comentario' && eh_admin()) {
        $del = db()->prepare('DELETE FROM comentarios WHERE id = ? AND prova_id = ?');
        $del->execute([(int)($_POST['comentario_id'] ?? 0), $id]);
        flash('ok', 'Comentário removido.');
    }
    redirecionar('prova.php?id=' . $id . '#comentarios');
}

$st = db()->prepare('SELECT * FROM comentarios WHERE prova_id = ? ORDER BY criado_em DESC');
$st->execute([$id]);
$comentarios = $st->fetchAll();

$titulo = rotulo_prova($prova);
$pagina = 'provas';
require __DIR__ . '/includes/header.php';
?>
<section class="faixa">
  <div class="container"><h1><?= e(rotulo_prova($prova)) ?></h1></div>
</section>

<div class="container estreito">
  <p><a href="<?= url('provas.php') ?>">Voltar para as provas e gabaritos</a></p>

  <?php if ($prova['data_exame']): ?>
    <p class="intro">Prova aplicada em <?= e(date('d/m/Y', strtotime($prova['data_exame']))) ?>.</p>
  <?php endif; ?>
  <ul class="links-seta">
    <li>
      <?php if ($prova['arquivo_prova']): ?>
        <a href="<?= e(link_arquivo($prova['arquivo_prova'])) ?>" target="_blank" rel="noopener">Abrir a prova</a>
      <?php else: ?><span class="indisp">Prova ainda não disponível</span><?php endif; ?>
    </li>
    <li>
      <?php if ($prova['arquivo_gabarito']): ?>
        <a href="<?= e(link_arquivo($prova['arquivo_gabarito'])) ?>" target="_blank" rel="noopener">Abrir o gabarito</a>
      <?php else: ?><span class="indisp">Gabarito ainda não disponível</span><?php endif; ?>
    </li>
  </ul>

  <section id="comentarios">
    <h2>Comentários (<?= count($comentarios) ?>)</h2>
    <p class="intro">Conte como foi a prova, quais assuntos mais caíram e o que você faria diferente.</p>

    <form method="post" class="formulario">
      <?= csrf_campo() ?>
      <input type="hidden" name="acao" value="comentar">
      <?php if (!usuario()): ?>
        <label for="autor">Seu nome (opcional)</label>
        <input id="autor" name="autor" maxlength="80">
      <?php endif; ?>
      <label for="texto">Comentário</label>
      <textarea id="texto" name="texto" rows="4" maxlength="1000" required></textarea>
      <button class="botao botao-escuro" type="submit">Publicar comentário</button>
    </form>

    <?php if (!$comentarios): ?>
      <p class="vazio">Nenhum comentário ainda. Escreva o primeiro.</p>
    <?php endif; ?>

    <?php foreach ($comentarios as $c): ?>
      <article class="comentario">
        <header><strong><?= e($c['autor']) ?></strong> <span class="meta"><?= e(tempo_atras($c['criado_em'])) ?></span></header>
        <p><?= texto_com_quebras($c['texto']) ?></p>
        <?php if (eh_admin()): ?>
          <form method="post" onsubmit="return confirm('Remover este comentário?');">
            <?= csrf_campo() ?>
            <input type="hidden" name="acao" value="excluir_comentario">
            <input type="hidden" name="comentario_id" value="<?= (int)$c['id'] ?>">
            <button class="botao-texto" type="submit">Remover</button>
          </form>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
