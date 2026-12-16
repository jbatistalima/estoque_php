<?php
include '../auth.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../conexao.php';
 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cliente_id = (int) $_POST['cliente_id'];
    $usuario_id = $_SESSION['usuario_id'] ?? null; // Ajuste conforme sua sessão
    
    $lotes_ids  = $_POST['lote_id'] ?? [];
    $quantidades = $_POST['quantidade'] ?? [];
    $valores     = $_POST['valor_unitario'] ?? [];

    // Inicia a transação no PostgreSQL
    pg_query($con, "BEGIN");

    try {
        // 1. Cria o cabeçalho da venda (valor_total será atualizado no final)
        $sql_venda = "INSERT INTO vendas (cliente_id, usuario_id, valor_total) VALUES ($1, $2, 0) RETURNING id";
        $res_venda = pg_query_params($con, $sql_venda, [$cliente_id, $usuario_id]);
        if (!$res_venda) throw new Exception("Erro ao iniciar a venda.");
        
        $venda_id = pg_fetch_result($res_venda, 0, 'id');
        $valor_total_venda = 0;

        // 2. Percorre cada item enviado
        for ($i = 0; $i < count($lotes_ids); $i++) {
            $lote_id = (int) $lotes_ids[$i];
            $qtd     = (float) str_replace(',', '.', $quantidades[$i]);
            $valor   = (float) str_replace(',', '.', $valores[$i]);

            if ($lote_id <= 0 || $qtd <= 0 || $valor < 0) {
                throw new Exception("Dados inválidos no item " . ($i + 1));
            }

            // TRAVA DE SEGURANÇA: Consulta o lote com FOR UPDATE (bloqueia concorrência)
            $sql_lote = "
                SELECT l.produto_id, l.numero_lote, l.data_validade, l.quantidade_atual, p.descricao 
                FROM lotes l
                INNER JOIN produtos p ON p.id = l.produto_id
                WHERE l.id = $1
                FOR UPDATE
            ";
            $res_lote = pg_query_params($con, $sql_lote, [$lote_id]);
            $lote = pg_fetch_assoc($res_lote);

            if (!$lote) {
                throw new Exception("Lote não encontrado.");
            }

            // Verifica se está vencido
            if ($lote['data_validade'] < date('Y-m-d')) {
                throw new Exception("Venda bloqueada: O lote {$lote['numero_lote']} ({$lote['descricao']}) está vencido!");
            }

            // Verifica se tem estoque suficiente no lote
            if ($lote['quantidade_atual'] < $qtd) {
                throw new Exception("Estoque insuficiente no lote {$lote['numero_lote']}. Disponível: {$lote['quantidade_atual']}");
            }

            $produto_id = $lote['produto_id'];
            $subtotal   = round($qtd * $valor, 2);
            $valor_total_venda += $subtotal;

            // 3. Insere em vendas_itens
            $sql_vi = "INSERT INTO vendas_itens (venda_id, produto_id, quantidade, valor_unitario, subtotal) 
                       VALUES ($1, $2, $3, $4, $5)";
            if (!pg_query_params($con, $sql_vi, [$venda_id, $produto_id, $qtd, $valor, $subtotal])) {
                throw new Exception("Erro ao salvar item da venda.");
            }

            // 4. Registra em movimentacoes_lotes
            $sql_ml = "INSERT INTO movimentacoes_lotes (venda_id, lote_id, quantidade) VALUES ($1, $2, $3)";
            if (!pg_query_params($con, $sql_ml, [$venda_id, $lote_id, $qtd])) {
                throw new Exception("Erro ao registrar movimentação do lote.");
            }

            // 5. Baixa o estoque do lote e do produto
            pg_query_params($con, "UPDATE lotes SET quantidade_atual = quantidade_atual - $1 WHERE id = $2", [$qtd, $lote_id]);
            pg_query_params($con, "UPDATE produtos SET estoque_atual = estoque_atual - $1 WHERE id = $2", [$qtd, $produto_id]);
        }

        // 6. Atualiza o valor total da venda
        pg_query_params($con, "UPDATE vendas SET valor_total = $1 WHERE id = $2", [$valor_total_venda, $venda_id]);

        // Confirma tudo no banco!
        pg_query($con, "COMMIT");
        header("Location: index.php?sucesso=1");
        exit;

    } catch (Exception $e) {
        // Desfaz qualquer alteração se houver lote vencido ou erro
        pg_query($con, "ROLLBACK");
        die("<h3>Erro ao finalizar venda:</h3><p>" . $e->getMessage() . "</p><a href='javascript:history.back()'>Voltar</a>");
    }
}
?>
