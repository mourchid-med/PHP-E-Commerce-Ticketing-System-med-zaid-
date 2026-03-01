<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des Événements</title>
    <style>
        .event-item {
            border: 1px solid #ccc;
            padding: 15px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <h1>Liste des Événements</h1>

    <?php
    // Exemple de récupération des événements depuis la base de données (à adapter à votre code)
    $host = '127.0.0.1';
    $dbname = 'inscriptions';
    $username = 'root';
    $password = '';

    try {
        $pdo_list = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
        $pdo_list->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt_list = $pdo_list->query("SELECT evenement_id, nom, description FROM evenements");
        $events = $stmt_list->fetchAll(PDO::FETCH_ASSOC);

        if ($events) {
            foreach ($events as $event) {
                ?>
                <div class="event-item">
                    <h3><?php echo htmlspecialchars($event['nom']); ?></h3>
                    <p><?php echo substr(htmlspecialchars($event['description']), 0, 100); ?>...</p>
                    <form action="more2.php" method="post">
                        <input type="hidden" name="produit_id" value="<?php echo htmlspecialchars($event['evenement_id']); ?>">
                        <button type="submit">More</button>
                    </form>
                </div>
                <?php
            }
        } else {
            echo "Aucun événement trouvé.";
        }

        $pdo_list = null;
    } catch (PDOException $e) {
        echo "Erreur de connexion à la base de données : " . $e->getMessage();
    }
    ?>

</body>
</html>