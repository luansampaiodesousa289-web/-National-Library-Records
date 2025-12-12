<?php
require 'db.php';
$msg = '';
$err = '';

// Adicionar aluno
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_student') {
        $nome = trim($_POST['nome']);
        $email = trim($_POST['email']);
        $telefone = trim($_POST['telefone']);

        $stmt = $pdo->prepare("INSERT INTO alunos (nome, email, telefone) VALUES (?, ?, ?)");
        $stmt->execute([$nome, $email, $telefone]);
        $msg = "Aluno cadastrado com sucesso!";
    } elseif ($_POST['action'] === 'delete_student') {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM alunos WHERE id = ?");
        $stmt->execute([$id]);
        $msg = "Aluno removido com sucesso!";
    } elseif ($_POST['action'] === 'edit_student') {
        $id = (int)$_POST['id'];
        $nome = trim($_POST['nome']);
        $email = trim($_POST['email']);
        $telefone = trim($_POST['telefone']);

        $stmt = $pdo->prepare("UPDATE alunos SET nome=?, email=?, telefone=? WHERE id=?");
        $stmt->execute([$nome, $email, $telefone, $id]);
        $msg = "Aluno atualizado com sucesso!";
    }
}

// Busca todos os alunos
$alunos = $pdo->query("SELECT * FROM alunos ORDER BY id DESC")->fetchAll();
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Alunos - Biblioteca</title>
<link rel="stylesheet" href="styles.css">
<style>
.btn-action { padding:4px 8px; margin:2px; font-size:12px; border-radius:4px; cursor:pointer; }
.btn-edit { background-color:#28a745; color:white; border:none; }
.btn-delete { background-color:#dc3545; color:white; border:none; }
/* Modal */
.modal { display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; overflow:auto; background:rgba(0,0,0,0.5);}
.modal-content { background:#fff; margin:50px auto; padding:20px; border-radius:8px; width:80%; max-width:400px; position:relative;}
.close { position:absolute; top:10px; right:15px; font-size:24px; font-weight:bold; cursor:pointer; }
</style>
</head>
<body>
<div class="container">
    <header>
        <h2>Alunos</h2>
        <nav><a href="index.php">Voltar</a></nav>
    </header>

    <?php if($msg): ?><p class="success"><?=htmlspecialchars($msg)?></p><?php endif; ?>
    <?php if($err): ?><p class="error"><?=htmlspecialchars($err)?></p><?php endif; ?>

    <h3>Adicionar Aluno</h3>
    <form method="post">
        <input type="hidden" name="action" value="add_student">
        <label>Nome</label>
        <input name="nome" required>
        <label>Email</label>
        <input name="email" type="email">
        <label>Telefone</label>
        <input name="telefone">
        <button class="btn" type="submit">Salvar</button>
    </form>

    <h3>Lista de Alunos</h3>
    <table border="1" cellpadding="6" cellspacing="0">
        <tr><th>ID</th><th>Nome</th><th>Email</th><th>Telefone</th><th>Ações</th></tr>
        <?php foreach($alunos as $a): ?>
        <tr>
            <td><?=$a['id']?></td>
            <td><?=htmlspecialchars($a['nome'])?></td>
            <td><?=htmlspecialchars($a['email'])?></td>
            <td><?=htmlspecialchars($a['telefone'])?></td>
            <td>
                <button class="btn-action btn-edit" onclick='openModal(<?=json_encode($a)?>)'>Editar</button>
                <form method="post" style="display:inline;" onsubmit="return confirm('Deseja remover este aluno?');">
                    <input type="hidden" name="action" value="delete_student">
                    <input type="hidden" name="id" value="<?=$a['id']?>">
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
        <h3>Editar Aluno</h3>
        <form method="post" id="formEdit">
            <input type="hidden" name="action" value="edit_student">
            <input type="hidden" name="id" id="editId">
            <label>Nome</label><input name="nome" id="editNome" required>
            <label>Email</label><input name="email" id="editEmail" type="email">
            <label>Telefone</label><input name="telefone" id="editTelefone">
            <button class="btn" type="submit">Salvar Alterações</button>
        </form>
    </div>
</div>

<script>
function openModal(aluno) {
    document.getElementById('editId').value = aluno.id;
    document.getElementById('editNome').value = aluno.nome;
    document.getElementById('editEmail').value = aluno.email;
    document.getElementById('editTelefone').value = aluno.telefone;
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
