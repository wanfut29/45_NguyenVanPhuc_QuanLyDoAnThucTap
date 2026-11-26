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
    <title>Soạn thảo Biên bản | Smart-Thesis Word Editor</title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- CKEditor 5 Decoupled Document Build CDN -->
    <script src="https://cdn.ckeditor.com/ckeditor5/40.0.0/decoupled-document/ckeditor.js"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            font-size-adjust: from-font;
            background-color: #f3f4f6; /* bg-gray-100 */
        }

        h1, h2, h3, h4, .font-headline {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
            font-size-adjust: from-font;
        }

        /* 1. Tùy chỉnh vùng soạn thảo CKEditor để giống tờ giấy A4 */
        .document-editor {
            border: 1px solid #e5e7eb;
            background: white;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); /* shadow-2xl */
            width: 794px; /* Chuẩn A4 pixel (tương đối) */
            min-height: 1123px; /* Chuẩn A4 pixel (tương đối) */
            padding: 1in; /* Lề giấy chuẩn */
            margin: 2rem auto;
            outline: none;
            cursor: text;
        }

        /* 2. Ép font chữ và kích thước theo chuẩn hành chính Việt Nam */
        .ck-content {
            font-family: 'Times New Roman', Times, serif !important;
            font-size: 14pt !important;
            line-height: 1.6 !important;
            color: #1a1a1a;
        }

        /* Tùy chỉnh thanh công cụ Decoupled */
        .ck-toolbar-container {
            border-bottom: 1px solid #d1d5db !important;
            background: white !important;
            padding: 0.5rem 1rem !important;
            display: flex;
            justify-content: center;
        }

        .ck.ck-toolbar {
            border: none !important;
            background: transparent !important;
        }

        /* Ẩn viền focus mặc định của CKEditor */
        .ck.ck-editor__editable_inline {
            border: none !important;
            box-shadow: none !important;
        }
    </style>
</head>
<body>

    <!-- Header / Navbar mô phỏng Google Docs -->
    <div class="bg-white border-b border-gray-200 px-6 py-3 flex justify-between items-center no-print">
        <div class="flex items-center gap-4">
            <div class="bg-blue-600 p-2 rounded-lg">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            </div>
            <div>
                <h1 class="text-lg font-bold text-gray-800 leading-none">Biên bản Bảo vệ Đồ án</h1>
                <p class="text-xs text-gray-400 mt-1">Smart-Thesis | Auto-saved at <?= date('H:i') ?></p>
            </div>
        </div>
        <div class="flex gap-3">
            <button type="button" onclick="window.print()" class="px-4 py-2 text-gray-600 font-semibold text-sm hover:bg-gray-100 rounded-lg transition-all">Xuất PDF</button>
            <button type="button" id="btnSave" form="minutesForm" class="px-6 py-2 bg-blue-600 text-white font-bold text-sm rounded-lg hover:bg-blue-700 shadow-lg shadow-blue-200 transition-all">Lưu Biên Bản</button>
        </div>
    </div>

    <!-- FORM XỬ LÝ DỮ LIỆU -->
    <form id="minutesForm" action="save_minutes.php" method="POST">
        
        <!-- CKEditor 5 TOOLBAR CONTAINER (Sticky) -->
        <div id="toolbar-container" class="sticky top-0 z-50 bg-white border-b border-gray-200 shadow-sm no-print">
            <!-- Thanh công cụ sẽ được nạp vào đây bằng Javascript -->
        </div>

        <!-- DOCUMENT AREA -->
        <div class="flex justify-center bg-gray-100 min-h-screen">
            
            <!-- CKEditor 5 EDITABLE CONTAINER -->
            <div id="editor" class="document-editor ck-content">
                <!-- Nội dung mẫu ban đầu -->
                <div style="text-align: center;">
                    <p><strong>CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</strong></p>
                    <p><strong>Độc lập - Tự do - Hạnh phúc</strong></p>
                    <p>-------------------------</p>
                    <br>
                    <h2 style="font-size: 16pt;"><strong>BIÊN BẢN CHẤM BẢO VỆ ĐỒ ÁN TỐT NGHIỆP</strong></h2>
                    <br>
                </div>
                <p><strong>1. Thông tin sinh viên:</strong></p>
                <p>- Họ và tên: .....................................................................................................................</p>
                <p>- MSSV: ..........................................................................................................................</p>
                <p><strong>2. Nội dung nhận xét:</strong></p>
                <p>- ......................................................................................................................................</p>
                <p>- ......................................................................................................................................</p>
                <br><br>
                <p style="text-align: right; font-style: italic;">Ngày ..... tháng ..... năm 2026</p>
            </div>

        </div>

        <!-- HIDDEN DATA FIELD -->
        <input type="hidden" name="content" id="contentData">
    </form>

    <!-- JS INITIALIZATION -->
    <script>
        let editorInstance;

        // 1. Khởi tạo CKEditor 5 DecoupledEditor
        DecoupledEditor
            .create(document.querySelector('#editor'), {
                toolbar: {
                    items: [
                        'heading', '|',
                        'fontfamily', 'fontsize', 'fontColor', 'bold', 'italic', 'underline', 'strikethrough', '|',
                        'alignment', '|',
                        'numberedList', 'bulletedList', '|',
                        'outdent', 'indent', '|',
                        'insertTable', '|',
                        'imageUpload', 'link', 'blockQuote', '|',
                        'undo', 'redo'
                    ]
                },
                language: 'vi'
            })
            .then(editor => {
                editorInstance = editor;

                // 2. CHÈN THANH CÔNG CỤ (TOOLBAR) VÀO CONTAINER RIÊNG
                const toolbarContainer = document.querySelector('#toolbar-container');
                toolbarContainer.appendChild(editor.ui.view.toolbar.element);

                console.log('CKEditor 5 Decoupled đã sẵn sàng!');
            })
            .catch(error => {
                console.error('Lỗi khi khởi tạo Editor:', error);
            });

        // 3. XỬ LÝ LƯU DỮ LIỆU KHI SUBMIT FORM
        const form = document.getElementById('minutesForm');
        const btnSave = document.getElementById('btnSave');

        btnSave.addEventListener('click', (e) => {
            // Chặn submit mặc định để xử lý data
            e.preventDefault();

            if (editorInstance) {
                // TRÍCH XUẤT NỘI DUNG HTML TỪ EDITOR
                const data = editorInstance.getData();
                
                // GÁN VÀO THẺ HIDDEN INPUT
                document.getElementById('contentData').value = data;

                console.log('Dữ liệu đã được gán vào form:', data);

                // Gửi form đi
                form.submit();
            }
        });
    </script>

    <style>
        /* CSS hỗ trợ in ấn (Print mode) */
        @media print {
            body { background: white; }
            .no-print { display: none !important; }
            .document-editor {
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                width: 100% !important;
                border: none !important;
            }
            .ck-toolbar-container { display: none !important; }
        }
    </style>
</body>
</html>
