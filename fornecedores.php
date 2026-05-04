<?php
require_once 'db_connection.php';

// 
//excluir
if (isset($_GET['excluir'])) {
    $id = intval($_GET['excluir']);
    $stmt = $conn->prepare("DELETE FROM Fornecedores WHERE id_fornecedor = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: fornecedores.php");
    exit;
}

//adicionar em post
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['nome_fornecedor'])) {
    $nome     = $_POST['nome_fornecedor'];
    $cnpj_cpf = $_POST['cnpj_cpf'];
    $telefone = $_POST['telefone'];
    $endereco = $_POST['endereco'];

    $stmt = $conn->prepare("INSERT INTO Fornecedores (nome_fornecedor, cnpj_cpf, telefone, endereco) VALUES (?, ?, ?, ?)");
    // "ssss" significa que todos os 4 parâmetros são strings
    $stmt->bind_param("ssss", $nome, $cnpj_cpf, $telefone, $endereco);

    if (!$stmt->execute()) {
        // Adicionar tratamento de erro se necessário
        die("Erro ao cadastrar fornecedor: " . $stmt->error);
    }
    header("Location: fornecedores.php");
    exit;
}

// Lógica de Ordenação
$sort_options = [
    'id_fornecedor' => 'id_fornecedor',
    'nome_fornecedor' => 'nome_fornecedor',
    'cnpj_cpf' => 'cnpj_cpf'
];

$sort_column = isset($_GET['sort']) && array_key_exists($_GET['sort'], $sort_options) ? $sort_options[$_GET['sort']] : 'id_fornecedor';
$sort_order = isset($_GET['order']) && in_array(strtoupper($_GET['order']), ['ASC', 'DESC']) ? strtoupper($_GET['order']) : 'DESC';

//pesquisa com ordenação
$result = $conn->query("SELECT * FROM Fornecedores ORDER BY $sort_column $sort_order");
$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Fornecedores - Sistema de Estoque</title>
    <link rel="stylesheet" href="../css/estilo.css">
</head>
<body>
    <header class="main-header">
        <div class="container header-container">
            <a href="../index.php" class="logo">EstoqueCenter</a>
            <nav class="main-nav">
                <a href="clientes.php">Clientes</a>
                <a href="produtos.php">Produtos</a>
                <a href="pedidos.php">Pedidos</a>
                <a href="fornecedores.php" class="active">Fornecedores</a>
            </nav>
        </div>
    </header>
    <div class="container">

<div class="caixa formulario">
  <h2>Cadastro de fornecedores</h2>
  <form method="POST" class="formulario-clientes">
    <div class="linha">
      <div class="campo">
        <label>Nome</label>
        <input type="text" name="nome_fornecedor" required>
      </div>
      <div class="campo">
        <label>CNPJ/CPF</label>
        <input type="text" name="cnpj_cpf" required>
      </div>
    </div>
    <div class="linha">
      <div class="campo">
        <label>Telefone</label>
        <input type="text" name="telefone">
      </div>
      <div class="campo">
        <label>Endereço</label>
        <input type="text" name="endereco">
      </div>
    </div>
    <div class="linha">
      <button type="submit" class="botao azul">Enviar</button>
    </div>
  </form>
</div>

<div class="caixa tabela-fornecedores" id="lista-fornecedores">
  <h2>Lista de fornecedores</h2>

  <form method="GET" action="fornecedores.php" class="form-ordenacao">
      <label for="sort">Ordenar por:</label>
      <select name="sort" id="sort">
          <option value="id_fornecedor" <?= $sort_column == 'id_fornecedor' ? 'selected' : '' ?>>ID</option>
          <option value="nome_fornecedor" <?= $sort_column == 'nome_fornecedor' ? 'selected' : '' ?>>Nome</option>
          <option value="cnpj_cpf" <?= $sort_column == 'cnpj_cpf' ? 'selected' : '' ?>>CNPJ/CPF</option>
      </select>

      <label for="order">Ordem:</label>
      <select name="order" id="order">
          <option value="DESC" <?= $sort_order == 'DESC' ? 'selected' : '' ?>>Decrescente</option>
          <option value="ASC" <?= $sort_order == 'ASC' ? 'selected' : '' ?>>Crescente</option>
      </select>
      <button type="submit" class="botao cinza">Ordenar</button>
  </form>

  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Nome</th>
        <th>CNPJ/CPF</th>
        <th>Telefone</th>
        <th>Endereço</th>
        <th>Ações</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['id_fornecedor']) ?></td>
          <td><?= htmlspecialchars($row['nome_fornecedor']) ?></td>
          <td><?= htmlspecialchars($row['cnpj_cpf']) ?></td>
          <td><?= htmlspecialchars($row['telefone']) ?></td>
          <td><?= htmlspecialchars($row['endereco']) ?></td>
          <td>
            <a href="fornecedores.php?excluir=<?= $row['id_fornecedor'] ?>" class="noselect"
              onclick="return confirm('Tem certeza que deseja excluir este fornecedor?')">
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
