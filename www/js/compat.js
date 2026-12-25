/**
 * WenYinOS 10.1 UI 兼容垫片
 * ------------------------------------------------------------
 * 前端框架已升级为 ZUI 1.8.1（10.1 自带版本），骨架与页面使用的新 API
 * （initSidebar / setSearchType / gotoObject / timeSpanControl / fade 淡入 等）
 * 均由 all.js 原生提供，本文件不再重复实现。
 *
 * 保留内容仅为「9.8.3 老页面残留调用」所需的少量函数：
 *   - setOuterBox 等 9.8.3 布局函数（老模板的 #wrap > .outer 体系，10.1 已移除）
 *   - 老搜索框 #typeSelector 的下拉绑定（兼容历史模板片段）
 *
 * 加载顺序：all.js 之后（header.lite.html.php）。
 * 原则：只补 ZUI 未提供的部分；如确认无老页面引用可整文件删除。
 */
(function($)
{
    /* ==========================================================================
     * 一、9.8.3 老页面残留函数垫片
     * 说明：ZUI 1.8.1 移除了 9.8.3 my.full.js 中的下列函数，但极少数老模板/模块
     *       JS 仍会调用（当前确认：company/js/edit.js 调用 setOuterBox）。
     *       这里按 9.8.3 原实现补齐，避免调用处报 TypeError。
     * ========================================================================== */

    /* 调整 .outer 高度（9.8.3 原实现） */
    function adjustOuterSize()
    {
        var side   = $('#wrap .outer > .side');
        var sideH  = side.length ? (side.outerHeight() + $('#featurebar').outerHeight() + 20) : 0;
        var height = Math.max(sideH, $(window).height() - $('#header').outerHeight() - ($('#footer').outerHeight() || 0) - 20);
        if(navigator.userAgent.indexOf('MSIE 8.0') >= 0) height -= 40;
        $('#wrap .outer').css('min-height', height);
    }

    /* 绑定 .outer 尺寸自适应（9.8.3 原实现） */
    if(!window.setOuterBox)
    {
        window.setOuterBox = function()
        {
            var side = $('#wrap .outer > .side');
            side.resize(adjustOuterSize);
            $(window).resize(adjustOuterSize);
            adjustOuterSize();
        };
    }

    /* 树形侧栏：9.8.3 老模板 footer 用 setTreeBox()，10.1 骨架改用 $.initSidebar()（ZUI 原生）。
       当前主线模板已无调用，保留空实现以兼容可能存在的第三方扩展页面。 */
    if(!window.setTreeBox) window.setTreeBox = function(){};

    /* ==========================================================================
     * 二、老搜索框兼容（历史模板片段使用 #typeSelector + #searchQuery）
     * 当前主线已用 10.1 的 #searchTypeMenu/#searchInput，此处仅为历史片段兜底。
     * ========================================================================== */
    $(function()
    {
        $('#typeSelector a').click(function()
        {
            $('#typeSelector li.active').removeClass('active');
            var $this = $(this);
            $this.closest('li').addClass('active');
            $('#searchType').val($this.data('value'));
            $('#searchTypeName').text($this.text());
        });
    });

    /* ==========================================================================
     * 三、progress-pie 尺寸守卫（ZUI 1.8.1 边界问题）
     * 现象：控制台报 "IndexSizeError: The radius provided (-0.25) is negative"
     *       at doughnutChart → arc（画布半径为负）。
     * 根因：ZUI 的 Chart 构造器用 canvas 的 offsetWidth/offsetHeight（布局尺寸）设定画布，
     *       元素隐藏时布局尺寸为 0，半径 (0 - strokeWidth/2)/2 = -0.25 非法。
     *       ZUI 自带守卫只识别 .hidden 类与未激活 .tab-pane，其他隐藏场景（display:none
     *       的容器、懒加载占位等）会漏画崩溃。
     * 处理：尺寸为 0 时暂不绘制，待元素获得布局尺寸后（ResizeObserver）自动补画。
     * ========================================================================== */
    (function($)
    {
        var originalProgressPie = $.fn.progressPie;
        if(!originalProgressPie) return;

        $.fn.progressPie = function(options)
        {
            return this.each(function()
            {
                var element = this;
                var $element = $(element);

                var getCanvas = function()
                {
                    return element.tagName === 'CANVAS' ? element : element.querySelector('canvas');
                };
                var isVisible = function()
                {
                    var canvas = getCanvas();
                    return !!canvas && canvas.offsetWidth > 0 && canvas.offsetHeight > 0;
                };

                /* 有布局尺寸（或尚无 canvas，交给原实现按默认宽高创建）→ 走原生逻辑 */
                if(isVisible() || !getCanvas()) return originalProgressPie.call($element, options);

                /* 隐藏状态：等可见后补画，期间不触发绘制以避免负半径异常 */
                if(!window.ResizeObserver) return;
                var observer = new ResizeObserver(function()
                {
                    if(!isVisible()) return;
                    observer.disconnect();
                    originalProgressPie.call($element, options);
                });
                observer.observe(element);
            });
        };
    })(jQuery);

    /* ==========================================================================
     * 四、jQuery 1.9.1 安全补丁（原型污染与 htmlPrefilter）
     * ========================================================================== */
    if($ && $.extend && !$.extend._wySafePatched)
    {
        var origExtend = $.extend;
        var hasOwn = Object.prototype.hasOwnProperty;
        var safeClean = function(obj, seen)
        {
            if(!obj || typeof obj !== 'object') return;
            if(seen.indexOf(obj) >= 0) return;
            seen.push(obj);
            var bad = ['__proto__', 'constructor', 'prototype'];
            for(var i = 0; i < bad.length; i++)
            {
                if(hasOwn.call(obj, bad[i])) delete obj[bad[i]];
            }
            for(var k in obj)
            {
                if(hasOwn.call(obj, k) && obj[k] && typeof obj[k] === 'object') safeClean(obj[k], seen);
            }
        };
        var patchedExtend = function()
        {
            var args = Array.prototype.slice.call(arguments);
            if(args[0] === true)
            {
                for(var i = 2; i < args.length; i++) safeClean(args[i], []);
            }
            return origExtend.apply(this, args);
        };
        patchedExtend._wySafePatched = true;
        $.extend = patchedExtend;
    }
    if($ && !$.htmlPrefilter)
    {
        $.htmlPrefilter = function(html)
        {
            return typeof html === 'string'
                ? html.replace(/<(?!area|br|col|embed|hr|img|input|link|meta|param)(([a-z][^\/\0>\x20\t\r\n\f]*)[^>]*)\/>/gi, '<$1></$2>')
                : html;
        };
    }

    /* ==========================================================================
     * 五、触屏二级下拉菜单兼容 & progress-pie 随主题重绘
     * ========================================================================== */
    $(function()
    {
        $(document).on('click', '.dropdown-submenu > a', function(e)
        {
            var $li = $(this).parent();
            if($li.children('.dropdown-menu').length)
            {
                e.preventDefault();
                e.stopPropagation();
                $li.siblings('.dropdown-submenu.open').removeClass('open');
                $li.toggleClass('open');
            }
        });

        /* 消除 Chrome 130+ 关闭 ZUI Modal 时的 aria-hidden 焦点冲突警告 */
        $(document).on('show.zui.modal', '.modal', function()
        {
            $(this).find('button.close[aria-hidden="true"]').removeAttr('aria-hidden');
        });
        $(document).on('hide.zui.modal', '.modal', function()
        {
            var active = document.activeElement;
            if(active && this.contains(active) && typeof active.blur === 'function')
            {
                active.blur();
            }
        });

        $(document).on('zt:themechange', function()
        {
            $.themeColor = null;
            if(!$.fn.progressPie) return;
            $('.progress-pie').each(function()
            {
                var $el = $(this);
                var $canvas = $el.find('canvas');
                if(!$canvas.length) return;
                $el.removeData('zui.progressPie');
                var w = $canvas.attr('width') || 120;
                var h = $canvas.attr('height') || 120;
                $canvas.replaceWith('<canvas width="' + w + '" height="' + h + '"></canvas>');
                $el.progressPie();
            });
        });

        /* ======================================================================
         * 六、移动端宽列表卡片化阅读视图（零 PHP 模板改动、支持一键切回原表）
         * ====================================================================== */
        (function initMobileCardTables()
        {
            var STORE_KEY = 'wenyin-mobile-list-view';
            var TITLE_RE  = /^(名称|标题|真实姓名|主题|产品名称|项目名称|用例标题|Bug标题|需求名称|任务名称|Name|Title|Subject|Real Name)$/i;

            function readViewMode()
            {
                try { return localStorage.getItem(STORE_KEY) === 'table' ? 'table' : 'card'; }
                catch(e) { return 'card'; }
            }

            function saveViewMode(mode)
            {
                try { localStorage.setItem(STORE_KEY, mode); } catch(e) {}
            }

            function applyViewMode(mode)
            {
                $('.wy-card-capable').each(function()
                {
                    var $wrap = $(this);
                    $wrap.toggleClass('wy-card-mode', mode === 'card')
                         .toggleClass('wy-table-mode', mode === 'table');
                    $wrap.find('.wy-view-btn').each(function()
                    {
                        var isAct = $(this).data('wy-view') === mode;
                        $(this).toggleClass('is-active', isAct)
                               .attr('aria-pressed', isAct ? 'true' : 'false');
                    });
                });
            }

            function isCellEmpty($td, cls)
            {
                var txt = ($td.text() || '').replace(/[\s\u00a0\u200b]+/g, '');
                if(cls === 'wy-card-badge')
                {
                    return txt.length === 0 || txt === '0';
                }
                if(txt.length > 0 && txt !== '-' && txt !== '--' && txt !== '0000-00-00') return false;
                if($td.find('input, button, select, img, .icon, .label-pri, .label-severity, .label-dot').length) return false;
                return true;
            }

            function enhanceContainer($wrap)
            {
                if($wrap.data('wyCardReady')) return;
                if($wrap.closest('.datatable, #kanban, .block-flowchart').length) return;

                var $table = $wrap.children('table.table').first();
                if(!$table.length) return;
                if($table.is('.table-form, .table-data, .pivot-table, .datatable-origin, .table-steps, [data-wy-nocard]')) return;

                var $ths = $table.find('> thead > tr').first().children('th');
                if($ths.length < 5) return;

                var labels = [];
                var sortItems = [];
                $ths.each(function(idx)
                {
                    var $th = $(this);
                    var raw = $.trim($th.text().replace(/\s+/g, ' '));
                    labels[idx] = raw;

                    var $sortLink = $th.find('a[href]').first();
                    if($sortLink.length && raw)
                    {
                        var href = $sortLink.attr('href');
                        if(href && href.indexOf('javascript:') !== 0)
                        {
                            var dir = '';
                            if($sortLink.hasClass('sort-up')) dir = ' ↑';
                            else if($sortLink.hasClass('sort-down')) dir = ' ↓';
                            sortItems.push({ text: raw + dir, href: href, active: !!dir });
                        }
                    }
                });

                var hasCheckAll = $table.find('> thead .check-all').length > 0;

                $table.find('> tbody > tr').each(function()
                {
                    var $tr = $(this);
                    if($tr.hasClass('group-header') || $tr.children('td[colspan]').length) return;
                    var $tds = $tr.children('td');
                    if($tds.length < 3) return;

                    var hasTitle = false;
                    $tds.each(function(idx)
                    {
                        var $td = $(this);
                        var $th = $ths.eq(idx);
                        var label = labels[idx] || '';
                        if(label) $td.attr('data-label', label);

                        var cls = '';
                        if($td.hasClass('c-id') || $th.hasClass('c-id') || $th.hasClass('w-id') || (idx === 0 && ($td.find('input[type="checkbox"]').length || /^(ID|编号|#)$/i.test(label))))
                        {
                            cls = 'wy-card-id';
                        }
                        else if($td.hasClass('c-pri') || $td.hasClass('c-severity') || $th.hasClass('c-pri') || $th.hasClass('c-severity'))
                        {
                            cls = 'wy-card-badge';
                        }
                        else if($td.hasClass('c-status') || $td.hasClass('c-stage') || $th.hasClass('c-status') || $th.hasClass('c-stage'))
                        {
                            cls = 'wy-card-status';
                        }
                        else if($td.hasClass('c-actions') || $th.hasClass('c-actions') || /actions/.test($th.attr('class') || ''))
                        {
                            cls = 'wy-card-actions';
                        }
                        else if(!hasTitle && ($td.hasClass('c-name') || $td.hasClass('c-title') || $th.hasClass('c-name') || $th.hasClass('c-title') || TITLE_RE.test(label)))
                        {
                            cls = 'wy-card-title';
                            hasTitle = true;
                        }
                        else
                        {
                            cls = 'wy-card-field';
                        }
                        $td.addClass(cls);

                        if((cls === 'wy-card-field' || cls === 'wy-card-badge') && isCellEmpty($td, cls))
                        {
                            $td.addClass('wy-cell-empty');
                        }
                    });

                    /* 若既无复选框又无有效优先级徽章，将 ID/标题/状态合排在同一行，消除顶行空白 */
                    var hasCheck = $tr.find('td.wy-card-id input[type="checkbox"]').length > 0;
                    var hasBadge = $tr.find('td.wy-card-badge').not('.wy-cell-empty').length > 0;
                    if(!hasCheck && !hasBadge)
                    {
                        $tr.addClass('wy-card-inline-head');
                    }
                });

                /* 构造仅移动端可见的列表快捷工具条（全选 / 排序 / 卡片↔表格切换） */
                var $bar = $('<div class="wy-mobile-list-bar"></div>');
                var $left = $('<div class="wy-mlbar-left"></div>');

                if(hasCheckAll)
                {
                    var $selBtn = $('<button type="button" class="wy-mlbar-btn js-wy-card-checkall">全选</button>');
                    $selBtn.on('click', function()
                    {
                        var $realAll = $table.find('> thead .check-all').first();
                        var $footerAll = $wrap.find('.table-footer .check-all').first();
                        if($footerAll.length) $footerAll.trigger('click');
                        else if($realAll.length) $realAll.trigger('click');
                        setTimeout(function()
                        {
                            var checked = $realAll.hasClass('checked') || $footerAll.hasClass('checked');
                            $selBtn.toggleClass('is-active', checked);
                        }, 30);
                    });
                    $left.append($selBtn);
                }

                if(sortItems.length)
                {
                    var $sortWrap = $('<div class="dropdown wy-mlbar-sort"></div>');
                    var $sortBtn  = $('<button type="button" class="wy-mlbar-btn" data-toggle="dropdown">排序 <span class="caret"></span></button>');
                    var $sortMenu = $('<ul class="dropdown-menu"></ul>');
                    for(var i = 0; i < sortItems.length; i++)
                    {
                        var it = sortItems[i];
                        var $li = $('<li></li>').toggleClass('active', it.active);
                        $('<a></a>').attr('href', it.href).text(it.text).appendTo($li);
                        $sortMenu.append($li);
                    }
                    $sortWrap.append($sortBtn, $sortMenu);
                    $left.append($sortWrap);
                }

                var $right = $('<div class="wy-mlbar-seg" role="group" aria-label="列表视图切换">' +
                    '<button type="button" class="wy-view-btn" data-wy-view="card">卡片</button>' +
                    '<button type="button" class="wy-view-btn" data-wy-view="table">表格</button>' +
                    '</div>');
                $right.on('click', '.wy-view-btn', function()
                {
                    var next = $(this).data('wy-view') === 'table' ? 'table' : 'card';
                    saveViewMode(next);
                    applyViewMode(next);
                });

                if(hasCheckAll || sortItems.length)
                {
                    $bar.append($left, $right);
                }
                else
                {
                    $bar.addClass('wy-mlbar-compact').append($right);
                }
                $table.before($bar);

                $wrap.addClass('wy-card-capable').data('wyCardReady', true);
            }

            $('.main-table').each(function(){ enhanceContainer($(this)); });
            applyViewMode(readViewMode());

            /* 同步表头/行复选框选中样式 */
            $(document).on('change', '.wy-card-capable tbody input[type="checkbox"]', function()
            {
                $(this).closest('tr').toggleClass('checked', this.checked);
            });
        })();

        /* 移动端侧栏（产品线 / 模块 / 部门树）点击 #sidebarHeader 胶囊展开或收起 */
        (function initMobileSidebarToggle()
        {
            var $header = $('#sidebarHeader');
            var $sidebar = $('#sidebar');
            if(!$header.length || !$sidebar.length) return;

            $header.addClass('wy-sidebar-trigger').attr({
                role: 'button',
                tabindex: '0',
                'aria-expanded': 'false'
            });

            function toggle(e)
            {
                if($(window).width() > 1279) return;
                if($(e.target).closest('a').length) return;
                var open = !$sidebar.hasClass('wy-mobile-open');
                $sidebar.toggleClass('wy-mobile-open', open);
                $header.toggleClass('is-open', open).attr('aria-expanded', open ? 'true' : 'false');
            }

            $header.on('click', toggle).on('keydown', function(e)
            {
                if(e.key === 'Enter' || e.key === ' ' || e.keyCode === 13 || e.keyCode === 32)
                {
                    e.preventDefault();
                    toggle(e);
                }
            });
        })();
    });
})(jQuery);
