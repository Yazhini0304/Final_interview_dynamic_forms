<?php
require_once 'db.php'; 

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    die("Invalid request method.");
}
$form_id = (int)($_POST['form_id'] ?? 0); 
$form_name = trim($_POST['form_name'] ?? '');
$labels = $_POST['label'] ?? [];
$types = $_POST['type'] ?? [];
$required = $_POST['required'] ?? [];
$placeholders = $_POST['placeholder'] ?? [];
$sort_orders = $_POST['sort_order'] ?? [];
$options_map = $_POST['option_text'] ?? []; 

if (empty($form_name)) {
    die(" Error Saving Form! Form name is required.");
}

$conn->begin_transaction();

try {
    $conn->query('SET FOREIGN_KEY_CHECKS = 0');
    if ($form_id > 0) {
        $form_stmt = $conn->prepare("UPDATE forms SET form_name = ? WHERE id = ?");
        $form_stmt->bind_param("si", $form_name, $form_id);
        $form_stmt->execute();
        $form_stmt->close();
        $delete_fields_stmt = $conn->prepare("DELETE FROM form_fields WHERE form_id = ?");
        $delete_fields_stmt->bind_param("i", $form_id);
        $delete_fields_stmt->execute();
        $delete_fields_stmt->close();
        
    } else {
        $form_stmt = $conn->prepare("INSERT INTO forms (form_name) VALUES (?)");
        $form_stmt->bind_param("s", $form_name);
        $form_stmt->execute();
        $form_id = $conn->insert_id; 
        $form_stmt->close();
    }

    $field_stmt = $conn->prepare(
        "INSERT INTO form_fields (form_id, label, type, required, placeholder, sort_order) 
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $option_stmt = $conn->prepare(
        "INSERT INTO field_options (field_id, option_text) VALUES (?, ?)"
    );

    $field_count = count($labels);
    
    for ($i = 0; $i < $field_count; $i++) {
        
        $label = trim($labels[$i]);
        $type = $types[$i];
        $is_required = (int)($required[$i] ?? 0); 
        $placeholder = !empty($placeholders[$i]) ? trim($placeholders[$i]) : null;
        $sort_order = (int)($sort_orders[$i] ?? $i); 
       
        $field_stmt->bind_param(
            "issisi", 
            $form_id, $label, $type, $is_required, $placeholder, $sort_order
        );
        $field_stmt->execute();
        $field_id = $conn->insert_id;

       
        if (in_array($type, ['dropdown', 'radio', 'checkbox'])) {
            $current_field_index = (int)($sort_orders[$i] ?? $i); 

            if (isset($options_map[$current_field_index]) && is_array($options_map[$current_field_index])) {
                
                foreach ($options_map[$current_field_index] as $option_text) {
                    $opt_text = trim($option_text);
                    if (!empty($opt_text)) {
                        $option_stmt->bind_param("is", $field_id, $opt_text);
                        $option_stmt->execute();
                    }
                }
            }
        }
    }

    $field_stmt->close();
    $option_stmt->close();

    
    $conn->query('SET FOREIGN_KEY_CHECKS = 1');
    $conn->commit();
    
 
    echo "<h1> Form Configuration Saved!</h1>";
    echo "<p>The form '{$form_name}' (ID: {$form_id}) was successfully configured.</p>";
    
} catch (Exception $e) {
 
    $conn->query('SET FOREIGN_KEY_CHECKS = 1');
    $conn->rollback();
    
  
    echo "<h1>Error Saving Form!</h1>";
    echo "<p>An error occurred, and the form was not saved. Error details: " . $e->getMessage() . "</p>";
}

$conn->close();
?>