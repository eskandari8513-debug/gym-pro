
<?php
$jsPath = "assets/js/main.js";

if (file_exists("../assets/js/main.js")) {
    $jsPath = "../assets/js/main.js";
}
?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= htmlspecialchars($jsPath, ENT_QUOTES, 'UTF-8') ?>"></script>

</body>
</html>
