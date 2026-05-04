<?php
require_once 'db_connection.php';

// Excluir pedido
if (isset($_GET['excluir'])) {
    $id = intval($_GET['excluir']);

    $stmt_itens = $conn->prepare("DELETE FROM ItensPedidos WHERE id_pedido = ?");
    $stmt_itens->bind_param("i", $id);
    $stmt_itens->execute();

    $stmt_pedido = $conn->prepare("DELETE FROM Pedidos WHERE id_pedido = ?");
    $stmt_pedido->bind_param("i", $id);
    $stmt_pedido->execute();

    header("Location: pedidos.php");
    exit;
}

// Registrar pedido
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['id_cliente'], $_POST['id_produto'], $_POST['quantidade'])) {
    $id_cliente = $_POST['id_cliente'];
    $id_produto = intval($_POST['id_produto']);
    $quantidade = intval($_POST['quantidade']);
    $data_pedido = date("Y-m-d");

    // 1) Criar pedido
    $stmt = $conn->prepare("INSERT INTO Pedidos (id_cliente, data_pedido, valor_total) VALUES (?, ?, 0)");
    $stmt->bind_param("is", $id_cliente, $data_pedido);
    $stmt->execute();
    $id_pedido = $conn->insert_id;

    // 2) Obter preço do produto
    $stmt_preco = $conn->prepare("SELECT preco_uni FROM Produtos WHERE id_produto = ?");
    $stmt_preco->bind_param("i", $id_produto);
    $stmt_preco->execute();
    $preco = $stmt_preco->get_result()->fetch_assoc()['preco_uni'];

    $total_item = $preco * $quantidade;

    // 3) Inserir item do pedido
    $stmt_item = $conn->prepare("INSERT INTO ItensPedidos (id_pedido, id_produto, quantidade, valor_total) VALUES (?, ?, ?, ?)");
    $stmt_item->bind_param("iiid", $id_pedido, $id_produto, $quantidade, $total_item);
    $stmt_item->execute();

    // 4) Atualizar valor total do pedido
    $stmt_update = $conn->prepare("UPDATE Pedidos SET valor_total = ? WHERE id_pedido = ?");
    $stmt_update->bind_param("di", $total_item, $id_pedido);
    $stmt_update->execute();

    header("Location: pedidos.php");
    exit;
}

// Dados para formulário
$clientes = $conn->query("SELECT id_cliente, nome_cliente FROM Clientes ORDER BY nome_cliente ASC");
$produtos = $conn->query("SELECT id_produto, nome_produto FROM Produtos ORDER BY nome_produto ASC");

// Lógica de Ordenação
$sort_options = [
    'id_pedido' => 'p.id_pedido',
    'nome_cliente' => 'c.nome_cliente',
    'valor_total' => 'p.valor_total',
    'data_pedido' => 'p.data_pedido'
];

$sort_column = isset($_GET['sort']) && array_key_exists($_GET['sort'], $sort_options) 
    ? $sort_options[$_GET['sort']] 
    : 'p.data_pedido'; // Default: Data do pedido
$sort_order = isset($_GET['order']) && in_array(strtoupper($_GET['order']), ['ASC', 'DESC']) ? strtoupper($_GET['order']) : 'DESC'; // Default: Decrescente

// Buscar pedidos
$pedidos = $conn->query("
    SELECT 
        p.id_pedido,
        c.nome_cliente,
        COALESCE(GROUP_CONCAT(pr.nome_produto SEPARATOR ', '), 'Nenhum item') AS produtos,
        COALESCE(SUM(ip.quantidade), 0) AS quantidade,
        p.valor_total,
        p.data_pedido
    FROM Pedidos p
    JOIN Clientes c ON p.id_cliente = c.id_cliente
    LEFT JOIN ItensPedidos ip ON p.id_pedido = ip.id_pedido
    LEFT JOIN Produtos pr ON ip.id_produto = pr.id_produto
    GROUP BY p.id_pedido, c.nome_cliente, p.data_pedido, p.valor_total
    ORDER BY $sort_column $sort_order
");

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Pedidos - Sistema de Estoque</title>
    <link rel="stylesheet" href="../css/estilo.css">
</head>
<body>
<header class="main-header">
    <div class="container header-container">
        <a href="../index.php" class="logo">EstoqueCenter</a>
        <nav class="main-nav">
            <a href="clientes.php">Clientes</a>
            <a href="produtos.php">Produtos</a>
            <a href="pedidos.php" class="active">Pedidos</a>
            <a href="fornecedores.php">Fornecedores</a>
        </nav>
    </div>
</header>
<div class="container">
    <div class="caixa formulario">
        <h2>Cadastro de pedidos</h2>
        <form method="POST" class="formulario-clientes">
            <div class="linha">
                <div class="campo">
                    <label>Cliente</label>
                    <select name="id_cliente" required>
                        <option value="">Selecione</option>
                        <?php while ($c = $clientes->fetch_assoc()): ?>
                        <option value="<?= $c['id_cliente'] ?>"><?= $c['nome_cliente'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="campo">
                    <label>Produto</label>
                    <select name="id_produto" required>
                        <option value="">Selecione</option>
                        <?php while ($p = $produtos->fetch_assoc()): ?>
                        <option value="<?= $p['id_produto'] ?>"><?= $p['nome_produto'] ?></option>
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
            <div class="linha">
                <button type="submit" class="botao azul">Enviar</button>
            </div>
        </form>
    </div>

    <div class="caixa tabela-pedidos">
        <h2>Lista de pedidos</h2>

        <form method="GET" action="pedidos.php" class="form-ordenacao">
            <label for="sort">Ordenar por:</label>
            <select name="sort" id="sort">
                <option value="id_pedido" <?= $sort_column == 'p.id_pedido' ? 'selected' : '' ?>>ID</option>
                <option value="nome_cliente" <?= $sort_column == 'c.nome_cliente' ? 'selected' : '' ?>>Cliente</option>
                <option value="valor_total" <?= $sort_column == 'p.valor_total' ? 'selected' : '' ?>>Valor</option>
                <option value="data_pedido" <?= $sort_column == 'p.data_pedido' ? 'selected' : '' ?>>Data</option>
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
                <th>Cliente</th>
                <th>Produtos</th>
                <th>Qtd Total</th>
                <th>Valor</th>
                <th>Data</th>
                <th>Ações</th>
            </tr>
            </thead>
            <tbody>
            <?php while ($row = $pedidos->fetch_assoc()): ?>
            <tr>
                <td><?= $row['id_pedido'] ?></td>
                <td><?= $row['nome_cliente'] ?></td>
                <td><?= $row['produtos'] ?></td>
                <td><?= $row['quantidade'] ?></td>
                <td>R$ <?= number_format($row['valor_total'], 2, ',', '.') ?></td>
                <td><?= date("d/m/Y", strtotime($row['data_pedido'])) ?></td>
                <td>
                    <a href="pedidos.php?excluir=<?= $row['id_pedido'] ?>" class="noselect"
                       onclick="return confirm('Excluir este pedido?')">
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
