<?php
require_once __DIR__ . '/../includes/funcoes.php';
exigir_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        flash('erro', 'Sessão expirada. Tente de novo.');
        redirecionar('admin/provas.php');
    }
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'adicionar') {
        $ano   = (int)($_POST['ano'] ?? 0);
        $data  = trim($_POST['data_exame'] ?? '');
        $novos = [];
        $arq   = [];

        try {
            if ($ano < 2000 || $ano > (int)date('Y') + 2) throw new RuntimeException('Ano inválido.');
            if ($data !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) throw new RuntimeException('Data do exame inválida.');

            foreach (['prova', 'gabarito'] as $campo) {
                $valor = salvar_pdf('arquivo_' . $campo);
                if ($valor !== null) {
                    $novos[] = $valor;
                } else {
                    $link = trim($_POST['url_' . $campo] ?? '');
                    if ($link !== '' && !filter_var($link, FILTER_VALIDATE_URL)) {
                        throw new RuntimeException('O link do ' . $campo . ' não é válido.');
                    }
                    $valor = $link !== '' ? $link : null;
                }
                $arq[$campo] = $valor;
            }

            $ins = db()->prepare('INSERT INTO provas (ano, data_exame, arquivo_prova, arquivo_gabarito) VALUES (?, ?, ?, ?)');
            $ins->execute([$ano, $data !== '' ? $data : null, $arq['prova'], $arq['gabarito']]);
            flash('ok', 'Prova cadastrada.');
        } catch (PDOException $ex) {
            foreach ($novos as $n) apagar_arquivo_local($n);
            flash('erro', $ex->getCode() === '23000'
                ? 'Já existe uma prova cadastrada para esse ano.'
                : 'Erro ao salvar no banco de dados.');
        } catch (RuntimeException $ex) {
            foreach ($novos as $n) apagar_arquivo_local($n);
            flash('erro', $ex->getMessage());
        }
    }

    if ($acao === 'excluir') {
        $pid = (int)($_POST['prova_id'] ?? 0);
        $st = db()->prepare('SELECT * FROM provas WHERE id = ?');
        $st->execute([$pid]);
        if ($p = $st->fetch()) {
            apagar_arquivo_local($p['arquivo_prova']);
            apagar_arquivo_local($p['arquivo_gabarito']);
            $del = db()->prepare('DELETE FROM provas WHERE id = ?');
            $del->execute([$pid]);
            flash('ok', 'Prova removida.');
        }
    }
    redirecionar('admin/provas.php');
}

$provas = db()->query('SELECT * FROM provas ORDER BY ano DESC')->fetchAll();

$titulo = 'Gerenciar provas';
$pagina = 'admin';
require __DIR__ . '/../includes/header.php';
?>
<section class="faixa"><div class="container"><h1>Gerenciar provas</h1></div></section>

<div class="container duas-colunas">
  <section>
    <h2>Cadastrar prova do 1º semestre</h2>
    <form method="post" enctype="multipart/form-data" class="formulario">
      <?= csrf_campo() ?>
      <input type="hidden" name="acao" value="adicionar">

      <label for="ano">Ano do vestibulinho</label>
      <input id="ano" type="number" name="ano" min="2000" max="<?= (int)date('Y') + 2 ?>" value="<?= (int)date('Y') + 1 ?>" required>

      <label for="data_exame">Data em que a prova foi aplicada (opcional)</label>
      <input id="data_exame" type="date" name="data_exame">

      <label for="arquivo_prova">Prova (PDF, até 10 MB)</label>
      <input id="arquivo_prova" type="file" name="arquivo_prova" accept="application/pdf">
      <label for="url_prova">ou link da prova</label>
      <input id="url_prova" type="url" name="url_prova" placeholder="https://">

      <label for="arquivo_gabarito">Gabarito (PDF, até 10 MB)</label>
      <input id="arquivo_gabarito" type="file" name="arquivo_gabarito" accept="application/pdf">
      <label for="url_gabarito">ou link do gabarito</label>
      <input id="url_gabarito" type="url" name="url_gabarito" placeholder="https://">

      <button class="botao botao-escuro" type="submit">Cadastrar prova</button>
    </form>
  </section>

  <section>
    <h2>Provas cadastradas</h2>
    <?php if (!$provas): ?><p class="vazio">Nenhuma prova ainda.</p><?php endif; ?>
    <ul class="lista-simples">
      <?php foreach ($provas as $p): ?>
        <li class="linha-admin">
          <div>
            <a href="<?= url('prova.php?id=' . (int)$p['id']) ?>"><?= e(rotulo_prova($p)) ?></a>
            <span class="meta">prova: <?= $p['arquivo_prova'] ? 'sim' : 'não' ?>, gabarito: <?= $p['arquivo_gabarito'] ? 'sim' : 'não' ?></span>
          </div>
          <form method="post" onsubmit="return confirm('Remover esta prova e os comentários dela?');">
            <?= csrf_campo() ?>
            <input type="hidden" name="acao" value="excluir">
            <input type="hidden" name="prova_id" value="<?= (int)$p['id'] ?>">
            <button class="botao-texto" type="submit">Remover</button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
