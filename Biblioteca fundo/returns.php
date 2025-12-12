<?php
require 'db.php';
$msg = '';

// marcar devolução
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_id'])) {
    $id = (int)$_POST['return_id'];
    // buscar aluguel
    $stmt = $pdo->prepare("SELECT livro_id, devolvido FROM alugueis WHERE id = ?");
    $stmt->execute([$id]);
    $al = $stmt->fetch();
    if ($al && !$al['devolvido']) {
        // marcar devolvido
        $pdo->prepare("UPDATE alugueis SET devolvido = 1 WHERE id = ?")->execute([$id]);
        // aumentar quantidade do livro
        $pdo->prepare("UPDATE livros SET quantidade = quantidade + 1 WHERE id = ?")->execute([$al['livro_id']]);
        $msg = "Devolução registrada com sucesso.";
    } else {
        $msg = "Aluguel não encontrado ou já devolvido.";
    }
}

// listar alugueis (único join para dados)
$alugueis = $pdo->query("
  SELECT a.*, l.titulo AS livro_titulo, s.nome AS aluno_nome
  FROM alugueis a
  JOIN livros l ON a.livro_id = l.id
  JOIN alunos s ON a.aluno_id = s.id
  ORDER BY a.devolvido ASC, a.data_devolucao ASC
")->fetchAll();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Aluguéis / Devoluções - Biblioteca</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <div class="container">
    <header>
      <h2>Aluguéis / Devoluções</h2>
      <nav><a href="index.php">Voltar</a></nav>
    </header>

    <?php if($msg): ?><p class="success"><?=htmlspecialchars($msg)?></p><?php endif; ?>

    <table>
      <tr><th>ID</th><th>Livro</th><th>Aluno</th><th>Aluguel</th><th>Devolução prevista</th><th>Status</th><th>Ação</th></tr>
      <?php foreach($alugueis as $r): ?>
      <tr>
        <td><?=$r['id']?></td>
        <td><?=htmlspecialchars($r['livro_titulo'])?></td>
        <td><?=htmlspecialchars($r['aluno_nome'])?></td>
        <td><?=$r['data_aluguel']?></td>
        <td><?=$r['data_devolucao']?></td>
        <td><?= $r['devolvido'] ? 'Devolvido' : 'Em aberto' ?></td>
        <td>
          <?php if(!$r['devolvido']): ?>
            <form method="post" style="display:inline">
              <input type="hidden" name="return_id" value="<?=$r['id']?>">
              <button class="btn secondary" type="submit">Registrar devolução</button>
            </form>
          <?php else: ?>
            <span class="small">--</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
</body>
</html>
