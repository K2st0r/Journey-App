define(['jquery', 'bootstrap', 'backend', 'addtabs', 'table', 'echarts', 'echarts-theme'], function ($, undefined, Backend, Datatable, Table, Echarts, undefined) {

    var Controller = {
        index: function () {
            // 基于准备好的dom，初始化echarts实例
            var myChart = Echarts.init(document.getElementById('echart'), 'walden');

            // 指定图表的配置项和数据
            var option = {
                title: {
                    text: 'APP业务数据趋势',
                    subtext: '最近7天数据对比'
                },
                color: [
                    "#F05050",
                    "#23b7e5", 
                    "#9b59b6",
                    "#1abc9c",
                    "#f39c12",
                    "#27C24C"
                ],
                tooltip: {
                    trigger: 'axis',
                    axisPointer: {
                        type: 'cross'
                    }
                },
                legend: {
                    data: ['用户注册', '商城订单', '帖子发布', '文物入库']
                },
                toolbox: {
                    show: true,
                    feature: {
                        dataView: {show: true, readOnly: false},
                        magicType: {show: true, type: ['line', 'bar']},
                        restore: {show: true},
                        saveAsImage: {show: true}
                    }
                },
                xAxis: {
                    type: 'category',
                    boundaryGap: false,
                    data: Config.column,
                    axisLabel: {
                        rotate: 45
                    }
                },
                yAxis: {
                    type: 'value',
                    minInterval: 1
                },
                grid: [{
                    left: '3%',
                    right: '4%',
                    bottom: '10%',
                    containLabel: true
                }],
                series: [
                    {
                        name: '用户注册',
                        type: 'line',
                        smooth: true,
                        areaStyle: {
                            normal: {
                                opacity: 0.3
                            }
                        },
                        lineStyle: {
                            normal: {
                                width: 2
                            }
                        },
                        data: Config.userTrendData || []
                    },
                    {
                        name: '商城订单',
                        type: 'line',
                        smooth: true,
                        areaStyle: {
                            normal: {
                                opacity: 0.3
                            }
                        },
                        lineStyle: {
                            normal: {
                                width: 2
                            }
                        },
                        data: Config.orderTrendData || []
                    },
                    {
                        name: '帖子发布',
                        type: 'line',
                        smooth: true,
                        areaStyle: {
                            normal: {
                                opacity: 0.3
                            }
                        },
                        lineStyle: {
                            normal: {
                                width: 2
                            }
                        },
                        data: Config.postTrendData || []
                    },
                    {
                        name: '文物入库',
                        type: 'line',
                        smooth: true,
                        areaStyle: {
                            normal: {
                                opacity: 0.3
                            }
                        },
                        lineStyle: {
                            normal: {
                                width: 2
                            }
                        },
                        data: Config.heritageTrendData || []
                    }
                ]
            };

            // 使用刚指定的配置项和数据显示图表
            myChart.setOption(option);

            // 窗口大小变化时重绘图表
            $(window).resize(function () {
                myChart.resize();
            });

            // 点击图表区域防止意外刷新，移除刷新功能
            // $(document).on('click', '.btn-refresh', function () {
            //     location.reload();
            // });

            // Tab切换时重绘图表
            $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
                if ($(e.target).attr('href') === '#one') {
                    setTimeout(function() {
                        myChart.resize();
                    }, 200);
                }
            });
        }
    };

    return Controller;
});