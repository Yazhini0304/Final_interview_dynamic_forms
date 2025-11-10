<?php
@require_once 'db.php'; 

$form_id = isset($_GET['form_id']) ? (int)$_GET['form_id'] : 0;
$form_name = '';
$existing_fields = [];
$mode = $form_id > 0 ? 'Edit' : 'Create'; 
$page_title = $mode === 'Edit' ? 'Edit Dynamic Form (ID: ' . $form_id . ')' : 'Create New Dynamic Form';

if ($mode === 'Edit') {
    $name_stmt = $conn->prepare("SELECT form_name FROM forms WHERE id = ?");
    $name_stmt->bind_param("i", $form_id);
    $name_stmt->execute();
    $name_result = $name_stmt->get_result();
    if ($name_data = $name_result->fetch_assoc()) {
        $form_name = htmlspecialchars($name_data['form_name']);
    } else {
        $mode = 'Create';
        $form_id = 0;
        $page_title = 'Create New Dynamic Form';
    }
    $name_stmt->close();
    
    if ($form_id > 0) {
        $sql = "
            SELECT 
                ff.id AS field_id, ff.label, ff.type, ff.required, ff.placeholder, ff.sort_order, 
                fo.option_text
            FROM form_fields ff
            LEFT JOIN field_options fo ON ff.id = fo.field_id
            WHERE ff.form_id = ?
            ORDER BY ff.sort_order ASC
        ";
        
        $fields_stmt = $conn->prepare($sql);
        $fields_stmt->bind_param("i", $form_id);
        $fields_stmt->execute();
        $fields_result = $fields_stmt->get_result();

        while ($row = $fields_result->fetch_assoc()) {
            $field_id = $row['field_id'];
            
            if (!isset($existing_fields[$field_id])) {
                $existing_fields[$field_id] = [
                    'id' => $field_id,
                    'label' => htmlspecialchars($row['label'], ENT_QUOTES),
                    'type' => $row['type'],
                    'required' => (int)$row['required'],
                    'placeholder' => htmlspecialchars($row['placeholder'] ?? '', ENT_QUOTES),
                    'sort_order' => (int)$row['sort_order'],
                    'options' => []
                ];
            }
            if ($row['option_text']) {
                $existing_fields[$field_id]['options'][] = htmlspecialchars($row['option_text'], ENT_QUOTES);
            }
        }
        $fields_stmt->close();
    }
}

$conn->close();

$existing_fields_json = json_encode(array_values($existing_fields));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <style> 
        body { font-family: Arial, sans-serif; padding: 20px; background-color: #eef2f6; }
        .edit-container { max-width: 800px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        h1 { color: #007bff; margin-top: 0; }
        #fields-container div { border: 1px solid #cce5ff; padding: 15px; margin-bottom: 15px; background: #f8faff; border-radius: 4px;}
        .option-group { margin-left: 20px; border-left: 3px solid #d3e0f2; padding-left: 10px; }
        label { font-weight: bold; margin-top: 5px; display: block; }
        input[type="text"], select { width: 100%; max-width: 400px; padding: 8px; margin-top: 5px; box-sizing: border-box; border: 1px solid #b8c3d3; border-radius: 3px; }
        #message-box { margin-top: 20px; padding: 10px; border-radius: 4px; font-weight: bold; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .back-link { display: block; margin-bottom: 20px; color: #6c757d; }
    </style>
</head>
<body>
    <div class="edit-container">
        <h1> <?php echo htmlspecialchars($page_title); ?></h1>
        <a href="admin_forms_list.php" class="back-link"> Back to Forms List</a>
        
        <form id="form-builder-form" method="POST">
            
            <input type="hidden" name="form_id" value="<?php echo $form_id; ?>">
            <label for="form_name">Form Name:</label>
            <input type="text" id="form_name" name="form_name" value="<?php echo $form_name; ?>" required>
            
            <hr>

            <h2>Form Fields</h2>
            <div id="fields-container">
            </div>

            <button type="button" onclick="addField()" style="padding: 10px; background-color: #28a745; color: white; border: none; border-radius: 4px;">+ Add New Field</button>
            <hr>
            
            <button type="button" onclick="saveFormAjax()" style="padding: 12px 25px; background-color: #007bff; color: white; border: none; border-radius: 5px; font-size: 1.1em;">
                <?php echo $mode === 'Edit' ? 'Save/Update Form Configuration' : 'Create Form'; ?>
            </button>

            <div id="message-box"></div>

        </form>
    </div>
    
    <script>
        let fieldCounter = 0;
        const messageBox = document.getElementById('message-box');
        const existingFields = <?php echo $existing_fields_json; ?>;

        function addField(data = {}) {
            const container = document.getElementById('fields-container');
            const fieldIndex = data.sort_order !== undefined ? data.sort_order : fieldCounter++; 
            fieldCounter = Math.max(fieldCounter, fieldIndex + 1); 
            const fieldDiv = document.createElement('div');
            fieldDiv.id = `field-group-${fieldIndex}`;
            const existingFieldId = data.id !== undefined ? data.id : 0; 

            fieldDiv.innerHTML = `
                <hr style="border-top: 1px solid #ddd;">
                <button type="button" onclick="document.getElementById('field-group-${fieldIndex}').remove()" style="background: #dc3545; color: white; border: none; padding: 5px 10px; float: right;">Remove Field</button>
                
                <input type="hidden" name="field_id[]" value="${existingFieldId}"> 

                <label>Field Label:</label>
                <input type="text" name="label[]" required placeholder="e.g., Full Name" value="${data.label || ''}">

                <label>Field Type:</label>
                <select name="type[]" onchange="toggleOptions(this, ${fieldIndex})">
                    <option value="text" ${data.type === 'text' ? 'selected' : ''}>Text</option>
                    <option value="textarea" ${data.type === 'textarea' ? 'selected' : ''}>Textarea</option>
                    <option value="number" ${data.type === 'number' ? 'selected' : ''}>Number</option>
                    <option value="date" ${data.type === 'date' ? 'selected' : ''}>Date</option>
                    <option value="dropdown" ${data.type === 'dropdown' ? 'selected' : ''}>Dropdown</option>
                    <option value="radio" ${data.type === 'radio' ? 'selected' : ''}>Radio</option>
                    <option value="checkbox" ${data.type === 'checkbox' ? 'selected' : ''}>Checkbox</option>
                </select>

                <label>Required:</label>
                <select name="required[]">
                    <option value="1" ${data.required === 1 ? 'selected' : ''}>Yes</option>
                    <option value="0" ${data.required !== 1 ? 'selected' : ''}>No</option>
                </select>

                <label>Placeholder (Optional):</label>
                <input type="text" name="placeholder[]" placeholder="e.g., Enter your full name" value="${data.placeholder || ''}">

                <input type="hidden" name="sort_order[]" value="${fieldIndex}"> 

                <div id="options-container-${fieldIndex}" class="option-group" style="display: none;">
                    <label style="margin-top: 10px;">Options:</label>
                    <div id="options-list-${fieldIndex}">
                        </div>
                    <button type="button" onclick="addOption(${fieldIndex})" style="background: #17a2b8; color: white; border: none; padding: 5px 10px;">+ Add Option</button>
                </div>
            `;
            container.appendChild(fieldDiv);
            
            if (data.options && data.options.length > 0) {
                data.options.forEach(opt => addOption(fieldIndex, opt));
            } else if (!data.id) { 
                addOption(fieldIndex); 
            }
            
            const selectElement = fieldDiv.querySelector('select[name="type[]"]');
            toggleOptions(selectElement, fieldIndex); 
        }

        function addOption(fieldIndex, optionText = '') {
            const list = document.getElementById(`options-list-${fieldIndex}`);
            const optionDiv = document.createElement('div');
            optionDiv.style.marginBottom = '5px';
            optionDiv.innerHTML = `
                <input type="text" name="option_text[${fieldIndex}][]" placeholder="Option Text" required style="width: 200px; display: inline-block;">
                <button type="button" onclick="this.parentNode.remove()" style="background: #6c757d; color: white; border: none; padding: 8px 10px; margin-left: 5px; font-size: 0.8em;">-</button>
            `;
           
            const inputElement = optionDiv.querySelector('input[type="text"]');
            inputElement.value = optionText;

            list.appendChild(optionDiv);
        }

        function toggleOptions(selectElement, fieldIndex) {
            const type = selectElement.value;
            const container = document.getElementById(`options-container-${fieldIndex}`);
            if (['dropdown', 'radio', 'checkbox'].includes(type)) {
                container.style.display = 'block';
            } else {
                container.style.display = 'none';
            }
        }
        
        async function saveFormAjax() {
            const formElement = document.getElementById('form-builder-form');
            const formData = new FormData(formElement);
            
            showMessage('Saving form...', 'success');
            
            try {
                const response = await fetch('admin_save_form.php', {
                    method: 'POST',
                    body: formData,
                });

                const resultText = await response.text();

                if (resultText.includes(' Form Configuration Saved!')) {
                    showMessage('Form saved successfully!', 'success');
                    
                    
                    if (formData.get('form_id') == 0) {
                        const newIdMatch = resultText.match(/\(ID: \*\*(\d+)\*\*\)/);
                        if (newIdMatch) {
                            window.location.href = `admin_edit_form.php?form_id=${newIdMatch[1]}`;
                        }
                    } else {
                      
                        setTimeout(() => window.location.reload(), 1000); 
                    }

                } else if (resultText.includes(' Error Saving Form!')) {
                   
                    showMessage(resultText, 'error'); 
                    console.error('Save error response:', resultText);
                } else {
                    
                    showMessage('An unexpected error occurred. Check browser console for full server response.', 'error');
                    console.error('Unexpected server response:', resultText);
                }

            } catch (error) {
                console.error('Network or Fetch Error:', error);
                showMessage('A network error occurred while submitting the form.', 'error');
            }
        }

        function showMessage(message, type) {
            messageBox.className = '';
            messageBox.classList.add(type);
            messageBox.innerHTML = message;
        }


       
        if (existingFields.length > 0) {
            existingFields.forEach(field => addField(field));
        } else if ('<?php echo $mode; ?>' === 'Create') {
            addField(); 
        }
        
    </script>
</body>
</html>