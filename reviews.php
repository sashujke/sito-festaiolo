<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function respond(array $payload, int $status): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(['error' => 'Metodo non consentito'], 405);
}

$contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($contentLength > 16 * 1024) {
    respond(['error' => 'Richiesta troppo grande'], 413);
}

$rawInput = file_get_contents('php://input');
if ($rawInput === false || $rawInput === '') {
    respond(['error' => 'Richiesta non valida'], 400);
}

try {
    $input = json_decode($rawInput, true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    respond(['error' => 'JSON non valido'], 400);
}

if (!is_array($input)) {
    respond(['error' => 'Richiesta non valida'], 400);
}

$name = $input['name'] ?? null;
$text = $input['text'] ?? null;
$rating = $input['rating'] ?? null;
$area = $input['area'] ?? null;

if (
    !is_string($name)
    || !is_string($text)
    || (!is_int($rating) && !(is_string($rating) && ctype_digit($rating)))
    || !is_string($area)
) {
    respond(['error' => 'Compila correttamente tutti i campi'], 422);
}

$name = trim($name);
$text = trim($text);
$rating = (int)$rating;

if (
    $name === ''
    || mb_strlen($name) > 80
    || $text === ''
    || mb_strlen($text) > 1000
    || $rating < 1
    || $rating > 5
    || !in_array($area, ['casa', 'rental'], true)
) {
    respond(['error' => 'Compila correttamente tutti i campi'], 422);
}

$file = __DIR__ . '/data/recensioni-pending.json';
$handle = fopen($file, 'c+');
if ($handle === false || !flock($handle, LOCK_EX)) {
    if (is_resource($handle)) {
        fclose($handle);
    }
    respond(['error' => 'Impossibile salvare la recensione'], 500);
}

try {
    $contents = stream_get_contents($handle);
    $reviews = $contents === '' ? [] : json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($reviews)) {
        throw new RuntimeException('Archivio recensioni non valido');
    }

    $reviews[] = [
        'nome' => $name,
        'testo' => $text,
        'stelle' => $rating,
        'area' => $area,
        'data' => date('Y-m-d'),
        'fonte' => 'sito',
    ];

    $encoded = json_encode(
        $reviews,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
    );
    if (ftruncate($handle, 0) === false || rewind($handle) === false) {
        throw new RuntimeException('Impossibile preparare il file');
    }
    if (fwrite($handle, $encoded . PHP_EOL) === false || fflush($handle) === false) {
        throw new RuntimeException('Impossibile scrivere il file');
    }
} catch (JsonException|RuntimeException) {
    flock($handle, LOCK_UN);
    fclose($handle);
    respond(['error' => 'Impossibile salvare la recensione'], 500);
}

flock($handle, LOCK_UN);
fclose($handle);

echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
