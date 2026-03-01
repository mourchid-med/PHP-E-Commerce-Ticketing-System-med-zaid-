<?php

// Démarre la session (il est important de le faire en haut de la page, avant tout output HTML)
session_start();

// Vérifie si le formulaire a été soumis
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupère l'email de l'utilisateur depuis le formulaire :
    $email_utilisateur = $_POST['email'];

    // Récupère le mot de passe entré par l'utilisateur :
    $mot_de_passe_entre = $_POST['password'];

    // Informations de connexion à ta base de données (à adapter)
    $serveur = "localhost";
    $utilisateur_bdd = "root";
    $mot_de_passe_bdd = "";
    $nom_bdd = "inscriptions";

    // Connexion à la base de données
    $conn = new mysqli($serveur, $utilisateur_bdd, $mot_de_passe_bdd, $nom_bdd);

    if ($conn->connect_error) {
        die("Erreur de connexion à la base de données : " . $conn->connect_error);
    }

    // Prépare la requête pour récupérer l'ID utilisateur, l'email et le mot de passe haché
    $stmt = $conn->prepare("SELECT id, email,rol, mot_de_passe FROM utilisateurs WHERE email = ?");
    $stmt->bind_param("s", $email_utilisateur);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        $mot_de_passe_hache_bdd = $row['mot_de_passe'];
        $user_id = $row['id'];
        $user_email = $row['email'];
        $role=$row['rol'];

        // Vérifie si le mot de passe entré correspond au hachage stocké
        if (password_verify($mot_de_passe_entre, $mot_de_passe_hache_bdd)) {
            // Authentification réussie !
            echo "<p style='color:green;'>Connexion réussie ! Bienvenue.</p>";

            // Enregistre des informations dans la session
            $_SESSION['utilisateur_connecte'] = true;
            $_SESSION['user_id'] = $user_id; // Stocke l'ID de l'utilisateur
            $_SESSION['user_email'] = $user_email; // Stocke l'email de l'utilisateur (facultatif)
            $_SESSION['rol']=$role;
            // Redirige l'utilisateur vers la page d'accueil
            ?>
            <script>
              window.location.href = "Principale2.php";
            </script>
            <?php
            exit(); // Assure que le script s'arrête après la redirection
        } else {
            // Mot de passe incorrect
            echo "<p style='color:red;'>Mot de passe incorrect. Veuillez réessayer.</p>";
        }
    } else {
        // Utilisateur non trouvé
        echo "<p style='color:red;'>Email incorrect. Veuillez réessayer.</p>";
    }

    $stmt->close();
    $conn->close();
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page de Connexion</title>
    <link rel="stylesheet" href="con.css">
</head>
<body>
    <div class="form-container">
        <div class="form-content">
            <div class="logo-container">
                <img src="spp.png" alt="Logo" class="logo">
            </div>
            <h2>Connexion</h2>
            <form action="" method="POST" class="login-form">
                <div class="input-group">
                    <label for="email">Adresse Email</label>
                    <input type="email" id="email" name="email" placeholder="Entrez votre email" required>
                </div>
                <div class="input-group">
                    <label for="password">Mot de Passe</label>
                    <input type="password" id="password" name="password" placeholder="Entrez votre mot de passe" required>
                </div>
                <button type="submit" class="submit-btn">Se connecter</button>
            </form>
            <p class="signup-link">Pas encore de compte ? <a href='home1.php'> S'inscrire</a></p>
        </div>
    </div>
</body>
</html>


