<?php
// Static asset / language loader for Dumper.
//
// Everything is served as-is: the UI, assets and language files are UTF-8,
// and this script must not touch the charset of imported/exported dumps.
// No extra charsets conversions, no recompression - just direct files.
error_reporting(0);

if (!empty($_SERVER['QUERY_STRING']) && preg_match(
        '/^(\w+)(?:\.v\d+)?(?:pro)?\.(lng\.js|js|css|gif|png|ico)$/',
        $_SERVER['QUERY_STRING'],
        $m
    )) {
    $name = $m[1];
    $ext = $m[2];

    header('Expires: '.gmdate('D, d M Y H:i:s', time() + 1209600).' GMT');
    header('Cache-Control: max-age=1209600, public');

    // Language strings: lang files are PHP sources that build $LNG['js'].
    if ($ext === 'lng.js') {
        header('Content-Type: application/x-javascript; charset=UTF-8');
        $langFile = is_file("lang/lng_{$name}.php") ? "lang/lng_{$name}.php" : 'lang/lng_en.php';
        include $langFile;
        echo 'sxdlng = '.sxd_php2json($LNG['js']).';';
        exit;
    }

    $types = array(
        'js' => 'application/x-javascript; charset=UTF-8',
        'css' => 'text/css; charset=UTF-8',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'ico' => 'image/x-icon',
    );

    // Images live in img/, the rest (js/css/favicon) in the current directory.
    $file = ($ext === 'png' || $ext === 'gif' ? 'img/' : '').$name.'.'.$ext;

    if (is_file($file)) {
        header('Content-Type: '.$types[$ext]);
        header('Content-Length: '.filesize($file));
        readfile($file);
        exit;
    }
}

function sxd_php2json($obj)
{
    if (count($obj) == 0) {
        return '[]';
    }
    $is_obj = isset($obj[count($obj) - 1]) ? false : true;
    $str = $is_obj ? '{' : '[';
    foreach ($obj as $key => $value) {
        $str .= $is_obj ? "'".addcslashes($key, "\n\r\t'\\/")."'".':' : '';
        if (is_array($value)) {
            $str .= sxd_php2json($value);
        } elseif (is_null($value)) {
            $str .= 'null';
        } elseif (is_bool($value)) {
            $str .= $value ? 'true' : 'false';
        } elseif (is_numeric($value)) {
            $str .= $value;
        } else {
            $str .= "'".addcslashes($value, "\n\r\t'\\/")."'";
        }
        $str .= ',';
    }

    return substr_replace($str, $is_obj ? '}' : ']', -1);
}
