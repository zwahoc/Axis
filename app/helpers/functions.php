<?php
function render(string $view, array $data = []): void {
    extract($data);
    include __DIR__ . "/../../pages/{$view}.php";
}

