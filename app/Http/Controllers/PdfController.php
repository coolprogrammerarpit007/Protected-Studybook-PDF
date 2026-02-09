<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use TCPDF;

class PdfController extends Controller
{
    private $imgWidth = 1240;
    private $imgHeight = 1754;
    private $fontSize = 24;
    private $lineHeight = 40;
    private $margin = 50;

    public function show(Request $request): Response
    {
        // 1. Clean the input text to remove "Wikipedia Junk"
        $rawContent = $request->input('content', "Default content...");
        $cleanText = $this->cleanText($rawContent);

        $fontPath = public_path('arial.ttf');
        if (!file_exists($fontPath)) {
            return response("Error: arial.ttf not found.", 500);
        }

        // 2. Generate the Images (Visual Layer)
        $pages = $this->createPages($cleanText, $fontPath);

        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetPrintHeader(false);
        $pdf->SetPrintFooter(false);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(true, 0);

        foreach ($pages as $pageData) {
            $pdf->AddPage();

            // A. Add the Image (Visual Layer)
            // 210x297 is A4 size. We place it on top.
            $pdf->Image('@' . $pageData['image'], 0, 0, 210, 297, 'PNG');

            // B. Add the Invisible Text (Data Layer)
            // We set the text color to white (invisible on white paper) 
            // or very transparent so users can select it but not see it doubles.
            $pdf->SetTextColor(255, 255, 255); // White text (invisible)
            
            // Or use standard text mode with 0 opacity if supported, 
            // but white text behind image is the most reliable trick.
            
            // We write the text exactly where it appears on the image.
            // Note: syncing exact lines is hard, so we dump the text hidden on the page.
            // This allows "Select All -> Copy" to work, even if highlighting is slightly off.
            $pdf->SetFont('helvetica', '', 1); // Tiny font to not mess up layout
            $pdf->SetXY(0, 0);
            $pdf->Write(0, $pageData['text']);
        }

        $ownerPassword = hash('sha256', (string) config('app.key'));
        // We MUST allow 'copy' for this to work
        $pdf->SetProtection(['print', 'copy'], '', $ownerPassword);

        return response($pdf->Output('protected_ocr.pdf', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="protected.pdf"',
        ]);
    }

    /**
     * Cleans "dirty" text from web sources
     */
    private function cleanText($text)
    {
        // 1. Replace HTML non-breaking spaces
        $text = str_replace('&nbsp;', ' ', $text);
        $text = html_entity_decode($text);
        
        // 2. Remove invisible control characters (keep newlines)
        $text = preg_replace('/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/', '', $text);
        
        return strip_tags($text);
    }

    private function createPages($fullText, $font)
    {
        // (This logic remains the same as previous step, 
        //  but we now return both the Image AND the Text for that page)
        
        $lines = $this->wrapTextToLines($fullText, $font, $this->imgWidth - ($this->margin * 2));
        $linesPerPage = floor(($this->imgHeight - ($this->margin * 2)) / $this->lineHeight);
        $chunks = array_chunk($lines, $linesPerPage);
        
        $pages = [];

        foreach ($chunks as $pageLines) {
            $imgBlob = $this->renderPageImage($pageLines, $font);
            // Join lines back together so we can put them in the hidden layer
            $pageText = implode("\n", $pageLines); 
            
            $pages[] = [
                'image' => $imgBlob,
                'text'  => $pageText
            ];
        }

        return $pages;
    }

    // ... (Keep renderPageImage and wrapTextToLines exactly as they were) ...
    // Note: Re-paste the 'renderPageImage' and 'wrapTextToLines' functions 
    // from the previous response here to complete the class.
    
    private function renderPageImage($lines, $font) { /* ... same as before ... */ 
        $im = imagecreatetruecolor($this->imgWidth, $this->imgHeight);
        $white = imagecolorallocate($im, 255, 255, 255);
        $black = imagecolorallocate($im, 0, 0, 0);
        imagefilledrectangle($im, 0, 0, $this->imgWidth, $this->imgHeight, $white);
        $y = $this->margin + $this->fontSize;
        foreach ($lines as $line) {
            imagettftext($im, $this->fontSize, 0, $this->margin, $y, $black, $font, $line);
            $y += $this->lineHeight;
        }
        ob_start();
        imagepng($im);
        $data = ob_get_clean();
        imagedestroy($im);
        return $data;
    }

    // private function wrapTextToLines($text, $font, $maxWidth) { /* ... same as before ... */
    //     $words = explode(' ', $text);
    //     $lines = [];
    //     $currentLine = '';
    //     foreach ($words as $word) {
    //         $testLine = $currentLine . ($currentLine ? ' ' : '') . $word;
    //         $bbox = imagettfbbox($this->fontSize, 0, $font, $testLine);
    //         $width = $bbox[2] - $bbox[0];
    //         if ($width > $maxWidth) {
    //             if (!empty($currentLine)) $lines[] = $currentLine;
    //             $currentLine = $word;
    //         } else {
    //             $currentLine = $testLine;
    //         }
    //     }
    //     if (!empty($currentLine)) $lines[] = $currentLine;
    //     return $lines;
    // }


    /**
     * Calculates line breaks, respecting Paragraphs and Word Wrapping
     */
    private function wrapTextToLines($text, $font, $maxWidth)
    {
        // 1. Standardize all line endings to \n
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        // 2. Split text into Paragraphs first (instead of just spaces)
        $paragraphs = explode("\n", $text);
        $lines = [];

        foreach ($paragraphs as $paragraph) {
            // If it's an empty line (paragraph break), add a blank space
            if (trim($paragraph) === '') {
                $lines[] = ''; 
                continue; 
            }

            // 3. Now wrap the words INSIDE this paragraph
            $words = explode(' ', $paragraph);
            $currentLine = '';

            foreach ($words as $word) {
                // Check if adding this word exceeds the width
                $testLine = $currentLine . ($currentLine ? ' ' : '') . $word;
                $bbox = imagettfbbox($this->fontSize, 0, $font, $testLine);
                $width = $bbox[2] - $bbox[0];

                if ($width > $maxWidth) {
                    // If too wide, save current line and start a new one
                    if (!empty($currentLine)) {
                        $lines[] = $currentLine;
                    }
                    $currentLine = $word;
                } else {
                    $currentLine = $testLine;
                }
            }
            // Add the last line of the paragraph
            if (!empty($currentLine)) {
                $lines[] = $currentLine;
            }
        }

        return $lines;
    }
}