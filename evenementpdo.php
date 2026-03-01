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
                    echo "<p class='error'>Erreur lors du téléchargement de l'image : " . $name . "</p>";
                    // Gérer l'erreur (e.g., supprimer l'événement partiellement créé - nécessite une transaction pour un rollback propre)
                }
            } elseif ($error !== UPLOAD_ERR_NO_FILE) {
                echo "<p class='error'>Erreur de téléchargement pour le fichier " . $images['name'][$key] . " : " . $error . "</p>";
            }
        }
        return true;
    } else {
        echo "<p class='error'>Erreur lors de l'ajout de l'événement : " . $stmt->errorInfo()[2] . "</p>";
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
                echo "<p class='error'>Erreur lors de la suppression de l'image : " . $image_path . " - " . $stmt_del_img->errorInfo()[2] . "</p>";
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
                    echo "<p class='error'>Erreur lors du téléchargement de la nouvelle image : " . $name . "</p>";
                }
            } elseif ($error !== UPLOAD_ERR_NO_FILE) {
                echo "<p class='error'>Erreur de téléchargement pour le nouveau fichier " . $nouvelles_images['name'][$key] . " : " . $error . "</p>";
            }
        }
        return true;
    } else {
        echo "<p class='error'>Erreur lors de la modification de l'événement : " . $stmt->errorInfo()[2] . "</p>";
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
        echo "<p class='error'>Erreur lors de la suppression de l'événement : " . $e->getMessage() . "</p>";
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
            echo "<p class='success'>Événement ajouté avec succès.</p>";
        }
    } else {
        echo "<p class='error'>Veuillez sélectionner au moins une image.</p>";
    }
}

// Modifier un événement (affichage du formulaire de modification)
if (isset($_GET['modifier'])) {
    $evenement_id_modifier = $_GET['modifier'];
    $evenement = getEvenementAvecImagesPDO($pdo, $evenement_id_modifier);
    if ($evenement) {
        ?>
        <div class="container mt-4">
            <h2>Modifier l'Événement</h2>
            <form method="post" action="" enctype="multipart/form-data" class="shadow-lg p-4 rounded">
                <input type="hidden" name="evenement_id" value="<?php echo $evenement['evenement_id']; ?>">
                <div class="mb-3">
                    <label for="nom" class="form-label">Nom:</label>
                    <input type="text" class="form-control" id="nom" name="nom" value="<?php echo htmlspecialchars($evenement['nom']); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="description" class="form-label">Description:</label>
                    <textarea class="form-control" id="description" name="description"><?php echo htmlspecialchars($evenement['description']); ?></textarea>
                </div>
                <div class="mb-3">
                    <label for="date_debut" class="form-label">Date de Début:</label>
                    <input type="datetime-local" class="form-control" id="date_debut" name="date_debut" value="<?php echo htmlspecialchars(isset($evenement['date_debut']) ? date('Y-m-d\TH:i', strtotime($evenement['date_debut'])) : ''); ?>">
                </div>
                <div class="mb-3">
                    <label for="date_fin" class="form-label">Date de Fin:</label>
                    <input type="datetime-local" class="form-control" id="date_fin" name="date_fin" value="<?php echo htmlspecialchars(isset($evenement['date_fin']) ? date('Y-m-d\TH:i', strtotime($evenement['date_fin'])) : ''); ?>">
                </div>
                <div class="mb-3">
                    <label for="lieu" class="form-label">Lieu:</label>
                    <input type="text" class="form-control" id="lieu" name="lieu" value="<?php echo htmlspecialchars($evenement['lieu']); ?>">
                </div>
                <div class="mb-3">
                    <label for="prix" class="form-label">Prix:</label>
                    <input type="number" class="form-control" id="prix" name="prix" step="0.01" value="<?php echo htmlspecialchars($evenement['prix']); ?>">
                </div>
                <div class="mb-3">
                    <label for="categorie" class="form-label">Catégorie:</label>
                    <input type="text" class="form-control" id="categorie" name="categorie" value="<?php echo htmlspecialchars($evenement['categorie']); ?>">
                </div>

                <h3>Images Actuelles:</h3>
                <?php if (!empty($evenement['images'])): ?>
                    <ul class="list-unstyled">
                        <?php foreach ($evenement['images'] as $image): ?>
                            <li class="mb-2">
                                <img src="<?php echo htmlspecialchars($image['chemin_image']); ?>" alt="Image de l'événement" width="100" class="rounded me-2">
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" id="supprimer_<?php echo basename($image['chemin_image']); ?>" name="supprimer_images[]" value="<?php echo htmlspecialchars($image['chemin_image']); ?>">
                                    <label class="form-check-label" for="supprimer_<?php echo basename($image['chemin_image']); ?>">Supprimer</label>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>Aucune image pour cet événement.</p>
                <?php endif; ?>

                <div class="mb-3">
                    <label for="nouvelles_images" class="form-label">Ajouter de Nouvelles Images:</label>
                    <input type="file" class="form-control" id="nouvelles_images" name="nouvelles_images[]" multiple>
                </div>

                <button type="submit" name="modifier_evenement" class="btn btn-primary">Enregistrer les Modifications</button>
            </form>
        </div>
        <?php
    } else {
        echo "<p class='error'>Événement non trouvé.</p>";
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
        echo "<p class='success'>Événement modifié avec succès.</p>";
    }
}

// Supprimer un événement
if (isset($_GET['supprimer'])) {
    $evenement_id_supprimer = $_GET['supprimer'];
    if (supprimerEvenementPDO($pdo, $evenement_id_supprimer)) {
        echo "<p class='success'>Événement supprimé avec succès.</p>";
    }
}

// --- Affichage de la liste des événements ---
?>
<div class="container mt-5">
    <h2>Liste des Événements</h2>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
        <?php
        $result = $pdo->query("SELECT evenement_id, nom, date_debut, date_fin, lieu, prix, categorie FROM evenements ORDER BY date_debut DESC");
        if ($result->rowCount() > 0) {
            while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
                echo '<div class="col">';
                echo '<div class="card h-100 shadow-sm">';
                // Afficher la première image
                $stmt_first_img = $pdo->prepare("SELECT chemin_image FROM evenement_images WHERE evenement_id = ? LIMIT 1");
                $stmt_first_img->bindParam(1, $row['evenement_id'], PDO::PARAM_INT);
                $stmt_first_img->execute();
                $first_image = $stmt_first_img->fetch(PDO::FETCH_ASSOC);
                if ($first_image) {
                    echo '<img src="' . htmlspecialchars($first_image['chemin_image']) . '" class="card-img-top" alt="' . htmlspecialchars($row['nom']) . '" style="height: 200px; object-fit: cover;">';
                    echo '<div class="card-body">';
                        echo '<h5 class="card-title">' . htmlspecialchars($row['nom']) . '</h5>';
                        echo '<p class="card-text"><small class="text-muted">Catégorie: ' . htmlspecialchars($row['categorie']) . '</small></p>';
                        echo '<p class="card-text"><small class="text-muted">Début: ' . htmlspecialchars(date('d/m/Y H:i', strtotime($row['date_debut']))) . '</small></p>';
                        echo '<p class="card-text"><small class="text-muted">Fin: ' . htmlspecialchars(date('d/m/Y H:i', strtotime($row['date_fin']))) . '</small></p>';
                        echo '<p class="card-text"><small class="text-muted">Lieu: ' . htmlspecialchars($row['lieu']) . '</small></p>';
                        echo '<p class="card-text">Prix: ' . htmlspecialchars($row['prix']) . ' DH</p>';
                        echo '<a href="?modifier=' . $row['evenement_id'] . '" class="btn btn-sm btn-outline-primary me-2">Modifier</a>';
                        echo '<a href="?supprimer=' . $row['evenement_id'] . '" class="btn btn-sm btn-outline-danger" onclick="return confirm(\'Êtes-vous sûr de vouloir supprimer cet événement ?\')">Supprimer</a>';
                    echo '</div>';
                } else {
                    echo '<div class="card-body">';
                        echo '<h5 class="card-title">' . htmlspecialchars($row['nom']) . '</h5>';
                        echo '<p class="card-text"><small class="text-muted">Catégorie: ' . htmlspecialchars($row['categorie']) . '</small></p>';
                        echo '<p class="card-text"><small class="text-muted">Début: ' . htmlspecialchars(date('d/m/Y H:i', strtotime($row['date_debut']))) . '</small></p>';
                        echo '<p class="card-text"><small class="text-muted">Fin: ' . htmlspecialchars(date('d/m/Y H:i', strtotime($row['date_fin']))) . '</small></p>';
                        echo '<p class="card-text"><small class="text-muted">Lieu: ' . htmlspecialchars($row['lieu']) . '</small></p>';
                        echo '<p class="card-text">Prix: ' . htmlspecialchars($row['prix']) . ' DH</p>';
                        echo '<a href="?modifier=' . $row['evenement_id'] . '" class="btn btn-sm btn-outline-primary me-2">Modifier</a>';
                        echo '<a href="?supprimer=' . $row['evenement_id'] . '" class="btn btn-sm btn-outline-danger" onclick="return confirm(\'Êtes-vous sûr de vouloir supprimer cet événement ?\')">Supprimer</a>';
                    echo '</div>';
                }
                echo '</div>';
            echo '</div>';
        }
    } else {
        echo "<p>Aucun événement trouvé.</p>";
    }
    ?>
</div>

<h2 class="mt-5">Ajouter un Nouveau Événement</h2>
<form method="post" action="" enctype="multipart/form-data" class="shadow-lg p-4 rounded">
    <div class="mb-3">
        <label for="nom" class="form-label">Nom:</label>
        <input type="text" class="form-control" id="nom" name="nom" required>
    </div>
    <div class="mb-3">
        <label for="description" class="form-label">Description:</label>
        <textarea class="form-control" id="description" name="description"></textarea>
    </div>
    <div class="mb-3">
        <label for="date_debut" class="form-label">Date de Début:</label>
        <input type="datetime-local" class="form-control" id="date_debut" name="date_debut">
    </div>
    <div class="mb-3">
        <label for="date_fin" class="form-label">Date de Fin:</label>
        <input type="datetime-local" class="form-control" id="date_fin" name="date_fin">
    </div>
    <div class="mb-3">
        <label for="lieu" class="form-label">Lieu:</label>
        <input type="text" class="form-control" id="lieu" name="lieu">
    </div>
    <div class="mb-3">
        <label for="prix" class="form-label">Prix:</label>
        <input type="number" class="form-control" id="prix" name="prix" step="0.01">
    </div>
    <div class="mb-3">
        <label for="categorie" class="form-label">Catégorie:</label>
        <input type="text" class="form-control" id="categorie" name="categorie">
    </div>
    <div class="mb-3">
        <label for="images" class="form-label">Images:</label>
        <input type="file" class="form-control" id="images" name="images[]" multiple required>
    </div>
    <button type="submit" name="ajouter" class="btn btn-success">Ajouter l'Événement</button>
</form>
</div>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<style>
/* Styles personnalisés peuvent être ajoutés ici si nécessaire */
body {
    background-color: #f8f9fa;
    color: #343a40;
}

.card {
    border: none;
    border-radius: 0.75rem;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
}

.card-title {
    font-size: 1.5rem;
    margin-bottom: 0.5rem;
    color: #007bff;
}

.btn-outline-primary, .btn-outline-danger {
    border-radius: 0.5rem;
}

.btn-primary, .btn-success {
    border-radius: 0.5rem;
}

label {
    font-weight: bold;
    margin-top: 0.5rem;
}

h2 {
    color: #28a745;
    margin-bottom: 1.5rem;
    text-align: center;
}

.error {
    color: #dc3545;
    font-weight: bold;
    margin-top: 1rem;
}

.success {
    color: #28a745;
    font-weight: bold;
    margin-top: 1rem;
}
</style>