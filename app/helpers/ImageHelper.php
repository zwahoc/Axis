<?php
namespace App\Helpers;

/**
 * ImageHelper Class
 * Handles image conversion to binary data for LONGBLOB storage
 */
class ImageHelper {
    
    /**
     * Convert uploaded file to binary data
     * 
     * @param array $file - $_FILES array element
     * @return array - ['success' => bool, 'data' => binary string or 'error' => message]
     */
    public static function fileToBinary($file) {
        // Check if file exists
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['success' => false, 'error' => 'No file uploaded'];
        }
        
        // Validate file type
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $allowedTypes)) {
            return ['success' => false, 'error' => 'Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed'];
        }
        
        // Validate file size (default max 5MB)
        if ($file['size'] > 5 * 1024 * 1024) {
            return ['success' => false, 'error' => 'File size exceeds 5MB limit'];
        }
        
        // Read file as binary data
        $binaryData = file_get_contents($file['tmp_name']);
        
        if ($binaryData === false) {
            return ['success' => false, 'error' => 'Failed to read file'];
        }
        
        return [
            'success' => true,
            'data' => $binaryData,
            'mime_type' => $mimeType,
            'size' => $file['size']
        ];
    }
    
    /**
     * Convert file path to binary data
     * 
     * @param string $filePath - Path to image file
     * @return array - ['success' => bool, 'data' => binary string or 'error' => message]
     */
    public static function pathToBinary($filePath) {
        // Check if file exists
        if (!file_exists($filePath)) {
            return ['success' => false, 'error' => 'File not found'];
        }
        
        // Validate file type
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $filePath);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $allowedTypes)) {
            return ['success' => false, 'error' => 'Invalid file type'];
        }
        
        // Read file as binary data
        $binaryData = file_get_contents($filePath);
        
        if ($binaryData === false) {
            return ['success' => false, 'error' => 'Failed to read file'];
        }
        
        return [
            'success' => true,
            'data' => $binaryData,
            'mime_type' => $mimeType,
            'size' => filesize($filePath)
        ];
    }
    
    /**
     * Convert base64 encoded image to binary
     * 
     * @param string $base64String - Base64 encoded image string (with or without data URI prefix)
     * @return array - ['success' => bool, 'data' => binary string or 'error' => message]
     */
    public static function base64ToBinary($base64String) {
        // Remove data URI prefix if present (e.g., "data:image/png;base64,")
        if (strpos($base64String, 'data:image') === 0) {
            $base64String = preg_replace('/^data:image\/\w+;base64,/', '', $base64String);
        }
        
        // Decode base64 string
        $binaryData = base64_decode($base64String, true);
        
        if ($binaryData === false) {
            return ['success' => false, 'error' => 'Invalid base64 string'];
        }
        
        // Detect MIME type from binary data
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_buffer($finfo, $binaryData);
        finfo_close($finfo);
        
        // Validate image type
        if (strpos($mimeType, 'image/') !== 0) {
            return ['success' => false, 'error' => 'Data is not a valid image'];
        }
        
        return [
            'success' => true,
            'data' => $binaryData,
            'mime_type' => $mimeType,
            'size' => strlen($binaryData)
        ];
    }
    
    /**
     * Convert binary data to base64 for display
     * 
     * @param string $binaryData - Binary image data
     * @param string $mimeType - MIME type (optional, will be detected if not provided)
     * @return string - Base64 data URI string for use in <img> src
     */
    public static function binaryToBase64($binaryData, $mimeType = null) {
        if (empty($binaryData)) {
            return '';
        }
        
        // Detect MIME type if not provided
        if ($mimeType === null) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_buffer($finfo, $binaryData);
            finfo_close($finfo);
        }
        
        // Convert to base64 and create data URI
        $base64 = base64_encode($binaryData);
        return "data:$mimeType;base64,$base64";
    }
    
    /**
     * Get MIME type from binary data
     * 
     * @param string $binaryData - Binary image data
     * @return string - MIME type
     */
    public static function getMimeType($binaryData) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_buffer($finfo, $binaryData);
        finfo_close($finfo);
        return $mimeType;
    }
    
    /**
     * Validate and resize image if needed (optional enhancement)
     * 
     * @param string $binaryData - Binary image data
     * @param int $maxWidth - Maximum width
     * @param int $maxHeight - Maximum height
     * @return array - ['success' => bool, 'data' => binary string or 'error' => message]
     */
    public static function resizeImage($binaryData, $maxWidth = 800, $maxHeight = 800) {
        // Create image from binary data
        $image = imagecreatefromstring($binaryData);
        
        if ($image === false) {
            return ['success' => false, 'error' => 'Failed to create image from binary data'];
        }
        
        $width = imagesx($image);
        $height = imagesy($image);
        
        // Calculate new dimensions
        if ($width <= $maxWidth && $height <= $maxHeight) {
            // No resize needed
            imagedestroy($image);
            return ['success' => true, 'data' => $binaryData];
        }
        
        $ratio = min($maxWidth / $width, $maxHeight / $height);
        $newWidth = round($width * $ratio);
        $newHeight = round($height * $ratio);
        
        // Create new image
        $newImage = imagecreatetruecolor($newWidth, $newHeight);
        
        // Preserve transparency for PNG and GIF
        imagealphablending($newImage, false);
        imagesavealpha($newImage, true);
        
        // Resize
        imagecopyresampled($newImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        
        // Convert back to binary
        ob_start();
        imagepng($newImage, null, 9); // Use PNG for quality
        $resizedBinary = ob_get_clean();
        
        imagedestroy($image);
        imagedestroy($newImage);
        
        return [
            'success' => true,
            'data' => $resizedBinary,
            'mime_type' => 'image/png',
            'size' => strlen($resizedBinary)
        ];
    }
}
?>
