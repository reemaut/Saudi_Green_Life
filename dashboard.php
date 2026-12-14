<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: signin.php'); exit; }
require 'db.php';
$id = $_SESSION['user_id'];
$stmt = $conn->prepare('SELECT COUNT(*) FROM surveys WHERE user_id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->bind_result($total);
$stmt->fetch();
$stmt->close();
$stmt = $conn->prepare('SELECT AVG(rating) FROM ratings WHERE user_id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->bind_result($average);
$stmt->fetch();
$stmt->close();

// Get this user's individual ratings from MySQL for the interactive chart.
// Each bar represents one submitted rating, so higher scores produce taller bars.
$ratingLabels = [];
$ratingScores = [];
$chartStmt = $conn->prepare(
    'SELECT rating, created_at FROM ratings WHERE user_id = ? ORDER BY created_at ASC, id ASC'
);
$chartStmt->bind_param('i', $id);
$chartStmt->execute();
$chartStmt->bind_result($ratingValue, $ratingDate);
while ($chartStmt->fetch()) {
    $ratingLabels[] = date('M j, Y', strtotime($ratingDate));
    $ratingScores[] = (int)$ratingValue;
}
$chartStmt->close();

$stmt = $conn->prepare(
    'SELECT topics, practices, feedback, created_at
     FROM surveys
     WHERE user_id = ?
     ORDER BY created_at DESC, id DESC
     LIMIT 1'
);

$stmt->bind_param('i', $id);
$stmt->execute();

$stmt->bind_result(
    $latestTopics,
    $latestPractices,
    $latestFeedback,
    $latestDate
);
$hasLatestSurvey = $stmt->fetch();
$stmt->close();

// Combine registration interests and the latest survey answers for personalized recommendations.
$stmt = $conn->prepare('SELECT interests FROM users WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->bind_result($userInterests);
$stmt->fetch();
$stmt->close();

$allAnswers = strtolower(
    ($userInterests ?? '') . ',' .
    ($hasLatestSurvey ? ($latestTopics ?? '') : '') . ',' .
    ($hasLatestSurvey ? ($latestPractices ?? '') : '')
);

$recommendations = [
    'recycling' => ['Separate plastic, paper, and glass before recycling.', 'Reuse shopping bags instead of using plastic bags.', 'Use reusable bottles and containers.'],
    'water' => ['Turn off the tap while brushing your teeth.', 'Fix water leaks at home.', 'Use water carefully when washing.'],
    'energy' => ['Turn off lights when leaving a room.', 'Use energy-efficient light bulbs.', 'Unplug electrical devices when not in use.'],
    'renewable-energy' => ['Use solar energy when possible.', 'Support clean and renewable energy sources.', 'Choose renewable energy whenever available.'],
    'wildlife' => ['Protect natural habitats.', 'Avoid disturbing wild animals.', 'Support wildlife conservation projects.'],
    'planting' => ['Plant native trees and plants.', 'Take care of green spaces.', 'Choose plants that require less water.'],
    'reusable-items' => ['Use reusable shopping bags.', 'Avoid single-use plastics.', 'Reuse containers whenever possible.']
];
$categoryNames = [
    'recycling' => 'Recycling', 'water' => 'Water Conservation', 'energy' => 'Energy Saving',
    'renewable-energy' => 'Renewable Energy', 'wildlife' => 'Wildlife Protection',
    'planting' => 'Planting and Green Spaces', 'reusable-items' => 'Reusable Items'
];
$matchingWords = [
    'recycling' => ['recycling'],
    'water' => ['water', 'water-conservation', 'save-water'],
    'energy' => ['energy', 'energy-saving', 'save-energy'],
    'renewable-energy' => ['renewable-energy'],
    'wildlife' => ['wildlife', 'wildlife-protection'],
    'planting' => ['planting', 'plants', 'trees', 'green-spaces'],
    'reusable-items' => ['reusable-items', 'reusable', 'reuse']
];
$matchedRecommendations = [];
foreach ($matchingWords as $category => $words) {
    foreach ($words as $word) {
        if (strpos($allAnswers, $word) !== false) {
            $matchedRecommendations[$category] = $recommendations[$category];
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | Saudi Green Life</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <header>
        <div class="logos">
            <a href="https://imamu.edu.sa/">
                <img class="university-logo" src="images/imam-university.png"
                    alt="Imam Mohammad Ibn Saud Islamic University">
            </a>
            <a href="https://www.greeninitiatives.gov.sa/">
                <img class="initiative-logo" src="images/saudi-green-initiative.png"
                    alt="Saudi Green Initiative">
            </a>
            <a href="https://ncvc.gov.sa/en/Pages/default.aspx">
                <img class="environment-logo" src="images/ncvc.png"
                    alt="National Center for Vegetation Development and Combating Desertification">
            </a>
        </div>
        <div class="banner">
            <h1>Saudi Green Life</h1>
        </div>
    </header>
    <nav aria-label="Main navigation">
    <a href="index.html">Home</a>
    <a href="sustainable.html">Sustainable Life</a>
    <a href="survey.php">Survey</a>
    <a href="feedback.php">Feedback &amp; Rating</a>
    <a href="dashboard.php">Dashboard</a>
    <a href="recommendation.php">Recommendations</a>
    <a href="about-us.html">About Us</a>
    <a class="account-link" href="logout.php">Sign out</a>
</nav>
<main>
<h2>My Dashboard</h2>
<h3>User Statistics</h3>
<p>Name: <?= htmlspecialchars($_SESSION['name']) ?></p>
<p>Total surveys: <?= (int)$total ?></p>

<p>Average rating: <?= $average === null ? 'No ratings yet' : number_format($average, 2) ?></p>

<h3>Interactive Feedback Chart</h3>
<p>This chart shows each rating you submitted. Higher ratings appear as taller bars. Hover over a bar to see the rating score.</p>
<div style="max-width: 760px; margin: 20px auto; padding: 18px; background: #fff; border: 1px solid #d8ded8; border-radius: 12px;">
    <canvas id="ratingsChart" aria-label="Your rating distribution chart" role="img"></canvas>
    <p id="chartEmpty" style="display:none; text-align:center;">You have not submitted any ratings yet. Your chart will update after you submit feedback.</p>
</div>
<script>
const ratingLabels = <?= json_encode($ratingLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const ratingScores = <?= json_encode($ratingScores, JSON_NUMERIC_CHECK) ?>;
if (ratingScores.length === 0) {
    document.getElementById('ratingsChart').style.display = 'none';
    document.getElementById('chartEmpty').style.display = 'block';
} else if (window.Chart) {
    new Chart(document.getElementById('ratingsChart'), {
        type: 'bar',
        data: {
            labels: ratingLabels,
            datasets: [{
                label: 'Your rating (out of 5)',
                data: ratingScores,
                backgroundColor: ratingScores.map(score => score >= 4 ? '#356b50' : score >= 3 ? '#82a991' : '#d4a017'),
                borderColor: '#28583f',
                borderWidth: 1,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: true },
                tooltip: { enabled: true }
            },
            scales: {
                y: { beginAtZero: true, min: 0, max: 5, ticks: { stepSize: 1 }, title: { display: true, text: 'Rating score (out of 5)' } },
                x: { title: { display: true, text: 'Date submitted' } }
            }
        }
    });
} else {
    document.getElementById('chartEmpty').textContent = 'The chart library could not load. Check your internet connection and refresh the page.';
    document.getElementById('chartEmpty').style.display = 'block';
    document.getElementById('ratingsChart').style.display = 'none';
}
</script>

<h3>Latest Survey</h3>

<?php if ($hasLatestSurvey): ?>

    <p><strong>Topics:</strong>
        <?= htmlspecialchars($latestTopics) ?>
    </p>

    <p><strong>Sustainable Practices:</strong>
        <?= htmlspecialchars($latestPractices) ?>
    </p>

    <p><strong>Feedback:</strong>
        <?= htmlspecialchars($latestFeedback) ?>
    </p>

    <p><strong>Submitted At:</strong>
        <?= htmlspecialchars($latestDate) ?>
    </p>

<?php else: ?>

    <p>You have not submitted a survey yet.</p>

<?php endif; ?>

<h3>My Personalized Recommendations</h3>
<p>These recommendations are based on your registration interests and latest survey answers.</p>
<?php if (!empty($matchedRecommendations)): ?>
    <?php foreach ($matchedRecommendations as $category => $tips): ?>
        <section class="recommendation-card">
            <h4><?= htmlspecialchars($categoryNames[$category]) ?></h4>
            <?php foreach ($tips as $tip): ?>
                <p><?= htmlspecialchars($tip) ?></p>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
<?php else: ?>
    <p>No matching recommendations found yet. Update your interests or submit a survey to receive personalized tips.</p>
<?php endif; ?>

<p><a href="survey.php">Survey</a> | <a href="recommendation.php">Recommendations</a> | <a href="logout.php">Sign out</a></p>

</main>
    <footer>
        <p><strong>Contact and useful links</strong></p>
        <p>University contact:
            <a href="mailto:info@imamu.edu.sa">info@imamu.edu.sa</a>
        </p>
        <p>
            <a href="https://x.com/IMSIU_edu_sa">University on X</a> |
            <a href="https://www.instagram.com/imamu_edu_sa/">University on Instagram</a> |
            <a href="https://www.instagram.com/ncvcksa/">NCVC on Instagram</a>
        </p>
        <p>&copy; 2026 Saudi Green Life. Student awareness project.</p>
        <p class="photo-credit">Background photo:
            <a href="https://unsplash.com/photos/K-NlaXICAbc">Jeremiah Del Mar / Unsplash</a>
        </p>
    </footer>
</body></html>