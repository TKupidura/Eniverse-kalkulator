<?php
if (!defined('ABSPATH')) exit;

/* A4 PDF, no HTML execution, fonts or remote asset downloads. */
function eniverse_quote_pdf_model($encoded) {
    if (!is_string($encoded) || strlen($encoded)>60000 || $encoded==='') return null;
    $raw=base64_decode($encoded,true);
    if ($raw===false) return null;
    $m=json_decode($raw,true,32);
    if (!is_array($m) || ($m['v']??null)!==1 || !in_array($m['billing']??'',array('project','annual','monthly'),true)) return null;
    foreach (array('package','hero','heroNote','depositNote') as $k)
        if (!isset($m[$k]) || !is_string($m[$k]) || strlen($m[$k])>2000) return null;
    if (strlen($m['package'])>100 || strlen($m['hero'])>250 || strlen($m['heroNote'])>500) return null;
    foreach (array('config','project','cyc','payments','highlights') as $k) {
        if (!isset($m[$k]) || !is_array($m[$k]) || count($m[$k])>150) return null;
        foreach ($m[$k] as $r) {
            if (!is_array($r) || !isset($r[0],$r[1]) || !is_string($r[0]) || !is_string($r[1]) || strlen($r[0])>2000 || strlen($r[1])>2000) return null;
            if (isset($r[2]) && (!is_string($r[2]) || strlen($r[2])>2000)) return null;
        }
    }
    if (!isset($m['included']) || !is_array($m['included']) || count($m['included'])>150) return null;
    foreach ($m['included'] as $s) if (!is_string($s) || strlen($s)>2000) return null;
    return $m;
}
class Eniverse_Quote_PDF {
    private $pages=array(), $s='', $y=0, $date='', $valid_until='';
    private $special=array('Ą'=>'Aogonek','ą'=>'aogonek','Ć'=>'Cacute','ć'=>'cacute','Ę'=>'Eogonek','ę'=>'eogonek','Ł'=>'Lslash','ł'=>'lslash','Ń'=>'Nacute','ń'=>'nacute','Ó'=>'Oacute','ó'=>'oacute','Ś'=>'Sacute','ś'=>'sacute','Ź'=>'Zacute','ź'=>'zacute','Ż'=>'Zdotaccent','ż'=>'zdotaccent','–'=>'endash','—'=>'emdash','×'=>'multiply','„'=>'quotedblbase','”'=>'quotedblright','“'=>'quotedblleft','’'=>'quoteright','…'=>'ellipsis','•'=>'bullet','é'=>'eacute','ü'=>'udieresis','ö'=>'odieresis','ä'=>'adieresis','ß'=>'germandbls','á'=>'aacute','č'=>'ccaron','ř'=>'rcaron','š'=>'scaron','ž'=>'zcaron');
    private $codes=array(), $unicode=array();
    public function __construct($date='', $valid_until='') {
        $this->date=is_string($date)&&preg_match('/^\d{2}\.\d{2}\.\d{4}$/D',$date)?$date:'';
        $this->valid_until=is_string($valid_until)&&preg_match('/^\d{2}\.\d{2}\.\d{4}$/D',$valid_until)?$valid_until:'';
        $i=128;
        foreach ($this->special as $ch=>$glyph) { $this->codes[$ch]=$i; $this->unicode[$i]=$ch; $i++; }
        $this->page();
    }
    private function clean($s) {
        return trim(preg_replace('/\s+/u',' ',(string)$s)??'');
    }
    private function hex($s) {
        $out='';
        foreach (preg_split('//u',$this->clean($s),-1,PREG_SPLIT_NO_EMPTY)?:array() as $ch) {
            if (isset($this->codes[$ch])) $out.=chr($this->codes[$ch]);
            elseif (strlen($ch)===1 && ord($ch)>=32 && ord($ch)<=126) $out.=$ch;
            else { $ascii=function_exists('iconv')?@iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$ch):false; $out.=is_string($ascii)&&$ascii!==''?preg_replace('/[^\x20-\x7e]/','?',$ascii):'?'; }
        }
        return strtoupper(bin2hex($out));
    }
    private function width($s,$size,$bold=false) {
        static $regular=null,$heavy=null;
        if ($regular===null) {
            $regular=explode(',','278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584');
            $heavy=explode(',','278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584');
        }
        $map=array('Ą'=>'A','ą'=>'a','Ć'=>'C','ć'=>'c','Ę'=>'E','ę'=>'e','Ł'=>'L','ł'=>'l','Ń'=>'N','ń'=>'n','Ó'=>'O','ó'=>'o','Ś'=>'S','ś'=>'s','Ź'=>'Z','ź'=>'z','Ż'=>'Z','ż'=>'z','×'=>'+','—'=>'MM','–'=>'M','•'=>'o','„'=>'"','”'=>'"','“'=>'"','’'=>"'",'…'=>'...');
        $s=strtr($s,$map);$sum=0;$widths=$bold?$heavy:$regular;
        foreach (preg_split('//u',trim($s),-1,PREG_SPLIT_NO_EMPTY)?:array() as $ch) $sum+=strlen($ch)===1?($widths[ord($ch)-32]??650):650;
        return $sum*$size/1000;
    }
    private function wrap($s,$size,$max) {
        $lines=array();$line='';
        foreach (explode(' ',$this->clean($s)) as $word) {
            if ($line!=='' && $this->width($line.' '.$word,$size,true)>$max) { $lines[]=$line;$line=''; }
            foreach (preg_split('//u',$word,-1,PREG_SPLIT_NO_EMPTY)?:array() as $ch) {
                if ($line!=='' && $this->width($line.$ch,$size,true)>$max) {$lines[]=$line;$line='';}
                $line.=$ch;
            }
            $line.=' ';
        }
        if (trim($line)!=='' || !$lines) $lines[]=trim($line);
        return $lines;
    }
    private function txt($x,$y,$s,$size=10,$bold=false,$color='0.06 0.07 0.08') {
        $this->s.=sprintf("BT /F%d %.2F Tf %s rg 1 0 0 1 %.2F %.2F Tm <%s> Tj ET\n",$bold?2:1,$size,$color,$x,841.89-$y,$this->hex($s));
    }
    private function rect($x,$y,$w,$h,$c) {$this->s.=sprintf("%s rg %.2F %.2F %.2F %.2F re f\n",$c,$x,841.89-$y-$h,$w,$h);}
    private function page() {
        if ($this->s!=='') $this->pages[]=$this->s;
        $this->s='';$this->y=85;
        $this->txt(40,39,'eniverse',22,true);$this->txt(40+$this->width('eniverse',22,true),39,'.',22,true,'0.867 0.024 0.161');
        $this->txt(555-$this->width('WYCENA PROJEKTU',10,true),36,'WYCENA PROJEKTU',10,true);
        if ($this->date!=='') {$label='Data wygenerowania: '.$this->date;$this->txt(555-$this->width($label,9),46,$label,9,false,'0.30 0.35 0.39');}
        if ($this->valid_until!=='') {$label='Oferta ważna do: '.$this->valid_until;$this->txt(555-$this->width($label,9,true),57,$label,9,true,'0.867 0.024 0.161');}
        $this->rect(40,63,515,2.4,'0.867 0.024 0.161');
    }
    private function room($h) {if ($this->y+$h>790) $this->page();}
    public function serviceSection() {if ($this->y>480) $this->page();}
    public function title($s) {$this->room(38);$this->y+=14;$this->txt(40,$this->y,$s,14,true);$this->y+=12;}
    public function paragraph($s,$size=10,$color='0.30 0.35 0.39') {
        foreach ($this->wrap($s,$size,510) as $line) {$this->room($size+5);$this->txt(40,$this->y+$size,$line,$size,false,$color);$this->y+=$size+5;}
        $this->y+=5;
    }
    public function hero($m) {
        $this->txt(40,$this->y,'TWOJA INDYWIDUALNA KONFIGURACJA',10,true,'0.867 0.024 0.161');$this->y+=24;
        $this->txt(40,$this->y,'Projekt strony internetowej',21,true);$this->y+=17;
        $package=$this->wrap($m['package'],18,485);$price=$this->wrap($m['hero'],20,485);$note=$this->wrap($m['heroNote'],10,485);
        $h=36+count($package)*23+count($price)*25+count($note)*15;
        $this->room($h);$this->rect(40,$this->y,515,$h,'0.95 0.96 0.97');
        $this->txt(54,$this->y+17,'WYBRANY PAKIET',9,true,'0.30 0.35 0.39');$this->y+=35;
        foreach ($package as $l) {$this->txt(54,$this->y,$l,18,true);$this->y+=23;}
        foreach ($price as $l) {$this->txt(54,$this->y,$l,20,true,'0.867 0.024 0.161');$this->y+=25;}
        foreach ($note as $l) {$this->txt(54,$this->y,$l,10);$this->y+=15;}
        $this->y+=14;
    }
    public function configGrid($rows) {
        foreach (array_chunk($rows,2) as $pair) {
            $cells=array();$h=0;
            foreach ($pair as $r) {
                $label=$this->wrap($r[0],9,105);$value=$this->wrap($r[1],9,135);
                $cells[]=array($label,$value);$h=max($h,max(count($label),count($value))*13+9);
            }
            if ($h>500) {foreach ($pair as $r) $this->paragraph($r[0].': '.$r[1]);continue;}
            $this->room($h);
            foreach ($cells as $i=>$c) {
                $x=40+$i*261;$yy=$this->y+11;
                foreach ($c[0] as $l) {$this->txt($x,$yy,$l,9,false,'0.30 0.35 0.39');$yy+=13;}
                $yy=$this->y+11;
                foreach ($c[1] as $l) {$this->txt($x+250-$this->width($l,9,true),$yy,$l,9,true);$yy+=13;}
                $this->rect($x,$this->y+$h,250,0.5,'0.88 0.90 0.92');
            }
            $this->y+=$h;
        }
        $this->y+=5;
    }
    public function columns($items) {
        foreach (array_chunk($items,2) as $pair) {
            $cells=array();$h=0;
            foreach ($pair as $item) {$lines=$this->wrap($item,9,230);$cells[]=$lines;$h=max($h,count($lines)*12+5);}
            if ($h>500) {foreach ($pair as $item) $this->paragraph('• '.$item,9);continue;}
            $this->room($h);
            foreach ($cells as $i=>$lines) {
                $x=40+$i*261;$yy=$this->y+10;
                $this->txt($x,$yy,'•',9,true,'0.867 0.024 0.161');
                foreach ($lines as $l) {$this->txt($x+11,$yy,$l,9);$yy+=12;}
            }
            $this->y+=$h;
        }
        $this->y+=6;
    }
    public function stage($label) {
        $this->room(48);$this->y+=6;$this->rect(40,$this->y,515,20,'0.95 0.96 0.97');
        $this->txt(48,$this->y+13,$label,9,true,'0.30 0.35 0.39');$this->y+=20;
    }
    public function rows($rows) {
        foreach ($rows as $r) {
            $total=($r[3]??'')==='total';$size=$total?12:10;
            $left=$this->wrap($r[0],$size,292);$right=$this->wrap($r[1],$size,188);$note=empty($r[2])?array():$this->wrap($r[2],9,188);
            $h=max(count($left)*($size+3),count($right)*($size+3)+count($note)*12)+7;
            // A malicious unusually long row is split into bounded pages by rendering lines separately.
            if ($h>500) { $this->paragraph($r[0].': '.$r[1].(empty($r[2])?'':' ('.$r[2].')'));continue; }
            $this->room($h);
            if ($total) $this->rect(40,$this->y,515,$h,'0.94 0.95 0.96');
            $yy=$this->y+$size+3;
            foreach ($left as $l) {$this->txt(48,$yy,$l,$size,$total);$yy+=$size+3;}
            $yy=$this->y+$size+3;
            foreach ($right as $l) {$this->txt(548-$this->width($l,$size,true),$yy,$l,$size,true,$total?'0.867 0.024 0.161':'0.06 0.07 0.08');$yy+=$size+3;}
            foreach ($note as $l) {$this->txt(548-$this->width($l,9),$yy,$l,9,false,'0.30 0.35 0.39');$yy+=12;}
            $this->y+=$h;
            if (!$total) $this->rect(40,$this->y,515,0.5,'0.88 0.90 0.92');
        }
        $this->y+=5;
    }
    public function finish() {
        $this->pages[]=$this->s;
        $objects=array(1=>'<< /Type /Catalog /Pages 2 0 R >>');
        $diff='128 '.implode(' ',array_map(function($v){return '/'.$v;},array_values($this->special)));
        $map=" /CIDInit /ProcSet findresource begin\n12 dict begin\nbegincmap\n/CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def\n/CMapName /EniverseUnicode def\n/CMapType 2 def\n1 begincodespacerange\n<00> <FF>\nendcodespacerange\n1 beginbfrange\n<20> <7E> <0020>\nendbfrange\n";
        $pairs=array();foreach ($this->unicode as $code=>$ch) {
            if (function_exists('iconv')) $pairs[]=sprintf('<%02X> <%s>',$code,strtoupper(bin2hex(iconv('UTF-8','UTF-16BE',$ch))));
        }
        if ($pairs) $map.=count($pairs)." beginbfchar\n".implode("\n",$pairs)."\nendbfchar\n";
        $map.="endcmap\nCMapName currentdict /CMap defineresource pop\nend\nend";
        $objects[3]='<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding << /Type /Encoding /BaseEncoding /WinAnsiEncoding /Differences ['.$diff.'] >> /ToUnicode 5 0 R >>';
        $objects[4]=str_replace('/Helvetica ','/Helvetica-Bold ',$objects[3]);
        $objects[5]='<< /Length '.strlen($map)." >>\nstream\n".$map."\nendstream";
        $kids=array();$count=count($this->pages);
        foreach ($this->pages as $i=>$content) {
            $page=6+$i*2;$stream=$page+1;$kids[]=$page.' 0 R';
            $this->s='';$this->rect(40,805,515,1,'0.867 0.024 0.161');$this->txt(40,821,'Eniverse - eniverse.pl',9);$this->txt(493,821,($i+1).' / '.$count,9);
            $content.=$this->s;
            $objects[$page]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.$stream.' 0 R >>';
            $objects[$stream]='<< /Length '.strlen($content)." >>\nstream\n".$content."\nendstream";
        }
        $objects[2]='<< /Type /Pages /Count '.$count.' /Kids ['.implode(' ',$kids).'] >>';ksort($objects);
        $out="%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";$offsets=array(0);
        foreach ($objects as $n=>$obj) {$offsets[$n]=strlen($out);$out.=$n." 0 obj\n".$obj."\nendobj\n";}
        $xref=strlen($out);$out.="xref\n0 ".count($offsets)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets,1) as $off) $out.=sprintf("%010d 00000 n \n",$off);
        return $out."trailer\n<< /Size ".count($offsets)." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
    }
}
function eniverse_quote_pdf_generate($m) {
    // Never use client-provided dates for the validity period.
    $now=new DateTimeImmutable('now',new DateTimeZone('Europe/Warsaw'));
    $p=new Eniverse_Quote_PDF($m['quote_date']??$now->format('d.m.Y'),$m['valid_until']??$now->modify('+30 days')->format('d.m.Y'));
    if (!empty($m['quote_contact']) && is_array($m['quote_contact'])) {
        $p->title('Oferta przygotowana dla');
        foreach (array('name','phone','email') as $key) if (!empty($m['quote_contact'][$key])) $p->paragraph($m['quote_contact'][$key],10);
    }
    $p->hero($m);
    $p->title('01. Wybrana konfiguracja');$p->configGrid($m['config']);
    $p->title('02. Szczegółowa wycena');$p->rows($m['project']);
    if ($m['cyc']) {$p->serviceSection();$p->title('03. Wybrane usługi');$p->rows($m['cyc']);$p->paragraph('Usługi rozliczane od uruchomienia strony.');}
    $p->title('Harmonogram płatności');
    if ($m['depositNote']!=='') $p->paragraph($m['depositNote']);
    $stages=array('ROZPOCZĘCIE PROJEKTU'=>array(),'URUCHOMIENIE STRONY'=>array(),'KOLEJNE PŁATNOŚCI'=>array());
    foreach ($m['payments'] as $r) {
        $label=$r[0];
        $key=strpos($label,'Rozpoczęcie projektu')===0?'ROZPOCZĘCIE PROJEKTU':((strpos($label,'Kolejne ')===0||strpos($label,'Płatność za pakiet — okres ')===0||strpos($label,'Łączna opłata miesięczna podczas')===0)?'KOLEJNE PŁATNOŚCI':'URUCHOMIENIE STRONY');
        $stages[$key][]=$r;
    }
    foreach ($stages as $title=>$rows) if ($rows) {$p->stage($title);$p->rows($rows);}
    $p->title('Zakres w cenie pakietu');$p->columns($m['included']);
    $p->paragraph('Wszystkie ceny są kwotami netto. Należy doliczyć 23% VAT.');
    $p->paragraph('Niniejsza oferta jest ważna przez 30 dni od daty jej wygenerowania.');
    $p->paragraph('Dokument stanowi wstępną wycenę i nie jest zobowiązaniem do zakupu.');
    return $p->finish();
}
function eniverse_quote_pdf_filename($m) {
    $slug=sanitize_title($m['package']);return 'Eniverse-Wycena-'.($slug?:'strony').'.pdf';
}
add_action('rest_api_init',function(){
    register_rest_route('eniverse/v1','/quote-pdf',array(
        array('methods'=>'GET','permission_callback'=>'__return_true','callback'=>function(){
            $response=new WP_REST_Response(array('lead_pdf'=>true,'separate_pdf_form'=>true,'styled_pdf_form'=>true),200);
            $response->header('Cache-Control','no-store');return $response;
        }),
        array('methods'=>'POST','permission_callback'=>'__return_true','callback'=>function(){
            return new WP_Error('eniverse_pdf_contact_required','Aby otrzymać wycenę PDF, uzupełnij formularz kontaktowy kalkulatora.',array('status'=>410));
        })
    ));
});
