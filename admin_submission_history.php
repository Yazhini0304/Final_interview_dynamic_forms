<?php
require_once 'db.php';

$form_id = isset($_GET['form_id']) ? (int)$_GET['form_id'] : 0;
if ($form_id === 0) die("Missing Form ID.");


$form_name = "Unknown Form";
// Fetch Form Name
$name_stmt = $conn->prepare("SELECT form_name FROM forms WHERE id = ?");
$name_stmt->bind_param("i", $form_id);
$name_stmt->execute();
$name_result = $name_stmt->get_result();
if ($name_data = $name_result->fetch_assoc()) {
    $form_name = $name_data['form_name'];
}
$name_stmt->close();

// Fetch Form Responses
$responses = [];
$responses_sql = "SELECT id, submitted_at, user_id FROM form_responses WHERE form_id = ? ORDER BY submitted_at DESC";
$responses_stmt = $conn->prepare($responses_sql);
$responses_stmt->bind_param("i", $form_id);
$responses_stmt->execute();
$responses_result = $responses_stmt->get_result();

while($row = $responses_result->fetch_assoc()) {
    $responses[] = $row;
}
$responses_stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Submissions for <?php echo htmlspecialchars($form_name); ?></title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            padding: 40px; 
            background-color: #f7f9fc; 
        }
        .container { 
            max-width: 950px; 
            margin: 0 auto; 
            padding: 30px;
            background: white; 
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1); 
        }
        h1 { 
            color: #4f46e5; 
            margin-top: 0;
            border-bottom: 2px solid #eef2ff;
            padding-bottom: 10px;
        }
        .back-link { 
            display: inline-block; 
            margin-bottom: 20px; 
            color: #6b7280; 
            text-decoration: none;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            transition: background-color 0.2s;
        }
        .back-link:hover {
            background-color: #f3f4f6;
            color: #4b5563;
        }
       
        .response-table { 
            width: 100%; 
            border-collapse: separate; 
            border-spacing: 0;
            margin-top: 20px; 
            overflow: hidden; 
        }
        .response-table th, .response-table td { 
            padding: 12px 15px; 
            text-align: left; 
            border-bottom: 1px solid #e5e7eb; 
        }
        .response-table th { 
            background-color: #6366f1; 
            color: white; 
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.9em;
        }
        .response-table tr:last-child td {
            border-bottom: none; 
        }
        .response-table tbody tr:nth-child(even) {
            background-color: #f9fafb; 
        }
        .response-table tbody tr:hover {
            background-color: #f3f4f6; 
        }
      
        .view-btn {
            background-color: #10b981; 
            color: white;
            padding: 6px 12px;
            text-decoration: none;
            border-radius: 4px;
            font-size: 0.9em;
            display: inline-block;
        }
        .view-btn:hover {
            background-color: #059669;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1> Submissions for: <?php echo htmlspecialchars($form_name); ?></h1>
        
        <a href="admin_forms_list.php" class="back-link"> Back to Forms List</a>

        <hr style="border: 0; border-top: 1px solid #eef2ff; margin: 20px 0;">

        <?php if (!empty($responses)): ?>
            <table class="response-table">
                <thead>
                    <tr>
                        <th>Response ID</th>
                        <th>Submitted At</th>
                        <th>User ID</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($responses as $response): ?>
                        <tr>
                            <td><?php echo $response['id']; ?></td>
                            <td><?php echo date("Y-m-d H:i:s", strtotime($response['submitted_at'])); ?></td>
                            <td><?php echo $response['user_id'] ?? 'Guest'; ?></td>
                            <td>
                                <a href="view_response.php?response_id=<?php echo $response['id']; ?>" class="view-btn">
                                    View Details
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="text-align: center; padding: 20px; background-color: #fffbe6; border: 1px solid #ffecb3; border-radius: 4px;">
                No submissions have been recorded for this form yet.
            </p>
        <?php endif; ?>
    </div>
</body>
</html>