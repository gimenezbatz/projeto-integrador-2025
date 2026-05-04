<?php
require_once 'db_connection.php';

// Pega IDs para destacar
$highlight_id = isset($_GET['highlight']) ? intval($_GET['highlight']) : null;
$highlight_all_ids = [];
if (isset($_GET['highlight_all'])) {
    $highlight_all_ids = array_map('intval', explode(',', $_GET['highlight_all']));
}

// 
//excluir
if (isset($_GET['excluir'])) {
    $id = intval($_GET['excluir']);
    $conn->query("DELETE FROM Produtos WHERE id_produto = $id");
    header("Location: produtos.php");
    exit;
}

//adicionar em post
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['nome_produto'])) {
    $nome = $_POST['nome_produto'];
    $preco = $_POST['preco_uni'];
    $quantidade = $_POST['quantidade'];
    $id_fornecedor = $_POST['id_fornecedor'];

    $sql = "INSERT INTO Produtos (nome_produto, preco_uni, quantidade, id_fornecedor) 
            VALUES ('$nome', '$preco', '$quantidade', '$id_fornecedor')";
    $conn->query($sql);
    header("Location: produtos.php");
    exit;
}

// Lógica de Ordenação
$sort_options = [
    'id_produto' => 'p.id_produto',
    'nome_produto' => 'p.nome_produto',
    'quantidade' => 'p.quantidade',
    'nome_fornecedor' => 'f.nome_fornecedor'
];

$sort_column = isset($_GET['sort']) && array_key_exists($_GET['sort'], $sort_options) ? $sort_options[$_GET['sort']] : 'p.nome_produto';
$sort_order = isset($_GET['order']) && in_array(strtoupper($_GET['order']), ['ASC', 'DESC']) ? strtoupper($_GET['order']) : 'ASC';

//pesquisa fornecedores e produtos
$fornecedores = $conn->query("SELECT id_fornecedor, nome_fornecedor FROM Fornecedores ORDER BY nome_fornecedor ASC");
$sql_produtos = "
    SELECT p.id_produto, p.nome_produto, p.preco_uni, p.quantidade, f.nome_fornecedor
    FROM Produtos p
    LEFT JOIN Fornecedores f ON p.id_fornecedor = f.id_fornecedor
    ORDER BY $sort_column $sort_order
";
$result = $conn->query($sql_produtos);

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Produtos - Sistema de Estoque</title>
    <link rel="stylesheet" href="../css/estilo.css">
</head>
<body>
    <header class="main-header">
        <div class="container header-container">
            <a href="../index.php" class="logo">EstoqueCenter</a>
            <nav class="main-nav">
                <a href="clientes.php">Clientes</a>
                <a href="produtos.php" class="active">Produtos</a>
                <a href="pedidos.php">Pedidos</a>
                <a href="fornecedores.php">Fornecedores</a>
            </nav>
        </div>
    </header>
    <div class="container">

<div class="caixa formulario">
  <h2>Cadastro de produtos</h2>
  <form method="POST" class="formulario-clientes">
    <div class="linha">
      <div class="campo">
        <label>Nome do Produto</label>
        <input type="text" name="nome_produto" required>
      </div>
      <div class="campo">
        <label>Preço Unitário (R$)</label>
        <input type="number" step="0.01" name="preco_uni" required>
      </div>
    </div>
    <div class="linha">
      <div class="campo">
        <label>Quantidade</label>
        <input type="number" name="quantidade" min="0" required>
      </div>
      <div class="campo">
        <label>Fornecedor</label>
        <select name="id_fornecedor" required>
          <option value="">Selecione</option>
          <?php while ($f = $fornecedores->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($f['id_fornecedor']) ?>"><?= htmlspecialchars($f['nome_fornecedor']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
    </div>
    <div class="linha">
      <button type="submit" class="botao azul">Enviar</button>
    </div>
  </form>
</div>

<div class="caixa tabela-produtos">
  <h2>Lista de produtos</h2>

  <form method="GET" action="produtos.php" class="form-ordenacao">
      <label for="sort">Ordenar por:</label>
      <select name="sort" id="sort">
          <option value="nome_produto" <?= ($_GET['sort'] ?? 'nome_produto') == 'nome_produto' ? 'selected' : '' ?>>Nome</option>
          <option value="id_produto" <?= ($_GET['sort'] ?? '') == 'id_produto' ? 'selected' : '' ?>>ID</option>
          <option value="quantidade" <?= ($_GET['sort'] ?? '') == 'quantidade' ? 'selected' : '' ?>>Quantidade</option>
          <option value="nome_fornecedor" <?= ($_GET['sort'] ?? '') == 'nome_fornecedor' ? 'selected' : '' ?>>Fornecedor</option>
      </select>

      <label for="order">Ordem:</label>
      <select name="order" id="order">
          <option value="ASC" <?= ($_GET['order'] ?? 'ASC') == 'ASC' ? 'selected' : '' ?>>Crescente</option>
          <option value="DESC" <?= ($_GET['order'] ?? '') == 'DESC' ? 'selected' : '' ?>>Decrescente</option>
      </select>
      <button type="submit" class="botao cinza">Ordenar</button>
  </form>

  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Produto</th>
        <th>Preço Unitário</th>
        <th>Quantidade</th>
        <th>Fornecedor</th>
        <th>Ações</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <?php
          $is_highlighted = ($highlight_id && $row['id_produto'] == $highlight_id) || 
                            (!empty($highlight_all_ids) && in_array($row['id_produto'], $highlight_all_ids));
        ?>
        <tr id="produto-<?= $row['id_produto'] ?>" class="<?= $is_highlighted ? 'highlight-row' : '' ?>">
          <td><?= htmlspecialchars($row['id_produto']) ?></td>
          <td><?= htmlspecialchars($row['nome_produto']) ?></td>
          <td>R$ <?= number_format($row['preco_uni'], 2, ',', '.') ?></td>
          <td><?= htmlspecialchars($row['quantidade']) ?></td>
          <td><?= htmlspecialchars($row['nome_fornecedor']) ?: 'Não informado' ?></td>
          <td>
            <a href="produtos.php?excluir=<?= $row['id_produto'] ?>" class="noselect"
              onclick="return confirm('Tem certeza que deseja excluir este produto?')">
              <span class="text">Excluir</span>
              <span class="icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                  <path
                    d="M24 20.188l-8.315-8.209 8.2-8.282-3.697-3.697-8.212 8.318-8.31-8.203-3.666 3.666 8.321 8.24-8.206 8.313 3.666 3.666 8.237-8.318 8.285 8.203z">
                  </path>
                </svg>
              </span>
            </a>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

    </div>
</body>
</html>
