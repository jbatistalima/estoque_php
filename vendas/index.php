<?php include '../auth.php'; ?>
<?php
include '../conexao.php';

$sql = "
SELECT
    v.id,
    v.cliente_id,
    u.login AS usuario_login,
    v.data_venda,
    c.nome AS cliente_nome,
    v.valor_total,
    v.status
FROM vendas v
LEFT JOIN clientes c ON c.id = v.cliente_id
LEFT JOIN usuarios u ON u.id = v.usuario_id
ORDER BY v.id DESC
";

$res = pg_query($con, $sql);

// Variáveis do totalizador financeiro
$total_concluido = 0;
$total_cancelado = 0;
$qtd_concluida   = 0;
$qtd_cancelada   = 0;
?>

<!DOCTYPE html>
<html lang="pt-br">      
<head>
<meta charset="UTF-8"> 
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Vendas</title>

<style>
body{
    font-family: Arial, Helvetica, sans-serif;
    background-color:#aea7a7;
    margin:20px;
}

h2{
    color:#003366;
    text-align:center;
}

a {
    text-decoration: none;
    font-size: 18px;
}

.centro {
    text-align: center;
}

table{
    width:100%;
    border-collapse:collapse;
    background:#fff;
}

th{
    background:#003366;
    color:#fff;
    padding:10px;   
    text-align: left;
}

td{
    padding:8px;
}

tr:nth-child(even){
    background:#f2f2f2;
}

.cancelada {
    background-color: #ffe6e6 !important;
    color: #a94442;
}

.badge-cancelada {
    color: red;
    font-weight: bold;
}

.badge-concluida {
    color: green;
    font-weight: bold;
}

.baixo{
    color:red;
    font-weight:bold;
}

/* Estilo do rodapé totalizador */
tfoot tr {
    background-color: #e6ecf5 !important;
    font-weight: bold;
    font-size: 1.05em;
}

.total-liquido {
    color: #003366;
    font-size: 1.15em;
}

.total-cancelado {
    color: #a94442;
    font-size: 1.15em;
}

.btn{
    display:inline-block;
    margin-top:20px;
    padding:10px 20px;
    background:#0066cc;
    color:white;
    text-decoration:none;
    border-radius:20px;
}
</style>
</head>
<body>
    <h2>Vendas</h2>

    <p>
        <a class="btn" href="nova.php">Efetuar Venda</a>
        <a class="btn" href="../index.php">Voltar ao Menu</a>
    </p>

    <table border="1" cellpadding="5" cellspacing="0">
        <thead>
            <tr>
                <th>Código</th>
                <th>Cliente ID</th>
                <th>Usuário</th>
                <th>Data</th>
                <th>Nome do Cliente</th>
                <th>Total</th>
                <th>Status</th>
                <th class="centro">Ações</th>
                <th class="centro">Consultar</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = pg_fetch_assoc($res)){ 
                $is_cancelada = ($row['status'] === 'CANCELADA');
                // Acumula os valores nos totalizadores
                if ($is_cancelada) {
                    $total_cancelado += (float) $row['valor_total'];
                    $qtd_cancelada++;
                } else {
                    $total_concluido += (float) $row['valor_total'];
                    $qtd_concluida++;
                }
            ?>

            <tr class="<?= $is_cancelada ? 'cancelada' : '' ?>">
                <td><?= $row['id'] ?></td>
                <td><?= $row['cliente_id'] ?></td>
                <td><?= $row['usuario_login'] ?? '-' ?></td>
                <td><?= date('d/m/Y', strtotime($row['data_venda'])) ?></td>
                <td><?= $row['cliente_nome'] ?? '-' ?></td>
                <td>R$ <?= number_format($row['valor_total'], 2, ',', '.') ?></td>
                <td>
                <?php if($is_cancelada){ ?>
                    <span class="badge-cancelada">CANCELADA</span>
                <?php } else { ?>
                    <span class="badge-concluida">CONCLUÍDA</span>
                <?php } ?>
                </td>
                
                <td class="centro">
                    <?php if(!$is_cancelada){ ?>
                        <a href="cancelar.php?id=<?= $row['id'] ?>" 
                        onclick="return confirm('Deseja cancelar a venda #<?= $row['id'] ?>? Os lotes serão estornados do estoque.');"
                        style="color: #C0262C; font-weight: bold; font-size: 15px;">
                        Cancelar
                        </a>
                    <?php } else { ?>
                        <span style="color: #888; font-size: 15px;">-</span>
                    <?php } ?>
                </td>
                <td class="centro">
                    <a href="consultar.php?id=<?= $row['id'] ?>">🔍</a>
                </td>
            </tr>

            <?php } ?>
        </tbody>
        <!-- Totais de vendas concluídas e canceladas -->
        <tfoot>
            <tr>
                <td class="total-liquido" colspan="4" style="text-align: left;">Total vendas Concluídas:</td>
                    <td class="total-liquido" style="text-align: center;"><?= $qtd_concluida ?></td>
                <td colspan="3" class="total-liquido">Valor Total de Vendas Concluídas:</td>
                <td class="total-liquido">R$ <?= number_format($total_concluido, 2, ',', '.') ?></td>
            </tr>
            <?php if($qtd_cancelada > 0){ ?>
            <tr>
                <td class="total-cancelado" colspan="4" style="text-align: left;">Total vendas Canceladas:</td>
                <td class="total-cancelado" style="text-align: center;"><?= $qtd_cancelada ?></td>
                <td colspan="3" class="total-cancelado">Valor Total vendas Canceladas:</td>
                <td class="total-cancelado">R$ <?= number_format($total_cancelado, 2, ',', '.') ?></td>
            </tr> 
            <?php } ?>
        </tfoot>   

    </table>
</body>
</html>
