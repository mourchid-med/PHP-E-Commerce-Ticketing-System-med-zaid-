<?php
session_start();

// Connexion à la base de données (à adapter avec vos informations)
$host = '127.0.0.1';
$dbname = 'inscriptions';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    die("Veuillez vous connecter pour effectuer cette action.");
}

$utilisateur_id = $_SESSION['user_id'];
$message = "";
$recu_produits = [];
$total_panier = 0;
$code_aleatoire = bin2hex(random_bytes(8));

// Fonction pour envoyer l'e-mail de confirmation
function envoyerEmailConfirmation($destinataire, $sujet, $contenu) {
    $headers = "From: Votre Boutique <mourchidmou80@gmail.com>\r\n";
    $headers .= "Reply-To: mourchidmou80@gmail.com\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

    return mail($destinataire, $sujet, $contenu, $headers);
}

// Récupérer les informations de la commande (simulé après un paiement réussi)
// Dans votre script de paiement complet, ces informations seraient déjà disponibles
$stmt_panier = $pdo->prepare("SELECT panier.produit_id, evenements.description AS nom, panier.quantite, evenements.prix
                                FROM panier
                                JOIN evenements ON panier.produit_id = evenements.evenement_id
                                WHERE panier.utilisateur_id = :utilisateur_id");
$stmt_panier->execute(['utilisateur_id' => $utilisateur_id]);
$recu_produits = $stmt_panier->fetchAll(PDO::FETCH_ASSOC);

$total_panier = array_reduce($recu_produits, function ($sum, $item) {
    return $sum + ($item['prix'] * $item['quantite']);
}, 0);

// Récupérer l'e-mail de l'utilisateur
$stmt_user_email = $pdo->prepare("SELECT email FROM utilisateurs WHERE utilisateur_id = :utilisateur_id");
$stmt_user_email->execute(['utilisateur_id' => $utilisateur_id]);
$user = $stmt_user_email->fetch(PDO::FETCH_ASSOC);

if ($user && isset($user['email'])) {
    $destinataire = $user['email'];
    $sujet = "Confirmation de votre commande";

    // Construire le contenu de l'e-mail
    $contenu_email = "<p>Cher client,</p>";
    $contenu_email .= "<p>Nous vous confirmons la réception de votre commande. Voici les détails :</p>";
    $contenu_email .= "<ul>";
    foreach ($recu_produits as $produit) {
        $contenu_email .= "<li>" . htmlspecialchars($produit['nom']) . " (x" . $produit['quantite'] . ") - " . number_format($produit['prix'], 2) . " MAD</li>";
    }
    $contenu_email .= "</ul>";
    $contenu_email .= "<p><strong>Total : " . number_format($total_panier, 2) . " MAD</strong></p>";
    $contenu_email .= "<p>Référence de transaction : <strong>" . htmlspecialchars($code_aleatoire) . "</strong></p>";
    $contenu_email .= "<p>Merci pour votre achat !</p>";
    $contenu_email .= "<p>Cordialement,<br>Votre Boutique</p>";

    // Envoyer l'e-mail
    if (envoyerEmailConfirmation($destinataire, $sujet, $contenu_email)) {
        $message = "Un e-mail de confirmation a été envoyé à " . htmlspecialchars($destinataire) . ".";
    } else {
        $message = "Erreur lors de l'envoi de l'e-mail de confirmation.";
    }
} else {
    $message = "Adresse e-mail de l'utilisateur non trouvée.";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Envoi d'e-mail de confirmation</title>
</head>
<body>
    <h1>Résultat de l'envoi d'e-mail</h1>
    <?php if (!empty($message)): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <h2>Détails de la commande (pour vérification)</h2>
    <?php if (!empty($recu_produits)): ?>
        <ul>
            <?php foreach ($recu_produits as $produit): ?>
                <li><?php echo htmlspecialchars($produit['nom']) ?> (x<?php echo $produit['quantite'] ?>) - <?php echo number_format($produit['prix'], 2) ?> MAD</li>
            <?php endforeach; ?>
        </ul>
        <p><strong>Total : <?php echo number_format($total_panier, 2) ?> MAD</strong></p>
        <p>Référence de transaction : <strong><?php echo htmlspecialchars($code_aleatoire); ?></strong></p>
    <?php else: ?>
        <p>Aucun produit trouvé dans le panier.</p>
    <?php endif; ?>

    <p><a href="panier.php">Retour au panier</a></p>
</body>
</html>