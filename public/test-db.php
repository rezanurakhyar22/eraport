<?php
$content = file_get_contents('C:\xampp\htdocs\eraportmhs\app\Http\Controllers\NilaiController.php');
$pos = strpos($content, 'function applySiswaAktifFilter');
if ($pos !== false) {
    echo substr($content, $pos, 800);
} else {
    echo "applySiswaAktifFilter not found";
}
