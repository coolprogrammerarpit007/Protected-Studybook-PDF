<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use TCPDF;

class PdfController extends Controller
{
    // 1. Accept dynamic text
    private function generateRawImageString($textString)
    {
        if (!function_exists('imagecreatetruecolor')) {
            return false;
        }

        // --- Dynamic Height Calculation ---
        // Estimate height: 30 pixels per line (approx) + 50px padding
        // This removes the huge empty white space at the bottom of the image
        $lines = substr_count($textString, "\n") + ceil(strlen($textString) / 60); 
        $width = 800;
        $height = max(100, ($lines * 40) + 100); 

        $image = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        
        // Fill background
        imagefilledrectangle($image, 0, 0, $width, $height, $white);

        $font = public_path('arial.ttf'); 

        if (file_exists($font)) {
            // Write text with word wrapping
            // (FontSize 20, Angle 0, X 20, Y 50)
            $this->imagettftext_break($image, 20, 0, 20, 50, $black, $font, $textString, $width - 40);
        } else {
            imagestring($image, 5, 20, 20, "Font missing. Text: " . substr($textString, 0, 50), $black);
        }

        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();
        imagedestroy($image);

        return $png;
    }

    // Helper to wrap text automatically so it fits the image width
    private function imagettftext_break($image, $size, $angle, $x, $y, $color, $font, $text, $width) {
        $words = explode(' ', strip_tags($text)); // Strip HTML tags for clean text
        $line = '';
        foreach ($words as $word) {
            $box = imagettfbbox($size, $angle, $font, $line . $word);
            if ($box[2] > $width) {
                imagettftext($image, $size, $angle, $x, $y, $color, $font, $line);
                $line = $word . " ";
                $y += 40; // Line height
            } else {
                $line .= $word . " ";
            }
        }
        imagettftext($image, $size, $angle, $x, $y, $color, $font, $line);
    }

    // 2. Accept Request to make it dynamic
    public function show(Request $request): Response
    {
        // Get content from URL query ?content=... or use default
        $dynamicContent = $request->input('content', "Default Content: Munjal started acting as a child...");

        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        
        // --- Limit White Space (PDF Settings) ---
        $pdf->SetPrintHeader(false);
        $pdf->SetPrintFooter(false);
        // Set margins to 0 to remove white borders
        $pdf->SetMargins(0, 0, 0); 
        $pdf->SetAutoPageBreak(true, 0);
        $pdf->AddPage();

        // Generate image with the dynamic content
        $imageData = $this->generateRawImageString($dynamicContent);

        if ($imageData !== false) {
            // Place image at X=0, Y=0 to remove top/left white space
            // The '0' for width/height means "calculate automatically"
            $pdf->Image('@' . $imageData, 0, 0, 210, 0, 'PNG'); 
        } else {
            $pdf->Write(0, 'Failed to generate image.', '', 0, 'L', true, 0, false, false, 0);
        }

        $ownerPassword = hash('sha256', (string) config('app.key'));
        $pdf->SetProtection([], '', $ownerPassword);

        $content = $pdf->Output('protected.pdf', 'S');

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="protected.pdf"',
        ]);
    }
}