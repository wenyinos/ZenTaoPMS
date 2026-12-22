<?php
/**
 * The control file of editor of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2015 青岛易软天创网络科技有限公司(QingDao Nature Easy Soft Network Technology Co,LTD, www.cnezsoft.com)
 * @license     ZPL (http://zpl.pub/page/zplv12.html)
 * @author      Yidong Wang <yidong@cnezsoft.com>
 * @package     editor
 * @version     $Id$
 * @link        http://www.zentao.net
 */
class editor extends control
{
    public function __construct($moduleName = '', $methodName = '')
    {
        parent::__construct($moduleName, $methodName);
        if(empty($this->config->enableEditor))
        {
            http_response_code(403);
            die('Editor is disabled');
        }
    }

    /**
     * Validate that a path resolves strictly under module/<name>/ext/.
     *
     * @param  string $filePath
     * @param  bool   $mustExist
     * @access private
     * @return string|false
     */
    private function validateExtPath($filePath, $mustExist = false)
    {
        $filePath = (string)$filePath;
        if($filePath === '' or strpos($filePath, "\0") !== false) return false;
        $normalized = str_replace('\\', '/', $filePath);
        if(preg_match('#(^|/)\.\.(/|$)#', $normalized)) return false;

        $moduleRoot = realpath($this->app->getModuleRoot());
        if($moduleRoot === false) return false;
        $moduleRoot = rtrim(str_replace('\\', '/', $moduleRoot), '/');

        if($mustExist)
        {
            $resolved = realpath($filePath);
            if($resolved === false) return false;
            $resolved = str_replace('\\', '/', $resolved);
        }
        else
        {
            $real = realpath($filePath);
            if($real !== false)
            {
                $resolved = str_replace('\\', '/', $real);
            }
            else
            {
                $probe = $filePath;
                $tail  = array();
                while(($ancestor = realpath($probe)) === false)
                {
                    $parent = dirname($probe);
                    if($parent === $probe) return false;
                    array_unshift($tail, basename($probe));
                    $probe = $parent;
                }
                $resolved = rtrim(str_replace('\\', '/', $ancestor), '/');
                if($tail) $resolved .= '/' . implode('/', $tail);
            }
        }

        $prefix = '#^' . preg_quote($moduleRoot, '#') . '/[a-zA-Z0-9_]+/ext(/|$)#';
        return preg_match($prefix, $resolved) ? $resolved : false;
    }

    /**
     * Show module files and edit them. 
     * 
     * @access public
     * @return void
     */
    public function index($type = 'editor')
    {
        $this->app->loadLang('dev');
        $this->view->title      = $this->lang->editor->common;
        $this->view->position[] = $this->lang->editor->common;
        $this->view->modules    = $this->loadModel('dev')->getModules();
        $this->view->tab        = $type;
        $this->display();
    }

    /**
     * Show files and methods of the module.
     * 
     * @param  string $moduleDir 
     * @access public
     * @return void
     */
    public function extend($moduleDir = '')
    {
        $moduleFiles = $this->editor->getModuleFiles($moduleDir);
        $this->view->module = $moduleDir;
        $this->view->tree = $this->editor->printTree($moduleFiles);
        $this->display();
    }

    /**
     * Edit extend. 
     * 
     * @param  string $filePath 
     * @param  string $action 
     * @param  string $isExtends 
     * @access public
     * @return void
     */
    public function edit($filePath = '', $action = '', $isExtends = '')
    {
        $this->view->safeFilePath = $filePath;
        $fileContent  = '';
        if($filePath)
        {
            $filePath = helper::safe64Decode($filePath);
            $validPath = $this->validateExtPath($filePath, false);
            if(!$validPath) die($this->lang->editor->editFileError);
            $filePath = $validPath;
            if($action == 'extendOther' and file_exists($filePath))
            {
                $this->view->showContent = htmlspecialchars(file_get_contents($filePath));
            }
            if($action == 'edit' or $action == 'override')
            {
                if(file_exists($filePath))
                {
                    $fileContent = file_get_contents($filePath);
                    if($action == 'override')
                    {
                        $fileContent = str_replace('../../', '../../../', $fileContent);
                        $fileContent = str_replace(array('\'./', '"./'), array('\'../../view/', '"../../view'), $fileContent);
                    }
                }
                else
                {
                    $filePath = '';
                }
            }
            elseif($action == 'extendModel')
            {
                $fileContent = $this->editor->extendModel($filePath);
            }
            elseif($action == 'extendControl')
            {
                $okUrl = $this->editor->getExtendLink($filePath, 'extendControl', 'yes');
                $cancelUrl = $this->editor->getExtendLink($filePath, 'extendControl', 'no');
                if(!$isExtends) die(js::confirm($this->lang->editor->extendConfirm, $okUrl, $cancelUrl));
                $fileContent = $this->editor->extendControl($filePath, $isExtends);
            }
            elseif($action == 'newPage')
            {
                $fileContent = $this->editor->newControl($filePath);
            }
            elseif(strrpos(basename($filePath), '.php') !== false and empty($fileContent))
            {
                $fileContent = "<?php\n";
            }
        }
        $this->view->fileContent = $fileContent;
        $this->view->filePath    = $filePath;
        $this->view->action      = $action;
        $this->display();
    }

    /**
     * Set Page name. 
     * 
     * @param  string    $filePath 
     * @access public
     * @return void
     */
    public function newPage($filePath)
    {
        $filePath = helper::safe64Decode($filePath);
        if($_POST)
        {
            $saveFilePath = $this->editor->getSavePath($filePath, 'newMethod');
            $extendLink   = $this->editor->getExtendLink($saveFilePath, 'newPage');
            if(file_exists($saveFilePath) and !$this->post->override) die(js::confirm($this->lang->editor->repeatPage, $extendLink, '', 'parent'));
            die(js::locate($extendLink, 'parent'));
        }
        $this->view->filePath    = $filePath;
        $this->display();
    }

    /**
     * Save file to extension.
     * 
     * @param  string $filePath 
     * @access public
     * @return void
     */
    public function save($filePath = '', $action = '')
    {
        $statusFile = $this->loadModel('upgrade')->checkSafeFile();
        if($statusFile)
        {
            die(js::alert(sprintf($this->lang->editor->noticeOkFile, $statusFile)));
        }
        if($filePath and $_POST)
        {
            $filePath = helper::safe64Decode($filePath);
            $validPath = $this->validateExtPath($filePath, false);
            if(!$validPath) die($this->lang->editor->editFileError);
            $filePath = $validPath;
            if($action != 'edit' and $action != 'newPage') $filePath = $this->editor->getSavePath($filePath, $action);
            $validSavePath = $this->validateExtPath($filePath, false);
            if(!$validSavePath) die($this->lang->editor->editFileError);
            $filePath = $validSavePath;
            if($action != 'edit' and $action != 'newPage' and file_exists($filePath) and !$this->post->override) die(js::error($this->lang->editor->repeatFile));
            $this->editor->save($filePath);
            echo js::reload('parent.parent.extendWin');
            die(js::locate(inlink('edit', "filePath=" . helper::safe64Encode($filePath) . "&action=edit"), 'parent'));
        }
    }

    /**
     * Delete extension file.
     * 
     * @param  string $filePath 
     * @param  string $confirm 
     * @access public
     * @return void
     */
    public function delete($filePath = '', $confirm = 'no')
    {
        $statusFile = $this->loadModel('upgrade')->checkSafeFile();
        if($statusFile)
        {
            die(js::alert(sprintf($this->lang->editor->noticeOkFile, $statusFile)));
        }
        if($this->server->request_method !== 'POST')
        {
            http_response_code(403);
            die(js::alert($this->lang->editor->notDelete));
        }
        if($confirm == 'no')
        {
            die(js::confirm($this->lang->editor->deleteConfirm, inlink('delete', "filePath=$filePath&confirm=yes")));
        }
        $filePath = helper::safe64Decode($filePath);
        $validPath = $this->validateExtPath($filePath, true);
        if(!$validPath or !is_file($validPath)) die(js::alert($this->lang->editor->notDelete));
        if(unlink($validPath)) die(js::reload('parent'));
        die(js::alert($this->lang->editor->notDelete));

    }
}

