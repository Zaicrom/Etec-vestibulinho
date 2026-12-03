<?php
require_once __DIR__ . '/includes/funcoes.php';

unset($_SESSION['usuario']);
session_regenerate_id(true);
flash('ok', 'Você saiu da sua conta.');
redirecionar('index.php');
