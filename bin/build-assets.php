<?php
/**
 * WenYinOS ZenTaoPMS zero-dependency asset build script.
 *
 * Usage:
 *   php bin/build-assets.php
 *
 * Tasks:
 *   1. Deduplicate language-prefixed theme bundles (en/zh-cn/zh-tw.<theme>.css -> <theme>.css)
 *      and normalize leftover purple hex colors in the wenyin theme overlay.
 */
$root      = dirname(__DIR__);
$themeDir  = $root . '/www/theme/default';
$wenyinCss = $root . '/www/theme/wenyin/style.css';

$colorMap = array(
    '#271c8c' => '#5a32a3',
    '#271C8C' => '#5a32a3',
    '#402fd5' => '#6f42c1',
    '#402FD5' => '#6f42c1',
    '#6759de' => '#8a63d0',
    '#6759DE' => '#8a63d0',
);

if(is_file($wenyinCss))
{
    $css = (string)file_get_contents($wenyinCss);
    $new = str_replace(array_keys($colorMap), array_values($colorMap), $css);
    if($new !== $css)
    {
        file_put_contents($wenyinCss, $new);
        echo "Updated colors in www/theme/wenyin/style.css\n";
    }
}

$themes = array('wenyin', 'blackberry', 'lightblue');
foreach($themes as $theme)
{
    $target = $themeDir . '/' . $theme . '.css';
    $source = is_file($target) ? $target : ($themeDir . '/zh-cn.' . $theme . '.css');
    if(!is_file($source))
    {
        fwrite(STDERR, "Missing source bundle for theme: $theme\n");
        exit(1);
    }

    $css = (string)file_get_contents($source);
    if($theme === 'wenyin')
    {
        $css = str_replace(array_keys($colorMap), array_values($colorMap), $css);
    }
    file_put_contents($target, $css);
    echo "Built www/theme/default/{$theme}.css (" . strlen($css) . " bytes)\n";
}
echo "Asset build completed.\n";
