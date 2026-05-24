<?php
// =============================================================
//  AI Image Generator — Backend API
// =============================================================

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée.']);
    exit();
}

require_once __DIR__ . '/config.php';

// ── Rate limiting basique (par session IP) ──────────────────
session_start();
$now = time();
if (!isset($_SESSION['req_times'])) $_SESSION['req_times'] = [];
$_SESSION['req_times'] = array_filter($_SESSION['req_times'], fn($t) => $now - $t < 60);
if (count($_SESSION['req_times']) >= RATE_LIMIT_PER_MINUTE) {
    http_response_code(429);
    echo json_encode(['error' => 'Trop de requêtes. Attendez une minute.']);
    exit();
}
$_SESSION['req_times'][] = $now;

// ── Lecture des données ──────────────────────────────────────
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || empty($data['provider'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Données de requête invalides.']);
    exit();
}

$provider    = trim($data['provider']);
$aspectRatio = $data['aspectRatio'] ?? '1:1';

// ── Construction du prompt complet ──────────────────────────
function buildFullPrompt(array $data): string
{
    $parts = [];

    if (!empty($data['prompt'])) {
        $parts[] = trim($data['prompt']);
    }

    $subjects = $data['subjects'] ?? [];

    // Humains
    if (in_array('humans', $subjects, true)) {
        $humanParts = [];
        $skinLabels = [
            'very_light' => 'very light skin tone',
            'light'      => 'light skin tone',
            'medium'     => 'medium skin tone',
            'olive'      => 'olive skin tone',
            'brown'      => 'brown skin tone',
            'dark'       => 'dark skin tone',
            'very_dark'  => 'very dark skin tone',
        ];
        if (!empty($data['skinColor']) && isset($skinLabels[$data['skinColor']])) {
            $humanParts[] = $skinLabels[$data['skinColor']];
        }
        if (!empty($data['humanAge'])) {
            $humanParts[] = htmlspecialchars($data['humanAge'], ENT_QUOTES);
        }
        if (!empty($data['humanGender'])) {
            $genders = ['man' => 'man', 'woman' => 'woman', 'nonbinary' => 'non-binary person', 'child' => 'child'];
            $humanParts[] = $genders[$data['humanGender']] ?? htmlspecialchars($data['humanGender'], ENT_QUOTES);
        }
        $desc = !empty($humanParts) ? implode(', ', $humanParts) . ' person' : 'person';
        $parts[] = 'featuring a ' . $desc;
    }

    if (in_array('animals', $subjects, true)) {
        $parts[] = 'with animals';
    }
    if (in_array('objects', $subjects, true)) {
        $parts[] = 'with various objects';
    }
    if (in_array('nature', $subjects, true)) {
        $parts[] = 'with lush nature and plants';
    }
    if (in_array('architecture', $subjects, true)) {
        $parts[] = 'with architectural elements';
    }
    if (in_array('vehicles', $subjects, true)) {
        $parts[] = 'with vehicles';
    }
    if (in_array('food', $subjects, true)) {
        $parts[] = 'with food';
    }
    if (in_array('technology', $subjects, true)) {
        $parts[] = 'with technology devices';
    }

    // Localisation
    if (!empty($data['location'])) {
        $parts[] = 'set in ' . htmlspecialchars($data['location'], ENT_QUOTES);
    }

    // Éclairage
    $lightingMap = [
        'golden_hour'  => 'golden hour lighting, warm orange and golden tones, soft long shadows',
        'blue_hour'    => 'blue hour lighting, cool blue twilight, moody dusk atmosphere',
        'sunset'       => 'dramatic sunset, vibrant orange, red and purple sky, cinematic colors',
        'sunrise'      => 'sunrise, soft pink and golden morning light, misty atmosphere',
        'noon'         => 'bright noon sunlight, harsh shadows, high contrast midday light',
        'overcast'     => 'soft overcast lighting, even diffused light, no harsh shadows',
        'foggy'        => 'mysterious foggy atmosphere, misty diffused light, ethereal mood',
        'night'        => 'nighttime scene, moonlit, ambient city lights, stars in the sky',
        'studio'       => 'professional studio lighting, clean softbox lights, controlled shadows',
        'backlight'    => 'dramatic backlight, rim lighting, lens flare, silhouette effect',
        'storm'        => 'dramatic stormy sky, dark clouds, lightning in the distance, moody weather',
        'neon'         => 'vibrant neon lights, colorful urban night, cyberpunk atmosphere',
        'candlelight'  => 'warm candlelight, intimate flickering light, cozy amber tones',
        'underwater'   => 'underwater caustic light, shimmering blue-green rays, aquatic atmosphere',
    ];
    if (!empty($data['lighting']) && isset($lightingMap[$data['lighting']])) {
        $parts[] = $lightingMap[$data['lighting']];
    }

    // Angle de caméra
    $angleMap = [
        'front'       => 'frontal view, direct eye-level shot',
        'back'        => 'rear view, shot from behind',
        'three_quarter' => 'three-quarter angle, slightly diagonal perspective',
        'side'        => 'side profile view',
        'bird_eye'    => "bird's eye view, extreme top-down aerial perspective, plongée",
        'low_angle'   => 'extreme low angle shot, dramatic upward perspective, contre-plongée',
        'dutch'       => 'Dutch angle, tilted camera, dynamic tension',
        'macro'       => 'extreme macro close-up, intricate details',
    ];
    if (!empty($data['cameraAngle']) && isset($angleMap[$data['cameraAngle']])) {
        $parts[] = $angleMap[$data['cameraAngle']];
    }

    // Style artistique
    $styleMap = [
        'photo'       => 'photorealistic, DSLR photograph, 8K ultra-detailed',
        'cinematic'   => 'cinematic shot, movie still, anamorphic lens, film grain',
        'illustration' => 'digital illustration, detailed artwork',
        'watercolor'  => 'watercolor painting, artistic brushstrokes',
        'oil'         => 'oil painting, textured canvas, classical art style',
        'sketch'      => 'pencil sketch, hand-drawn, detailed linework',
        '3d_render'   => '3D render, octane render, physically based rendering, ray tracing',
        'anime'       => 'anime style, Japanese animation, vibrant colors',
    ];
    if (!empty($data['style']) && isset($styleMap[$data['style']])) {
        $parts[] = $styleMap[$data['style']];
    } else {
        $parts[] = 'photorealistic, highly detailed, professional quality';
    }

    return implode(', ', array_filter($parts));
}

// ── OpenAI DALL-E 3 ─────────────────────────────────────────
function callOpenAI(string $prompt, string $ratio): array
{
    $sizeMap = [
        '1:1'  => '1024x1024',
        '16:9' => '1792x1024',
        '9:16' => '1024x1792',
        '4:3'  => '1792x1024',
        '3:4'  => '1024x1792',
        '3:2'  => '1792x1024',
        '2:3'  => '1024x1792',
        '21:9' => '1792x1024',
    ];
    $size = $sizeMap[$ratio] ?? '1024x1024';

    $payload = [
        'model'           => 'dall-e-3',
        'prompt'          => $prompt,
        'n'               => 1,
        'size'            => $size,
        'quality'         => 'hd',
        'response_format' => 'url',
    ];

    $ch = curl_init('https://api.openai.com/v1/images/generations');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . OPENAI_API_KEY,
        ],
        CURLOPT_TIMEOUT        => 120,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($curlErr) return ['error' => 'Erreur réseau : ' . $curlErr];

    $result = json_decode($response, true);
    if ($httpCode !== 200) {
        return ['error' => $result['error']['message'] ?? 'Erreur API OpenAI (code ' . $httpCode . ')'];
    }

    return [
        'success'       => true,
        'imageUrl'      => $result['data'][0]['url'],
        'revisedPrompt' => $result['data'][0]['revised_prompt'] ?? $prompt,
        'provider'      => 'OpenAI DALL·E 3',
        'isBase64'      => false,
    ];
}

// ── Claude (amélioration de prompt) ─────────────────────────
function enhanceWithClaude(string $prompt): string
{
    $payload = [
        'model'      => 'claude-opus-4-5',
        'max_tokens' => 600,
        'messages'   => [[
            'role'    => 'user',
            'content' => "You are an expert AI image prompt engineer. Enhance and expand the following prompt to make it more vivid, detailed, and effective for an AI image generator. Keep the core idea but add lighting details, texture, depth, and visual richness. Return ONLY the improved prompt, no explanation:\n\n" . $prompt,
        ]],
    ];

    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'x-api-key: ' . ANTHROPIC_API_KEY,
            'anthropic-version: 2023-06-01',
        ],
        CURLOPT_TIMEOUT        => 45,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) return $prompt;

    $result = json_decode($response, true);
    return trim($result['content'][0]['text'] ?? $prompt);
}

// ── Google Imagen 3 ─────────────────────────────────────────
function callGeminiImagen(string $prompt, string $ratio): array
{
    $ratioMap = [
        '1:1'  => '1:1',
        '16:9' => '16:9',
        '9:16' => '9:16',
        '4:3'  => '4:3',
        '3:4'  => '3:4',
        '3:2'  => '16:9',
        '2:3'  => '9:16',
        '21:9' => '16:9',
    ];
    $imgRatio = $ratioMap[$ratio] ?? '1:1';

    $payload = [
        'instances'  => [['prompt' => $prompt]],
        'parameters' => [
            'sampleCount'       => 1,
            'aspectRatio'       => $imgRatio,
            'safetyFilterLevel' => 'block_some',
            'personGeneration'  => 'allow_adult',
        ],
    ];

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/imagen-3.0-generate-001:predict?key=' . GOOGLE_AI_API_KEY;

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 120,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($curlErr) return ['error' => 'Erreur réseau : ' . $curlErr];

    $result = json_decode($response, true);
    if ($httpCode !== 200) {
        return ['error' => $result['error']['message'] ?? 'Erreur API Gemini (code ' . $httpCode . ')'];
    }

    $b64      = $result['predictions'][0]['bytesBase64Encoded'] ?? null;
    $mimeType = $result['predictions'][0]['mimeType'] ?? 'image/png';

    if (!$b64) return ['error' => 'Aucune image retournée par Gemini.'];

    return [
        'success'  => true,
        'imageUrl' => 'data:' . $mimeType . ';base64,' . $b64,
        'isBase64' => true,
        'provider' => 'Google Imagen 3',
    ];
}

// ── Dispatch principal ───────────────────────────────────────
$fullPrompt   = buildFullPrompt($data);
$enhancedNote = null;

switch ($provider) {
    case 'openai':
        $result = callOpenAI($fullPrompt, $aspectRatio);
        break;

    case 'gemini':
        $result = callGeminiImagen($fullPrompt, $aspectRatio);
        break;

    case 'claude':
        $enhanced     = enhanceWithClaude($fullPrompt);
        $enhancedNote = $enhanced;
        $result       = callOpenAI($enhanced, $aspectRatio);
        if (isset($result['success'])) {
            $result['provider'] = 'Claude + DALL·E 3';
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Fournisseur inconnu : ' . htmlspecialchars($provider, ENT_QUOTES)]);
        exit();
}

$result['originalPrompt'] = $fullPrompt;
if ($enhancedNote) {
    $result['enhancedPrompt'] = $enhancedNote;
}
$result['generatedAt'] = date('c');

echo json_encode($result, JSON_UNESCAPED_UNICODE);
