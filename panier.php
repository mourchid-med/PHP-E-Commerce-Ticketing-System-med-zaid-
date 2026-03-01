<?php
session_start();

// Connexion à la base de données
$host = '127.0.0.1';
$dbname = 'inscriptions';
$username = 'root';
$password = '';
try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Assurez-vous que l'utilisateur est connecté via la session
if (!isset($_SESSION['user_id'])) {
    ?><script>
              window.location.href = "connexion1.php";
            </script><?php
    die("Veuillez vous connecter pour accéder à votre panier.");
       
}
$utilisateur_id = $_SESSION['user_id'];

// Ajouter au panier
if (isset($_POST['ajouter_au_panier'])) {
    $evenement_id = $_POST['evenement_id'];
    $quantite = $_POST['quantite'];
    // Vérifier si l'événement existe déjà dans le panier de l'utilisateur
    $stmt = $conn->prepare("SELECT id, quantite FROM panier WHERE utilisateur_id = :utilisateur_id AND produit_id = :evenement_id");
    $stmt->execute(['utilisateur_id' => $utilisateur_id, 'evenement_id' => $evenement_id]);
    $existing_item = $stmt->fetch();

    if ($existing_item) {
        // Si l'événement existe, mettre à jour la quantité
        $nouvelle_quantite = $existing_item['quantite'] + $quantite;
        $stmt = $conn->prepare("UPDATE panier SET quantite = :quantite WHERE id = :id");
        $stmt->execute(['quantite' => $nouvelle_quantite, 'id' => $existing_item['id']]);
        echo "<div class='notification success'>Quantité mise à jour.</div>";
    } else {
        // Si l'événement n'existe pas, l'ajouter au panier
        $stmt = $conn->prepare("INSERT INTO panier (utilisateur_id, produit_id, quantite) VALUES (:utilisateur_id, :evenement_id, :quantite)");
        $stmt->execute(['utilisateur_id' => $utilisateur_id, 'evenement_id' => $evenement_id, 'quantite' => $quantite]);
        echo "<div class='notification success'>Événement ajouté.</div>";
    }
}

// Supprimer du panier
if (isset($_GET['supprimer_du_panier'])) {
    $id = $_GET['supprimer_du_panier'];
    $stmt = $conn->prepare("DELETE FROM panier WHERE id = :id AND utilisateur_id = :utilisateur_id");
    $stmt->execute(['id' => $id, 'utilisateur_id' => $utilisateur_id]);
    echo "<div class='notification success'>Événement supprimé.</div>";
}

// Mettre à jour la quantité dans le panier
if (isset($_POST['mettre_a_jour_panier'])) {
    foreach ($_POST['quantite'] as $panier_id => $quantite) {
        if ($quantite > 0) {
            $stmt = $conn->prepare("UPDATE panier SET quantite = :quantite WHERE id = :id AND utilisateur_id = :utilisateur_id");
            $stmt->execute(['quantite' => $quantite, 'id' => $panier_id, 'utilisateur_id' => $utilisateur_id]);
        } elseif ($quantite == 0) {
            // Supprimer l'article si la quantité est mise à zéro
            $stmt = $conn->prepare("DELETE FROM panier WHERE id = :id AND utilisateur_id = :utilisateur_id");
            $stmt->execute(['id' => $panier_id, 'utilisateur_id' => $utilisateur_id]);
        }
    }
    echo "<div class='notification success'>Panier mis à jour.</div>";
}

// Récupérer les événements du panier avec la quantité et la première image associée pour l'utilisateur connecté
$stmt = $conn->prepare("SELECT evenements.evenement_id, evenements.description AS nom, panier.id AS panier_id, panier.quantite, evenements.prix,
                           (SELECT chemin_image FROM evenement_images WHERE evenement_id = evenements.evenement_id LIMIT 1) AS image_url
                    FROM panier
                    JOIN evenements ON panier.produit_id = evenements.evenement_id
                    WHERE panier.utilisateur_id = :utilisateur_id");
$stmt->execute(['utilisateur_id' => $utilisateur_id]);
$panier_items = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Votre Panier</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f4f4f4;
            color: #333;
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
        }

        .container {
            background-color: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            width: 80%;
            max-width: 960px;
        }

        h1 {
            color: #d32f2f; /* Rouge plus soutenu */
            text-align: center;
            margin-bottom: 30px;
        }

        h2 {
            color: #757575; /* Gris plus clair */
            margin-top: 25px;
            margin-bottom: 15px;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th, td {
            padding: 10px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background-color: #d32f2f; /* Rouge plus soutenu */
            color: white;
            font-weight: bold;
            text-transform: uppercase;
        }

        tr:hover {
            background-color: #f9f9f9;
        }

        td.product-info {
            display: flex;
            align-items: center;
        }

        td img {
            max-width: 60px;
            height: auto;
            margin-right: 10px;
            border-radius: 4px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        input[type="number"] {
            width: 60px;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
            text-align: center;
        }

        button {
            background-color: #4caf50; /* Vert plus vif */
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        button:hover {
            background-color: #45a049; /* Vert plus foncé au hover */
        }

        a.remove-item {
            color: #f44336; /* Rouge vif */
            text-decoration: none;
            margin-left: 10px;
            transition: color 0.3s ease;
        }

        a.remove-item:hover {
            color: #d32f2f; /* Rouge plus soutenu au hover */
            text-decoration: underline;
        }

        .total-row td {
            font-weight: bold;
            padding-top: 15px;
        }

        .notification {
            background-color: #e8f5e9; /* Vert clair */
            color: #388e3c; /* Vert plus foncé */
            padding: 10px 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #c8e6c9;
        }

        .notification.error {
            background-color: #ffebee; /* Rouge très clair */
            color: #d32f2f; /* Rouge plus soutenu */
            border: 1px solid #ef9a9a;
        }

        .actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            padding-top: 20px;
            border-top: 2px solid #eee;
        }

        .empty-cart {
            text-align: center;
            color: #777;
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Votre Panier</h1>

        <?php
        // Afficher les notifications
        if (isset($_GET['message'])) {
            $message = htmlspecialchars($_GET['message']);
            $type = isset($_GET['type']) ? htmlspecialchars($_GET['type']) : 'info';
            echo "<div class='notification $type'>$message</div>";
        }
        ?>

        <h2>Contenu de votre panier</h2>
        <form method="POST">
            <table>
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Prix</th>
                        <th>Quantité</th>
                        <th>Total</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($panier_items)): ?>
                        <?php $total_panier = 0; ?>
                        <?php foreach ($panier_items as $item): ?>
                            <tr>
                                <td class="product-info">
                                    <?php if (!empty($item['image_url'])): ?>
                                        <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['nom']) ?>">
                                    <?php endif; ?>
                                    <strong><?= htmlspecialchars($item['nom']) ?></strong>
                                </td>
                                <td><?= number_format($item['prix'], 2) ?> €</td>
                                <td>
                                    <input type="number" name="quantite[<?= $item['panier_id'] ?>]" value="<?= htmlspecialchars($item['quantite']) ?>" min="0">
                                </td>
                                <td><?= number_format($item['prix'] * $item['quantite'], 2) ?> €</td>
                                <td>
                                    <a href="?supprimer_du_panier=<?= $item['panier_id'] ?>" class="remove-item" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet événement du panier ?');">Supprimer</a>
                                </td>
                            </tr>
                            <?php $total_panier += $item['prix'] * $item['quantite']; ?>
                        <?php endforeach; ?>
                        <tr class="total-row">
                            <td colspan="3" style="text-align: right;"><strong>Total:</strong></td>
                            <td><?= number_format($total_panier, 2) ?> €</td>
                            <td></td>
                        </tr>
                        <tr>
                            <td colspan="5" class="actions">
                              <button type="submit" name="mettre_a_jour_panier">Mettre à jour le panier</button>
                               <button type="button" style="background-color: #2196f3; margin-left: 10px;" onclick="window.location.href='principale.php';">Passer à la caisse</button>
                               <button type="button" style="background-color: #2196f3; margin-left: 10px;" onclick="window.location.href='principale2.php';">Accueil</button>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="5" class="empty-cart">Votre panier est vide.</td></tr>
                        <td>
                         <button type="button" style="background-color: #2196f3; margin-left: 10px;" onclick="window.location.href='principale.php';">Passer à la caisse</button>
                               <button type="button" style="background-color: #2196f3; margin-left: 10px;" onclick="window.location.href='principale2.php';">Accueil</button>
                    </td>
                               <?php endif; ?>

                </tbody>
            </table>
        </form>
    </div>
</body>
</html>