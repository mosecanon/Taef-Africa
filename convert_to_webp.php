<?php
/**
 * Convert all images in executive_summit/assets/images to WebP
 * Uses the same GD logic as PixelFlow
 */

declare(strict_types=1);

$sourceDir = __DIR__ . '/assets/images';
$quality = 80; // WebP quality (same as PixelFlow)

if (!is_dir($sourceDir)) {
    die("Source directory not found: $sourceDir\n");
}

$images = glob($sourceDir . '/*.{jpg,jpeg,png}', GLOB_BRACE);
if (empty($images)) {
    die("No images found in $sourceDir\n");
}

echo "Found " . count($images) . " images to convert\n\n";

$converted = 0;
$failed = 0;
$totalOriginal = 0;
$totalCompressed = 0;

foreach ($images as $imagePath) {
    $originalSize = filesize($imagePath);
    $totalOriginal += $originalSize;
    
    $ext = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION));
    $filename = pathinfo($imagePath, PATHINFO_FILENAME);
    $webpPath = $sourceDir . '/' . $filename . '.webp';
    
    // Skip if WebP already exists and is newer
    if (file_exists($webpPath) && filemtime($webpPath) >= filemtime($imagePath)) {
        echo "⏭  Skipping (already converted): $filename\n";
        continue;
    }
    
    // Create image resource based on type
    $image = null;
    switch ($ext) {
        case 'jpg':
        case 'jpeg':
            $image = @imagecreatefromjpeg($imagePath);
            break;
        case 'png':
            $image = @imagecreatefrompng($imagePath);
            if ($image) {
                // Preserve transparency for PNG
                imagepalettetotruecolor($image);
                imagealphablending($image, true);
                imagesavealpha($image, true);
            }
            break;
        default:
            echo "⚠ Unknown format: $imagePath\n";
            $failed++;
            continue;
    }
    
    if (!$image) {
        echo "❌ Failed to load: $filename\n";
        $failed++;
        continue;
    }
    
    // Convert to WebP
    $result = imagewebp($image, $webpPath, $quality);
    $compressedSize = file_exists($webpPath) ? filesize($webpPath) : 0;
    
    imagedestroy($image);
    
    if ($result && $compressedSize > 0) {
        $savings = round((1 - $compressedSize / $originalSize) * 100, 1);
        $totalCompressed += $compressedSize;
        $converted++;
        echo "✅ $filename: " . formatBytes($originalSize) . " → " . formatBytes($compressedSize) . " ({$savings}% savings)\n";
    } else {
        echo "❌ Conversion failed: $filename\n";
        $failed++;
    }
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "SUMMARY\n";
echo str_repeat("=", 60) . "\n";
echo "Converted: $converted\n";
echo "Failed: $failed\n";
echo "Total Original: " . formatBytes($totalOriginal) . "\n";
echo "Total Compressed: " . formatBytes($totalCompressed) . "\n";
if ($totalOriginal > 0) {
    $totalSavings = round((1 - $totalCompressed / $totalOriginal) * 100, 1);
    echo "Overall Savings: {$totalSavings}%\n";
}

function formatBytes(int $bytes): string {
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, 1) . ' ' . $units[$i];
}
