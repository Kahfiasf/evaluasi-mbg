<?php
// Data evaluasi hanya bisa dilihat oleh admin (tidak bisa ditambah / diubah).
require __DIR__ . '/../includes/helpers.php';
require_role('admin');
redirect('admin/data.php');
