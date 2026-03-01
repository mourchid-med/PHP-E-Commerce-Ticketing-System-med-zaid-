<?php session_start();
 $utilisateur_id = $_SESSION['user_id']  || NULL; 
 $role=$_SESSION['rol']?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vente de Guichets en Ligne</title>
    <script src="https://kit.fontawesome.com/92d70a2fd8.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="home.css">
    <style>
        /* ... (vos styles CSS existants) ... */
        .produit form {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-top: 10px; /* Ajouter un peu d'espace au-dessus du formulaire */
        }

        .produit label {
            margin-bottom: 5px;
        }

        .produit .quantite-input {
            width: 60px;
            margin-bottom: 10px;
            text-align: center;
        }

        .success-message {
            color: green;
            margin-top: 10px;
            padding: 8px;
            border: 1px solid green;
            background-color: #e0ffe0;
            text-align: center;
        }

        .error-message {
            color: red;
            margin-top: 10px;
            padding: 8px;
            border: 1px solid red;
            background-color: #ffe0e0;
            text-align: center;
        }

        .search-results-container {
            margin-top: 20px;
            border-top: 1px solid #ccc;
            padding-top: 20px;
        }

        .search-results-container h2 {
            margin-bottom: 10px;
        }

        .search-results-container ul {
            list-style: none;
            padding: 0;
        }

        .search-results-container li {
            padding: 5px 0;
            border-bottom: 1px dotted #eee;
        }

        .search-results-container li:last-child {
            border-bottom: none;
        }
    </style>
</head>
<body>

    <header>

        <div class="header">
            <nav>
                <ul class="menu">
                    <li><a href="">Acceuil</a></li>
                    <li><a href="sercive.html">Service</a></li>
                    <li><a href="contact.html">Contact</a></li>
                    <li><a href="propos.html">A propos</a></li>
                    <li><a href="panier.php">Panier</a></li>
                    <?php if($role=='admin'){echo '<li>' .'<a href="admin.php">Admin</a>'. '</li>';}?>
                </ul>
                <form method="get" action="">
                    <input type="text" name="q" placeholder="Rechercher...">
                    <input type="submit" value="Rechercher">
                </form>
            </nav>
        </div>

    </header>

    <h1 class="titre">Nouveautés:</h1>

    <div class="slider">
        <div class="list">
            <div class="item">
               <a href="test13.html"><img src="s12.png" alt=""></a>
            </div>
            <div class="item">
               <a href="test17.html"> <img src="s16.png" alt=""></a>
            </div>
            <div class="item">
                <a href="test21.html"><img src="s20.png" alt=""></a>
            </div>
            <div class="item">
                <a href="test20.html"><img src="s19.png" alt=""></a>
            </div>
            <div class="item">
                <a href="test12.html"><img src="s5.png" alt=""></a>
            </div>
        </div>
        <div class="buttons">
            <button id="prev"><</button>
            <button id="next">></button>
        </div>
        <ul class="dots">
            <li class="active"></li>
            <li></li>
            <li></li>
            <li></li>
            <li></li>
        </ul>
    </div>
<script src="home.js"></script>


    <main>
        <section id="produits" class="produits-section">
            <h2>Nos Guichets Disponibles</h2>

            <div class="categories">
                <button onclick="filtrerParCategorie('Théatre')">Théatre</button>
                <button onclick="filtrerParCategorie('')">Evenement</button>
                <button onclick="filtrerParCategorie('Sport')">Sport</button>
                <button onclick="afficherTousLesProduits('')">Tous les Produits</button>
            </div>

            <div class="produits-container">
                <?php
                
                $host = '127.0.0.1';
                $dbname = 'inscriptions';
                $username = 'root';
                $password = '';
                $pdo = null; // Initialiser la connexion PDO
               
                $utilisateur_id = $_SESSION['user_id']  ; // Récupérer l'ID utilisateur (si connecté)
                try {
                    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
             
                    if (isset($_GET['q']) && $pdo) {
                        $query = htmlspecialchars(trim($_GET['q']));
                        if (!empty($query)) {
                            try {
                                $stmt_search = $pdo->prepare("
                                    SELECT
                                        e.evenement_id,
                                        e.nom,
                                        e.description,
                                        e.prix,
                                        (SELECT chemin_image FROM evenement_images WHERE evenement_id = e.evenement_id LIMIT 1) AS chemin_image
                                    FROM evenements e
                                    WHERE e.nom LIKE :query
                                ");
                                $stmt_search->bindValue(':query', '%' . $query . '%', PDO::PARAM_STR);
                                $stmt_search->execute();
                                $searchResults = $stmt_search->fetchAll(PDO::FETCH_ASSOC);
                             
                                if ($searchResults) {
                                    echo '<div class="search-results-container">';
                                echo '<h2>Résultats de la recherche pour : ' . htmlspecialchars($query) . '</h2>';
                                echo '<ul>';
                                foreach ($searchResults as $produit) {
                                    $image = $produit['chemin_image'] ? $produit['chemin_image'] : 'https://via.placeholder.com/300x200';
                                    $description = $produit['description'] ? substr($produit['description'], 0, 150) . '...' : 'Pas de description disponible.';
                                    echo '<div class="produit">';
                                    echo '<img src="' . htmlspecialchars($image) . '" alt="' . htmlspecialchars($produit['nom']) . '">';
                                    echo '<h3>' . htmlspecialchars($produit['nom']) . '</h3>';
                                    echo '<p>' . htmlspecialchars($description) . '</p>';
                                    echo '<p class="prix">€' . htmlspecialchars($produit['prix']) . '</p>';
            
                                    // Formulaire d'ajout au panier
                                    echo '<form method="post">';
                                    echo '<input type="hidden" name="ajouter_au_panier">';
                                    echo '<input type="hidden" name="produit_id" value="' . htmlspecialchars($produit['evenement_id']) . '">';
                                    echo '<label for="quantite_' . htmlspecialchars($produit['evenement_id']) . '">Quantité:</label>';
                                    echo '<input type="number" id="quantite_' . htmlspecialchars($produit['evenement_id']) . '" name="quantite" value="1" min="1" class="quantite-input">';
                                    echo '<button type="submit" class="ajouter-panier-btn">Ajouter au Panier</button>';
                                    echo '</form>';
            
                                    echo '</div>';
                                }
                            }}
                             catch (PDOException $e) {
                                echo '<div class="search-results-container">';
                                echo '<p>Erreur lors de la recherche : ' . $e->getMessage() . '</p>';
                                echo '</div>';
                            }
                        } else {
                            echo '<div class="search-results-container">';
                            echo '<p>Veuillez entrer un terme de recherche.</p>';
                            echo '</div>';
                        }
                    }
                    else{
                    // Traitement de l'ajout au panier
                    if ($utilisateur_id && isset($_POST['ajouter_au_panier'])) {
                        $produit_id = filter_input(INPUT_POST, 'produit_id', FILTER_SANITIZE_NUMBER_INT);
                        $quantite = filter_input(INPUT_POST, 'quantite', FILTER_SANITIZE_NUMBER_INT);

                        if ($produit_id && $quantite > 0) {
                            $stmt_check = $pdo->prepare("SELECT id, quantite FROM panier WHERE utilisateur_id = :utilisateur_id AND produit_id = :produit_id");
                            $stmt_check->execute(['utilisateur_id' => $utilisateur_id, 'produit_id' => $produit_id]);
                            $existing_item = $stmt_check->fetch();

                            if ($existing_item) {
                                $nouvelle_quantite = $existing_item['quantite'] + $quantite;
                                $stmt_update = $pdo->prepare("UPDATE panier SET quantite = :quantite WHERE id = :id");
                                $stmt_update->execute(['quantite' => $nouvelle_quantite, 'id' => $existing_item['id']]);
                                
                            } else {
                                $stmt_insert = $pdo->prepare("INSERT INTO panier (utilisateur_id, produit_id, quantite) VALUES (:utilisateur_id, :produit_id, :quantite)");
                                $stmt_insert->execute(['utilisateur_id' => $utilisateur_id, 'produit_id' => $produit_id, 'quantite' => $quantite]);
                                echo '<p class="success-message">Ajouté au panier.</p>';
                            }
                        } else {
                            echo '<p class="error-message">Erreur: Produit ou quantité invalide.</p>';
                        }
                    }
                    //more
                    

                    // Préparer et exécuter la requête pour récupérer les événements (produits)
                    $stmt_select_events = $pdo->prepare("
                        SELECT
                            e.evenement_id,
                            e.nom,
                            e.date_debut,
                            e.date_fin,
                            e.description,
                            e.lieu,
                            e.prix,
                            e.categorie,
                           
                            (SELECT chemin_image FROM evenement_images WHERE evenement_id = e.evenement_id LIMIT 1) AS chemin_image
                        FROM evenements e
                    ");
                    $stmt_select_events->execute();
                    $produits = $stmt_select_events->fetchAll(PDO::FETCH_ASSOC);

                    // Afficher les produits
                    foreach ($produits as $produit) {
                        $image = $produit['chemin_image'] ? $produit['chemin_image'] : 'https://via.placeholder.com/300x200';
                        $description = $produit['description'] ? substr($produit['description'], 0, 150) . '...' : 'Pas de description disponible.';
                        echo '<div class="produit" data-categorie="' . htmlspecialchars($produit['categorie']) . '">';
                        echo '<img src="' . htmlspecialchars($image) . '" alt="' . htmlspecialchars($produit['nom']) . '">';
                        echo '<h3>' . htmlspecialchars($produit['nom']) . '</h3>';
                        echo '<p>' . htmlspecialchars($description) . '</p>';
                        echo '<p class="prix">€' . htmlspecialchars($produit['prix']) . '</p>';

                        // Formulaire d'ajout au panier
                        echo '<form method="post">';
                        echo '<input type="hidden" name="ajouter_au_panier">';
                        
                        echo '<input type="hidden" name="produit_id" value="' . htmlspecialchars($produit['evenement_id']) . '">';
                        echo '<label for="quantite_' . htmlspecialchars($produit['evenement_id']) . '">Quantité:</label>';
                        echo '<input type="number" id="quantite_' . htmlspecialchars($produit['evenement_id']) . '" name="quantite" value="1" min="1" class="quantite-input">';
                        echo '<button type="submit" class="ajouter-panier-btn">Ajouter au Panier</button>' ;
                       echo '</form>';
                       ?>
                        <form action="more2.php" method="post">
                        <input type="hidden" name="produit_id" value="<?php echo htmlspecialchars($produit['evenement_id']); ?>">
                        <button type="submit">More</button>
                    </form>
                       <?php

                        
                         
                
                      
                         

                        echo '</div>';
                    }
                }
                } catch (PDOException $e) {
                    echo "Erreur de connexion à la base de données : " . $e->getMessage();
                }

                // Section de recherche
                

                // Fermer la connexion PDO à la fin du script
                $pdo = null;
                ?>
            </div>

        </section>

    </main>

    <footer id="contact">
        <div class="container">
            <p>Contactez-nous : Zd.oussama@gmail.com</p>
        </div>
    </footer>
  <?php echo '<p>' . $utilisateur_id .$role . '</p>'; ?>
    <script src="home.js"></script>
</body>
</html>