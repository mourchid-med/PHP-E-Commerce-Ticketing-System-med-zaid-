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
if (!isset($_SESSION['user_id'])) {
    die("Veuillez vous connecter pour accéder à votre panier.");
    ?><script>
              window.location.href = "Principale2.php";
            </script><?php
}
$utilisateur_id = $_SESSION['user_id'];
// Assurez-vous que l'utilisateur est connecté

/*if (!$utilisateur_id) {
    die("Veuillez vous connecter pour accéder à votre panier.");
}*/

// Ajouter au panier
if (isset($_POST['ajouter_au_panier'])) {
    $produit_id = $_POST['produit_id'];
    $quantite = $_POST['quantite'];
    // Vérifier si le produit existe déjà dans le panier de l'utilisateur
    $stmt = $conn->prepare("SELECT id, quantite FROM panier WHERE utilisateur_id = :utilisateur_id AND produit_id = :produit_id");
    $stmt->execute(['utilisateur_id' => $utilisateur_id, 'produit_id' => $produit_id]);
    $existing_item = $stmt->fetch();

    if ($existing_item) {
        // Si le produit existe, mettre à jour la quantité
        $nouvelle_quantite = $existing_item['quantite'] + $quantite;
        $stmt = $conn->prepare("UPDATE panier SET quantite = :quantite WHERE id = :id");
        $stmt->execute(['quantite' => $nouvelle_quantite, 'id' => $existing_item['id']]);
        echo "Quantité du produit mise à jour dans le panier.";
    } else {
        // Si le produit n'existe pas, l'ajouter au panier
        $stmt = $conn->prepare("INSERT INTO panier (utilisateur_id, produit_id, quantite) VALUES (:utilisateur_id, :produit_id, :quantite)");
        $stmt->execute(['utilisateur_id' => $utilisateur_id, 'produit_id' => $produit_id, 'quantite' => $quantite]);
        echo "Produit ajouté au panier avec succès.";
    }
}

// Supprimer du panier
if (isset($_GET['supprimer_du_panier'])) {
    $id = $_GET['supprimer_du_panier'];
    $stmt = $conn->prepare("DELETE FROM panier WHERE id = :id AND utilisateur_id = :utilisateur_id");
    $stmt->execute(['id' => $id, 'utilisateur_id' => $utilisateur_id]);
    echo "Produit supprimé du panier avec succès.";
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
    echo "Panier mis à jour avec succès.";
}

// Récupérer les produits du panier avec la quantité
$stmt = $conn->prepare("SELECT evenements.evenement_id, evenements.nom, panier.id AS panier_id, panier.quantite, evenements.prix 
                        FROM panier 
                        JOIN evenements ON panier.produit_id = evenements.evenement_id 
                        WHERE panier.utilisateur_id = :utilisateur_id");
$stmt->execute(['utilisateur_id' => $utilisateur_id]);
$panier_items = $stmt->fetchAll();

// Récupérer tous les produits disponibles
$stmt = $conn->query("SELECT * FROM evenements");
$produits = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Panier utilisateur</title>
</head>
<body>
    <h1>Gestion du panier</h1>

    <h2>Liste des produits disponibles</h2>
    <table border="1">
        <tr>
            <th>ID</th>
            <th>Nom</th>
            <th>Prix</th>
            <th>Action</th>
        </tr>
        <?php foreach ($produits as $produit): ?>
        <tr>
            <td><?= $produit['evenement_id'] ?></td>
            <td><?= $produit['description'] ?></td>
            <td><?= $produit['prix'] ?></td>
            <td>
                <form method="POST">
                    <input type="hidden" name="produit_id" value="<?= $produit['evenement_id'] ?>">
                    <input type="number" name="quantite" value="1" min="1">
                    <button type="submit" name="ajouter_au_panier">Ajouter au panier</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>

    <h2>Votre panier</h2>
    <form method="POST">
        <table border="1">
            <tr>
                <th>ID</th>
                <th>Nom</th>
                <th>Prix</th>
                <th>Quantité</th>
                <th>Total</th>
                <th>Action</th>
            </tr>
            <?php if (!empty($panier_items)): ?>
                <?php $total_panier = 0; ?>
                <?php foreach ($panier_items as $item): ?>
                <tr>
                    <td><?= $item['evenement_id'] ?></td>
                    <td><?= $item['nom'] ?></td>
                    <td><?= $item['prix'] ?></td>
                    <td>
                        <input type="number" name="quantite[<?= $item['panier_id'] ?>]" value="<?= $item['quantite'] ?>" min="0">
                    </td>
                    <td><?= number_format($item['prix'] * $item['quantite'], 2) ?></td>
                    <td>
                        <a href="?supprimer_du_panier=<?= $item['panier_id'] ?>" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce produit du panier ?');">Supprimer</a>
                    </td>
                
                </tr>
                <?php $total_panier += $item['prix'] * $item['quantite']; ?>
                <?php endforeach; ?>
                <tr>
                    <td colspan="4" align="right"><strong>Total du panier:</strong></td>
                    <td><strong><?= number_format($total_panier, 2) ?></strong></td>
                    <td></td>
                </tr>
                <tr>
                    <td colspan="6" align="right">
                        <button type="submit" name="mettre_a_jour_panier">Mettre à jour le panier</button>
                    </td>
                </tr>
            <?php else: ?>
                <tr>
                    <td colspan="6">Votre panier est vide.</td>
                </tr>
            <?php endif; ?>
        </table>
    </form>
</body>
</html>