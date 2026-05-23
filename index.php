<?php 
$pageTitle = 'Strona Główna';
$rootPath = ''; // Jesteśmy w głównym katalogu
require 'templates/header.php'; // Dołączamy nagłówek

// --- LOGIKA POBIERANIA NAJNOWSZYCH ---
$sql = "SELECT ogloszenia.id, ogloszenia.tytul, ogloszenia.tresc, ogloszenia.data_dodania,
        ogloszenia.zdjecie, ogloszenia.cena, uzytkownicy.login 
        FROM ogloszenia
        JOIN uzytkownicy ON ogloszenia.id_uzytkownika = uzytkownicy.id
        ORDER BY ogloszenia.data_dodania DESC
        LIMIT 3"; // Pobieramy tylko 3 najnowsze

$result = $conn->query($sql);
// --- KONIEC LOGIKI ---
?>

<div style="padding: 20px; text-align: center; background: #f9f9f9; border-radius: 8px; margin-bottom: 30px;">
    <h2>Witaj w systemie ogłoszeń!</h2>
    <?php if (isset($_SESSION["user_id"])): ?>
        <p>Jesteś zalogowany. Cieszymy się, że wróciłeś.</p>
        <a href="ads/dodaj.php" class="form-button" style="width: auto; display: inline-block;">Dodaj nowe ogłoszenie</a>
    <?php else: ?>
        <p>Przeglądaj ogłoszenia lub załóż konto, aby dodać własne.</p>
        <a href="auth/login.php" class="form-button" style="width: auto; display: inline-block;">Zaloguj się</a>
    <?php endif; ?>
</div>


<h2>Najnowsze ogłoszenia</h2>

<?php
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // Skopiowaliśmy tę samą logikę i HTML z 'lista.php' dla spójności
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
                <img src="<?php echo $rootPath; ?>uploads/<?php echo htmlspecialchars($row['zdjecie']); ?>" alt="<?php echo htmlspecialchars($row['tytul']); ?>">
            <?php else: ?>
                <img src="<?php echo $rootPath; ?>css/placeholder.png" alt="Brak zdjęcia" style="background-color: #eee;">
            <?php endif; ?>
            
            <div class="announcement-content">
                <h3><a href="ads/szczegoly.php?id=<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['tytul']); ?></a></h3>
                <small>Dodane przez: <?php echo htmlspecialchars($row['login']); ?> | <?php echo $row['data_dodania']; ?></small>
                
                <p><?php echo nl2br($skrocona_tresc); ?></p>
                
                <div class="announcement-price">
                    <?php echo $cena_wyswietl; ?>
                </div>
            </div>
            
        </div>
        
    <?php
    } // Koniec while
} else {
    echo "<p>Brak ogłoszeń w systemie.</p>";
}
?>

<?php 
require 'templates/footer.php'; // Dołączamy stopkę
?>
