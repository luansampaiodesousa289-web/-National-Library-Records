<?php
require 'db.php';
$msg = '';
$err = '';

// Adicionar livro
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_book') {
        $titulo = trim($_POST['titulo']);
        $autor = trim($_POST['autor']);
        $isbn = trim($_POST['isbn']);
        $quantidade = max(1, (int)$_POST['quantidade']);
        $biografia = trim($_POST['biografia']);
        $imagemPath = null;

        if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
            $extensao = strtolower(pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION));
            $permitidos = ['jpg','jpeg','png','gif'];
            if (in_array($extensao, $permitidos)) {
                $pasta = 'uploads/';
                if (!is_dir($pasta)) mkdir($pasta, 0755, true);
                $nomeArquivo = uniqid() . '.' . $extensao;
                $caminhoCompleto = $pasta . $nomeArquivo;
                move_uploaded_file($_FILES['imagem']['tmp_name'], $caminhoCompleto);
                $imagemPath = $caminhoCompleto;
            } else {
                $err = "Formato de imagem não permitido. Use JPG, PNG ou GIF.";
            }
        }

        if (!$err) {
            $stmt = $pdo->prepare("INSERT INTO livros (titulo, autor, isbn, quantidade, biografia, imagem) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$titulo, $autor, $isbn, $quantidade, $biografia, $imagemPath]);
            $msg = "Livro adicionado com sucesso!";
        }
    } elseif ($_POST['action'] === 'delete_book') {
        $id = (int)$_POST['id'];
        $stmtImg = $pdo->prepare("SELECT imagem FROM livros WHERE id = ?");
        $stmtImg->execute([$id]);
        $livroImg = $stmtImg->fetchColumn();
        if ($livroImg && file_exists($livroImg)) unlink($livroImg);
        $stmt = $pdo->prepare("DELETE FROM livros WHERE id = ?");
        $stmt->execute([$id]);
        $msg = "Livro removido com sucesso!";
    } elseif ($_POST['action'] === 'edit_book') {
        $id = (int)$_POST['id'];
        $titulo = trim($_POST['titulo']);
        $autor = trim($_POST['autor']);
        $isbn = trim($_POST['isbn']);
        $quantidade = max(1, (int)$_POST['quantidade']);
        $biografia = trim($_POST['biografia']);
        $imagemPath = $_POST['imagemAtual'] ?? null;

        if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
            $extensao = strtolower(pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION));
            $permitidos = ['jpg','jpeg','png','gif'];
            if (in_array($extensao, $permitidos)) {
                $pasta = 'uploads/';
                if (!is_dir($pasta)) mkdir($pasta, 0755, true);
                $nomeArquivo = uniqid() . '.' . $extensao;
                $caminhoCompleto = $pasta . $nomeArquivo;
                move_uploaded_file($_FILES['imagem']['tmp_name'], $caminhoCompleto);
                if ($imagemPath && file_exists($imagemPath)) unlink($imagemPath);
                $imagemPath = $caminhoCompleto;
            } else {
                $err = "Formato de imagem não permitido.";
            }
        }

        if (!$err) {
            $stmt = $pdo->prepare("UPDATE livros SET titulo=?, autor=?, isbn=?, quantidade=?, biografia=?, imagem=? WHERE id=?");
            $stmt->execute([$titulo, $autor, $isbn, $quantidade, $biografia, $imagemPath, $id]);
            $msg = "Livro atualizado com sucesso!";
        }
    }
}

// Busca todos os livros
$livros = $pdo->query("SELECT * FROM livros ORDER BY id DESC")->fetchAll();
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Livros - Biblioteca</title>
<link rel="stylesheet" href="styles.css">
<style>
    .btn-action { padding:4px 8px; margin:2px; font-size:12px; border-radius:4px; cursor:pointer; }
    .btn-edit { background-color:#28a745; color:white; border:none; }
    .btn-delete { background-color:#dc3545; color:white; border:none; }
    /* Modal */
    .modal { display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; overflow:auto; background:rgba(0,0,0,0.5);}
    .modal-content { background:#fff; margin:50px auto; padding:20px; border-radius:8px; width:80%; max-width:500px; position:relative;}
    .close { position:absolute; top:10px; right:15px; font-size:24px; font-weight:bold; cursor:pointer; }
</style>
</head>
<body>
<div class="container">
    <header>
        <h2>Livros</h2>
        <nav><a href="index.php">Voltar</a></nav>
    </header>

    <?php if($msg): ?><p class="success"><?=htmlspecialchars($msg)?></p><?php endif; ?>
    <?php if($err): ?><p class="error"><?=htmlspecialchars($err)?></p><?php endif; ?>

    <h3>Adicionar Livro</h3>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="action" value="add_book">
        <label>Título</label><input name="titulo" required>
        <label>Autor</label><input name="autor">
        <label>ISBN</label><input name="isbn">
        <label>Quantidade</label><input name="quantidade" type="number" value="1" min="1">
        <label>Biografia</label><textarea name="biografia" rows="4"></textarea>
        <label>Imagem do Livro</label><input type="file" name="imagem" accept=".jpg,.jpeg,.png,.gif">
        <button class="btn" type="submit">Salvar</button>
    </form>

    <h3>Lista de Livros</h3>
    <table border="1" cellpadding="6" cellspacing="0">
    <tr><th>ID</th><th>Título</th><th>Autor</th><th>Qtd</th><th>Biografia</th><th>Imagem</th><th>Ações</th></tr>
    <?php foreach($livros as $l): ?>
    <tr>
        <td><?=$l['id']?></td>
        <td><?=htmlspecialchars($l['titulo'])?></td>
        <td><?=htmlspecialchars($l['autor'])?></td>
        <td><?=$l['quantidade']?></td>
        <td><?=htmlspecialchars($l['biografia'])?></td>
        <td>
            <?php if($l['imagem']): ?>
                <img src="<?=htmlspecialchars($l['imagem'])?>" style="max-width:80px; max-height:100px;">
            <?php else: ?> - <?php endif; ?>
        </td>
        <td>
            <button class="btn-action btn-edit" onclick="openModal(<?=htmlspecialchars(json_encode($l))?>)">Editar</button>
            <form method="post" style="display:inline;" onsubmit="return confirm('Deseja remover este livro?');">
                <input type="hidden" name="action" value="delete_book">
                <input type="hidden" name="id" value="<?=$l['id']?>">
                <button type="submit" class="btn-action btn-delete">Remover</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    </table>
</div>

<!-- Modal de edição -->
<div id="modalEdit" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <h3>Editar Livro</h3>
        <form method="post" enctype="multipart/form-data" id="formEdit">
            <input type="hidden" name="action" value="edit_book">
            <input type="hidden" name="id" id="editId">
            <input type="hidden" name="imagemAtual" id="imagemAtual">
            <label>Título</label><input name="titulo" id="editTitulo" required>
            <label>Autor</label><input name="autor" id="editAutor">
            <label>ISBN</label><input name="isbn" id="editISBN">
            <label>Quantidade</label><input name="quantidade" type="number" id="editQuantidade" min="1">
            <label>Biografia</label><textarea name="biografia" rows="4" id="editBiografia"></textarea>
            <label>Imagem do Livro</label>
            <input type="file" name="imagem" accept=".jpg,.jpeg,.png,.gif">
            <div id="imagemAtualPreview"></div>
            <button class="btn" type="submit">Salvar Alterações</button>
        </form>
    </div>
</div>

<script>
function openModal(livro) {
    document.getElementById('editId').value = livro.id;
    document.getElementById('editTitulo').value = livro.titulo;
    document.getElementById('editAutor').value = livro.autor;
    document.getElementById('editISBN').value = livro.isbn;
    document.getElementById('editQuantidade').value = livro.quantidade;
    document.getElementById('editBiografia').value = livro.biografia;
    document.getElementById('imagemAtual').value = livro.imagem || '';
    document.getElementById('imagemAtualPreview').innerHTML = livro.imagem ? `<p>Imagem atual:</p><img src="${livro.imagem}" style="max-width:150px; max-height:200px;">` : '';
    document.getElementById('modalEdit').style.display = 'block';
}
function closeModal() {
    document.getElementById('modalEdit').style.display = 'none';
}
window.onclick = function(event) {
    if (event.target == document.getElementById('modalEdit')) closeModal();
}
</script>

</body>
</html>
