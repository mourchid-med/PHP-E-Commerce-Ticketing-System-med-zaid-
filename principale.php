<?php
session_start();

// Connexion à la base de données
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
    die("Veuillez vous connecter pour effectuer un paiement.");
}

$utilisateur_id = $_SESSION['user_id'];
$message = "";
$recu_produits = [];
$total_panier = 0;
$reference_transaction = uniqid();
$code_aleatoire = bin2hex(random_bytes(8));
$email_expediteur = 'mourchidmou80@gmail.com'; // Définir l'email de l'expéditeur

// Fonction pour envoyer un email
function envoyerEmail($destinataire, $sujet, $corps, $expediteur) {
    $headers = "From: " . $expediteur . "\r\n";
    $headers .= "Reply-To: " . $expediteur . "\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

    return mail($destinataire, $sujet, $corps, $headers);
}

// Traitement du formulaire de paiement
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $numero_compte = $_POST['numero_compte'] ?? '';
    $cvv_saisi = $_POST['cvv'] ?? '';
    $date_exp_saisie = $_POST['date_expiration'] ?? '';

    $stmt = $pdo->prepare("SELECT solde, cvv, DATE_FORMAT(date_expiration, '%Y-%m-%d') AS date_expiration FROM comptes_bancaires WHERE numero_compte = :numero_compte");
    $stmt->execute(['numero_compte' => $numero_compte]);
    $compte = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($compte) {
        $date_actuelle = date('Y-m-d');
        $stmt = $pdo->prepare("SELECT panier.produit_id, evenements.description AS nom, panier.quantite, evenements.prix
                                    FROM panier
                                    JOIN evenements ON panier.produit_id = evenements.evenement_id
                                    WHERE panier.utilisateur_id = :utilisateur_id");
        $stmt->execute(['utilisateur_id' => $utilisateur_id]);
        $produits_achetes = $stmt->fetchAll();

        $total_panier = array_reduce($produits_achetes, function ($sum, $item) {
            return $sum + ($item['prix'] * $item['quantite']);
        }, 0);

        if ($compte['date_expiration'] < $date_actuelle || $date_exp_saisie < $date_actuelle) {
            $message = "Votre carte bancaire a expiré.";
        } elseif ($cvv_saisi !== $compte['cvv']) {
            $message = "Le code CVV est incorrect.";
        } elseif ($compte['solde'] >= $total_panier) {
            $pdo->beginTransaction(); // Démarrer une transaction

            $stmt_debit = $pdo->prepare("UPDATE comptes_bancaires SET solde = solde - :montant WHERE numero_compte = :numero_compte");
            if ($stmt_debit->execute(['montant' => $total_panier, 'numero_compte' => $numero_compte])) {
                $message = "Paiement de " . number_format($total_panier, 2) . " MAD effectué avec succès. Référence : " . $code_aleatoire;
                $recu_produits = $produits_achetes;

                $stmt_delete_panier = $pdo->prepare("DELETE FROM panier WHERE utilisateur_id = :utilisateur_id");
                if ($stmt_delete_panier->execute(['utilisateur_id' => $utilisateur_id])) {
                    $pdo->commit(); // Valider la transaction

                    // Récupérer l'email de l'utilisateur
                    $stmt_user = $pdo->prepare("SELECT email FROM utilisateurs WHERE id = :utilisateur_id");
                    $stmt_user->execute(['utilisateur_id' => $utilisateur_id]);
                    $utilisateur = $stmt_user->fetch(PDO::FETCH_ASSOC);

                    if ($utilisateur && $utilisateur['email']) {
                        $sujet = "Confirmation de votre commande";
                        $corps_email = "<html><body>";
                        $corps_email .= "<h1>Confirmation de votre commande</h1>";
                        $corps_email .= "<p>Merci pour votre commande. Voici les détails :</p>";
                        $corps_email .= "<ul>";
                        foreach ($recu_produits as $produit) {
                            $corps_email .= "<li>" . htmlspecialchars($produit['nom']) . " (x" . $produit['quantite'] . ") - " . number_format($produit['prix'], 2) . " MAD</li>";
                        }
                        $corps_email .= "</ul>";
                        $corps_email .= "<p><strong>Total : " . number_format($total_panier, 2) . " MAD</strong></p>";
                        $corps_email .= "<p>Référence de transaction : <strong>" . htmlspecialchars($code_aleatoire) . "</strong></p>";
                        $corps_email .= "<p>Nous vous remercions de votre achat.</p>";
                        $corps_email .= "</body></html>";

                        if (envoyerEmail($utilisateur['email'], $sujet, $corps_email, $email_expediteur)) {
                            $message .= "<br>Un email de confirmation a été envoyé à " . htmlspecialchars($utilisateur['email']) . ".";
                        } else {
                            $message .= "<br><span style='color: orange;'>Erreur lors de l'envoi de l'email de confirmation. Veuillez vérifier la configuration de votre serveur email.</span>";
                        }
                    } else {
                        $message .= "<br><span style='color: orange;'>Impossible de récupérer l'adresse email de l'utilisateur.</span>";
                    }

                } else {
                    $pdo->rollBack(); // Annuler la transaction en cas d'erreur
                    $message = "Erreur lors de la suppression du panier.";
                }
            } else {
                $pdo->rollBack(); // Annuler la transaction en cas d'erreur
                $message = "Une erreur est survenue lors du traitement du paiement.";
            }
        } else {
            $message = "Votre solde est insuffisant pour effectuer ce paiement.";
        }
    } else {
        $message = "Le numéro de compte bancaire est invalide.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Paiement sécurisé</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Palette de couleurs plus douce et professionnelle */
        :root {
            --primary-color: #007bff; /* Bleu principal */
            --primary-dark: #0056b3;
            --success-color: #28a745; /* Vert succès */
            --success-light: #e6ffe9;
            --success-border: #c3e6cb;
            --error-color: #dc3545; /* Rouge erreur */
            --error-light: #ffe2e6;
            --error-border: #f5c6cb;
            --background-light: #f8f9fa; /* Gris clair pour le fond */
            --container-background: #fefefe; /* Blanc cassé pour le conteneur */
            --text-primary: #343a40; /* Gris foncé pour le texte principal */
            --text-secondary: #6c757d; /* Gris moyen pour le texte secondaire */
            --border-color: #e0e0e0; /* Gris clair pour les bordures */
            --border-accent: #ced4da; /* Gris légèrement plus foncé pour les séparateurs */
            --white: #fff;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--background-light);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 30px;
        }

        .payment-container {
            background-color: var(--container-background); /* Blanc cassé */
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08); /* Ombre plus subtile */
            width: 450px;
            text-align: left;
        }

        .payment-header {
            margin-bottom: 30px;
            text-align: center;
        }

        .payment-header h2 {
            color: var(--primary-color); /* Couleur primaire pour le titre */
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .payment-header p {
            color: var(--text-secondary);
            font-size: 16px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            color: var(--text-primary);
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .form-group input[type="text"],
        .form-group input[type="date"] {
            width: calc(100% - 22px);
            padding: 14px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 16px;
            box-sizing: border-box;
            color: var(--text-primary);
            background-color: var(--white); /* Assurer un fond blanc pour les inputs */
        }

        .form-group input[type="text"]:focus,
        .form-group input[type="date"]:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 8px rgba(var(--primary-color), 0.3);
        }

        .payment-button {
            background-color: var(--success-color);
            color: var(--white);
            padding: 16px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 18px;
            font-weight: bold;
            transition: background-color 0.3s ease;
            width: 100%;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .payment-button:hover {
            background-color: var(--success-dark);
        }

        .message-container {
            margin-top: 30px;
            padding: 18px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            text-align: center;
        }

        .success {
            background-color: var(--success-light);
            color: var(--success-color);
            border: 1px solid var(--success-border);
        }

        .error {
            background-color: var(--error-light);
            color: var(--error-color);
            border: 1px solid var(--error-border);
        }

        .receipt-section {
            margin-top: 35px;
            padding: 25px;
            border: 1px solid var(--border-color);
            background-color: var(--container-background); /* Blanc cassé */
            border-radius: 10px;
        }

        .receipt-section h3 {
            color: var(--primary-color); /* Couleur primaire pour le titre */
            font-size: 22px;
            font-weight: bold;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--border-accent); /* Séparateur plus visible */
        }

        .receipt-item {
            display: flex;
            justify-content: space-between;
            font-size: 16px;
            color: var(--text-secondary);
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 1px dashed var(--border-accent); /* Séparateur plus visible */
        }

        .receipt-item:last-child {
            border-bottom: none;
        }

        .receipt-total {
            display: flex;
            justify-content: space-between;
            font-size: 18px;
            font-weight: bold;
            color: var(--text-primary);
            margin-top: 15px;
            padding-top: 10px;
            border-top: 2px solid var(--border-accent); /* Séparateur plus visible */
        }

        .transaction-info {
            text-align: center;
            margin-top: 25px;
            color: var(--text-secondary);
            font-size: 15px;
        }

        .transaction-info strong {
            color: var(--text-primary);
            font-weight: bold;
            font-size: 17px;
        }

        .back-link {
            display: inline-block;
            margin-top: 35px;
            padding: 14px 28px;
            background-color: var(--primary-color);
            color: var(--white);
            text-decoration: none;
            border-radius: 8px;
            font-size: 17px;
            transition: background-color 0.3s ease;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .back-link:hover {
            background-color: var(--primary-dark);
        }

        /* Ajouts pour la sécurité perçue */
        .security-info {
            margin-top: 20px;
            text-align: center;
            color: var(--text-secondary);
            font-size: 14px;
        }

        .security-info i {
            margin-right: 5px;
            color: var(--success-color); /* Couleur verte pour le cadenas */
        }

        /* Style pour les icônes de carte */
        .card-icons {
            text-align: right;
            margin-top: -35px;
            margin-bottom: 10px;
            font-size: 20px;
            color: var(--text-secondary);
        }

        .card-icons i {
            margin-left: 5px;
        }
    </style>
</head>
<body>
    <div class="payment-container">
        <div class="payment-header">
            <h2>Paiement sécurisé</h2>
            <p>Vos informations de paiement sont cryptées et traitées en toute sécurité.</p>
        </div>
        <form method="POST">
            <div class="form-group">
                <label for="numero_compte">Numéro de compte :</label>
                <input type="text" name="numero_compte" id="numero_compte" placeholder="XXXX-XXXX-XXXX-XXXX" required>
                <div class="card-icons">
                    <i class="fab fa-cc-visa"></i>
                    <i class="fab fa-cc-mastercard"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="cvv">Code CVV :</label>
                <input type="text" name="cvv" id="cvv" maxlength="4" placeholder="XXX ou XXXX" required>
            </div>

            <div class="form-group">
                <label for="date_expiration">Date d'expiration :</label>
                <input type="date" name="date_expiration" id="date_expiration" placeholder="AAAA-MM-JJ" required>
            </div><button type="submit" class="payment-button">
                <i class="fas fa-lock"></i> Valider le paiement
            </button>

            <div class="security-info">
                <i class="fas fa-lock"></i> Connexion sécurisée par SSL
            </div>
        </form>

        <?php if (!empty($message)): ?>
            <div class="message-container <?= strpos($message, 'succès') !== false ? 'success' : 'error' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($recu_produits)): ?>
            <div class="receipt-section">
                <h3>Détails de la commande</h3>
                <?php foreach ($recu_produits as $produit): ?>
                    <div class="receipt-item">
                        <span><?= htmlspecialchars($produit['nom']) ?> (x<?= $produit['quantite'] ?>)</span>
                        <span><?= number_format($produit['prix'], 2) ?> MAD</span>
                    </div>
                <?php endforeach; ?>
                <div class="receipt-total">
                    <span>Total</span>
                    <span><?= number_format($total_panier, 2) ?> MAD</span>
                </div>
            </div>
            <div class="transaction-info">
                Référence de transaction : <strong><?= htmlspecialchars($code_aleatoire) ?></strong>
            </div>
        <?php endif; ?>

        <a href="panier.php" class="back-link"><i class="fas fa-arrow-left"></i> Retour au Panier</a>
    </div>
</body>
</html>