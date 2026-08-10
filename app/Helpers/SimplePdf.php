<?php
namespace App\Helpers;

final class SimplePdf
{
    public static function save(string $absolutePath,string $title,array $lines): void
    {
        $all=array_merge([$title,''],self::wrapLines($lines));
        $content="BT\n/F1 11 Tf\n50 800 Td\n";
        foreach(array_slice($all,0,57) as $i=>$line){
            if($i>0)$content.="0 -13 Td\n";
            $content.='('.self::pdfText((string)$line).") Tj\n";
        }
        $content.="ET\n";
        $objects=[
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
            "<< /Length ".strlen($content)." >>\nstream\n".$content."endstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf="%PDF-1.4\n";$offsets=[0];
        foreach($objects as $i=>$object){$offsets[]=strlen($pdf);$pdf.=($i+1)." 0 obj\n".$object."\nendobj\n";}
        $xref=strlen($pdf);$pdf.="xref\n0 ".(count($objects)+1)."\n0000000000 65535 f \n";
        for($i=1;$i<=count($objects);$i++)$pdf.=sprintf("%010d 00000 n \n",$offsets[$i]);
        $pdf.="trailer\n<< /Size ".(count($objects)+1)." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF";
        $dir=dirname($absolutePath);if(!is_dir($dir))mkdir($dir,0755,true);
        if(file_put_contents($absolutePath,$pdf)===false)throw new \RuntimeException('Could not write generated PDF.');
    }

    private static function wrapLines(array $lines): array
    {
        $out=[];foreach($lines as $line){foreach(explode("\n",wordwrap((string)$line,88,"\n",true)) as $part)$out[]=$part;}return $out;
    }

    private static function pdfText(string $value): string
    {
        $value=str_replace(['£','°','—','–'],['GBP ',' deg ','-','-'],$value);
        if(function_exists('iconv'))$value=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$value)?:$value;
        return str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$value);
    }
}
