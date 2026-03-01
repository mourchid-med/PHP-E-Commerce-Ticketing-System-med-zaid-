<?php
session_start();
$utilisateur_id = $_SESSION['user_id'] ?? null;
$role = $_SESSION['rol'] ?? null;

$host = '127.0.0.1';
$dbname = 'inscriptions';
$username = 'root';
$password = '';
$pdo = null;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}

// Traitement de l'ajout au panier
if ($utilisateur_id && isset($_POST['ajouter_au_panier']) && $pdo) {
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
            echo '<p class="success-message">Quantité mise à jour dans le panier.</p>';
        } else {
            $stmt_insert = $pdo->prepare("INSERT INTO panier (utilisateur_id, produit_id, quantite) VALUES (:utilisateur_id, :produit_id, :quantite)");
            $stmt_insert->execute(['utilisateur_id' => $utilisateur_id, 'produit_id' => $produit_id, 'quantite' => $quantite]);
            echo '<p class="success-message">Ajouté au panier.</p>';
        }
    } else {
        echo '<p class="error-message">Erreur: Produit ou quantité invalide.</p>';
    }
}

// Recherche de produits
$searchResults = [];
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
                    (SELECT chemin_image FROM evenement_images WHERE evenement_id = e.evenement_id LIMIT 1) AS chemin_image,
                    e.categorie
                FROM evenements e
                WHERE e.nom LIKE :query OR e.description LIKE :query OR e.lieu LIKE :query OR e.categorie LIKE :query
            ");
            $stmt_search->bindValue(':query', '%' . $query . '%', PDO::PARAM_STR);
            $stmt_search->execute();
            $searchResults = $stmt_search->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            echo '<div class="search-results-container">';
            echo '<p class="error-message">Erreur lors de la recherche : ' . $e->getMessage() . '</p>';
            echo '</div>';
        }
    } else {
        echo '<div class="search-results-container">';
        echo '<p>Veuillez entrer un terme de recherche.</p>';
        echo '</div>';
    }
}

// Gestion de l'affichage "Plus d'événements"
$nombre_produits_par_page = 6; // Vous pouvez ajuster ce nombre
$page_actuelle = $_GET['page'] ?? 1;
$offset = ($page_actuelle - 1) * $nombre_produits_par_page;

// Sélectionner et afficher les événements (produits)
$produits = [];
$total_produits = 0;
if (empty($_GET['q']) && $pdo) {
    try {
        // Récupérer le nombre total de produits
        $stmt_count = $pdo->query("SELECT COUNT(*) FROM evenements");
        $total_produits = $stmt_count->fetchColumn();

        // Récupérer les produits pour la page actuelle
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
            LIMIT :offset, :limit
        ");
        $stmt_select_events->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt_select_events->bindValue(':limit', $nombre_produits_par_page, PDO::PARAM_INT);
        $stmt_select_events->execute();
        $produits = $stmt_select_events->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo "Erreur lors de la récupération des événements : " . $e->getMessage();
    }
}

$total_pages = ceil($total_produits / $nombre_produits_par_page);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vente de Guichets en Ligne</title>
    <script src="https://kit.fontawesome.com/92d70a2fd8.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="home.css">
    <style>
    /* Styles CSS plus développés et produits agrandis avec espace réduit */
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        margin: 0;
        padding: 0;
        background-color: #f7f7f7;
        color: #333;
        line-height: 1.6;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }

    /* Header amélioré */
    header {
        background-color: #2c3e50; /* Couleur bleu foncé moderne */
        color: white;
        padding: 1.5em 0;
        text-align: center;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        position: sticky; /* Fixe le header en haut lors du défilement */
        top: 0;
        z-index: 100;
    }

    nav {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    nav .menu {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
    }

    nav .menu li {
        margin: 0 1.5em;
    }

    nav .menu a {
        color: white;
        text-decoration: none;
        font-weight: bold;
        transition: color 0.3s ease;
    }

    nav .menu a:hover {
        color: #f39c12; /* Couleur orange accent */
    }

    nav form {
        display: flex;
    }

    nav input[type="text"] {
        padding: 0.7em;
        border: none;
        border-radius: 5px 0 0 5px;
        font-size: 1em;
        color: #333;
    }

    nav input[type="submit"] {
        background-color: #f39c12; /* Couleur orange accent */
        color: white;
        border: none;
        padding: 0.7em 1.2em;
        border-radius: 0 5px 5px 0;
        cursor: pointer;
        font-size: 1em;
        transition: background-color 0.3s ease;
    }

    nav input[type="submit"]:hover {
        background-color: #e68a00;
    }

    /* Titre principal */
    .titre {
        text-align: center;
        margin: 2em 0;
        color: #2c3e50;
        font-size: 2.5em;
        font-weight: bold;
    }

    /* Slider stylisé */
    .slider {
        overflow: hidden;
        margin-bottom: 2em;
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    /* Section des produits */
    .produits-section {
        padding: 2em;
        max-width: 1200px;
        
        margin: 2em auto;
        background-color: white;
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    .produits-section h2 {
        text-align: center;
        margin-bottom: 1.5em;
        color: #2c3e50;
        font-size: 2em;
        font-weight: bold;
    }

    /* Catégories en badges */
    .categories {
        text-align: center;
        margin-bottom: 1.5em;
    }

    .categories button {
        padding: 0.7em 1.2em;
        margin: 0 0.5em;
        border: none;
        border-radius: 20px;
        cursor: pointer;
        background-color: #3498db; /* Couleur bleu clair */
        color: white;
        font-size: 0.9em;
        transition: background-color 0.3s ease;
    }

    .categories button:hover {
        background-color: #2980b9;
    }

    /* Grid des produits améliorée et agrandie avec espace réduit */
    .produits-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); /* Largeur minimale inchangée */
        gap: 1.5em; /* Réduction de l'espacement entre les produits */
        padding: 1em; /* Padding autour de la grille inchangé */
    }

    .produit {
        width:  350px;
        border: 1px solid #e0e0e0;
        border-radius: 10px; /* Bords un peu plus arrondis */
        padding: 2em; /* Augmentation du padding intérieur */
        text-align: center;
        background-color: #f9f9f9;
        transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
    }

    .produit:hover {
        transform: translateY(-8px); /* Soulèvement un peu plus important au survol */
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2); /* Ombre plus prononcée au survol */
    }

    .produit img {
        max-width: 100%; /* L'image prendra jusqu'à 80% de la largeur du conteneur */
        height: auto;
        border-radius: 8px;
        margin-bottom: 1.2em;
        box-shadow: 0 3px 6px rgba(0, 0, 0, 0.1);
    }

    .produit h3 {
        margin-top: 0;
        margin-bottom: 0.7em;
        font-size: 1.6em; /* Titre un peu plus grand */
        color: #2c3e50;
    }

    .produit .prix {
        color: #e67e22;
        font-weight: bold;
        margin-bottom: 1.2em;
        font-size: 1.2em; /* Prix un peu plus grand */
    }

    .produit form {
        display: flex;
        flex-direction: column;
        align-items: center;
        margin-top: 1em;
    }

    .produit label {
        margin-bottom: 0.6em;
        font-size: 1em; /* Label un peu plus grand */
        color: #555;
    }

    .produit .quantite-input {
        width: 80px; /* Input de quantité un peu plus large */
        padding: 0.7em;
        margin-bottom: 1.2em;
        text-align: center;
        border: 1px solid #ccc;
        border-radius: 6px;
        font-size: 1em; /* Input de quantité un peu plus grand */
    }

    .produit .ajouter-panier-btn {
        background-color: #27ae60;
        color: white;
        border: none;
        padding: 1em 2em; /* Bouton d'ajout au panier plus grand */
        border-radius: 6px;
        cursor: pointer;
        font-size: 1em; /* Texte du bouton un peu plus grand */
        transition: background-color 0.3s ease;
    }

    .produit .ajouter-panier-btn:hover {
        background-color: #219653;
    }

    .produit button[type="submit"]:not(.ajouter-panier-btn) {
        background-color: #7f8c8d;
        color: white;
        border: none;
        padding: 0.8em 1.2em; /* Autres boutons un peu plus grands */
        border-radius: 6px;
        cursor: pointer;
        font-size: 0.9em;
        margin-top: 0.7em;
        transition: background-color 0.3s ease;
    }

    .produit button[type="submit"]:not(.ajouter-panier-btn):hover {
        background-color: #6c7a7e;
    }

    /* Messages de succès et d'erreur */
    .success-message, .error-message {
        margin-top: 1em;
        padding: 1em;
        text-align: center;
        border-radius: 5px;
        font-size: 0.9em;
    }

    .success-message {
        color: #27ae60;
        background-color: #d4edda;
        border: 1px solid #c3e6cb;
    }

    .error-message {
        color: #c0392b;
        background-color: #f8d7da;
        border: 1px solid #f5c6cb;
    }

    /* Résultats de recherche */
    .search-results-container {
        
    margin-top: 3em; /* Augmentation de la marge supérieure pour plus d'espace */
    padding-top: 3em; /* Augmentation du padding supérieur pour plus d'espace intérieur */
    border-top: 2px solid #ccc; /* Bordure plus épaisse et légèrement plus foncée */
    background-color: #fefefe; /* Ajout d'un arrière-plan clair pour démarquer la section */
    border-radius: 8px; /* Bords arrondis pour un aspect plus doux */
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05); /* Légère ombre pour la profondeur */
    display: grid;
  grid-template-columns: auto auto auto; /* Définit trois colonnes de largeur automatique */
  gap:
   
}

.search-results-container h2 {
    margin-bottom: 1.5em; /* Augmentation de la marge inférieure du titre */
    color: #333; /* Couleur du titre légèrement plus foncée */
    font-size: 2em; /* Taille du titre légèrement plus grande */
    font-weight: 600; /* Police légèrement plus épaisse */
    text-align: left; /* Alignement du titre à gauche pour un style plus moderne */
    padding-left: 20px; /* Ajout d'un peu de padding à gauche du titre */
    border-bottom: 1px solid #eee; /* Ajout d'une ligne sous le titre */
    padding-bottom: 0.8em; /* Ajout de padding sous le titre */
   
    
    
}

.search-results-container ul {
    list-style: none;
    padding: 0 20px; /* Ajout de padding à gauche et à droite de la liste */
    
}

.search-results-container li {
    padding: 1em 0; /* Augmentation du padding vertical pour plus d'espace entre les éléments */
    border-bottom: 1px solid #ddd; /* Bordure plus visible entre les éléments */
    display: flex; /* Utilisation de flexbox pour aligner potentiellement des éléments dans chaque li */
    align-items: center; /* Alignement vertical au centre */
}

.search-results-container li:last-child {
    border-bottom: none;
}

/* Si vous affichez des images ou d'autres éléments dans les résultats de recherche, vous pouvez les styliser ici */
.search-results-container li img {
    max-width: 80px;
    height: auto;
    margin-right: 1em;
    border-radius: 4px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}

.search-results-container li a {
    text-decoration: none;
    color: #007bff; /* Couleur bleue pour les liens */
    font-weight: 500;
    transition: color 0.3s ease;
}

.search-results-container li a:hover {
    color: #0056b3;
}

.search-results-container li p {
    margin: 0;
    color: #555;
}

    /* Pagination */
    .pagination {
        margin-top: 2em;
        text-align: center;
    }

    .pagination a, .pagination span {
        display: inline-block;
        padding: 0.7em 1.2em;
        margin: 0 0.3em;
        border: 1px solid #ccc;
        border-radius: 5px;
        text-decoration: none;
        color: #333;
        font-size: 0.9em;
        transition: background-color 0.3s ease, color 0.3s ease;
    }

    .pagination a:hover {
        background-color: #f0f0f0;
    }

    .pagination .current {
        background-color: #007bff;
        color: white;
        border-color: #007bff;
    }

    /* Footer modernisé */
    footer {
        background-color: #34495e; /* Couleur bleu gris foncé */
        color: white;
        text-align: center;
        padding: 1.5em 0;
        position: relative;
        bottom: 0;
        width: 100%;
        font-size: 0.9em;
    }

    footer .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
    }

    /* Informations utilisateur/rôle (si connecté) */
    p.user-info {
        text-align: center;
        margin-top: 1em;
        color: #777;
        font-size: 0.8em;
    }
</style>
</head>
<body>

    <header>
        <nav>
            <ul class="menu">
                <li><a href="">Accueil</a></li>
                <li><a href="sercive.html">Service</a></li>
                <li><a href="contact.html">Contact</a></li>
                <li><a href="propos.html">A propos</a></li>
                <li><a href="panier.php">Panier</a></li>
                <?php if ($role == 'admin') : ?>
                    <li><a href="admin.php">Admin</a></li>
                <?php endif; ?>
            </ul>
            <form method="get" action="">
                <input type="text" name="q" placeholder="Rechercher...">
                <input type="submit" value="Rechercher">
            </form>
        </nav>
    </header>
   <?php if (empty($searchResults)){
   
  
   echo '<h1 class="titre">Nouveautés:</h1>';
   echo '<div class="slider">';
   echo '    <div class="list">';
   echo '        <div class="item">';
   echo '            <a href="test13.html"><img src="s12.png" alt=""></a>';
   echo '        </div>';
   echo '        <div class="item">';
   echo '            <a href="test17.html"> <img src="s16.png" alt=""></a>';
   echo '        </div>';
   echo '        <div class="item">';
   echo '            <a href="test21.html"><img src="s20.png" alt=""></a>';
   echo '        </div>';
   echo '        <div class="item">';
   echo '            <a href="test20.html"><img src="s19.png" alt=""></a>';
   echo '        </div>';
   echo '        <div class="item">';
   echo '            <a href="test12.html"><img src="s5.png" alt=""></a>';
   echo '        </div>';
   echo '    </div> ';
   echo '    <div class="buttons">';
   echo '        <button id="prev">&lt;</button>';
   echo '        <button id="next">&gt;</button>';
   echo '    </div>';
   echo '    <ul class="dots">';
   echo '        <li class="active"></li>';
   echo '        <li></li>';
   echo '        <li></li>';
   echo '        <li></li>';
   echo '        <li></li>';
   echo '    </ul>';
   echo '</div>';
   }
     ?>
    <script src="home.js"></script>


    <main>
        <section id="produits" class="produits-section">
            <h2>Nos Guichets Disponibles</h2>

            <div class="categories">
                <button onclick="filtrerParCategorie('Théatre')">Théatre</button>
                <button onclick="filtrerParCategorie('Evenement')">Evenement</button>
                <button onclick="filtrerParCategorie('Sport')">Sport</button>
                <button onclick="afficherTousLesProduits()">Tous les Produits</button>
            </div>

            <div class="produits-container">
                <?php
                if (!empty($searchResults)) :
                    
                    echo '<div class="search-results-container">';
                    echo '<h2>Résultats de la recherche pour : ' . htmlspecialchars($query) . '</h2>'; 
                    
                    foreach ($searchResults as $produit) :
                        $image = $produit['chemin_image'] ?? 'https://via.placeholder.com/300x200';
                        $description = $produit['description'] ? substr($produit['description'], 0, 150) . '...' : 'Pas de description disponible.';
                        echo '<div class="produit" data-categorie="' . htmlspecialchars($produit['categorie']) . '">';
                        echo '<img src="' . htmlspecialchars($image) . '" alt="' . htmlspecialchars($produit['nom']) . '">';
                        echo '<h3>' . htmlspecialchars($produit['nom']) . '</h3>';
                        echo '<p>' . htmlspecialchars($description) . '</p>';
                        echo '<p class="prix">€' . htmlspecialchars($produit['prix']) . '</p>';
                        echo '<form method="post">';
                        echo '<input type="hidden" name="ajouter_au_panier">';
                        echo '<input type="hidden" name="produit_id" value="' . htmlspecialchars($produit['evenement_id']) . '">';
                        echo '<label for="quantite_' . htmlspecialchars($produit['evenement_id']) . '">Quantité:</label>';
                        echo '<input type="number" id="quantite_' . htmlspecialchars($produit['evenement_id']) . '" name="quantite" value="1" min="1" class="quantite-input">';
                        echo '<button type="submit" class="ajouter-panier-btn">Ajouter au Panier</button>';
                        echo '</form>';
                        echo '<form action="more2.php" method="post">';
                        echo '<input type="hidden" name="produit_id" value="' . htmlspecialchars($produit['evenement_id']) . '">';
                        echo '<button type="submit">More</button>';
                        echo '</form>';
                        echo '</div>';
                    endforeach;
                    echo '</div>';
                elseif (!empty($produits)) :
                    foreach ($produits as $produit) :
                        $image = $produit['chemin_image'] ?? 'https://via.placeholder.com/300x200';
                        $description = $produit['description'] ? substr($produit['description'], 0, 150) . '...' : 'Pas de description disponible.';
                        echo '<div class="produit" data-categorie="' . htmlspecialchars($produit['categorie']) . '">';
                        echo '<img src="' . htmlspecialchars($image) . '" alt="' . htmlspecialchars($produit['nom']) . '">';
                        echo '<h3>' . htmlspecialchars($produit['nom']) . '</h3>';
                        echo '<p>' . htmlspecialchars($description) . '</p>';
                        echo '<p class="prix">€' . htmlspecialchars($produit['prix']) . '</p>';
                        echo '<form method="post">';
                        echo '<input type="hidden" name="ajouter_au_panier">';
                        echo '<input type="hidden" name="produit_id" value="' . htmlspecialchars($produit['evenement_id']) . '">';
                        echo '<label for="quantite_' . htmlspecialchars($produit['evenement_id']) . '">Quantité:</label>';
                        echo '<input type="number" id="quantite_' . htmlspecialchars($produit['evenement_id']) . '" name="quantite" value="1" min="1" class="quantite-input">';
                        echo '<button type="submit" class="ajouter-panier-btn">Ajouter au Panier</button>';
                        echo '</form>';
                        echo '<form action="more2.php" method="post">';
                        echo '<input type="hidden" name="produit_id" value="' . htmlspecialchars($produit['evenement_id']) . '">';
                        echo '<button type="submit">More</button>';
                        echo '</form>';
                        echo '</div>';
                    endforeach;
                else :
                    echo '<p>Aucun produit disponible pour le moment.</p>';
                endif;
                ?>
            </div>

            <?php if ($total_pages > 1 && empty($_GET['q'])) : ?>
                <div class="pagination">
                    <?php if ($page_actuelle > 1) : ?>
                        <a href="?page=<?php echo $page_actuelle - 1; ?>">Précédent</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $total_pages; $i++) : ?>
                        <?php if ($i == $page_actuelle) : ?>
                            <span class="current"><?php echo $i; ?></span>
                        <?php else : ?>
                            <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page_actuelle < $total_pages) : ?>
                        <a href="?page=<?php echo $page_actuelle + 1; ?>">Suivant</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </section>

    </main>

    <footer>
        <div class="container">
            <p>Contactez-nous : Zd.oussama@gmail.com</p>
        </div>
    </footer>
    <?php if ($utilisateur_id) : ?>
        <p class="user-info">ID Utilisateur: <?php echo $utilisateur_id; ?></p>
    <?php endif; ?>
    <?php if ($role) : ?>
        <p class="user-info">Rôle: <?php echo $role; ?></p>
    <?php endif; ?>
    <script>
        function filtrerParCategorie(categorie) {
            const produits = document.querySelectorAll('.produit');
            produits.forEach(produit => {
                if (categorie === '' || produit.dataset.categorie === categorie) {
                    produit.style.display = 'block';
                } else {
                    produit.style.display = 'none';
                }
            });
        }

        function afficherTousLesProduits() {
            window.location.href = '?page=1'; // Rediriger vers la première page pour afficher tous les produits
        }

        const moreEventsButton = document.querySelector('.more-events-button');
        if (moreEventsButton) {
            moreEventsButton.addEventListener('click', function() {
                let nextPage = <?php echo $page_actuelle + 1; ?>;
                if (nextPage <= <?php echo $total_pages; ?> || <?php echo $total_pages === 0 ? 'true' : 'false'; ?>) {
                    window.location.href = '?page=' + nextPage;
                } else {
                    alert('Plus d\'événements à afficher.');
                }
            });
        }
    </script>
    <script src="home.js"></script>
</body>
</html>