<footer class="piedDePage">
    <p>Snack Ti Payet · Paiement en espèces au retrait</p>
    <p>Boissons en vente sur place.</p>
    <?php
    // lien discret vers la connexion du gérant (caché quand il est déjà connecté)
    // $estAdmin est défini par la page qui inclut ce module (index.php)
    if (empty($estAdmin)) {
        echo '<a class="lienGerant" id="lienGerant" href="index.php?connexion=1">Espace gérant</a>';
    }
    ?>
</footer>
