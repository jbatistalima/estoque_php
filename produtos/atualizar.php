<?php
include '../auth.php';
include '../conexao.php';

$id             = $_POST['id'] ?? null;
$codigo         = trim($_POST['codigo'] ?? '');
$descricao      = trim($_POST['descricao'] ?? '');
$categoria_id   = $_POST['categoria_id'] ?? null;
$fornecedor_id  = $_POST['fornecedor_id'] ?? null;
$unidade        = trim($_POST['unidade'] ?? '');
$estoque_minimo = (float) ($_POST['estoque_minimo'] ?? 0);
$preco_custo    = (float) ($_POST['preco_custo'] ?? 0);
$preco_venda    = (float) ($_POST['preco_venda'] ?? 0);
$ativo          = isset($_POST['ativo']) ? 'true' : 'false';

if (!$id) {
    header("Location: index.php");
    exit;
}

$sql = "UPDATE produtos SET
            codigo = $1,
            descricao = $2,
            categoria_id = $3,
            fornecedor_id = $4,
            unidade = $5,
            estoque_minimo = $6,
            preco_custo = $7,
            preco_venda = $8,
            ativo = $9
        WHERE id = $10";

$params = [
    $codigo,
    $descricao,
    $categoria_id,
    $fornecedor_id,
    $unidade,
    $estoque_minimo,
    $preco_custo,
    $preco_venda,
    $ativo,
    $id
];

$res = pg_query_params($con, $sql, $params);

if (!$res) {
    die("Erro ao atualizar produto: " . pg_last_error($con));
}

header("Location: index.php");
exit;
?>
