<?php
// Overzicht van alle Lieve Tandartsen met een eigen pagina, per plaats.
declare(strict_types=1);
require __DIR__ . '/gedeeld.php';
$alle = lieve_paginas();
pagina_kop('Lieve Tandartsen in Nederland, per plaats | alletandartsen.nl', 'Bang voor de tandarts? Bekijk per plaats de praktijken met het label De Lieve Tandarts, met uitleg, foto en beoordelingen.', 'https://alletandartsen.nl/tandarts/');
?>
<nav aria-label="Kruimelpad"><a href="/">Alle tandartsen</a> › Lieve Tandartsen</nav>
<h1>Lieve Tandartsen in Nederland</h1>
<p>Zie je op tegen de tandarts? Deze praktijken hebben het label De Lieve Tandarts en hebben extra aandacht voor mensen die een bezoek spannend vinden. Kies een praktijk om te lezen hoe het er daar aan toe gaat.</p>
<ul class="lijst">
<?php foreach ($alle as $p): ?>
<li><b><?= e($p['plaats']) ?></b> <a href="/tandarts/<?= e($p['slug']) ?>/"><?= e($p['naam']) ?></a></li>
<?php endforeach ?>
</ul>
<p><a href="/">Zoek tussen alle tandartsen in Nederland</a> of bekijk <a href="/tandarts/plaatsen/">alle tandartsen per plaats</a>.</p>
</main>
</body>
</html>
