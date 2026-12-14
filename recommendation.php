<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: signin.php');
    exit;
}
require 'db.php';
$user_id = $_SESSION['user_id'];

// Get registration interests.
$stmt = $conn->prepare('SELECT interests FROM users WHERE id = ?');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$stmt->bind_result($interests);
$stmt->fetch();
$stmt->close();

// Also use the latest survey topics and practices, if available.
$stmt = $conn->prepare('SELECT topics, practices FROM surveys WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 1');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$stmt->bind_result($latestTopics, $latestPractices);
$hasSurvey = $stmt->fetch();
$stmt->close();

$allAnswers = strtolower(($interests ?? '') . ',' . ($hasSurvey ? ($latestTopics ?? '') : '') . ',' . ($hasSurvey ? ($latestPractices ?? '') : ''));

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
    <title>Personalized Recommendations | Saudi Green Life</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <div class="logos">
        <a href="https://imamu.edu.sa/"><img class="university-logo" src="images/imam-university.png" alt="Imam Mohammad Ibn Saud Islamic University"></a>
        <a href="https://www.greeninitiatives.gov.sa/"><img class="initiative-logo" src="images/saudi-green-initiative.png" alt="Saudi Green Initiative"></a>
        <a href="https://ncvc.gov.sa/en/Pages/default.aspx"><img class="environment-logo" src="images/ncvc.png" alt="National Center for Vegetation Development and Combating Desertification"></a>
    </div>
    <div class="banner"><h1>Saudi Green Life</h1></div>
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
    <h2>Personalized Recommendations</h2>
    <p>These recommendations are based on your selected interests and latest survey answers to help you live a more sustainable life.</p>
    <?php if (!empty($matchedRecommendations)): ?>
        <?php foreach ($matchedRecommendations as $category => $tips): ?>
            <section class="recommendation-card">
                <h3><?= htmlspecialchars($categoryNames[$category]) ?></h3>
                <?php foreach ($tips as $tip): ?>
                    <p><?= htmlspecialchars($tip) ?></p>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    <?php else: ?>
        <p>No matching recommendations found yet. Select environmental interests during registration or submit a survey to receive personalized tips.</p>
    <?php endif; ?>
</main>
<footer>
    <p><strong>Contact and useful links</strong></p>
    <p>University contact: <a href="mailto:info@imamu.edu.sa">info@imamu.edu.sa</a></p>
    <p><a href="https://x.com/IMSIU_edu_sa">University on X</a> | <a href="https://www.instagram.com/imamu_edu_sa/">University on Instagram</a> | <a href="https://www.instagram.com/ncvcksa/">NCVC on Instagram</a></p>
    <p>&copy; 2026 Saudi Green Life. Student awareness project.</p>
    <p class="photo-credit">Background photo: <a href="https://unsplash.com/photos/K-NlaXICAbc">Jeremiah Del Mar / Unsplash</a></p>
</footer>
</body>
</html>
