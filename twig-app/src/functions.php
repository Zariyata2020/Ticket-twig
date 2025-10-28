<?php
// Helper functions for Twig app
function data_file_path(): string {
    return __DIR__ . '/../data/tickets.json';
}

function load_tickets(): array {
    $path = data_file_path();
    if (!file_exists($path)) return [];
    $json = @file_get_contents($path);
    $arr = @json_decode($json, true);
    return is_array($arr) ? $arr : [];
}

function save_tickets(array $tickets): bool {
    $path = data_file_path();
    $dir = dirname($path);
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    return (bool)@file_put_contents($path, json_encode($tickets, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}
