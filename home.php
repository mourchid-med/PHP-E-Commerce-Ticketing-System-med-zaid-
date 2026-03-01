<?php
// home.php

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vente de Guichets en Ligne</title>
    <link rel="stylesheet" href="home.css">
    <style>
        .produit img {
            max-height: 200px; /* Ajustez la hauteur maximale des images */
            width: auto;
        }
    </style>
</head>
<body>

    <header>
        <div class="container">
            <h1 class="logo">GuichetPro</h1>
            <nav>
                <ul>
                    <li><a href="#produits">Produits</a></li>
                    <li><a href="#panier">Panier (<span id="panier-count">0</span>)</a></li>
                    <li><a href="#contact">Contact</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <section id="produits" class="produits-section">
            <h2>Nos Événements Disponibles</h2>

            <div class="categories">
                <button onclick="filtrerParCategorie('sport')">Sport</button>
                <button onclick="filtrerParCategorie('evenement')">Événement</button>
                <button onclick="afficherTousLesProduits()">Tous les Événements</button>
            </div>

            <div class="produits-container" id="evenements-container">
                <?php
                $host = '127.0.0.1';
                $dbname = 'inscriptions';
                $username = 'root';
                $password = ''; // Remplacez par le nom de votre base de données

                try {
                    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
                    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    $stmt = $conn->prepare("
                        SELECT
                            
                            e.nom,
                            e.date_debut,
                            e.date_fin,
                            e.description,
                            e.lieu,
                            e.prix,
                            CASE
                                WHEN e.nom LIKE '%sport%' OR e.description LIKE '%sport%' THEN 'sport'
                                ELSE 'evenement'
                            END AS categorie,
                            (SELECT chemin_image FROM evenement_images WHERE evenement_id = e.evenement_id LIMIT 1) AS chemin_image
                        FROM evenements e
                    ");
                    $stmt->execute();
                    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($result as $row) {
                        $image = $row['chemin_image'] ? $row['chemin_image'] : 'https://via.placeholder.com/300x200';
                        $description = $row['description'] ? substr($row['description'], 0, 150) . '...' : 'Pas de description disponible.';
                        echo '<div class="produit" data-categorie="' . htmlspecialchars($row['categorie']) . '">';
                        echo '<img src="' . htmlspecialchars($image) . '" alt="' . htmlspecialchars($row['nom']) . '">';
                        echo '<h3>' . htmlspecialchars($row['nom']) . '</h3>';
                        echo '<p>' . htmlspecialchars($description) . '</p>';
                        echo '<p class="prix">€' . htmlspecialchars($row['prix']) . '</p>';
                        echo '<button onclick="ajouterAuPanier(\'' . htmlspecialchars($row['nom']) . '\', ' . htmlspecialchars($row['prix']) . ')">Ajouter au Panier</button>';
                        echo '</div>';
                    }

                } catch(PDOException $e) {
                    echo "Erreur de connexion à la base de données : " . $e->getMessage();
                }

                $conn = null;
                ?>
            </div>
        </section>

        <section id="panier" class="panier-section">
            <h2>Votre Panier</h2>
            <ul id="liste-panier"></ul>
            <p>Total: €<span id="total">0</span></p>
            <button onclick="finaliserAchat()">Finaliser l'Achat</button>
        </section>
    </main>

    <footer id="contact">
        <div class="container">
            <p>Contactez-nous : <a href="mailto:support@guichetpro.com">support@guichetpro.com</a></p>
        </div>
    </footer>

    <script>
        let panier = [];
        let panierCountElement = document.getElementById('panier-count');
        let listePanierElement = document.getElementById('liste-panier');
        let totalElement = document.getElementById('total');
        const evenementsContainer = document.getElementById('evenements-container');
        let tousLesEvenements = []; // Stocker tous les événements récupérés (sera rempli initialement par PHP)

        document.addEventListener('DOMContentLoaded', function() {
            // Récupérer les éléments de produits initialement chargés par PHP
            const produitsPHP = document.querySelectorAll('.produit');
            tousLesEvenements = Array.from(produitsPHP).map(produit => ({
                nom: produit.querySelector('h3').textContent,
                prix: parseFloat(produit.querySelector('.prix').textContent.replace('€', '')),
                categorie: produit.dataset.categorie,
                element: produit // Garder une référence à l'élément DOM pour la manipulation
            }));
            mettreAJourPanierAffichage();
        });

        function mettreAJourPanierAffichage() {
            panierCountElement.textContent = panier.length;
            listePanierElement.innerHTML = '';
            let totalPrix = 0;
            panier.forEach(item => {
                let listItem = document.createElement('li');
                listItem.textContent = ${item.nom} - €${item.prix};
                listePanierElement.appendChild(listItem);
                totalPrix += item.prix;
            });
            totalElement.textContent = totalPrix;
        }

        function ajouterAuPanier(nom, prix) {
            panier.push({ nom: nom, prix: prix });
            mettreAJourPanierAffichage();
        }

        function finaliserAchat() {
            if (panier.length > 0) {
                alert('Achat finalisé ! Merci pour votre commande.');
                panier = [];
                mettreAJourPanierAffichage();
                // Ici, vous pouvez ajouter une logique pour envoyer la commande au serveur
            } else {
                alert('Votre panier est vide.');
            }
        }

        function filtrerParCategorie(categorie) {
            const produits = document.querySelectorAll('.produit');
            produits.forEach(produit => {
                if (produit.dataset.categorie === categorie || categorie === 'tous') {
                    produit.style.display = 'block';
                } else {
                    produit.style.display = 'none';
                }
            });
        }

        function afficherTousLesProduits() {
            filtrerParCategorie('tous');
        }
    </script>
</body>
</html>