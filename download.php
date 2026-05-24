<?php
// =============================================================
//  Proxy de téléchargement d'image (pour les URLs DALL-E)
//  Évite les problèmes CORS lors du téléchargement direct
// =============================================================

$url = $_GET['url'] ?? '';
$filename = $_GET['name'] ?? 'image-generated.png';

if (empty($url)) {
    http_response_code(400);
    echo 'URL manquante.';
    exit();
}

// Sécurité : only allow known CDN domains
$allowedDomains = [
    'oaidalleapiprodscus.blob.core.windows.net',
    'oaidalleapiprodscu.blob.core.windows.net',
    'dalleproduse.blob.core.windows.net',
    'dalleprodsec.blob.core.windows.net',
    'dalleprodscus.blob.core.windows.net',
];

$parsed = parse_url($url);
$host   = $parsed['host'] ?? '';

$allowed = false;
foreach ($allowedDomains as $d) {
    if ($host === $d || str_ends_with($host, '.' . $d)) {
        $allowed = true;
        break;
    }
}

if (!$allowed) {
    http_response_code(403);
    echo 'Domaine non autorisé.';
    exit();
}

$sanitizedFilename = preg_replace('/[^a-zA-Z0-9\-_.]/', '', $filename);
if (empty($sanitizedFilename)) $sanitizedFilename = 'image-generated.png';

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_TIMEOUT        => 60,
    CURLOPT_SSL_VERIFYPEER => true,
]);

$imageData = curl_exec($ch);
$httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$mimeType  = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
curl_close($ch);

if ($httpCode !== 200 || empty($imageData)) {
    http_response_code(502);
    echo 'Impossible de récupérer l\'image.';
    exit();
}

$allowedMimes = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];
$mime = strtok($mimeType, ';');
if (!in_array($mime, $allowedMimes, true)) {
    http_response_code(415);
    echo 'Type de fichier non autorisé.';
    exit();
}

header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . $sanitizedFilename . '"');
header('Content-Length: ' . strlen($imageData));
header('Cache-Control: no-store');
echo $imageData;
