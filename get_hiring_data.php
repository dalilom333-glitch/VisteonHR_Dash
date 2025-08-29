<?php
header('Content-Type: application/json');
require_once 'vendor/autoload.php';
$credentialsFile = 'path/to/your/credentials.json';
$spreadsheetId = 'YOUR_SPREADSHEET_ID';
$range = 'Sheet1!A:Z';
try {
    $client = new Google_Client();
    $client->setApplicationName('Hiring Follow-up Dashboard');
    $client->setScopes([Google_Service_Sheets::SPREADSHEETS_READONLY]);
    $client->setAuthConfig($credentialsFile);

    $service = new Google_Service_Sheets($client);
    $response = $service->spreadsheets_values->get($spreadsheetId, $range);
    $values = $response->getValues();

    if (empty($values)) {
        echo json_encode(['error' => 'No data found.']);
        exit;
    }

    $header = array_shift($values);
    $data = [];
    foreach ($values as $row) {
        $rowData = [];
        foreach ($header as $index => $heading) {
            $rowData[$heading] = isset($row[$index]) ? $row[$index] : '';
        }
        $data[] = $rowData;
    }

    echo json_encode($data);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>