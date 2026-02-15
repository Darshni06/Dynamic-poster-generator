<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dynamic Invitation Poster Generator</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
        }
        
        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 32px;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 16px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group.half {
            display: inline-block;
            width: calc(50% - 10px);
            margin-right: 20px;
            vertical-align: top;
        }
        
        .form-group.half:nth-child(even) {
            margin-right: 0;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #444;
            font-weight: 600;
            font-size: 14px;
        }
        
        label .required {
            color: #e74c3c;
        }
        
        input[type="text"],
        input[type="file"],
        select,
        textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        input[type="text"]:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        button[type="submit"] {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            width: 100%;
            margin-top: 10px;
        }
        
        button[type="submit"]:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        button[type="submit"]:active {
            transform: translateY(0);
        }
        
        .help-text {
            font-size: 12px;
            color: #888;
            margin-top: 5px;
        }

        .template-preview {
            margin-top: 10px;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            background: #f9f9f9;
        }

        .template-preview img {
            max-width: 100%;
            height: auto;
            border-radius: 4px;
        }

        .template-info {
            margin-top: 8px;
            font-size: 13px;
            color: #666;
            font-weight: 600;
        }

        #dynamicFormFields {
            clear: both;
        }

        .loading {
            text-align: center;
            padding: 20px;
            color: #667eea;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📋 Dynamic Invitation Poster Generator</h1>
        <p class="subtitle">Select a template and fill in the dynamically generated form</p>
        
        <form action="generate.php" method="POST" enctype="multipart/form-data">
            
            <div class="form-group">
                <label for="template">Select Template <span class="required">*</span></label>
                <select name="template" id="template" required onchange="loadTemplateForm()">
                    <option value="">-- Choose a Template --</option>
                    <?php
                    // Dynamically load all available templates
                    $templatesDir = __DIR__ . '/templates/';
                    if (is_dir($templatesDir)) {
                        $templates = array_diff(scandir($templatesDir), array('.', '..'));
                        foreach ($templates as $template) {
                            if (is_dir($templatesDir . $template)) {
                                $formJsonPath = $templatesDir . $template . '/form.json';
                                if (file_exists($formJsonPath)) {
                                    $formConfig = json_decode(file_get_contents($formJsonPath), true);
                                    $templateName = $formConfig['template_name'] ?? ucfirst($template);
                                    echo "<option value='$template'>$templateName</option>";
                                    echo "<!-- Found template folder: $template -->";
                                }
                            }
                        }
                    }
                    ?>
                </select>
                <div class="help-text">Choose a template to load its custom form</div>
                
                <div id="templatePreview" class="template-preview" style="display:none;">
                    <img id="templateImage" src="" alt="Template Preview">
                    <div class="template-info" id="templateInfo"></div>
                </div>
            </div>

            <!-- Dynamic form fields will be injected here -->
            <div id="dynamicFormFields"></div>
            
            <button type="submit" id="submitBtn" style="display:none;">🎨 Generate Poster</button>
        </form>
    </div>

    <script>
        async function loadTemplateForm() {
            const template = document.getElementById('template').value;
            const preview = document.getElementById('templatePreview');
            const formContainer = document.getElementById('dynamicFormFields');
            const submitBtn = document.getElementById('submitBtn');
            
            if (!template) {
                preview.style.display = 'none';
                formContainer.innerHTML = '';
                submitBtn.style.display = 'none';
                return;
            }

            // Show loading
            formContainer.innerHTML = '<div class="loading">Loading form fields...</div>';
            
            // Show template preview
            preview.style.display = 'block';
            document.getElementById('templateImage').src = `templates/${template}/${template}.png`;
            
            try {
                // Fetch form configuration
                const response = await fetch(`templates/${template}/form.json`);
                const formConfig = await response.json();
                
                // Update template info
                document.getElementById('templateInfo').textContent = formConfig.template_name;
                
                // Build dynamic form
                let formHtml = '';
                formConfig.form_fields.forEach(field => {
                    const isHalf = field.width === 'half';
                    const required = field.required ? 'required' : '';
                    const requiredStar = field.required ? '<span class="required">*</span>' : '';
                    const helpText = field.help_text ? `<div class="help-text">${field.help_text}</div>` : '';
                    const accept = field.accept ? `accept="${field.accept}"` : '';
                    const placeholder = field.placeholder ? `placeholder="${field.placeholder}"` : '';
                    
                    const groupClass = isHalf ? 'form-group half' : 'form-group';
                    
                    let inputHtml = '';
                    if (field.type === 'text') {
                        inputHtml = `<input type="text" id="${field.name}" name="${field.name}" ${placeholder} ${required}>`;
                    } else if (field.type === 'textarea') {
                        inputHtml = `<textarea id="${field.name}" name="${field.name}" ${placeholder} ${required}></textarea>`;
                    } else if (field.type === 'file') {
                        inputHtml = `<input type="file" id="${field.name}" name="${field.name}" ${accept} ${required}>`;
                    }
                    
                    formHtml += `
                        <div class="${groupClass}">
                            <label for="${field.name}">${field.label} ${requiredStar}</label>
                            ${inputHtml}
                            ${helpText}
                        </div>
                    `;
                });
                
                formContainer.innerHTML = formHtml;
                submitBtn.style.display = 'block';
                
            } catch (error) {
                formContainer.innerHTML = '<div class="help-text" style="color: #e74c3c;">Error loading form configuration. Please try another template.</div>';
                submitBtn.style.display = 'none';
            }
        }
    </script>
</body>
</html>