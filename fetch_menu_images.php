<?php
require_once 'koneksi.php';
check_admin();
$catalog = json_decode(file_get_contents(__DIR__.'/includes/menu-photos.json'), true);
function remote_bytes($url, $limit) {
    if (!function_exists('curl_init')) throw new RuntimeException('Aktifkan ekstensi cURL di XAMPP.');
    $body = '';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_TIMEOUT => 18,
        CURLOPT_USERAGENT => 'WarkopPalugada/2.0 (local menu image importer)',
        CURLOPT_WRITEFUNCTION => function ($ch,$chunk) use (&$body,$limit) {
            if (strlen($body)+strlen($chunk)>$limit) return 0;
            $body .= $chunk; return strlen($chunk);
        }
    ]);
    $ok = curl_exec($ch);
    $code = curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if (!$ok || $code!==200) throw new RuntimeException('Sumber foto tidak tersedia (HTTP '.$code.').');
    return $body;
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    header('Content-Type: application/json');
    try {
        if (!hash_equals($_SESSION['photo_token'] ?? '', $_POST['token'] ?? '-') || !isset($catalog[$_POST['slug'] ?? ''])) throw new RuntimeException('Permintaan tidak valid.');
        $slug=$_POST['slug']; $photo=null;
        foreach (array_unique($catalog[$slug]) as $query) {
            $args=['action'=>'query','format'=>'json','generator'=>'search','gsrsearch'=>$query.' filetype:bitmap','gsrnamespace'=>6,'gsrlimit'=>3,'prop'=>'imageinfo','iiprop'=>'url','iiurlwidth'=>640];
            $result=json_decode(remote_bytes('https://commons.wikimedia.org/w/api.php?'.http_build_query($args),1000000),true);
            foreach ($result['query']['pages'] ?? [] as $page) {
                $url=$page['imageinfo'][0]['thumburl'] ?? '';
                if (parse_url($url,PHP_URL_HOST)==='upload.wikimedia.org' && strpos($url,'https://')===0) { $photo=$url; break 2; }
            }
        }
        if (!$photo) throw new RuntimeException('Foto tidak ditemukan.');
        $bytes=remote_bytes($photo,5000000);
        $info=@getimagesizefromstring($bytes);
        if (!$info || $info[0]*$info[1]>12000000) throw new RuntimeException('Format gambar tidak didukung.');
        if (!function_exists('imagecreatefromstring')) throw new RuntimeException('Aktifkan ekstensi GD di XAMPP.');
        $im=@imagecreatefromstring($bytes);
        if (!$im) throw new RuntimeException('Gambar gagal dibaca.');
        $dir=__DIR__.'/assets/images/menu'; $tmp=tempnam($dir,'photo-');
        try {
            if (!imagejpeg($im,$tmp,87) || !rename($tmp,$dir.'/'.$slug.'.jpg')) throw new RuntimeException('Folder gambar tidak dapat ditulis.');
        } finally { if (is_file($tmp)) unlink($tmp); }
        echo json_encode(['message'=>'Foto tersimpan','source'=>$page['imageinfo'][0]['descriptionurl'] ?? '']);
    } catch (Throwable $e) {echo json_encode(['message'=>$e->getMessage().' Kartu lokal dipertahankan.']);}
    exit;
}
$_SESSION['photo_token']=bin2hex(random_bytes(24));
$pageTitle='Impor foto menu';
include 'includes/header.php';
?>
<h2>Impor foto menu</h2><p>Foto referensi dari Wikimedia Commons. Periksa kecocokan dan lisensi pada halaman sumber sebelum publikasi.</p>
<ol id="results"></ol>
<script>
(async()=>{
 const items=<?=json_encode($catalog)?>;
 for(const [slug,[name]] of Object.entries(items)){
   const row=document.createElement('li'); results.append(row); row.textContent=name+' — mencari…';
   try {
     const r=await fetch('fetch_menu_images.php',{method:'POST',body:new URLSearchParams({slug,token:<?=json_encode($_SESSION['photo_token'])?>})});
     const result=await r.json();row.textContent=name+' — '+result.message;
     if(result.source){const link=document.createElement('a');link.href=result.source;link.textContent=' Sumber dan lisensi';row.append(link);}
   }catch{row.textContent=name+' — permintaan gagal.';}
   const search=document.createElement('a'); search.href='https://www.google.com/search?tbm=isch&q='+encodeURIComponent(name+' makanan minuman Indonesia');
   search.textContent=' · Referensi Google Images';row.append(search);
 }
})();
</script>
<?php include 'includes/footer.php'; ?>
