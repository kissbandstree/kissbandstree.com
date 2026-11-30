<?php
require_once __DIR__ . '/page-routes.php';
$defaultOrigin = 'https://kissbandstree.com';
$requestHost = isset($_SERVER['HTTP_HOST']) ? trim((string) $_SERVER['HTTP_HOST']) : '';
$requestUri = isset($_SERVER['REQUEST_URI']) ? trim((string) $_SERVER['REQUEST_URI']) : '/';

if ($requestHost !== '') {
	// Keep localhost/dev on http; use https elsewhere.
	$isLocalHost = stripos($requestHost, 'localhost') === 0 || stripos($requestHost, '127.0.0.1') === 0;
	$origin = ($isLocalHost ? 'http://' : 'https://') . $requestHost;
} else {
	$origin = $defaultOrigin;
}

$pageRoute = resolve_page_request(
	parse_url($requestUri, PHP_URL_PATH),
	parse_url($requestUri, PHP_URL_QUERY) ?? ''
);
$ogUrl = $origin . ($pageRoute !== null ? $pageRoute['url'] : $requestUri);
$canonicalUrl = $defaultOrigin . ($pageRoute !== null ? $pageRoute['canonical'] : $requestUri);

$currentPage = pathinfo(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '', PATHINFO_FILENAME);
$previewAliases = [
	'artists_table_detailed' => 'artists',
	'bands_details' => 'bands',
	'bands_no_details' => 'bands',
];
$previewSlug = isset($previewAliases[$currentPage])
	? $previewAliases[$currentPage]
	: preg_replace('/_(grid|table|list)$/', '', $currentPage);
$previewTitles = [
	'index' => 'Kiss Bands Tree',
	'bands' => 'Bands',
	'artists' => 'Artists',
	'releases_band' => 'Releases',
	'releases_related' => 'Related',
	'calendar' => 'Calendar',
	'about' => 'About',
	'thanks' => 'Thanks',
	'stats' => 'Stats',
	'tree' => 'Tree',
];
if (!isset($previewTitles[$previewSlug])) {
	$previewSlug = 'index';
}

$hasCustomImage = isset($thumb) && is_string($thumb) && $thumb !== '';
$rawImage = $hasCustomImage
	? $thumb
	: '/png/og/' . $previewSlug . '.png';
if (preg_match('/^https?:\/\//i', $rawImage) === 1) {
	$ogImage = $rawImage;
} elseif (strpos($rawImage, '/') === 0) {
	$ogImage = $origin . $rawImage;
} else {
	$ogImage = $origin . '/' . $rawImage;
}

$ogTitle = isset($pagetitle) && is_string($pagetitle) && $pagetitle !== ''
	? 'Kiss Bands Tree - ' . $pagetitle
	: ($previewSlug === 'index' ? 'Kiss Bands Tree' : 'Kiss Bands Tree - ' . $previewTitles[$previewSlug]);

// Declare the real dimensions for photos and covers as well as section images.
$ogImagePath = parse_url($ogImage, PHP_URL_PATH);
$ogImageHost = parse_url($ogImage, PHP_URL_HOST);
$ogImageFile = is_string($ogImagePath) ? realpath(__DIR__ . '/' . ltrim($ogImagePath, '/')) : false;
$ogImageSize = false;
if (in_array($ogImageHost, ['kissbandstree.com', parse_url($origin, PHP_URL_HOST)], true)
	&& $ogImageFile !== false && strpos($ogImageFile, __DIR__ . DIRECTORY_SEPARATOR) === 0
	&& is_file($ogImageFile)) {
	$ogImageSize = getimagesize($ogImageFile);
}
?>
<meta property="og:image" content="<?php echo htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8'); ?>">
<?php if ($ogImageSize !== false): ?>
<meta property="og:image:type" content="<?php echo htmlspecialchars($ogImageSize['mime'], ENT_QUOTES, 'UTF-8'); ?>">
<meta property="og:image:width" content="<?php echo $ogImageSize[0]; ?>">
<meta property="og:image:height" content="<?php echo $ogImageSize[1]; ?>">
<?php endif; ?>
<meta property="og:title" content="<?php echo htmlspecialchars($ogTitle, ENT_QUOTES, 'UTF-8'); ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?php echo htmlspecialchars($ogUrl, ENT_QUOTES, 'UTF-8'); ?>">
<meta property="og:description" content="All the bands with members of the American rock band Kiss.">

<title><?php echo htmlspecialchars($ogTitle, ENT_QUOTES, 'UTF-8'); ?></title>
<link rel="canonical" href="<?php echo htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8'); ?>">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="style.css?v=<?php echo filemtime(__DIR__ . '/style.css'); ?>">
<script src="/resize_table.js?v=<?php echo filemtime(__DIR__ . '/resize_table.js'); ?>" defer></script>
<script src="/sort_table.js"></script>
<script src="/search_table.js"></script>
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php require __DIR__ . '/site_ui.php'; ?>
