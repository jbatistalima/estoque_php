<?php

include '../auth.php';
include '../conexao.php';

if (!isset($_POST['fornecedor_id'])) {
header('Location: nova.php');
exit;
}

$fornecedor_id = $_POST['fornecedor_id'];

$produtos = "SELECT * FROM produtos ORDER BY descricao";


$res = pg_query($con, $produtos);

?>

<!DOCTYPE html>
<html lang="pt-br">
    <head>
        <meta charset="UTF-8">
        <title>Itens</title>
        <style>
            body{
            font-family: Arial, Helvetica, sans-serif;
            width: 50%;
            margin-left: 25%;
            background-color: #aea7a7;
            }

            input[type="text"], input[type="email"], input[type="number"], input[type="date"], select {
                background-color: transparent;
                border: none;
                border-bottom: #000 solid 1px;
                font-size: 1.2em;
                color: #3e3a3a;
                width: 80%;
            }

            h2 {
            color: #003366;
            text-shadow: 2px 2px 5px #000;
            }   

            .btn {
            background-color: #0066CC;
            text-decoration: none;
            border: none;
            border-radius: 30px;
            font-size: 1em;
            color: #fff;
            padding: 10px 20px;
            margin: 10px 0;
            text-shadow: 2px 2px 5px #000;
            cursor: pointer;
            }
        </style>
    </head>
    <body>
        <h2>Itens da Compra</h2>

        <form action="salvar.php" method="post">
            <input type="hidden" name="fornecedor_id" value="<?= $fornecedor_id ?>">
            <input type="hidden" name="numero_lote" value="<?= htmlspecialchars($_POST['numero_lote'] ?? '') ?>">
            <input type="hidden" name="data_fabricacao" value="<?= htmlspecialchars($_POST['data_fabricacao'] ?? '') ?>">
            <input type="hidden" name="data_validade" value="<?= htmlspecialchars($_POST['data_validade'] ?? '') ?>">
            <table>
                <tr>
                    <th>Produto</th>
                    <th>Qtd</th>
                    <th>Valor</th>
                </tr>

                <?php for($i=0;$i<1;$i++){ ?>

                <tr>
                    <td>
                    <select name="produto_id[]" required>
                    <option value="">Selecione</option>

                    <?php
                    pg_result_seek($res, 0);

                    while($produto = pg_fetch_assoc($res)){
                    echo "<option value='{$produto['id']}'>";
                    echo $produto['descricao'];
                    echo "</option>";
                    }
                    ?>
                    </select>

                    </td>
                    <td><input type="number" step="0.01" name="quantidade[]" required></td>
                    <td><input type="number" step="0.01" name="valor_unitario[]" required></td>
                </tr>

                <?php } ?>

            </table>
            <button class="btn" type="submit">Salvar Compra</button>
            <a class="btn" href="index.php">Voltar</a>
        </form>
    </body>
</html>
