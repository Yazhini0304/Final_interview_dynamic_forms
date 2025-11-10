<?php
require_once 'db.php'; 

$sql = "
    SELECT 
        f.id, 
        f.form_name, 
        f.created_at,
        COUNT(r.id) AS submission_count
    FROM forms f
    LEFT JOIN form_responses r ON f.id = r.form_id
    GROUP BY f.id, f.form_name, f.created_at 
    ORDER BY f.created_at DESC
";
$result = $conn->query($sql);

$forms = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $forms[] = $row;
    }
}
$conn->close(); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Dynamic Forms</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 40px; background-color: #f7f9fc; }
        .container { max-width: 900px; margin: 0 auto; padding: 30px; background: white; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        h1 { color: #1e3a8a; }
        .top-actions { margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .create-btn { padding: 10px 20px; background-color: #10b981; color: white; text-decoration: none; border-radius: 5px; font-weight: bold; }
        .forms-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .forms-table th, .forms-table td { border: 1px solid #e5e7eb; padding: 12px; text-align: left; }
        .forms-table th { background-color: #f3f4f6; color: #374151; }
        .forms-table tr:nth-child(even) { background-color: #f9fafb; }
        .edit-btn { background-color: #3b82f6; color: white; padding: 6px 12px; text-decoration: none; border-radius: 3px; margin-right: 5px; font-size: 0.9em; }
        .responses-btn { background-color: #6b7280; color: white; padding: 6px 12px; text-decoration: none; border-radius: 3px; font-size: 0.9em; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Manage Dynamic Forms</h1>

        <div class="top-actions">
            <a href="admin_dashboard.php?form_id=0"> Back to dashboard</a>
        </div>

        <div class="top-actions">
            <h2>Existing Forms</h2>
            <a href="admin_build_form.html?form_id=0" class="create-btn"> Create New Form</a>
        </div>
        
        <hr>

        <?php if (!empty($forms)): ?>
            <table class="forms-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Form Name</th>
                        <th>Submissions</th>
                        <th>Created Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($forms as $form): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($form['id']); ?></td>
                            <td><?php echo htmlspecialchars($form['form_name']); ?></td>
                            <td><?php echo htmlspecialchars($form['submission_count']); ?></td>
                            <td><?php echo date("Y-m-d", strtotime($form['created_at'])); ?></td>
                            <td>
                                <a href="admin_edit_form.php?form_id=<?php echo htmlspecialchars($form['id']); ?>" class="edit-btn">
                                    Edit/Update 
                                </a>
                                
                                <a href="admin_submission_history.php?form_id=<?php echo htmlspecialchars($form['id']); ?>" class="responses-btn">
                                    View Responses 
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No forms have been created yet. Use the button above to start building!</p>
        <?php endif; ?>
    </div>
</body>
</html>