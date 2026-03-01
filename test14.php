<?php
// Informations de connexion à la base de données
$host = '127.0.0.1';
$dbname = 'inscriptions';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo $_POST['produit_id'];
    // Vérifier si un ID d'événement est passé dans l'URL
    if (isset($_POST['produit_id']) && is_numeric($_POST['produit_id'])) {
        $evenement_id = filter_var($_POST['produit_id'], FILTER_SANITIZE_NUMBER_INT);

        // Préparer et exécuter la requête pour récupérer les détails de l'événement
        $stmt = $pdo->prepare("
            SELECT
                e.evenement_id,
                e.nom,
                e.date_debut,
                e.date_fin,
                e.description,
                e.lieu,
                e.prix,
                
                (SELECT chemin_image FROM evenement_images WHERE evenement_id = e.evenement_id LIMIT 1) AS chemin_image
            FROM evenements e
            WHERE e.evenement_id = :evenement_id
        ");
        $stmt->bindParam(':evenement_id', $evenement_id, PDO::PARAM_INT);
        $stmt->execute();
        $evenement = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($evenement) {
            ?>
            <!DOCTYPE html>
            <html lang="fr">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Détails du Ticket - <?php echo htmlspecialchars($evenement['nom']); ?></title>
                <link rel="stylesheet" href="test.css">
                <style>
                    .ticket-container {
                        display: flex;
                        max-width: 800px;
                        margin: 50px auto;
                        background-color: #fff;
                        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
                        border-radius: 8px;
                        overflow: hidden;
                    }

                    .ticket-image {
                        flex: 1;
                        padding: 20px;
                    }

                    .ticket-image img {
                        width: 100%;
                        height: auto;
                        display: block;
                        border-radius: 6px;
                    }

                    .ticket-details {
                        flex: 1;
                        padding: 30px;
                    }

                    .ticket-details h1 {
                        margin-top: 0;
                        color: #333;
                    }

                    .ticket-details p {
                        line-height: 1.6;
                        color: #555;
                        margin-bottom: 15px;
                    }

                    .ticket-details strong {
                        font-weight: bold;
                        color: #333;
                    }

                    .buy-button {
                        display: inline-block;
                        background-color: #007bff;
                        color: white;
                        padding: 10px 20px;
                        text-decoration: none;
                        border-radius: 5px;
                        transition: background-color 0.3s ease;
                    }

                    .buy-button:hover {
                        background-color: #0056b3;
                    }
                </style>
            </head>
            <body>
                <div class="ticket-container">
                    <div class="ticket-image">
                        <img src="<?php echo htmlspecialchars($evenement['chemin_image'] ? $evenement['chemin_image'] : 's13.png'); ?>" alt="<?php echo htmlspecialchars($evenement['nom']); ?>">
                    </div>
                    <div class="ticket-details">
                        <h1><?php echo htmlspecialchars($evenement['nom']); ?></h1>
                        <p><strong>Numéro de Ticket :</strong> <?php echo htmlspecialchars($evenement['evenement_id']); ?></p>
                        <p><strong>Date de début :</strong> <?php echo htmlspecialchars($evenement['date_debut']); ?></p>
                        <?php if ($evenement['date_debut'] !== $evenement['date_fin']): ?>
                            <p><strong>Date de fin :</strong> <?php echo htmlspecialchars($evenement['date_fin']); ?></p>
                        <?php endif; ?>
                        <p><strong>Lieu :</strong> <?php echo htmlspecialchars($evenement['lieu']); ?></p>
                        <?php if (!empty($evenement['nom_place'])): ?>
                            <p><strong>Place :</strong> <?php echo htmlspecialchars($evenement['nom_place']); ?></p>
                        <?php endif; ?>
                        <p><strong>Description :</strong> <?php echo nl2br(htmlspecialchars($evenement['description'])); ?></p>
                        <p><strong>Prix :</strong> €<?php echo htmlspecialchars($evenement['prix']); ?></p>
                        <a href="panier.php?action=ajouter&id=<?php echo htmlspecialchars($evenement['evenement_id']); ?>" class="buy-button">panier</a>
                    </div>
                </div>
            </body>
            </html>
            <?php
        } else {
            echo "Événement non trouvé.";
        }
    } else {
        echo "ID d'événement invalide.";
    }

} catch (PDOException $e) {
    echo "Erreur de connexion à la base de données : " . $e->getMessage();
}

$pdo = null; // Fermer la connexion
?>