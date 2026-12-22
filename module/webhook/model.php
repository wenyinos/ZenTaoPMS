<?php
/**
 * The model file of webhook module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2017 青岛易软天创网络科技有限公司(QingDao Nature Easy Soft Network Technology Co,LTD, www.cnezsoft.com)
 * @license     ZPL (http://zpl.pub/page/zplv12.html)
 * @author      Gang Liu <liugang@cnezsoft.com>
 * @package     webhook 
 * @version     $Id$
 * @link        http://www.zentao.net
 */
class webhookModel extends model
{
    /**
     * Get a webhook by id. 
     * 
     * @param  int    $id
     * @access public
     * @return object 
     */
    public function getByID($id)
    {
        $webhook = $this->dao->select('*')->from(TABLE_WEBHOOK)->where('id')->eq($id)->fetch();
        return $webhook;
    }

    /**
     * Get webhook list. 
     * 
     * @param  string $orderBy
     * @param  object $pager
     * @param  bool   $decode
     * @access public
     * @return array
     */
    public function getList($orderBy = 'id_desc', $pager = null, $decode = true)
    {
        $webhooks = $this->dao->select('*')->from(TABLE_WEBHOOK)
            ->where('deleted')->eq('0')
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('id');
        return $webhooks;
    }

    /**
     * Get log list of a webhook. 
     * 
     * @param  int    $id
     * @param  string $orderBy 
     * @param  object $pager 
     * @access public
     * @return array 
     */
    public function getLogList($id, $orderBy = 'date_desc', $pager = null)
    {
        $logs = $this->dao->select('*')->from(TABLE_LOG)
            ->where('objectType')->eq('webhook')
            ->andWhere('objectID')->eq($id)
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('id');

        $actions = array();
        foreach($logs as $log) $actions[] = $log->action;

        $this->loadModel('action');
        $actions = $this->dao->select('*')->from(TABLE_ACTION)->where('id')->in($actions)->fetchAll('id');
        $users   = $this->loadModel('user')->getPairs('noletter');
        foreach($logs as $log)
        {
            if(!isset($actions[$log->action]))
            {
                $log->action = '';
                continue;
            }

            $action = $actions[$log->action];
            $object = isset($this->config->objectTables[$action->objectType]) ? $this->dao->select('*')->from($this->config->objectTables[$action->objectType])->where('id')->eq($action->objectID)->fetch() : false;
            $field  = isset($this->config->action->objectNameFields[$action->objectType]) ? $this->config->action->objectNameFields[$action->objectType] : '';
            $actorName  = zget($users, $action->actor, $action->actor);
            $objectName = ($object and $field and isset($object->$field)) ? $object->$field : '';
            $label      = isset($this->lang->action->label->{$action->action}) ? $this->lang->action->label->{$action->action} : $action->action;
            $typeLabel  = isset($this->lang->action->objectTypes[$action->objectType]) ? $this->lang->action->objectTypes[$action->objectType] : $action->objectType;
            $text       = $actorName . $label . $typeLabel . "[#{$action->objectID}::{$objectName}]";

            $log->action    = $text;
            $log->actionURL = $this->getViewLink($action->objectType, $action->objectID);
        }
        return $logs;
    }

    /**
     * Get saved data list. 
     * 
     * @access public
     * @return array
     */
    public function getDataList()
    {
        return $this->dao->select('*')->from(TABLE_NOTIFY)->where('status')->eq('wait')->andWhere('objectType')->eq('webhook')->orderBy('id')->limit(100)->fetchAll('id');
    }

    /**
     * Validate webhook URL against SSRF (scheme, loopback, link-local/metadata, RFC1918 whitelist).
     *
     * @param  string $url
     * @access public
     * @return bool
     */
    public function isSafeUrl($url)
    {
        $url = trim((string)$url);
        if($url === '' or preg_match('/[\r\n\0]/', $url)) return false;

        $parts = @parse_url($url);
        if(!is_array($parts) or empty($parts['scheme']) or empty($parts['host'])) return false;

        $scheme = strtolower($parts['scheme']);
        if($scheme !== 'http' and $scheme !== 'https') return false;

        $host = strtolower(trim($parts['host'], '[]'));
        if($host === '' or $host === 'localhost') return false;

        $allowedPrivate = isset($this->config->webhook->allowedPrivateHosts) && is_array($this->config->webhook->allowedPrivateHosts)
            ? $this->config->webhook->allowedPrivateHosts
            : array();
        $hostWhitelisted = in_array($host, array_map('strtolower', $allowedPrivate), true);

        $ips = array();
        if(filter_var($host, FILTER_VALIDATE_IP))
        {
            $ips[] = $host;
        }
        else
        {
            $v4 = @gethostbynamel($host);
            if(is_array($v4)) $ips = array_merge($ips, $v4);
            if(function_exists('dns_get_record'))
            {
                $v6 = @dns_get_record($host, DNS_AAAA);
                if(is_array($v6))
                {
                    foreach($v6 as $rec)
                    {
                        if(!empty($rec['ipv6'])) $ips[] = $rec['ipv6'];
                    }
                }
            }
        }
        if(empty($ips)) return false;

        foreach($ips as $ip)
        {
            if($this->ipInCidrs($ip, array('127.0.0.0/8', '0.0.0.0/8', '169.254.0.0/16', '::1/128', '::/128', 'fe80::/10', 'fc00::/7')))
            {
                return false;
            }
            if($this->ipInCidrs($ip, array('10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16')))
            {
                if(!$hostWhitelisted and !$this->ipInCidrs($ip, $allowedPrivate)) return false;
            }
        }
        return true;
    }

    /**
     * Check whether an IP matches any CIDR/IP entry.
     *
     * @param  string $ip
     * @param  array  $cidrs
     * @access private
     * @return bool
     */
    private function ipInCidrs($ip, $cidrs)
    {
        $ipBin = @inet_pton($ip);
        if($ipBin === false) return false;

        foreach($cidrs as $cidr)
        {
            $cidr = trim((string)$cidr);
            if($cidr === '') continue;
            if(strpos($cidr, '/') === false)
            {
                if($cidr === $ip) return true;
                continue;
            }
            list($subnet, $maskStr) = explode('/', $cidr, 2);
            if(!ctype_digit(trim($maskStr))) continue;
            $subBin = @inet_pton(trim($subnet));
            if($subBin === false or strlen($subBin) !== strlen($ipBin)) continue;

            $mask    = (int)$maskStr;
            $maxBits = strlen($ipBin) * 8;
            if($mask < 0 or $mask > $maxBits) continue;

            $fullBytes = intdiv($mask, 8);
            $remBits   = $mask % 8;
            if($fullBytes > 0 and substr($ipBin, 0, $fullBytes) !== substr($subBin, 0, $fullBytes)) continue;
            if($remBits > 0)
            {
                $byteMask = (0xFF << (8 - $remBits)) & 0xFF;
                if((ord($ipBin[$fullBytes]) & $byteMask) !== (ord($subBin[$fullBytes]) & $byteMask)) continue;
            }
            return true;
        }
        return false;
    }

    /**
     * Mask secret tokens/keys in webhook URLs for display in browse/log views.
     *
     * @param  string $url
     * @access public
     * @return string
     */
    public function maskUrl($url)
    {
        $url = (string)$url;
        $url = preg_replace('/([?&](?:key|token|secret|access_token|sign|sig)=)[^&#]*/i', '$1***', $url);
        $url = preg_replace('#(/hook/)([a-zA-Z0-9_-]{4})[a-zA-Z0-9_-]+([a-zA-Z0-9_-]{4})#', '$1$2***$3', $url);
        return $url;
    }

    /**
     * Validate webhook contentType against whitelist.
     *
     * @param  string $contentType
     * @access private
     * @return string
     */
    private function sanitizeContentType($contentType)
    {
        $allowed = array('application/json', 'application/x-www-form-urlencoded');
        $clean   = strtolower(trim(str_replace(array("\r", "\n"), '', (string)$contentType)));
        return in_array($clean, $allowed, true) ? $clean : 'application/json';
    }

    /**
     * Create a webhook. 
     * 
     * @access public
     * @return bool
     */
    public function create()
    {
        $webhook = fixer::input('post')
            ->add('createdBy', $this->app->user->account)
            ->add('createdDate', helper::now())
            ->join('products', ',')
            ->join('projects', ',')
            ->skipSpecial('url')
            ->remove('allParams, allActions')
            ->get();
        if(!$this->isSafeUrl($webhook->url))
        {
            dao::$errors['url'][] = 'Invalid or disallowed webhook URL';
            return false;
        }
        $allowedTypes = isset($this->lang->webhook->typeList) ? array_keys($this->lang->webhook->typeList) : array('default');
        if(!in_array($webhook->type, $allowedTypes, true))
        {
            dao::$errors['type'][] = 'Invalid webhook type';
            return false;
        }
        $webhook->contentType = $this->sanitizeContentType($webhook->contentType);
        $webhook->params      = $this->post->params ? implode(',', $this->post->params) . ',text' : 'text';
        
        $this->dao->insert(TABLE_WEBHOOK)->data($webhook)
            ->batchCheck($this->config->webhook->create->requiredFields, 'notempty')
            ->autoCheck()
            ->exec();
        return !dao::isError();
    }

    /**
     * Update a webhook. 
     * 
     * @param  int    $id
     * @access public
     * @return bool
     */
    public function update($id)
    {
        $webhook = fixer::input('post')
            ->add('editedBy', $this->app->user->account)
            ->add('editedDate', helper::now())
            ->setDefault('products', '')
            ->setDefault('projects', '')
            ->join('products', ',')
            ->join('projects', ',')
            ->skipSpecial('url')
            ->remove('allParams, allActions')
            ->get();
        if(!$this->isSafeUrl($webhook->url))
        {
            dao::$errors['url'][] = 'Invalid or disallowed webhook URL';
            return false;
        }
        $allowedTypes = isset($this->lang->webhook->typeList) ? array_keys($this->lang->webhook->typeList) : array('default');
        if(!in_array($webhook->type, $allowedTypes, true))
        {
            dao::$errors['type'][] = 'Invalid webhook type';
            return false;
        }
        $webhook->contentType = $this->sanitizeContentType($webhook->contentType);
        $webhook->params      = $this->post->params ? implode(',', $this->post->params) . ',text' : 'text';

        $this->dao->update(TABLE_WEBHOOK)->data($webhook)
            ->batchCheck($this->config->webhook->edit->requiredFields, 'notempty')
            ->autoCheck()
            ->where('id')->eq($id)
            ->exec();
        return !dao::isError();
    }

    /**
     * Send data. 
     * 
     * @param  string $objectType 
     * @param  int    $objectID 
     * @param  string $actionType 
     * @param  int    $actionID 
     * @access public
     * @return bool 
     */
    public function send($objectType, $objectID, $actionType, $actionID)
    {
        static $webhooks = array();
        if(!$webhooks) $webhooks = $this->getList();
        if(!$webhooks) return true;

        foreach($webhooks as $id => $webhook)
        {
            $postData = $this->buildData($objectType, $objectID, $actionType, $actionID, $webhook);
            if(!$postData) continue;

            if($webhook->sendType == 'async')
            {
                $this->saveData($id, $actionID, $postData);
                continue;
            }
            
            $result = $this->fetchHook($webhook, $postData);
            $this->saveLog($webhook, $actionID, $postData, $result);
        }
        return !dao::isError();
    }

    /**
     * Build data. 
     * 
     * @param  string $objectType 
     * @param  int    $objectID 
     * @param  string $actionType 
     * @param  int    $actionID
     * @param  object $webhook
     * @access public
     * @return string
     */
    public function buildData($objectType, $objectID, $actionType, $actionID, $webhook)
    {
        /* Validate data. */
        if(!isset($this->lang->action->label)) $this->loadModel('action');
        if(!isset($this->lang->action->label->$actionType)) return false;
        if(empty($this->config->objectTables[$objectType])) return false;
        $action = $this->dao->select('*')->from(TABLE_ACTION)->where('id')->eq($actionID)->fetch();

        if($webhook->products)
        {
            $webhookProducts = explode(',', trim($webhook->products, ','));
            $actionProduct   = explode(',', trim($action->product, ','));
            $intersect       = array_intersect($webhookProducts, $actionProduct);
            if(!$intersect) return false;
        }
        if($webhook->projects)
        {
            if(strpos(",$webhook->projects,", ",$action->project,") === false) return false;
        }

        $object   = $this->dao->select('*')->from($this->config->objectTables[$objectType])->where('id')->eq($objectID)->fetch();
        if(!$action or !$object) return false;

        static $users = null;
        if($users === null) $users = $this->loadModel('user')->getPairs('noletter');
        $actorName = zget($users, $action->actor, $action->actor);

        $field    = $this->config->action->objectNameFields[$objectType];
        $host     = !empty($webhook->domain) ? rtrim($webhook->domain, '/') : common::getSysURL();
        $viewLink = $this->getViewLink($objectType, $objectID);
        $title    = $actorName . $this->lang->action->label->$actionType . $this->lang->action->objectTypes[$objectType];
        $text     = $title . ' ' . "[#{$objectID}::{$object->$field}](" . $host . $viewLink . ")";

        $action->text = $text;

        if($webhook->type == 'weixin')
        {
            $data = $this->getWeixinData($title, $text);
        }
        elseif($webhook->type == 'feishu')
        {
            $data = $this->getFeishuData($title, $text);
        }
        else
        {
            $data = new stdclass();
            foreach(explode(',', $webhook->params) as $param) $data->$param = $action->$param;
        }

        return helper::jsonEncode($data);
    }

    /**
     * Get view link. 
     * 
     * @param  string $objectType 
     * @param  int    $objectID 
     * @access public
     * @return string
     */
    public function getViewLink($objectType, $objectID)
    {
        $oldOnlyBody = '';
        if(isset($_GET['onlybody']) and $_GET['onlybody'] == 'yes')
        {
            $oldOnlyBody = 'yes';
            unset($_GET['onlybody']);
        }
        if($objectType == 'case') $objectType = 'testcase';
        $viewLink = helper::createLink($objectType, 'view', "id=$objectID");
        if($oldOnlyBody) $_GET['onlybody'] = $oldOnlyBody;

        return $viewLink;
    }

    /**
     * Get hook data for WeCom (企业微信群机器人). 
     * 
     * @param  string $title 
     * @param  string $text 
     * @access public
     * @return object 
     */
    public function getWeixinData($title, $text)
    {
        /* 企业微信 markdown 只有 content 字段，无独立标题，标题并入正文。 */
        $markdown = new stdclass();
        $markdown->content = "**{$title}**\n{$text}";

        $data = new stdclass();
        $data->msgtype  = 'markdown';
        $data->markdown = $markdown;

        return $data;
    }

    /**
     * Get hook data for Feishu (飞书自定义机器人). 
     * 
     * @param  string $title 
     * @param  string $text 
     * @access public
     * @return object 
     */
    public function getFeishuData($title, $text)
    {
        /* 飞书用 interactive 卡片 + lark_md，才能把 markdown 链接渲染成可点击。 */
        $title_ = new stdclass();
        $title_->tag     = 'plain_text';
        $title_->content = $title;

        $header = new stdclass();
        $header->title = $title_;

        $text_ = new stdclass();
        $text_->tag     = 'lark_md';
        $text_->content = $text;

        $element = new stdclass();
        $element->tag  = 'div';
        $element->text = $text_;

        $card = new stdclass();
        $card->header   = $header;
        $card->elements = array($element);

        $data = new stdclass();
        $data->msg_type = 'interactive';
        $data->card     = $card;

        return $data;
    }

    /**
     * Post hook data. 
     * 
     * @param  object $webhook 
     * @param  string $sendData 
     * @access public
     * @return int 
     */
    public function fetchHook($webhook, $sendData)
    {
        if(!extension_loaded('curl')) return isset($this->lang->webhook->error->curl) ? $this->lang->webhook->error->curl : 'cURL extension missing';
        if(!$this->isSafeUrl($webhook->url)) return 'Invalid or disallowed webhook URL';

        $contentType = $this->sanitizeContentType($webhook->contentType);
        $verifySSL   = !(isset($this->config->webhook->verifySSL) and $this->config->webhook->verifySSL === false);
        $header      = array("Content-Type: {$contentType};charset=utf-8");

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $webhook->url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $sendData);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $verifySSL ? 2 : 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $verifySSL);
        $result   = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        $ch       = null;

        if($error)  return $error;
        if($result) return $result;
        return $httpCode;
    }

    /**
     * Save datas. 
     * 
     * @param  int    $webhookID 
     * @param  int    $actionID 
     * @param  string $data 
     * @access public
     * @return bool
     */
    public function saveData($webhookID, $actionID, $data)
    {
        $webhookData = new stdclass();
        $webhookData->objectType  = 'webhook';
        $webhookData->objectID    = $webhookID;
        $webhookData->action      = $actionID;
        $webhookData->data        = $data;
        $webhookData->createdBy   = $this->app->user->account;
        $webhookData->createdDate = helper::now();

        $this->dao->insert(TABLE_NOTIFY)->data($webhookData)->exec();
        return !dao::isError();
    }

    /**
     * Save log. 
     * 
     * @param  int    $webhookID 
     * @param  int    $actionID 
     * @param  object $webhook 
     * @param  string $data 
     * @param  string $result
     * @access public
     * @return bool 
     */
    public function saveLog($webhook, $actionID, $data, $result)
    {
        $log = new stdclass();
        $log->objectType  = 'webhook';
        $log->objectID    = $webhook->id;
        $log->action      = $actionID;
        $log->date        = helper::now();
        $log->url         = $webhook->url;
        $log->contentType = $webhook->contentType;
        $log->data        = $data;
        $log->result      = $result;

        $this->dao->insert(TABLE_LOG)->data($log)->exec();
        return !dao::isError();
    }
}
