<?php 
$pageTitle = 'Moje ogłoszenia';
$rootPath = '../';
require $rootPath . 'templates/header.php';

// --- LOGIKA STRONY ---
if (!isset($_SESSION['user_id'])) {
    header("Location: " . $rootPath . "auth/login.php");
    exit;
}
$user_id = (int)$_SESSION['user_id'];

$search = isset($_GET['search']) ? trim($_GET['search']) : "";
$search_sql = ($search !== "") ? "%" . $search . "%" : "%";

$per_page = 5;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $per_page;

// Liczenie wszystkich
$count_sql = "SELECT COUNT(*) FROM ogloszenia 
              WHERE id_uzytkownika = ? AND tytul LIKE ?";
// ( ... reszta logiki paginacji bez zmian ... )
$stmt_count = $conn->prepare($count_sql);
$stmt_count->bind_param("is", $user_id, $search_sql);
$stmt_count->execute();
$stmt_count->bind_result($total);
$stmt_count->fetch();
$stmt_count->close();
$total_pages = ceil($total / $per_page);


// POPRAWKA: JOIN na categories i pobranie categories.name
$sql = "SELECT ogloszenia.id, ogloszenia.tytul, ogloszenia.cena, 
        ogloszenia.data_dodania, ogloszenia.zdjecie, categories.name AS category_name
        FROM ogloszenia 
        LEFT JOIN categories ON ogloszenia.category_id = categories.id
        WHERE ogloszenia.id_uzytkownika = ? AND ogloszenia.tytul LIKE ?
        ORDER BY ogloszenia.data_dodania DESC 
        LIMIT ?, ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("isii", $user_id, $search_sql, $offset, $per_page);
$stmt->execute();
$result = $stmt->get_result();
// --- KONIEC LOGIKI ---
?>

<h2>Moje ogłoszenia</h2>

<form method="GET" action="my_announcements.php" class="form-inline" style="max-width: none; margin: 0 0 20px 0; display: flex;">
    <input type="text" name="search" placeholder="Szukaj po tytule..." class="form-control" style="flex-grow: 1; margin-bottom: 0;" value="<?php echo htmlspecialchars($search); ?>">
    <button type="submit" class="form-button" style="width: auto; margin-left: 10px;">Szukaj</button>
</form>

<?php if ($result->num_rows === 0): ?>
    <p>Brak ogłoszeń spełniających kryteria.</p>
<?php else: ?>
<table>
    <thead>
        <tr>
            <th>Zdjęcie</th>
            <th>Tytuł</th>
            <th>Kategoria</th> 
            <th>Cena</th>
            <th>Data dodania</th>
            <th>Akcje</th>
        </tr>
    </thead>
    <tbody>
    <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td>
                <?php if (!empty($row['zdjecie'])): ?>
                    <img src="<?php echo $rootPath; ?>uploads/<?php echo htmlspecialchars($row['zdjecie']); ?>" alt="<?php echo htmlspecialchars($row['tytul']); ?>">
                <?php else: ?>
                    <i>Brak</i>
                <?php endif; ?>
            </td>
            <td><?php echo htmlspecialchars($row['tytul']); ?></td>
            <td><?php echo htmlspecialchars($row['category_name'] ?? 'Brak'); ?></td>
            <td>
                <?php 
                    echo ($row['cena'] === null || $row['cena'] === "") 
                        ? "—" 
                        : number_format($row['cena'], 2) . " zł";
                ?>
            </td>
            <td><?php echo $row['data_dodania']; ?></td>
            <td>
                <a href="szczegoly.php?id=<?php echo $row['id']; ?>">Szczegóły</a> |
                <a href="edit.php?id=<?php echo $row['id']; ?>">Edytuj</a> |
                <a href="delete.php?id=<?php echo $row['id']; ?>" onclick="return confirm('Na pewno usunąć to ogłoszenie?');">Usuń</a>
            </td>
        </tr>
    <?php endwhile; ?>
    </tbody>
</table>
<?php endif; ?>

<br>

<div>
    <?php if ($page > 1): ?>
        <a href="?page=<?php echo ($page - 1); ?>&search=<?php echo urlencode($search); ?>">« Poprzednia</a>
    <?php endif; ?>

    &nbsp; Strona <?php echo $page; ?> z <?php echo $total_pages; ?> &nbsp;

    <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo ($page + 1); ?>&search=<?php echo urlencode($search); ?>">Następna »</a>
    <?php endif; ?>
</div>

<?php 
require $rootPath . 'templates/footer.php'; 
?>