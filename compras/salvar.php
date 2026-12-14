<?php
include '../auth.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../conexao.php';

$fornecedor_id = $_POST['fornecedor_id'];
$usuario_id    = $_SESSION['usuario_id'];

$produtos   = $_POST['produto_id'] ?? [];
$qtds       = $_POST['quantidade'] ?? [];
$valores    = $_POST['valor_unitario'] ?? [];

// Captura o lote e validade únicos vindos da tela anterior (com fallback caso venham vazios)
$lote_geral     = !empty(trim($_POST['numero_lote'] ?? '')) ? trim($_POST['numero_lote']) : null;
$validade_geral = !empty($_POST['data_validade']) ? $_POST['data_validade'] : null;

$total = 0;

foreach ($produtos as $i => $produto_id) {
    if (empty($produto_id)) continue;
    $total += ($qtds[$i] * $valores[$i]);
}

// Inicia a transação para garantir que tudo seja salvo ou nada seja salvo em caso de erro
pg_query($con, "BEGIN");

try {
    // 1. Insere a compra
    $sql_compra = "INSERT INTO compras (fornecedor_id, usuario_id, valor_total) VALUES ($1, $2, $3) RETURNING id";
    $res_compra = pg_query_params($con, $sql_compra, [$fornecedor_id, $usuario_id, $total]);
    
    if (!$res_compra) throw new Exception(pg_last_error($con));
    $compra_id = pg_fetch_result($res_compra, 0, 'id');

    // 2. Percorre os produtos
    foreach ($produtos as $i => $produto_id) {
        if (empty($produto_id)) continue;

        $quantidade = $qtds[$i];
        $valor      = $valores[$i];
        $subtotal   = $quantidade * $valor;

        // Se o lote veio vazio do formulário, gera um automático para não quebrar o NOT NULL do banco
        $lote_final = $lote_geral ?? ("LOTE-" . date('Ymd') . "-C" . $compra_id);

        // 2.1 Insere o item da compra e captura o ID gerado
        $sql_item = "INSERT INTO compras_itens (compra_id, produto_id, quantidade, valor_unitario, subtotal) 
                     VALUES ($1, $2, $3, $4, $5) RETURNING id";
        $res_item = pg_query_params($con, $sql_item, [$compra_id, $produto_id, $quantidade, $valor, $subtotal]);
        
        if (!$res_item) throw new Exception(pg_last_error($con));
        $compra_item_id = pg_fetch_result($res_item, 0, 'id');

        // 2.2 Insere o lote vinculado ao item da compra
        $sql_lote = "INSERT INTO lotes (compra_item_id, produto_id, numero_lote, data_validade, quantidade_entrada, quantidade_atual) 
                     VALUES ($1, $2, $3, $4, $5, $6)";
        $res_lote = pg_query_params($con, $sql_lote, [$compra_item_id, $produto_id, $lote_final, $validade_geral, $quantidade, $quantidade]);
        
        if (!$res_lote) throw new Exception(pg_last_error($con));

        // 2.3 Atualiza o estoque
        $sql_estoque = "UPDATE produtos SET estoque_atual = estoque_atual + $1 WHERE id = $2";
        $res_estoque = pg_query_params($con, $sql_estoque, [$quantidade, $produto_id]);
        
        if (!$res_estoque) throw new Exception(pg_last_error($con));

        // 2.4 Registra a movimentação
        $obs = "Compra nº $compra_id";
        $sql_mov = "INSERT INTO movimentacoes (produto_id, usuario_id, tipo, quantidade, observacao) 
                    VALUES ($1, $2, 'ENTRADA', $3, $4)";
        $res_mov = pg_query_params($con, $sql_mov, [$produto_id, $usuario_id, $quantidade, $obs]);
        
        if (!$res_mov) throw new Exception(pg_last_error($con));
    }

    // Confirma todas as operações no banco
    pg_query($con, "COMMIT");

    header("Location: consultar.php?id=$compra_id");
    exit;

} catch (Exception $e) {
    // Desfaz tudo se algo der errado
    pg_query($con, "ROLLBACK");
    die("Erro ao registrar compra: " . $e->getMessage());
}
