<<<<<<< HEAD
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="assets/logo.png">
    <title>Dynamic Poster Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f4f6fb;
            --surface: #ffffff;
            --surface2: #f0f2f8;
            --border: #dde1ee;
            --accent: #5b4ef0;
            --accent2: #e8843a;
            --text: #1a1a2e;
            --muted: #6b7280;
            --success: #16a34a;
            --error: #dc2626;
            --radius: 12px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            padding: 40px 20px 60px;
        }

        /* ── Header ── */
        .header {
            text-align: center;
            margin-bottom: 48px;
        }
        .header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 38px;
            background: linear-gradient(135deg, #1a1a2e 30%, var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
        }
        .header p {
            color: var(--muted);
            font-size: 15px;
        }

        /* ── Steps ── */
        .steps {
            display: flex;
            justify-content: center;
            gap: 0;
            margin-bottom: 48px;
        }
        .step {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: var(--muted);
            font-weight: 500;
        }
        .step.active { color: var(--accent); }
        .step.done { color: var(--success); }
        .step-num {
            width: 26px; height: 26px;
            border-radius: 50%;
            border: 2px solid currentColor;
            display: flex; align-items: center; justify-content: center;
            font-size: 11px; font-weight: 700;
            flex-shrink: 0;
        }
        .step.done .step-num { background: var(--success); border-color: var(--success); color: #000; }
        .step.active .step-num { background: var(--accent); border-color: var(--accent); color: #fff; }
        .step-connector {
            width: 48px; height: 2px;
            background: var(--border);
            margin: 0 8px;
            flex-shrink: 0;
        }

        /* ── Card container ── */
        .card {
            max-width: 860px;
            margin: 0 auto 32px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 36px;
        }
        .card-title {
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--accent);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .card-title::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }

        /* ── Template Grid ── */
        .template-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 16px;
        }

        .template-card {
            border: 2px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            cursor: pointer;
            transition: all 0.25s ease;
            background: var(--surface2);
            position: relative;
        }
        .template-card:hover {
            border-color: var(--accent);
            transform: translateY(-3px);
            box-shadow: 0 8px 28px rgba(124,106,247,0.2);
        }
        .template-card.selected {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(124,106,247,0.25);
        }
        .template-card.selected::after {
            content: '✓';
            position: absolute;
            top: 8px; right: 8px;
            width: 22px; height: 22px;
            background: var(--accent);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 11px; color: #fff; font-weight: 700;
            display: grid; place-items: center;
        }
        .template-card img {
            width: 100%;
            aspect-ratio: 3/4;
            object-fit: cover;
            display: block;
        }
        .template-card-label {
            padding: 10px 12px;
            font-size: 12px;
            font-weight: 600;
            color: var(--text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* hidden real select (for form submission) */
        #template { display: none; }

        /* ── Dynamic Form Fields ── */
        #dynamicFormFields { display: none; }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .form-row.full { grid-template-columns: 1fr; }

        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--muted);
            margin-bottom: 7px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .form-group label .req { color: var(--accent2); margin-left: 2px; }

        input[type="text"],
        textarea {
            width: 100%;
            background: var(--surface2);
            border: 1.5px solid var(--border);
            border-radius: 8px;
            padding: 11px 14px;
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            transition: border-color 0.2s;
            outline: none;
        }
        input[type="text"]:focus,
        textarea:focus { border-color: var(--accent); }
        textarea { resize: vertical; min-height: 80px; }
        input::placeholder, textarea::placeholder { color: var(--muted); opacity: 0.6; }

        /* ── File Upload ── */
        .file-upload-area {
            border: 2px dashed var(--border);
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            position: relative;
            background: var(--surface2);
        }
        .file-upload-area:hover { border-color: var(--accent); background: rgba(124,106,247,0.05); }
        .file-upload-area input[type="file"] {
            position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%;
        }
        .file-upload-icon { font-size: 28px; margin-bottom: 6px; }
        .file-upload-text { font-size: 13px; color: var(--muted); }
        .file-upload-text span { color: var(--accent); font-weight: 600; }

        /* thumbnail preview */
        .file-preview {
            display: none;
            margin-top: 12px;
            position: relative;
            width: 80px;
            margin-left: auto;
            margin-right: auto;
        }
        .file-preview img {
            width: 80px; height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid var(--accent);
        }
        .file-preview .remove-btn {
            position: absolute;
            top: -6px; right: -6px;
            width: 20px; height: 20px;
            background: var(--error);
            border-radius: 50%;
            border: none;
            color: #fff;
            font-size: 11px;
            cursor: pointer;
            display: grid; place-items: center;
            line-height: 1;
        }
        .file-preview .file-name {
            font-size: 11px;
            color: var(--muted);
            margin-top: 5px;
            text-align: center;
            max-width: 80px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .help-text { font-size: 11px; color: var(--muted); margin-top: 5px; }

        /* ── Submit Button ── */
        #submitBtn {
            display: none;
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, var(--accent), #7c5fe6);
            color: #fff;
            border: none;
            border-radius: 10px;
            font-family: 'DM Sans', sans-serif;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.25s;
            margin-top: 8px;
            position: relative;
            overflow: hidden;
        }
        #submitBtn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(91,78,240,0.35);
        }
        #submitBtn:disabled {
            opacity: 0.8;
            cursor: not-allowed;
            transform: none;
        }

        /* Spinner inside button */
        .btn-spinner {
            display: none;
            width: 18px; height: 18px;
            border: 2.5px solid rgba(255,255,255,0.3);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
            margin-right: 10px;
            vertical-align: middle;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        #submitBtn.loading .btn-spinner { display: inline-block; }

        /* ── Footer ── */
        footer {
            text-align: center;
            margin-top: 48px;
            font-size: 10px;
            color: #aab0c0;
            letter-spacing: 0.5px;
        }

        /* ── Loading overlay ── */
        #loadingOverlay {
            display: none;
            position: fixed; inset: 0;
            background: rgba(244,246,251,0.88);
            z-index: 999;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 20px;
        }
        #loadingOverlay.active { display: flex; }
        .overlay-spinner {
            width: 52px; height: 52px;
            border: 4px solid rgba(91,78,240,0.15);
            border-top-color: var(--accent);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        .overlay-text {
            font-size: 15px;
            color: var(--text);
            font-weight: 500;
        }
        .overlay-sub {
            font-size: 12px;
            color: var(--muted);
        }

        /* responsive */
        @media (max-width: 600px) {
            .form-row { grid-template-columns: 1fr; }
            .card { padding: 24px 18px; }
            .steps { gap: 4px; }
            .step-connector { width: 24px; }
        }
    </style>
</head>
<body>

<div id="loadingOverlay">
    <div class="overlay-spinner"></div>
    <div class="overlay-text">Generating your poster…</div>
    <div class="overlay-sub">This may take a few seconds</div>
</div>

<div class="header">
    <!--img src="assets/logo.png" alt="Logo" style="height:52px; margin-bottom:14px;"--><br>
        <h1>Dynamic Poster Generator</h1>
    <p>From details to design, instantly.</p>
</div>

<!-- Steps -->
<div class="steps">
    <div class="step active" id="step1">
        <div class="step-num">1</div>
        <span>Choose Template</span>
    </div>
    <div class="step-connector"></div>
    <div class="step" id="step2">
        <div class="step-num">2</div>
        <span>Fill Details</span>
    </div>
    <div class="step-connector"></div>
    <div class="step" id="step3">
        <div class="step-num">3</div>
        <span>Download</span>
    </div>
</div>

<form action="generate.php" method="POST" enctype="multipart/form-data" id="mainForm">

    <!-- Hidden select for form submission -->
    <input type="hidden" name="template" id="template" value="">

    <!-- Step 1: Template Cards -->
    <div class="card" id="templateCard">
        <div class="card-title">01 — Select Template</div>
        <div class="template-grid" id="templateGrid">
            <?php
            $templatesDir = __DIR__ . '/templates/';
            if (is_dir($templatesDir)) {
                $templates = array_diff(scandir($templatesDir), ['.', '..']);
                foreach ($templates as $tpl) {
                    if (is_dir($templatesDir . $tpl)) {
                        $formJsonPath = $templatesDir . $tpl . '/form.json';
                        if (file_exists($formJsonPath)) {
                            $formConfig = json_decode(file_get_contents($formJsonPath), true);
                            $templateName = $formConfig['template_name'] ?? ucfirst($tpl);
                            echo "
                            <div class='template-card' data-value='$tpl' onclick='selectTemplate(this)'>
                                <img src='templates/$tpl/$tpl.png' alt='$templateName' loading='lazy'>
                                <div class='template-card-label'>$templateName</div>
                            </div>";
                        }
                    }
                }
            }
            ?>
        </div>
    </div>

    <!-- Step 2: Dynamic Form -->
    <div class="card" id="dynamicFormFields" style="display:none;">
        <div class="card-title">02 — Fill in Details</div>
        <div id="formFieldsInner"></div>
        <button type="submit" id="submitBtn">
            <span class="btn-spinner"></span>
            <span class="btn-label">🎨 Generate Poster</span>
        </button>
    </div>

</form>

<footer>© 2026 Dynamic Poster Generator &nbsp;|&nbsp; Developed by Darshni S &nbsp;|&nbsp; v1.0</footer>

<script>
    function selectTemplate(card) {
        // Deselect all
        document.querySelectorAll('.template-card').forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');

        const val = card.dataset.value;
        document.getElementById('template').value = val;

        // Update steps
        document.getElementById('step1').classList.remove('active');
        document.getElementById('step1').classList.add('done');
        document.getElementById('step2').classList.add('active');

        loadTemplateForm(val);
    }

    async function loadTemplateForm(template) {
        const formContainer = document.getElementById('dynamicFormFields');
        const fieldsInner = document.getElementById('formFieldsInner');
        const submitBtn = document.getElementById('submitBtn');

        fieldsInner.innerHTML = '<div style="color:var(--muted);font-size:14px;padding:10px 0;">Loading fields…</div>';
        formContainer.style.display = 'block';
        submitBtn.style.display = 'none';

        // Smooth scroll to form
        setTimeout(() => formContainer.scrollIntoView({ behavior: 'smooth', block: 'start' }), 100);

        try {
            const response = await fetch(`templates/${template}/form.json`);
            const formConfig = await response.json();

            let formHtml = '';
            let i = 0;
            const fields = formConfig.form_fields;

            while (i < fields.length) {
                const field = fields[i];
                const isHalf = field.width === 'half';
                const nextField = fields[i + 1];
                const nextIsHalf = nextField && nextField.width === 'half';

                if (isHalf && nextIsHalf) {
                    // Pair two half fields in a row
                    formHtml += `<div class="form-row">${buildField(field)}${buildField(nextField)}</div>`;
                    i += 2;
                } else {
                    formHtml += `<div class="form-row full">${buildField(field)}</div>`;
                    i++;
                }
            }

            fieldsInner.innerHTML = formHtml;
            submitBtn.style.display = 'block';

            // Attach file preview listeners
            document.querySelectorAll('.file-upload-input').forEach(input => {
                input.addEventListener('change', function () {
                    handleFilePreview(this);
                });
            });

        } catch (err) {
            fieldsInner.innerHTML = '<div style="color:var(--error);font-size:14px;">Failed to load form fields. Please try another template.</div>';
        }
    }

    function buildField(field) {
        const req = field.required ? '<span class="req">*</span>' : '';
        const requiredAttr = field.required ? 'required' : '';
        const placeholder = field.placeholder ? `placeholder="${field.placeholder}"` : '';
        const helpText = field.help_text ? `<div class="help-text">${field.help_text}</div>` : '';
        const accept = field.accept ? `accept="${field.accept}"` : '';

        let inputHtml = '';

        if (field.type === 'text') {
            inputHtml = `<input type="text" id="${field.name}" name="${field.name}" ${placeholder} ${requiredAttr}>`;
        } else if (field.type === 'textarea') {
            inputHtml = `<textarea id="${field.name}" name="${field.name}" ${placeholder} ${requiredAttr}></textarea>`;
        } else if (field.type === 'file') {
            inputHtml = `
                <div class="file-upload-area" id="upload_area_${field.name}">
                    <input type="file" class="file-upload-input" id="${field.name}" name="${field.name}" ${accept} ${requiredAttr}>
                    <div class="file-upload-icon">📁</div>
                    <div class="file-upload-text"><span>Click to upload</span> or drag & drop</div>
                    ${field.accept ? `<div class="help-text" style="margin-top:4px;">${field.accept}</div>` : ''}
                </div>
                <div class="file-preview" id="preview_${field.name}">
                    <img id="preview_img_${field.name}" src="" alt="Preview">
                    <button type="button" class="remove-btn" onclick="removeFile('${field.name}')">✕</button>
                    <div class="file-name" id="preview_name_${field.name}"></div>
                </div>
            `;
        }

        return `
            <div class="form-group">
                <label for="${field.name}">${field.label}${req}</label>
                ${inputHtml}
                ${field.type !== 'file' ? helpText : ''}
            </div>
        `;
    }

    function handleFilePreview(input) {
        const fieldName = input.id;
        const file = input.files[0];
        if (!file) return;

        const previewContainer = document.getElementById(`preview_${fieldName}`);
        const previewImg = document.getElementById(`preview_img_${fieldName}`);
        const previewName = document.getElementById(`preview_name_${fieldName}`);
        const uploadArea = document.getElementById(`upload_area_${fieldName}`);

        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = e => {
                previewImg.src = e.target.result;
                previewContainer.style.display = 'block';
                uploadArea.style.borderStyle = 'solid';
                uploadArea.style.borderColor = 'var(--accent)';
            };
            reader.readAsDataURL(file);
        } else {
            previewImg.src = '';
            previewContainer.style.display = 'block';
        }

        // Truncate filename
        const name = file.name.length > 18 ? file.name.substring(0, 15) + '…' : file.name;
        previewName.textContent = name;
    }

    function removeFile(fieldName) {
        const input = document.getElementById(fieldName);
        input.value = '';
        document.getElementById(`preview_${fieldName}`).style.display = 'none';
        const uploadArea = document.getElementById(`upload_area_${fieldName}`);
        uploadArea.style.borderStyle = 'dashed';
        uploadArea.style.borderColor = 'var(--border)';
    }

    // Loading state on submit
    document.getElementById('mainForm').addEventListener('submit', function (e) {
        const templateVal = document.getElementById('template').value;
        if (!templateVal) {
            e.preventDefault();
            alert('Please select a template first.');
            return;
        }
        const btn = document.getElementById('submitBtn');
        const label = btn.querySelector('.btn-label');
        btn.classList.add('loading');
        btn.disabled = true;
        label.textContent = 'Generating…';
        document.getElementById('loadingOverlay').classList.add('active');
    });
</script>

</body>
=======
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="assets/logo.png">
    <title>Dynamic Poster Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f4f6fb;
            --surface: #ffffff;
            --surface2: #f0f2f8;
            --border: #dde1ee;
            --accent: #5b4ef0;
            --accent2: #e8843a;
            --text: #1a1a2e;
            --muted: #6b7280;
            --success: #16a34a;
            --error: #dc2626;
            --radius: 12px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            padding: 40px 20px 60px;
        }

        /* ── Header ── */
        .header {
            text-align: center;
            margin-bottom: 48px;
        }
        .header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 38px;
            background: linear-gradient(135deg, #1a1a2e 30%, var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
        }
        .header p {
            color: var(--muted);
            font-size: 15px;
        }

        /* ── Steps ── */
        .steps {
            display: flex;
            justify-content: center;
            gap: 0;
            margin-bottom: 48px;
        }
        .step {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: var(--muted);
            font-weight: 500;
        }
        .step.active { color: var(--accent); }
        .step.done { color: var(--success); }
        .step-num {
            width: 26px; height: 26px;
            border-radius: 50%;
            border: 2px solid currentColor;
            display: flex; align-items: center; justify-content: center;
            font-size: 11px; font-weight: 700;
            flex-shrink: 0;
        }
        .step.done .step-num { background: var(--success); border-color: var(--success); color: #000; }
        .step.active .step-num { background: var(--accent); border-color: var(--accent); color: #fff; }
        .step-connector {
            width: 48px; height: 2px;
            background: var(--border);
            margin: 0 8px;
            flex-shrink: 0;
        }

        /* ── Card container ── */
        .card {
            max-width: 860px;
            margin: 0 auto 32px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 36px;
        }
        .card-title {
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--accent);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .card-title::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }

        /* ── Template Grid ── */
        .template-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 16px;
        }

        .template-card {
            border: 2px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            cursor: pointer;
            transition: all 0.25s ease;
            background: var(--surface2);
            position: relative;
        }
        .template-card:hover {
            border-color: var(--accent);
            transform: translateY(-3px);
            box-shadow: 0 8px 28px rgba(124,106,247,0.2);
        }
        .template-card.selected {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(124,106,247,0.25);
        }
        .template-card.selected::after {
            content: '✓';
            position: absolute;
            top: 8px; right: 8px;
            width: 22px; height: 22px;
            background: var(--accent);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 11px; color: #fff; font-weight: 700;
            display: grid; place-items: center;
        }
        .template-card img {
            width: 100%;
            aspect-ratio: 3/4;
            object-fit: cover;
            display: block;
        }
        .template-card-label {
            padding: 10px 12px;
            font-size: 12px;
            font-weight: 600;
            color: var(--text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* hidden real select (for form submission) */
        #template { display: none; }

        /* ── Dynamic Form Fields ── */
        #dynamicFormFields { display: none; }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .form-row.full { grid-template-columns: 1fr; }

        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--muted);
            margin-bottom: 7px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .form-group label .req { color: var(--accent2); margin-left: 2px; }

        input[type="text"],
        textarea {
            width: 100%;
            background: var(--surface2);
            border: 1.5px solid var(--border);
            border-radius: 8px;
            padding: 11px 14px;
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            transition: border-color 0.2s;
            outline: none;
        }
        input[type="text"]:focus,
        textarea:focus { border-color: var(--accent); }
        textarea { resize: vertical; min-height: 80px; }
        input::placeholder, textarea::placeholder { color: var(--muted); opacity: 0.6; }

        /* ── File Upload ── */
        .file-upload-area {
            border: 2px dashed var(--border);
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            position: relative;
            background: var(--surface2);
        }
        .file-upload-area:hover { border-color: var(--accent); background: rgba(124,106,247,0.05); }
        .file-upload-area input[type="file"] {
            position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%;
        }
        .file-upload-icon { font-size: 28px; margin-bottom: 6px; }
        .file-upload-text { font-size: 13px; color: var(--muted); }
        .file-upload-text span { color: var(--accent); font-weight: 600; }

        /* thumbnail preview */
        .file-preview {
            display: none;
            margin-top: 12px;
            position: relative;
            width: 80px;
            margin-left: auto;
            margin-right: auto;
        }
        .file-preview img {
            width: 80px; height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid var(--accent);
        }
        .file-preview .remove-btn {
            position: absolute;
            top: -6px; right: -6px;
            width: 20px; height: 20px;
            background: var(--error);
            border-radius: 50%;
            border: none;
            color: #fff;
            font-size: 11px;
            cursor: pointer;
            display: grid; place-items: center;
            line-height: 1;
        }
        .file-preview .file-name {
            font-size: 11px;
            color: var(--muted);
            margin-top: 5px;
            text-align: center;
            max-width: 80px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .help-text { font-size: 11px; color: var(--muted); margin-top: 5px; }

        /* ── Submit Button ── */
        #submitBtn {
            display: none;
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, var(--accent), #7c5fe6);
            color: #fff;
            border: none;
            border-radius: 10px;
            font-family: 'DM Sans', sans-serif;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.25s;
            margin-top: 8px;
            position: relative;
            overflow: hidden;
        }
        #submitBtn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(91,78,240,0.35);
        }
        #submitBtn:disabled {
            opacity: 0.8;
            cursor: not-allowed;
            transform: none;
        }

        /* Spinner inside button */
        .btn-spinner {
            display: none;
            width: 18px; height: 18px;
            border: 2.5px solid rgba(255,255,255,0.3);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
            margin-right: 10px;
            vertical-align: middle;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        #submitBtn.loading .btn-spinner { display: inline-block; }

        /* ── Footer ── */
        footer {
            text-align: center;
            margin-top: 48px;
            font-size: 10px;
            color: #aab0c0;
            letter-spacing: 0.5px;
        }

        /* ── Loading overlay ── */
        #loadingOverlay {
            display: none;
            position: fixed; inset: 0;
            background: rgba(244,246,251,0.88);
            z-index: 999;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 20px;
        }
        #loadingOverlay.active { display: flex; }
        .overlay-spinner {
            width: 52px; height: 52px;
            border: 4px solid rgba(91,78,240,0.15);
            border-top-color: var(--accent);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        .overlay-text {
            font-size: 15px;
            color: var(--text);
            font-weight: 500;
        }
        .overlay-sub {
            font-size: 12px;
            color: var(--muted);
        }

        /* responsive */
        @media (max-width: 600px) {
            .form-row { grid-template-columns: 1fr; }
            .card { padding: 24px 18px; }
            .steps { gap: 4px; }
            .step-connector { width: 24px; }
        }
    </style>
</head>
<body>

<div id="loadingOverlay">
    <div class="overlay-spinner"></div>
    <div class="overlay-text">Generating your poster…</div>
    <div class="overlay-sub">This may take a few seconds</div>
</div>

<div class="header">
    <!--img src="assets/logo.png" alt="Logo" style="height:52px; margin-bottom:14px;"--><br>
        <h1>Dynamic Poster Generator</h1>
    <p>From details to design, instantly.</p>
</div>

<!-- Steps -->
<div class="steps">
    <div class="step active" id="step1">
        <div class="step-num">1</div>
        <span>Choose Template</span>
    </div>
    <div class="step-connector"></div>
    <div class="step" id="step2">
        <div class="step-num">2</div>
        <span>Fill Details</span>
    </div>
    <div class="step-connector"></div>
    <div class="step" id="step3">
        <div class="step-num">3</div>
        <span>Download</span>
    </div>
</div>

<form action="generate.php" method="POST" enctype="multipart/form-data" id="mainForm">

    <!-- Hidden select for form submission -->
    <input type="hidden" name="template" id="template" value="">

    <!-- Step 1: Template Cards -->
    <div class="card" id="templateCard">
        <div class="card-title">01 — Select Template</div>
        <div class="template-grid" id="templateGrid">
            <?php
            $templatesDir = __DIR__ . '/templates/';
            if (is_dir($templatesDir)) {
                $templates = array_diff(scandir($templatesDir), ['.', '..']);
                foreach ($templates as $tpl) {
                    if (is_dir($templatesDir . $tpl)) {
                        $formJsonPath = $templatesDir . $tpl . '/form.json';
                        if (file_exists($formJsonPath)) {
                            $formConfig = json_decode(file_get_contents($formJsonPath), true);
                            $templateName = $formConfig['template_name'] ?? ucfirst($tpl);
                            echo "
                            <div class='template-card' data-value='$tpl' onclick='selectTemplate(this)'>
                                <img src='templates/$tpl/$tpl.png' alt='$templateName' loading='lazy'>
                                <div class='template-card-label'>$templateName</div>
                            </div>";
                        }
                    }
                }
            }
            ?>
        </div>
    </div>

    <!-- Step 2: Dynamic Form -->
    <div class="card" id="dynamicFormFields" style="display:none;">
        <div class="card-title">02 — Fill in Details</div>
        <div id="formFieldsInner"></div>
        <button type="submit" id="submitBtn">
            <span class="btn-spinner"></span>
            <span class="btn-label">🎨 Generate Poster</span>
        </button>
    </div>

</form>

<footer>© 2026 Dynamic Poster Generator &nbsp;|&nbsp; Developed by Darshni S &nbsp;|&nbsp; v1.0</footer>

<script>
    function selectTemplate(card) {
        // Deselect all
        document.querySelectorAll('.template-card').forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');

        const val = card.dataset.value;
        document.getElementById('template').value = val;

        // Update steps
        document.getElementById('step1').classList.remove('active');
        document.getElementById('step1').classList.add('done');
        document.getElementById('step2').classList.add('active');

        loadTemplateForm(val);
    }

    async function loadTemplateForm(template) {
        const formContainer = document.getElementById('dynamicFormFields');
        const fieldsInner = document.getElementById('formFieldsInner');
        const submitBtn = document.getElementById('submitBtn');

        fieldsInner.innerHTML = '<div style="color:var(--muted);font-size:14px;padding:10px 0;">Loading fields…</div>';
        formContainer.style.display = 'block';
        submitBtn.style.display = 'none';

        // Smooth scroll to form
        setTimeout(() => formContainer.scrollIntoView({ behavior: 'smooth', block: 'start' }), 100);

        try {
            const response = await fetch(`templates/${template}/form.json`);
            const formConfig = await response.json();

            let formHtml = '';
            let i = 0;
            const fields = formConfig.form_fields;

            while (i < fields.length) {
                const field = fields[i];
                const isHalf = field.width === 'half';
                const nextField = fields[i + 1];
                const nextIsHalf = nextField && nextField.width === 'half';

                if (isHalf && nextIsHalf) {
                    // Pair two half fields in a row
                    formHtml += `<div class="form-row">${buildField(field)}${buildField(nextField)}</div>`;
                    i += 2;
                } else {
                    formHtml += `<div class="form-row full">${buildField(field)}</div>`;
                    i++;
                }
            }

            fieldsInner.innerHTML = formHtml;
            submitBtn.style.display = 'block';

            // Attach file preview listeners
            document.querySelectorAll('.file-upload-input').forEach(input => {
                input.addEventListener('change', function () {
                    handleFilePreview(this);
                });
            });

        } catch (err) {
            fieldsInner.innerHTML = '<div style="color:var(--error);font-size:14px;">Failed to load form fields. Please try another template.</div>';
        }
    }

    function buildField(field) {
        const req = field.required ? '<span class="req">*</span>' : '';
        const requiredAttr = field.required ? 'required' : '';
        const placeholder = field.placeholder ? `placeholder="${field.placeholder}"` : '';
        const helpText = field.help_text ? `<div class="help-text">${field.help_text}</div>` : '';
        const accept = field.accept ? `accept="${field.accept}"` : '';

        let inputHtml = '';

        if (field.type === 'text') {
            inputHtml = `<input type="text" id="${field.name}" name="${field.name}" ${placeholder} ${requiredAttr}>`;
        } else if (field.type === 'textarea') {
            inputHtml = `<textarea id="${field.name}" name="${field.name}" ${placeholder} ${requiredAttr}></textarea>`;
        } else if (field.type === 'file') {
            inputHtml = `
                <div class="file-upload-area" id="upload_area_${field.name}">
                    <input type="file" class="file-upload-input" id="${field.name}" name="${field.name}" ${accept} ${requiredAttr}>
                    <div class="file-upload-icon">📁</div>
                    <div class="file-upload-text"><span>Click to upload</span> or drag & drop</div>
                    ${field.accept ? `<div class="help-text" style="margin-top:4px;">${field.accept}</div>` : ''}
                </div>
                <div class="file-preview" id="preview_${field.name}">
                    <img id="preview_img_${field.name}" src="" alt="Preview">
                    <button type="button" class="remove-btn" onclick="removeFile('${field.name}')">✕</button>
                    <div class="file-name" id="preview_name_${field.name}"></div>
                </div>
            `;
        }

        return `
            <div class="form-group">
                <label for="${field.name}">${field.label}${req}</label>
                ${inputHtml}
                ${field.type !== 'file' ? helpText : ''}
            </div>
        `;
    }

    function handleFilePreview(input) {
        const fieldName = input.id;
        const file = input.files[0];
        if (!file) return;

        const previewContainer = document.getElementById(`preview_${fieldName}`);
        const previewImg = document.getElementById(`preview_img_${fieldName}`);
        const previewName = document.getElementById(`preview_name_${fieldName}`);
        const uploadArea = document.getElementById(`upload_area_${fieldName}`);

        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = e => {
                previewImg.src = e.target.result;
                previewContainer.style.display = 'block';
                uploadArea.style.borderStyle = 'solid';
                uploadArea.style.borderColor = 'var(--accent)';
            };
            reader.readAsDataURL(file);
        } else {
            previewImg.src = '';
            previewContainer.style.display = 'block';
        }

        // Truncate filename
        const name = file.name.length > 18 ? file.name.substring(0, 15) + '…' : file.name;
        previewName.textContent = name;
    }

    function removeFile(fieldName) {
        const input = document.getElementById(fieldName);
        input.value = '';
        document.getElementById(`preview_${fieldName}`).style.display = 'none';
        const uploadArea = document.getElementById(`upload_area_${fieldName}`);
        uploadArea.style.borderStyle = 'dashed';
        uploadArea.style.borderColor = 'var(--border)';
    }

    // Loading state on submit
    document.getElementById('mainForm').addEventListener('submit', function (e) {
        const templateVal = document.getElementById('template').value;
        if (!templateVal) {
            e.preventDefault();
            alert('Please select a template first.');
            return;
        }
        const btn = document.getElementById('submitBtn');
        const label = btn.querySelector('.btn-label');
        btn.classList.add('loading');
        btn.disabled = true;
        label.textContent = 'Generating…';
        document.getElementById('loadingOverlay').classList.add('active');
    });
</script>

</body>
>>>>>>> 7696deadef5fc24f09be324e57b416dce8327d74
</html>