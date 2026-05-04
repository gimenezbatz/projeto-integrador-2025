<?php
//banco
$host = "localhost";
$user = "root";
$pass = "";
$db   = "estoque";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Erro na conexão: " . $conn->connect_error);
}

// 
//excluir
if (isset($_GET['excluir'])) {
    $id = intval($_GET['excluir']);
    $conn->query("DELETE FROM Vendas WHERE id_venda = $id");
    header("Location: vendas.php");
    exit;
}

//adicionar em post
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['id_cliente'])) {
    $id_cliente = $_POST['id_cliente'];
    $id_produto = $_POST['id_produto'];
    $quantidade = $_POST['quantidade'];
    $data_venda = date("Y-m-d");

    $sql = "INSERT INTO Vendas (id_cliente, id_produto, quantidade, data_venda) 
            VALUES ('$id_cliente', '$id_produto', '$quantidade', '$data_venda')";
    $conn->query($sql);
    header("Location: vendas.php");
    exit;
}

//pesquisa clientes e produtos
$clientes = $conn->query("SELECT id_cliente, nome_cliente FROM Clientes ORDER BY nome_cliente ASC");
$produtos = $conn->query("SELECT id_produto, nome_produto FROM Produtos ORDER BY nome_produto ASC");

$vendas = $conn->query("
    SELECT v.id_venda, c.nome_cliente, p.nome_produto, v.quantidade, v.data_venda
    FROM Vendas v
    JOIN Clientes c ON v.id_cliente = c.id_cliente
    JOIN Produtos p ON v.id_produto = p.id_produto
    ORDER BY v.data_venda DESC
");

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Vendas - Sistema de Estoque</title>
    <link rel="stylesheet" href="../css/estilo.css">
</head>
<body>
    <div class="container">
        <h1>Vendas Realizadas</h1>

<div class="caixa formulario">
  <h2>Registrar Nova Venda</h2>
  <form method="POST" class="formulario-clientes">
    <div class="linha">
      <div class="campo">
        <label>Cliente</label>
        <select name="id_cliente" required>
          <option value="">Selecione</option>
          <?php while ($c = $clientes->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($c['id_cliente']) ?>"><?= htmlspecialchars($c['nome_cliente']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="campo">
        <label>Produto</label>
        <select name="id_produto" required>
          <option value="">Selecione</option>
          <?php while ($p = $produtos->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($p['id_produto']) ?>"><?= htmlspecialchars($p['nome_produto']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
    </div>
    <div class="linha">
      <div class="campo">
        <label>Quantidade</label>
        <input type="number" name="quantidade" min="1" required>
      </div>
    </div>
    <button type="submit" class="botao azul">Registrar Venda</button>
  </form>
</div>

<div class="caixa tabela-vendas">
  <h2>Lista de Vendas</h2>
  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Cliente</th>
        <th>Produto</th>
        <th>Quantidade</th>
        <th>Data</th>
        <th>Ações</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $vendas->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['id_venda']) ?></td>
          <td><?= htmlspecialchars($row['nome_cliente']) ?></td>
          <td><?= htmlspecialchars($row['nome_produto']) ?></td>
          <td><?= htmlspecialchars($row['quantidade']) ?></td>
          <td><?= date("d/m/Y", strtotime($row['data_venda'])) ?></td>
          <td>
            <a href="vendas.php?excluir=<?= $row['id_venda'] ?>" class="noselect"
              onclick="return confirm('Tem certeza que deseja excluir esta venda?')">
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

<a href="../index.php" class="botao cinza">Voltar ao Início</a>
    </div>
</body>
</html>
