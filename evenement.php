<?php

// Configuration de la base de données (PDO)
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "inscriptions"; // Nom de la base de données modifié

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
    // Définir le mode d'erreur PDO sur Exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("La connexion à la base de données a échoué : " . $e->getMessage());
}

// Chemin du dossier pour stocker les images
$upload_dir = "uploads/";
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// --- Fonction pour ajouter un événement ---
function ajouterEvenementPDO($pdo, $nom, $description, $date_debut, $date_fin, $lieu, $prix, $categorie, $images) {
    $stmt = $pdo->prepare("INSERT INTO evenements (nom, description, date_debut, date_fin, lieu, prix, categorie) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bindParam(1, $nom);
    $stmt->bindParam(2, $description);
    $stmt->bindParam(3, $date_debut);
    $stmt->bindParam(4, $date_fin);
    $stmt->bindParam(5, $lieu);
    $stmt->bindParam(6, $prix);
    $stmt->bindParam(7, $categorie);

    if ($stmt->execute()) {
        $evenement_id = $pdo->lastInsertId();
        // Télécharger et enregistrer les images
        foreach ($images['error'] as $key => $error) {
            if ($error === UPLOAD_ERR_OK) {
                $tmp_name = $images['tmp_name'][$key];
                $name = basename($images['name'][$key]);
                $unique_name = uniqid() . "_" . $name;
                $upload_path = $GLOBALS['upload_dir'] . $unique_name;
                if (move_uploaded_file($tmp_name, $upload_path)) {
                    $stmt_img = $pdo->prepare("INSERT INTO evenement_images (evenement_id, chemin_image) VALUES (?, ?)");
                    $stmt_img->bindParam(1, $evenement_id, PDO::PARAM_INT);
                    $stmt_img->bindParam(2, $upload_path);
                    $stmt_img->execute();
                } else {
                    echo "Erreur lors du téléchargement de l'image : " . $name . "<br>";
                    // Gérer l'erreur (e.g., supprimer l'événement partiellement créé - nécessite une transaction pour un rollback propre)
                }
            } elseif ($error !== UPLOAD_ERR_NO_FILE) {
                echo "Erreur de téléchargement pour le fichier " . $images['name'][$key] . " : " . $error . "<br>";
            }
        }
        return true;
    } else {
        echo "Erreur lors de l'ajout de l'événement : " . $stmt->errorInfo()[2] . "<br>";
        return false;
    }
}

// --- Fonction pour récupérer les informations d'un événement avec ses images ---
function getEvenementAvecImagesPDO($pdo, $evenement_id) {
    $stmt = $pdo->prepare("SELECT * FROM evenements WHERE evenement_id = ?");
    $stmt->bindParam(1, $evenement_id, PDO::PARAM_INT);
    $stmt->execute();
    $evenement = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($evenement) {
        $stmt_img = $pdo->prepare("SELECT chemin_image FROM evenement_images WHERE evenement_id = ?");
        $stmt_img->bindParam(1, $evenement_id, PDO::PARAM_INT);
        $stmt_img->execute();
        $images = $stmt_img->fetchAll(PDO::FETCH_ASSOC);
        $evenement['images'] = $images;
    }
    return $evenement;
}

// --- Fonction pour modifier un événement ---
function modifierEvenementPDO($pdo, $evenement_id, $nom, $description, $date_debut, $date_fin, $lieu, $prix, $categorie, $nouvelles_images, $images_a_supprimer = []) {
    $stmt = $pdo->prepare("UPDATE evenements SET nom = ?, description = ?, date_debut = ?, date_fin = ?, lieu = ?, prix = ?, categorie = ? WHERE evenement_id = ?");
    $stmt->bindParam(1, $nom);
    $stmt->bindParam(2, $description);
    $stmt->bindParam(3, $date_debut);
    $stmt->bindParam(4, $date_fin);
    $stmt->bindParam(5, $lieu);
    $stmt->bindParam(6, $prix);
    $stmt->bindParam(7, $categorie);
    $stmt->bindParam(8, $evenement_id, PDO::PARAM_INT);

    if ($stmt->execute()) {
        // Supprimer les images sélectionnées
        foreach ($images_a_supprimer as $image_path) {
            $stmt_del_img = $pdo->prepare("DELETE FROM evenement_images WHERE evenement_id = ? AND chemin_image = ?");
            $stmt_del_img->bindParam(1, $evenement_id, PDO::PARAM_INT);
            $stmt_del_img->bindParam(2, $image_path);
            if ($stmt_del_img->execute()) {
                if (file_exists($image_path)) {
                    unlink($image_path); // Supprimer le fichier du serveur
                }
            } else {
                echo "Erreur lors de la suppression de l'image : " . $image_path . " - " . $stmt_del_img->errorInfo()[2] . "<br>";
            }
        }

        // Télécharger et enregistrer les nouvelles images
        foreach ($nouvelles_images['error'] as $key => $error) {
            if ($error === UPLOAD_ERR_OK) {
                $tmp_name = $nouvelles_images['tmp_name'][$key];
                $name = basename($nouvelles_images['name'][$key]);
                $unique_name = uniqid() . "_" . $name;
                $upload_path = $GLOBALS['upload_dir'] . $unique_name;
                if (move_uploaded_file($tmp_name, $upload_path)) {
                    $stmt_add_img = $pdo->prepare("INSERT INTO evenement_images (evenement_id, chemin_image) VALUES (?, ?)");
                    $stmt_add_img->bindParam(1, $evenement_id, PDO::PARAM_INT);
                    $stmt_add_img->bindParam(2, $upload_path);
                    $stmt_add_img->execute();
                } else {
                    echo "Erreur lors du téléchargement de la nouvelle image : " . $name . "<br>";
                }
            } elseif ($error !== UPLOAD_ERR_NO_FILE) {
                echo "Erreur de téléchargement pour le nouveau fichier " . $nouvelles_images['name'][$key] . " : " . $error . "<br>";
            }
        }
        return true;
    } else {
        echo "Erreur lors de la modification de l'événement : " . $stmt->errorInfo()[2] . "<br>";
        return false;
    }
}

// --- Fonction pour supprimer un événement avec ses images ---
function supprimerEvenementPDO($pdo, $evenement_id) {
    try {
        // Récupérer les chemins des images à supprimer du serveur
        $stmt_img = $pdo->prepare("SELECT chemin_image FROM evenement_images WHERE evenement_id = ?");
        $stmt_img->bindParam(1, $evenement_id, PDO::PARAM_INT);
        $stmt_img->execute();
        $result_img = $stmt_img->fetchAll(PDO::FETCH_ASSOC);
        foreach ($result_img as $row_img) {
            $image_path = $row_img['chemin_image'];
            if (file_exists($image_path)) {
                unlink($image_path); // Supprimer le fichier du serveur
            }
        }

        // Supprimer les enregistrements des images dans la base de données (grâce à ON DELETE CASCADE dans la clé étrangère)
        // Supprimer l'événement lui-même
        $stmt = $pdo->prepare("DELETE FROM evenements WHERE evenement_id = ?");
        $stmt->bindParam(1, $evenement_id, PDO::PARAM_INT);
        return $stmt->execute();
    } catch (PDOException $e) {
        echo "Erreur lors de la suppression de l'événement : " . $e->getMessage() . "<br>";
        return false;
    }
}

// --- Traitement des formulaires ---

// Ajouter un événement
if (isset($_POST['ajouter'])) {
    $nom = $_POST['nom'];
    $description = $_POST['description'];
    $date_debut = $_POST['date_debut'];
    $date_fin = $_POST['date_fin'];
    $lieu = $_POST['lieu'];
    $prix = $_POST['prix'];
    $categorie = $_POST['categorie'];
    if (isset($_FILES['images']) && !empty(array_filter($_FILES['images']['name']))) {
        if (ajouterEvenementPDO($pdo, $nom, $description, $date_debut, $date_fin, $lieu, $prix, $categorie, $_FILES['images'])) {
            echo "<p>Événement ajouté avec succès.</p>";
        }
    } else {
        echo "<p>Veuillez sélectionner au moins une image.</p>";
    }
}

// Modifier un événement (affichage du formulaire de modification)
if (isset($_GET['modifier'])) {
    $evenement_id_modifier = $_GET['modifier'];
    $evenement = getEvenementAvecImagesPDO($pdo, $evenement_id_modifier);
    if ($evenement) {
        ?>
        <h2>Modifier l'Événement</h2>
        <form method="post" action="" enctype="multipart/form-data">
            <input type="hidden" name="evenement_id" value="<?php echo $evenement['evenement_id']; ?>">
            Nom: <input type="text" name="nom" value="<?php echo htmlspecialchars($evenement['nom']); ?>"><br><br>
            Description: <textarea name="description"><?php echo htmlspecialchars($evenement['description']); ?></textarea><br><br>
            Date de Début: <input type="datetime-local" name="date_debut" value="<?php echo htmlspecialchars(isset($evenement['date_debut']) ? date('Y-m-d\TH:i', strtotime($evenement['date_debut'])) : ''); ?>"><br><br>
            Date de Fin: <input type="datetime-local" name="date_fin" value="<?php echo htmlspecialchars(isset($evenement['date_fin']) ? date('Y-m-d\TH:i', strtotime($evenement['date_fin'])) : ''); ?>"><br><br>
            Lieu: <input type="text" name="lieu" value="<?php echo htmlspecialchars($evenement['lieu']); ?>"><br><br>
            Prix: <input type="number" name="prix" step="0.01" value="<?php echo htmlspecialchars($evenement['prix']); ?>"><br><br>
            Catégorie: <input type="text" name="categorie" value="<?php echo htmlspecialchars($evenement['categorie']); ?>"><br><br>

            <h3>Images Actuelles:</h3>
            <?php if (!empty($evenement['images'])): ?>
                <ul>
                    <?php foreach ($evenement['images'] as $image): ?>
                        <li>
                            <img src="<?php echo htmlspecialchars($image['chemin_image']); ?>" alt="Image de l'événement" width="100">
                            <input type="checkbox" name="supprimer_images[]" value="<?php echo htmlspecialchars($image['chemin_image']); ?>">Supprimer
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>Aucune image pour cet événement.</p>
            <?php endif; ?>

            <h3>Ajouter de Nouvelles Images:</h3>
            <input type="file" name="nouvelles_images[]" multiple><br><br>

            <input type="submit" name="modifier_evenement" value="Enregistrer les Modifications">
        </form>
        <?php
    } else {
        echo "<p>Événement non trouvé.</p>";
    }
}

// Modifier un événement (traitement du formulaire de modification)
if (isset($_POST['modifier_evenement'])) {
    $evenement_id = $_POST['evenement_id'];
    $nom = $_POST['nom'];
    $description = $_POST['description'];
    $date_debut = $_POST['date_debut'];
    $date_fin = $_POST['date_fin'];
    $lieu = $_POST['lieu'];
    $prix = $_POST['prix'];
    $categorie = $_POST['categorie'];
    $images_a_supprimer = isset($_POST['supprimer_images']) ? $_POST['supprimer_images'] : [];

    if (modifierEvenementPDO($pdo, $evenement_id, $nom, $description, $date_debut, $date_fin, $lieu, $prix, $categorie, $_FILES['nouvelles_images'], $images_a_supprimer)) {
        echo "<p>Événement modifié avec succès.</p>";
    }
}

// Supprimer un événement
if (isset($_GET['supprimer'])) {
    $evenement_id_supprimer = $_GET['supprimer'];
    if (supprimerEvenementPDO($pdo, $evenement_id_supprimer)) {
        echo "<p>Événement supprimé avec succès.</p>";
    }
}

// --- Affichage de la liste des événements ---
echo "<h2>Liste des Événements</h2>";
$result = $pdo->query("SELECT evenement_id, nom, date_debut, date_fin, lieu, prix, categorie FROM evenements");
if ($result->rowCount() > 0) {
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo "<div>";
        echo "<h3>" . htmlspecialchars($row['nom']) . "</h3>";
        echo "<p>Catégorie: " . htmlspecialchars($row['categorie']) . "</p>";
        echo "<p>Début: " . htmlspecialchars($row['date_debut']) . "</p>";
        echo "<p>Fin: " . htmlspecialchars($row['date_fin']) . "</p>";
        echo "<p>Lieu: " . htmlspecialchars($row['lieu']) . "</p>";
        echo "<p>Prix: " . htmlspecialchars($row['prix']) . "</p>";
        // Afficher la première image
        $stmt_first_img = $pdo->prepare("SELECT chemin_image FROM evenement_images WHERE evenement_id = ? LIMIT 1");
        $stmt_first_img->bindParam(1, $row['evenement_id'], PDO::PARAM_INT);
        $stmt_first_img->execute();
        $first_image = $stmt_first_img->fetch(PDO::FETCH_ASSOC);
        if ($first_image) {
            echo '<img src="' . htmlspecialchars($first_image['chemin_image']) . '" alt="' . htmlspecialchars($row['nom']) . '" width="500"><br>';
        }
        echo "<a href='?modifier=" . $row['evenement_id'] . "'>Modifier</a> | ";
        echo "<a href='?supprimer=" . $row['evenement_id'] . "' onclick='return confirm(\"Êtes-vous sûr de vouloir supprimer cet événement ?\")'>Supprimer</a>";
        echo "</div><hr>";
    }
} else {
    echo "Aucun événement trouvé.";
}

// --- Formulaire d'ajout d'événement ---
?>
<h2>Ajouter un Nouveau Événement</h2>
<form method="post" action="" enctype="multipart/form-data">
    Nom: <input type="text" name="nom" required><br><br>
    Description: <textarea name="description"></textarea><br><br>
    Date de Début: <input type="datetime-local" name="date_debut"><br><br>
    Date de Fin: <input type="datetime-local" name="date_fin"><br><br>
    Lieu: <input type="text" name="lieu"><br><br>
    Prix: <input type="number" name="prix" step="0.01"><br><br>
    Catégorie: <input type="text" name="categorie"><br><br>
    Images: <input type="file" name="images[]" multiple required><br><br>
    <input type="submit" name="ajouter" value="Ajouter l'Événement">
</form>

<style>
/* Style de base */
/* Conteneur principal */
/* Style de base */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

/* Corps de la page */
body {
    background-color: #f4f4f9;
    color: #333;
    line-height: 1.6;
    padding: 20px;
}

/* Conteneur principal */
.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

/* Entête de la page */
h2 {
    color: #4CAF50;
    text-align: center;
    margin-bottom: 20px;
    font-size: 2.5em;
}

/* Section des événements */
.event-card {
    background-color: #fff;
    padding: 25px;
    margin: 20px 0;
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease-in-out;
}

.event-card:hover {
    transform: scale(1.03);
}

h3 {
    color: #333;
    margin-bottom: 10px;
    font-size: 1.6em;
}

p {
    margin-bottom: 8px;
    font-size: 1.2em;
}

/* Liste des événements */
ul {
    list-style-type: none;
    padding: 0;
}

li {
    margin-bottom: 10px;
    display: flex;
    align-items: center;
}

/* Images réduites */
li img {
    margin-right: 10px;
    width: 40px;
    height: 40px;
    border-radius: 5px;
    object-fit: cover;
}

/* Formulaire */
form {
    background-color: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    max-width: 750px;
    margin: 0 auto;
    margin-top: 30px;
}

input[type="text"],
textarea,
input[type="datetime-local"],
input[type="number"],
input[type="file"] {
    width: 100%;
    padding: 12px;
    margin: 12px 0;
    border: 2px solid #ccc;
    border-radius: 8px;
    transition: 0.3s;
}

input:focus,
textarea:focus {
    border-color: #4CAF50;
    outline: none;
}

/* Boutons */
input[type="submit"], .btn {
    background-color: #4CAF50;
    color: white;
    border: none;
    padding: 16px 24px;
    font-size: 18px;
    cursor: pointer;
    border-radius: 8px;
    width: 100%;
    transition: background-color 0.3s ease;
}

input[type="submit"]:hover, .btn:hover {
    background-color: #45a049;
}

/* Liens */
a {
    text-decoration: none;
    color: #007BFF;
    font-weight: bold;
    transition: color 0.3s ease;
}

a:hover {
    text-decoration: underline;
    color: #0056b3;
}

/* Boutons modifier et supprimer */
button {
    background-color: #f44336;
    color: white;
    border: none;
    padding: 12px 20px;
    font-size: 16px;
    cursor: pointer;
    border-radius: 6px;
    margin-right: 10px;
    transition: background-color 0.3s ease;
}

button:hover {
    background-color: #d32f2f;
}

/* Messages */
p.error {
    color: #f44336;
    font-weight: bold;
}

p.success {
    color: #4CAF50;
    font-weight: bold;
}

/* Responsive Design */
@media (max-width: 768px) {
    .container, form {
        padding: 15px;
    }

    h2 {
        font-size: 2em;
    }

    .event-card {
        padding: 15px;
    }

    input[type="submit"], .btn, button {
        font-size: 16px;
        padding: 12px;
    }

    li img {
        width: 30px;
        height: 30px;
    }
}

</style>