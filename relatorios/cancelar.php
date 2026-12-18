<?php
include '../conexao.php';

$venda_id = (int) ($_GET['id'] ?? 0);

if ($venda_id <= 0) {
    header('Location: vendas.php');
    exit;
}

pg_query($con, "BEGIN");

try {
    // 1. Trava a venda e verifica se ela já não está cancelada
    $res_venda = pg_query_params($con, "SELECT status FROM vendas WHERE id = $1 FOR UPDATE", [$venda_id]);
    $venda = pg_fetch_assoc($res_venda);

    if (!$venda) {
        throw new Exception("Venda não encontrada.");
    }

    if ($venda['status'] === 'CANCELADA') {
        throw new Exception("Esta venda já foi cancelada anteriormente.");
    }

    // 2. Busca os lotes movimentados nessa venda para estornar o estoque
    $sql_mov = "
        SELECT ml.lote_id, ml.quantidade, l.produto_id 
        FROM movimentacoes_lotes ml
        INNER JOIN lotes l ON l.id = ml.lote_id
        WHERE ml.venda_id = $1
    ";
    $res_mov = pg_query_params($con, $sql_mov, [$venda_id]);

    while ($item = pg_fetch_assoc($res_mov)) {
        // Devolve ao lote
        pg_query_params($con, 
            "UPDATE lotes SET quantidade_atual = quantidade_atual + $1 WHERE id = $2", 
            [$item['quantidade'], $item['lote_id']]
        );
        
        // Devolve ao produto
        pg_query_params($con, 
            "UPDATE produtos SET estoque_atual = estoque_atual + $1 WHERE id = $2", 
            [$item['quantidade'], $item['produto_id']]
        );
    }

    // 3. Muda o status da venda para CANCELADA (mantendo o histórico intacto)
    pg_query_params($con, "UPDATE vendas SET status = 'CANCELADA' WHERE id = $1", [$venda_id]);

    pg_query($con, "COMMIT");
    header('Location: vendas.php?cancelada=1');
    exit;

} catch (Exception $e) {
    pg_query($con, "ROLLBACK");
    die("<h3>Erro ao cancelar venda:</h3><p>" . $e->getMessage() . "</p><a href='index.php'>Voltar</a>");
}
?>
