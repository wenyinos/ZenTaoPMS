<?php
/**
 * WenYinOS ZenTaoPMS zero-dependency asset build script.
 *
 * Usage:
 *   php bin/build-assets.php
 *
 * Tasks:
 *   1. Build the clean, theme-agnostic ZUI 10.1 base bundle (www/theme/default/base.css)
 *      from www/theme/zui/css/min.css (rewriting font paths) + www/theme/default/style.css.
 *   2. Verify the shared overlay assets (wenyin-themes.css, compat.css, mobile.css).
 */
$root       = dirname(__DIR__);
$zuiMinCss  = $root . '/www/theme/zui/css/min.css';
$defaultCss = $root . '/www/theme/default/style.css';
$themeDir   = $root . '/www/theme/default';

if(!is_file($zuiMinCss))
{
    fwrite(STDERR, "Missing source file: www/theme/zui/css/min.css\n");
    exit(1);
}

$base = (string)file_get_contents($zuiMinCss);
/* Rewrite relative font URLs from theme/zui/css/ to theme/default/ */
$base = str_replace(
    array("url(../fonts/", "url('../fonts/", 'url("../fonts/'),
    array("url(../zui/fonts/", "url('../zui/fonts/", 'url("../zui/fonts/'),
    $base
);

if(is_file($defaultCss))
{
    $style = trim((string)file_get_contents($defaultCss));
    if($style !== '') $base .= "\n" . $style . "\n";
}

$baseTarget = $themeDir . '/base.css';
file_put_contents($baseTarget, $base);
echo "Built www/theme/default/base.css (" . strlen($base) . " bytes)\n";

$checkFiles = array(
    'www/theme/wenyin-themes.css',
    'www/theme/default/compat.css',
    'www/theme/mobile.css',
    'www/js/wenyin-themes.js',
    'www/js/compat.js',
);
foreach($checkFiles as $rel)
{
    $abs = $root . '/' . $rel;
    if(is_file($abs))
    {
        echo "Verified {$rel} (" . filesize($abs) . " bytes)\n";
    }
    else
    {
        echo "Notice: {$rel} not created yet\n";
    }
}
echo "Asset build completed.\n";
