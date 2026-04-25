<?php
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;

/**
 * Reads an Excel file and returns its rows as an array.
 * 
 * @param string $filePath The temporary path of the uploaded file
 * @param int $headerRowIndex The row index of the header (1-based, default 1)
 * @return array Asscociative array with 'success', 'data', and 'error' keys
 */
function parseExcelFile($filePath, $headerRowIndex = 1) {
    try {
        $spreadsheet = IOFactory::load($filePath);
        $worksheet = $spreadsheet->getActiveSheet();
        
        $highestRow = $worksheet->getHighestRow();
        $highestColumn = $worksheet->getHighestColumn();
        
        $data = [];
        
        // Loop through each row of the worksheet in turn
        for ($row = ($headerRowIndex + 1); $row <= $highestRow; ++$row) {
            $rowData = [];
            // Read a row of data into an array
            $rowDataArray = $worksheet->rangeToArray(
                'A' . $row . ':' . $highestColumn . $row,
                NULL,
                TRUE,
                FALSE
            );
            
            // Flatten the single-row array
            if (!empty($rowDataArray[0])) {
                $rowData = $rowDataArray[0];
            }
            
            // Check if row is empty (skip empty rows)
            $isEmpty = true;
            foreach ($rowData as $cell) {
                if ($cell !== null && $cell !== '') {
                    $isEmpty = false;
                    break;
                }
            }
            
            if (!$isEmpty) {
                $data[] = $rowData;
            }
        }
        
        return [
            'success' => true,
            'data' => $data
        ];
        
    } catch (SpreadsheetException $e) {
        return [
            'success' => false,
            'error' => 'Error loading file: ' . $e->getMessage()
        ];
    } catch (\Exception $e) {
        return [
            'success' => false,
            'error' => 'Unexpected error: ' . $e->getMessage()
        ];
    }
}
?>
