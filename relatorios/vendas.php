<?php

include '../conexao.php';

$sql = "
SELECT
v.id,
v.data_venda,
c.nome,
v.valor_total,
v.status
FROM vendas v
LEFT JOIN clientes c ON c.id = v.cliente_id
ORDER BY v.id DESC
";

$res = pg_query($con,$sql);

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Relatório de Vendas</title>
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
    background: #f2f2f2;
}

.baixo{
    color:red;
    font-weight:bold;
}

.btn{
    display:inline-block;
    margin-top:20px;
    padding:10px 20px;
    background: #0066cc;
    color:white;
    text-decoration:none;
    border-radius:20px;
}

.cancelada { 
    background-color: #ffe6e6 !important; color: #a94442; 
}

.badge-cancelada { 
    color: red; font-weight: bold; 
}

.badge-concluida { 
    color: green; font-weight: bold; 
}

</style>
</head>
<body>
<h2>Relatório de Vendas</h2>

<a class="btn" href="../index.php">Voltar ao Menu</a><br><br>

<table border="1">

<tr>
<th>Venda</th>
<th>Cliente</th>
<th>Data</th>
<th>Total</th>
<th>Status</th>
<th>Ações</th>
</tr>

<?php while($row = pg_fetch_assoc($res)){ 
    $is_cancelada = ($row['status'] === 'CANCELADA');
?>

<tr class="<?= $is_cancelada ? 'cancelada' : '' ?>">

<td><?= $row['id'] ?></td>

<td><?= $row['nome'] ?></td>

<td><?= date('d/m/Y', strtotime($row['data_venda'])) ?></td>

<td>R$ <?= number_format($row['valor_total'],2,',','.') ?></td>
<td>
    <?php if($is_cancelada){ ?>
        <span class="badge-cancelada">CANCELADA</span>
    <?php } else { ?>
        <span class="badge-concluida">CONCLUÍDA</span>
    <?php } ?>
</td>
<td>
    <?php if(!$is_cancelada){ ?>
        <a href="cancelar.php?id=<?= $row['id'] ?>" 
            onclick="return confirm('Deseja cancelar a venda #<?= $row['id'] ?>? Os itens voltarão ao estoque.');"
            style="color: #C0262C; font-weight: bold; text-decoration: none;">
            Cancelar
        </a>
    <?php } else { ?>
        <span style="color: #888;">-</span>
    <?php } ?>
</td>
</tr>

<?php } ?>

</table>
</body>
</html>
