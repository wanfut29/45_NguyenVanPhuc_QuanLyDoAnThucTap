<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Biên bản Hội đồng | Smart-Thesis Editor</title>
    
    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- TinyMCE via CDN (Free tier) -->
    <script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js" referrerpolicy="origin"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            font-size-adjust: from-font;
            background-color: #f1f5f9; /* Slate 100 */
        }

        h1, h2, h3, h4, .font-headline {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
            font-size-adjust: from-font;
        }

        /* Tùy chỉnh giao diện Editor giống Word (A4 Paper style) */
        .tox-tinymce {
            border: none !important;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1) !important;
            border-radius: 0.5rem !important;
        }

        .editor-container {
            max-width: 900px;
            margin: 2rem auto;
        }
    </style>
</head>
<body class="p-4 md:p-8">

    <div class="max-w-5xl mx-auto">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-8">
            <div>
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Trình soạn thảo Biên bản</h1>
                <p class="text-slate-500 text-sm mt-1">Chuẩn soạn thảo hành chính Smart-Thesis Edition</p>
            </div>
            <div class="flex flex-wrap gap-3 w-full sm:w-auto">
                <button type="button" onclick="history.back()" class="flex-1 sm:flex-none px-6 py-2.5 bg-white text-slate-600 font-bold rounded-xl border border-slate-200 hover:bg-slate-50 transition-all text-sm">
                    Quay lại
                </button>
                <button type="button" onclick="saveDocument('draft')" class="flex-1 sm:flex-none px-6 py-2.5 bg-slate-800 text-white font-bold rounded-xl hover:bg-black transition-all shadow-lg text-sm">
                    Lưu nháp
                </button>
                <button type="button" onclick="saveDocument('finalized')" class="w-full sm:w-auto px-6 py-2.5 bg-blue-600 text-white font-bold rounded-xl hover:bg-blue-700 transition-all shadow-lg shadow-blue-200 text-sm">
                    Chốt biên bản
                </button>
            </div>
        </div>

        <!-- Form chính -->
        <form id="docForm" class="space-y-6">
            <input type="hidden" name="id" id="docId" value="0">
            
            <div class="bg-white p-8 rounded-[2rem] shadow-sm border border-slate-200">
                <div class="mb-6">
                    <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">Tiêu đề biên bản</label>
                    <input type="text" name="title" id="docTitle" 
                        class="w-full px-6 py-4 bg-slate-50 border-2 border-transparent focus:border-blue-500 focus:bg-white rounded-2xl text-lg font-bold text-slate-800 transition-all outline-none"
                        placeholder="VD: Biên bản Hội đồng Chấm Đồ án - Nhóm 01" value="Biên bản Hội đồng Chấm Đồ án TN">
                </div>

                <div>
                    <label class="block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">Nội dung văn bản</label>
                    <textarea id="wordEditor" name="content">
                        <div style="text-align: center; font-family: 'Times New Roman', serif; font-size: 14pt;">
                            <table style="width: 100%; border-collapse: collapse; border: none;">
                                <tbody>
                                    <tr>
                                        <td style="width: 45%; text-align: center; vertical-align: top;">
                                            <p style="margin: 0; font-weight: bold; text-transform: uppercase;">TRƯỜNG ĐẠI HỌC</p>
                                            <p style="margin: 0; font-weight: bold; text-transform: uppercase;">KỸ THUẬT - CÔNG NGHỆ CẦN THƠ</p>
                                            <p style="margin: 0; font-weight: bold;">KHOA CÔNG NGHỆ THÔNG TIN</p>
                                            <p style="margin: 0;">Số: ....../BB-HĐ</p>
                                        </td>
                                        <td style="width: 55%; text-align: center; vertical-align: top;">
                                            <p style="margin: 0; font-weight: bold; text-transform: uppercase;">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</p>
                                            <p style="margin: 0; font-weight: bold;">Độc lập - Tự do - Hạnh phúc</p>
                                            <p style="margin: 0; font-style: italic;">Cần Thơ, ngày ..... tháng ..... năm 2026</p>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            <br><br>
                            <h2 style="font-size: 16pt; font-weight: bold; text-transform: uppercase; margin-bottom: 5px;">BIÊN BẢN HỘI ĐỒNG CHẤM ĐỒ ÁN TỐT NGHIỆP</h2>
                            <p style="font-style: italic;">(Kèm theo Quyết định số ..... ngày ..... tháng ..... năm 2026 của Hiệu trưởng)</p>
                            <br>
                        </div>
                        <div style="text-align: left; font-family: 'Times New Roman', serif; font-size: 14pt; line-height: 1.5;">
                            <p><strong>1. Thời gian, địa điểm:</strong> .....................................................................................................</p>
                            <p><strong>2. Thành phần Hội đồng:</strong></p>
                            <ul>
                                <li>Chủ tịch: .........................................................................................................................</li>
                                <li>Thư ký: ..........................................................................................................................</li>
                                <li>Ủy viên: ..........................................................................................................................</li>
                            </ul>
                            <p><strong>3. Nội dung diễn biến:</strong></p>
                            <p>- Sinh viên trình bày tóm tắt nội dung đồ án...</p>
                            <p>- Các câu hỏi của Hội đồng và phần trả lời của sinh viên...</p>
                            <br><br><br>
                            <table style="width: 100%; border-collapse: collapse; border: none;">
                                <tbody>
                                    <tr>
                                        <td style="width: 50%; text-align: center;"><strong>THƯ KÝ HỘI ĐỒNG</strong></td>
                                        <td style="width: 50%; text-align: center;"><strong>CHỦ TỊCH HỘI ĐỒNG</strong></td>
                                    </tr>
                                    <tr>
                                        <td style="height: 100px;"></td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td style="text-align: center;">(Ký và ghi rõ họ tên)</td>
                                        <td style="text-align: center;">(Ký và ghi rõ họ tên)</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </textarea>
                </div>
            </div>
        </form>
    </div>

    <!-- Script Init TinyMCE -->
    <script>
        tinymce.init({
            selector: '#wordEditor',
            height: 800,
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
                'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'media', 'table', 'help', 'wordcount', 'pagebreak'
            ],
            toolbar: 'undo redo | blocks | ' +
                'bold italic forecolor | alignleft aligncenter ' +
                'alignright alignjustify | bullist numlist outdent indent | ' +
                'table image pagebreak | removeformat | help',
            content_style: 'body { font-family: "Times New Roman", Times, serif; font-size: 14pt; line-height: 1.5; padding: 1in; max-width: 8.27in; margin: auto; background: white; min-height: 11.69in; box-shadow: 0 0 10px rgba(0,0,0,0.1); }',
            font_family_formats: 'Andale Mono=andale mono,times; Arial=arial,helvetica,sans-serif; Arial Black=arial black,avant garde; Book Antiqua=book antiqua,palatino; Comic Sans MS=comic sans ms,sans-serif; Courier New=courier new,courier; Georgia=georgia,palatino; Helvetica=helvetica; Impact=impact,chicago; Symbol=symbol; Tahoma=tahoma,arial,helvetica,sans-serif; Terminal=terminal,monaco; Times New Roman=times new roman,times; Trebuchet MS=trebuchet ms,geneva; Verdana=verdana,geneva; Webdings=webdings; Wingdings=wingdings,zapf dingbats',
            fontsize_formats: '8pt 10pt 12pt 14pt 18pt 24pt 36pt',
            language: 'vi', // Yêu cầu có file ngôn ngữ nếu muốn tiếng Việt hoàn toàn
            setup: function (editor) {
                editor.on('init', function () {
                    editor.getContainer().style.transition = 'all 0.5s ease';
                });
            }
        });

        async function saveDocument(status) {
            const title = document.getElementById('docTitle').value;
            const content = tinymce.get('wordEditor').getContent();
            const id = document.getElementById('docId').value;

            if (!title) {
                alert('Vui lòng nhập tiêu đề!');
                return;
            }

            const formData = new FormData();
            formData.append('id', id);
            formData.append('title', title);
            formData.append('content', content);
            formData.append('status', status);

            try {
                const response = await fetch('save_document.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.status === 'success') {
                    document.getElementById('docId').value = result.doc_id;
                    alert(result.message);
                } else {
                    alert('Lỗi: ' + result.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Có lỗi xảy ra khi kết nối server.');
            }
        }
    </script>
</body>
</html>
