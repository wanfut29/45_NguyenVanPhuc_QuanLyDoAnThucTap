<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not Found');
}
require_once __DIR__ . '/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Mẫu Biên bản | Smart-Thesis</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- TinyMCE CDN -->
    <script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js" referrerpolicy="origin"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; font-size-adjust: from-font; background-color: #f8fafc; }
        h1, h2, h3, h4, .font-headline { font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif; font-size-adjust: from-font; }
        
        .tox-tinymce {
            border-radius: 1.5rem !important;
            border: 2px solid #e2e8f0 !important;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1) !important;
        }
    </style>
</head>
<body class="p-6 md:p-12">

    <div class="max-w-6xl mx-auto">
        <!-- Header Section -->
        <div class="mb-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight">Hệ thống Mẫu Văn bản</h1>
                <p class="text-slate-500 font-medium mt-2">Tự động điền dữ liệu sinh viên vào biểu mẫu hành chính</p>
            </div>
            
            <div class="flex items-center gap-4 bg-white p-3 rounded-3xl shadow-sm border border-slate-200">
                <span class="material-symbols-outlined text-slate-400 pl-2">description</span>
                <select id="templateSelect" onchange="loadTemplate(this.value)" class="bg-transparent border-none outline-none font-bold text-slate-700 pr-8 cursor-pointer">
                    <option value="">-- Chọn mẫu biên bản --</option>
                    <?php
                    require_once 'config/db.php';
                    $stmt = $conn->query("SELECT id, template_name FROM document_templates");
                    while($row = $stmt->fetch()) {
                        echo "<option value='{$row['id']}'>{$row['template_name']}</option>";
                    }
                    ?>
                </select>
            </div>
        </div>

        <!-- Editor Container -->
        <div class="bg-white rounded-[2.5rem] shadow-2xl shadow-slate-200/50 p-2 overflow-hidden border border-slate-100">
            <textarea id="templateEditor">
                <div style="text-align: center; color: #94a3b8; padding-top: 100px;">
                    <p style="font-size: 1.5rem; font-weight: 800;">Vui lòng chọn một mẫu từ danh sách ở trên</p>
                    <p>Hệ thống sẽ tự động nạp dữ liệu và cấu trúc văn bản.</p>
                </div>
            </textarea>
        </div>

        <!-- Action Bar -->
        <div class="mt-8 flex justify-end gap-4">
            <button class="px-8 py-4 bg-slate-100 text-slate-600 font-black rounded-2xl hover:bg-slate-200 transition-all text-xs uppercase tracking-widest">
                Lưu nháp
            </button>
            <button class="px-8 py-4 bg-blue-600 text-white font-black rounded-2xl hover:bg-blue-700 transition-all shadow-lg shadow-blue-200 text-xs uppercase tracking-widest">
                Xuất file PDF
            </button>
        </div>
    </div>

    <!-- JS Logic -->
    <script>
        // Init TinyMCE
        tinymce.init({
            selector: '#templateEditor',
            height: 750,
            plugins: 'advlist autolink lists link image charmap preview anchor searchreplace visualblocks code fullscreen insertdatetime media table help wordcount pagebreak',
            toolbar: 'undo redo | blocks | bold italic forecolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | table image | removeformat | code',
            content_style: 'body { font-family: "Times New Roman", Times, serif; font-size: 14pt; line-height: 1.6; padding: 1in; background: #fff; max-width: 800px; margin: auto; min-height: 1000px; box-shadow: 0 0 20px rgba(0,0,0,0.05); }',
            language: 'vi'
        });

        async function loadTemplate(templateId) {
            if (!templateId) return;

            // Hiệu ứng Loading
            tinymce.activeEditor.setProgressState(true);

            try {
                // Giả định student_id = 1 cho bản demo
                const response = await fetch(`get_template.php?template_id=${templateId}&student_id=1`);
                const data = await response.json();

                if (data.status === 'success') {
                    // Nạp HTML đã được điền sẵn data vào Editor
                    tinymce.activeEditor.setContent(data.html);
                    
                    // Thông báo thành công mượt mà
                    console.log('Template loaded and auto-filled successfully');
                } else {
                    alert('Lỗi: ' + data.message);
                }
            } catch (error) {
                console.error('Fetch Error:', error);
                alert('Không thể kết nối với máy chủ nạp mẫu.');
            } finally {
                tinymce.activeEditor.setProgressState(false);
            }
        }
    </script>
</body>
</html>
