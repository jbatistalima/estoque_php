<?php
include '../auth.php';
include '../conexao.php';

/* LOTES VENCIDOS */

$sql_vencidos = "
    SELECT
    p.id,
    p.codigo,
    p.descricao,
    l.numero_lote,
    l.data_validade,
    l.quantidade_atual,
    (CURRENT_DATE - l.data_validade) AS dias_vencido
FROM lotes l
INNER JOIN produtos p
    ON p.id = l.produto_id
WHERE l.quantidade_atual > 0
AND l.data_validade < CURRENT_DATE
ORDER BY l.data_validade";


$res_vencidos = pg_query($con, $sql_vencidos);

/* PRÓXIMOS DO VENCIMENTO (30 DIAS)*/

$sql_vencer = "
    SELECT
        p.codigo,
        p.descricao,
        l.numero_lote,
        l.data_validade,
        l.quantidade_atual,
        (l.data_validade - CURRENT_DATE) AS dias_restantes
    FROM lotes l
    INNER JOIN produtos p
    ON p.id = l.produto_id
    WHERE l.quantidade_atual > 0
    AND l.data_validade BETWEEN CURRENT_DATE
    AND CURRENT_DATE + INTERVAL '30 days'
    ORDER BY l.data_validade
";

$res_vencer = pg_query($con, $sql_vencer);

/* TODOS OS LOTES */

$sql_lotes = "
    SELECT
        p.codigo,
        p.descricao,
        f.razao_social,
        l.numero_lote,
        l.quantidade_atual,
        l.data_validade
    FROM lotes l
    INNER JOIN produtos p ON p.id = l.produto_id
    LEFT JOIN compras_itens ci ON ci.id = l.compra_item_id
    LEFT JOIN compras c ON c.id = ci.compra_id
    LEFT JOIN fornecedores f ON f.id = c.fornecedor_id
    ORDER BY p.descricao, l.data_validade";


$res_lotes = pg_query($con, $sql_lotes);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">

<title>Controle de Validade</title>

<link rel="stylesheet" href="../css/estilo.css">

</head>

<body id="validade">

<div class="container">
    
    <h1>Controle de Validade</h1>
    <a class="btn" href="../index.php">Voltar ao Menu</a>


    <!-- LOTES VENCIDOS  -->

    <h2>Produtos Vencidos</h2>

    <table>

        <tr>
            <th>Código</th>
            <th>Produto</th>
            <th>Lote</th>
            <th>Validade</th>
            <th>Quantidade</th>
            <th>Dias Vencido</th>
        </tr>

        <?php while($row = pg_fetch_assoc($res_vencidos)): ?>

            <tr class="vencido">
             
                <td><?= htmlspecialchars($row['codigo']) ?></td>

                <td><?= htmlspecialchars($row['descricao']) ?></td>

                <td><?= htmlspecialchars($row['numero_lote']) ?></td>
                
                <td><?= !empty($row['data_validade']) ? date('d/m/Y', strtotime($row['data_validade'])) : 'Sem validade' ?></td>

                <!--td><?= date('d/m/Y', strtotime($row['data_validade'])) ?></td-->

                <td><?= $row['quantidade_atual'] ?></td>

                <td><?= $row['dias_vencido'] ?></td>

            </tr>

        <?php endwhile; ?>

    </table>

    <!--  VENCIMENTO PRÓXIMO -->

    <h2>Vencendo em até 30 dias</h2>

    <table>

        <tr>
            <th>Código</th>
            <th>Produto</th>
            <th>Lote</th>
            <th>Validade</th>
            <th>Quantidade</th>
            <th>Dias Restantes</th>
        </tr>

        <?php while($row = pg_fetch_assoc($res_vencer)): ?>

            <tr class="alerta">

                <td><?= htmlspecialchars($row['codigo']) ?></td>

                <td><?= htmlspecialchars($row['descricao']) ?></td>

                <td><?= htmlspecialchars($row['numero_lote']) ?></td>

                <td>
                    <?= date(
                        'd/m/Y',
                        strtotime($row['data_validade'])
                    ) ?>
                </td>

                <td><?= $row['quantidade_atual'] ?></td>

                <td><?= $row['dias_restantes'] ?></td>

            </tr>

        <?php endwhile; ?>

    </table>

    <!-- TODOS OS LOTES -->

    <h2>Todos os Lotes</h2>

    <table>

        <tr>
            <th>Código</th>
            <th>Produto</th>
            <th>Fornecedor</th>
            <th>Lote</th>
            <th>Quantidade</th>
            <th>Validade</th>
        </tr>

        <?php while($row = pg_fetch_assoc($res_lotes)): ?>

            <tr>

                <td><?= htmlspecialchars($row['codigo']) ?></td>

                <td><?= htmlspecialchars($row['descricao']) ?></td>

                <td><?= htmlspecialchars($row['razao_social']) ?></td>

                <td><?= htmlspecialchars($row['numero_lote']) ?></td>

                <td><?= $row['quantidade_atual'] ?></td>

                <td>
                    <?= date(
                        'd/m/Y',
                        strtotime($row['data_validade'])
                    ) ?>
                </td>

            </tr>

        <?php endwhile; ?>

    </table>

</div>
</body>
</html>
