<?php
/**
 * The model file of badge module of ZenTaoPMS (WenYinOS community build).
 *
 * 公开只读的 SVG 徽章：供 README 等外部页面嵌入，展示 openBugs / openStory / latestRelease。
 * 只输出聚合数字与版本名，不暴露标题、指派人等内部字段。
 *
 * @package badge
 */
class badgeModel extends model
{
    /**
     * Render a badge as SVG.
     *
     * @param  array  $params  $_GET
     * @access public
     * @return string
     */
    public function render($params)
    {
        /* 可在 config/my.php 里设 $config->badge->enabled = false 关闭公开徽章。 */
        if(isset($this->config->badge->enabled) and !$this->config->badge->enabled) return $this->svg('zentao', 'disabled', '#9f9f9f');

        $type    = isset($params['type']) ? strtolower(trim((string)$params['type'])) : 'openbugs';
        $product = isset($params['product']) ? max(0, (int)$params['product']) : 0;

        $cacheDir  = rtrim($this->app->getTmpRoot(), '/\\') . '/cache/badge';
        $cacheFile = $cacheDir . '/' . md5($type . ':' . $product) . '.svg';
        if(is_file($cacheFile) and (time() - @filemtime($cacheFile)) < 300)
        {
            $cached = @file_get_contents($cacheFile);
            if($cached !== false and $cached !== '') return $cached;
        }

        $openProductIDs = $this->getOpenProductIDs($product);
        if($product > 0 and empty($openProductIDs))
        {
            $svg = $this->svg('zentao', 'unavailable', '#9f9f9f');
        }
        else
        {
            switch($type)
            {
                case 'openbugs':
                    $svg = $this->svg('open bugs', $this->countBugs($openProductIDs), '#e05d44');
                    break;
                case 'openstory':
                    $svg = $this->svg('open stories', $this->countStories($openProductIDs), '#007ec6');
                    break;
                case 'latestrelease':
                    $svg = $this->svg('release', $this->getLatestRelease($openProductIDs), '#4c1');
                    break;
                default:
                    $svg = $this->svg('zentao', 'unknown', '#9f9f9f');
                    break;
            }
        }

        $this->writeCache($cacheDir, $cacheFile, $svg);
        return $svg;
    }

    /**
     * Get open & normal (non-deleted) product IDs allowed for public badge.
     *
     * @param  int   $product
     * @access private
     * @return array
     */
    private function getOpenProductIDs($product = 0)
    {
        $query = $this->dao->select('id')->from(TABLE_PRODUCT)
            ->where('acl')->eq('open')
            ->andWhere('deleted')->eq('0')
            ->andWhere('status')->eq('normal');
        if($product > 0) $query->andWhere('id')->eq($product);
        return array_keys($query->fetchAll('id'));
    }

    /**
     * Atomically write cached badge SVG.
     *
     * @param  string $cacheDir
     * @param  string $cacheFile
     * @param  string $svg
     * @access private
     * @return void
     */
    private function writeCache($cacheDir, $cacheFile, $svg)
    {
        if(!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);
        if(!is_dir($cacheDir) or !is_writable($cacheDir)) return;
        $tmpFile = $cacheFile . '.' . getmypid() . '.' . mt_rand(1000, 9999) . '.tmp';
        if(@file_put_contents($tmpFile, $svg) !== false) @rename($tmpFile, $cacheFile);
        else @unlink($tmpFile);
    }

    /**
     * Count open (not closed) bugs in open products.
     *
     * @param  array  $productIDs
     * @access private
     * @return int
     */
    private function countBugs($productIDs)
    {
        if(empty($productIDs)) return 0;
        return (int)$this->dao->select('COUNT(*) AS count')->from(TABLE_BUG)
            ->where('deleted')->eq('0')
            ->andWhere('status')->ne('closed')
            ->andWhere('product')->in($productIDs)
            ->fetch('count');
    }

    /**
     * Count open (not closed) stories in open products.
     *
     * @param  array  $productIDs
     * @access private
     * @return int
     */
    private function countStories($productIDs)
    {
        if(empty($productIDs)) return 0;
        return (int)$this->dao->select('COUNT(*) AS count')->from(TABLE_STORY)
            ->where('deleted')->eq('0')
            ->andWhere('status')->ne('closed')
            ->andWhere('product')->in($productIDs)
            ->fetch('count');
    }

    /**
     * Get the latest release name in open products.
     *
     * @param  array  $productIDs
     * @access private
     * @return string
     */
    private function getLatestRelease($productIDs)
    {
        if(empty($productIDs)) return 'none';
        $release = $this->dao->select('name')->from(TABLE_RELEASE)
            ->where('deleted')->eq('0')
            ->andWhere('product')->in($productIDs)
            ->orderBy('date_desc, id_desc')
            ->limit(1)
            ->fetch();
        return $release ? $release->name : 'none';
    }

    /**
     * Build a shields.io-style SVG badge.
     *
     * @param  string $label
     * @param  string $value
     * @param  string $color
     * @access private
     * @return string
     */
    private function svg($label, $value, $color)
    {
        $label = (string)$label;
        $value = (string)$value;

        $labelWidth = strlen($label) * 7 + 10;
        $valueWidth = strlen($value) * 7 + 10;
        $width      = $labelWidth + $valueWidth;

        $labelText = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
        $valueText = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        $altText   = htmlspecialchars($label . ': ' . $value, ENT_QUOTES, 'UTF-8');

        $svg  = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="20" role="img" aria-label="' . $altText . '">';
        $svg .= '<title>' . $altText . '</title>';
        $svg .= '<rect width="' . $labelWidth . '" height="20" fill="#555"/>';
        $svg .= '<rect x="' . $labelWidth . '" width="' . $valueWidth . '" height="20" fill="' . $color . '"/>';
        $svg .= '<g fill="#fff" text-anchor="middle" font-family="DejaVu Sans,Verdana,Geneva,sans-serif" font-size="11">';
        $svg .= '<text x="' . ($labelWidth / 2) . '" y="14">' . $labelText . '</text>';
        $svg .= '<text x="' . ($labelWidth + $valueWidth / 2) . '" y="14">' . $valueText . '</text>';
        $svg .= '</g></svg>';

        return $svg;
    }
}
