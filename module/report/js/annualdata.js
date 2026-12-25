$(function()
{
    if(typeof echarts === 'undefined')
    {
        var script = document.createElement('script');
        script.src = config.webRoot + 'js/echarts/echarts.min.js';
        script.onload = renderCharts;
        document.head.appendChild(script);
    }
    else
    {
        renderCharts();
    }

    function getChartColors()
    {
        var p = (window.ztTheme && window.ztTheme.getPalette) ? window.ztTheme.getPalette() : null;
        return {
            axis: (p && p.chartAxis) || '#838a9d',
            grid: (p && p.chartGrid) || '#e5e8ec',
            text: (p && p.textBody) || '#3c4353',
            tooltipBg: (p && p.tooltipBg) || 'rgba(45,33,64,.92)',
            tooltipBorder: (p && p.tooltipBorder) || '#ccc'
        };
    }

    function renderCharts()
    {
        var c = getChartColors();
        /* 能力雷达。 */
        var radarDom = document.getElementById('annualRadar');
        if(radarDom)
        {
            var radar = echarts.init(radarDom);
            radar.setOption(
            {
                animation: false,
                backgroundColor: 'transparent',
                tooltip: {backgroundColor: c.tooltipBg, borderColor: c.tooltipBorder, textStyle: {color: '#fff'}},
                radar:
                {
                    radius: '65%',
                    axisName: {color: c.text},
                    splitLine: {lineStyle: {color: c.grid}},
                    splitArea: {areaStyle: {color: ['transparent']}},
                    indicator: annualRadarLabels.map(function(label){ return {name: label, max: annualRadarMax}; })
                },
                series: [{type: 'radar', data: [{value: annualRadarData, name: annualRadarLabels.join('/'), areaStyle: {opacity: 0.25}}]}]
            });
        }

        /* 月度操作趋势。 */
        var trendDom = document.getElementById('annualTrend');
        if(trendDom)
        {
            var trend = echarts.init(trendDom);
            trend.setOption(
            {
                animation: false,
                backgroundColor: 'transparent',
                tooltip: {trigger: 'axis', backgroundColor: c.tooltipBg, borderColor: c.tooltipBorder, textStyle: {color: '#fff'}},
                legend: {data: annualTrendNames, bottom: 0, textStyle: {color: c.text}},
                grid: {left: 40, right: 16, top: 20, bottom: 40},
                xAxis: {type: 'category', data: annualMonths.map(function(m){ return m.substring(5); }), axisLabel: {color: c.axis}, axisLine: {lineStyle: {color: c.grid}}},
                yAxis: {type: 'value', minInterval: 1, axisLabel: {color: c.axis}, splitLine: {lineStyle: {color: c.grid}}},
                series: annualTrendData.map(function(data, index)
                {
                    return {name: annualTrendNames[index], type: 'bar', data: data, barMaxWidth: 16};
                })
            });
        }

        $(document).on('zt:themechange', function()
        {
            var nc = getChartColors();
            var r = radarDom && echarts.getInstanceByDom(radarDom);
            if(r) r.setOption({tooltip: {backgroundColor: nc.tooltipBg, borderColor: nc.tooltipBorder}, radar: {axisName: {color: nc.text}, splitLine: {lineStyle: {color: nc.grid}}}});
            var t = trendDom && echarts.getInstanceByDom(trendDom);
            if(t) t.setOption({tooltip: {backgroundColor: nc.tooltipBg, borderColor: nc.tooltipBorder}, legend: {textStyle: {color: nc.text}}, xAxis: {axisLabel: {color: nc.axis}, axisLine: {lineStyle: {color: nc.grid}}}, yAxis: {axisLabel: {color: nc.axis}, splitLine: {lineStyle: {color: nc.grid}}}});
        });

        window.addEventListener('resize', function()
        {
            var radar2 = echarts.getInstanceByDom(document.getElementById('annualRadar'));
            if(radar2) radar2.resize();
            var trend2 = echarts.getInstanceByDom(document.getElementById('annualTrend'));
            if(trend2) trend2.resize();
        });
    }
});
