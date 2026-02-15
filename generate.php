<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Composer autoload
if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
    die("Error: Composer dependencies missing. Run: composer install");
}
require_once __DIR__ . '/vendor/autoload.php';

use Spatie\Browsershot\Browsershot;

// Ensure POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request.");
}

// ===========================
// STEP 1: Get Selected Template
// ===========================
$template = isset($_POST['template']) ? $_POST['template'] : '';
if (empty($template)) {
    die("Error: No template selected.");
}

$templateDir = __DIR__ . "/templates/$template/";
$templatePngPath = $templateDir . "$template.png";
$formJsonPath = $templateDir . "form.json";
$layoutJsonPath = $templateDir . "layout.json";

// Validate template files exist
if (!file_exists($templatePngPath)) {
    die("Error: Template PNG not found: $templatePngPath");
}

if (!file_exists($formJsonPath)) {
    die("Error: Form configuration not found: $formJsonPath");
}

if (!file_exists($layoutJsonPath)) {
    die("Error: Layout configuration not found: $layoutJsonPath");
}

// ===========================
// STEP 2: Load JSON Configurations
// ===========================
$formConfig = json_decode(file_get_contents($formJsonPath), true);
$layoutConfig = json_decode(file_get_contents($layoutJsonPath), true);

if (!$formConfig || !$layoutConfig) {
    die("Error: Failed to parse template JSON files.");
}

// ===========================
// STEP 3: Retrieve Form Data Dynamically
// ===========================
$formData = [];
foreach ($formConfig['form_fields'] as $field) {
    if ($field['type'] === 'file') {
        continue; // Handle files separately
    }
    
    $fieldName = $field['name'];
    $value = isset($_POST[$fieldName]) ? $_POST[$fieldName] : '';
    
    // Apply nl2br for textarea fields
    if ($field['type'] === 'textarea') {
        $formData[$fieldName] = nl2br(htmlspecialchars($value));
    } else {
        $formData[$fieldName] = htmlspecialchars($value);
    }
}

// ===========================
// STEP 4: Handle File Uploads Dynamically
// ===========================
$uploadedFiles = [];

foreach ($formConfig['form_fields'] as $field) {
    if ($field['type'] === 'file') {
        $fieldName = $field['name'];
        
        if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
            if ($field['required']) {
                die("Error: Required file '$fieldName' is missing or upload failed.");
            }
            continue;
        }
        
        $upload_dir = __DIR__ . '/uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_tmp = $_FILES[$fieldName]['tmp_name'];
        $file_name = time() . '_' . basename($_FILES[$fieldName]['name']);
        $file_path = $upload_dir . $file_name;
        
        move_uploaded_file($file_tmp, $file_path);
        
        // Embed as base64
        $file_base64 = base64_encode(file_get_contents($file_path));
        $file_mime = mime_content_type($file_path);
        $uploadedFiles[$fieldName] = "data:$file_mime;base64,$file_base64";
    }
}

// ===========================
// STEP 5: Embed Template Background
// ===========================
$template_base64 = base64_encode(file_get_contents($templatePngPath));
$template_embedded = "data:image/png;base64,$template_base64";

// ===========================
// STEP 6: Build HTML Dynamically from Layout JSON
// ===========================

// NEW: Extract typography configuration
$typography = isset($layoutConfig['typography']) ? $layoutConfig['typography'] : [];
$typographyDefaults = isset($typography['defaults']) ? $typography['defaults'] : [];
$typographyPresets = isset($typography['presets']) ? $typography['presets'] : [];

/**
 * NEW: Helper function - Convert camelCase to kebab-case
 */
function camelToKebab($string) {
    return strtolower(preg_replace('/([a-z])([A-Z])/', '$1-$2', $string));
}

/**
 * NEW: Get final merged styles for text elements (defaults → preset → field style)
 */
function getFinalTypographyStyles($element, $defaults, $presets) {
    // Start with defaults
    $finalStyles = $defaults;
    
    // Apply preset if specified
    if (isset($element['typography']) && isset($presets[$element['typography']])) {
        $finalStyles = array_merge($finalStyles, $presets[$element['typography']]);
    }
    
    // Apply field-specific style overrides
    if (isset($element['style'])) {
        $finalStyles = array_merge($finalStyles, $element['style']);
    }
    
    return $finalStyles;
}

/**
 * UPDATED: Generate inline CSS style from layout configuration
 * Now includes typography system support
 */
function generateInlineStyle($element, $typographyDefaults, $typographyPresets) {
    $styles = [];
    
    // Position
    if (isset($element['position'])) {
        $styles[] = "position: absolute";
        if (isset($element['position']['top'])) {
            $styles[] = "top: {$element['position']['top']}px";
        }
        if (isset($element['position']['left'])) {
            $styles[] = "left: {$element['position']['left']}px";
        }
    }
    
    // Dimensions
    if (isset($element['dimensions'])) {
        if (isset($element['dimensions']['width'])) {
            $styles[] = "width: {$element['dimensions']['width']}px";
        }
        if (isset($element['dimensions']['height'])) {
            $styles[] = "height: {$element['dimensions']['height']}px";
        }
    }
    
    // NEW: For text elements, merge typography styles
    if ($element['type'] === 'text' && !empty($typographyDefaults)) {
        $finalStyles = getFinalTypographyStyles($element, $typographyDefaults, $typographyPresets);
        
        // Convert typography styles to CSS
        foreach ($finalStyles as $key => $value) {
            $cssKey = camelToKebab($key);
            
            // Add 'px' to numeric values where needed
            if (in_array($key, ['fontSize', 'letterSpacing']) && is_numeric($value)) {
                $value .= 'px';
            }
            
            // Handle padding (could be "10px 15px" or just numeric)
            if ($key === 'padding') {
                if (is_numeric($value)) {
                    $value .= 'px';
                }
            }
            
            // Handle wordWrap boolean
            if ($key === 'wordWrap') {
                if ($value === true) {
                    $styles[] = "word-wrap: break-word";
                }
                continue;
            }
            
            $styles[] = "$cssKey: $value";
        }
    } 
    // FALLBACK: Original style handling for elements without typography
    elseif (isset($element['style'])) {
        $style = $element['style'];
        
        if (isset($style['fontSize'])) {
            $styles[] = "font-size: {$style['fontSize']}px";
        }
        if (isset($style['fontWeight'])) {
            $styles[] = "font-weight: {$style['fontWeight']}";
        }
        if (isset($style['color'])) {
            $styles[] = "color: {$style['color']}";
        }
        if (isset($style['lineHeight'])) {
            $styles[] = "line-height: {$style['lineHeight']}";
        }
        if (isset($style['objectFit'])) {
            $styles[] = "object-fit: {$style['objectFit']}";
        }
        // NEW: Border radius support (for circular images)
        if (isset($style['borderRadius'])) {
            $styles[] = "border-radius: {$style['borderRadius']}";
        }
        // NEW: Border support
        if (isset($style['border'])) {
            $styles[] = "border: {$style['border']}";
        }
        // NEW: Box shadow support
        if (isset($style['boxShadow'])) {
            $styles[] = "box-shadow: {$style['boxShadow']}";
        }
        if (isset($style['wordWrap']) && $style['wordWrap']) {
            $styles[] = "word-wrap: break-word";
        }
    }
    
    // NEW: Add box-sizing and overflow for better text rendering
    if ($element['type'] === 'text') {
        $styles[] = "box-sizing: border-box";
        $styles[] = "overflow: hidden";
    }
    
    return implode('; ', $styles);
}

/**
 * UPDATED: Build content HTML from layout configuration
 * Now passes typography configuration to generateInlineStyle
 */
function buildContentHtml($layoutConfig, $formData, $uploadedFiles, $typographyDefaults, $typographyPresets) {
    $html = '';
    
    foreach ($layoutConfig['elements'] as $elementName => $element) {
        $style = generateInlineStyle($element, $typographyDefaults, $typographyPresets);
        
        if ($element['type'] === 'image') {
            // Handle image elements
            $fieldName = str_replace('_img', '', $elementName);
            if (isset($uploadedFiles[$fieldName])) {
                $html .= "<img src=\"{$uploadedFiles[$fieldName]}\" style=\"$style\">\n";
            } elseif (isset($uploadedFiles[$elementName])) {
                $html .= "<img src=\"{$uploadedFiles[$elementName]}\" style=\"$style\">\n";
            }
        } elseif ($element['type'] === 'static_text') {
            // Handle static text elements
            $content = $element['content'] ?? '';
            $html .= "<div style=\"$style\">$content</div>\n";
        } elseif ($element['type'] === 'text') {
            // Handle dynamic text elements
            $fieldName = $elementName;
            if (isset($formData[$fieldName])) {
                $content = $formData[$fieldName];
                $html .= "<div style=\"$style\">$content</div>\n";
            }
        }
    }
    
    return $html;
}

$contentHtml = buildContentHtml($layoutConfig, $formData, $uploadedFiles, $typographyDefaults, $typographyPresets);

// Build complete HTML
$canvasWidth = $layoutConfig['canvas']['width'];
$canvasHeight = $layoutConfig['canvas']['height'];

$html = <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">

<!-- NEW: Google Fonts for Typography System -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">

<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    body {
        margin: 0;
        padding: 0;
        font-family: Arial, Helvetica, sans-serif;
        width: {$canvasWidth}px;
        height: {$canvasHeight}px;
        overflow: hidden;
    }
    .poster-container {
        position: relative;
        width: {$canvasWidth}px;
        height: {$canvasHeight}px;
        overflow: hidden;
    }
    .background {
        position: absolute;
        top: 0;
        left: 0;
        width: {$canvasWidth}px;
        height: {$canvasHeight}px;
        z-index: 0;
    }
    .content {
        position: relative;
        z-index: 1;
    }
</style>
</head>
<body>

<div class="poster-container">
    <img src="$template_embedded" class="background">
    <div class="content">
        $contentHtml
    </div>
</div>

</body>
</html>
HTML;

// ===========================
// STEP 7: Generate PNG using Browsershot
// ===========================
$output_dir = __DIR__ . '/output/';
if (!is_dir($output_dir)) mkdir($output_dir, 0777, true);

$filename = "poster_" . time() . ".png";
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
        ->waitUntilNetworkIdle()  // NEW: Wait for Google Fonts to load
        ->save($output_path);

} catch (Exception $e) {
    die("PNG generation failed: " . $e->getMessage());
}

// ===========================
// STEP 8: Show Preview + Download/Convert Buttons
// ===========================
echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 40px;
            background: #f5f5f5;
        }
        .result-container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h2 {
            color: #333;
            margin-bottom: 10px;
        }
        .template-name {
            color: #666;
            margin-bottom: 20px;
        }
        img {
            max-width: 100%;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        button, a {
            display: inline-block;
            padding: 12px 24px;
            margin-right: 10px;
            margin-top: 10px;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s;
        }
        .btn-download {
            background: #3498db;
            color: white;
        }
        .btn-download:hover {
            background: #2980b9;
        }
        .btn-pdf {
            background: #e74c3c;
            color: white;
        }
        .btn-pdf:hover {
            background: #c0392b;
        }
        .btn-back {
            background: #95a5a6;
            color: white;
        }
        .btn-back:hover {
            background: #7f8c8d;
        }
    </style>
</head>
<body>
    <div class='result-container'>
        <h2>✅ Poster Generated Successfully!</h2>
        <p class='template-name'>Template: {$formConfig['template_name']}</p>
        
        <img src='output/$filename' alt='Generated Poster'>
        
        <div>
            <a href='output/$filename' download class='btn-download'>📥 Download PNG</a>
            
            <form action='convert_to_pdf.php' method='POST' style='display:inline;'>
                <input type='hidden' name='png_path' value='output/$filename'>
                <button type='submit' class='btn-pdf'>📄 Convert to PDF</button>
            </form>
            
            <a href='index.php' class='btn-back'>🔙 Create Another</a>
        </div>
    </div>
</body>
</html>";

exit;
?>