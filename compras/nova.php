<?php include '../auth.php'; ?>

<?php

include '../conexao.php';

$sql = "SELECT * FROM fornecedores ORDER BY razao_social";

$res = pg_query($con, $sql);

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<title>compras</title>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
body{
font-family: Arial, Helvetica, sans-serif;
width: 50%;
margin: auto;
background-color: #aea7a7;
}


select{
    background-color: transparent;
    border: none;
    border-bottom: #000 solid 1px;
    font-size: 1.2em;
    color: #3e3a3a;
    width: 70%;
}

input[type="date"]{
    background-color: transparent;
    border: none;
    border-bottom: #000 solid 1px;
    font-size: 1.2em;
    color: #3e3a3a;
    width: 72%;
}

input[type="text"] {
    background-color: transparent;
    border: none;
    border-bottom: #000 solid 1px;
    font-size: 1.2em;
    color: #3e3a3a;
    width: 75%;
}

h2 {
color: #003366;
text-shadow: 2px 2px 5px #000;
}   

.btn {
background-color: #0066cc;
text-decoration: none;
/*background: linear-gradient(to bottom,  #6b1516 0%,#c0262c 30%,#c0262c 70%,#6b1516 100%); */
border: none;
border-radius: 30px;
font-size: 1em;
color: #fff;
padding: 10px 30px;
margin: 10px 0;
text-shadow: 2px 2px 5px #000;
cursor: pointer;
}

/* Tablet */
@media (max-width: 768px) {
    input[type="date"], input[type="date"], select{
        width: 100%;
        margin-left: 2%;
    }
    input::placeholder {
        fonte-size: 1rem;
    }
}

/* Celular */
@media (max-width: 480px) {
    input[type="date"], input[type="date"], select{
        width: 100%;
        margin-left: 2%;
    }
    input::placeholder {
        fonte-size: 1rem;
    }
}

</style>
</head>
<body>
<h2>Nova Compra</h2>

<form action="itens.php" method="post">

    <label>Fornecedor:</label>
    <select name="fornecedor_id" required>
        <?php while($f = pg_fetch_assoc($res)){ ?>
            <option value="<?= $f['id'] ?>">
                <?= htmlspecialchars($f['razao_social']) ?>
            </option>
        <?php } ?>
    </select><br><br>

    <label>Lote:</label>
    <input type="text" name="numero_lote" placeholder="Opcional (gerado automaticamente se vazio)"><br><br><br>
    
    <label>Fabricação:</label>
    <input type="date" name="numero_lote" placeholder="Opcional (vazio)"><br><br><br>

    <label>Validade:</label>
    <input type="date" name="data_validade" required>

    <p>
        <button class="btn" type="submit">Continuar</button>
        <a class="btn" href="index.php">Cancelar</a>
    </p>
</form>
</body>
</html>
