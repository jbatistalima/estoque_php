<?php include '../auth.php'; ?>
<?php
include("../conexao.php");

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: index.php");
    exit;
}

$resProd = pg_query_params($con, "SELECT * FROM produtos WHERE id = $1", [$id]);
$prod = pg_fetch_assoc($resProd);

if (!$prod) {
    die("Produto não encontrado.");
}

$resCat = pg_query($con, "SELECT id, descricao FROM categorias ORDER BY descricao");
$resFor = pg_query($con, "SELECT id, razao_social FROM fornecedores ORDER BY razao_social");

// Consulta os lotes ativos deste produto (ordenados pela validade mais próxima)
$sqlLotes = "SELECT numero_lote, data_validade, quantidade_entrada, quantidade_atual 
             FROM lotes 
             WHERE produto_id = $1 AND quantidade_atual > 0 
             ORDER BY data_validade ASC";
$resLotes = pg_query_params($con, $sqlLotes, [$id]);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Editar Produto</title>
<style>
body {
    font-family: Arial, Helvetica, sans-serif;
    width: 60%;
    max-width: 800px;
    margin: 20px auto;
    background-color: #aea7a7;
}

h2, h3 {
    color: #003366;
    text-shadow: 1px 1px 3px rgba(0,0,0,0.4);
}

label {
    display: block;
    font-size: 0.9em;
    color: #222;
    font-weight: bold;
    margin-top: 10px;
}

input[type="text"], input[type="number"], select {
    background-color: transparent;
    border: none;
    border-bottom: #000 solid 1px;
    font-size: 1.2em;
    color: #3e3a3a;
    width: 100%;
    padding: 4px 0;
}

input[readonly] {
    color: #555;
    border-bottom: 1px dashed #555;
    cursor: not-allowed;
}

.btn {
    background-color: #0066cc;
    text-decoration: none;
    border: none;
    border-radius: 30px;
    font-size: 1em;
    color: #fff;
    padding: 10px 30px;
    margin: 20px 5px 20px 0;
    text-shadow: 2px 2px 5px #000;
    cursor: pointer;
    display: inline-block;
}

/* Tabela de lotes */
table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    margin-top: 10px;
}

th {
    background: #003366;
    color: #fff;
    padding: 8px;
    text-align: left;
}

td {
    padding: 8px;
    border-bottom: 1px solid #ddd;
}

.centro {
    text-align: center;
}

.vencido {
    background-color: #ffe6e6;
    color: #a94442;
    font-weight: bold;
}

.proximo-vencer {
    background-color: #fff8e6;
    color: #8a6d3b;
    font-weight: bold;
}
</style>
</head>
<body>

<h2>Editar Produto #<?= $prod['id'] ?></h2>

<form action="atualizar.php" method="post">
    <input type="hidden" name="id" value="<?= $prod['id'] ?>">

    <label>Código:</label>
    <input type="text" name="codigo" value="<?= htmlspecialchars($prod['codigo']) ?>" required>

    <label>Descrição:</label>
    <input type="text" name="descricao" value="<?= htmlspecialchars($prod['descricao']) ?>" required>

    <label>Categoria:</label>
    <select name="categoria_id" required>
        <option value="">Selecione a categoria</option>
        <?php while ($cat = pg_fetch_assoc($resCat)) { ?>
            <option value="<?= $cat['id'] ?>" <?= ($cat['id'] == $prod['categoria_id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat['descricao']) ?>
            </option>
        <?php } ?>
    </select>

    <label>Fornecedor:</label>
    <select name="fornecedor_id" required>
        <option value="">Selecione o fornecedor</option>
        <?php while ($for = pg_fetch_assoc($resFor)) { ?>
            <option value="<?= $for['id'] ?>" <?= ($for['id'] == $prod['fornecedor_id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($for['razao_social']) ?>
            </option>
        <?php } ?>
    </select>

    <label>Localização:</label>
    <input type="text" name="unidade" value="<?= htmlspecialchars($prod['unidade']) ?>" required>

    <label>Estoque Atual (Somente leitura — alterado via Compras/Vendas):</label>
    <input type="number" step="0.01" value="<?= $prod['estoque_atual'] ?>" readonly>

    <label>Estoque Mínimo:</label>
    <input type="number" step="0.01" name="estoque_minimo" value="<?= $prod['estoque_minimo'] ?>">

    <label>Preço de Custo:</label>
    <input type="number" step="0.01" name="preco_custo" value="<?= $prod['preco_custo'] ?>" required>

    <label>Preço de Venda:</label>
    <input type="number" step="0.01" name="preco_venda" value="<?= $prod['preco_venda'] ?>" required>

    <br><br>
    <label style="display: inline-block; cursor: pointer;">
        <input type="checkbox" name="ativo" value="true" <?= ($prod['ativo'] === 't' || $prod['ativo'] === true) ? 'checked' : '' ?>> Ativo
    </label>

    <p>
        <input class="btn" type="submit" value="Atualizar">
        <a class="btn" href="index.php">Voltar</a>
    </p>
</form>

<hr>

<h3>Lotes Ativos em Estoque (Ordem de Saída / Validade)</h3>

<?php if ($resLotes && pg_num_rows($resLotes) > 0) { ?>
    <table>
        <thead>
            <tr>
                <th>Número do Lote</th>
                <th class="centro">Validade</th>
                <th class="centro">Qtd. Entrada</th>
                <th class="centro">Saldo Atual</th>
                <th class="centro">Situação</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $hoje = strtotime(date('Y-m-d'));
            $limite_alerta = strtotime('+30 days', $hoje);

            while ($lote = pg_fetch_assoc($resLotes)) { 
                $validade_ts = strtotime($lote['data_validade']);
                $classe = '';
                $situacao = 'Normal';

                if ($validade_ts < $hoje) {
                    $classe = 'vencido';
                    $situacao = 'VENCIDO';
                } elseif ($validade_ts <= $limite_alerta) {
                    $classe = 'proximo-vencer';
                    $situacao = 'Vence em breve';
                }
            ?>
            <tr class="<?= $classe ?>">
                <td><?= htmlspecialchars($lote['numero_lote']) ?></td>
                <td class="centro"><?= date('d/m/Y', $validade_ts) ?></td>
                <td class="centro"><?= number_format($lote['quantidade_entrada'], 2, ',', '.') ?></td>
                <td class="centro"><strong><?= number_format($lote['quantidade_atual'], 2, ',', '.') ?></strong></td>
                <td class="centro"><?= $situacao ?></td>
            </tr>
            <?php } ?>
        </tbody>
    </table>
<?php } else { ?>
    <p style="background: rgba(255,255,255,0.5); padding: 10px;">
        Nenhum lote com saldo disponível para este produto.
    </p>
<?php } ?>

</body>
</html>
