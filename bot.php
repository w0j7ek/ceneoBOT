<?php
include('simple_html_dom.php');

$host = "localhost";
$user = "ceneo";
$password = "pwd";
$database = "ceneo_prices";

$webhookUrl = 'XXX';

$conn = new mysqli($host, $user, $password, $database);
if ($conn->connect_error) {
    die("Błąd połączenia z bazą: " . $conn->connect_error);
}

$db_result = $conn->query("SELECT id, ceneo_link, price_threshold FROM products");
if ($db_result->num_rows === 0) {
    echo "Brak produktów w bazie.\n";
    exit;
}

while ($row = $db_result->fetch_assoc()) {
    $productUrl = $row['ceneo_link'];
    $targetPrice = $row['price_threshold'];

    echo "Sprawdzam produkt: {$productUrl} (próg: {$targetPrice} zł)\n";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $productUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/115.0.0.0 Safari/537.36');
    $htmlStr = curl_exec($ch);
    curl_close($ch);

    $html = str_get_html($htmlStr);

    $minPrice = null;
    foreach ($html->find('div') as $div) {
        if (isset($div->attr['data-productminprice'])) {
            $minPrice = floatval($div->attr['data-productminprice']);
            break;
        }
    }

    $stmt = $conn->prepare("UPDATE products SET min_price = ? WHERE id = ?");
    $stmt->bind_param("di", $minPrice, $row['id']);
    $stmt->execute();
    $stmt->close();

    if ($minPrice !== null) {
        echo "Najniższa cena: {$minPrice} zł\n";
        if ($minPrice <= $targetPrice) {
            $discord_data = [
                'content' => "Cena produktu na Ceneo wynosi {$minPrice} zł (próg: {$targetPrice} zł)\n{$productUrl}"
            ];

            $ch = curl_init($webhookUrl);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($discord_data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $discord_result = curl_exec($ch);
            curl_close($ch);

            echo "Powiadomienie na Discord zostało wysłane!\n";
        } else {
            echo "Cena produktu jest wyższa niż cena docelowa.\n";
        }
    } else {
        echo "Nie znaleziono atrybutu data-productminprice.\n";
    }
    echo str_repeat("-", 40) . "\n";
}

$conn->close();
?>