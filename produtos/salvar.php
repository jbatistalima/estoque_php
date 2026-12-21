<?php
include '../auth.php';
include '../conexao.php';

$codigo         = trim($_POST['codigo'] ?? '');
$descricao      = trim($_POST['descricao'] ?? '');
$categoria_id   = $_POST['categoria_id'] ?? null;
$fornecedor_id  = $_POST['fornecedor_id'] ?? null;
$unidade        = trim($_POST['unidade'] ?? '');
$estoque_atual  = 0; // Sempre inicia zerado; entradas devem ser feitas via Compras
$estoque_minimo = (float) ($_POST['estoque_minimo'] ?? 0);
$preco_custo    = (float) ($_POST['preco_custo'] ?? 0);
$preco_venda    = (float) ($_POST['preco_venda'] ?? 0);
$ativo          = isset($_POST['ativo']) ? 'true' : 'false';

$sql = "INSERT INTO produtos (
            codigo, descricao, categoria_id, fornecedor_id, unidade, 
            estoque_atual, estoque_minimo, preco_custo, preco_venda, ativo
        ) VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, $10)";

$params = [
    $codigo,
    $descricao,
    $categoria_id,
    $fornecedor_id,
    $unidade,
    $estoque_atual,
    $estoque_minimo,
    $preco_custo,
    $preco_venda,
    $ativo
];

$res = pg_query_params($con, $sql, $params);

if (!$res) {
    die("Erro ao cadastrar produto: " . pg_last_error($con));
}

header("Location: index.php");
exit;
?>
