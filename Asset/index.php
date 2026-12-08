<?php
/**
 * AssetDelivery renderer.
 *
 * Serves the stored asset blobs (models, meshes, decals, sounds, badges...)
 * by id. Reached through:
 *   /asset/?id=<id>        (site pages, media players, thumbnails)
 *   /v1/asset/?id=<id>     (AssetDelivery API used by the client)
 *   /asset/<id>            (pretty path, see the root .htaccess)
 */
error_reporting(0);
ini_set('display_errors', '0');

$adDocroot = isset($_SERVER['DOCUMENT_ROOT']) && $_SERVER['DOCUMENT_ROOT'] !== ''
    ? $_SERVER['DOCUMENT_ROOT']
    : dirname(__DIR__);
$adDocroot = rtrim(str_replace('\\', '/', $adDocroot), '/');

function adNotFound()
{
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo "Asset not found";
    exit();
}

/** @return string|null absolute path of the stored blob for the given id */
function adFindFile($docroot, $id)
{
    $id = basename((string)$id);
    if ($id === '' || $id === '.' || $id === '..') {
        return null;
    }
    foreach (['/asset/assets', '/Asset/assets'] as $dir) {
        $path = $docroot . $dir . '/' . $id;
        if (is_file($path)) {
            return $path;
        }
    }
    return null;
}

function adContentType($file)
{
    $fh = @fopen($file, 'rb');
    if ($fh === false) {
        return 'application/octet-stream';
    }
    $head = (string)fread($fh, 32);
    fclose($fh);

    if (strncmp($head, "\x89PNG", 4) === 0) {
        return 'image/png';
    }
    if (strncmp($head, "\xFF\xD8\xFF", 3) === 0) {
        return 'image/jpeg';
    }
    if (strncmp($head, "GIF8", 4) === 0) {
        return 'image/gif';
    }
    if (strncmp($head, "RIFF", 4) === 0) {
        return 'audio/wav';
    }
    if (strncmp($head, "OggS", 4) === 0) {
        return 'audio/ogg';
    }
    if (strncmp($head, "ID3", 3) === 0 || (strlen($head) > 1 && ord($head[0]) === 0xFF && (ord($head[1]) & 0xE0) === 0xE0)) {
        return 'audio/mpeg';
    }
    if (strncmp($head, "fLaC", 4) === 0) {
        return 'audio/flac';
    }
    if (strncmp($head, "<roblox", 7) === 0) {
        return 'application/octet-stream';
    }
    if (strncmp($head, "<?xml", 5) === 0 || strncmp($head, "<svg", 4) === 0) {
        return 'application/xml; charset=utf-8';
    }
    if (strncmp($head, "{\"", 2) === 0 || strncmp($head, "[{", 2) === 0) {
        return 'application/json; charset=utf-8';
    }

    return 'application/octet-stream';
}

$adId = 0;
foreach (['id', 'assetId', 'assetid', 'assetID'] as $adKey) {
    if (isset($_GET[$adKey]) && $_GET[$adKey] !== '') {
        $adId = (int)$_GET[$adKey];
        break;
    }
}
if ($adId === 0 && !empty($_SERVER['PATH_INFO'])) {
    $adPath = trim($_SERVER['PATH_INFO'], '/');
    if (ctype_digit($adPath)) {
        $adId = (int)$adPath;
    }
}
if (isset($_GET['version'])) {
    // the client may ask for a specific version; the stored blob is authoritative
    unset($_GET['version']);
}
if ($adId <= 0) {
    adNotFound();
}

$adFile = adFindFile($adDocroot, $adId);

/* Fall back to the library table: an asset id can point at the stored file id. */
if ($adFile === null) {
    $adHost = getenv('DB_HOST') ?: '127.0.0.1';
    $adUser = getenv('DB_USER') ?: 'root';
    $adPass = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '';
    $adName = getenv('DB_NAME') ?: 'limbodb';
    try {
        $adPdo = new PDO(
            "mysql:host=$adHost;dbname=$adName;charset=utf8mb4",
            $adUser,
            $adPass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]
        );
        $adQuery = $adPdo->prepare("SELECT `realfileid`, `fileid` FROM `library` WHERE `id` = :id LIMIT 1");
        $adQuery->execute(['id' => $adId]);
        $adRow = $adQuery->fetch(PDO::FETCH_ASSOC);
        if (is_array($adRow)) {
            foreach (['realfileid', 'fileid'] as $adColumn) {
                $adCandidate = isset($adRow[$adColumn]) ? (string)$adRow[$adColumn] : '';
                if ($adCandidate !== '' && $adCandidate !== '0') {
                    $adFile = adFindFile($adDocroot, $adCandidate);
                    if ($adFile !== null) {
                        break;
                    }
                }
            }
        }
    } catch (Throwable $adException) {
        // no database available: only blobs stored on disk can be served
    }
}

if ($adFile === null) {
    adNotFound();
}

$adSize = @filesize($adFile);
if ($adSize === false) {
    adNotFound();
}
$adEtag = '"' . dechex($adSize) . '-' . dechex((int)@filemtime($adFile)) . '"';

header('Content-Type: ' . adContentType($adFile));
header('Content-Length: ' . $adSize);
header('Cache-Control: public, max-age=31536000, immutable');
header('ETag: ' . $adEtag);
header('Access-Control-Allow-Origin: *');
header('X-Content-Type-Options: nosniff');

if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH']) === $adEtag) {
    http_response_code(304);
    exit();
}
if (isset($_SERVER['REQUEST_METHOD']) && strtoupper($_SERVER['REQUEST_METHOD']) === 'HEAD') {
    exit();
}

readfile($adFile);
exit();
