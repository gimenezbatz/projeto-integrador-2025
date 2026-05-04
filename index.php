<?php
// Conexão com o banco
$host = "localhost";
$user = "root";
$pass = "";
$db   = "estoque";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Erro na conexão: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");


function executeQuery($conn, $sql) {
    $result = $conn->query($sql);
    if ($result === false) {
        // Em um ambiente de produção, você deveria logar o erro em vez de exibi-lo.
        error_log("Erro na consulta: " . $conn->error); // Loga o erro
        return null; // Retorna null em caso de falha
    }
    return $result;
}

$result_clientes = executeQuery($conn, "SELECT COUNT(*) AS total FROM Clientes");
$qtd_clientes = $result_clientes ? $result_clientes->fetch_assoc()['total'] : 0;

$result_produtos = executeQuery($conn, "SELECT COUNT(*) AS total FROM Produtos");
$qtd_produtos = $result_produtos ? $result_produtos->fetch_assoc()['total'] : 0;

$result_pedidos = executeQuery($conn, "SELECT COUNT(*) AS total FROM Pedidos");
$qtd_pedidos = $result_pedidos ? $result_pedidos->fetch_assoc()['total'] : 0;

$result_fornecedores = executeQuery($conn, "SELECT COUNT(*) AS total FROM Fornecedores");
$qtd_fornecedores = $result_fornecedores ? $result_fornecedores->fetch_assoc()['total'] : 0;

$result_faturamento = executeQuery($conn, "SELECT SUM(valor_total) AS faturamento_total FROM Pedidos");
$faturamento_total = $result_faturamento ? $result_faturamento->fetch_assoc()['faturamento_total'] : 0;

$result_custo_estoque = executeQuery($conn, "SELECT SUM(preco_uni * quantidade) AS custo_total_estoque FROM Produtos");
$custo_total_estoque = $result_custo_estoque ? $result_custo_estoque->fetch_assoc()['custo_total_estoque'] : 0;

$limite_estoque_alerta = 30;
$limite_estoque_critico = 10;
$sql_estoque_baixo = "SELECT id_produto, nome_produto, quantidade FROM Produtos WHERE quantidade <= $limite_estoque_alerta ORDER BY quantidade ASC LIMIT 10";
$result_estoque_baixo = executeQuery($conn, $sql_estoque_baixo);


$sql_ultimo_pedido = "
    SELECT p.id_pedido, c.nome_cliente, p.valor_total, p.data_pedido
    FROM Pedidos p
    JOIN Clientes c ON p.id_cliente = c.id_cliente
    ORDER BY p.data_pedido DESC
    LIMIT 1
";
$result_ultimo_pedido = executeQuery($conn, $sql_ultimo_pedido);
$ultimo_pedido = $result_ultimo_pedido ? $result_ultimo_pedido->fetch_assoc() : null;

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Gestão estoque</title>
    <link rel="stylesheet" href="css/estilo.css"> 
</head>
<body>
    <header class="main-header">
        <div class="container header-container">
            <h1>EstoqueCenter</h1>
        </div>
    </header>
    <div class="container">
        <p class="descricao">Gerencie com atenção, a EstoqueCenter agradece sua cooperação</p>

        <div class="resumos">
            <div class="caixa clientes">
                <div>
                    <h2>Clientes</h2>
                    <p><?= $qtd_clientes ?></p>
                </div>
                <a href="html-php/clientes.php" class="botao azul botao-card">Visualizar</a>
            </div>

            <div class="caixa produtos">
                <div>
                    <h2>Produtos</h2>
                    <p><?= $qtd_produtos ?></p>
                </div>
                <a href="html-php/produtos.php" class="botao verde botao-card">Visualizar</a>
            </div>

            <div class="caixa pedidos">
                <div>
                    <h2>Pedidos</h2>
                    <p><?= $qtd_pedidos ?></p>
                </div>
                <a href="html-php/pedidos.php" class="botao amarelo botao-card">Visualizar</a>
            </div>

            <div class="caixa fornecedores">
                <div>
                    <h2>Fornecedores</h2>
                    <p><?= $qtd_fornecedores ?></p>
                </div>
                <a href="html-php/fornecedores.php" class="botao roxo botao-card">Visualizar</a>
            </div>
        </div>

        <div class="dashboard-row">
            <?php if ($ultimo_pedido): ?>
            <div class="caixa destaque">
                <h3>Último Pedido Registrado</h3>
                <ul>
                    <li><strong>ID:</strong> <?= htmlspecialchars($ultimo_pedido['id_pedido']) ?></li>
                    <li><strong>Cliente:</strong> <?= htmlspecialchars($ultimo_pedido['nome_cliente']) ?></li>
                    <li><strong>Data:</strong> <?= date("d/m/Y", strtotime($ultimo_pedido['data_pedido'])) ?></li>
                    <li><strong>Valor Total:</strong> R$ <?= number_format($ultimo_pedido['valor_total'], 2, ',', '.') ?></li>
                </ul>
            </div>
            <?php endif; ?>

            <div class="caixa financeiro">
                <h3>Resumo Financeiro</h3>
                <ul>
                    <li><strong>Custo do Estoque:</strong> R$ <?= number_format($custo_total_estoque, 2, ',', '.') ?></li>
                    <li><strong>Faturamento Total:</strong> R$ <?= number_format($faturamento_total, 2, ',', '.') ?></li>
                    <li class="lucro"><strong>Lucro Bruto Potencial:</strong> R$ <?= number_format($faturamento_total - $custo_total_estoque, 2, ',', '.') ?></li>
                </ul>
            </div>
        </div>


        <?php if ($result_estoque_baixo && $result_estoque_baixo->num_rows > 0): ?>
        <div class="caixa tabela-estoque-baixo">
            <h3>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24">
                    <path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>
                </svg>
                Alerta de Estoque Baixo
            </h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Produto</th>
                        <th>Quantidade Restante</th>
                        <th>Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $ids_estoque_baixo = []; ?>
                    <?php while ($item = $result_estoque_baixo->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['id_produto']) ?></td>
                        <td><?= htmlspecialchars($item['nome_produto']) ?></td>
                        <?php
                            $quantidade = $item['quantidade'];
                            $classe_estoque = $quantidade <= $limite_estoque_critico ? 'estoque-critico' : 'estoque-alerta';
                        ?>
                        <td class="<?= $classe_estoque ?>"><strong><?= htmlspecialchars($quantidade) ?></strong></td>
                        <td><a href="html-php/produtos.php?highlight=<?= $item['id_produto'] ?>#produto-<?= $item['id_produto'] ?>" class="botao cinza-claro">Ver Produto</a></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php if (!empty($ids_estoque_baixo)): ?>
                <div class="tabela-footer-actions">
                    <a href="html-php/produtos.php?highlight_all=<?= implode(',', $ids_estoque_baixo) ?>" class="botao cinza-claro">Ver Todos</a>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <footer>
        </footer>
    </div>
</body>
</html>
