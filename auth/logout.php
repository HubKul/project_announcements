<?php
session_start();
session_unset();
session_destroy();

// POPRAWKA: Przekierowanie na stronę główną, nie na logowanie
header("Location: ../index.php");
exit;
