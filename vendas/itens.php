<?php

include '../conexao.php';

if(!isset($_POST['cliente_id'])){
header('Location: nova.php');
exit;
}

$cliente_id = $_POST['cliente_id'];

$sql = "
SELECT 
    l.id AS lote_id,
    l.numero_lote,
    l.data_validade,
    l.quantidade_atual,
    p.id AS produto_id,
    p.descricao,
    p.preco_venda
FROM lotes l
INNER JOIN produtos p ON l.produto_id = p.id
WHERE p.ativo = true
  AND l.data_validade >= CURRENT_DATE
  AND l.quantidade_atual > 0
ORDER BY p.descricao ASC, l.data_validade ASC
";

$res = pg_query($con, $sql);

?>

<style>
body{
font-family: Arial, Helvetica, sans-serif; 
background-color: #aea7a7;
}

form {
font-family: Arial, Helvetica, sans-serif;
width: 50%;
height: 90%;
margin-left: 25%;
background-color: #aea7a7;
}

h2 {
color: #003366;
text-shadow: 2px 2px 5px #000;
text-align: center;
margin-top: 5%;
}

input[type="number"], select {
background-color: transparent;
border: none;
border-bottom: #000 solid 1px;
font-size: 1.2em;
color: #3e3a3a;
width: 90%;
margin-top: 3%;
}

.btn {
background-color: #0066cc;
text-decoration: none;
border: none;
border-radius: 30px;
font-size: 1em;
color: #fff;
padding: 10px 30px;
margin-left: 2%;
text-shadow: 2px 2px 5px #000;
cursor: pointer;
}

</style>

<h2>Itens da Venda</h2>
<div id="conteudo">

<form action="salvar.php" method="post">

<input type="hidden" name="cliente_id" value="<?= $cliente_id ?>">

<table>

<?php for($i=0;$i<1;$i++){ ?>

<select name="lote_id[]" required>
    <option value="">Selecione o produto / lote</option>
    <?php
    pg_result_seek($res, 0);
    while($item = pg_fetch_assoc($res)){
        $validade = date('d/m/Y', strtotime($item['data_validade']));
        $saldo = number_format($item['quantidade_atual'], 2, ',', '.');
    ?>
        <option value="<?= $item['lote_id'] ?>">
            <?= $item['descricao'] ?> | Lote: <?= $item['numero_lote'] ?> (Val: <?= $validade ?> - Disp: <?= $saldo ?>)
        </option>
    <?php } ?>
</select>

<input type="number" name="quantidade[]" min="0.01" max="9999999999.99" step="0.01" placeholder="Quantidade" required>

<input type="number" name="valor_unitario[]" min="0" max="9999999999.99" step="0.01" placeholder="Valor unitário" required><br><br>

<?php } ?>

<p>
<button class="btn" type="submit">Salvar</button>
<a class="btn" href="index.php">Voltar</a>
</p>

</form>
</div>
