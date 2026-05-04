<?php
// banco
$host = "localhost";
$user = "root";
$pass = "";
$db = "estoque";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
  die("Erro na conexão: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

//
// excluir
if (isset($_GET['excluir'])) {
  $id = intval($_GET['excluir']);
  $stmt = $conn->prepare("DELETE FROM Clientes WHERE id_cliente = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $stmt->close();
  header("Location: clientes.php");
  exit;
}

// adicionar
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['nome_cliente'])) {
  $nome = $_POST['nome_cliente'];
  $cpf = $_POST['cpf_cliente'];
  $telefone = $_POST['telefone'];
  $endereco = $_POST['endereco'];

  $stmt = $conn->prepare("INSERT INTO Clientes (nome_cliente, cpf_cliente, telefone, endereco) VALUES (?, ?, ?, ?)");
  $stmt->bind_param("ssss", $nome, $cpf, $telefone, $endereco);

  if (!$stmt->execute()) {
    die("Erro ao cadastrar cliente: " . $stmt->error);
  }
  $stmt->close();
  header("Location: clientes.php");
  exit;
}

// Lógica de Ordenação
$sort_options = [
    'id_cliente' => 'id_cliente',
    'nome_cliente' => 'nome_cliente',
];

$sort_column = isset($_GET['sort']) && array_key_exists($_GET['sort'], $sort_options) ? $sort_options[$_GET['sort']] : 'id_cliente';
$sort_order = isset($_GET['order']) && in_array(strtoupper($_GET['order']), ['ASC', 'DESC']) ? strtoupper($_GET['order']) : 'DESC';

// pesquisa com ordenação
$result = $conn->query("SELECT * FROM Clientes ORDER BY $sort_column $sort_order");
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
  <meta charset="UTF-8">
  <title>Clientes - Sistema de Estoque</title>
  <link rel="stylesheet" href="../css/estilo.css">
</head>

<body>
  <header class="main-header">
    <div class="container header-container">
        <a href="../index.php" class="logo">EstoqueCenter</a>
        <nav class="main-nav">
            <a href="clientes.php" class="active">Clientes</a>
            <a href="produtos.php">Produtos</a>
            <a href="pedidos.php">Pedidos</a>
            <a href="fornecedores.php">Fornecedores</a>
        </nav>
    </div>
  </header>

  <div class="container">
    <div class="caixa formulario">
      <h2>Cadastro de clientes</h2>
      <form method="POST" class="formulario-clientes">
        <div class="linha">
          <div class="campo">
            <label>Nome</label>
            <input type="text" name="nome_cliente" required>
          </div>
          <div class="campo">
            <label>CPF</label>
            <input type="text" name="cpf_cliente" required>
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

    <div class="caixa tabela-clientes">
      <h2>Lista de clientes</h2>

      <form method="GET" action="clientes.php" class="form-ordenacao">
          <label for="sort">Ordenar por:</label>
          <select name="sort" id="sort">
              <option value="id_cliente" <?= $sort_column == 'id_cliente' ? 'selected' : '' ?>>ID</option>
              <option value="nome_cliente" <?= $sort_column == 'nome_cliente' ? 'selected' : '' ?>>Nome</option>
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
            <th>CPF</th>
            <th>Telefone</th>
            <th>Endereço</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $result->fetch_assoc()):
            $id = $row['id_cliente'];
            // Verifica se o cliente tem pedidos
            $temPedidos = $conn->query("SELECT COUNT(*) FROM Pedidos WHERE id_cliente = $id")->fetch_row()[0];
            ?>
            <tr>
              <td><?= htmlspecialchars($id) ?></td>
              <td><?= htmlspecialchars($row['nome_cliente']) ?></td>
              <td><?= htmlspecialchars($row['cpf_cliente']) ?></td>
              <td><?= htmlspecialchars($row['telefone']) ?></td>
              <td><?= htmlspecialchars($row['endereco']) ?></td>
              <td>
                <a href="clientes.php?excluir=<?= $id ?>" class="noselect"
                  onclick="return confirm('<?= $temPedidos > 0 ? 'Você tem certeza que gostaria de excluir um cliente com pedidos?' : 'Tem certeza que deseja excluir este cliente?' ?>')">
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
  <?php $conn->close(); ?>
</body>

</html>