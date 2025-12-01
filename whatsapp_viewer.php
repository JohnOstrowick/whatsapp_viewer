<?php
header("Content-Type: text/html; charset=UTF-8");

echo '
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>WhatsApp Viewer</title>
<style>
body { font-family: Arial, sans-serif; background:#ECE5DD; margin:0; padding:0; }
.chat-container { max-width:700px; margin:0 auto; padding:20px; }
.msg { margin:10px 0; padding:10px 14px; border-radius:8px; display:inline-block; max-width:90%; word-wrap:break-word; }
.left { background:#FFFFFF; float:left; clear:both; }
.right { background:#DCF8C6; float:right; clear:both; }
.time { font-size:10px; color:#999; margin-left:6px; }
img.waimg { max-width:100%; height:auto; border-radius:8px; display:block; margin-top:8px; }
audio { width:100%; margin-top:8px; }
.filebox { background:#FFF; border:1px solid #CCC; padding:6px 10px; border-radius:6px; margin-top:5px; font-size:12px; }
.dateheader { text-align:center; margin:25px ; color:#666; font-size:12px; font-weight:bold; }
.msg a { color:#0B66C3; text-decoration:none; word-break:break-all; }
.msg a:hover { text-decoration:underline; }
</style>
</head>
<body>
<div class="chat-container">
';

$txt = '_chat.txt';
if(!file_exists($txt)) {
    echo "<div class='dateheader'>_chat.txt not found.</div></div></body></html>";
    exit;
}

$lines = file($txt, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

// map speaker → side
$speakerSide = array();
$nextSide = 'left';

// remove hidden unicode formatting chars
function clean_unicode($str) {
    // remove FEFF, 200B, 200F, 200E, 2066–2069
    return preg_replace('/[\x{FEFF}\x{200B}\x{200F}\x{200E}\x{2066}-\x{2069}]/u', '', $str);
}

function detect_media($line) {
    $clean = clean_unicode($line);

    // <attached: filename>
    if(preg_match('/<attached:\s*([^>]+)>/i', $clean, $m)) {
        return trim($m[1]);
    }

    // raw filename
    if(preg_match('/([0-9]{6,}-[A-Za-z0-9._() -]+\.[A-Za-z0-9]+)/', $clean, $m)) {
        return trim($m[1]);
    }

    return false;
}

function find_media_file($file) {
    $file = trim($file);

    $paths = array(
        $file,
        "Media/$file",
        "media/$file",
        "WhatsApp Images/$file",
        "WhatsApp Images/Photos/$file",
        "WhatsApp Images/Sent/$file"
    );

    foreach ($paths as $p) {
        if(file_exists($p)) return $p;
    }

    return false;
}

function make_links_clickable($text) {
    return preg_replace('/(https?:\/\/[^\s]+)/i', '<a href="$1" target="_blank">$1</a>', $text);
}

// *** FIXED: MP4 preview ***
function render_media($file) {
    $found = find_media_file($file);
    $ext = strtolower(pathinfo($found, PATHINFO_EXTENSION));

    if(in_array($ext, array("jpg","jpeg","png","gif"))) {
        return "<img class='waimg' src=\"$found\">";
    }
    if(in_array($ext, array("opus","mp3","m4a"))) {
        return "<audio controls src=\"$found\"></audio>";
    }
    if($ext === "mp4") {
        return "<video controls style='max-width:100%; margin-top:8px; border-radius:8px;'>
                    <source src=\"$found\" type=\"video/mp4\">
                </video>";
    }
    if($ext === "pdf") {
        return "<div class='filebox'><a href=\"$found\" target=\"_blank\">PDF: $found</a></div>";
    }

    return "<div class='filebox'><a href=\"$found\" download>$found</a></div>";
}

$lastdate = "";

foreach($lines as $rawLine) {

    $raw = clean_unicode($rawLine);

    // *** FIXED DATE BUG ***
    // WhatsApp sometimes omits seconds → accept HH:MM or HH:MM:SS
    if(preg_match('/^\[(\d{4}\/\d{2}\/\d{2}), (\d{2}:\d{2}(?::\d{2})?)\] (.*?): (.*)$/', $raw, $m)) {

        $date   = $m[1];
        $time   = $m[2];
        $sender = trim($m[3]);
        $msg    = $m[4];

        if($date !== $lastdate) {
            echo "<br><br><div style='width:100%;text-align:center;' class='dateheader'>$date</div><br>";
            $lastdate = $date;
        }

        // assign speaker side
        if(!isset($speakerSide[$sender])) {
            $speakerSide[$sender] = $nextSide;
            $nextSide = ($nextSide=='left') ? 'right' : 'left';
        }

        $cls = $speakerSide[$sender];

        $safe = htmlspecialchars($msg);
        $safe = make_links_clickable($safe);

        echo "<div class='msg $cls'><div style='font-size:11px;color:#555;margin-bottom:4px;'>".htmlspecialchars($sender)."</div>$safe";

        // detect media
        $mf = detect_media($raw);
        if($mf) {
            echo render_media($mf);
        }

        echo "<span class='time'>$time</span></div>";
    }
    else {
        // continuation text
        $safe = htmlspecialchars($raw);
        $safe = make_links_clickable($safe);
        echo "<div class='msg left'>$safe</div>";
    }
}

echo '
</div>
</body>
</html>
';
?>

