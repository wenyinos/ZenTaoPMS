<?php
/**
 * The view file of datatable module of ZenTaoPMS.
 *
 * @copyright   Copyright 2014-2014 青岛易软天创网络科技有限公司 (QingDao Nature Easy Soft Network Technology Co,LTD www.cnezsoft.com)
 * @license     business(商业软件) 
 * @author      Hao sun <sunhao@cnezsoft.com>
 * @package     datatable 
 * @version     $Id$
 * @link        http://www.zentao.net
 */
class datatable extends control
{
    /**
     * Construct function, set menu. 
     * 
     * @access public
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Save config
     * 
     * @access public
     * @return void
     */
    public function ajaxSave()
    {
        if(!empty($_POST))
        {
            $account = $this->app->user->account;
            if($account == 'guest') $this->send(array('result' => 'fail', 'message' => 'guest.'));

            $target = (string)$this->post->target;
            $key    = (string)$this->post->name;
            if(!preg_match('/^[a-zA-Z0-9_]+$/', $target) or !preg_match('/^[a-zA-Z0-9_]+$/', $key))
            {
                $this->send(array('result' => 'fail', 'message' => 'Invalid parameter.'));
            }
            if($this->post->global and !common::hasPriv('datatable', 'setGlobal'))
            {
                $this->send(array('result' => 'fail', 'message' => 'Access Denied.'));
            }

            $name = 'datatable.' . $target . '.' . $key;
            $this->loadModel('setting')->setItem($account . '.' . $name, $this->post->value);
            if($this->post->global) $this->setting->setItem('system.' . $name, $this->post->value);

            if(dao::isError()) $this->send(array('result' => 'fail', 'message' => 'dao error.'));
            $this->send(array('result' => 'success'));
        }
    }

    /**
     * custom fields.
     * 
     * @param  string $module 
     * @param  string $method 
     * @access public
     * @return void
     */
    public function ajaxCustom($module, $method)
    {
        if(empty($this->app->user->account) or $this->app->user->account === 'guest') die('Access Denied');
        if(!preg_match('/^[a-zA-Z0-9_]+$/', (string)$module) or !preg_match('/^[a-zA-Z0-9_]+$/', (string)$method)) die('Invalid parameter');
        if(!common::hasPriv($module, $method)) die('Access Denied');

        $target = $module . ucfirst($method);
        $mode   = isset($this->config->datatable->$target->mode) ? $this->config->datatable->$target->mode : 'table';
        $key    = $mode == 'datatable' ? 'cols' : 'tablecols';

        if($module == 'testtask')
        {
            $this->loadModel('testcase');
            $this->app->loadConfig('testtask');
            $this->config->testcase->datatable->defaultField = $this->config->testtask->datatable->defaultField;
            $this->config->testcase->datatable->fieldList['actions']['width'] = '100';
        }
        if($module == 'testcase')
        {
            $this->loadModel('testcase');
            unset($this->config->testcase->datatable->fieldList['assignedTo']);
        }

        $this->view->module = $module;
        $this->view->method = $method;
        $this->view->mode   = $mode;

        $module  = zget($this->config->datatable->moduleAlias, "$module-$method", $module);
        $setting = '';
        if(isset($this->config->datatable->$target->$key)) $setting = $this->config->datatable->$target->$key;
        if(empty($setting))
        {
            $this->loadModel($module);
            $setting = json_encode($this->config->$module->datatable->defaultField);
        }

        $this->view->cols    = $this->datatable->getFieldList($module);
        $this->view->setting = $setting;
        $this->display();
    }

    /**
     * Ajax reset cols
     * 
     * @param  string $module 
     * @param  string $method 
     * @param  string $confirm 
     * @access public
     * @return void
     */
    public function ajaxReset($module, $method, $system = 0, $confirm = 'no')
    {
        if(empty($this->app->user->account) or $this->app->user->account === 'guest') die(js::error('Access Denied'));
        if(!preg_match('/^[a-zA-Z0-9_]+$/', (string)$module) or !preg_match('/^[a-zA-Z0-9_]+$/', (string)$method)) die(js::error('Invalid parameter'));
        if($system and !common::hasPriv('datatable', 'setGlobal')) die(js::error('Access Denied'));

        if($confirm == 'no') die(js::confirm($this->lang->datatable->confirmReset, inlink('ajaxReset', "module=$module&method=$method&system=$system&confirm=yes")));

        $account = $this->app->user->account;
        $target  = $module . ucfirst($method);
        $mode    = isset($this->config->datatable->$target->mode) ? $this->config->datatable->$target->mode : 'table';
        $key     = $mode == 'datatable' ? 'cols' : 'tablecols';

        $this->loadModel('setting')->deleteItems("owner=$account&module=datatable&section=$target&key=$key");
        if($system) $this->setting->deleteItems("owner=system&module=datatable&section=$target&key=$key");
        die(js::reload('parent'));
    }
}
