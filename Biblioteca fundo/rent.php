<?php
require 'db.php';
$msg = '';
$err = '';

// Processa o aluguel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'rent') {
    $livro_id = (int)$_POST['livro_id'];
    $aluno_id = (int)$_POST['aluno_id'];
    $data_aluguel = $_POST['data_aluguel'];
    $data_devolucao = $_POST['data_devolucao'];

    if (empty($livro_id) || empty($aluno_id) || empty($data_aluguel) || empty($data_devolucao)) {
        $err = "Preencha todos os campos.";
    } elseif ($data_devolucao < $data_aluguel) {
        $err = "Data de devolução não pode ser anterior à data de aluguel.";
    } else {
        $stmt = $pdo->prepare("SELECT quantidade FROM livros WHERE id = ?");
        $stmt->execute([$livro_id]);
        $livro = $stmt->fetch();
        if (!$livro) {
            $err = "Livro não encontrado.";
        } elseif ($livro['quantidade'] <= 0) {
            $err = "Livro indisponível no momento.";
        } else {
            $ins = $pdo->prepare("INSERT INTO alugueis (livro_id, aluno_id, data_aluguel, data_devolucao)
            VALUES (?, ?, ?, ?)");
            $ins->execute([$livro_id, $aluno_id, $data_aluguel, $data_devolucao]);

            $upd = $pdo->prepare("UPDATE livros SET quantidade = quantidade - 1 WHERE id = ?");
            $upd->execute([$livro_id]);

            $msg = "Aluguel registrado com sucesso!";
        }
    }
}

// Busca livros e alunos, agora incluindo a imagem
$livros = $pdo->query("SELECT id, titulo, quantidade, biografia, imagem FROM livros ORDER BY titulo")->fetchAll();
$alunos = $pdo->query("SELECT id, nome FROM alunos ORDER BY nome")->fetchAll();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Alugar Livro - Biblioteca</title>
  <link rel="stylesheet" href="styles.css">

<style>
.sugestoes {
    border: 1px solid #ccc;
    background: white;
    max-height: 200px;
    overflow-y: auto;
    position: absolute;
    width: 95%;
    display: none;
    z-index: 10;
}
.sugestoes div {
    padding: 8px;
    cursor: pointer;
}
.sugestoes div:hover {
    background: #eee;
}
.modal {
  display: none; 
  position: fixed; 
  z-index: 1000; 
  padding-top: 100px; 
  left: 0; top: 0;
  width: 100%; height: 100%;
  overflow: auto; 
  background-color: rgba(0,0,0,0.5);
}
.modal-content {
  background-color: #fff;
  margin: auto;
  padding: 20px;
  border-radius: 8px;
  width: 80%;
  max-width: 600px;
}
.close {
  color: #aaa;
  float: right;
  font-size: 28px;
  font-weight: bold;
  cursor: pointer;
}
#btnBio {
    margin-top: 15px;
    display: none;
}
#imgLivro {
    margin-top: 10px;
    max-width: 150px;
    max-height: 200px;
    display: none;
    border: 1px solid #ccc;
    border-radius: 4px;
}
</style>

</head>
<body>
  <div class="container">
    <header>
      <h2>Alugar Livro</h2>
      <nav><a href="index.php">Voltar</a></nav>
    </header>

    <?php if($msg): ?><p class="success"><?=htmlspecialchars($msg)?></p><?php endif; ?>
    <?php if($err): ?><p class="error"><?=htmlspecialchars($err)?></p><?php endif; ?>

    <form method="post">
      <input type="hidden" name="action" value="rent">

      <label>Aluno</label>
      <select name="aluno_id" required>
        <option value="">-- selecionar --</option>
        <?php foreach($alunos as $a): ?>
          <option value="<?=$a['id']?>"><?=htmlspecialchars($a['nome'])?></option>
        <?php endforeach; ?>
      </select>

      <label>Livro</label>
      <input type="text" id="buscaLivro" placeholder="Digite o nome do livro..." autocomplete="off" required>
      <input type="hidden" name="livro_id" id="livro_id">
      <div id="listaLivros" class="sugestoes"></div>

      <label>Data de aluguel</label>
      <input type="date" name="data_aluguel" required value="<?=date('Y-m-d')?>">

      <label>Data prevista de devolução</label>
      <input type="date" name="data_devolucao" required>

      <button class="btn" type="submit">Registrar aluguel</button>
      <button type="button" class="btn" id="btnBio" onclick="abrirBio()">Ver Biografia</button>
      <br>
      <img id="imgLivro" src="" alt="Imagem do livro">
    </form>
  </div>

<!-- Modal de biografia -->
<div id="modalBio" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closeModal()">&times;</span>
    <h2 id="tituloLivro"></h2>
    <p id="conteudoBio"></p>
  </div>
</div>

<script>
let livros = <?php echo json_encode($livros); ?>;
const input = document.getElementById("buscaLivro");
const lista = document.getElementById("listaLivros");
const livro_id = document.getElementById("livro_id");
const btnBio = document.getElementById("btnBio");
const imgLivro = document.getElementById("imgLivro");

const modal = document.getElementById("modalBio");
const tituloModal = document.getElementById("tituloLivro");
const conteudoModal = document.getElementById("conteudoBio");

let livroSelecionado = null;

function abrirBio() {
    if (!livroSelecionado) return;
    tituloModal.textContent = livroSelecionado.titulo;
    conteudoModal.innerHTML = livroSelecionado.biografia.replace(/\n/g, "<br>");
    modal.style.display = "block";
}
function closeModal() {
    modal.style.display = "none";
}
window.onclick = function(event) {
    if (event.target == modal) closeModal();
}

input.addEventListener("input", () => {
    let texto = input.value.toLowerCase();
    lista.innerHTML = "";
    btnBio.style.display = "none";
    imgLivro.style.display = "none";

    if (texto.length === 0) {
        lista.style.display = "none";
        return;
    }

    let filtrados = livros.filter(l => 
        l.titulo.toLowerCase().includes(texto)
    );

    if (filtrados.length === 0) {
        lista.style.display = "none";
        return;
    }

    filtrados.forEach(l => {
        let div = document.createElement("div");
        div.textContent = `${l.titulo} (${l.quantidade} disponíveis)`;
        div.onclick = () => {
            input.value = l.titulo;
            livro_id.value = l.id;
            livroSelecionado = l;
            lista.style.display = "none";
            btnBio.style.display = "inline-block";
            // mostra imagem
            if (l.imagem) {
                imgLivro.src = l.imagem;
                imgLivro.style.display = "block";
            } else {
                imgLivro.style.display = "none";
            }
        };
        lista.appendChild(div);
    });

    lista.style.display = "block";
});
</script>

</body>
</html>
