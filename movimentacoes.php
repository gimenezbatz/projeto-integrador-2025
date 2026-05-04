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

// Excluir movimentação
if (isset($_GET['excluir'])) {
    $id = intval($_GET['excluir']);
    $stmt = $conn->prepare("DELETE FROM MOV_estoque WHERE id_movimentacao = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: movimentacoes.php"); // Corrigido para redirecionar para a página certa
    exit;
}

// Adicionar movimentação
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['id_produto'])) {
    $id_produto = intval($_POST['id_produto']);
    $tipo       = $_POST['tipo_movimentacao'];
    $quantidade = intval($_POST['quantidade']);

    $stmt = $conn->prepare("INSERT INTO MOV_estoque (id_produto, tipo_movimentacao, quantidade) VALUES (?, ?, ?)");
    // "isi" significa: integer, string, integer
    $stmt->bind_param("isi", $id_produto, $tipo, $quantidade);
    if (!$stmt->execute()) {
        die("Erro ao registrar movimentação: " . $stmt->error);
    }

    header("Location: movimentacoes.php"); // Corrigido para redirecionar para a página certa
    exit;
}

// Buscar produtos para o select
$produtos = $conn->query("SELECT * FROM Produtos ORDER BY nome_produto ASC");

// Buscar movimentações
$movs = $conn->query("
    SELECT m.id_movimentacao, p.nome_produto, m.tipo_movimentacao, m.quantidade, m.data_movimentacao
    FROM MOV_estoque m
    JOIN Produtos p ON m.id_produto = p.id_produto
    ORDER BY m.data_movimentacao DESC
");

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Movimentações de Estoque</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h2 class="mb-4">Movimentações de Estoque</h2>
    <p>Nesta página você pode registrar entradas e saídas de produtos e acompanhar o histórico do estoque.</p>

    <!-- Formulário de adicionar movimentação -->
    <div class="card mb-4">
        <div class="card-body">
            <h5>Registrar Nova Movimentação</h5>
            <form method="POST" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Produto</label>
                    <select name="id_produto" class="form-select" required>
                        <option value="">Selecione</option>
                        <?php while ($p = $produtos->fetch_assoc()): ?>
                            <option value="<?= $p['id_produto'] ?>"><?= $p['nome_produto'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tipo</label>
                    <select name="tipo_movimentacao" class="form-select" required>
                        <option value="ENTRADA">Entrada</option>
                        <option value="SAIDA">Saída</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Quantidade</label>
                    <input type="number" name="quantidade" class="form-control" min="1" required>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-success">Registrar Movimentação</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Lista de movimentações -->
    <table class="table table-striped table-bordered">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Produto</th>
                <th>Tipo</th>
                <th>Quantidade</th>
                <th>Data</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($row = $movs->fetch_assoc()): ?>
            <tr>
                <td><?= $row['id_movimentacao'] ?></td>
                <td><?= $row['nome_produto'] ?></td>
                <td><?= $row['tipo_movimentacao'] ?></td>
                <td><?= $row['quantidade'] ?></td>
                <td><?= date("d/m/Y H:i", strtotime($row['data_movimentacao'])) ?></td>
                <td>
                    <a href="movimentacoes.php?excluir=<?= $row['id_movimentacao'] ?>" class="btn btn-danger btn-sm"
                       onclick="return confirm('Tem certeza que deseja excluir esta movimentação?')">Excluir</a>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>

    <a href="index.php" class="btn btn-secondary">Voltar ao Início</a>
</div>
</body>
</html>