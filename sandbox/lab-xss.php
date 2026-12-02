<?php

// INPUTAN DARI FORM INPUT
// Pakai Prepare Statement -> DATABASE

// INPUTAN DARI USER ???? JANGAN PERCAYA
// Pakai htmlspecialchars
$name = $_GET['name'] ?? '';

?>

<!doctype html>
<html lang="id">
<meta charset="UTF-8">

<body>
   <!-- <p>Halo, <?= $name ?></p> -->
   <p>Halo, <?= htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
</body>

</html>