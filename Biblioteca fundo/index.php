<?php
// index.php
require 'db.php';

// busca livros com biografia e imagem para a pesquisa
$livros = $pdo->query("SELECT id, titulo, biografia, imagem FROM livros ORDER BY titulo")->fetchAll();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Biblioteca - Início</title>
  <link rel="stylesheet" href="styles.css">
  <style>
    .search-container {
        margin: 20px 0;
        position: relative;
        max-width: 400px;
    }
    #searchInput {
        width: 100%;
        padding: 8px;
        font-size: 16px;
    }
    .suggestions {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        border: 1px solid #ccc;
        background: #fff;
        max-height: 200px;
        overflow-y: auto;
        display: none;
        z-index: 10;
    }
    .suggestions div {
        padding: 8px;
        cursor: pointer;
    }
    .suggestions div:hover {
        background: #eee;
    }
    /* Botão e modal */
    #btnBio {
        margin-top: 10px;
        display: none;
        padding: 8px 12px;
        cursor: pointer;
        border: none;
        background-color: #007BFF;
        color: #fff;
        border-radius: 4px;
        font-size: 14px;
    }
    #modalBio {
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
      text-align: center;
    }
    .close {
      color: #aaa;
      float: right;
      font-size: 28px;
      font-weight: bold;
      cursor: pointer;
    }
    #imgLivroModal {
      margin-top: 15px;
      max-width: 200px;
      max-height: 300px;
      border: 1px solid #ccc;
      border-radius: 4px;
    }
  </style>
</head>
<body class="home-bg">
  <div class="container card fade-in">
    
    <header class="header">
      <h1 class="title">📚 Biblioteca Digital N.L.R</h1>
 
  
      <nav class="menu">
        <a class="menu-item" href="books.php">📘 Livros</a>
        <a class="menu-item" href="students.php">🎓 Alunos</a>
        <a class="menu-item" href="rent.php">📖 Alugar</a>
        <a class="menu-item" href="returns.php">🔄 Devoluções</a>
      </nav>
    </header>

    <section class="welcome">
      <h2>Bem-vindo(a) à Biblioteca National Library Records!</h2>
      <p>Gerencie livros, alunos, aluguéis e devoluções de forma prática e rápida.</p>

      <!-- Barra de pesquisa de livros -->
      <div class="search-container">
        <input type="text" id="searchInput" placeholder="🔍 Pesquise um livro...">
        <div id="suggestions" class="suggestions"></div>
        <button id="btnBio" type="button" onclick="abrirBio()">Ver Biografia</button>
      </div>
    </section>

  </div>

<!-- Modal de biografia -->
<div id="modalBio">
  <div class="modal-content">
    <span class="close" onclick="closeModal()">&times;</span>
    <h2 id="tituloLivro"></h2>
    <img id="imgLivroModal" src="" alt="Imagem do livro" style="display:none;">
    <p id="conteudoBio"></p>
  </div>
</div>

<script>
let livros = <?php echo json_encode($livros); ?>;
const searchInput = document.getElementById("searchInput");
const suggestions = document.getElementById("suggestions");
const btnBio = document.getElementById("btnBio");
const modal = document.getElementById("modalBio");
const tituloModal = document.getElementById("tituloLivro");
const conteudoModal = document.getElementById("conteudoBio");
const imgLivroModal = document.getElementById("imgLivroModal");

let livroSelecionado = null;

function abrirBio() {
    if (!livroSelecionado) return;
    tituloModal.textContent = livroSelecionado.titulo;
    conteudoModal.innerHTML = livroSelecionado.biografia.replace(/\n/g, "<br>");
    if (livroSelecionado.imagem) {
        imgLivroModal.src = livroSelecionado.imagem;
        imgLivroModal.style.display = "block";
    } else {
        imgLivroModal.style.display = "none";
    }
    modal.style.display = "block";
}
function closeModal() {
    modal.style.display = "none";
}
window.onclick = function(event) {
    if (event.target == modal) closeModal();
}

searchInput.addEventListener("input", () => {
    let query = searchInput.value.toLowerCase();
    suggestions.innerHTML = "";
    btnBio.style.display = "none";
    livroSelecionado = null;

    if (query.length === 0) {
        suggestions.style.display = "none";
        return;
    }

    let filtrados = livros.filter(l => l.titulo.toLowerCase().includes(query));

    if (filtrados.length === 0) {
        suggestions.style.display = "none";
        return;
    }

    filtrados.forEach(l => {
        let div = document.createElement("div");
        div.textContent = l.titulo;
        div.onclick = () => {
            searchInput.value = l.titulo;
            suggestions.style.display = "none";
            livroSelecionado = l;
            btnBio.style.display = "inline-block"; // mostra botão após selecionar
        };
        suggestions.appendChild(div);
    });

    suggestions.style.display = "block";    
   
});
</script>
    <p>
     
</footer>
</body>
</html>
<!-- Rodapé com desenvolvedores, Instagram e telefone com ícones -->
<footer style="text-align:center; margin-top:30px; padding:20px; background:#f5f5f5; color:#555; font-size:14px; border-top:1px solid #ddd;">
    <p><strong>Desenvolvido por:</strong> Luan Sampaio, Nathan Xavier, Ricassio Douglas, Lucas Celerino</p>
    <p>
        <span style="margin-right:10px;">📸 Instagram: 
               <a href="https://instagram.com/sampaioxz_" target="_blank">@sampaioxz_</a> | 
      <a href="https://instagram.com/ntn_xavier" target="_blank">@ntn_xavier</a> |
      <a href="https://instagram.com/santos_.78" target="_blank">@santos_.78</a>  |
      <a href="https://instagram.com/lucas_celerino" target="_blank">@lucas_celerino</a> |
       
    </p> <span style="margin-right:10px;">📞 Telefone: (11) 97414-7168 | (11) 95943-2855 |  (11) 98923-2790 | (11) 95087-8706</span>
    </p>