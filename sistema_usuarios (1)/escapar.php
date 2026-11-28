<?php
// Escapa un valor antes de mostrarlo en HTML (evita XSS).
function escapar(string $valor): string
{
    return htmlspecialchars(
        $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}
