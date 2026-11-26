<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Evaluation\Presentation;
final class AssessmentDocumentRenderer
{
    public static function html(array $document): string
    {
        $view=__DIR__.'/views/assessment_document.php';
        if (($document['template']['version'] ?? null)===2) {
            $view=__DIR__.'/views/assessment_document_v2.php';
            if (!hash_equals((string)$document['template']['definition_sha256'],hash_file('sha256',$view))) throw new \DomainException('Phiên bản mẫu đã thay đổi; không thay mẫu của hồ sơ lịch sử.');
        }
        if (($document['source_form'] ?? '')==='BM25') {
            $view=__DIR__.'/views/bm25_source_v1.php';
            $definition=$document['template']['bm25_template'] ?? [];
            if (($definition['version'] ?? null)!==1 || !hash_equals((string)($definition['definition_sha256'] ?? ''),hash_file('sha256',$view))) throw new \DomainException('Phiên bản BM2.5 đã đổi; không thay thế mẫu hồ sơ lịch sử.');
        } elseif (!empty($document['source_form'])) {
            $view=__DIR__.'/views/source_assessor_forms_v1.php';
            if(!hash_equals((string)($document['template']['source_form_sha256'] ?? ''),hash_file('sha256',$view)))throw new \DomainException('Nguồn mẫu đã đổi, không thay mẫu lịch sử.');
        }
        ob_start();try {require $view;return (string)ob_get_clean();}catch(\Throwable $e){ob_end_clean();throw $e;}
    }
    public static function pdf(array $document): string
    {
        $options=new \Dompdf\Options();$options->set('isRemoteEnabled',false);$options->set('defaultFont','DejaVu Sans');
        $document['pdf_export']=true;
        $pdf=new \Dompdf\Dompdf($options);$pdf->loadHtml(self::html($document),'UTF-8');$pdf->setPaper('A4','portrait');$pdf->render();
        $pdf->getCanvas()->page_text(270,815,'{PAGE_NUM} / {PAGE_COUNT}',$pdf->getFontMetrics()->getFont('DejaVu Sans','normal'),8);
        return $pdf->output();
    }
}
