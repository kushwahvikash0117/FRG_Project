<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
use APAR\Database; use APAR\AparRepository; use APAR\ReportRenderer;
$config=require dirname(__DIR__).'/config/config.php';
try {$pdo=Database::connect($config['db']);$repo=new AparRepository($pdo);}
catch(Throwable $e){http_response_code(500);echo '<h2>Database connection error</h2><pre>'.htmlspecialchars($e->getMessage()).'</pre><p>Check config/config.php and import database/schema.sql + sample_data.sql.</p>';exit;}

if(isset($_GET['api']) && $_GET['api']==='faculties'){
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($repo->faculties((int)($_GET['department_id']??0)));exit;
}
$departments=$repo->departments();$periods=$repo->periods();
$deptId=(int)($_GET['department_id']??0);$facultyId=(int)($_GET['faculty_id']??0);$periodId=(int)($_GET['period_id']??0);
$report=null;$error='';
if($facultyId && $periodId){
    $report=$repo->report($facultyId,$periodId);
    if(!$report)$error='No APAR record exists for this faculty and appraisal period.';
}
$renderer=new ReportRenderer();
if ($report && isset($_GET['download'])) {
    $kind = strtolower((string)$_GET['download']);
    $safeFaculty = preg_replace('/[^A-Za-z0-9_-]/', '_', (string)$report['faculty_name']);
    $safePeriod = preg_replace('/[^A-Za-z0-9_-]/', '_', (string)$report['period_label']);
    $base = 'APAR_' . $safeFaculty . '_' . $safePeriod;

    if ($kind === 'latex') {
        $bytes = $renderer->latex($report);
        header('Content-Type: application/x-tex; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $base . '.tex"');
        header('Content-Length: ' . strlen($bytes));
        echo $bytes;
        exit;
    }

    if ($kind === 'pdf') {
        $cssPath = __DIR__ . '/style.css';
        $css = is_file($cssPath) ? (string)file_get_contents($cssPath) : '';
        $bytes = $renderer->pdf($report, $css);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $base . '.pdf"');
        header('Content-Length: ' . strlen($bytes));
        echo $bytes;
        exit;
    }

    if ($kind === 'word') {
        // Prevent PHP notices/deprecations from corrupting the binary DOCX stream.
        ini_set('display_errors', '0');
        error_reporting(E_ERROR | E_PARSE);
        $bytes = $renderer->word($report);
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . $base . '.docx"');
        header('Content-Length: ' . strlen($bytes));
        echo $bytes;
        exit;
    }
}

$facultyOptions=$deptId?$repo->faculties($deptId):[];
function h($v){return htmlspecialchars((string)($v??''),ENT_QUOTES,'UTF-8');}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>NITJ APAR Report Portal</title><link rel="stylesheet" href="style.css"></head>
<body>
<nav class="top"><div class="brand"><span class="brandmark">A</span><div><strong>APAR REPORT PORTAL</strong><small>Faculty Performance Appraisal · NIT Jalandhar</small></div></div><span class="top-tag">REPORT GENERATOR</span></nav>
<main class="shell">
<section class="hero"><div><div class="eyebrow">ACADEMIC ADMINISTRATION</div><h1>Faculty Appraisal Reports</h1><p>Choose a department, faculty member and appraisal period to view and export the complete APAR.</p></div><div class="hero-art">APAR<span>01 — 09</span></div></section>
<section class="selector card">
 <div class="card-heading"><div><span class="step">01</span><h2>Select report details</h2></div><span class="muted">All fields are required</span></div>
 <form method="get" id="reportForm">
  <div class="fields">
   <label>Department<select name="department_id" id="department" required><option value="">Choose department</option><?php foreach($departments as $d):?><option value="<?=$d['dept_id']?>" <?=$deptId===$d['dept_id']?'selected':''?>><?=h($d['dept_name'])?></option><?php endforeach;?></select></label>
   <label>Faculty member<select name="faculty_id" id="faculty" required <?=$deptId?'':'disabled'?>><option value=""> <?=$deptId?'Choose faculty':'Select department first'?> </option><?php foreach($facultyOptions as $f):?><option value="<?=$f['faculty_id']?>" <?=$facultyId===$f['faculty_id']?'selected':''?>><?=h($f['name'])?> — <?=h($f['designation'])?></option><?php endforeach;?></select></label>
   <label>Appraisal period<select name="period_id" required><option value="">Choose period</option><?php foreach($periods as $p):?><option value="<?=$p['period_id']?>" <?=$periodId===$p['period_id']?'selected':''?>><?=h($p['label'])?> (<?=h($p['start_date'])?> to <?=h($p['end_date'])?>)</option><?php endforeach;?></select></label>
  </div>
  <button class="btn primary" type="submit">Generate APAR report <span>→</span></button>
 </form>
</section>
<?php if($error):?><div class="alert"><?=h($error)?></div><?php endif;?>
<?php if($report):?>
<section class="result-head"><div><div class="eyebrow">REPORT READY</div><h2><?=h($report['faculty_name'])?></h2><p><?=h($report['dept_name'])?> · <?=h($report['designation'])?> · <?=h($report['period_label'])?></p></div><div class="actions"><a class="btn outline" href="?department_id=<?=$deptId?>&faculty_id=<?=$facultyId?>&period_id=<?=$periodId?>&download=word">↓ Download Word</a><a class="btn outline" href="?department_id=<?=$deptId?>&faculty_id=<?=$facultyId?>&period_id=<?=$periodId?>&download=latex">↓ Download LaTeX source</a><a class="btn primary" href="?department_id=<?=$deptId?>&faculty_id=<?=$facultyId?>&period_id=<?=$periodId?>&download=pdf">↓ Download PDF</a></div></section>
<div class="report-shell"><div class="report-toolbar"><span><i></i> APAR DOCUMENT PREVIEW</span><span><?=h($report['status'])?></span></div><?= $renderer->html($report) ?></div>
<?php else:?>
<section class="empty-state"><div class="empty-icon">▤</div><h3>Your APAR report will appear here</h3><p>Select a department, faculty member and appraisal period above, then generate the report.</p></section>
<?php endif;?>
<footer>APAR Faculty Report Portal <span>·</span> Sample dataset is illustrative and must be replaced with verified institutional records.</footer>
</main>
<script>
const department=document.getElementById('department'), faculty=document.getElementById('faculty');
department.addEventListener('change',async()=>{
 faculty.innerHTML='<option value="">Loading faculty…</option>';faculty.disabled=true;
 if(!department.value){faculty.innerHTML='<option value="">Select department first</option>';return;}
 try{const r=await fetch('?api=faculties&department_id='+encodeURIComponent(department.value));if(!r.ok)throw new Error('Request failed');const data=await r.json();
 faculty.innerHTML='<option value="">Choose faculty</option>'+data.map(f=>`<option value="${f.faculty_id}">${escapeHtml(f.name)} — ${escapeHtml(f.designation)}</option>`).join('');
 faculty.disabled=false;
 }catch(e){faculty.innerHTML='<option value="">Could not load faculty</option>';}
});
function escapeHtml(s){return String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));}
</script></body></html>
