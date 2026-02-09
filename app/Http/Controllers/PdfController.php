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
        // Clean the input text to remove 
        $rawContent = $request->input('content', "Default content...");
        $cleanText = $this->cleanText($rawContent);

        $fontPath = public_path('arial.ttf');
        if (!file_exists($fontPath)) {
            return response("Error: arial.ttf not found.", 500);
        }

        // Generate the Images 
        $pages = $this->createPages($cleanText, $fontPath);

        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetPrintHeader(false);
        $pdf->SetPrintFooter(false);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(true, 0);

        foreach ($pages as $pageData) {
            $pdf->AddPage();

            
            $pdf->Image('@' . $pageData['image'], 0, 0, 210, 297, 'PNG');

            $pdf->SetTextColor(255, 255, 255); 
            
            $pdf->SetFont('helvetica', '', 1); 
            $pdf->SetXY(0, 0);
            $pdf->Write(0, $pageData['text']);
        }

        $ownerPassword = hash('sha256', (string) config('app.key'));
       
        $pdf->SetProtection(['print', 'copy'], '', $ownerPassword);

        return response($pdf->Output('protected_ocr.pdf', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="protected.pdf"',
        ]);
    }

    /**
     * Cleans "dirty" text from web sources
     */
    // private function cleanText($text)
    // {
    //     // Replace HTML non-breaking spaces
    //     $text = str_replace('&nbsp;', ' ', $text);
    //     $text = html_entity_decode($text);
        
       
    //     $text = preg_replace('/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/', '', $text);
        
    //     return strip_tags($text);
    // }


    /**
     * Cleans HTML but preserves visual structure (Newlines & Bullets)
     */
    private function cleanText($text)
    {
        // 1. Add newlines after closing paragraph/header tags
        // This ensures "Paragraph 1" and "Paragraph 2" don't merge.
        $text = str_replace(
            ['</p>', '</div>', '</h1>', '</h2>', '</h3>', '</h4>', '<br>', '<br />'], 
            "\n", 
            $text
        );

        // 2. Handle Lists: Add a newline and a Bullet Point (•) for each item
        $text = str_replace('<li>', "\n • ", $text);
        
        // 3. Add extra spacing for closing lists
        $text = str_replace(['</ul>', '</ol>'], "\n", $text);

        // 4. Now strip all remaining tags (like <b>, <i>, <span>)
        $text = strip_tags($text);

        // 5. Decode entities (changes &amp; to &)
        $text = html_entity_decode($text);
        
        return $text;
    }

    private function createPages($fullText, $font)
    {
        
        
        $lines = $this->wrapTextToLines($fullText, $font, $this->imgWidth - ($this->margin * 2));
        $linesPerPage = floor(($this->imgHeight - ($this->margin * 2)) / $this->lineHeight);
        $chunks = array_chunk($lines, $linesPerPage);
        
        $pages = [];

        foreach ($chunks as $pageLines) {
            $imgBlob = $this->renderPageImage($pageLines, $font);
            
            $pageText = implode("\n", $pageLines); 
            
            $pages[] = [
                'image' => $imgBlob,
                'text'  => $pageText
            ];
        }

        return $pages;
    }

    
    
    private function renderPageImage($lines, $font) { 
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