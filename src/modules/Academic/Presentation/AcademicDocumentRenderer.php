<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Academic\Presentation;
final class AcademicDocumentRenderer
{
    public static function html(array $document): string
    {
        ob_start();try{require __DIR__.'/views/academic_document_forms.php';return (string)ob_get_clean();}
        catch(\Throwable $e){ob_end_clean();throw $e;}
    }
    public static function pdf(array $document): string
    {
        $options=new \Dompdf\Options();$options->set('isRemoteEnabled',false);$options->set('defaultFont','DejaVu Sans');
        $pdf=new \Dompdf\Dompdf($options);$pdf->setPaper('A4','portrait');$pdf->loadHtml(self::html($document),'UTF-8');$pdf->render();
        $footerText = in_array((string)($document['status'] ?? 'DRAFT'), ['SIGNED_APP_DOCUMENT', 'PARTIALLY_SIGNED'], true)
            ? 'APP DOCUMENT (Ed25519) - NOT A SCHOOL CA SEAL - {PAGE_NUM}/{PAGE_COUNT}'
            : 'DRAFT APP DOCUMENT - NOT AN OFFICIAL ACADEMIC RESULT - {PAGE_NUM}/{PAGE_COUNT}';
        $pdf->getCanvas()->page_text(30,816,$footerText,
            $pdf->getFontMetrics()->getFont('DejaVu Sans','normal'),7,[0.35,0.15,0.15]);
        return $pdf->output();
    }
}
