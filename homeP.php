<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vente de Guichets en Ligne</title>
    <script src="https://kit.fontawesome.com/92d70a2fd8.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="home.css">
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
                </ul>
                <form method="get" action="recherche.php">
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
            
            <!-- Catégories de produits -->
            <div class="categories">
                <button onclick="filtrerParCategorie('standard')">Théatre</button>
                <button onclick="filtrerParCategorie('premium')">Evenement</button>
                <button onclick="filtrerParCategorie('deluxe')">Sport</button>
                <button onclick="afficherTousLesProduits()">Tous les Produits</button>
            </div>

            <div class="produits-container">
                <!-- Catégorie Theatre -->
                <div class="produit" data-categorie="standard">
                    <img src="s10.png" alt="Guichet Standard">
                    <h3>Le Fameux Duo SAID & WADIE à Casablanca (Date de l'Aïd)</h3>
                    <p>Armés d’un style qu’on ne peut comparer, le fameux duo Said & Wadii embarquent le public dans un spectacle enrichi de situations absurdes et de personnages inattendus.</p>
                    <p class="prix">50MAD</p>
                   <a href="test10.html"><button>Acheter</button></a> 
                </div>

                <div class="produit" data-categorie="standard">
                    <img src="s9 (1).png" alt="Guichet Standard">
                    <h3>Amine Radi à Casablanca</h3>
                    <p>A la base Il a fait une vidéo pour s’amuser avec ses potes.

                        Aujourd’hui Il est à plus 800 Millions de vues sur Internet.
                        
                        Après avoir débarqué de Casablanca à Paris pour devenir expert comptable, Amine Radi laisse tomber son poste en finance pour écrire son premier one man show.
                        </p>
                    <p class="prix">60MAD</p>
                    <a href="test11.html"><button>Acheter</button></a></div>

                    <div class="produit" data-categorie="standard">
                        <img src="s22.png" alt="Guichet Standard">
                        <h3>Gravity Comedy Show – Là où le rire vous transporte… jusqu’aux étoiles !</h3>
                        <p>gravity comedy show : Gravity Comedy Show

                            Gravity Comedy Show – L’humour qui vous transporte jusqu’aux étoiles ! 🚀😂
                            
                            Plongez dans une expérience unique avec le Gravity Comedy Show, un spectacle où le stand-up prend une toute nouvelle dimension ! 
                          
                        <p class="prix">100MAD</p>
                        <a href="test22.html"><button>Acheter</button></a></div>

                        <div class="produit" data-categorie="standard">
                            <img src="s23.png" alt="Guichet Standard">
                            <h3>Ezzoubair Hilal - Here We Show à Marrakech</h3>
                            <p>Un rêve devenu réalité ! Pour la première fois de sa carrière✨Ezzoubair Hilal monte sur scène avec son tout nouveau spectacle « Here We Show »🎭un concept innovant qu’il a imaginé depuis toujours👏🏻

                                Rendez-vous le 18 Avril au Cinéma Mégarama Marrakech📍pour une soirée placée sous le signe de l’humour et du talent😍
                                
                                Tickets disponibles en exclusivité sur notre site🎟
                            <p class="prix">250MAD</p>
                            <a href="test23.html"><button>Acheter</button></a></div>
                  
                <!-- Ajoutez ici d'autres produits standard si nécessaire -->

                <!-- Catégorie evenement -->
                <div class="produit" data-categorie="premium">
                    <img src="s12.png" alt="Guichet Premium">
                    <h3>Hoba Hoba Spirit est de retour à Agadir</h3>
                    <p>Hoba Hoba Spirit le groupe précurseur marocain de fusion, mêlant afro et gnaoua, revient pour enflammer les scènes 
                        avec leur énergie débordante et leurs rythmes uniques. Une expérience musicale inédite à ne pas manquer</p>
                    <p class="prix">100MAD</p>
                    <a href="test13.html"><button>Acheter</button></a>
                </div>
                <div class="produit" data-categorie="premium">
                    <img src="s13.png" alt="Guichet Premium">
                    <h3>Stormy à Agadir</h3>
                    <p>🔥 Vous l’avez demander ? Ne manquez pas alors le Show de STORMY au Théâtre Verdure à Agadir ! 🔥

                        Après le succès phénoménal de son album Iceberg et de ses hits incontournables comme "Popo" et "Maradona", 
                        Stormy vous donne rendez-vous au théâtre verdure d’Agadir le 19 Avril 2025 pour un concert électrique</p>
                    <p class="prix">250MAD</p>
                   <a href="test14.html"> <button>Acheter</button></a>
                </div>
                <div class="produit" data-categorie="premium">
                    <img src="s14.png" alt="Guichet Premium">
                    <h3>"Maestro Arsalane" à Casablanca</h3>
                    <p>Maestro Arslane – Sahrat Al Jomhor  05 Avril

                        Vivez une soirée musicale exceptionnelle avec Maestro Arslane et laissez-vous emporter par des mélodies envoûtantes. Une soirée unique à ne pas manquer !</p>
                    <p class="prix">300MAD</p>
                  <a href="test15.html"> <button>Acheter</button></a> 
                </div>
                <div class="produit" data-categorie="premium">
                    <img src="s15.png" alt="Guichet Premium">
                    <h3>MEHDI QAMOUM - GNAWA ROOTS SESSION</h3>
                    <p>MEHDI QAMOUM
                        Est un musicien, chanteur et compositeur originaire d’Agadir. Né en 1991, il puise dans la tradition gnawa la spiritualité du guembri et de la voix pour
                         créer une fusion entre rythmes africains, blues et rock moderne. Il a collaboré avec de nombreux artistes et participé à des 
                        festivals majeurs au Maroc et à l'international. Son projet actuel mêle groove, héritage culturel et sons contemporains</p>
                    <p class="prix">500MAD</p>
                    <a href="test16.html"><button>Acheter</button></a>
                </div>
                <div class="produit" data-categorie="premium">
                    <img src="s16.png" alt="Guichet Premium">
                    <h3>EDITH PIAF - OLYMPIA 61 à Casablanca</h3>
                    <p>Hommage à Édith Piaf : Revivez une soirée mythique

                        Pour la deuxième fois au Maroc, Nathalie ROMIER, LA meilleure interprète du répertoire de la môme, (d'après feu Jacques Chirac), recrée avec passion le récital légendaire
                         de 1961. Sans imiter Piaf, elle en restitue toute l’émotion et l’authenticité, transportant le public dans l’univers unique de l’icône française.</p>
                    <p class="prix">220MAD</p>
                    <a href="test17.html"><button>Acheter</button></a>
                </div>
                <div class="produit" data-categorie="premium">
                    <img src="s17.png" alt="Guichet Premium">
                    <h3>GNAWA DIFFUSION | CASA VINTAGE FEST</h3>
                    <p>Gnawa Diffusion enflammera la scène du Casa Vintage Festival le dimanche 20 avril 2025 ! Entre rythmes gnawa, reggae et sonorités du monde, Amazigh Kateb et son groupe vous embarqueront pour un voyage musical unique, mêlant engagement et énergie vibrante. Ne manquez pas ce moment exceptionnel !

                       </p>
                    <p class="prix">340MAD</p>
                    <a href="test18.html"><button>Acheter</button></a>
                </div>
                <div class="produit" data-categorie="premium">
                    <img src="s18.png" alt="Guichet Premium">
                    <h3>Djadja & Dinaz à Casablanca</h3>
                    <p>
                        🔥 DJADJA & DINAZ POUR LA 1ʳᵉ FOIS AU MAROC 🔥
                        
                        De On s’promet à Drôle de mentalité, en passant par Dans l’arène… le duo légendaire débarque enfin au bled pour un show historique ! 🚀🎤💥
                        📍 RDV le 26 Avril au Morocco Mall pour une ambiance 100% validée 
                        </p>
                    <p class="prix">200MAD</p>
                    <a href="test19.html"><button>Acheter</button></a>
                </div>
                <div class="produit" data-categorie="premium">
                    <img src="s19.png" alt="Guichet Premium">
                    <h3>Garou invite Corneille : un concert inoubliable à Rabat</h3>
                    <p>Entre Jazz et Blues. Entre humour et émotion. Entre culture francophone et racines anglo-saxonnes. Entre complicité et partage..
 
                        Pour sa première édition, le Hyunforgettable Show recevra aux côtés du grand crooner Garou, l’artiste francophone Corneille pour une heure trente de concert exclusif</p>
                    <p class="prix">500MAD</p>
                    <a href="test20.html"><button>Acheter</button></a>
                </div>
                <div class="produit" data-categorie="premium">
                    <img src="s20.png" alt="Guichet Premium">
                    <h3>ZAMDANE à Casablanca</h3>
                    <p>Originaire de Bab Doukkala, où il a vu le jour et grandi dans les rues vibrantes de Marrakech, Zamdane s’impose comme une révélation du rap marocain.🤩



                        Avec ses textes sincères et son flow percutant,  il vous donne rendez-vous le 3 mai à Casablanca au Studios des Arts pour découvrir son univers unique🔥</p>
                    <p class="prix">100MAD</p>
                    <a href="test21.html"><button>Acheter</button></a>
                </div>

                <!-- Catégorie Guichets sport -->
                <div class="produit" data-categorie="deluxe">
                    <img src="s1.png" alt="Guichet Deluxe">
                    <h3>La 2ème édition de la Course Féminine « 09 Mars 2024 »</h3>
                    <p>L’égalité de genre et la participation de la femme dans la société sont aujourd’hui des  marqueurs importants du développement. Leur renforcement constitue l’un des enjeux  majeurs du Maroc moderne.</p>
                    <p class="prix">200MAD</p>
                    <a href="test.html"><button>Acheter</button></a>
                </div>
                <div class="produit" data-categorie="deluxe">
                    <img src="s2.png" alt="Guichet Deluxe">
                    <h3>14éme édition du Marathon International de Casablanca</h3>
                    <p>Organisé depuis plusieurs années dans le ville de Casablanca, le MARATHON INTERNATIONAL DE CASABLANCA est l’évènement sportif le plus important de l’année. L’objectif de cet événement est de faire valoir les atouts de la ville dans un cadre sportif et citoyen.</p>
                    <p class="prix">50MAD</p>
                    <a href="test2.html"><button>Acheter</button></a>
                </div>
                <div class="produit" data-categorie="deluxe">
                    <img src="s3.png" alt="Guichet Deluxe">
                    <h3>FIFA 23 WEGAME CASA</h3>
                    <p>Amateurs de Gaming, on vous donne rendez-vous le 21 Décembre 2022 à l’Esplanade du Complexe Sportif Mohammed V pour un tournoi de la Fifa23 qui regroupera les meilleurs joueurs de cette catégorie</p>
                    <p class="prix">300MAD</p>
                   <a href="test3.html"> <button>Acheter</button></a>
                </div>
                <div class="produit" data-categorie="deluxe">
                    <img src="s4.png" alt="Guichet Deluxe">
                    <h3>La première Edition dans sa nouvelle forme Des 24h de la pétanque de Casablanca</h3>
                    <p>Sous l’égide de la Fédération Royale Marocaine de la Pétanque et, en partenariat avec le Club Royal de la Pétanque, Casablanca Events & Animation organise La première Edition dans sa nouvelle forme Des 24h de la pétanque de Casablanca Les 17 et 18 juillet Au Complexe Sportif Al Amal.</p>
                    <p class="prix">350MAD</p>
                  <a href="test4.html"> <button>Acheter</button></a> 
                </div>
                <div class="produit" data-categorie="deluxe">
                    <img src="s5.png" alt="Guichet Deluxe">
                    <h3>KALAHARI CONFERENCE - Package 6 Games</h3>
                    <p>April 5, 2025, at the Prince Moulay Abdellah Sports Complex in Rabat, Morocco and culminate with the 2025 BAL Finals on Saturday, June 14 at the SunBet Arena in Pretoria, South Africa, marking the first BAL games in Morocco and the first time the BAL Finals will be held in South Africa.  The 2025 BAL season will feature the top 12 club teams from 12 African countries playing 48 games in Rabat; Dakar, Senegal; Kigali, Rwanda; and Pretoria.</p>
                    <p class="prix">€1400</p>
                   <a href="test6.html"><button>Acheter</button></a> 
                </div>
                <div class="produit" data-categorie="deluxe">
                    <img src="s6.png" alt="Guichet Deluxe">
                    <h3>KALAHARI CONFERENCE - Saturday April 12, 2025</h3>
                    <p>April 5, 2025, at the Prince Moulay Abdellah Sports Complex in Rabat, Morocco and culminate with the 2025 BAL Finals on Saturday, June 14 at the SunBet Arena in Pretoria, South Africa, marking the first BAL games in Morocco and the first time the BAL Finals will be held in South Africa.  The 2025 BAL season will feature the top 12 club teams from 12 African countries playing 48 games in Rabat; Dakar, Senegal; Kigali, Rwanda; and Pretoria.</p>
                    <p class="prix">450MAD</p>
                   <a href="test7.html"><button>Acheter</button></a> 
                </div>
                <div class="produit" data-categorie="deluxe">
                    <img src="s7.png" alt="Guichet Deluxe">
                    <h3>16éme édition du Marathon International de Casablanca</h3>
                    <p>Le Marathon International de Casablanca revient pour sa 16ème édition, le dimanche 26 octobre 2025 ! Préparez-vous à une journée exceptionnelle qui allie sport, festivités et découverte de la ville. Que vous soyez un marathonien chevronné ou un coureur amateur à la recherche d’un défi stimulant, cet événement est fait pour vous.</p>
                    <p class="prix">200MAD</p>
                   <a href="test5.html"> <button>Acheter</button></a>
                </div>
                <div class="produit" data-categorie="deluxe">
                    <img src="s88.png" alt="Guichet Deluxe">
                    <h3>Morocco vs Tanzania</h3>
                    <p>Les plans de salle reflètent la disposition générale du lieu à l’heure actuelle. Pour certains événements, la disposition et l’emplacement des sièges peuvent varier sans préavis.</p>
                    <p class="prix">550MAD</p>
                    <a href="test8.html"><button>Acheter</button></a>
                </div>
                <div class="produit" data-categorie="deluxe">
                    <img src="s11.png" alt="Guichet Deluxe">
                    <h3>GREEN CHALLENGE 2025</h3>
                    <p>📢GREEN CHALLENGE 2025 EN PARTENARIAT AVEC EWANE: LA COURSE D'OBSTACLES
                        ENGAGÉE EST DE RETOUR AVEC UN TOUT NOUVEAU LIEU: TECHNOPOLIS – SALÉ !  🏃🔥
                        Compétiteurs de haut niveau ou aventuriers du dimanche, en solo ou en équipe, entre amis ou en famille, le Green Challenge vous fera vivre une expérience inoubliable! 🤩
                        Inscrivez-vous dès maintenant! 💪</p>
                    <p class="prix">600MAD</p>
                    <a href="test12.html"><button>Acheter</button></a>
                </div>
                <div class="produits-container" id="evenements-container">
                <div class="produits-container" id="evenements-container">
    <?php
    $host = '127.0.0.1';
    $dbname = 'inscriptions';
    $username = 'root';
    $password = '';

    try {
        $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        session_start();
        // Simuler l'ID de l'utilisateur connecté (REMPLACER AVEC VOTRE LOGIQUE D'AUTHENTIFICATION)
        $utilisateur_id = $_SESSION['user_id'];
       
        // Traitement de l'ajout au panier (placé ici pour être au même endroit que l'affichage)
        if (isset($_POST['ajouter_au_panier'])) {
            $produit_id = filter_input(INPUT_POST, 'produit_id', FILTER_SANITIZE_NUMBER_INT);
            $quantite = filter_input(INPUT_POST, 'quantite', FILTER_SANITIZE_NUMBER_INT);

            if ($produit_id && $quantite > 0) {
                $stmt_check = $conn->prepare("SELECT id, quantite FROM panier WHERE utilisateur_id = :utilisateur_id AND produit_id = :produit_id");
                $stmt_check->execute(['utilisateur_id' => $utilisateur_id, 'produit_id' => $produit_id]);
                $existing_item = $stmt_check->fetch();

                if ($existing_item) {
                    $nouvelle_quantite = $existing_item['quantite'] + $quantite;
                    $stmt_update = $conn->prepare("UPDATE panier SET quantite = :quantite WHERE id = :id");
                    $stmt_update->execute(['quantite' => $nouvelle_quantite, 'id' => $existing_item['id']]);
                    echo '<p class="success-message">Quantité mise à jour.</p>';
                } else {
                    $stmt_insert = $conn->prepare("INSERT INTO panier (utilisateur_id, produit_id, quantite) VALUES (:utilisateur_id, :produit_id, :quantite)");
                    $stmt_insert->execute(['utilisateur_id' => $utilisateur_id, 'produit_id' => $produit_id, 'quantite' => $quantite]);
                    echo '<p class="success-message">Ajouté au panier.</p>';
                }
            } else {
                echo '<p class="error-message">Erreur: Produit ou quantité invalide.</p>';
            }
        }

        $stmt_select_events = $conn->prepare("
            SELECT
                e.evenement_id,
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
        $stmt_select_events->execute();
        $result = $stmt_select_events->fetchAll(PDO::FETCH_ASSOC);

        foreach ($result as $row) {
            $image = $row['chemin_image'] ? $row['chemin_image'] : 'https://via.placeholder.com/300x200';
            $description = $row['description'] ? substr($row['description'], 0, 150) . '...' : 'Pas de description disponible.';
            echo '<div class="produit" data-categorie="' . htmlspecialchars($row['categorie']) . '">';
            echo '<img src="' . htmlspecialchars($image) . '" alt="' . htmlspecialchars($row['nom']) . '">';
            echo '<h3>' . htmlspecialchars($row['nom']) . '</h3>';
            echo '<p>' . htmlspecialchars($description) . '</p>';
            echo '<p class="prix">€' . htmlspecialchars($row['prix']) . '</p>';

            // Intégration du formulaire autour du bouton
            echo '<form method="post">';
            echo '<input type="hidden" name="ajouter_au_panier">';
            echo '<input type="hidden" name="produit_id" value="' . htmlspecialchars($row['evenement_id']) . '">';
            echo '<label for="quantite_' . htmlspecialchars($row['evenement_id']) . '">Quantité:</label>';
            echo '<input type="number" id="quantite_' . htmlspecialchars($row['evenement_id']) . '" name="quantite" value="1" min="1" class="quantite-input">';
            echo '<button type="submit" class="ajouter-panier-btn">Ajouter au Panier</button>';
            echo '</form>';

            echo '</div>';
        }


    } catch (PDOException $e) {
        echo "Erreur de connexion à la base de données : " . $e->getMessage();
    } finally {
        $conn = null; // Fermer la connexion dans le bloc finally pour s'assurer qu'elle est toujours fermée
    }
    ?>
</div>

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
</style>

<script>
    // Vous n'avez plus besoin de la fonction JavaScript ajouterAuPanier() ici
    // car la soumission du formulaire gère l'ajout au panier côté serveur.
</script>

                $conn = null;
                ?>
            </div>

            </div>
        </section>

    </main>

    <footer id="contact">
        <div class="container">
            <p>Contactez-nous : Zd.oussama@gmail.com</p>
        </div>
    </footer>

    <script src="home.js"></script>
</body>
</html>