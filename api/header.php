<?php
// header.php
session_start();
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Betriebsmessung ZAS Miesbach</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <h1>Betriebsmessung ZAS Miesbach</h1>
				<nav class="nav">
					<a href="index.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">Dashboard</a>
					<a href="kunden.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'kunden.php' ? 'active' : ''; ?>">Kunden</a>
					<a href="messtechniker.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'messtechniker.php' ? 'active' : ''; ?>">Messtechniker</a>
					<a href="messreihe.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'messreihe.php' ? 'active' : ''; ?>">Messreihen</a>
					<a href="labor.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'labor.php' ? 'active' : ''; ?>">Laborwerte</a>
					<a href="upload.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'upload.php' ? 'active' : ''; ?>">CSV Upload</a>
					<a href="stammdaten.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'stammdaten.php' ? 'active' : ''; ?>">Stammdaten</a>
				</nav>			
        </div>
    </header>
    <main class="container">