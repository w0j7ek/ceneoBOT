<?php
$host = "localhost";
$user = "ceneo";
$password = "pwd";
$database = "ceneo_prices";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Błąd połączenia: " . $conn->connect_error);
}


if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        echo "<div style='color:green'>Usunięto produkt ID {$delete_id}!</div>";
    } else {
        echo "<div style='color:red'>Błąd przy usuwaniu: " . $stmt->error . "</div>";
    }
    $stmt->close();
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_threshold'])) {
    $edit_id = intval($_POST['edit_id']);
    $new_threshold = trim($_POST['new_threshold']);

    if (is_numeric($new_threshold) && $edit_id > 0) {
        $stmt = $conn->prepare("UPDATE products SET price_threshold = ? WHERE id = ?");
        $stmt->bind_param("di", $new_threshold, $edit_id);

        if ($stmt->execute()) {
            echo "<div style='color:green'>Zmieniono próg cenowy dla produktu ID {$edit_id}!</div>";
        } else {
            echo "<div style='color:red'>Błąd przy edycji: " . $stmt->error . "</div>";
        }
        $stmt->close();
    } else {
        echo "<div style='color:red'>Wprowadź poprawny próg cenowy!</div>";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $link = trim($_POST['link']);
    $cena = trim($_POST['cena']);

    if (filter_var($link, FILTER_VALIDATE_URL) && is_numeric($cena)) {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE ceneo_link = ?");
        $stmt->bind_param("s", $link);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        if ($count > 0) {
            echo "<div style='color:red'>Ten link już istnieje w bazie!</div>";
        } else {
            $stmt = $conn->prepare("INSERT INTO products (ceneo_link, price_threshold) VALUES (?, ?)");
            $stmt->bind_param("sd", $link, $cena);

            if ($stmt->execute()) {
                echo "<div style='color:green'>Dodano!</div>";
            } else {
                echo "<div style='color:red'>Błąd przy dodawaniu: " . $stmt->error . "</div>";
            }
            $stmt->close();
        }
    } else {
        echo "<div style='color:red'>Wprowadź poprawny link i liczbę!</div>";
    }
}

$products = [];
$result = $conn->query("SELECT id, ceneo_link, price_threshold, min_price FROM products ORDER BY id ASC");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CeneoBot</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <form method="POST">
        <input type="text" name="link" placeholder="Ceneo link" required><br>
        <input type="text" name="cena" placeholder="Próg cenowy" required><br>
        <button type="submit" name="add">Dodaj produkt</button>
    </form>

    <h2>Lista dodanych produktów</h2>
    <?php if (count($products) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Link</th>
                    <th>Próg cenowy</th>
                    <th>Najniższa cena</th>
                    <th>Akcje</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($p['id']); ?></td>
                        <td><a href="<?php echo htmlspecialchars($p['ceneo_link']); ?>"
                                target="_blank"><?php echo htmlspecialchars($p['ceneo_link']); ?></a></td>
                        <td>
                            <?php echo number_format($p['price_threshold'], 2, ',', ' '); ?> zł
                            <form method="POST" class="table-edit-form">
                                <input type="hidden" name="edit_id" value="<?php echo $p['id']; ?>">
                                <input type="text" name="new_threshold" value="<?php echo $p['price_threshold']; ?>"
                                    style="width:70px;">
                                <button type="submit" name="edit_threshold">Zmień</button>
                            </form>
                        </td>
                        <td>
                            <?php
                            echo $p['min_price'] !== null ? number_format($p['min_price'], 2, ',', ' ') . ' zł' : '-';
                            ?>
                        </td>
                        <td>
                            <a href="index.php?delete_id=<?php echo $p['id']; ?>"
                                onclick="return confirm('Czy na pewno chcesz usunąć ten produkt?');">Usuń</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>Brak dodanych produktów.</p>
    <?php endif; ?>
</body>

</html>