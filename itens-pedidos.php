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
    $conn->query("DELETE FROM ItensPedidos WHERE id_item = $id");
    header("Location: itens_pedidos.php");
    exit;
}

//adicionar em post
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['id_pedido'])) {
    $id_pedido = $_POST['id_pedido'];
    $id_produto = $_POST['id_produto'];
    $quantidade = $_POST['quantidade'];

    // Buscar preço unitário do produto
    $preco = $conn->query("SELECT preco_uni FROM Produtos WHERE id_produto = $id_produto")->fetch_assoc()['preco_uni'];
    $valor_total = $preco * $quantidade;

    $sql = "INSERT INTO ItensPedidos (id_pedido, id_produto, quantidade, valor_total) 
            VALUES ('$id_pedido', '$id_produto', '$quantidade', '$valor_total')";
    $conn->query($sql);

    // Atualizar valor total do pedido
    $conn->query("UPDATE Pedidos SET valor_total = COALESCE(valor_total,0) + $valor_total WHERE id_pedido = $id_pedido");

    header("Location: itens_pedidos.php");
    exit;
}

//pesquisa
$pedidos = $conn->query("SELECT id_pedido, data_pedido FROM Pedidos ORDER BY id_pedido DESC");
$produtos = $conn->query("SELECT id_produto, nome_produto, preco_uni FROM Produtos ORDER BY nome_produto ASC");

$itens = $conn->query("
    SELECT i.id_item, p.id_pedido, pr.nome_produto, i.quantidade, i.valor_total
    FROM ItensPedidos i
    JOIN Produtos pr ON i.id_produto = pr.id_produto
    JOIN Pedidos p ON i.id_pedido = p.id_pedido
    ORDER BY i.id_item DESC
");

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Itens de Pedidos - Sistema de Estoque</title>
    <link rel="stylesheet" href="../css/estilo.css">
</head>
<body>
    <div class="container">
        <h1>Itens de Pedidos</h1>

<div class="caixa formulario">
  <h2>Adicionar Item ao Pedido</h2>
  <form method="POST" class="formulario-clientes">
    <div class="linha">
      <div class="campo">
        <label>Pedido</label>
        <select name="id_pedido" required>
          <option value="">Selecione</option>
          <?php while ($p = $pedidos->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($p['id_pedido']) ?>">Pedido #<?= htmlspecialchars($p['id_pedido']) ?> - <?= htmlspecialchars($p['data_pedido']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="campo">
        <label>Produto</label>
        <select name="id_produto" required>
          <option value="">Selecione</option>
          <?php while ($pr = $produtos->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($pr['id_produto']) ?>"><?= htmlspecialchars($pr['nome_produto']) ?> (R$<?= number_format($pr['preco_uni'], 2, ',', '.') ?>)</option>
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
    <button type="submit" class="botao azul">Adicionar Item</button>
  </form>
</div>

<div class="caixa tabela-itens">
  <h2>Itens de Pedidos</h2>
  <table>
    <thead>
      <tr>
        <th>ID Item</th>
        <th>Pedido</th>
        <th>Produto</th>
        <th>Quantidade</th>
        <th>Valor Total (R$)</th>
        <th>Ações</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $itens->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['id_item']) ?></td>
          <td>#<?= htmlspecialchars($row['id_pedido']) ?></td>
          <td><?= htmlspecialchars($row['nome_produto']) ?></td>
          <td><?= htmlspecialchars($row['quantidade']) ?></td>
          <td>R$ <?= number_format($row['valor_total'], 2, ',', '.') ?></td>
          <td>
            <a href="itens-pedidos.php?excluir=<?= $row['id_item'] ?>" class="noselect"
              onclick="return confirm('Tem certeza que deseja excluir este item?')">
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
