<?php 
$pageTitle = 'Lista ogłoszeń';
$rootPath = '../'; 
require $rootPath . 'templates/header.php'; 

// --- 1. PARAMETRY WEJŚCIOWE ---
$cat_filter = isset($_GET['cat_id']) && $_GET['cat_id'] !== '' ? intval($_GET['cat_id']) : null;
$search     = isset($_GET['search']) ? trim($_GET['search']) : "";
$sort       = isset($_GET['sort']) ? $_GET['sort'] : "newest"; // Domyślnie najnowsze
$page       = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page   = 5;
$offset     = ($page - 1) * $per_page;

// --- 2. LOGIKA SORTOWANIA ---
// Mapowanie wyboru użytkownika na kod SQL (Zabezpieczenie przed SQL Injection)
switch ($sort) {
    case 'cheapest':
        $order_sql = "ogloszenia.cena ASC";
        break;
    case 'expensive':
        $order_sql = "ogloszenia.cena DESC";
        break;
    case 'oldest':
        $order_sql = "ogloszenia.data_dodania ASC";
        break;
    default: // 'newest' i wszystko inne
        $order_sql = "ogloszenia.data_dodania DESC";
        $sort = "newest"; // Ustawiamy na poprawną wartość w razie błędu
        break;
}

// --- 3. BUDOWANIE WARUNKÓW "WHERE" ---
$where_clauses = [];
$params = [];
$types = "";

if ($cat_filter) {
    $where_clauses[] = "ogloszenia.category_id = ?";
    $params[] = $cat_filter;
    $types .= "i";
}

if ($search) {
    $where_clauses[] = "(ogloszenia.tytul LIKE ? OR ogloszenia.tresc LIKE ?)";
    $search_param = "%" . $search . "%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

$sql_where = "";
if (!empty($where_clauses)) {
    $sql_where = " WHERE " . implode(" AND ", $where_clauses);
}

// --- 4. ZAPYTANIE LICZĄCE ---
$count_sql = "SELECT COUNT(*) FROM ogloszenia" . $sql_where;
$stmt_count = $conn->prepare($count_sql);
if (!empty($params)) {
    $stmt_count->bind_param($types, ...$params);
}
$stmt_count->execute();
$stmt_count->bind_result($total_records);
$stmt_count->fetch();
$stmt_count->close();

$total_pages = ceil($total_records / $per_page);

// --- 5. ZAPYTANIE GŁÓWNE ---
// POPRAWKA: Używamy dynamicznej zmiennej $order_sql
$sql = "SELECT ogloszenia.id, ogloszenia.tytul, ogloszenia.tresc, ogloszenia.data_dodania,
        ogloszenia.zdjecie, ogloszenia.cena, uzytkownicy.login, categories.name AS category_name
        FROM ogloszenia
        JOIN uzytkownicy ON ogloszenia.id_uzytkownika = uzytkownicy.id
        LEFT JOIN categories ON ogloszenia.category_id = categories.id"
        . $sql_where . 
        " ORDER BY " . $order_sql . " LIMIT ?, ?";

$params[] = $offset;
$params[] = $per_page;
$types .= "ii";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// --- 6. POBRANIE KATEGORII ---
$cats_result = $conn->query("SELECT * FROM categories ORDER BY name ASC");
?>

<h2>Lista ogłoszeń</h2>

<div class="category-nav">
    <?php
    // Funkcja pomocnicza do generowania linków (utrzymuje sortowanie i szukanie przy zmianie kategorii)
    function build_url($cat, $srch, $srt) {
        $p = [];
        if ($cat) $p['cat_id'] = $cat;
        if ($srch) $p['search'] = $srch;
        if ($srt) $p['sort'] = $srt;
        return "lista.php?" . http_build_query($p);
    }
    ?>

    <a href="<?php echo build_url(null, $search, $sort); ?>" 
       class="category-link <?php echo ($cat_filter === null) ? 'active' : ''; ?>">
        Wszystkie
    </a>

    <?php
    if ($cats_result->num_rows > 0) {
        while ($cat = $cats_result->fetch_assoc()) {
            $is_active = ($cat_filter === intval($cat['id'])) ? 'active' : '';
            echo '<a href="' . build_url($cat['id'], $search, $sort) . '" class="category-link ' . $is_active . '">';
            echo htmlspecialchars($cat['name']);
            echo '</a>';
        }
    }
    ?>
</div>

<div class="search-container">
    <form method="GET" action="lista.php" class="search-form">
        <?php if ($cat_filter): ?><input type="hidden" name="cat_id" value="<?php echo $cat_filter; ?>"><?php endif; ?>
        <?php if ($sort): ?><input type="hidden" name="sort" value="<?php echo $sort; ?>"><?php endif; ?>
        
        <input type="text" name="search" class="form-control" placeholder="Czego szukasz?" value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit" class="form-button">Szukaj</button>
    </form>
</div>

<div class="toolbar">
    <div class="results-count">
        Znaleziono ogłoszeń: <strong><?php echo $total_records; ?></strong>
    </div>

    <form method="GET" class="sort-form">
        <?php if ($cat_filter): ?><input type="hidden" name="cat_id" value="<?php echo $cat_filter; ?>"><?php endif; ?>
        <?php if ($search): ?><input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>"><?php endif; ?>

        <label for="sort">Sortuj:</label>
        <select name="sort" id="sort" onchange="this.form.submit()">
            <option value="newest" <?php if($sort == 'newest') echo 'selected'; ?>>Najnowsze</option>
            <option value="oldest" <?php if($sort == 'oldest') echo 'selected'; ?>>Najstarsze</option>
            <option value="cheapest" <?php if($sort == 'cheapest') echo 'selected'; ?>>Cena: od najniższej</option>
            <option value="expensive" <?php if($sort == 'expensive') echo 'selected'; ?>>Cena: od najwyższej</option>
        </select>
    </form>
</div>

<?php
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $skrocona_tresc = mb_substr(htmlspecialchars($row['tresc']), 0, 100);
        if (mb_strlen(htmlspecialchars($row['tresc'])) > 100) {
            $skrocona_tresc .= "...";
        }
        
        $cena_wyswietl = ($row['cena'] === null || $row['cena'] === "") 
            ? "—" 
            : number_format($row['cena'], 2) . " zł";
        ?>
        
        <div class="announcement-box">
            <?php if (!empty($row['zdjecie'])): ?>
                <img src="<?php echo $rootPath . "uploads/" . htmlspecialchars($row['zdjecie']); ?>" alt="<?php echo htmlspecialchars($row['tytul']); ?>">
            <?php else: ?>
                <img src="<?php echo $rootPath; ?>css/placeholder.png" alt="Brak zdjęcia" style="background-color: #eee;">
            <?php endif; ?>
            
            <div class="announcement-content">
                <h3><a href="szczegoly.php?id=<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['tytul']); ?></a></h3>
                
                <small>
                    Kategoria: <strong><?php echo htmlspecialchars($row['category_name'] ?? 'Inne'); ?></strong><br>
                    Dodane przez: <?php echo htmlspecialchars($row['login']); ?> | <?php echo $row['data_dodania']; ?>
                </small>
                
                <p><?php echo nl2br($skrocona_tresc); ?></p>
                
                <div class="announcement-price">
                    <?php echo $cena_wyswietl; ?>
                </div>
            </div>
        </div>
    <?php
    } 
} else {
    echo "<p style='text-align:center; font-size:1.2em; color:#666;'>Brak ogłoszeń spełniających kryteria.</p>";
}
?>

<?php if ($total_pages > 1): ?>
<div class="pagination">
    <?php 
    // Funkcja do paginacji musi teraz uwzględniać też parametr 'sort'
    function build_page_link($target_page, $cat, $srch, $srt) {
        $params = ['page' => $target_page];
        if ($cat) $params['cat_id'] = $cat;
        if ($srch) $params['search'] = $srch;
        if ($srt) $params['sort'] = $srt;
        return "lista.php?" . http_build_query($params);
    }

    if ($page > 1) {
        echo '<a href="' . build_page_link($page - 1, $cat_filter, $search, $sort) . '" class="page-link">«</a>';
    }

    for ($i = 1; $i <= $total_pages; $i++) {
        $active_class = ($i == $page) ? 'active' : '';
        echo '<a href="' . build_page_link($i, $cat_filter, $search, $sort) . '" class="page-link ' . $active_class . '">' . $i . '</a>';
    }

    if ($page < $total_pages) {
        echo '<a href="' . build_page_link($page + 1, $cat_filter, $search, $sort) . '" class="page-link">»</a>';
    }
    ?>
</div>
<?php endif; ?>

<?php 
require $rootPath . 'templates/footer.php'; 
?>