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
    <title>Đánh giá Đồ án | Smart-Thesis Smart-Context</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- TinyMCE CDN -->
    <script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js" referrerpolicy="origin"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; font-size-adjust: from-font; background-color: #f1f5f9; }
        h1, h2, h3, h4, .font-headline { font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif; font-size-adjust: from-font; }
        
        /* Highlight vùng có thể sửa để GV dễ nhận biết */
        .mceEditable {
            outline: 2px dashed #3b82f6 !important;
            background-color: #eff6ff !important;
            min-height: 200px;
        }

        .tox-tinymce {
            border-radius: 1.5rem !important;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1) !important;
        }
    </style>
</head>
<body class="p-6 md:p-12">

    <div class="max-w-5xl mx-auto">
        <!-- Header & Status -->
        <div class="mb-8 flex justify-between items-end">
            <div>
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Cổng Đánh giá Giảng viên</h1>
                <p class="text-slate-500 text-sm mt-1">Hệ thống đang tự động nhận diện vai trò và nạp biểu mẫu...</p>
            </div>
            <div id="roleBadge" class="px-4 py-2 bg-white rounded-full border border-slate-200 text-xs font-black text-slate-400 uppercase tracking-widest shadow-sm">
                Đang xác thực...
            </div>
        </div>

        <!-- Editor Wrapper -->
        <div class="relative">
            <textarea id="smartEditor">
                <p style="text-align: center; padding-top: 100px; color: #94a3b8;">Đang khởi tạo môi trường soạn thảo chuyên biệt...</p>
            </textarea>
        </div>

        <!-- Submit Actions -->
        <div class="mt-8 flex justify-end gap-4">
            <button class="px-8 py-3 bg-white text-slate-600 font-bold rounded-2xl border border-slate-200 hover:bg-slate-50 transition-all text-xs">
                LƯU BẢN NHÁP
            </button>
            <button class="px-8 py-3 bg-blue-600 text-white font-black rounded-2xl hover:bg-blue-700 transition-all shadow-lg shadow-blue-200 text-xs tracking-widest">
                XÁC NHẬN ĐÁNH GIÁ
            </button>
        </div>
    </div>

    <script>
        // 1. Cấu hình TinyMCE với Plugin Non-Editable
        tinymce.init({
            selector: '#smartEditor',
            height: 700,
            plugins: 'noneditable advlist autolink lists link image charmap preview anchor code fullscreen table wordcount pagebreak',
            toolbar: 'undo redo | blocks | bold italic forecolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | table | removeformat | code',
            
            // QUAN TRỌNG: Cấu hình class cho vùng không được sửa và vùng được sửa
            noneditable_class: 'mceNonEditable',
            editable_class: 'mceEditable',
            
            content_style: 'body { font-family: "Times New Roman", Times, serif; font-size: 14pt; line-height: 1.6; padding: 1in; background: white; max-width: 800px; margin: auto; }',
            
            setup: function (editor) {
                editor.on('init', function () {
                    // Sau khi editor sẵn sàng, bắt đầu luồng tự động nạp
                    initSmartContext();
                });
            }
        });

        // 2. Luồng xử lý tự động nhận diện vai trò và nạp mẫu
        async function initSmartContext() {
            try {
                // Bước A: Kiểm tra vai trò
                const initRes = await fetch('init_editor.php');
                const initData = await initRes.json();
                
                if (initData.status === 'success') {
                    // Cập nhật giao diện vai trò
                    document.getElementById('roleBadge').innerText = initData.role.replace(/_/g, ' ');
                    document.getElementById('roleBadge').classList.add('text-blue-600', 'border-blue-100');

                    // Bước B: Nếu có auto_load_id, nạp mẫu tương ứng
                    if (initData.auto_load_id) {
                        const templateRes = await fetch(`get_template.php?template_id=${initData.auto_load_id}&student_id=1`);
                        const templateData = await templateRes.json();
                        
                        if (templateData.status === 'success') {
                            // Đổ nội dung vào TinyMCE
                            tinymce.activeEditor.setContent(templateData.html);
                            console.log('Smart-Context: Biểu mẫu đã được nạp thành công.');
                        }
                    }
                }
            } catch (error) {
                console.error('Lỗi khởi tạo Smart-Context:', error);
            }
        }
    </script>
</body>
</html>
