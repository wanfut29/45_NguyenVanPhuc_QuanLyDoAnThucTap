<?php

/**
 * ExcelService — Powered by PhpSpreadsheet
 *
 * Hỗ trợ xuất file .xlsx chuyên nghiệp với Header được định dạng, 
 * màu sắc xen kẽ (Zebra rows) và tự động căn chỉnh độ rộng cột.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Conditional;

class ExcelService
{
    private Spreadsheet $spreadsheet;
    private int $sheetCount = 0;

    public function __construct(string $title = 'Báo cáo CTUT', string $author = 'CTUT Thesis System')
    {
        $this->spreadsheet = new Spreadsheet();
        $this->spreadsheet->getProperties()
            ->setCreator($author)
            ->setLastModifiedBy($author)
            ->setTitle($title)
            ->setSubject($title);
        
        // Xóa sheet mặc định được tạo ra khi khởi tạo
        $this->spreadsheet->removeSheetByIndex(0);
    }

    /**
     * Thêm một sheet vào file Excel.
     */
    public function addSheet(string $sheetName, array $headers, array $rows, array $widths = []): void
    {
        // Tên sheet tối đa 31 ký tự và không chứa ký tự đặc biệt
        $safeName = substr(preg_replace('/[*?:\\\\\/\[\]]/', '', $sheetName), 0, 31);
        
        $sheet = $this->spreadsheet->createSheet($this->sheetCount++);
        $sheet->setTitle($safeName ?: 'Sheet' . $this->sheetCount);

        // 1. Ghi Header
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '1', $header);
            $col++;
        }
        $lastCol = chr(ord('A') + count($headers) - 1);

        // Định dạng Header
        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E3A5F']
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
            ],
        ];
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray($headerStyle);
        $sheet->getRowDimension(1)->setRowHeight(30);

        // 2. Ghi Dữ liệu (Bulk writing for speed)
        $rowCount = count($rows);
        if ($rowCount > 0) {
            $sheet->fromArray($rows, NULL, 'A2');
            
            $lastRow = $rowCount + 1;

            // Zebra Rows (Sử dụng Conditional Formatting để tối ưu tốc độ)
            $conditional = new Conditional();
            $conditional->setConditionType(Conditional::CONDITION_EXPRESSION)
                        ->addCondition('MOD(ROW(),2)=1'); // Dòng lẻ (vì header là dòng 1)
            $conditional->getStyle()->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB('F1F5F9');

            $sheet->getStyle("A2:{$lastCol}{$lastRow}")->setConditionalStyles([$conditional]);

            // Thiết lập chiều cao dòng hàng loạt (nếu thư viện hỗ trợ tốt, không thì loop)
            for ($i = 2; $i <= $lastRow; $i++) {
                $sheet->getRowDimension($i)->setRowHeight(22);
            }
        } else {
            $lastRow = 1;
        }

        // Định dạng chung cho vùng dữ liệu
        $dataStyle = [
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'E2E8F0'],
                ],
            ],
        ];
        if ($lastRow > 1) {
            $sheet->getStyle("A2:{$lastCol}{$lastRow}")->applyFromArray($dataStyle);
        }

        // 3. Tự động căn chỉnh độ rộng cột
        $col = 'A';
        for ($i = 0; $i < count($headers); $i++) {
            if (isset($widths[$i])) {
                $sheet->getColumnDimension($col)->setWidth($widths[$i]);
            } else {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            $col++;
        }

        // Cố định hàng đầu tiên (Header)
        $sheet->freezePane('A2');
    }

    /**
     * Xuất về trình duyệt.
     */
    public function download(string $filename): void
    {
        $writer = new Xlsx($this->spreadsheet);
        
        // Clean any unexpected output
        if (ob_get_length()) ob_clean();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $safeName = rawurlencode($filename . '.xlsx');
        header("Content-Disposition: attachment; filename=\"{$filename}.xlsx\"; filename*=UTF-8''{$safeName}");
        header('Cache-Control: max-age=0');
        header('Expires: Fri, 01 Jan 2010 00:00:00 GMT'); // Force no-cache
        header('Pragma: public');

        $writer->save('php://output');
        exit;
    }

    /**
     * Lưu file vào server (cho mục đích test hoặc lưu trữ).
     */
    public function save(string $filepath): void
    {
        $writer = new Xlsx($this->spreadsheet);
        $writer->save($filepath);
    }

    /**
     * Phương thức tĩnh để đọc dữ liệu từ file Excel (.xlsx, .xls)
     * Trả về mảng 2 chiều (bỏ qua dòng tiêu đề).
     */
    public static function readFromFile(string $filePath): array
    {
        if (!file_exists($filePath)) {
            throw new Exception("File không tồn tại: $filePath");
        }

        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();

        // Loại bỏ dòng tiêu đề (dòng đầu tiên)
        array_shift($rows);

        return $rows;
    }

    /**
     * Tạo và tải ngay lập tức một file mẫu Excel.
     */
    public static function downloadTemplate(string $filename, array $headers, array $widths = []): void
    {
        $service = new self("Template $filename");
        $service->addSheet($filename, $headers, [], $widths);
        $service->download($filename);
    }
}
