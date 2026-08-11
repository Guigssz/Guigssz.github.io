<?php
// Configuration de la base de données
$host = 'localhost';
$dbname = 'MANA';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Gestion de la recherche de joueur
$searchResult = null;
$searchError = "";
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $searchTerm = trim($_GET['search']);
    // Recherche par pseudo (insensible à la casse) ou ID Discord exact
    $stmt = $pdo->prepare("SELECT * FROM players WHERE username LIKE ? OR discord_id = ?");
    $stmt->execute(["%$searchTerm%", $searchTerm]);
    $searchResult = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$searchResult) {
        $searchError = "Aucun joueur trouvé pour : " . htmlspecialchars($searchTerm);
    }
}

// Récupération de tout le classement trié par ELO
$stmt = $pdo->query("SELECT * FROM players ORDER BY mmr DESC");
$players = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MANA - Classement & Statistiques</title>
    <style>
        :root {
            --bg-color: #313338;
            --panel-color: #2b2d31;
            --accent-color: #5865F2;
            --accent-hover: #4752C4;
            --text-main: #dbdee1;
            --text-header: #f2f3f5;
            --border-color: #1f2023;
            --gold: #fEE75C;
            --silver: #B9BBBE;
            --bronze: #E67E22;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg-color);
            color: var(--text-main);
            margin: 0;
            padding: 20px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
        }

        header {
            text-align: center;
            margin-bottom: 40px;
        }

        header h1 {
            color: var(--text-header);
            margin-bottom: 5px;
        }

        header p {
            color: #949ba4;
            margin-top: 0;
        }

        /* Section Recherche */
        .search-section {
            background: var(--panel-color);
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
            margin-bottom: 30px;
            text-align: center;
        }

        .search-form {
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .search-input {
            width: 60%;
            padding: 12px 15px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: #1e1f22;
            color: var(--text-header);
            font-size: 16px;
            outline: none;
        }

        .search-input:focus {
            border-color: var(--accent-color);
        }

        .search-btn {
            background-color: var(--accent-color);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            font-weight: bold;
            transition: background 0.2s;
        }

        .search-btn:hover {
            background-color: var(--accent-hover);
        }

        /* Carte de profil recherché */
        .profile-card {
            background: #1e1f22;
            border-left: 5px solid var(--accent-color);
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
            text-align: left;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .profile-info h3 {
            margin: 0 0 5px 0;
            color: var(--text-header);
        }

        .profile-stats {
            display: flex;
            gap: 20px;
            text-align: center;
        }

        .stat-box {
            background: var(--panel-color);
            padding: 10px 15px;
            border-radius: 6px;
        }

        .stat-value {
            font-size: 18px;
            font-weight: bold;
            color: var(--text-header);
        }

        .stat-label {
            font-size: 12px;
            color: #949ba4;
        }

        .error-msg {
            color: #ed4245;
            margin-top: 15px;
        }

        /* Tableau de classement */
        .leaderboard-section {
            background: var(--panel-color);
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
        }

        .leaderboard-section h2 {
            color: var(--text-header);
            margin-top: 0;
            margin-bottom: 20px;
            font-size: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th, td {
            padding: 12px 15px;
            border-bottom: 1px solid #3f4147;
        }

        th {
            color: #949ba4;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
        }

        tr:hover {
            background-color: rgba(255,255,255,0.02);
        }

        .rank-1 { color: var(--gold); font-weight: bold; }
        .rank-2 { color: var(--silver); font-weight: bold; }
        .rank-3 { color: var(--bronze); font-weight: bold; }

        .winrate {
            color: #23a55a;
            font-weight: bold;
        }
    </style>
</head>
<body>

<div class="container">
    <header>
        <h1>🏆 MANA RANKED NODEBUFF</h1>
        <p>Classement officiel et suivi des performances des joueurs</p>
    </header>

    <!-- Recherche de ses propres stats -->
    <div class="search-section">
        <h3>🔍 Rechercher un joueur</h3>
        <form method="GET" class="search-form">
            <input type="text" name="search" class="search-input" placeholder="Entre ton pseudo Discord..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
            <button type="submit" class="search-btn">Rechercher</button>
        </form>

        <?php if (!empty($searchError)): ?>
            <div class="error-msg"><?= $searchError ?></div>
        <?php endif; ?>

        <?php if ($searchResult): 
            $totalGames = $searchResult['wins'] + $searchResult['losses'];
            $winrate = $totalGames > 0 ? round(($searchResult['wins'] / $totalGames) * 100) : 0;
        ?>
            <div class="profile-card">
                <div class="profile-info">
                    <h3>👤 <?= htmlspecialchars($searchResult['username']) ?></h3>
                    <small style="color: #949ba4;">ID : <?= htmlspecialchars($searchResult['discord_id']) ?></small>
                </div>
                <div class="profile-stats">
                    <div class="stat-box">
                        <div class="stat-value" style="color: var(--accent-color);"><?= $searchResult['mmr'] ?></div>
                        <div class="stat-label">ELO</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-value"><?= $searchResult['wins'] ?></div>
                        <div class="stat-label">Victoires</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-value"><?= $searchResult['losses'] ?></div>
                        <div class="stat-label">Défaites</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-value winrate"><?= $winrate ?>%</div>
                        <div class="stat-label">Winrate</div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Tableau du classement -->
    <div class="leaderboard-section">
        <h2>📋 Classement Général</h2>
        <table>
            <thead>
                <tr>
                    <th>Rang</th>
                    <th>Joueur</th>
                    <th>ELO</th>
                    <th>Victoires</th>
                    <th>Défaites</th>
                    <th>Winrate</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $rank = 1; 
                foreach ($players as $player): 
                    $total = $player['wins'] + $player['losses'];
                    $wr = $total > 0 ? round(($player['wins'] / $total) * 100) : 0;
                    
                    $rankClass = "";
                    if ($rank == 1) $rankClass = "rank-1";
                    elseif ($rank == 2) $rankClass = "rank-2";
                    elseif ($rank == 3) $rankClass = "rank-3";
                ?>
                <tr>
                    <td class="<?= $rankClass ?>">#<?= $rank ?></td>
                    <td><strong><?= htmlspecialchars($player['username']) ?></strong></td>
                    <td><span style="color: var(--accent-color); font-weight: bold;"><?= $player['mmr'] ?> ELO</span></td>
                    <td><?= $player['wins'] ?></td>
                    <td><?= $player['losses'] ?></td>
                    <td class="winrate"><?= $wr ?>%</td>
                </tr>
                <?php 
                    $rank++; 
                endforeach; 
                if (empty($players)): 
                ?>
                <tr>
                    <td colspan="6" style="text-align: center; color: #949ba4;">Aucun joueur enregistré pour le moment.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>