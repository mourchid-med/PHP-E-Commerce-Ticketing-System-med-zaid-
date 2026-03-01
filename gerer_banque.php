<?php

// Informations de connexion à la base de données (à adapter)
$serveur = "localhost";
$utilisateur = "root";
$mot_de_passe = "";
$nom_base_de_donnees = "inscriptions";

try {
    $pdo = new PDO("mysql:host=$serveur;dbname=$nom_base_de_donnees;charset=utf8", $utilisateur, $mot_de_passe);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}

$message = "";
$compteInfo = null;
$listeComptes = [];

// Fonctions de gestion de compte (sans classe)
function creerCompte(PDO $pdo, string $numeroCompte, string $nomProprietaire, ?string $cvv = null, ?string $dateExpiration = null): bool {
    $stmt = $pdo->prepare("INSERT INTO comptes_bancaires (numero_compte, nom_proprietaire, cvv, date_expiration) VALUES (:numero, :nom, :cvv, :expiration)");
    $stmt->bindParam(':numero', $numeroCompte);
    $stmt->bindParam(':nom', $nomProprietaire);
    $stmt->bindParam(':cvv', $cvv);
    $stmt->bindParam(':expiration', $dateExpiration);
    return $stmt->execute();
}

function obtenirCompte(PDO $pdo, string $numeroCompte): ?array {
    $stmt = $pdo->prepare("SELECT * FROM comptes_bancaires WHERE numero_compte = :numero");
    $stmt->bindParam(':numero', $numeroCompte);
    $stmt->execute();
    $compte = $stmt->fetch(PDO::FETCH_ASSOC);
    return $compte ? $compte : null;
}

function deposer(PDO $pdo, string $numeroCompte, float $montant): bool {
    if ($montant <= 0) {
        return false;
    }
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("UPDATE comptes_bancaires SET solde = solde + :montant WHERE numero_compte = :numero");
        $stmt->bindParam(':montant', $montant);
        $stmt->bindParam(':numero', $numeroCompte);
        $resultat = $stmt->execute();
        $pdo->commit();
        return $resultat;
    } catch (PDOException $e) {
        $pdo->rollBack();
        return false;
    }
}

function retirer(PDO $pdo, string $numeroCompte, float $montant): bool {
    if ($montant <= 0) {
        return false;
    }
    $pdo->beginTransaction();
    try {
        $compte = obtenirCompte($pdo, $numeroCompte);
        if ($compte && $compte['solde'] >= $montant) {
            $stmt = $pdo->prepare("UPDATE comptes_bancaires SET solde = solde - :montant WHERE numero_compte = :numero");
            $stmt->bindParam(':montant', $montant);
            $stmt->bindParam(':numero', $numeroCompte);
            $resultat = $stmt->execute();
            $pdo->commit();
            return $resultat;
        } else {
            $pdo->rollBack();
            return false;
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        return false;
    }
}

function obtenirTousComptes(PDO $pdo): array {
    $stmt = $pdo->query("SELECT numero_compte, nom_proprietaire, solde FROM comptes_bancaires");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Traitement des formulaires
if (isset($_POST['creer_compte'])) {
    $numero = $_POST['numero_compte_creation'];
    $nom = $_POST['nom_proprietaire_creation'];
    $cvv = $_POST['cvv_creation'];
    $dateExpiration = $_POST['date_expiration_creation'];
    if (creerCompte($pdo, $numero, $nom, $cvv, $dateExpiration)) {
        $message = "Compte créé avec succès.";
    } else {
        $message = "Erreur lors de la création du compte.";
    }
} elseif (isset($_POST['afficher_compte'])) {
    $numero = $_POST['numero_compte_affichage'];
    $compteInfo = obtenirCompte($pdo, $numero);
} elseif (isset($_POST['deposer_argent'])) {
    $numero = $_POST['numero_compte_depot'];
    $montant = floatval($_POST['montant_depot']);
    if (deposer($pdo, $numero, $montant)) {
        $message = "Dépôt effectué avec succès.";
    } else {
        $message = "Erreur lors du dépôt.";
    }
} elseif (isset($_POST['retirer_argent'])) {
    $numero = $_POST['numero_compte_retrait'];
    $montant = floatval($_POST['montant_retrait']);
    if (retirer($pdo, $numero, $montant)) {
        $message = "Retrait effectué avec succès.";
    } else {
        $message = "Erreur lors du retrait.";
    }
}

// Récupérer la liste de tous les comptes
$listeComptes = obtenirTousComptes($pdo);

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Comptes Bancaires</title>
    <style>
        body {
            font-family: sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .container {
            background-color: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            width: 90%;
            max-width: 900px;
        }

        h1, h2, h3 {
            color: #333;
            text-align: center;
            margin-bottom: 20px;
        }

        section {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background-color: #f9f9f9;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        input[type="text"],
        input[type="number"],
        input[type="date"] {
            width: calc(100% - 12px);
            padding: 8px;
            margin-bottom: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }

        button {
            background-color: #5cb85c;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s ease;
        }

        button:hover {
            background-color: #4cae4c;
        }

        .message {
            background-color: #dff0d8;
            color: #3c763d;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #d6e9c6;
            border-radius: 4px;
            text-align: center;
        }

        .compte_info {
            margin-top: 15px;
            padding: 15px;
            border: 1px solid #ccc;
            border-radius: 4px;
            background-color: #eee;
        }

        .compte_info h3 {
            margin-top: 0;
            margin-bottom: 10px;
        }

        .compte_info p {
            margin-bottom: 8px;
        }

        #liste_comptes {
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background-color: #f9f9f9;
        }

        #liste_comptes h2 {
            text-align: left;
            margin-bottom: 15px;
        }

        #liste_comptes ul {
            list-style-type: none;
            padding: 0;
        }

        #liste_comptes li {
            padding: 8px 0;
            border-bottom: 1px dashed #ccc;
        }

        #liste_comptes li:last-child {
            border-bottom: none;
        }

        #liste_comptes .compte-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        #liste_comptes .compte-details {
            flex-grow: 1;
        }

        #liste_comptes .compte-actions button {
            margin-left: 10px;
            background-color: #007bff;
        }

        #liste_comptes .compte-actions button:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Gestion des Comptes Bancaires</h1>

        <?php if (!empty($message)): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>

        <section id="creation_compte">
            <h2>Créer un nouveau compte</h2>
            <form method="post">
                <input type="hidden" name="creer_compte">
                <div>
                    <label for="numero_compte_creation">Numéro de compte :</label>
                    <input type="text" id="numero_compte_creation" name="numero_compte_creation" required>
                </div>
                <div>
                    <label for="nom_proprietaire_creation">Nom du propriétaire :</label>
                    <input type="text" id="nom_proprietaire_creation" name="nom_proprietaire_creation" required>
                </div>
                <div>
                    <label for="cvv_creation">CVV :</label>
                    <input type="text" id="cvv_creation" name="cvv_creation" maxlength="4">
                </div>
                <div>
                    <label for="date_expiration_creation">Date d'expiration :</label>
                    <input type="date" id="date_expiration_creation" name="date_expiration_creation">
                </div>
                <button type="submit">Créer le compte</button>
            </form>
        </section>

        <section id="affichage_compte">
            <h2>Afficher les informations d'un compte</h2>
            <form method="post">
                <input type="hidden" name="afficher_compte">
                <div>
                    <label for="numero_compte_affichage">Numéro de compte :</label>
                    <input type="text" id="numero_compte_affichage" name="numero_compte_affichage" required>
                </div>
                <button type="submit">Afficher</button>
            </form>
            <?php if ($compteInfo): ?>
                <div class="compte_info">
                    <h3>Informations du compte :</h3>
                    <p><strong>Numéro de compte :</strong> <?php echo htmlspecialchars($compteInfo['numero_compte']); ?></p>
                    <p><strong>Propriétaire :</strong> <?php echo htmlspecialchars($compteInfo['nom_proprietaire']); ?></p>
                    <?php if (!empty($compteInfo['cvv'])): ?>
                        <p><strong>CVV :</strong> <?php echo htmlspecialchars($compteInfo['cvv']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($compteInfo['date_expiration'])): ?>
                        <p><strong>Date d'expiration :</strong> <?php echo htmlspecialchars($compteInfo['date_expiration']); ?></p>
                    <?php endif; ?>
                    <p><strong>Solde :</strong> <?php echo htmlspecialchars(number_format($compteInfo['solde'], 2)); ?> MAD</p>
                    <p><strong>Date de création :</strong> <?php echo htmlspecialchars($compteInfo['date_creation']); ?></p>
                </div>
            <?php elseif (isset($_POST['afficher_compte'])): ?>
                <div class="message error">Compte non trouvé.</div>
            <?php endif; ?>
        </section>

        <section id="depot_argent">
            <h2>Déposer de l'argent</h2>
            <form method="post">
                <input type="hidden" name="deposer_argent">
                <div>
                    <label for="numero_compte_depot">Numéro de compte :</label>
                    <input type="text" id="numero_compte_depot" name="numero_compte_depot" required>
                </div>
                <div>
                    <label for="montant_depot">Montant à déposer :</label>
                    <input type="number" id="montant_depot" name="montant_depot" step="0.01" min="0.01" required>
                </div>
                <button type="submit">Déposer</button>
            </form>
        </section>

        <section id="retrait_argent">
            <h2>Retirer de l'argent</h2>
            <form method="post">
                <input type="hidden" name="retirer_argent">
                <div>
                    <label for="numero_compte_retrait">Numéro de compte :</label>
                    <input type="text" id="numero_compte_retrait" name="numero_compte_retrait" required>
                </div>
                <div>
                    <label for="montant_retrait">Montant à retirer :</label>
                    <input type="number" id="montant_retrait" name="montant_retrait" step="0.01" min="0.01" required>
                </div>
                <button type="submit">Retirer</button>
            </form>
        </section>

        <section id="liste_comptes">
            <h2>Liste des Comptes Bancaires</h2>
            <?php if (!empty($listeComptes)): ?>
                <ul>
                    <?php foreach ($listeComptes as $compte): ?>
                        <li>
                            <div class="compte-item">
                                <div class="compte-details">
                                    <strong>Numéro:</strong> <?php echo htmlspecialchars($compte['numero_compte']); ?>,
                                    <strong>Propriétaire:</strong> <?php echo htmlspecialchars($compte['nom_proprietaire']); ?>,
                                    <strong>Solde:</strong> <?php echo htmlspecialchars(number_format($compte['solde'], 2)); ?> MAD
                                </div>
                                <div class="compte-actions">
                                    </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>Aucun compte bancaire enregistré.</p>
            <?php endif; ?>
        </section>
    </div>
</body>
</html>