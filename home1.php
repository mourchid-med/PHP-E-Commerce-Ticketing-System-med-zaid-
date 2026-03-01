<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page d'Inscription</title>
    <link rel="stylesheet" href="insc.css">
</head>
<body>
    <div class="form-container">
        <div class="form-content">
            <!-- Logo Section aligné à droite -->
            <div class="logo-container">
                <img src="spp.png" alt="Logo" class="logo">
            </div>

            <h2>Inscription</h2>
            <?php
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $name = htmlspecialchars($_POST['name']);
                $email = htmlspecialchars($_POST['email']);
                $password = htmlspecialchars($_POST['password']);
                $confirmPassword = htmlspecialchars($_POST['confirm-password']);

                if ($password !== $confirmPassword) {
                    echo "<p style='color: red;'>Les mots de passe ne correspondent pas.</p>";
                } else {
                    // Exemple de connexion à la base de données
                    $servername = "localhost";
                    $username = "root";
                    $dbpassword = "";
                    $dbname = "inscriptions";

                    // Créer connexion
                    $conn = new mysqli($servername, $username, $dbpassword, $dbname);

                    // Vérifier connexion
                    if ($conn->connect_error) {
                        die("Échec de connexion : " . $conn->connect_error);
                    }

                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                    $sql = "INSERT INTO utilisateurs (nom, email, mot_de_passe) VALUES ('$name', '$email', '$hashedPassword')";

                    if ($conn->query($sql) === TRUE) {
                        echo "<p style='color: green;'>Inscription réussie.</p>";
                        header("Location: connexion1.php");
                         exit();
                    } else {
                        echo "<p style='color: red;'>Erreur : " . $conn->error . "</p>";
                    }

                    $conn->close();
                }
            }
            ?>
            <form action="" method="POST" class="signup-form">
                <div class="input-group">
                    <label for="name">Nom Complet</label>
                    <input type="text" id="name" name="name" placeholder="Entrez votre nom complet" required>
                </div>
                <div class="input-group">
                    <label for="email">Adresse Email</label>
                    <input type="email" id="email" name="email" placeholder="Entrez votre email" required>
                </div>
                <div class="input-group">
                    <label for="password">Mot de Passe</label>
                    <input type="password" id="password" name="password" placeholder="Créez votre mot de passe" required>
                </div>
                <div class="input-group">
                    <label for="confirm-password">Confirmer le Mot de Passe</label>
                    <input type="password" id="confirm-password" name="confirm-password" placeholder="Confirmez votre mot de passe" required>
                </div>
                <button type="submit" class="submit-btn">S'inscrire</button>
            </form>
            <p class="login-link">Déjà un compte ? <a href="connexion1.php">Se connecter</a></p>
        </div>
    </div>
</body>
</html>
