<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Academic\Domain;

final class AcademicDocumentTemplateCatalog
{
    public const VERSION = 'CTUT_339_ADAPTED_FORMS_V1';
    public const SOURCE_HASH = 'f33fe38aad93d0be8894e3a03cb71adddd93b5314086ac24b952ff8c9d3d9337';
    public const LETTER_SOURCE_HASH = '3b4faf03be6d3070ed2a31eeda81f9d48953173a88bfecc3f809332e538ff50e';

    public static function all(): array
    {
        $manager = ['admin','dean','secretary'];
        $assessor = ['admin','dean','secretary','lecturer'];
        $items = [
            'BM11'=>['Giấy giới thiệu','registration',$manager,['delegated'],['purpose'=>'Nội dung liên hệ','recipient'=>'Đơn vị nhận','valid_until'=>'Hiệu lực giấy (cần nguồn xác nhận)'],103,145],
            'BM12'=>['Danh sách đề xuất đề tài được xét duyệt','round',$manager,['delegated'],['decision_reference'=>'Nguồn quyết định xét duyệt'],146,222],
            'BM13'=>['Danh sách Hội đồng ĐATN/KLTN, TTTN','round',$manager,['delegated'],['decision_reference'=>'Nguồn quyết định thành lập Hội đồng'],223,278],
            'BM14'=>['Danh sách sinh viên đủ điều kiện thực hiện','round',$manager,['delegated'],['decision_reference'=>'Nguồn quyết định đủ điều kiện'],279,323],
            'BM15'=>['Danh sách sinh viên đăng ký đề tài','round',$manager,['delegated'],['notes'=>'Ghi chú danh sách đăng ký'],324,414],
            'BM16'=>['Danh sách phân công hướng dẫn và giao đề tài','round',$manager,['delegated'],['decision_reference'=>'Nguồn quyết định giao đề tài'],415,478],
            'BM17'=>['Đơn đề nghị điều chỉnh hoặc thay đổi','registration',['student'],['student'],['request_type'=>'Nội dung đề nghị điều chỉnh','reason'=>'Lý do đề nghị','requested_change'=>'Thông tin đề nghị thay đổi'],479,513],
            'BM18'=>['Báo cáo tiến độ thực hiện','registration',['student','lecturer','admin','dean','secretary'],['student','supervisor'],['reporting_period'=>'Kỳ báo cáo','completed_work'=>'Nội dung đã thực hiện','remaining_work'=>'Nội dung chưa hoàn thành','next_plan'=>'Kế hoạch tiếp theo'],514,575],
            'BM21'=>['Danh sách Ban chấm và phân công phản biện TTTN','round',$manager,['delegated'],['decision_reference'=>'Nguồn quyết định phân công Ban chấm/CBPB'],603,674],
            'BM22'=>['Nhận xét và đánh giá của cán bộ hướng dẫn','registration',['lecturer'],['supervisor'],['presentation'=>'Hình thức thuyết minh','drawings'=>'Bản vẽ (nếu có)','achievements'=>'Nội dung đạt được so với đề cương','limitations'=>'Những vấn đề còn hạn chế','conclusion'=>'Kết luận và đề nghị','attitude'=>'Thái độ, tác phong, chuyên cần'],675,745],
            'BM23A'=>['Nhận xét phản biện đồ án hoặc khóa luận','registration',['lecturer'],['examiner'],['presentation'=>'Hình thức thuyết minh','drawings'=>'Bản vẽ (nếu có)','content_review'=>'Nhận xét nội dung','limitations'=>'Những vấn đề còn hạn chế','questions'=>'Câu hỏi phản biện','conclusion'=>'Kết luận và đề nghị'],746,774],
            'BM23B'=>['Nhận xét và đánh giá phản biện thực tập','registration',['lecturer'],['examiner'],['presentation'=>'Hình thức báo cáo','content_review'=>'Nhận xét nội dung thực tập','limitations'=>'Những vấn đề còn hạn chế','conclusion'=>'Kết luận và đề nghị'],775,824],
            'BM24'=>['Phiếu đánh giá của thành viên Ban chấm','registration',['lecturer'],['assessor'],['presentation'=>'Hình thức bài thuyết minh','content_review'=>'Nội dung bài thuyết minh','oral_presentation'=>'Trình bày báo cáo','answers'=>'Trả lời câu hỏi'],825,896],
            'BM25'=>['Biên bản Ban chấm đồ án hoặc khóa luận','registration',['lecturer','admin','dean','secretary'],['chair','secretary'],['opening_time'=>'Thời gian bắt đầu','attendance'=>'Thành phần có mặt/vắng mặt','presentation'=>'Tóm tắt trình bày','questions_answers'=>'Câu hỏi, trả lời và thảo luận','limitations'=>'Tồn tại','required_changes'=>'Yêu cầu chỉnh sửa','resolution'=>'Ý kiến/đề nghị của Ban chấm','closing_time'=>'Thời gian kết thúc'],897,1035],
            'BM26A'=>['Phiếu đánh giá của cơ quan hoặc doanh nghiệp','registration',['enterprise'],['enterprise'],['attendance'=>'Hiện diện và vắng mặt','attitude'=>'Thái độ, chấp hành kỷ luật','soft_skills'=>'Kỹ năng mềm','professional_knowledge'=>'Kiến thức chuyên môn','comment'=>'Nhận xét của đơn vị'],1036,1198],
            'BM26B'=>['Phiếu quy đổi đánh giá doanh nghiệp','registration',$manager,['delegated'],['source_evaluation'=>'Nguồn phiếu đánh giá doanh nghiệp','conversion_basis'=>'Quy tắc quy đổi đã được duyệt','conversion_review'=>'Nhận xét rà soát quy đổi'],1199,1330],
            'BM31'=>['Trang bìa chính báo cáo','registration',['student','lecturer','admin','dean','secretary'],[],[],1478,1550],
            'BM32'=>['Trang bìa phụ báo cáo','registration',['student','lecturer','admin','dean','secretary'],['student','supervisor'],[],1551,1639],
        ];
        $out=[];
        foreach ($items as $code=>$v) {
            $out[$code]=['code'=>$code,'title'=>$v[0],'scope'=>$v[1],'creator_roles'=>$v[2],
                'signature_slots'=>$v[3],'fields'=>$v[4],'source_paragraphs'=>[$v[5],$v[6]],
                'version'=>self::VERSION,'source_sha256'=>self::SOURCE_HASH,
                'required_fields'=>array_values(array_diff(array_keys($v[4]),['drawings','notes','limitations']))];
        }
        return $out;
    }

    public static function get(string $code): array
    {
        return self::all()[$code] ?? throw new \InvalidArgumentException('UNKNOWN_TEMPLATE');
    }

    public static function enterpriseCriteria(): array
    {
        return ['Chấp hành nội quy công ty, nhà máy','Tuân thủ thời gian làm việc','Thái độ ứng xử, giao tiếp với CB-CNV',
            'Ý thức bảo vệ tài sản công ty','Ý thức an toàn lao động','Làm việc độc lập','Làm việc theo nhóm',
            'Năng động, tích cực trong công việc','Mức độ tìm hiểu, học hỏi kiến thức chuyên môn',
            'Mức độ cập nhật hiểu biết những vấn đề cấp thiết của công ty','Mức độ hoàn thành công việc được giao',
            'Khả năng nghiên cứu hồ sơ công ty và viết báo cáo thực tập','Khả năng nhận thức, thu thập và xử lý thông tin trong thực tập'];
    }
}
