<?php
// include('../connect.php');

// $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
// $type = ($_GET['type'] === 'new') ? 'new_data' : 'old_data';

// $query = mysqli_query($connect, "SELECT $type FROM audit_logs WHERE log_id = $id");

// if ($row = mysqli_fetch_assoc($query)) {
//     $json = json_decode($row[$type], true);
//     echo "<!DOCTYPE html><html><head><title>View " . ucfirst($type) . "</title>
//           <style>body { font-family: monospace; padding: 20px; background: #f9f9f9; }
//           pre { background: #fff; padding: 15px; border: 1px solid #ccc; }</style></head><body>";
//     echo "<h3>" . ucfirst($type) . " Data</h3><pre>" . json_encode($json, JSON_PRETTY_PRINT) . "</pre>";
//     echo "</body></html>";
// } else {
//     echo "Data not found.";
// }
?>
<?php
include('../connect.php');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$type = ($_GET['type'] === 'new') ? 'new_data' : 'old_data';

$query = mysqli_query($connect, "SELECT $type FROM audit_logs WHERE log_id = $id");

if ($row = mysqli_fetch_assoc($query)) {
    header('Content-Type: application/json');
    echo $row[$type];
} else {
    http_response_code(404);
    echo json_encode(["error" => "Data not found"]);
}

