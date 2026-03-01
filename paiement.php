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

// Traitement du formulaire de paiement
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $numero_compte = $_POST['numero_compte'] ?? '';
    $cvv_saisi = $_POST['cvv'] ?? '';
    $date_exp_saisie = $_POST['date_expiration'] ?? '';

    // Vérifier les informations bancaires
    $stmt = $pdo->prepare("SELECT solde, cvv, date_expiration FROM comptes_bancaires WHERE numero_compte = :numero_compte");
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
            $message = "Carte bancaire expirée !";
        } elseif ($cvv_saisi !== $compte['cvv']) {
            $message = "CVV invalide !";
        } elseif ($compte['solde'] >= $total_panier) {
            // Débiter le compte
            $stmt = $pdo->prepare("UPDATE comptes_bancaires SET solde = solde - :montant WHERE numero_compte = :numero_compte");
            if ($stmt->execute(['montant' => $total_panier, 'numero_compte' => $numero_compte])) {
                $message = "Paiement de $total_panier MAD effectué avec succès.";

                // Enregistrement de l'achat avant de vider le panier
                $recu_produits = $produits_achetes;

                // Vider le panier après paiement
                $stmt = $pdo->prepare("DELETE FROM panier WHERE utilisateur_id = :utilisateur_id");
                $stmt->execute(['utilisateur_id' => $utilisateur_id]);
            } else {
                $message = "Erreur lors du paiement.";
            }
        } else {
            $message = "Solde insuffisant.";
        }
    } else {
        $message = "Compte bancaire introuvable.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Paiement sécurisé</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            text-align: center;
            padding: 50px;
        }

        .container {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            width: 350px;
            margin: auto;
        }

        h2 {
            color: #333;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 8px;
            margin-top: 5px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            display: block;
            width: 100%;
            padding: 10px;
            margin-top: 20px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background-color: #0056b3;
        }

        .success {
            color: #28a745;
            font-size: 18px;
            font-weight: bold;
        }

        .error {
            color: #dc3545;
            font-size: 18px;
            font-weight: bold;
        }

        .button {
            display: inline-block;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 15px;
        }

        .button:hover {
            background-color: #0056b3;
        }

        .receipt {
            margin-top: 20px;
            padding: 20px;
            border: 1px solid #ccc;
            background: #f9f9f9;
            text-align: left;
            width: 300px;
            display: inline-block;
        }

        .receipt h3 {
            margin-bottom: 10px;
        }

        .receipt p {
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Paiement sécurisé</h2>
        <form method="POST">
            <label for="numero_compte">Numéro de compte :</label>
            <input type="text" name="numero_compte" id="numero_compte" required>

            <label for="cvv">CVV :</label>
            <input type="text" name="cvv" id="cvv" maxlength="4" required>

            <label for="date_expiration">Date d'expiration :</label>
            <input type="date" name="date_expiration" id="date_expiration" required>

            <button type="submit">Valider le paiement</button>
        </form>

        <?php if (!empty($message)): ?>
            <p class="<?= strpos($message, 'succès') !== false ? 'success' : 'error' ?>">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>

        <?php if (!empty($recu_produits)): ?>
            <div class="receipt">
                <h3>Reçu d'achat</h3>
                <?php foreach ($recu_produits as $produit): ?>
                    <p><?= htmlspecialchars($produit['nom']) ?> (x<?= $produit['quantite'] ?>) - <?= number_format($produit['prix'], 2) ?> MAD</p>
                <?php endforeach; ?>
                <p><strong>Total: <?= number_format($total_panier, 2) ?> MAD</strong></p>
            </div>
        <?php endif; ?>

        <a href="panier.php" class="button ">Retour au Panier</a>
    </div>
</body>
</html>