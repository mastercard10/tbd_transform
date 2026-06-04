<?php
require 'vendor/autoload.php';
use Smalot\PdfParser\Parser;
header('Content-Type: application/json');

$response = [];

if (!empty($_FILES['pdf_file']['tmp_name'])) {
    $relativePath = $_POST['relative_path'] ?? $_FILES['pdf_file']['name'];
    $targetDir = __DIR__ . '/uploads/' . dirname($relativePath);

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $targetFile = $targetDir . '/' . basename($relativePath);

    if (move_uploaded_file($_FILES['pdf_file']['tmp_name'], $targetFile)) {
        // Exemple de traitement PDF
        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($targetFile);
            $text = $pdf->getText();

            $schoolName = cleanSchoolName(extractSchoolName($text));
            $finalFileName = ($schoolName ?: 'SansNom_' . uniqid()) . '.pdf';
            $finalPath = $targetDir . '/' . $finalFileName;

            rename($targetFile, $finalPath);

            $response = [
                'status' => 'success',
                'new_name' => $finalFileName
            ];
        } catch (\Exception $e) {
            $response = ['status' => 'error', 'message' => $e->getMessage()];
        }
    } else {
        $response = ['status' => 'error', 'message' => 'Échec upload'];
    }
} else {
    $response = ['status' => 'error', 'message' => 'Aucun fichier reçu'];
}

echo json_encode($response);

// Fonctions utilitaires
/*function extractSchoolName($text) {
    $lines = explode("\n", $text);
 //   print_r($lines);
    foreach ($lines as $i => $line) {
        $pos = mb_stripos($line, 'Secrétariat Général');
        print_r($pos);
        if ($pos !== false) {                
        /*    if (strlen($line) > 20){                
                $returnText = explode("Général", $line);
                return trim($returnText[1]);
                //print_r($returnText); 
            }        */ 
                
/*            print_r($text);       
           // return $lines[$i + 1];            
        }
    }
    return null;
}*/

function extractSchoolName($text) {
    // Remplacement des retours à la ligne universels
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $lines = array_map('trim', explode("\n", $text));
//    print_r($lines);

    foreach ($lines as $i => $line) {
        if (stripos($line, 'Secrétariat Général') !== false) {
            $after = trim(substr($line, stripos($line, 'Secrétariat Général') + strlen('Secrétariat Général')));
            if (!empty($after) && mb_strlen($after) > 3) {
                return $after;
            }

            if (isset($lines[$i + 11])) {
                $target = trim($lines[$i + 11]);
                if (!empty($target)
                    && stripos($target, 'Préscolaire') === false
                    && stripos($target, 'Général') === false
                    && stripos($target, 'TOGO') === false
                    && stripos($target, 'IESG') === false
                    && stripos($target, 'DRE') === false
                    && mb_strlen($target) !== 2
                    && mb_strlen($target) !== 17
                ) {
                    print_r(" target: " . $target);
                    return $target;
                }
            }

             // ==========================================
            // CAS 1 : Ligne immédiatement après
            // ==========================================
            if (isset($lines[$i + 1])) {
                $next = trim($lines[$i + 1]);
                if (!empty($next) && stripos($next, 'Préscolaire') === false && strlen($next) > 3) {
                //    print_r("next: " . $next);
                    return $next;
                }
            }

            if ($i > 1) {
                $prev = trim($lines[$i - 2]);
                $prev4 = trim($lines[$i - 4]);
            //    print_r("prev4: " . $prev4);
                if (!empty($prev) && stripos($prev, 'Préscolaire') === false && stripos($prev4, 'Primaire et Secondaire') === false && strlen($prev) > 3) {
                //    print_r(" prev: " . $prev);
                    return $prev;
                }
            } 
            
            if ($i > 1) {
                $prev = trim($lines[$i - 2]);
                $prev4 = trim($lines[$i - 4]);
             //   print_r("prev4: " . $prev4);
                if (!empty($prev) && stripos($prev, 'Préscolaire') === false && stripos($prev4, 'Ministère des Enseignements') === false && strlen($prev) > 3) {
                //    print_r(" prev: " . $prev);
                    return $prev;
                }
            }                            
          
           
        }
    }
    
    return null; // Retourne null si aucun cas n'a fonctionné
}

function cleanSchoolName($name) {
    if (empty($name)) return '';
    $name = preg_replace('/[\/\\\\\:\*\?\"\<\>\|]/', '', $name);
    $name = preg_replace('/^[\-\=\*\~\_\#\s]+|[\-\=\*\~\_\#\s]+$/', '', $name);
    return trim($name);
}
