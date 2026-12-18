<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

$validUser = 'admin';
$validPass = 'admin';

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

if (!isset($_SESSION['loggedin'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($_POST['user'] === $validUser && $_POST['pass'] === $validPass) {
            $_SESSION['loggedin'] = true;
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        } else {
            $error = "Invalid credentials.";
        }
    }
    echo '<!DOCTYPE html><html><head><title>Login</title><meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { background: #111; color: #eee; font-family: sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; }
        form { background: #222; padding: 20px; border-radius: 12px; box-shadow: 0 0 10px #000; }
        input { display: block; margin-bottom: 10px; width: 200px; padding: 8px; border-radius: 6px; border: none; }
        button { padding: 8px 16px; border-radius: 6px; border: none; background: #0cf; color: #000; font-weight: bold; }
    </style></head><body>';
    echo '<form method="post">
        <h2>Login</h2>
        <input name="user" placeholder="Username">
        <input name="pass" type="password" placeholder="Password">
        <button type="submit">Login</button>
        <div style="color:red;">' . ($error ?? '') . '</div>
    </form></body></html>';
    exit;
}

$baseDir = 'media/';

// -------------------- DELETE HANDLER --------------------
if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_SESSION['loggedin']) && isset($_POST['files']) && is_array($_POST['files'])) {
    $deleteFolder = basename($_POST['folder'] ?? '');
    $deleteBase = realpath($baseDir . $deleteFolder);
    $baseReal = realpath($baseDir);

    $response = ['success' => false, 'deleted' => [], 'errors' => []];

    if ($deleteBase !== false && $baseReal !== false && strpos($deleteBase, $baseReal) === 0) {
        foreach ($_POST['files'] as $file) {
            $safeFile = basename($file);
            $path = $deleteBase . '/' . $safeFile;
            $realPath = realpath($path);
            if ($realPath !== false && strpos($realPath, $deleteBase) === 0 && is_file($realPath)) {
                if (unlink($realPath)) {
                    $response['deleted'][] = $safeFile;
                } else {
                    $response['errors'][] = $safeFile;
                }
            } else {
                $response['errors'][] = $safeFile;
            }
        }
        $response['success'] = true;
    }

    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}
// ---------------------------------------------------------

$folders = array_filter(scandir($baseDir), fn($f) => is_dir("$baseDir/$f") && $f[0] !== '.');
$selected = basename($_GET['folder'] ?? $folders[0] ?? '');
$isValid = in_array($selected, $folders);
$mediaBase = $isValid ? "$baseDir/$selected" : '';

$files = [];
if ($isValid) {
    $raw = scandir($mediaBase);
    $filtered = array_filter($raw, fn($f) => !is_dir("$mediaBase/$f") && preg_match('/\.(jpg|jpeg|png|gif|mp4|webm)$/i', $f));
    $fileTimes = [];
    foreach ($filtered as $f) {
        $mt = @filemtime("$mediaBase/$f");
        $fileTimes[$f] = ($mt === false) ? 0 : $mt;
    }
    arsort($fileTimes); // latest modified first
    $files = array_keys($fileTimes);
}

if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode(array_map(fn($f) => "$mediaBase/$f", $files));
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Media Viewer</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">
<style>
:root {
  --bg: #f4f4f4;
  --text: #222;
  --card-bg: #fff;
  --accent: #0cf;
}
body.dark {
  --bg: #121212;
  --text: #eee;
  --card-bg: #1e1e1e;
  --accent: #0af;
}
body {
  margin: 0;
  background: var(--bg);
  color: var(--text);
  font-family: sans-serif;
}
.top-bar {
  background: var(--card-bg);
  padding: 10px 20px;
  box-shadow: 0 2px 5px rgba(0,0,0,0.1);
  position: sticky;
  top: 0;
  z-index: 100;
}
.top-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
}
select, button {
  padding: 6px 12px;
  border-radius: 6px;
  border: 1px solid #ccc;
  background: var(--card-bg);
  color: var(--text);
}
.grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px,1fr)); gap: 10px; padding: 10px; }
.list { display: flex; flex-direction: column; gap: 15px; padding: 10px; }
.item {
  background: var(--card-bg);
  border-radius: 10px;
  overflow: hidden;
  box-shadow: 0 2px 5px rgba(0,0,0,0.1);
  cursor: pointer;
  display: flex;
  flex-direction: column;
  align-items: center;
  position: relative;
}
.item img, .item video {
  width: 100%;
  height: auto;
  object-fit: contain;
  display: block;
}
.item .title {
  text-align: center;
  padding: 8px;
  font-size: 0.9rem;
  color: var(--text);
  word-break: break-all;
}
.swiper {
  width: 100%;
  height: calc(100vh - 100px);
  background: var(--bg);
}
.swiper-slide {
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
}
.swiper-slide img, .swiper-slide video {
  max-height: 80vh;
  max-width: 90%;
  object-fit: contain;
  display: block;
}
.swiper-slide .title {
  margin-top: 10px;
  text-align: center;
  font-weight: bold;
  color: var(--text);
}
.swiper-pagination-bullet {
  background: var(--accent);
}
#lightbox {
  display: none;
  position: fixed;
  top:0; left:0;
  width:100%; height:100%;
  background: rgba(0,0,0,0.9);
  justify-content:center;
  align-items:center;
  z-index:1000;
}
#lightbox.active { display:flex; }
#lightbox-content {
  position:relative;
  max-width:90%;
  max-height:90%;
  display:flex;
  justify-content:center;
  align-items:center;
}
#lightbox-content img, #lightbox-content video {
  max-width:100%;
  max-height:90vh;
  object-fit:contain;
  display: block;
}
#closeBtn, #prevBtn, #nextBtn {
  position:absolute;
  top:50%;
  transform:translateY(-50%);
  font-size:2rem;
  color:#fff;
  cursor:pointer;
  padding:10px;
  background:rgba(0,0,0,0.4);
  border-radius:50%;
}
#closeBtn { top:20px; right:20px; transform:none; }
#prevBtn { left:20px; }
#nextBtn { right:20px; }
#loader {
  text-align: center;
  padding: 20px;
  font-size: 1.2em;
}

/* Selection checkboxes */
.sel-cb {
  position: absolute;
  top: 6px;
  left: 6px;
  z-index: 10;
  width: auto;
  margin: 0;
  cursor: pointer;
  accent-color: var(--accent);
}
.item.selected {
  border: 2px solid var(--accent);
  outline: 2px solid var(--accent);
  outline-offset: -2px;
  box-shadow: 0 0 0 3px rgba(12, 204, 255, 0.15);
}
</style>
</head>
<body>
<div class="top-bar">
  <div class="top-row">
    <div>
      <label for="folderSelect" style="font-weight:bold;">Select Camera:</label>
      <select id="folderSelect">
        <?php foreach ($folders as $f): ?>
          <option value="<?=htmlspecialchars($f)?>" <?=$f===$selected?'selected':''?>><?=$f?></option>
        <?php endforeach; ?>
      </select>
      <button id="gridBtn"><i class="fa fa-th"></i></button>
      <button id="listBtn"><i class="fa fa-list"></i></button>
      <button id="carouselBtn"><i class="fa fa-images"></i></button>
      <button id="playPauseBtn" style="display:none;"><i class="fa fa-pause"></i></button>
    </div>
    <div style="display:flex; align-items:center; gap:8px;">
      <input type="checkbox" id="selectAll" style="width:auto; margin:0; cursor:pointer;">
      <label for="selectAll" style="margin:0 0 0 4px; font-size:0.9rem; cursor:pointer; user-select:none;">Select all</label>
      <button id="deleteBtn" style="display:none; background:#e74c3c; color:#fff; border:none; padding:6px 12px; border-radius:6px; cursor:pointer;">Delete Selected</button>
      <button id="themeBtn"><i class="fa fa-moon"></i></button>
      <a href="?logout=1" style="text-decoration:none;"><button><i class="fa fa-sign-out-alt"></i> Logout</button></a>
    </div>
  </div>
</div>

<div id="container" class="grid"></div>
<div id="loader">Loading...</div>

<!-- Lightbox -->
<div id="lightbox">
  <div id="lightbox-content"></div>
  <span id="closeBtn"><i class="fa fa-times"></i></span>
  <span id="prevBtn"><i class="fa fa-chevron-left"></i></span>
  <span id="nextBtn"><i class="fa fa-chevron-right"></i></span>
</div>

<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script>
const folderSelect = document.getElementById('folderSelect');
const container = document.getElementById('container');
const loader = document.getElementById('loader');
const playPauseBtn = document.getElementById('playPauseBtn');
const selectAllCheckbox = document.getElementById('selectAll');
const deleteBtn = document.getElementById('deleteBtn');

let swiperInstance = null;
let isPlaying = true;
let selectedFiles = new Set();
let folder = localStorage.getItem('folder') || folderSelect.value;
let viewMode = localStorage.getItem('viewMode') || 'grid';
let theme = localStorage.getItem('theme') || 'light';
if (theme === 'dark') document.body.classList.add('dark');
folderSelect.value = folder;

document.getElementById('themeBtn').onclick = () => {
  document.body.classList.toggle('dark');
  localStorage.setItem('theme', document.body.classList.contains('dark') ? 'dark' : 'light');
};

function handleMediaError(el) {
  el.onerror = null;
  el.style.display = 'none';
  const title = el.parentElement.querySelector('.title');
  if (title) title.textContent += ' ⚠️';
}

function updateSelectionUI(){
  deleteBtn.style.display = selectedFiles.size > 0 ? 'inline-block' : 'none';
  deleteBtn.textContent = `Delete Selected (${selectedFiles.size})`;
}

function renderItem(f, carousel=false){
  const isVideo = /\.(mp4|webm)$/i.test(f);
  const isSelected = selectedFiles.has(f) ? 'selected' : '';
  let mediaHTML;
  if (isVideo) {
    mediaHTML = `<video src="${f}" muted playsinline preload="metadata" onerror="handleMediaError(this)"></video>`;
  } else {
    mediaHTML = `<img src="${f}" loading="lazy" decoding="async" onerror="handleMediaError(this)">`;
  }
  const el = `<div class="item ${isSelected}" data-src="${f}" data-type="${isVideo?'video':'image'}">
    <input type="checkbox" class="sel-cb" value="${f}" ${selectedFiles.has(f)?'checked':''}>
    ${mediaHTML}
    <div class="title">${f.split('/').pop()}</div>
  </div>`;
  return carousel ? `<div class="swiper-slide">${el}</div>` : el;
}

async function loadAll(){
  loader.style.display = 'block';
  const res = await fetch(`?ajax=1&folder=${encodeURIComponent(folder)}`);
  const data = await res.json();
  container.innerHTML = data.map(f => renderItem(f)).join('');
  loader.style.display = 'none';
  addLightboxEvents();
  playPauseBtn.style.display = 'none';
  updateSelectionUI();
}

async function buildCarousel(){
  loader.style.display = 'block';
  const res = await fetch(`?ajax=1&folder=${encodeURIComponent(folder)}`);
  const data = await res.json();
  container.innerHTML = `
    <div class="swiper">
      <div class="swiper-wrapper">
        ${data.map(f=>renderItem(f,true)).join('')}
      </div>
      <div class="swiper-pagination"></div>
    </div>`;
  swiperInstance = new Swiper('.swiper',{
    pagination:{el:'.swiper-pagination',clickable:true},
    loop:true,
    autoplay:{delay:3000,disableOnInteraction:false},
  });
  loader.style.display = 'none';
  playPauseBtn.style.display = 'inline-block';
  updateSelectionUI();
}

playPauseBtn.onclick = ()=>{
  if(!swiperInstance) return;
  if(isPlaying){
    swiperInstance.autoplay.stop();
    playPauseBtn.innerHTML = '<i class="fa fa-play"></i>';
  } else {
    swiperInstance.autoplay.start();
    playPauseBtn.innerHTML = '<i class="fa fa-pause"></i>';
  }
  isPlaying = !isPlaying;
};

function changeView(mode){
  viewMode = mode;
  localStorage.setItem('viewMode', mode);
  container.className = mode;
  if (mode === 'carousel') buildCarousel();
  else loadAll();
}

document.getElementById('gridBtn').onclick = ()=>changeView('grid');
document.getElementById('listBtn').onclick = ()=>changeView('list');
document.getElementById('carouselBtn').onclick = ()=>changeView('carousel');
folderSelect.onchange = ()=>{
  folder = folderSelect.value;
  localStorage.setItem('folder', folder);
  changeView(viewMode);
};

// Select all
selectAllCheckbox.onclick = () => {
  const check = selectAllCheckbox.checked;
  document.querySelectorAll('.sel-cb').forEach(cb => {
    cb.checked = check;
    const it = cb.closest('.item');
    const src = it.dataset.src;
    if (check) selectedFiles.add(src);
    else selectedFiles.delete(src);
    it.classList.toggle('selected', check);
  });
  updateSelectionUI();
};

// Delete selected
deleteBtn.onclick = async () => {
  if (selectedFiles.size === 0) return;
  if (!confirm(`Delete ${selectedFiles.size} selected file(s)? This cannot be undone.`)) return;
  const formData = new FormData();
  formData.append('action', 'delete');
  formData.append('folder', folder);
  for (const f of selectedFiles) formData.append('files[]', f);
  try {
    const res = await fetch('', { method: 'POST', body: formData });
    const result = await res.json();
    if (result.errors && result.errors.length) {
      alert('Some files could not be deleted:\n' + result.errors.join('\n'));
    }
    selectedFiles.clear();
    updateSelectionUI();
    selectAllCheckbox.checked = false;
    changeView(viewMode);
  } catch (e) {
    alert('Delete failed.');
  }
};

// Lightbox
const lightbox = document.getElementById('lightbox');
const lightboxContent = document.getElementById('lightbox-content');
const closeBtn = document.getElementById('closeBtn');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
let items = [], currentIndex = 0;

function openLightbox(index){
  currentIndex = index;
  const el = items[index];
  const src = el.dataset.src;
  const type = el.dataset.type;
  lightbox.classList.add('active');
  lightboxContent.innerHTML = type==='video'
    ? `<video src="${src}" controls autoplay playsinline></video>`
    : `<img src="${src}" loading="lazy" decoding="async">`;
}
function closeLightbox(){ lightbox.classList.remove('active'); lightboxContent.innerHTML=''; }
function nextItem(){ if(currentIndex<items.length-1) openLightbox(currentIndex+1); }
function prevItem(){ if(currentIndex>0) openLightbox(currentIndex-1); }
function addLightboxEvents(){
  items = Array.from(document.querySelectorAll('.item'));
  items.forEach((it,i)=>{
    const cb = it.querySelector('.sel-cb');
    it.onclick = ()=>openLightbox(i);
    cb.onclick = (e)=>{
      e.stopPropagation();
      const checked = cb.checked;
      const src = it.dataset.src;
      if (checked) selectedFiles.add(src);
      else selectedFiles.delete(src);
      updateSelectionUI();
      it.classList.toggle('selected', checked);
      const allBoxes = document.querySelectorAll('.sel-cb');
      selectAllCheckbox.checked = allBoxes.length > 0 && Array.from(allBoxes).every(b => b.checked);
    };
  });
}
closeBtn.onclick = closeLightbox;
nextBtn.onclick = nextItem;
prevBtn.onclick = prevItem;
window.onkeydown = e=>{
  if(!lightbox.classList.contains('active')) return;
  if(e.key==='Escape') closeLightbox();
  if(e.key==='ArrowRight') nextItem();
  if(e.key==='ArrowLeft') prevItem();
};

changeView(viewMode);
</script>
</body>
</html>

