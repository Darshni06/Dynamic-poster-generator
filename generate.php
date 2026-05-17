<<<<<<< HEAD
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
    showError("Composer dependencies missing. Run: <code>composer install</code>");
}
require_once __DIR__ . '/vendor/autoload.php';

use Spatie\Browsershot\Browsershot;

// ── Helper: Styled Error Page ──────────────────────────────────────────────
function showError($message) {
    echo <<<HTML
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Error — Dynamic Poster Generator</title>
        <link rel="icon" type="image/png" href="assets/logo.png">
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
        <style>
            :root {
                --bg: #f4f6fb;
                --surface: #ffffff;
                --border: #dde1ee;
                --accent: #5b4ef0;
                --error: #dc2626;
                --text: #1a1a2e;
                --muted: #6b7280;
            }
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: 'DM Sans', sans-serif;
                background: var(--bg);
                color: var(--text);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 24px;
            }
            .error-box {
                background: var(--surface);
                border: 1.5px solid #fca5a5;
                border-radius: 14px;
                padding: 40px 36px;
                max-width: 520px;
                width: 100%;
                text-align: center;
                box-shadow: 0 4px 24px rgba(220,38,38,0.08);
            }
            .error-icon { font-size: 48px; margin-bottom: 18px; }
            .error-title {
                font-size: 22px;
                font-weight: 600;
                color: var(--error);
                margin-bottom: 12px;
            }
            .error-message {
                font-size: 14px;
                color: var(--muted);
                line-height: 1.7;
                margin-bottom: 28px;
            }
            .error-message code {
                background: rgba(248,113,113,0.1);
                padding: 2px 7px;
                border-radius: 4px;
                font-family: monospace;
                color: var(--error);
            }
            .btn-back {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                padding: 12px 28px;
                background: var(--accent);
                color: #fff;
                border-radius: 8px;
                text-decoration: none;
                font-size: 14px;
                font-weight: 600;
                transition: all 0.2s;
            }
            .btn-back:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(124,106,247,0.35);
            }
            footer {
                margin-top: 32px;
                font-size: 10px;
                color: rgba(255,255,255,0.15);
            }
        </style>
    </head>
    <body>
        <div>
            <div class="error-box">
                <div class="error-icon">⚠️</div>
                <div class="error-title">Something went wrong</div>
                <div class="error-message">$message</div>
                <a href="index.php" class="btn-back">← Go Back</a>
            </div>
            <footer style="text-align:center;margin-top:24px;">© 2026 Dynamic Poster Generator &nbsp;|&nbsp; Developed by Darshni S &nbsp;|&nbsp; v1.0</footer>
        </div>
    </body>
    </html>
HTML;
    exit;
}

// ===========================
// STEP 1: Validate Request
// ===========================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    showError("Invalid request method. Please use the form to generate a poster.");
}

$template = isset($_POST['template']) ? $_POST['template'] : '';
if (empty($template)) {
    showError("No template was selected. Please go back and choose a template.");
}

$templateDir = __DIR__ . "/templates/$template/";
$templatePngPath = $templateDir . "$template.png";
$formJsonPath    = $templateDir . "form.json";
$layoutJsonPath  = $templateDir . "layout.json";

if (!file_exists($templatePngPath)) {
    showError("Template image not found: <code>$templatePngPath</code>");
}
if (!file_exists($formJsonPath)) {
    showError("Form configuration not found: <code>$formJsonPath</code>");
}
if (!file_exists($layoutJsonPath)) {
    showError("Layout configuration not found: <code>$layoutJsonPath</code>");
}

// ===========================
// STEP 2: Load JSON Configs
// ===========================
$formConfig   = json_decode(file_get_contents($formJsonPath), true);
$layoutConfig = json_decode(file_get_contents($layoutJsonPath), true);

if (!$formConfig || !$layoutConfig) {
    showError("Failed to parse template configuration files. Please check that <code>form.json</code> and <code>layout.json</code> are valid JSON.");
}

// ===========================
// STEP 3: Retrieve Form Data
// ===========================
$formData = [];
foreach ($formConfig['form_fields'] as $field) {
    if ($field['type'] === 'file') continue;
    $fieldName = $field['name'];
    $value = isset($_POST[$fieldName]) ? $_POST[$fieldName] : '';
    if ($field['type'] === 'textarea') {
        $formData[$fieldName] = nl2br(htmlspecialchars($value));
    } else {
        $formData[$fieldName] = htmlspecialchars($value);
    }
}

// ===========================
// STEP 4: Handle File Uploads
// ===========================
$uploadedFiles = [];
foreach ($formConfig['form_fields'] as $field) {
    if ($field['type'] === 'file') {
        $fieldName = $field['name'];
        if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
            if ($field['required']) {
                showError("Required file <code>{$field['label']}</code> is missing or the upload failed. Please go back and try again.");
            }
            continue;
        }
        $upload_dir = __DIR__ . '/uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        $file_tmp  = $_FILES[$fieldName]['tmp_name'];
        $file_name = time() . '_' . basename($_FILES[$fieldName]['name']);
        $file_path = $upload_dir . $file_name;
        move_uploaded_file($file_tmp, $file_path);

        $file_base64 = base64_encode(file_get_contents($file_path));
        $file_mime   = mime_content_type($file_path);
        $uploadedFiles[$fieldName] = "data:$file_mime;base64,$file_base64";
    }
}

// ===========================
// STEP 5: Embed Template BG
// ===========================
$template_base64  = base64_encode(file_get_contents($templatePngPath));
$template_embedded = "data:image/png;base64,$template_base64";

// ===========================
// STEP 6: Typography Helpers
// ===========================
$typography        = isset($layoutConfig['typography']) ? $layoutConfig['typography'] : [];
$typographyDefaults = isset($typography['defaults']) ? $typography['defaults'] : [];
$typographyPresets  = isset($typography['presets'])  ? $typography['presets']  : [];

function camelToKebab($string) {
    return strtolower(preg_replace('/([a-z])([A-Z])/', '$1-$2', $string));
}

function getFinalTypographyStyles($element, $defaults, $presets) {
    $finalStyles = $defaults;
    if (isset($element['typography']) && isset($presets[$element['typography']])) {
        $finalStyles = array_merge($finalStyles, $presets[$element['typography']]);
    }
    if (isset($element['style'])) {
        $finalStyles = array_merge($finalStyles, $element['style']);
    }
    return $finalStyles;
}

function generateInlineStyle($element, $typographyDefaults, $typographyPresets) {
    $styles = [];

    if (isset($element['position'])) {
        $styles[] = "position: absolute";
        if (isset($element['position']['top']))  $styles[] = "top: {$element['position']['top']}px";
        if (isset($element['position']['left'])) $styles[] = "left: {$element['position']['left']}px";
    }
    if (isset($element['dimensions'])) {
        if (isset($element['dimensions']['width']))  $styles[] = "width: {$element['dimensions']['width']}px";
        if (isset($element['dimensions']['height'])) $styles[] = "height: {$element['dimensions']['height']}px";
    }

    if ($element['type'] === 'text' && !empty($typographyDefaults)) {
        $finalStyles = getFinalTypographyStyles($element, $typographyDefaults, $typographyPresets);
        foreach ($finalStyles as $key => $value) {
            $cssKey = camelToKebab($key);
            if (in_array($key, ['fontSize', 'letterSpacing']) && is_numeric($value)) $value .= 'px';
            if ($key === 'padding' && is_numeric($value)) $value .= 'px';
            if ($key === 'wordWrap') {
                if ($value === true) $styles[] = "word-wrap: break-word";
                continue;
            }
            $styles[] = "$cssKey: $value";
        }
    } elseif (isset($element['style'])) {
        $style = $element['style'];
        if (isset($style['fontSize']))    $styles[] = "font-size: {$style['fontSize']}px";
        if (isset($style['fontWeight']))  $styles[] = "font-weight: {$style['fontWeight']}";
        if (isset($style['color']))       $styles[] = "color: {$style['color']}";
        if (isset($style['lineHeight']))  $styles[] = "line-height: {$style['lineHeight']}";
        if (isset($style['objectFit']))   $styles[] = "object-fit: {$style['objectFit']}";
        if (isset($style['borderRadius'])) $styles[] = "border-radius: {$style['borderRadius']}";
        if (isset($style['border']))      $styles[] = "border: {$style['border']}";
        if (isset($style['boxShadow']))   $styles[] = "box-shadow: {$style['boxShadow']}";
        if (isset($style['wordWrap']) && $style['wordWrap']) $styles[] = "word-wrap: break-word";
    }

    if ($element['type'] === 'text') {
        $styles[] = "box-sizing: border-box";
        $styles[] = "overflow: hidden";
    }

    return implode('; ', $styles);
}

function buildContentHtml($layoutConfig, $formData, $uploadedFiles, $typographyDefaults, $typographyPresets) {
    $html = '';
    foreach ($layoutConfig['elements'] as $elementName => $element) {
        $style = generateInlineStyle($element, $typographyDefaults, $typographyPresets);
        if ($element['type'] === 'image') {
            $fieldName = str_replace('_img', '', $elementName);
            if (isset($uploadedFiles[$fieldName])) {
                $html .= "<img src=\"{$uploadedFiles[$fieldName]}\" style=\"$style\">\n";
            } elseif (isset($uploadedFiles[$elementName])) {
                $html .= "<img src=\"{$uploadedFiles[$elementName]}\" style=\"$style\">\n";
            }
        } elseif ($element['type'] === 'static_text') {
            $content = $element['content'] ?? '';
            $html .= "<div style=\"$style\">$content</div>\n";
        } elseif ($element['type'] === 'text') {
            $fieldName = $elementName;
            if (isset($formData[$fieldName])) {
                $html .= "<div style=\"$style\">{$formData[$fieldName]}</div>\n";
            }
        }
    }
    return $html;
}

$contentHtml  = buildContentHtml($layoutConfig, $formData, $uploadedFiles, $typographyDefaults, $typographyPresets);
$canvasWidth  = $layoutConfig['canvas']['width'];
$canvasHeight = $layoutConfig['canvas']['height'];

$html = <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { margin:0; padding:0; font-family: Arial, Helvetica, sans-serif; width:{$canvasWidth}px; height:{$canvasHeight}px; overflow:hidden; }
    .poster-container { position:relative; width:{$canvasWidth}px; height:{$canvasHeight}px; overflow:hidden; }
    .background { position:absolute; top:0; left:0; width:{$canvasWidth}px; height:{$canvasHeight}px; z-index:0; }
    .content { position:relative; z-index:1; }
</style>
</head>
<body>
<div class="poster-container">
    <img src="$template_embedded" class="background">
    <div class="content">$contentHtml</div>
</div>
</body>
</html>
HTML;

// ===========================
// STEP 7: Generate PNG
// ===========================
$output_dir = __DIR__ . '/output/';
if (!is_dir($output_dir)) mkdir($output_dir, 0777, true);

$filename    = "poster_" . time() . ".png";
$output_path = $output_dir . $filename;

try {
    Browsershot::html($html)
        ->windowSize($canvasWidth, $canvasHeight)
        ->deviceScaleFactor(8)
        ->scale(3)
        ->quality(100)
        ->addChromiumArguments(['force-device-scale-factor=4'])
        ->setChromePath("C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe")
        ->setNodeBinary("C:\\Program Files\\nodejs\\node.exe")
        ->setNpmBinary("C:\\Program Files\\nodejs\\npm.cmd")
        ->waitUntilNetworkIdle()
        ->save($output_path);
} catch (Exception $e) {
    showError("Poster generation failed.<br><br><code>" . htmlspecialchars($e->getMessage()) . "</code>");
}

// ===========================
// STEP 8: Result Page
// ===========================
$templateName = htmlspecialchars($formConfig['template_name']);
echo <<<RESULT
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Poster Ready — Dynamic Poster Generator</title>
    <link rel="icon" type="image/png" href="assets/logo.png">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f4f6fb;
            --surface: #ffffff;
            --border: #dde1ee;
            --accent: #5b4ef0;
            --accent2: #e8843a;
            --text: #1a1a2e;
            --muted: #6b7280;
            --success: #16a34a;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 20px 60px;
        }
        .success-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(74,222,128,0.1);
            border: 1px solid rgba(74,222,128,0.3);
            border-radius: 99px;
            padding: 6px 16px;
            font-size: 13px;
            font-weight: 600;
            color: var(--success);
            margin-bottom: 20px;
        }
        h1 {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            margin-bottom: 6px;
            text-align: center;
            color: var(--text);
        }
        .subtitle {
            color: var(--muted);
            font-size: 14px;
            margin-bottom: 36px;
            text-align: center;
        }
        .poster-wrap {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 28px;
            max-width: 480px;
            width: 100%;
        }
        .poster-wrap img {
            width: 100%;
            border-radius: 8px;
            display: block;
            animation: fadeIn 0.5s ease;
        }
        @keyframes fadeIn { from { opacity: 0; transform: scale(0.97); } to { opacity: 1; transform: scale(1); } }
        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            justify-content: center;
            max-width: 480px;
            width: 100%;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 13px 24px;
            border-radius: 9px;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: none;
            transition: all 0.2s;
            flex: 1;
            justify-content: center;
            min-width: 140px;
        }
        .btn:hover { transform: translateY(-2px); }
        .btn-primary {
            background: var(--accent);
            color: #fff;
            box-shadow: 0 4px 16px rgba(91,78,240,0.25);
        }
        .btn-primary:hover { box-shadow: 0 8px 24px rgba(91,78,240,0.38); }
        .btn-secondary {
            background: rgba(247,162,106,0.12);
            color: var(--accent2);
            border: 1.5px solid rgba(247,162,106,0.25);
        }
        .btn-secondary:hover { background: rgba(247,162,106,0.2); }
        .btn-ghost {
            background: var(--surface);
            color: var(--muted);
            border: 1.5px solid var(--border);
        }
        .btn-ghost:hover { color: var(--text); border-color: var(--muted); }
        footer {
            margin-top: 48px;
            font-size: 10px;
            color: #aab0c0;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="success-badge">✓ Poster Generated</div>
    <h1>Your Poster is Ready!</h1>
    <p class="subtitle">Template: $templateName</p>

    <div class="poster-wrap">
        <img src="output/$filename" alt="Generated Poster">
    </div>

    <div class="actions">
        <a href="output/$filename" download class="btn btn-primary">⬇ Download PNG</a>
        <form action="convert_to_pdf.php" method="POST" style="flex:1;min-width:140px;">
            <input type="hidden" name="png_path" value="output/$filename">
            <button type="submit" class="btn btn-secondary" style="width:100%;">📄 Export as PDF</button>
        </form>
        <a href="index.php" class="btn btn-ghost">← Make Another</a>
    </div>

    <footer>© 2026 Dynamic Poster Generator &nbsp;|&nbsp; Developed by Darshni S &nbsp;|&nbsp; v1.0</footer>
</body>
</html>
RESULT;
exit;
=======
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
    showError("Composer dependencies missing. Run: <code>composer install</code>");
}
require_once __DIR__ . '/vendor/autoload.php';

use Spatie\Browsershot\Browsershot;

// ── Helper: Styled Error Page ──────────────────────────────────────────────
function showError($message) {
    echo <<<HTML
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Error — Dynamic Poster Generator</title>
        <link rel="icon" type="image/png" href="assets/logo.png">
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
        <style>
            :root {
                --bg: #f4f6fb;
                --surface: #ffffff;
                --border: #dde1ee;
                --accent: #5b4ef0;
                --error: #dc2626;
                --text: #1a1a2e;
                --muted: #6b7280;
            }
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: 'DM Sans', sans-serif;
                background: var(--bg);
                color: var(--text);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 24px;
            }
            .error-box {
                background: var(--surface);
                border: 1.5px solid #fca5a5;
                border-radius: 14px;
                padding: 40px 36px;
                max-width: 520px;
                width: 100%;
                text-align: center;
                box-shadow: 0 4px 24px rgba(220,38,38,0.08);
            }
            .error-icon { font-size: 48px; margin-bottom: 18px; }
            .error-title {
                font-size: 22px;
                font-weight: 600;
                color: var(--error);
                margin-bottom: 12px;
            }
            .error-message {
                font-size: 14px;
                color: var(--muted);
                line-height: 1.7;
                margin-bottom: 28px;
            }
            .error-message code {
                background: rgba(248,113,113,0.1);
                padding: 2px 7px;
                border-radius: 4px;
                font-family: monospace;
                color: var(--error);
            }
            .btn-back {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                padding: 12px 28px;
                background: var(--accent);
                color: #fff;
                border-radius: 8px;
                text-decoration: none;
                font-size: 14px;
                font-weight: 600;
                transition: all 0.2s;
            }
            .btn-back:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(124,106,247,0.35);
            }
            footer {
                margin-top: 32px;
                font-size: 10px;
                color: rgba(255,255,255,0.15);
            }
        </style>
    </head>
    <body>
        <div>
            <div class="error-box">
                <div class="error-icon">⚠️</div>
                <div class="error-title">Something went wrong</div>
                <div class="error-message">$message</div>
                <a href="index.php" class="btn-back">← Go Back</a>
            </div>
            <footer style="text-align:center;margin-top:24px;">© 2026 Dynamic Poster Generator &nbsp;|&nbsp; Developed by Darshni S &nbsp;|&nbsp; v1.0</footer>
        </div>
    </body>
    </html>
HTML;
    exit;
}

// ===========================
// STEP 1: Validate Request
// ===========================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    showError("Invalid request method. Please use the form to generate a poster.");
}

$template = isset($_POST['template']) ? $_POST['template'] : '';
if (empty($template)) {
    showError("No template was selected. Please go back and choose a template.");
}

$templateDir = __DIR__ . "/templates/$template/";
$templatePngPath = $templateDir . "$template.png";
$formJsonPath    = $templateDir . "form.json";
$layoutJsonPath  = $templateDir . "layout.json";

if (!file_exists($templatePngPath)) {
    showError("Template image not found: <code>$templatePngPath</code>");
}
if (!file_exists($formJsonPath)) {
    showError("Form configuration not found: <code>$formJsonPath</code>");
}
if (!file_exists($layoutJsonPath)) {
    showError("Layout configuration not found: <code>$layoutJsonPath</code>");
}

// ===========================
// STEP 2: Load JSON Configs
// ===========================
$formConfig   = json_decode(file_get_contents($formJsonPath), true);
$layoutConfig = json_decode(file_get_contents($layoutJsonPath), true);

if (!$formConfig || !$layoutConfig) {
    showError("Failed to parse template configuration files. Please check that <code>form.json</code> and <code>layout.json</code> are valid JSON.");
}

// ===========================
// STEP 3: Retrieve Form Data
// ===========================
$formData = [];
foreach ($formConfig['form_fields'] as $field) {
    if ($field['type'] === 'file') continue;
    $fieldName = $field['name'];
    $value = isset($_POST[$fieldName]) ? $_POST[$fieldName] : '';
    if ($field['type'] === 'textarea') {
        $formData[$fieldName] = nl2br(htmlspecialchars($value));
    } else {
        $formData[$fieldName] = htmlspecialchars($value);
    }
}

// ===========================
// STEP 4: Handle File Uploads
// ===========================
$uploadedFiles = [];
foreach ($formConfig['form_fields'] as $field) {
    if ($field['type'] === 'file') {
        $fieldName = $field['name'];
        if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
            if ($field['required']) {
                showError("Required file <code>{$field['label']}</code> is missing or the upload failed. Please go back and try again.");
            }
            continue;
        }
        $upload_dir = __DIR__ . '/uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        $file_tmp  = $_FILES[$fieldName]['tmp_name'];
        $file_name = time() . '_' . basename($_FILES[$fieldName]['name']);
        $file_path = $upload_dir . $file_name;
        move_uploaded_file($file_tmp, $file_path);

        $file_base64 = base64_encode(file_get_contents($file_path));
        $file_mime   = mime_content_type($file_path);
        $uploadedFiles[$fieldName] = "data:$file_mime;base64,$file_base64";
    }
}

// ===========================
// STEP 5: Embed Template BG
// ===========================
$template_base64  = base64_encode(file_get_contents($templatePngPath));
$template_embedded = "data:image/png;base64,$template_base64";

// ===========================
// STEP 6: Typography Helpers
// ===========================
$typography        = isset($layoutConfig['typography']) ? $layoutConfig['typography'] : [];
$typographyDefaults = isset($typography['defaults']) ? $typography['defaults'] : [];
$typographyPresets  = isset($typography['presets'])  ? $typography['presets']  : [];

function camelToKebab($string) {
    return strtolower(preg_replace('/([a-z])([A-Z])/', '$1-$2', $string));
}

function getFinalTypographyStyles($element, $defaults, $presets) {
    $finalStyles = $defaults;
    if (isset($element['typography']) && isset($presets[$element['typography']])) {
        $finalStyles = array_merge($finalStyles, $presets[$element['typography']]);
    }
    if (isset($element['style'])) {
        $finalStyles = array_merge($finalStyles, $element['style']);
    }
    return $finalStyles;
}

function generateInlineStyle($element, $typographyDefaults, $typographyPresets) {
    $styles = [];

    if (isset($element['position'])) {
        $styles[] = "position: absolute";
        if (isset($element['position']['top']))  $styles[] = "top: {$element['position']['top']}px";
        if (isset($element['position']['left'])) $styles[] = "left: {$element['position']['left']}px";
    }
    if (isset($element['dimensions'])) {
        if (isset($element['dimensions']['width']))  $styles[] = "width: {$element['dimensions']['width']}px";
        if (isset($element['dimensions']['height'])) $styles[] = "height: {$element['dimensions']['height']}px";
    }

    if ($element['type'] === 'text' && !empty($typographyDefaults)) {
        $finalStyles = getFinalTypographyStyles($element, $typographyDefaults, $typographyPresets);
        foreach ($finalStyles as $key => $value) {
            $cssKey = camelToKebab($key);
            if (in_array($key, ['fontSize', 'letterSpacing']) && is_numeric($value)) $value .= 'px';
            if ($key === 'padding' && is_numeric($value)) $value .= 'px';
            if ($key === 'wordWrap') {
                if ($value === true) $styles[] = "word-wrap: break-word";
                continue;
            }
            $styles[] = "$cssKey: $value";
        }
    } elseif (isset($element['style'])) {
        $style = $element['style'];
        if (isset($style['fontSize']))    $styles[] = "font-size: {$style['fontSize']}px";
        if (isset($style['fontWeight']))  $styles[] = "font-weight: {$style['fontWeight']}";
        if (isset($style['color']))       $styles[] = "color: {$style['color']}";
        if (isset($style['lineHeight']))  $styles[] = "line-height: {$style['lineHeight']}";
        if (isset($style['objectFit']))   $styles[] = "object-fit: {$style['objectFit']}";
        if (isset($style['borderRadius'])) $styles[] = "border-radius: {$style['borderRadius']}";
        if (isset($style['border']))      $styles[] = "border: {$style['border']}";
        if (isset($style['boxShadow']))   $styles[] = "box-shadow: {$style['boxShadow']}";
        if (isset($style['wordWrap']) && $style['wordWrap']) $styles[] = "word-wrap: break-word";
    }

    if ($element['type'] === 'text') {
        $styles[] = "box-sizing: border-box";
        $styles[] = "overflow: hidden";
    }

    return implode('; ', $styles);
}

function buildContentHtml($layoutConfig, $formData, $uploadedFiles, $typographyDefaults, $typographyPresets) {
    $html = '';
    foreach ($layoutConfig['elements'] as $elementName => $element) {
        $style = generateInlineStyle($element, $typographyDefaults, $typographyPresets);
        if ($element['type'] === 'image') {
            $fieldName = str_replace('_img', '', $elementName);
            if (isset($uploadedFiles[$fieldName])) {
                $html .= "<img src=\"{$uploadedFiles[$fieldName]}\" style=\"$style\">\n";
            } elseif (isset($uploadedFiles[$elementName])) {
                $html .= "<img src=\"{$uploadedFiles[$elementName]}\" style=\"$style\">\n";
            }
        } elseif ($element['type'] === 'static_text') {
            $content = $element['content'] ?? '';
            $html .= "<div style=\"$style\">$content</div>\n";
        } elseif ($element['type'] === 'text') {
            $fieldName = $elementName;
            if (isset($formData[$fieldName])) {
                $html .= "<div style=\"$style\">{$formData[$fieldName]}</div>\n";
            }
        }
    }
    return $html;
}

$contentHtml  = buildContentHtml($layoutConfig, $formData, $uploadedFiles, $typographyDefaults, $typographyPresets);
$canvasWidth  = $layoutConfig['canvas']['width'];
$canvasHeight = $layoutConfig['canvas']['height'];

$html = <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { margin:0; padding:0; font-family: Arial, Helvetica, sans-serif; width:{$canvasWidth}px; height:{$canvasHeight}px; overflow:hidden; }
    .poster-container { position:relative; width:{$canvasWidth}px; height:{$canvasHeight}px; overflow:hidden; }
    .background { position:absolute; top:0; left:0; width:{$canvasWidth}px; height:{$canvasHeight}px; z-index:0; }
    .content { position:relative; z-index:1; }
</style>
</head>
<body>
<div class="poster-container">
    <img src="$template_embedded" class="background">
    <div class="content">$contentHtml</div>
</div>
</body>
</html>
HTML;

// ===========================
// STEP 7: Generate PNG
// ===========================
$output_dir = __DIR__ . '/output/';
if (!is_dir($output_dir)) mkdir($output_dir, 0777, true);

$filename    = "poster_" . time() . ".png";
$output_path = $output_dir . $filename;

try {
    Browsershot::html($html)
        ->windowSize($canvasWidth, $canvasHeight)
        ->deviceScaleFactor(8)
        ->scale(3)
        ->quality(100)
        ->addChromiumArguments(['force-device-scale-factor=4'])
        ->setChromePath("C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe")
        ->setNodeBinary("C:\\Program Files\\nodejs\\node.exe")
        ->setNpmBinary("C:\\Program Files\\nodejs\\npm.cmd")
        ->waitUntilNetworkIdle()
        ->save($output_path);
} catch (Exception $e) {
    showError("Poster generation failed.<br><br><code>" . htmlspecialchars($e->getMessage()) . "</code>");
}

// ===========================
// STEP 8: Result Page
// ===========================
$templateName = htmlspecialchars($formConfig['template_name']);
echo <<<RESULT
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Poster Ready — Dynamic Poster Generator</title>
    <link rel="icon" type="image/png" href="assets/logo.png">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f4f6fb;
            --surface: #ffffff;
            --border: #dde1ee;
            --accent: #5b4ef0;
            --accent2: #e8843a;
            --text: #1a1a2e;
            --muted: #6b7280;
            --success: #16a34a;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 20px 60px;
        }
        .success-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(74,222,128,0.1);
            border: 1px solid rgba(74,222,128,0.3);
            border-radius: 99px;
            padding: 6px 16px;
            font-size: 13px;
            font-weight: 600;
            color: var(--success);
            margin-bottom: 20px;
        }
        h1 {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            margin-bottom: 6px;
            text-align: center;
            color: var(--text);
        }
        .subtitle {
            color: var(--muted);
            font-size: 14px;
            margin-bottom: 36px;
            text-align: center;
        }
        .poster-wrap {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 28px;
            max-width: 480px;
            width: 100%;
        }
        .poster-wrap img {
            width: 100%;
            border-radius: 8px;
            display: block;
            animation: fadeIn 0.5s ease;
        }
        @keyframes fadeIn { from { opacity: 0; transform: scale(0.97); } to { opacity: 1; transform: scale(1); } }
        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            justify-content: center;
            max-width: 480px;
            width: 100%;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 13px 24px;
            border-radius: 9px;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: none;
            transition: all 0.2s;
            flex: 1;
            justify-content: center;
            min-width: 140px;
        }
        .btn:hover { transform: translateY(-2px); }
        .btn-primary {
            background: var(--accent);
            color: #fff;
            box-shadow: 0 4px 16px rgba(91,78,240,0.25);
        }
        .btn-primary:hover { box-shadow: 0 8px 24px rgba(91,78,240,0.38); }
        .btn-secondary {
            background: rgba(247,162,106,0.12);
            color: var(--accent2);
            border: 1.5px solid rgba(247,162,106,0.25);
        }
        .btn-secondary:hover { background: rgba(247,162,106,0.2); }
        .btn-ghost {
            background: var(--surface);
            color: var(--muted);
            border: 1.5px solid var(--border);
        }
        .btn-ghost:hover { color: var(--text); border-color: var(--muted); }
        footer {
            margin-top: 48px;
            font-size: 10px;
            color: #aab0c0;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="success-badge">✓ Poster Generated</div>
    <h1>Your Poster is Ready!</h1>
    <p class="subtitle">Template: $templateName</p>

    <div class="poster-wrap">
        <img src="output/$filename" alt="Generated Poster">
    </div>

    <div class="actions">
        <a href="output/$filename" download class="btn btn-primary">⬇ Download PNG</a>
        <form action="convert_to_pdf.php" method="POST" style="flex:1;min-width:140px;">
            <input type="hidden" name="png_path" value="output/$filename">
            <button type="submit" class="btn btn-secondary" style="width:100%;">📄 Export as PDF</button>
        </form>
        <a href="index.php" class="btn btn-ghost">← Make Another</a>
    </div>

    <footer>© 2026 Dynamic Poster Generator &nbsp;|&nbsp; Developed by Darshni S &nbsp;|&nbsp; v1.0</footer>
</body>
</html>
RESULT;
exit;
>>>>>>> 7696deadef5fc24f09be324e57b416dce8327d74
?>